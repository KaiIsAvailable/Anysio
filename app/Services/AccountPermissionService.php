<?php

namespace App\Services;

use App\Models\{Role, User};

class AccountPermissionService
{
    // Personal System preferences are separate from these platform controls.
    private const SUPER_ADMIN_ONLY = ['settings.system tab'];

    /** @var \WeakMap<User, string[]>|null */
    private static ?\WeakMap $staffAbilities = null;

    public function delegatablePermissions(User $manager): array
    {
        $permissions = array_values(array_diff(self::names(), self::SUPER_ADMIN_ONLY));
        if ($manager->role === User::ROLE_ADMIN) return $permissions;
        if (!in_array($manager->role, [User::ROLE_AGENT_ADMIN, User::ROLE_OWNER_ADMIN], true)) return [];

        return array_values(array_intersect($permissions, $manager->account_permissions ?? []));
    }

    public static function names(): array
    {
        $names = [];
        foreach (config('permissions.modules', []) as $module => $actions) {
            foreach ($actions as $key => $value) {
                foreach (is_array($value) ? array_merge([$key], $value) : [$value] as $action) {
                    $names[] = "{$module}.{$action}";
                }
            }
        }

        return array_values(array_unique($names));
    }

    public function allows(User $user, string $ability): bool
    {
        if (!in_array($ability, self::names(), true)) {
            return false;
        }

        if ($user->role === User::ROLE_ADMIN) {
            return true;
        }

        if (in_array($ability, self::SUPER_ADMIN_ONLY, true)) return false;

        // Portal users manage their own sign-in security without a staff role.
        if ($ability === 'settings.manage passkeys' && in_array($user->role, [User::ROLE_TENANT, User::ROLE_OWNER], true)) {
            return true;
        }

        if (in_array($user->role, [User::ROLE_AGENT_ADMIN, User::ROLE_OWNER_ADMIN], true)) {
            return in_array($ability, $user->account_permissions ?? [], true);
        }

        if ($user->role !== User::ROLE_STAFF) {
            return false;
        }

        // Resolve from the actor, including Gate::forUser(), rather than the session user.
        $manager = $user->staffManager();
        if (!$manager || !in_array($manager->role, [User::ROLE_ADMIN, User::ROLE_AGENT_ADMIN, User::ROLE_OWNER_ADMIN], true)
            || !$this->allows($manager, $ability)) {
            return false;
        }

        // Both the managing account and the staff role must grant the action.
        return in_array($ability, $this->staffRoleAbilities($user, $manager), true);
    }

    /** Forget the cached staff role grants for this user (start of each request). */
    public static function forget(User $user): void
    {
        self::$staffAbilities?->offsetUnset($user);
    }

    /**
     * Abilities granted by the staff member's roles in their manager's workspace. Loaded once per
     * user instance (one page load) instead of one query per menu item; saved roles are never rewritten.
     */
    private function staffRoleAbilities(User $staff, User $manager): array
    {
        self::$staffAbilities ??= new \WeakMap();

        return self::$staffAbilities[$staff] ??= Role::where('team_id', $manager->id)
            ->whereHas('users', fn ($query) => $query->where('model_id', $staff->id)->where('team_id', $manager->id))
            ->with(['permissions' => fn ($query) => $query->where('guard_name', 'web')])
            ->get()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('name'))
            ->unique()->values()->all();
    }
}
