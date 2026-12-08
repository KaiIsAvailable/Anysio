<?php

namespace Tests\Feature;

use App\Models\{Invoice, Lease, LeaseCharge, User};
use App\Services\{InvoiceService, LeaseChargeService, RecurringInvoiceService, RefundService};
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Gate, Schema};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Lease page > Modify Lease Charges: brought-forward deposits, rent changes, removals. */
class LeaseChargeModificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['settings.payment_config.auto_pay_from_wallet' => false]);
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        Gate::before(fn () => true); // Permission checks belong to the controller, not this service.

        Schema::create('users', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('role'); $t->string('name')->nullable(); $t->timestamps();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('user_id'); $t->string('key'); $t->text('value');
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('leases', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('tenant_id')->default('tenant'); $t->string('parent_lease_id')->nullable();
            $t->date('start_date'); $t->date('end_date')->nullable();
            $t->string('status')->default('Renew'); $t->boolean('is_current')->default(true);
            foreach (['cancelled_at', 'checked_out_at', 'agreement_ended_at'] as $field) $t->date($field)->nullable();
            $t->timestamps();
        });
        Schema::create('fee_types', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('user_id'); $t->string('name'); $t->string('category')->default('rent');
            $t->boolean('is_active')->default(true); $t->boolean('is_system')->default(false); $t->timestamps();
        });
        Schema::create('lease_charges', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('lease_id'); $t->string('fee_type_id');
            $t->string('description')->default(''); $t->integer('amount')->default(120000);
            $t->string('charge_type')->default('recurring'); $t->string('frequency')->default('monthly');
            $t->boolean('is_active')->default(true); $t->integer('sort_order')->default(1);
            $t->date('next_billing_date')->nullable(); $t->date('effective_from')->nullable(); $t->date('effective_to')->nullable();
            $t->timestamps(); $t->softDeletes();
        });
        Schema::create('lease_charge_changes', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('lease_id'); $t->string('user_id')->nullable();
            $t->text('reason'); $t->json('changes'); $t->timestamps();
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->string('id')->primary();
            foreach (['lease_id', 'user_id', 'billable_type', 'billable_id', 'document_template_id', 'invoice_no', 'type', 'remarks', 'settlement_refund_id'] as $field) $t->string($field)->nullable();
            $t->date('period'); $t->date('due_date')->nullable(); $t->string('status')->default('unpaid');
            foreach (['total_amount', 'amount_paid', 'amount_balance'] as $field) $t->integer($field)->default(0);
            $t->timestamps(); $t->softDeletes();
        });
        Schema::create('invoice_items', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('invoice_id'); $t->string('lease_charge_id')->nullable();
            $t->string('fee_type_id'); $t->string('description')->default(''); $t->integer('amount')->default(0); $t->timestamps();
        });
        Schema::create('transactions', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('invoice_id');
            foreach (['amount_paid', 'amount_applied', 'amount_excess'] as $field) $t->integer($field)->default(0);
            foreach (['payment_method', 'transaction_ref', 'receipt_no', 'document_template_id', 'approved_by', 'remarks'] as $field) $t->string($field)->nullable();
            $t->date('payment_date')->nullable(); $t->timestamps();
        });
        Schema::create('transaction_allocations', function (Blueprint $t) {
            $t->id(); $t->string('invoice_item_id'); $t->integer('amount_cents');
        });
        Schema::create('refunds', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('lease_id'); $t->string('status'); $t->timestamps();
        });
        Schema::create('document_templates', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('user_id')->nullable(); $t->string('category'); $t->string('status'); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('document_sequences', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('user_id'); $t->string('category'); $t->text('sequence'); $t->timestamps();
        });

        DB::table('users')->insert(['id' => 'manager', 'role' => 'ownerAdmin', 'name' => 'Manager']);
        DB::table('leases')->insert([
            ['id' => 'old', 'start_date' => '2025-01-15', 'end_date' => '2026-01-14', 'status' => 'cancelled', 'is_current' => false, 'parent_lease_id' => null],
            ['id' => 'lease', 'start_date' => '2026-01-15', 'end_date' => '2027-01-14', 'status' => 'Renew', 'is_current' => true, 'parent_lease_id' => 'old'],
        ]);
        DB::table('fee_types')->insert([
            ['id' => 'rent', 'user_id' => 'manager', 'name' => 'Monthly Rental', 'category' => 'rent'],
            ['id' => 'deposit', 'user_id' => 'manager', 'name' => 'Security Deposit', 'category' => 'deposit'],
        ]);
        DB::table('lease_charges')->insert(['id' => 'rent-charge', 'lease_id' => 'lease', 'fee_type_id' => 'rent']);
        DB::table('settings')->insert(['user_id' => 'manager', 'key' => 'due_date_config',
            'value' => json_encode(['recurring_type' => 'both', 'recurring_feq' => 'after', 'recurring_feq_days' => 0, 'days' => 7])]);
        $this->travelTo(Carbon::parse('2026-12-08 10:00:00', config('app.timezone')));
    }

    private function modify(array $existing = [], array $added = [], string $reason = 'Correct keyed-in charges'): void
    {
        Model::withoutEvents(fn () => app(LeaseChargeService::class)->modify(
            Lease::findOrFail('lease'), User::findOrFail('manager'), $existing, $added, $reason));
    }

    private function billRent(string $period, int $amount = 120000, string $status = 'paid'): void
    {
        $id = 'inv-'.$period;
        DB::table('invoices')->insert(['id' => $id, 'lease_id' => 'lease', 'invoice_no' => $id, 'type' => 'rent',
            'period' => $period, 'status' => $status, 'total_amount' => $amount]);
        DB::table('invoice_items')->insert(['id' => 'item-'.$period, 'invoice_id' => $id, 'lease_charge_id' => 'rent-charge',
            'fee_type_id' => 'rent', 'amount' => $amount]);
    }

    private function deposit(): array
    {
        return ['kind' => 'deposit', 'fee_type_id' => 'deposit', 'amount' => '2400', 'deposit_mode' => 'brought_forward',
            'received_date' => '2025-01-10', 'reference' => 'OR-1188'];
    }

    public function test_brought_forward_deposit_is_paid_without_money_movement_and_counts_at_checkout(): void
    {
        $this->modify([], [$this->deposit()], 'Deposit collected before system cut-off');

        $charge = LeaseCharge::where('fee_type_id', 'deposit')->firstOrFail();
        $this->assertSame(LeaseCharge::TYPE_REFUNDABLE, $charge->charge_type);
        $this->assertSame(240000, $charge->amount);
        $invoice = Invoice::where('type', Invoice::TYPE_DEPOSIT_BROUGHT_FORWARD)->firstOrFail();
        $this->assertSame([Invoice::STATUS_PAID, 0, '2025-01-10'], [$invoice->status, $invoice->amount_balance, $invoice->due_date->toDateString()]);
        $payment = DB::table('transactions')->first();
        $this->assertSame(['Brought forward', 'OR-1188', 240000], [$payment->payment_method, $payment->transaction_ref, (int) $payment->amount_paid]);
        $this->assertSame(240000, app(RefundService::class)->getDepositCollectedCents(Lease::findOrFail('lease')));

        $change = DB::table('lease_charge_changes')->first();
        $this->assertSame('Deposit collected before system cut-off', $change->reason);
        $this->assertStringContainsString('already received on 10/01/2025', $change->changes);
    }

    public function test_voiding_a_brought_forward_deposit_removes_it_without_wallet_credit(): void
    {
        $this->modify([], [$this->deposit()]);
        $invoice = Invoice::where('type', Invoice::TYPE_DEPOSIT_BROUGHT_FORWARD)->firstOrFail();

        // No wallet tables exist here: a wallet credit would fail the void.
        Model::withoutEvents(fn () => app(InvoiceService::class)->voidInvoice($invoice, 'Keyed twice'));

        $this->assertSame(Invoice::STATUS_VOID, $invoice->fresh()->status);
        $this->assertFalse(LeaseCharge::where('fee_type_id', 'deposit')->firstOrFail()->is_active);
        $this->assertSame(0, app(RefundService::class)->getDepositCollectedCents(Lease::findOrFail('lease')));
    }

    public function test_rent_change_starts_a_new_line_and_billing_follows_effective_dates(): void
    {
        $this->billRent('2026-11-15');
        $this->modify(['rent-charge' => ['amount' => '1350', 'effective_from' => '2026-12-15']], [], 'Rent increase from December');

        $old = LeaseCharge::findOrFail('rent-charge');
        $new = LeaseCharge::where('amount', 135000)->firstOrFail();
        $this->assertSame(['2026-12-14', '2026-12-15'], [$old->effective_to->toDateString(), $new->effective_from->toDateString()]);

        $this->travelTo(Carbon::parse('2026-12-15 09:00:00', config('app.timezone')));
        $count = Model::withoutEvents(fn () => app(RecurringInvoiceService::class)->generate(
            Lease::findOrFail('lease'), User::findOrFail('manager'), true));
        $this->assertSame(1, $count);
        $this->assertSame(135000, Invoice::whereDate('period', '2026-12-15')->firstOrFail()->total_amount);
    }

    public function test_cannot_change_rent_for_a_period_already_invoiced(): void
    {
        $this->billRent('2026-12-15');
        $this->expectException(ValidationException::class);
        $this->modify(['rent-charge' => ['amount' => '1350', 'effective_from' => '2026-12-15']]);
    }

    public function test_only_never_invoiced_charges_can_be_removed(): void
    {
        DB::table('lease_charges')->insert(['id' => 'parking', 'lease_id' => 'lease', 'fee_type_id' => 'rent', 'amount' => 5000,
            'effective_from' => '2027-01-01']);
        $this->modify(['parking' => ['remove' => true]]);
        $this->assertSoftDeleted('lease_charges', ['id' => 'parking']);

        $this->billRent('2026-01-15');
        $this->expectException(ValidationException::class);
        $this->modify(['rent-charge' => ['remove' => true]]);
    }

    public function test_cancelled_or_old_terms_and_refunds_past_draft_are_locked(): void
    {
        DB::table('refunds')->insert(['id' => 'refund', 'lease_id' => 'lease', 'status' => 'pending']);
        try {
            $this->modify([], [$this->deposit()]);
            $this->fail('A pending refund must lock charges.');
        } catch (ValidationException) {
            $this->assertSame(0, LeaseCharge::where('fee_type_id', 'deposit')->count());
        }

        DB::table('refunds')->delete();
        DB::table('leases')->where('id', 'lease')->update(['is_current' => false]);
        $this->expectException(ValidationException::class);
        $this->modify([], [$this->deposit()]);
    }
}
