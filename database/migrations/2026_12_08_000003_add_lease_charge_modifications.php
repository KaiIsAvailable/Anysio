<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Spatie\Permission\PermissionRegistrar;

/**
 * Lease page > Modify Lease Charges.
 * - lease_charges.effective_from / effective_to: a recurring charge bills only the periods that
 *   start inside this window (null = from lease start / until lease end), so a rent change
 *   never touches invoices already issued.
 * - lease_charge_changes: who changed which charges, before/after values and the reason.
 * - Permission "leases.modify lease charges": every agent/owner account gets it; staff roles
 *   only when the owner grants it in Staff Role Permissions.
 */
return new class extends Migration
{
    private const PERMISSION = 'leases.modify lease charges';

    public function up(): void
    {
        Schema::table('lease_charges', function (Blueprint $table) {
            if (!Schema::hasColumn('lease_charges', 'effective_from')) {
                $table->date('effective_from')->nullable()->after('next_billing_date');
            }
            if (!Schema::hasColumn('lease_charges', 'effective_to')) {
                $table->date('effective_to')->nullable()->after('effective_from');
            }
        });

        if (!Schema::hasTable('lease_charge_changes')) {
            Schema::create('lease_charge_changes', function (Blueprint $table) {
                $table->ulid('id')->primary();
                $table->foreignUlid('lease_id')->constrained('leases')->cascadeOnDelete();
                $table->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('reason');
                $table->json('changes');
                $table->timestamps();
                $table->index(['lease_id', 'created_at']);
            });
        }

        DB::transaction(function () {
            DB::table('users')->whereIn('role', ['agentAdmin', 'ownerAdmin'])
                ->select(['id', 'account_permissions'])->chunkById(200, function ($users) {
                    foreach ($users as $user) {
                        $grants = json_decode($user->account_permissions ?? '[]', true) ?: [];
                        if (!in_array(self::PERMISSION, $grants, true)) {
                            $grants[] = self::PERMISSION;
                            DB::table('users')->where('id', $user->id)->update(['account_permissions' => json_encode(array_values($grants))]);
                        }
                    }
                });

            $permissions = config('permission.table_names.permissions');
            if ($permissions && Schema::hasTable($permissions)
                && !DB::table($permissions)->where('name', self::PERMISSION)->where('guard_name', 'web')->exists()) {
                DB::table($permissions)->insert(['name' => self::PERMISSION, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('lease_charge_changes');
        Schema::table('lease_charges', function (Blueprint $table) {
            $table->dropColumn(['effective_from', 'effective_to']);
        });
        // Permission grants are data: keep administrator choices on rollback.
    }
};
