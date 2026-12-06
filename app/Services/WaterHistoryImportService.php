<?php

namespace App\Services;

use App\Models\{Unit, User, Utility, UtilityService};
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One-time load of water readings that were billed outside Anysio (e.g. a previous system's Excel export).
 * Rows are matched to the account's units by unit no; each matched unit gets an active metered water meter
 * and its readings are saved as confirmed history marked `billed_externally`, which invoicing skips.
 */
class WaterHistoryImportService
{
    /** Header names in the export, matched by prefix so labels like "Unit NumberSelect Property" still work. */
    public const COLUMNS = ['read_date' => 'read date', 'unit_no' => 'unit number', 'previous' => 'previous',
        'current' => 'current', 'usage' => 'usage', 'bill_amount' => 'bill amount', 'charge_date' => 'charge date', 'notes' => 'notes'];

    /**
     * Read an .xlsx (first sheet) or .csv export into rows keyed by COLUMNS, each with its spreadsheet 'line'.
     *
     * @throws \RuntimeException when the file cannot be read or required columns are missing
     */
    public function readFile(string $path, string $extension): array
    {
        $table = strtolower($extension) === 'xlsx' ? $this->xlsxRows($path) : $this->csvRows($path);
        $map = $this->headerMap(array_shift($table) ?? []);
        $missing = array_diff(['read_date', 'unit_no', 'previous', 'current'], array_keys($map));
        if ($missing) {
            throw new \RuntimeException('Missing column(s): '.implode(', ', array_map(fn ($key) => self::COLUMNS[$key], $missing)).'.');
        }
        $rows = [];
        foreach ($table as $index => $values) {
            $row = ['line' => (string) ($index + 2)];
            foreach ($map as $key => $column) $row[$key] = trim((string) ($values[$column] ?? ''));
            $rows[] = $row;
        }
        return $rows;
    }

    private function csvRows(string $path): array
    {
        $handle = is_file($path) && is_readable($path) ? fopen($path, 'r') : false;
        if (!$handle) throw new \RuntimeException('Cannot read the file.');
        $rows = [];
        while (($values = fgetcsv($handle)) !== false) $rows[] = $values;
        fclose($handle);
        return $rows;
    }

    /** Minimal reader for the first worksheet: shared strings, inline strings and plain values. */
    private function xlsxRows(string $path): array
    {
        if (!class_exists(\ZipArchive::class)) throw new \RuntimeException('The PHP zip extension is off. Save the Excel as CSV and upload that instead.');
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) throw new \RuntimeException('Cannot open the Excel file.');
        try {
            $strings = [];
            if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
                foreach ($this->xml($xml)->si as $item) {
                    $strings[] = isset($item->t) ? (string) $item->t : implode('', array_map('strval', $item->xpath('.//*[local-name()="t"]')));
                }
            }
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheet === false) throw new \RuntimeException('The Excel file has no worksheet.');
            $rows = [];
            foreach ($this->xml($sheet)->sheetData->row as $row) {
                $values = [];
                foreach ($row->c as $cell) {
                    $column = 0;
                    foreach (str_split(preg_replace('/\d+/', '', (string) $cell['r'])) as $letter) $column = $column * 26 + ord($letter) - 64;
                    $type = (string) $cell['t'];
                    $values[$column - 1] = match ($type) {
                        's' => $strings[(int) $cell->v] ?? '',
                        'inlineStr' => (string) $cell->is->t,
                        default => (string) $cell->v,
                    };
                }
                $rows[(int) $row['r'] - 1] = $values ? array_replace(array_fill(0, max(array_keys($values)) + 1, ''), $values) : [];
            }
            ksort($rows);
            return $rows ? array_replace(array_fill(0, max(array_keys($rows)) + 1, []), $rows) : [];
        } finally {
            $zip->close();
        }
    }

    private function xml(string $content): \SimpleXMLElement
    {
        $xml = simplexml_load_string($content, \SimpleXMLElement::class, LIBXML_NONET);
        if ($xml === false) throw new \RuntimeException('The Excel file is damaged.');
        return $xml;
    }

    /** @return array<string,int> column key => index; missing required columns are left out */
    public function headerMap(array $header): array
    {
        $map = [];
        foreach ($header as $index => $label) {
            $label = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $label)));
            foreach (self::COLUMNS as $key => $prefix) {
                if (!isset($map[$key]) && str_starts_with($label, $prefix)) $map[$key] = $index;
            }
        }
        return $map;
    }

    /**
     * Build the import plan without writing anything.
     *
     * @param  array<int,array<string,mixed>>  $rows  keyed by COLUMNS keys, with 'line' for messages
     * @return array{units: array<int,array>, skipped: array<int,array{line:string,unit_no:string,reason:string}>}
     */
    public function plan(User $manager, array $rows): array
    {
        $skipped = [];
        $valid = [];
        foreach ($rows as $row) {
            $unitNo = trim((string) ($row['unit_no'] ?? ''));
            if (collect($row)->except('line')->every(fn ($value) => trim((string) $value) === '')) continue;
            $error = $this->rowError($row);
            if ($error) {
                $skipped[] = ['line' => (string) $row['line'], 'unit_no' => $unitNo, 'reason' => $error];
                continue;
            }
            $valid[] = $row + ['date' => $this->date($row['read_date'])];
        }

        $units = app(UtilitySetupService::class)->managedLocations(Unit::class, $manager)
            ->groupBy(fn (Unit $unit) => $this->key($unit->unit_no));
        $planned = [];
        foreach (collect($valid)->groupBy(fn ($row) => $this->key($row['unit_no'])) as $key => $readings) {
            $label = trim($readings->first()['unit_no']);
            $lines = $readings->pluck('line')->implode(', ');
            $reason = $this->unitError($units->get($key, collect()), $readings);
            $unit = $reason ? null : $units->get($key)->first();
            $meter = $unit ? UtilityService::withTrashed()->where('location_type', Unit::class)
                ->where('location_id', $unit->id)->where('type', 'water')->first() : null;
            $reason ??= $this->meterError($meter, $manager);
            if ($reason) {
                $skipped[] = ['line' => $lines, 'unit_no' => $label, 'reason' => $reason];
                continue;
            }
            $planned[] = ['unit' => $unit, 'meter' => $meter, 'readings' => $readings->sortBy('date')->values()->all()];
        }
        return ['units' => $planned, 'skipped' => $skipped];
    }

    /** Save the plan in one transaction. Returns the batch ID (needed to revert) and the number of readings saved. */
    public function import(User $manager, array $plan): array
    {
        return DB::transaction(function () use ($manager, $plan) {
            User::whereKey($manager->id)->lockForUpdate()->firstOrFail();
            $batch = (string) \Illuminate\Support\Str::ulid();
            $count = 0;
            foreach ($plan['units'] as $item) {
                $unit = $item['unit'];
                $readings = $item['readings'];
                $meter = $item['meter'] ? UtilityService::whereKey($item['meter']->id)->lockForUpdate()->firstOrFail() : null;
                if ($meter && ($meter->records()->exists() || $meter->management_user_id !== $manager->id)) {
                    throw new \RuntimeException("Unit {$unit->unit_no}: its water meter changed while importing. Nothing was saved.");
                }
                // Remember the meter's setup so a revert can put it back exactly.
                $before = $meter ? ['meter_created' => false, 'meter_status' => $meter->status, 'meter_opening_reading' => $meter->opening_reading] : ['meter_created' => true];
                $meter ??= $unit->utilityServices()->create([
                    'management_user_id' => $manager->id, 'type' => 'water', 'billing_method' => 'metered',
                    'billing_scope' => 'individual', 'status' => 'active', 'label' => 'Unit '.$unit->unit_no.' water',
                ]);
                // The first imported "Previous" becomes the meter's starting point; later readings chain from it.
                $meter->update(['status' => 'active', 'opening_reading' => $meter->opening_reading ?? $readings[0]['previous']]);
                $previousDate = $meter->opening_reading_date?->toDateString();
                foreach ($readings as $reading) {
                    $period = $reading['date']->copy()->startOfMonth()->toDateString();
                    Utility::create([
                        'utility_service_id' => $meter->id, 'lease_id' => null, 'type' => 'water', 'period' => $period,
                        'prev_reading' => $reading['previous'], 'curr_reading' => $reading['current'],
                        'prev_reading_date' => $previousDate, 'curr_reading_date' => $reading['date']->toDateString(),
                        'consumption' => $this->number($reading['current']) - $this->number($reading['previous']),
                        'amount' => $this->cents($reading['bill_amount'] ?? null), 'status' => 'confirmed',
                        'entry_key' => hash('sha256', $manager->id.':'.$meter->id.':'.$period),
                        'calculation_details' => array_filter([
                            'billed_externally' => true, 'source' => 'excel_import', 'imported_at' => now()->toIso8601String(),
                            'import_batch' => $batch, 'import_meter' => $before,
                            'usage' => $this->number($reading['current']) - $this->number($reading['previous']),
                            'bill_amount' => $this->cents($reading['bill_amount'] ?? null),
                            'charge_date' => filled($reading['charge_date'] ?? null) ? $this->date($reading['charge_date'])?->toDateString() : null,
                            'notes' => filled($reading['notes'] ?? null) ? trim($reading['notes']) : null,
                        ], fn ($value) => $value !== null),
                    ]);
                    $previousDate = $reading['date']->toDateString();
                    $count++;
                }
            }
            return ['batch' => $batch, 'count' => $count];
        });
    }

    /** Imported batches of this account, newest first: batch => [imported_at, readings, meters]. */
    public function batches(User $manager): Collection
    {
        return $this->importedReadings($manager)->get()->groupBy(fn (Utility $r) => data_get($r->calculation_details, 'import_batch'))
            ->map(fn ($rows, $batch) => ['batch' => $batch, 'imported_at' => data_get($rows->first()->calculation_details, 'imported_at'),
                'readings' => $rows->count(), 'meters' => $rows->pluck('utility_service_id')->unique()->count()])
            ->sortByDesc('imported_at')->values();
    }

    /**
     * Undo one import batch: delete its readings and put each meter back as it was (meters the import created are removed).
     * Refused when a meter has readings entered after the import, because those readings start from the imported ones.
     *
     * @return array{readings:int, meters_removed:int}
     */
    public function revert(User $manager, string $batch): array
    {
        return DB::transaction(function () use ($manager, $batch) {
            User::whereKey($manager->id)->lockForUpdate()->firstOrFail();
            $readings = $this->importedReadings($manager)->where('calculation_details->import_batch', $batch)->lockForUpdate()->get();
            if ($readings->isEmpty()) throw new \RuntimeException("No imported readings found for batch {$batch} in this account.");
            $removed = 0;
            foreach ($readings->groupBy('utility_service_id') as $meterId => $rows) {
                $meter = UtilityService::withTrashed()->whereKey($meterId)->lockForUpdate()->firstOrFail();
                $others = $meter->records()->whereNotIn('id', $rows->pluck('id'))->exists();
                $created = (bool) data_get($rows->first()->calculation_details, 'import_meter.meter_created');
                $others = $others || ($created && ($meter->children()->exists() || $meter->meterEvents()->exists()
                    || DB::table('utility_tariff_assignments')->where('utility_service_id', $meter->id)->exists()));
                if ($others) {
                    throw new \RuntimeException("{$meter->label} has readings, sub-meters, meter events or a tariff added after the import. Remove those first; nothing was reverted.");
                }
                $before = data_get($rows->first()->calculation_details, 'import_meter', []);
                Utility::whereIn('id', $rows->pluck('id'))->get()->each->delete();
                if ($before['meter_created'] ?? false) {
                    $meter->forceDelete();
                    $removed++;
                } else {
                    $meter->update(['status' => $before['meter_status'] ?? $meter->status, 'opening_reading' => $before['meter_opening_reading'] ?? null]);
                }
            }
            return ['readings' => $readings->count(), 'meters_removed' => $removed];
        });
    }

    private function importedReadings(User $manager)
    {
        return Utility::where('type', 'water')->where('calculation_details->source', 'excel_import')
            ->whereHas('utilityService', fn ($q) => $q->withTrashed()->where('management_user_id', $manager->id));
    }

    private function rowError(array $row): ?string
    {
        if (trim((string) ($row['unit_no'] ?? '')) === '') return 'Unit number is empty';
        if (!$this->date($row['read_date'] ?? null)) return 'Read date must be dd-mm-yyyy';
        if ($this->date($row['read_date'])->isFuture()) return 'Read date is in the future';
        foreach (['previous' => 'Previous', 'current' => 'Current'] as $key => $label) {
            if (!is_numeric($row[$key] ?? null) || $this->number($row[$key]) < 0) return "{$label} must be a number of 0 or more";
        }
        if ($this->number($row['current']) < $this->number($row['previous'])) return 'Current is lower than Previous';
        $bill = $row['bill_amount'] ?? null;
        if (filled($bill) && (!is_numeric($bill) || $bill < 0)) return 'Bill amount must be a number of 0 or more';
        if (filled($row['charge_date'] ?? null) && !$this->date($row['charge_date'])) return 'Charge date must be dd-mm-yyyy';
        return null;
    }

    private function unitError(Collection $matches, Collection $readings): ?string
    {
        if ($matches->isEmpty()) return 'No unit with this unit no in your properties';
        if ($matches->count() > 1) return 'This unit no exists in more than one of your properties';
        $sorted = $readings->sortBy('date')->values();
        if ($sorted->groupBy(fn ($row) => $row['date']->format('Y-m'))->contains(fn ($month) => $month->count() > 1)) {
            return 'More than one reading in the same month';
        }
        foreach ($sorted as $index => $row) {
            if ($index && $this->number($row['previous']) !== $this->number($sorted[$index - 1]['current'])) {
                return 'Previous on '.$row['date']->format('d/m/Y').' does not match the Current before it';
            }
        }
        return null;
    }

    private function meterError(?UtilityService $meter, User $manager): ?string
    {
        if (!$meter) return null;
        if ($meter->trashed()) return 'Its water meter was removed; restore it in Utilities first';
        if ($meter->management_user_id !== $manager->id) return 'Its water meter belongs to another account';
        if ($meter->billing_method !== 'metered') return 'Its water service is not a physical meter';
        if ($meter->status === 'inactive') return 'Its water meter is inactive';
        if ($meter->records()->exists()) return 'Its water meter already has readings; enter the rest in Utilities';
        return null;
    }

    private function key(?string $unitNo): string
    {
        return strtolower(preg_replace('/\s+/', '', (string) $unitNo));
    }

    private function date(mixed $value): ?Carbon
    {
        $value = trim((string) $value);
        // Excel stores real date cells as a day count from 30/12/1899.
        if (preg_match('/^\d{5}$/', $value)) return Carbon::create(1899, 12, 30, 0, 0, 0, config('app.timezone'))->addDays((int) $value);
        foreach (['!d-m-Y', '!d/m/Y', '!Y-m-d'] as $format) {
            $date = Carbon::createFromFormat($format, $value, config('app.timezone')) ?: null;
            if ($date && $date->format(substr($format, 1)) === $value) return $date;
        }
        return null;
    }

    private function number(mixed $value): float
    {
        return round((float) $value, 3);
    }

    private function cents(mixed $value): int
    {
        return filled($value) ? (int) round((float) $value * 100) : 0;
    }
}
