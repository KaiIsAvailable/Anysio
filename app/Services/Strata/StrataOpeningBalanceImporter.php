<?php

namespace App\Services\Strata;

use App\Models\Strata\{StrataInvoice, StrataReceipt, StrataScheme, StrataUnitAccount};
use App\Models\{Unit, User};
use App\Services\{DocumentSequenceService, UtilityDecimal};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cut over from another system (e.g. KBMS) with one balance per unit as at a date.
 * The whole file is validated first; any error means nothing is imported.
 */
class StrataOpeningBalanceImporter
{
    public const COLUMNS = ['block', 'unit_no', 'account_no', 'share_units', 'maintenance_balance', 'sinking_fund_balance', 'prepayment'];
    private const MAX_ROWS = 5000;

    public function __construct(
        private StrataLedgerService $ledger,
        private StrataReceiptService $receipts,
        private DocumentSequenceService $numbers,
    ) {}

    /** @return array<int, array<string, ?string>> rows keyed by column name */
    public function parse(string $path): array
    {
        $handle = fopen($path, 'r');
        if (!$handle) throw ValidationException::withMessages(['file' => 'The file could not be read.']);
        $header = fgetcsv($handle);
        if (!$header) throw ValidationException::withMessages(['file' => 'The file is empty.']);
        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);
        if (!in_array('unit_no', $header, true)) {
            throw ValidationException::withMessages(['file' => 'The first row must be a header with at least a unit_no column.']);
        }

        $rows = [];
        while (($line = fgetcsv($handle)) !== false) {
            if (count(array_filter($line, fn ($v) => trim((string) $v) !== '')) === 0) continue;
            if (count($rows) >= self::MAX_ROWS) throw ValidationException::withMessages(['file' => 'Import up to '.self::MAX_ROWS.' rows at a time.']);
            $row = [];
            foreach (self::COLUMNS as $column) {
                $index = array_search($column, $header, true);
                $row[$column] = $index === false ? null : (trim((string) ($line[$index] ?? '')) ?: null);
            }
            $rows[] = $row;
        }
        fclose($handle);
        if (!$rows) throw ValidationException::withMessages(['file' => 'The file has no data rows.']);

