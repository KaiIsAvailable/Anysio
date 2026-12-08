<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\{DB, Schema};
use Spatie\Permission\PermissionRegistrar;

/**
 * Settings > System > "Property, Unit and Room Names": every agent/owner account may see
 * and change it; staff roles may see it (owners give "edit place names" in Staff Role Permissions).
 * Replaces the never-used "lease configuration" permissions.
 */
return new class extends Migration
{
    private const VIEW = 'settings.place names setting';
    private const EDIT = 'settings.edit place names';
    private const OLD = ['settings.lease configuration setting', 'settings.edit lease configuration'];

    public function up(): void
    {
        DB::transaction(function () {
            DB::table('users')->whereIn('role', ['agentAdmin', 'ownerAdmin'])
                ->select(['id', 'account_permissions'])->chunkById(200, function ($users) {
                    foreach ($users as $user) {
                        $grants = json_decode($user->account_permissions ?? '[]', true) ?: [];
                        $updated = array_values(array_unique(array_merge(array_diff($grants, self::OLD), [self::VIEW, self::EDIT])));
                        if ($updated !== $grants) {
                            DB::table('users')->where('id', $user->id)->update(['account_permissions' => json_encode($updated)]);
                        }
                    }
                });

            $permissions = config('permission.table_names.permissions');
            $roles = config('permission.table_names.roles');
            $pivot = config('permission.table_names.role_has_permissions');
            if (!Schema::hasTable($permissions) || !Schema::hasTable($roles) || !Schema::hasTable($pivot)) return;

            $permissionKey = config('permission.column_names.permission_pivot_key') ?: 'permission_id';
            $roleKey = config('permission.column_names.role_pivot_key') ?: 'role_id';
            foreach ([self::VIEW, self::EDIT] as $name) {
                if (!DB::table($permissions)->where('name', $name)->where('guard_name', 'web')->exists()) {
                    DB::table($permissions)->insert(['name' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            $viewId = DB::table($permissions)->where('name', self::VIEW)->where('guard_name', 'web')->value('id');
            DB::table($roles)->where('guard_name', 'web')->select('id')->chunkById(100, function ($batch) use ($pivot, $viewId, $permissionKey, $roleKey) {
                DB::table($pivot)->insertOrIgnore($batch->map(fn ($role) => [$roleKey => $role->id, $permissionKey => $viewId])->all());
            });

            $oldIds = DB::table($permissions)->whereIn('name', self::OLD)->pluck('id');
            DB::table($pivot)->whereIn($permissionKey, $oldIds)->delete();
            DB::table($permissions)->whereIn('id', $oldIds)->delete();
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Data-only grants: keep administrator choices on rollback.
    }
};
