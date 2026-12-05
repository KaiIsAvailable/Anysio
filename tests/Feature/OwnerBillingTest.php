<?php

namespace Tests\Feature;

use App\Models\{Invoice, Property, Room, Unit, User};
use App\Services\{InvoiceService, InvoiceTableService, OwnerBillingService, SettingService};
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema, Validator};
use Tests\TestCase;

class OwnerBillingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        // Explicit, disposable fixtures: no migrations, seeders, or production connections.
        foreach ([
            'users' => ['name', 'role', 'email', 'created_by', 'owner_id'],
            'owners' => ['user_id', 'agent_id', 'phone', 'company_name', 'address', 'postcode', 'city', 'state'],
            'tenants' => ['user_id', 'created_by'],
            'properties' => ['owner_id', 'created_by', 'name', 'status'],
            'units' => ['owner_id', 'property_id', 'unit_no', 'status', 'created_by'],
            'rooms' => ['owner_id', 'unit_id', 'room_no', 'status', 'created_by'],
            'leases' => ['tenant_id', 'leasable_type', 'leasable_id'],
            'invoices' => ['parent_id', 'lease_id', 'user_id', 'billed_to', 'context', 'type', 'billable_type', 'billable_id', 'invoice_no', 'document_template_id', 'period', 'due_date', 'status', 'remarks'],
            'invoice_items' => ['invoice_id', 'fee_type_id', 'lease_charge_id', 'description'],
            'fee_types' => ['user_id', 'name', 'category'],
            'document_templates' => ['user_id', 'category', 'status', 'title', 'html_template'],
            'document_sequences' => ['user_id', 'category', 'sequence'],
            'transactions' => ['invoice_id', 'payment_method', 'transaction_ref', 'receipt_no', 'document_template_id', 'payment_date', 'approved_by', 'remarks'],
            'wallets' => ['user_id', 'reserved_refund_id'], 'wallet_transactions' => ['wallet_id', 'type', 'reference_id', 'remarks'],
            'audit_logs' => ['user_id', 'event', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'ip_address', 'user_agent'],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($table, $columns) {
                $t->string('id')->primary(); $t->timestamps();
                foreach ($columns as $column) $t->text($column)->nullable();
                if (in_array($table, ['invoices', 'transactions'])) $t->softDeletes();
                foreach (match ($table) {
                    'invoices' => ['total_amount', 'amount_paid', 'amount_balance'],
                    'transactions' => ['amount_paid', 'amount_applied', 'amount_excess'],
                    'invoice_items', 'wallet_transactions' => ['amount'], 'wallets' => ['balance'], default => [],
                } as $column) $t->bigInteger($column)->default(0);
                if ($table === 'fee_types') { $t->boolean('is_system')->default(false); $t->boolean('is_active')->default(true); }
            });
        }
        Schema::create('leasable_owners', function (Blueprint $t) {
            $t->string('leasable_type'); $t->string('leasable_id'); $t->string('owner_id');
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('user_id'); $t->string('key'); $t->text('value'); $t->boolean('is_active')->default(true); $t->timestamps();
        });

        DB::table('users')->insert([
            ['id' => 'agent', 'role' => 'agentAdmin', 'name' => 'Agent', 'email' => 'agent@test.test', 'created_by' => null],
            ['id' => 'other-agent', 'role' => 'agentAdmin', 'name' => 'Other Agent', 'email' => 'other@test.test', 'created_by' => null],
            ['id' => 'owner', 'role' => 'owner', 'name' => 'Olivia Owner', 'email' => 'olivia@test.test', 'created_by' => 'agent'],
            ['id' => 'co-owner', 'role' => 'owner', 'name' => 'Colin Co', 'email' => 'colin@test.test', 'created_by' => 'agent'],
            ['id' => 'room-owner', 'role' => 'owner', 'name' => 'Rita Room', 'email' => 'rita@test.test', 'created_by' => 'agent'],
            ['id' => 'foreign-owner', 'role' => 'owner', 'name' => 'Frank', 'email' => 'frank@test.test', 'created_by' => 'other-agent'],
        ]);
        DB::table('owners')->insert([
            ['id' => 'o1', 'user_id' => 'owner', 'agent_id' => 'agent', 'phone' => '0123456789'],
            ['id' => 'o2', 'user_id' => 'co-owner', 'agent_id' => 'agent', 'phone' => null],
            ['id' => 'o3', 'user_id' => 'room-owner', 'agent_id' => 'agent', 'phone' => null],
            ['id' => 'o4', 'user_id' => 'foreign-owner', 'agent_id' => 'other-agent', 'phone' => null],
        ]);
        DB::table('properties')->insert([
            ['id' => 'p1', 'owner_id' => 'owner', 'created_by' => 'agent', 'name' => 'Sunrise', 'status' => 'Active'],
            ['id' => 'p2', 'owner_id' => 'foreign-owner', 'created_by' => 'other-agent', 'name' => 'Elsewhere', 'status' => 'Active'],
        ]);
        DB::table('units')->insert([
            ['id' => 'u1', 'owner_id' => 'owner', 'property_id' => 'p1', 'unit_no' => 'A-1', 'status' => 'Vacant', 'created_by' => 'agent'],
            ['id' => 'u2', 'owner_id' => 'owner', 'property_id' => 'p1', 'unit_no' => 'A-2', 'status' => 'Inactive', 'created_by' => 'agent'],
            ['id' => 'u3', 'owner_id' => 'foreign-owner', 'property_id' => 'p2', 'unit_no' => 'B-1', 'status' => 'Vacant', 'created_by' => 'other-agent'],
        ]);
        DB::table('rooms')->insert([
            ['id' => 'r1', 'owner_id' => null, 'unit_id' => 'u1', 'room_no' => 'R1', 'status' => 'Vacant', 'created_by' => 'agent'],
            ['id' => 'r2', 'owner_id' => 'room-owner', 'unit_id' => 'u1', 'room_no' => 'R2', 'status' => 'Vacant', 'created_by' => 'agent'],
        ]);
        DB::table('leasable_owners')->insert([
            ['leasable_type' => Unit::class, 'leasable_id' => 'u1', 'owner_id' => 'owner'],
            ['leasable_type' => Unit::class, 'leasable_id' => 'u1', 'owner_id' => 'co-owner'],
        ]);
        DB::table('fee_types')->insert([
            ['id' => 'mgmt', 'user_id' => 'agent', 'name' => 'Management Fee', 'category' => 'management'],
            ['id' => 'sink', 'user_id' => 'agent', 'name' => 'Sinking Fund', 'category' => 'management'],
            ['id' => 'foreign-fee', 'user_id' => 'other-agent', 'name' => 'Other Fee', 'category' => 'management'],
        ]);
        DB::table('document_templates')->insert([
            ['id' => 'invoice-template', 'user_id' => 'agent', 'category' => 'invoice', 'status' => 'active'],
            ['id' => 'receipt-template', 'user_id' => 'agent', 'category' => 'receipt', 'status' => 'active'],
        ]);
        DB::table('settings')->insert([
            'user_id' => 'agent', 'key' => 'processing_fee_config', 'is_active' => false,
            'value' => json_encode(config('settings.processing_fee_config')),
        ]);
        $this->rules([['targets' => ['unit'], 'fee_type_id' => 'mgmt', 'amount' => 10000, 'billing_day' => 1]]);
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00', config('app.timezone')));
    }

    private function rules(array $rules, bool $active = true): void
    {
        DB::table('settings')->updateOrInsert(['user_id' => 'agent', 'key' => OwnerBillingService::SETTING_KEY],
            ['value' => json_encode(['rules' => $rules]), 'is_active' => $active]);
    }

    private function generate(bool $dryRun = false): int
    {
        return Model::withoutEvents(fn () => app(OwnerBillingService::class)->generate(User::findOrFail('agent'), dryRun: $dryRun));
    }

    public function test_bills_each_active_unit_owner_once_on_the_billing_day_with_owner_snapshot(): void
    {
        $this->assertSame(1, $this->generate(true));
        $this->assertSame(0, Invoice::count());

        $this->assertSame(1, $this->generate());
        $invoice = Invoice::sole();
        $this->assertSame(Invoice::CONTEXT_OWNER, $invoice->context);
        $this->assertSame(Invoice::TYPE_OWNER_CHARGE, $invoice->type);
        $this->assertSame([Unit::class, 'u1', 'owner'], [$invoice->billable_type, $invoice->billable_id, $invoice->user_id]);
        $this->assertNull($invoice->lease_id);
        $this->assertSame(10000, $invoice->total_amount);
        $this->assertSame('2026-12-01', $invoice->period->toDateString());
        $this->assertSame('2026-12-08', $invoice->due_date->toDateString());
        $this->assertSame('invoice-template', $invoice->document_template_id);
        $this->assertSame('Olivia Owner', $invoice->billed_to['name']);
        $this->assertSame('0123456789', $invoice->billed_to['phone']);
        $this->assertSame(['Colin Co'], $invoice->billed_to['co_owners']);
        $this->assertSame('Unit A-1', $invoice->billed_to['place']);
        $this->assertSame([['mgmt', 10000]], $invoice->items->map(fn ($i) => [$i->fee_type_id, $i->amount])->all());

        // Same day again, voided or not, never bills twice. Other days do nothing.
        $invoice->update(['status' => Invoice::STATUS_VOID]);
        $this->assertSame(0, $this->generate());
        $this->travelTo(Carbon::parse('2026-12-02'));
        $this->assertSame(0, $this->generate());
        $this->travelTo(Carbon::parse('2027-01-01'));
        $this->assertSame(1, $this->generate());
    }

    public function test_targets_group_rules_and_rooms_fall_back_to_the_unit_owner(): void
    {
        $this->rules([
            ['targets' => ['property', 'unit', 'room'], 'fee_type_id' => 'mgmt', 'amount' => 10000, 'billing_day' => 1],
            ['targets' => ['unit'], 'fee_type_id' => 'sink', 'amount' => 2500, 'billing_day' => 1],
            ['targets' => ['unit'], 'fee_type_id' => 'mgmt', 'amount' => 999, 'billing_day' => 15],
        ]);
        // Property p1, unit u1 (u2 is inactive), rooms r1 and r2. Other account's places are untouched.
        $this->assertSame(4, $this->generate());
        $byPlace = Invoice::with('items')->get()->keyBy('billable_id');
        $this->assertEqualsCanonicalizing(['p1', 'u1', 'r1', 'r2'], $byPlace->keys()->all());
        $this->assertSame(12500, $byPlace['u1']->total_amount);
        $this->assertEqualsCanonicalizing(['mgmt', 'sink'], $byPlace['u1']->items->pluck('fee_type_id')->all());
        $this->assertSame('owner', $byPlace['r1']->user_id);
        $this->assertSame('room-owner', $byPlace['r2']->user_id);
        $this->assertSame(Property::class, $byPlace['p1']->billable_type);
        $this->assertSame(Room::class, $byPlace['r2']->billable_type);
    }

    public function test_disabled_setting_or_inactive_fee_type_generates_nothing(): void
    {
        $this->rules([['targets' => ['unit'], 'fee_type_id' => 'mgmt', 'amount' => 10000, 'billing_day' => 1]], false);
        $this->assertSame(0, $this->generate());
        $this->rules([['targets' => ['unit'], 'fee_type_id' => 'mgmt', 'amount' => 10000, 'billing_day' => 1]]);
        DB::table('fee_types')->where('id', 'mgmt')->update(['is_active' => false]);
        $this->assertSame(0, $this->generate());
        $this->assertSame(0, Invoice::count());
    }

    public function test_new_owner_invoice_is_auto_paid_from_the_owner_wallet(): void
    {
        DB::table('wallets')->insert(['id' => 'w', 'user_id' => 'owner', 'balance' => 4000]);
        $this->assertSame(1, $this->generate());
        $invoice = Invoice::sole();
        $this->assertSame([4000, 6000, Invoice::STATUS_PARTIAL], [$invoice->amount_paid, $invoice->amount_balance, $invoice->status]);
        $this->assertSame(0, (int) DB::table('wallets')->where('id', 'w')->value('balance'));
        $this->assertSame('Wallet', DB::table('transactions')->where('invoice_id', $invoice->id)->value('payment_method'));
    }

    public function test_auto_pay_can_be_turned_off(): void
    {
        DB::table('wallets')->insert(['id' => 'w', 'user_id' => 'owner', 'balance' => 4000]);
        DB::table('settings')->insert(['user_id' => 'agent', 'key' => 'payment_config', 'is_active' => true,
            'value' => json_encode(['allow_unpaid_penalty' => false, 'auto_pay_from_wallet' => false])]);
        $this->generate();
        $this->assertSame(10000, Invoice::sole()->amount_balance);
        $this->assertSame(4000, (int) DB::table('wallets')->where('id', 'w')->value('balance'));
    }

    public function test_owner_overpayment_goes_to_owner_wallet_and_settles_earlier_owner_invoice(): void
    {
        $this->generate();
        $first = Invoice::sole();
        $this->travelTo(Carbon::parse('2027-01-01 08:00:00'));
        $this->generate();
        $second = Invoice::where('id', '!=', $first->id)->sole();
        $this->actingAs(User::findOrFail('agent'));

        Model::withoutEvents(fn () => app(InvoiceService::class)->recordPayment($second, [
            'amount_paid' => 250, 'payment_method' => 'Cash', 'payment_date' => '2027-01-01', 'transaction_ref' => null,
        ]));

        $this->assertSame(Invoice::STATUS_PAID, $second->fresh()->status);
        $this->assertSame(Invoice::STATUS_PAID, $first->fresh()->status);
        $this->assertSame(5000, (int) DB::table('wallets')->where('user_id', 'owner')->value('balance'));
    }

    public function test_owner_invoices_are_visible_only_to_the_managing_account(): void
    {
        $this->generate();
        $id = Invoice::sole()->id;
        $this->assertTrue(Invoice::query()->visibleTo('agent', 'agent')->whereKey($id)->exists());
        $this->assertFalse(Invoice::query()->visibleTo('other-agent', 'other-agent')->whereKey($id)->exists());
    }

    public function test_place_invoice_list_shows_owner_and_lease_invoices_of_that_place_only(): void
    {
        $this->rules([['targets' => ['unit', 'room'], 'fee_type_id' => 'mgmt', 'amount' => 10000, 'billing_day' => 1]]);
        $this->generate();
        DB::table('leases')->insert(['id' => 'l1', 'tenant_id' => null, 'leasable_type' => Room::class, 'leasable_id' => 'r2']);
        DB::table('invoices')->insert(['id' => 'lease-inv', 'lease_id' => 'l1', 'context' => 'tenant', 'type' => 'rent',
            'invoice_no' => 'INV-L1', 'status' => 'unpaid', 'total_amount' => 500, 'amount_balance' => 500, 'created_at' => now()]);

        $ids = fn ($place) => Invoice::query()->forPlace($place)->pluck('billable_id', 'invoice_no')->all();
        $this->assertSame(['u1'], array_values($ids(Unit::findOrFail('u1'))));
        $this->assertCount(2, $ids(Room::findOrFail('r2')));
        $this->assertArrayHasKey('INV-L1', $ids(Room::findOrFail('r2')));
        $this->assertSame([], $ids(Unit::findOrFail('u3')));

        $mine = app(InvoiceTableService::class)->placePage(Unit::findOrFail('u1'), 'agent', 'agent', false);
        $this->assertSame(1, $mine['pagination']['total']);
        $this->assertSame('Owner charge: Unit A-1', $mine['invoices'][0]['tenant']['context']);
        $this->assertSame(route('admin.owners.show', 'o1'), $mine['invoices'][0]['tenant']['url']);
        $this->assertSame(route('admin.units.show', 'u1'), $mine['invoices'][0]['tenant']['context_url']);
        $room = collect(app(InvoiceTableService::class)->placePage(Room::findOrFail('r2'), 'agent', 'agent', false)['invoices'])->keyBy('invoice_no');
        $this->assertSame(route('admin.rooms.show', 'r2'), $room['INV-L1']['tenant']['context_url']);
        $this->assertSame(0, app(InvoiceTableService::class)->placePage(Unit::findOrFail('u1'), 'other-agent', 'other-agent', false)['pagination']['total']);
    }

    public function test_settings_rules_are_validated_and_stored_in_cents(): void
    {
        $rules = OwnerBillingService::validationRules('agent') + ['is_active.owner_billing_config' => ['required', 'boolean']];
        $valid = ['owner_billing_config' => ['rules' => [
            ['targets' => ['unit', 'room'], 'fee_type_id' => 'mgmt', 'amount' => '100.50', 'billing_day' => '1'],
        ]], 'is_active' => ['owner_billing_config' => '1']];
        $this->assertTrue(Validator::make($valid, $rules)->passes());
        foreach ([
            ['fee_type_id' => 'foreign-fee'], ['targets' => ['lease']], ['amount' => '0'], ['billing_day' => '29'], ['targets' => []],
        ] as $change) {
            $input = $valid;
            $input['owner_billing_config']['rules'][0] = array_merge($input['owner_billing_config']['rules'][0], $change);
            $this->assertTrue(Validator::make($input, $rules)->fails(), json_encode($change));
        }

        app(SettingService::class)->saveOwnerBillingSettings('agent', $valid['owner_billing_config']['rules'], true);
        $this->assertSame([['targets' => ['unit', 'room'], 'fee_type_id' => 'mgmt', 'amount' => 10050, 'billing_day' => 1]],
            data_get(app(SettingService::class)->getEffectiveSettings('agent'), 'owner_billing_config.value.rules'));
        app(SettingService::class)->saveOwnerBillingSettings('agent', [], true);
        $this->assertSame([], data_get(app(SettingService::class)->getEffectiveSettings('agent'), 'owner_billing_config.value.rules'));
    }
}
