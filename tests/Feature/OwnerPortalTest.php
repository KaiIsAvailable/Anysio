<?php

namespace Tests\Feature;

use App\Http\Controllers\OwnerPortalController;
use App\Models\{Room, Unit, User};
use App\Services\{LandingPageService, OwnerPortalService};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Gate, Schema, View};
use Tests\TestCase;

class OwnerPortalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        // Explicit, disposable fixtures: no migrations, seeders, or production connections.
        foreach ([
            'users' => ['name', 'role', 'email', 'created_by'],
            'owners' => ['user_id', 'agent_id'],
            'tenants' => ['user_id', 'created_by'],
            'properties' => ['owner_id', 'created_by', 'name', 'address', 'postcode', 'city', 'state', 'status'],
            'units' => ['owner_id', 'property_id', 'unit_no', 'status', 'created_by'],
            'rooms' => ['unit_id', 'room_no', 'status', 'created_by'], // rooms have no owner column
            'leases' => ['tenant_id', 'leasable_type', 'leasable_id', 'status', 'start_date', 'end_date', 'cancelled_at'],
            'invoices' => ['lease_id', 'user_id', 'billed_to', 'context', 'type', 'billable_type', 'billable_id', 'invoice_no', 'document_template_id', 'period', 'due_date', 'status', 'remarks'],
            'invoice_items' => ['invoice_id', 'fee_type_id', 'description'],
            'fee_types' => ['user_id', 'name'],
            'document_templates' => ['user_id', 'category', 'html_template'],
            'transactions' => ['invoice_id', 'receipt_no', 'document_template_id', 'payment_date', 'payment_method', 'transaction_ref', 'approved_by'],
            'wallets' => ['user_id'],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($table, $columns) {
                $t->string('id')->primary(); $t->timestamps();
                foreach ($columns as $column) $t->text($column)->nullable();
                if (in_array($table, ['invoices', 'transactions'])) $t->softDeletes();
                if ($table === 'leases') $t->boolean('is_current')->default(true);
                foreach (match ($table) {
                    'invoices' => ['total_amount', 'amount_paid', 'amount_balance'],
                    'transactions' => ['amount_paid'], 'invoice_items' => ['amount'], 'wallets' => ['balance'], default => [],
                } as $column) $t->bigInteger($column)->default(0);
            });
        }
        Schema::create('leasable_owners', function (Blueprint $t) {
            $t->string('leasable_type'); $t->string('leasable_id'); $t->string('owner_id');
        });

        DB::table('users')->insert([
            ['id' => 'agent', 'role' => 'agentAdmin', 'name' => 'Agent', 'email' => 'agent@test.test', 'created_by' => null],
            ['id' => 'owner', 'role' => 'owner', 'name' => 'Olivia Owner', 'email' => 'olivia@test.test', 'created_by' => 'agent'],
            ['id' => 'frank', 'role' => 'owner', 'name' => 'Frank Other', 'email' => 'frank@test.test', 'created_by' => 'agent'],
            ['id' => 'agent-owner', 'role' => 'agentAdmin', 'name' => 'Agent Who Owns', 'email' => 'ao@test.test', 'created_by' => null],
            ['id' => 'tina', 'role' => 'tenant', 'name' => 'Tina Tenant', 'email' => 'tina@test.test', 'created_by' => 'agent'],
            ['id' => 'tom', 'role' => 'tenant', 'name' => 'Tom Tenant', 'email' => 'tom@test.test', 'created_by' => 'agent'],
            ['id' => 'zed', 'role' => 'tenant', 'name' => 'Zed Hidden', 'email' => 'zed@test.test', 'created_by' => 'agent'],
        ]);
        DB::table('owners')->insert([
            ['id' => 'o1', 'user_id' => 'owner', 'agent_id' => 'agent'],
            ['id' => 'o2', 'user_id' => 'frank', 'agent_id' => 'agent'],
            ['id' => 'o3', 'user_id' => 'agent-owner', 'agent_id' => 'agent'],
        ]);
        DB::table('tenants')->insert([
            ['id' => 't-tina', 'user_id' => 'tina', 'created_by' => 'agent'],
            ['id' => 't-tom', 'user_id' => 'tom', 'created_by' => 'agent'],
            ['id' => 't-zed', 'user_id' => 'zed', 'created_by' => 'agent'],
        ]);
        DB::table('properties')->insert([
            ['id' => 'p1', 'owner_id' => 'owner', 'created_by' => 'agent', 'name' => 'Sunrise', 'address' => '1 Jalan Satu', 'postcode' => '50000', 'city' => 'Kuala Lumpur', 'state' => null, 'status' => 'Occupied'],
            ['id' => 'p2', 'owner_id' => 'frank', 'created_by' => 'agent', 'name' => 'Elsewhere', 'address' => null, 'postcode' => null, 'city' => null, 'state' => null, 'status' => 'Vacant'],
        ]);
        DB::table('units')->insert([
            ['id' => 'u1', 'owner_id' => null, 'property_id' => 'p1', 'unit_no' => 'A-1', 'status' => 'Occupied', 'created_by' => 'agent'],    // follows the property owner
            ['id' => 'u2', 'owner_id' => 'frank', 'property_id' => 'p1', 'unit_no' => 'A-2', 'status' => 'Occupied', 'created_by' => 'agent'], // someone else's unit
            ['id' => 'u3', 'owner_id' => 'frank', 'property_id' => 'p2', 'unit_no' => 'B-1', 'status' => 'Vacant', 'created_by' => 'agent'],   // co-owned
            ['id' => 'u4', 'owner_id' => 'owner', 'property_id' => 'p2', 'unit_no' => 'B-2', 'status' => 'Vacant', 'created_by' => 'agent'],
        ]);
        DB::table('rooms')->insert([
            ['id' => 'r1', 'unit_id' => 'u1', 'room_no' => 'R1', 'status' => 'Occupied', 'created_by' => 'agent'],
            ['id' => 'r2', 'unit_id' => 'u3', 'room_no' => 'R2', 'status' => 'Vacant', 'created_by' => 'agent'],
            ['id' => 'r3', 'unit_id' => 'u2', 'room_no' => 'R3', 'status' => 'Occupied', 'created_by' => 'agent'],
            ['id' => 'r4', 'unit_id' => 'u2', 'room_no' => 'R4', 'status' => 'Occupied', 'created_by' => 'agent'],
        ]);
        DB::table('leasable_owners')->insert([
            ['leasable_type' => Unit::class, 'leasable_id' => 'u3', 'owner_id' => 'frank'],
            ['leasable_type' => Unit::class, 'leasable_id' => 'u3', 'owner_id' => 'owner'],
            ['leasable_type' => Room::class, 'leasable_id' => 'r3', 'owner_id' => 'owner'], // a room linked to the owner inside Frank's unit
        ]);
        $lease = fn (string $id, string $tenant, string $type, string $place, array $extra = []) => array_merge([
            'id' => $id, 'tenant_id' => $tenant, 'leasable_type' => $type, 'leasable_id' => $place, 'status' => 'New',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'cancelled_at' => null, 'is_current' => true,
        ], $extra);
        DB::table('leases')->insert([
            $lease('l-tina', 't-tina', Room::class, 'r1'),
            $lease('l-tom', 't-tom', Room::class, 'r3', ['status' => 'Renew', 'start_date' => '2026-03-01', 'end_date' => '2027-02-28']),
            $lease('l-frank', 't-zed', Room::class, 'r4'),                                   // inside Frank's unit
            $lease('l-ended', 't-zed', Unit::class, 'u4', ['status' => 'End']),
            $lease('l-cancelled', 't-zed', Unit::class, 'u1', ['cancelled_at' => '2026-02-01']),
            $lease('l-old', 't-zed', Room::class, 'r2', ['is_current' => false]),
        ]);

        DB::table('fee_types')->insert(['id' => 'mgmt', 'user_id' => 'agent', 'name' => 'Management Fee']);
        DB::table('document_templates')->insert([
            ['id' => 'inv-tpl', 'user_id' => 'agent', 'category' => 'invoice', 'html_template' => '<p>{{invoice_no}}</p>'],
            ['id' => 'rcpt-tpl', 'user_id' => 'agent', 'category' => 'receipt', 'html_template' => '<p>{{receipt_no}}</p>'],
        ]);
        $invoice = fn (string $id, string $userId, string $status, int $total, int $paid, array $extra = []) => array_merge([
            'id' => $id, 'lease_id' => null, 'user_id' => $userId, 'billed_to' => null, 'context' => 'owner', 'type' => 'owner_charge',
            'billable_type' => Unit::class, 'billable_id' => 'u4', 'invoice_no' => strtoupper($id), 'document_template_id' => 'inv-tpl',
            'period' => '2026-12-01', 'due_date' => '2026-12-08', 'status' => $status, 'remarks' => null,
            'total_amount' => $total, 'amount_paid' => $paid, 'amount_balance' => $total - $paid, 'deleted_at' => null,
        ], $extra);
        DB::table('invoices')->insert([
            $invoice('inv-unpaid', 'owner', 'unpaid', 10000, 0),
            $invoice('inv-partial', 'owner', 'partial', 5000, 2500, ['period' => '2026-11-01']),
            $invoice('inv-paid', 'owner', 'paid', 5000, 5000, ['period' => '2026-10-01']),
            $invoice('inv-frank', 'frank', 'unpaid', 7000, 0),
            $invoice('inv-tenant', 'owner', 'unpaid', 9000, 0, ['context' => 'tenant', 'type' => 'rent']),
            $invoice('inv-deleted', 'owner', 'unpaid', 3000, 0, ['deleted_at' => now()]),
        ]);
        DB::table('invoice_items')->insert(['id' => 'item-1', 'invoice_id' => 'inv-unpaid', 'fee_type_id' => 'mgmt', 'description' => 'December', 'amount' => 10000]);
        DB::table('transactions')->insert(['id' => 'tx-1', 'invoice_id' => 'inv-paid', 'receipt_no' => 'RCPT-1', 'document_template_id' => 'rcpt-tpl',
            'payment_date' => '2026-10-05', 'payment_method' => 'cash', 'transaction_ref' => null, 'approved_by' => 'agent', 'amount_paid' => 5000, 'deleted_at' => null]);
        DB::table('wallets')->insert(['id' => 'w1', 'user_id' => 'owner', 'balance' => 1234]);
    }

    public function test_owner_sees_own_and_co_owned_places_with_current_tenants_only(): void
    {
        $rows = app(OwnerPortalService::class)->places(User::findOrFail('owner'));

        $this->assertSame(['Room R3, Unit A-2, Sunrise', 'Sunrise', 'Unit B-1, Elsewhere', 'Unit B-2, Elsewhere'], $rows->pluck('name')->all());
        $this->assertSame(['Room', 'Property', 'Unit', 'Unit'], $rows->pluck('type')->all());

        $tenants = $rows->mapWithKeys(fn ($row) => [$row['name'] => $row['tenancies']->map(fn ($t) => $t['tenant'].' @ '.$t['place'])->all()])->all();
        $this->assertSame([
            'Room R3, Unit A-2, Sunrise' => ['Tom Tenant @ Room R3, Unit A-2, Sunrise'],
            // Frank's own unit A-2 and its room R4 stay hidden, so do cancelled, ended and old leases.
            'Sunrise' => ['Tina Tenant @ Room R1, Unit A-1, Sunrise'],
            'Unit B-1, Elsewhere' => [],
            'Unit B-2, Elsewhere' => [],
        ], $tenants);
        $this->assertSame('01/03/2026', $rows[0]['tenancies'][0]['start']->format('d/m/Y'));
        $this->assertSame('1 Jalan Satu, 50000 Kuala Lumpur', $rows[1]['address']);
    }

    public function test_owner_invoices_are_only_their_own_owner_bills(): void
    {
        $portal = app(OwnerPortalService::class);
        $owner = User::findOrFail('owner');

        $this->assertSame(['inv-unpaid', 'inv-partial', 'inv-paid'], $portal->invoices($owner)->pluck('id')->all());
        $this->assertSame(12500, $portal->outstandingCents($owner));
        $this->assertSame(['inv-frank'], $portal->invoices(User::findOrFail('frank'))->pluck('id')->all());
    }

    public function test_dashboard_shows_totals_and_the_most_urgent_messages_first(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-10 09:00:00'));
        $data = app(OwnerPortalService::class)->dashboard(User::findOrFail('owner'));

        $this->assertSame([4, 2, 2, 12500, 1234], [$data['placeCount'], $data['rentedCount'], $data['vacantCount'], $data['outstandingCents'], $data['walletCents']]);
        $this->assertSame(['danger', 'info', 'info'], array_column($data['alerts'], 'level'));
        $this->assertSame('2 overdue invoices', $data['alerts'][0]['title']);
        $this->assertStringContainsString('RM 125.00', $data['alerts'][0]['detail']);
        $this->assertSame('Room R1, Unit A-1, Sunrise: lease ends 31/12/2026', $data['alerts'][1]['title']);
        $this->assertStringContainsString('Tina Tenant', $data['alerts'][1]['detail']);
        $this->assertSame('2 places without a tenant', $data['alerts'][2]['title']);
        $this->assertSame('inv-unpaid', $data['nextInvoice']->id);

        // Before the due date the same bills are listed one by one as due soon.
        $this->travelTo(\Carbon\Carbon::parse('2026-12-05 09:00:00'));
        $soon = app(OwnerPortalService::class)->dashboard(User::findOrFail('owner'));
        $this->assertSame(['warning', 'warning', 'info', 'info'], array_column($soon['alerts'], 'level'));
        $this->assertStringContainsString('is due 08/12/2026', $soon['alerts'][0]['title']);

        // Each owner's totals only count their own bills.
        $frank = app(OwnerPortalService::class)->dashboard(User::findOrFail('frank'));
        $this->assertSame(7000, $frank['outstandingCents']);
    }

    public function test_access_follows_the_owner_profile_not_the_role(): void
    {
        $this->assertTrue(Gate::forUser(User::findOrFail('owner'))->allows('owner-portal'));
        $this->assertTrue(Gate::forUser(User::findOrFail('agent-owner'))->allows('owner-portal'));
        $this->assertFalse(Gate::forUser(User::findOrFail('agent'))->allows('owner-portal'));
        $this->assertFalse(Gate::forUser(User::findOrFail('tina'))->allows('owner-portal'));
        $this->assertSame('owner-portal.dashboard', app(LandingPageService::class)->routeFor(User::findOrFail('owner')));

        foreach (['agent', 'tina'] as $userId) {
            $this->actingAs(User::findOrFail($userId));
            $request = Request::create('/my/properties');
            $request->setUserResolver(fn () => User::findOrFail($userId));
            $this->assertSame('errors.403', app(OwnerPortalController::class)->properties($request)->name());
            $this->assertSame('errors.403', app(OwnerPortalController::class)->invoices($request)->name());
            $this->assertSame('errors.403', app(OwnerPortalController::class)->dashboard($request)->name());
        }
    }

    public function test_pages_render_for_the_owner(): void
    {
        // Render the page bodies inside a bare layout: the full app layout needs the whole schema.
        $layout = sys_get_temp_dir().'/owner-portal-layout-'.getmypid();
        @mkdir($layout.'/layouts', 0777, true);
        file_put_contents($layout.'/layouts/app.blade.php', '{{ $slot }}');
        View::getFinder()->prependLocation($layout);

        $owner = User::findOrFail('owner');
        $this->actingAs($owner);
        $request = Request::create('/my/properties');
        $request->setUserResolver(fn () => $owner);

        $dashboard = app(OwnerPortalController::class)->dashboard($request)->render();
        $this->assertStringContainsString('Important Messages', $dashboard);
        $this->assertStringContainsString('RM 12.34', $dashboard);
        $this->assertStringContainsString('INV-UNPAID', $dashboard);

        $properties = app(OwnerPortalController::class)->properties($request)->render();
        $this->assertStringContainsString('Tina Tenant', $properties);
        $this->assertStringContainsString('01/01/2026', $properties);
        $this->assertStringNotContainsString('Zed Hidden', $properties);
        $this->assertStringNotContainsString('tina@test.test', $properties);

        $invoices = app(OwnerPortalController::class)->invoices($request)->render();
        $this->assertStringContainsString('INV-UNPAID', $invoices);
        $this->assertStringContainsString('RCPT-1', $invoices);
        $this->assertStringContainsString('RM 125.00', $invoices);
        $this->assertStringContainsString('RM 12.34', $invoices);
        $this->assertStringContainsString('Unit B-2, Elsewhere', $invoices);
        $this->assertStringNotContainsString('INV-FRANK', $invoices);
        $this->assertStringNotContainsString('INV-TENANT', $invoices);

        @unlink($layout.'/layouts/app.blade.php');
    }
}
