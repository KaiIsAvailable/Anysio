<?php

namespace App\Services\Strata;

use App\Models\Strata\{StrataChargeRate, StrataScheme, StrataUnitAccount};
use App\Models\{Property, Unit, User};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StrataSetupService
{
    public function createScheme(User $manager, array $data, User $actor): StrataScheme
    {
        return DB::transaction(function () use ($manager, $data, $actor) {
            $property = Property::query()->when($manager->role !== User::ROLE_ADMIN, fn ($q) => $q->forManagement($manager))
                ->whereKey($data['property_id'])->lockForUpdate()->first();
            if (!$property) throw ValidationException::withMessages(['property_id' => 'Choose a property you manage.']);
            if (StrataScheme::where('property_id', $property->id)->exists()) {
                throw ValidationException::withMessages(['property_id' => 'This property is already set up for strata management.']);
            }
            $ownerAccount = $manager->role === User::ROLE_ADMIN ? User::find($property->created_by ?? $property->owner_id) : $manager;
            if (!$ownerAccount || !in_array($ownerAccount->role, [User::ROLE_OWNER_ADMIN, User::ROLE_AGENT_ADMIN], true)) {
                throw ValidationException::withMessages(['property_id' => 'This property has no managing account to bill from.']);
            }

            $scheme = StrataScheme::create([
                'user_id' => $ownerAccount->id, 'property_id' => $property->id, 'name' => $data['name'], 'body_type' => $data['body_type'],
                'registration_no' => $data['registration_no'] ?? null, 'due_days' => $data['due_days'], 'created_by' => $actor->id,
            ]);
            $this->syncUnits($scheme);

            return $scheme;
        });
    }

    /** Add a billing account for every unit in the building that does not have one yet. */
    public function syncUnits(StrataScheme $scheme): int
    {
        $existing = StrataUnitAccount::where('scheme_id', $scheme->id)->pluck('unit_id')->flip();
        $created = 0;
        foreach (Unit::where('property_id', $scheme->property_id)->get(['id']) as $unit) {
            if (isset($existing[$unit->id])) continue;
            StrataUnitAccount::create(['scheme_id' => $scheme->id, 'unit_id' => $unit->id, 'is_active' => true]);
            $created++;
        }

        return $created;
    }

    /** @param array<int, array{id:string, account_no:?string, share_units:?string, billing_starts_on:?string, is_active:bool}> $rows */
    public function updateAccounts(StrataScheme $scheme, array $rows): int
    {
        return DB::transaction(function () use ($scheme, $rows) {
            $accounts = StrataUnitAccount::where('scheme_id', $scheme->id)->whereIn('id', array_column($rows, 'id'))->lockForUpdate()->get()->keyBy('id');
            if ($accounts->count() !== count(array_unique(array_column($rows, 'id')))) {
                throw ValidationException::withMessages(['rows' => 'Some units do not belong to this building.']);
            }
            $numbers = array_filter(array_column($rows, 'account_no'));
            if (count($numbers) !== count(array_unique($numbers))
                || StrataUnitAccount::where('scheme_id', $scheme->id)->whereIn('account_no', $numbers)->whereNotIn('id', array_column($rows, 'id'))->exists()) {
                throw ValidationException::withMessages(['rows' => 'Each account no can only be used once in a building.']);
            }

            $changed = 0;
            foreach ($rows as $row) {
                $account = $accounts[$row['id']];
                $account->fill([
                    'account_no' => $row['account_no'] ?: null, 'share_units' => $row['share_units'] !== null && $row['share_units'] !== '' ? $row['share_units'] : null,
                    'billing_starts_on' => $row['billing_starts_on'] ?: null, 'is_active' => (bool) $row['is_active'],
                ]);
                if ($account->isDirty()) { $account->save(); $changed++; }
            }

            return $changed;
        });
    }

    /** Add a rate version. An open rate for the same charge is closed the day before, so history is never edited. */
    public function addRate(StrataScheme $scheme, array $data, User $actor): StrataChargeRate
    {
        return DB::transaction(function () use ($scheme, $data, $actor) {
            StrataScheme::whereKey($scheme->id)->lockForUpdate()->firstOrFail();
            $from = CarbonImmutable::parse($data['effective_from'])->toDateString();
            $later = StrataChargeRate::where('scheme_id', $scheme->id)->where('code', $data['code'])->whereDate('effective_from', '>=', $from)->exists();
            if ($later) {
                throw ValidationException::withMessages(['effective_from' => 'A rate for this charge already starts on or after this date.']);
            }
            if ($data['basis'] === 'percent_of_maintenance' && $data['code'] === 'maintenance') {
                throw ValidationException::withMessages(['basis' => 'The maintenance fee cannot be a percentage of itself.']);
            }
            StrataChargeRate::where('scheme_id', $scheme->id)->where('code', $data['code'])->whereNull('effective_to')
                ->get()->each->update(['effective_to' => CarbonImmutable::parse($from)->subDay()->toDateString()]);

            return StrataChargeRate::create([
                'scheme_id' => $scheme->id, 'code' => $data['code'], 'name' => $data['name'], 'fund' => $data['fund'],
                'basis' => $data['basis'], 'rate' => $data['rate'], 'effective_from' => $from, 'created_by' => $actor->id,
            ]);
        });
    }
}
