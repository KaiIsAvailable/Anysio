<?php

namespace Tests\Feature;

use App\Http\Controllers\{OwnersController, TenantsController};
use App\Models\{Owners, Tenants, User};
use App\Services\WalletHistoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class WalletHistoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        // Explicit, disposable fixtures: no migrations, seeders, or production connections.
        foreach ([
            'users' => ['name', 'role', 'email', 'created_by', 'account_permissions'],
            'owners' => ['user_id', 'agent_id'],
            'tenants' => ['user_id', 'created_by', 'owner_id', 'status'],
            'invoices' => ['invoice_no'],
            'transactions' => ['invoice_id'],
            'wallets' => ['user_id', 'reserved_refund_id'],
            'wallet_transactions' => ['wallet_id', 'type', 'reference_id', 'remarks'],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($table, $columns) {
                $t->string('id')->primary(); $t->timestamps();
                foreach ($columns as $column) $t->text($column)->nullable();
                if (in_array($table, ['invoices', 'transactions'])) $t->softDeletes();
                if ($table === 'wallets') $t->bigInteger('balance')->default(0);
                if ($table === 'wallet_transactions') $t->bigInteger('amount')->default(0);
            });
        }

        $permissions = json_encode(['tenant.show', 'owner.show']);
        DB::table('users')->insert([
            ['id' => 'agent', 'role' => 'agentAdmin', 'name' => 'Agent', 'email' => 'agent@test.test', 'created_by' => null, 'account_permissions' => $permissions],
            ['id' => 'other-agent', 'role' => 'agentAdmin', 'name' => 'Other', 'email' => 'other@test.test', 'created_by' => null, 'account_permissions' => $permissions],
            ['id' => 'no-permission', 'role' => 'agentAdmin', 'name' => 'Nope', 'email' => 'nope@test.test', 'created_by' => null, 'account_permissions' => '[]'],
            ['id' => 'tenant-user', 'role' => 'tenant', 'name' => 'Tina Tenant', 'email' => 'tina@test.test', 'created_by' => 'agent', 'account_permissions' => null],
            ['id' => 'owner-user', 'role' => 'owner', 'name' => 'Olivia Owner', 'email' => 'olivia@test.test', 'created_by' => 'agent', 'account_permissions' => null],
        ]);
        DB::table('tenants')->insert(['id' => 't1', 'user_id' => 'tenant-user', 'created_by' => 'agent', 'status' => 'active']);
        DB::table('owners')->insert(['id' => 'o1', 'user_id' => 'owner-user', 'agent_id' => 'agent']);
        DB::table('invoices')->insert([
            ['id' => 'inv-1', 'invoice_no' => 'INV-0001', 'deleted_at' => null],
            ['id' => 'inv-2', 'invoice_no' => 'INV-0002', 'deleted_at' => null],
            ['id' => 'inv-3', 'invoice_no' => 'INV-0003', 'deleted_at' => now()],
        ]);
        DB::table('transactions')->insert(['id' => 'rcpt-3', 'invoice_id' => 'inv-3']);

        // Oldest to newest: +50.00, -30.00, +20.00 (receipt reference), -10.00 => balance 30.00.
        DB::table('wallets')->insert([
            ['id' => 'w-tenant', 'user_id' => 'tenant-user', 'balance' => 3000],
            ['id' => 'w-other', 'user_id' => 'owner-user', 'balance' => 999],
        ]);
        DB::table('wallet_transactions')->insert([
            ['id' => 'wt-1', 'wallet_id' => 'w-tenant', 'amount' => 5000, 'type' => 'overpayment_credit', 'reference_id' => 'inv-1', 'remarks' => 'Excess from invoice INV-0001', 'created_at' => '2026-12-01 10:00:00'],
            ['id' => 'wt-2', 'wallet_id' => 'w-tenant', 'amount' => -3000, 'type' => 'invoice_payment', 'reference_id' => 'inv-2', 'remarks' => null, 'created_at' => '2026-12-02 10:00:00'],
            ['id' => 'wt-3', 'wallet_id' => 'w-tenant', 'amount' => 2000, 'type' => 'refund', 'reference_id' => 'rcpt-3', 'remarks' => 'Refund from voided invoice #INV-0003: duplicate', 'created_at' => '2026-12-03 10:00:00'],
            ['id' => 'wt-4', 'wallet_id' => 'w-tenant', 'amount' => -1000, 'type' => 'checkout_refund', 'reference_id' => 'refund-1', 'remarks' => null, 'created_at' => '2026-12-03 10:00:00'],
            ['id' => 'wt-x', 'wallet_id' => 'w-other', 'amount' => 999, 'type' => 'overpayment_credit', 'reference_id' => 'inv-1', 'remarks' => null, 'created_at' => '2026-12-04 10:00:00'],
        ]);
    }

    public function test_history_explains_each_movement_with_the_balance_after_it(): void
    {
        $history = app(WalletHistoryService::class)->forUser('tenant-user');

        $this->assertSame(3000, $history['walletCents']);
        $rows = $history['transactions']->getCollection();
        // Same-second rows keep a stable order by id.
        $this->assertSame(['wt-4', 'wt-3', 'wt-2', 'wt-1'], $rows->pluck('id')->all());
        $this->assertSame(['Checkout refund', 'Voided invoice refund', 'Invoice payment', 'Overpayment'], $rows->pluck('label')->all());
        $this->assertStringContainsString('INV-0003', $rows[1]->details); // resolved through the receipt, voided invoice kept
        $this->assertStringContainsString('INV-0002', $rows[2]->details);
        $this->assertStringContainsString('INV-0001', $rows[3]->details);
        $this->assertSame([3000, 4000, 2000, 5000], $rows->pluck('balance_after_cents')->all());
    }

    public function test_later_pages_continue_the_running_balance(): void
    {
        Paginator::currentPageResolver(fn () => 2);

        $rows = app(WalletHistoryService::class)->forUser('tenant-user', 2)['transactions']->getCollection();

        $this->assertSame(['wt-2', 'wt-1'], $rows->pluck('id')->all());
        $this->assertSame([2000, 5000], $rows->pluck('balance_after_cents')->all());
    }

    public function test_user_without_a_wallet_has_an_empty_history(): void
    {
        $history = app(WalletHistoryService::class)->forUser('agent');

        $this->assertSame(0, $history['walletCents']);
        $this->assertSame(0, $history['transactions']->total());
    }

    public function test_only_the_managing_account_with_show_permission_can_open_a_wallet(): void
    {
        $tenant = Tenants::findOrFail('t1');
        $owner = Owners::findOrFail('o1');
        $history = app(WalletHistoryService::class);

        $this->actingAs(User::findOrFail('agent'));
        $tenantView = app(TenantsController::class)->wallet($tenant, $history);
        $this->assertSame('adminSide.wallets.transactions', $tenantView->name());
        $this->assertSame(['wt-4', 'wt-3', 'wt-2', 'wt-1'], $tenantView->getData()['transactions']->getCollection()->pluck('id')->all());
        $ownerView = app(OwnersController::class)->wallet($owner, $history);
        $this->assertSame('adminSide.wallets.transactions', $ownerView->name());
        $this->assertSame(['wt-x'], $ownerView->getData()['transactions']->getCollection()->pluck('id')->all());

        foreach (['other-agent', 'no-permission'] as $userId) {
            $this->actingAs(User::findOrFail($userId));
            $this->assertSame('errors.403', app(TenantsController::class)->wallet($tenant, $history)->name());
            $this->assertSame('errors.403', app(OwnersController::class)->wallet($owner, $history)->name());
        }
    }
}
