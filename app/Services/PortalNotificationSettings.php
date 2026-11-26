<?php

namespace App\Services;

use App\Models\{Owners, Setting, Tenants, User};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PortalNotificationSettings
{
    public const KEY = 'portal_notifications_config';
    public const PERSONAL_KEY = 'notification_preferences';

    public function savePersonal(User $user, bool $enabled): void
    {
        abort_unless(auth()->id() === $user->id || \Illuminate\Support\Facades\Gate::allows('super-admin'), 403);
        DB::transaction(function () use ($user, $enabled) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            Setting::updateOrCreate(['user_id' => $user->id, 'key' => self::PERSONAL_KEY], [
                'value' => ['enabled' => $enabled], 'is_active' => true,
            ]);
            $user->unsetRelation('settings');
        }, 3);
    }

    public function people(User $manager, string $kind): Builder
    {
        return User::where('role', $kind)->whereHas($kind === 'tenant' ? 'tenant' : 'owner',
            fn ($query) => $query->where($kind === 'tenant' ? 'created_by' : 'agent_id', $manager->id));
    }

    public function configuration(string $managerId, string $kind): array
    {
        $value = Setting::where('user_id', $managerId)->where('key', self::KEY)->first()?->value ?? [];
        return ($value[$kind] ?? []) + ['enabled' => true, 'overrides' => []];
    }

    public function save(User $manager, array $data): void
    {
        abort_unless(get_effective_user()?->id === $manager->id, 404);
        DB::transaction(function () use ($manager, $data) {
            User::whereKey($manager->id)->lockForUpdate()->firstOrFail();
            if ($data['scope'] === 'individual') {
                $this->people($manager, $data['kind'])->whereKey($data['recipient_id'])->firstOrFail();
            }
            $setting = Setting::firstOrNew(['user_id' => $manager->id, 'key' => self::KEY]);
            $value = $setting->value ?? [];
            if ($data['scope'] === 'default') {
                $value[$data['kind']]['enabled'] = (bool) $data['enabled'];
            } elseif (!empty($data['use_default'])) {
                unset($value[$data['kind']]['overrides'][$data['recipient_id']]);
            } else {
                $value[$data['kind']]['overrides'][$data['recipient_id']] = (bool) $data['enabled'];
            }
            $setting->fill(['value' => $value, 'is_active' => true])->save();
            $manager->unsetRelation('settings');
        }, 3);
    }

    /** Personal preferences take priority; keep legacy account choices until the user saves. */
    public function filterRecipients(Collection $users, ?string $managerId = null): Collection
    {
        if ($users->isEmpty()) return $users;
        $personal = Setting::whereIn('user_id', $users->pluck('id'))->where('key', self::PERSONAL_KEY)->get()->keyBy('user_id');
        $portals = $users->whereIn('role', ['tenant', 'owner'])->reject(fn ($user) => $personal->has($user->id));
        if ($portals->isEmpty()) {
            return $users->filter(fn ($user) => (bool) ($personal->get($user->id)?->value['enabled'] ?? true));
        }
        $managers = [];
        if ($managerId === null) {
            foreach ([['tenant', Tenants::class, 'created_by'], ['owner', Owners::class, 'agent_id']] as [$kind, $model, $column]) {
                $ids = $portals->where('role', $kind)->pluck('id');
                if ($ids->isEmpty()) continue;
                foreach ($model::whereIn('user_id', $ids)->get(['user_id', $column])->groupBy('user_id') as $id => $records) {
                    $accounts = $records->pluck($column)->filter()->unique();
                    if ($accounts->count() === 1) $managers[$id] = $accounts->first();
                }
            }
        }
        $settings = Setting::whereIn('user_id', $managerId ? [$managerId] : array_values($managers))
            ->where('key', self::KEY)->get()->keyBy('user_id');
        return $users->filter(function ($user) use ($managerId, $managers, $settings, $personal) {
            if ($personal->has($user->id)) return (bool) ($personal->get($user->id)->value['enabled'] ?? true);
            if (!in_array($user->role, ['tenant', 'owner'], true)) return true;
            $account = $managerId ?? ($managers[$user->id] ?? null);
            $config = $account ? ($settings->get($account)?->value[$user->role] ?? []) : [];
            return (bool) ($config['overrides'][$user->id] ?? $config['enabled'] ?? true);
        });
    }

    public function allows(string $userId, ?string $managerId = null): bool
    {
        $users = User::whereKey($userId)->get(['id', 'role']);
        return $this->filterRecipients($users, $managerId)->isNotEmpty();
    }
}
