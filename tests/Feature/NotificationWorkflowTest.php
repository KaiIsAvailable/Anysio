<?php

namespace Tests\Feature;

use App\Models\{Invoice, Lease, Notification, NotificationRecipient, Property, User};
use App\Observers\InvoiceObserver;
use App\Services\{NotificationService, SettingService};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class NotificationWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        config(['webpush.public_key' => null]);
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('user_id'); $t->string('key'); $t->json('value'); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('users', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('role'); $t->timestamps();
        });
        Schema::create('owners', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('user_id'); $t->string('agent_id')->nullable();
        });
        Schema::create('properties', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('name'); $t->string('owner_id'); $t->string('created_by');
        });
        Schema::create('tenants', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('user_id'); $t->string('created_by');
        });
        Schema::create('leases', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('tenant_id'); $t->string('leasable_type'); $t->string('leasable_id');
            $t->string('status')->default('New'); $t->boolean('is_current')->default(true);
            $t->boolean('is_pending_renewal')->default(false); $t->date('end_date');
            foreach (['cancelled_at', 'checked_out_at', 'agreement_ended_at'] as $field) $t->date($field)->nullable();
            $t->timestamps();
        });
        Schema::create('user_management', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('user_id'); $t->softDeletes();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('created_by')->nullable();
            $t->string('type'); $t->string('title'); $t->json('data'); $t->timestamps();
        });
        Schema::create('notification_recipients', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('notification_id'); $t->string('user_id');
            $t->timestamp('read_at')->nullable(); $t->timestamps();
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('lease_id')->nullable(); $t->string('user_id')->nullable();
            $t->string('context')->nullable(); $t->string('type')->default('rent'); $t->string('invoice_no');
            $t->string('status')->default('unpaid'); $t->integer('total_amount')->default(10000);
            $t->timestamps(); $t->softDeletes();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->string('id')->primary();
            foreach (['user_id', 'event', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'ip_address', 'user_agent'] as $field) $t->text($field)->nullable();
            $t->timestamps();
        });
        foreach (['manager' => 'ownerAdmin', 'tenant' => 'tenant', 'other' => 'ownerAdmin', 'admin' => 'admin'] as $id => $role) {
            DB::table('users')->insert(compact('id', 'role'));
        }
        DB::table('properties')->insert(['id' => 'property', 'name' => 'P01', 'owner_id' => 'manager', 'created_by' => 'manager']);
        DB::table('tenants')->insert(['id' => 'tenant-record', 'user_id' => 'tenant', 'created_by' => 'manager']);
        DB::table('leases')->insert(['id' => 'lease', 'tenant_id' => 'tenant-record',
            'leasable_type' => Property::class, 'leasable_id' => 'property', 'end_date' => now()->addDays(30)->toDateString()]);
    }

    private function recipients(string $type): array
    {
        return NotificationRecipient::whereHas('notification', fn ($q) => $q->where('type', $type))
            ->orderBy('user_id')->pluck('user_id')->all();
    }

    public function test_new_catalog_types_reuse_delivery_and_filter_invalid_duplicate_recipients(): void
    {
        config(['notification-messages.types.payment_approved' => [
            'in_app' => ['title' => 'Payment for :name', 'details' => 'Your payment is :status.'],
            'title' => 'Anysio - Payment update', 'body' => 'Open Anysio to review your payment.',
        ]]);
        $service = app(NotificationService::class);
        $notification = $service->sendType('payment_approved', ['name' => 'INV01', 'status' => 'approved'],
            ['tenant', 'tenant', null, 'missing']);
        $this->assertSame('Payment for INV01', $notification->title);
        $this->assertSame('Your payment is approved.', $notification->data['details']);
        $this->assertNull($notification->created_by);
        $this->assertSame(['tenant'], $this->recipients('payment_approved'));
        $this->assertSame('Anysio - Payment update', $service->pushMessage($notification)['title']);
    }

    public function test_unknown_catalog_type_fails_without_creating_records(): void
    {
        try {
            app(NotificationService::class)->sendType('missing', [], ['tenant']);
            $this->fail('Unknown notification type was accepted.');
        } catch (\InvalidArgumentException) {
            $this->assertDatabaseCount('notifications', 0);
        }
    }

    public function test_lease_creation_does_not_duplicate_or_notify_the_management_actor(): void
    {
        $this->actingAs(User::findOrFail('manager'));
        app(NotificationService::class)->leaseCreated(Lease::findOrFail('lease'));
        $this->assertSame(['tenant'], $this->recipients('lease_created'));
        $this->assertSame(route('tenants.leases.show', 'lease'), Notification::first()->data['url']);
    }

    public function test_tenant_invoice_notifies_tenant_and_only_its_manager(): void
    {
        $invoice = (new Invoice(['lease_id' => 'lease', 'user_id' => 'manager',
            'invoice_no' => 'INV01', 'total_amount' => 12345, 'status' => 'unpaid']))->forceFill(['id' => 'invoice']);
        app(NotificationService::class)->invoiceCreated($invoice);
        $this->assertSame(['tenant'], $this->recipients('invoice_received'));
        $this->assertSame(['manager'], $this->recipients('invoice_generated'));
        $notice = Notification::where('type', 'invoice_received')->firstOrFail();
        $this->assertSame('Amount: RM 123.45', $notice->data['details']);
        $this->assertSame(route('tenants.invoices.index'), $notice->data['url']);
    }

    public function test_subscription_invoice_notifies_only_the_subscribing_account(): void
    {
        app(NotificationService::class)->invoiceCreated((new Invoice([
            'context' => 'subscription', 'user_id' => 'other', 'invoice_no' => 'SUB01',
            'total_amount' => 10000, 'status' => 'unpaid']))->forceFill(['id' => 'subscription']));
        $this->assertSame(['other'], $this->recipients('invoice_received'));
        $this->assertSame([], $this->recipients('invoice_generated'));
    }

    public function test_invoice_observer_waits_for_commit_and_reads_final_state(): void
    {
        DB::table('invoices')->insert(['id' => 'invoice', 'lease_id' => 'lease', 'invoice_no' => 'INV01']);
        DB::beginTransaction();
        app(InvoiceObserver::class)->created(Invoice::findOrFail('invoice'));
        $this->assertDatabaseCount('notifications', 0);
        DB::table('invoices')->where('id', 'invoice')->update(['status' => 'paid']);
        DB::commit();
        $this->assertSame('Paid', Notification::where('type', 'invoice_received')->firstOrFail()->data['status']);

        $before = Notification::count();
        DB::beginTransaction();
        app(InvoiceObserver::class)->created(Invoice::findOrFail('invoice'));
        DB::rollBack();
        $this->assertSame($before, Notification::count());
    }

    public function test_disabled_tenant_notifications_do_not_suppress_management_renewal_notifications(): void
    {
        DB::table('settings')->insert(['user_id' => 'manager', 'key' => \App\Services\PortalNotificationSettings::KEY,
            'value' => json_encode(['tenant' => ['enabled' => false]])]);
        app(NotificationService::class)->leasePendingRenewal(Lease::findOrFail('lease'));
        $this->assertSame([], $this->recipients('lease_pending_renewal'));
        $this->assertSame(['manager'], $this->recipients('lease_pending_renewal_notice'));
    }

    public function test_scheduled_renewal_sends_once_and_ignores_historical_or_other_account_leases(): void
    {
        DB::table('user_management')->insert(['id' => 'management', 'user_id' => 'manager']);
        $fixture = (array) DB::table('leases')->first();
        DB::table('leases')->insert([...$fixture, 'id' => 'historical', 'is_current' => false]);
        DB::table('tenants')->insert(['id' => 'other-tenant', 'user_id' => 'tenant', 'created_by' => 'other']);
        DB::table('leases')->insert([...$fixture, 'id' => 'other-lease', 'tenant_id' => 'other-tenant']);
        $this->mock(SettingService::class)->shouldReceive('getEffectiveSettings')->with('manager')
            ->twice()->andReturn(['pending_renewal_config' => ['value' => ['days' => 90]]]);
        $this->artisan('leases:update-statuses')->assertSuccessful();
        $this->artisan('leases:update-statuses')->assertSuccessful();
        $this->assertSame(['tenant'], $this->recipients('lease_pending_renewal'));
        $this->assertSame(['manager'], $this->recipients('lease_pending_renewal_notice'));
        $this->assertTrue(Lease::findOrFail('lease')->is_pending_renewal);
        $this->assertFalse(Lease::findOrFail('historical')->is_pending_renewal);
        $this->assertFalse(Lease::findOrFail('other-lease')->is_pending_renewal);
    }
}