        return $rows;
    }

    /** @return array{accounts:int, invoices:int, receipts:int, owed_cents:int, prepaid_cents:int} */
    public function import(StrataScheme $scheme, array $rows, string $asOf, User $issuer): array
    {
        return DB::transaction(function () use ($scheme, $rows, $asOf, $issuer) {
            $scheme = StrataScheme::whereKey($scheme->id)->lockForUpdate()->with('manager')->firstOrFail();
            $prepared = $this->validate($scheme, $rows);
            $summary = ['accounts' => 0, 'invoices' => 0, 'receipts' => 0, 'owed_cents' => 0, 'prepaid_cents' => 0];
            $dueDate = \Carbon\CarbonImmutable::parse($asOf)->toDateString();

            foreach ($prepared as $row) {
                $account = StrataUnitAccount::firstOrCreate(['unit_id' => $row['unit']->id], ['scheme_id' => $scheme->id, 'is_active' => true]);
                $account->fill(array_filter(['account_no' => $row['account_no'], 'share_units' => $row['share_units']], fn ($v) => $v !== null))->save();
                $account->load('unit.owner', 'unit.owners');
                $summary['accounts']++;

                $items = array_values(array_filter([
                    ['fund' => 'maintenance', 'description' => 'Maintenance fund balance brought forward', 'amount_cents' => $row['maintenance_cents']],
                    ['fund' => 'sinking_fund', 'description' => 'Sinking fund balance brought forward', 'amount_cents' => $row['sinking_cents']],
                ], fn ($item) => $item['amount_cents'] > 0));
                if ($items) {
                    $this->ledger->lock($account->id);
                    $total = array_sum(array_column($items, 'amount_cents'));
                    $invoice = StrataInvoice::create([
                        'user_id' => $scheme->user_id, 'scheme_id' => $scheme->id, 'unit_account_id' => $account->id,
                        'invoice_no' => $this->numbers->generateNumber($scheme->manager, 'strata_invoice', 'SI'),
                        'type' => StrataInvoice::TYPE_OPENING_BALANCE, 'period' => $asOf, 'issue_date' => $asOf, 'due_date' => $dueDate,
                        'bill_to_name' => mb_substr($account->billToName(), 0, 255), 'total_cents' => $total, 'paid_cents' => 0,
                        'balance_cents' => $total, 'status' => StrataInvoice::STATUS_ISSUED, 'remarks' => 'Opening balance import',
                        'created_by' => $issuer->id,
                    ]);
                    foreach ($items as $index => $item) $invoice->items()->create($item + ['sort_order' => $index]);
                    $this->ledger->record($account->id, $asOf, 'invoice', $invoice->id, $invoice->invoice_no, 'Balance brought forward', $total);
                    $summary['invoices']++;
                    $summary['owed_cents'] += $total;
                }
                if ($row['prepayment_cents'] > 0) {
                    $this->receipts->record($account, ['amount_cents' => $row['prepayment_cents'], 'received_on' => $asOf,
                        'method' => 'other', 'remarks' => 'Opening prepayment import'], $issuer, StrataReceipt::SOURCE_OPENING_BALANCE);
                    $summary['receipts']++;
                    $summary['prepaid_cents'] += $row['prepayment_cents'];
                }
            }

            return $summary;
        });
    }

    private function validate(StrataScheme $scheme, array $rows): array
    {
        $units = Unit::where('property_id', $scheme->property_id)->get(['id', 'unit_no', 'block']);
        $imported = StrataUnitAccount::where('scheme_id', $scheme->id)
            ->where(fn ($q) => $q->whereHas('invoices', fn ($i) => $i->where('type', StrataInvoice::TYPE_OPENING_BALANCE))
                ->orWhereHas('receipts', fn ($r) => $r->where('source', StrataReceipt::SOURCE_OPENING_BALANCE)))
            ->pluck('unit_id')->flip();
        $taken = StrataUnitAccount::where('scheme_id', $scheme->id)->whereNotNull('account_no')->pluck('unit_id', 'account_no');

        $errors = [];
        $prepared = [];
        $seenUnits = [];
        $seenAccounts = [];
        foreach ($rows as $index => $row) {
            $line = $index + 2; // header is line 1
            $key = fn (?string $v) => mb_strtolower(trim((string) $v));
            $matches = $units->filter(fn ($u) => $key($u->unit_no) === $key($row['unit_no'])
                && ($row['block'] === null || $key($u->block) === $key($row['block'])));
            if (!$row['unit_no']) { $errors[] = "Row {$line}: unit_no is required."; continue; }
            if ($matches->count() !== 1) {
                $errors[] = "Row {$line}: unit {$row['unit_no']}".($matches->isEmpty() ? ' was not found in this building.' : ' matches more than one unit; add the block column.');
                continue;
            }
            $unit = $matches->first();
            if (isset($seenUnits[$unit->id])) { $errors[] = "Row {$line}: unit {$row['unit_no']} appears more than once."; continue; }
            $seenUnits[$unit->id] = true;
            if (isset($imported[$unit->id])) { $errors[] = "Row {$line}: unit {$row['unit_no']} already has an imported opening balance."; continue; }
            if ($row['account_no'] !== null) {
                $accountKey = $row['account_no'];
                if ((isset($taken[$accountKey]) && $taken[$accountKey] !== $unit->id) || isset($seenAccounts[$accountKey])) {
                    $errors[] = "Row {$line}: account no {$accountKey} is already used by another unit."; continue;
                }
                $seenAccounts[$accountKey] = true;
            }

            try {
                $prepared[] = [
                    'unit' => $unit,
                    'account_no' => $row['account_no'] !== null ? mb_substr($row['account_no'], 0, 50) : null,
                    'share_units' => $row['share_units'] !== null ? UtilityDecimal::format(UtilityDecimal::scaled($this->number($row['share_units']), 4), 4) : null,
                    'maintenance_cents' => $this->cents($row['maintenance_balance']),
                    'sinking_cents' => $this->cents($row['sinking_fund_balance']),
                    'prepayment_cents' => $this->cents($row['prepayment']),
                ];
            } catch (ValidationException) {
                $errors[] = "Row {$line}: amounts must be positive numbers with up to 2 decimals (share units up to 4).";
            }
        }
        if ($errors) throw ValidationException::withMessages(['file' => array_slice($errors, 0, 50)]);

        return $prepared;
    }

    private function cents(?string $value): int
    {
        return $value === null ? 0 : UtilityDecimal::scaled($this->number($value), 2);
    }

    private function number(string $value): string
    {
        return str_replace([',', 'RM', 'rm', ' '], '', $value);
    }
}
