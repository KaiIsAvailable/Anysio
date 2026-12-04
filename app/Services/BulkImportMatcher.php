<?php

namespace App\Services;

use App\Models\Owners;
use App\Models\Tenants;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Finds Excel import rows that already exist in the records a bulk editor manages.
 *
 * Keys are built by resources/js/bulk-import-keys.js and must stay in the same format:
 * owner "ic:<digits>" or "owner:<name>|<phone digits>", tenant "tenant:<name>",
 * property "property:<name>", unit "unit:<property name>|<unit number>".
 */
class BulkImportMatcher
{
    public const MAX_KEYS = 500;

    public function __construct(private PropertyBulkService $properties) {}

    public static function text(?string $value): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $value)));
    }

    public static function digits(?string $value): string
    {
        return (string) preg_replace('/\D+/', '', (string) $value);
    }

    /** SQL equivalent of text() for columns, collapsing runs of up to five spaces. */
    private static function sqlText(string $column): \Illuminate\Contracts\Database\Query\Expression
    {
        return DB::raw("LOWER(TRIM(REPLACE(REPLACE(REPLACE({$column}, '   ', ' '), '  ', ' '), '  ', ' ')))");
    }

    /** @return array<string, string> matched key => owner id */
    public function owners(User $manager, array $keys): array
    {
        $ics = $this->values($keys, 'ic:');
        $names = collect($this->values($keys, 'owner:'))->map(fn ($key) => explode('|', $key, 2)[0])->unique()->values()->all();
        if (! $ics && ! $names) {
            return [];
        }
        $owners = Owners::forManagement($manager)->whereHas('user', fn ($user) => $user->where('status', 'active'))
            ->where(function ($query) use ($ics, $names) {
                if ($ics) {
                    $query->orWhereIn(DB::raw("REPLACE(REPLACE(owners.ic_number, '-', ''), ' ', '')"), $ics);
                }
                if ($names) {
                    $query->orWhereHas('user', fn ($user) => $user->whereIn(self::sqlText('users.name'), $names));
                }
            })->with('user:id,name')->orderBy('id')->get(['id', 'user_id', 'ic_number', 'phone']);

        return $this->pick($owners, $keys, fn (Owners $owner) => array_filter([
            filled($owner->ic_number) ? 'ic:'.self::digits($owner->ic_number) : null,
            'owner:'.self::text($owner->user?->name).'|'.self::digits($owner->phone),
        ]));
    }

    /** @return array<string, string> matched key => tenant id */
    public function tenants(User $manager, array $keys): array
    {
        $names = $this->values($keys, 'tenant:');
        if (! $names) {
            return [];
        }
        $tenants = Tenants::forManagement($manager)->where('status', 'active')
            ->whereHas('user', fn ($user) => $user->whereIn(self::sqlText('users.name'), $names))
            ->with('user:id,name')->orderBy('id')->get(['id', 'user_id']);

        return $this->pick($tenants, $keys, fn (Tenants $tenant) => ['tenant:'.self::text($tenant->user?->name)]);
    }

    /** @return array<string, string> matched key => property or unit id */
    public function properties(User $manager, array $keys): array
    {
        $units = collect($this->values($keys, 'unit:'))->map(fn ($key) => explode('|', $key, 2) + [1 => '']);
        $names = collect($this->values($keys, 'property:'))->merge($units->pluck(0))->unique()->values()->all();
        if (! $names) {
            return [];
        }
        $properties = $this->properties->managedRecords($manager, 'property')->setEagerLoads([])
            ->whereIn(self::sqlText('properties.name'), $names)->orderBy('id')->get(['id', 'name']);
        $matches = $this->pick($properties, $keys, fn ($property) => ['property:'.self::text($property->name)]);
        $unitNumbers = $units->pluck(1)->filter()->unique()->values()->all();
        if ($unitNumbers && $properties->isNotEmpty()) {
            $propertyNames = $properties->mapWithKeys(fn ($property) => [$property->id => self::text($property->name)]);
            $records = $this->properties->managedRecords($manager, 'unit')->setEagerLoads([])
                ->whereIn('units.property_id', $propertyNames->keys())
                ->whereIn(self::sqlText('units.unit_no'), $unitNumbers)->orderBy('id')->get(['id', 'property_id', 'unit_no']);
            $matches += $this->pick($records, $keys, fn ($unit) => ['unit:'.$propertyNames[$unit->property_id].'|'.self::text($unit->unit_no)]);
        }

        return $matches;
    }

    private function values(array $keys, string $prefix): array
    {
        return collect($keys)->filter(fn ($key) => str_starts_with($key, $prefix))
            ->map(fn ($key) => substr($key, strlen($prefix)))->filter(fn ($value) => $value !== '')->unique()->values()->all();
    }

    /** Keep the oldest record for each requested key. */
    private function pick(Collection $records, array $keys, callable $recordKeys): array
    {
        $requested = array_flip($keys);
        $matches = [];
        foreach ($records as $record) {
            foreach ($recordKeys($record) as $key) {
                if (isset($requested[$key])) {
                    $matches[$key] ??= $record->id;
                }
            }
        }

        return $matches;
    }
}
