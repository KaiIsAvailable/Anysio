<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\{DB, Schema};
use Spatie\Permission\PermissionRegistrar;

/**
 * "Modify Lease Charges" became "Modify Lease" (it now also corrects dates, agreement and frequency).
 * Rename the permission in place, so roles and accounts that had it keep it.
 */
return new class extends Migration
{
    private const OLD = 'leases.modify lease charges';
    private const NEW = 'leases.modify lease';

    public function up(): void
    {
        $this->rename(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->rename(self::NEW, self::OLD);
    }

    private function rename(string $from, string $to): void
    {
        DB::transaction(function () use ($from, $to) {
            DB::table('users')->whereNotNull('account_permissions')->where('account_permissions', 'like', '%'.$from.'%')
                ->select(['id', 'account_permissions'])->chunkById(200, function ($users) use ($from, $to) {
                    foreach ($users as $user) {
                        $grants = json_decode($user->account_permissions ?? '[]', true) ?: [];
                        $updated = array_values(array_unique(array_map(fn ($grant) => $grant === $from ? $to : $grant, $grants)));
                        if ($updated !== $grants) {
                            DB::table('users')->where('id', $user->id)->update(['account_permissions' => json_encode($updated)]);
                        }
                    }
                });

            $permissions = config('permission.table_names.permissions');
            if (!$permissions || !Schema::hasTable($permissions)) return;
            if (DB::table($permissions)->where('name', $to)->where('guard_name', 'web')->exists()) return;
            DB::table($permissions)->where('name', $from)->where('guard_name', 'web')->update(['name' => $to, 'updated_at' => now()]);
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
