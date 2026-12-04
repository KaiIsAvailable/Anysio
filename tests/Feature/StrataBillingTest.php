<?php

namespace Tests\Feature;

use App\Models\Strata\{StrataInvoice, StrataReceipt, StrataScheme, StrataUnitAccount};
use App\Models\User;
use App\Services\Strata\{StrataBillingService, StrataInvoiceService, StrataLedgerService, StrataOpeningBalanceImporter,
    StrataReceiptService, StrataSetupService, StrataStatementService};
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Auth, DB, Gate, Schema};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StrataBillingTest extends TestCase
{
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        Carbon::setTestNow('2026-03-15 10:00:00');

        Schema::create('users', function (Blueprint $t) {
            $t->ulid('id')->primary(); $t->string('name'); $t->string('email')->nullable(); $t->string('role');
            $t->string('password')->nullable(); $t->string('status')->default('active'); $t->json('account_permissions')->nullable();
            $t->timestamp('email_verified_at')->nullable(); $t->timestamps();
        });
        Schema::create('properties', function (Blueprint $t) {
            $t->ulid('id')->primary(); $t->string('name'); foreach (['address', 'city', 'postcode', 'state', 'type', 'owner_id', 'created_by', 'status'] as $c) $t->string($c)->nullable(); $t->timestamps();
        });
        Schema::create('units', function (Blueprint $t) {
            $t->ulid('id')->primary(); $t->string('property_id'); $t->string('owner_id')->nullable(); $t->string('unit_no');
            $t->string('block')->nullable(); $t->string('floor')->nullable(); $t->decimal('sqft', 8, 2)->nullable(); $t->string('created_by')->nullable(); $t->string('status')->nullable(); $t->timestamps();
        });
        Schema::create('leasable_owners', function (Blueprint $t) {
            $t->ulidMorphs('leasable'); $t->string('owner_id');
        });
        Schema::create('owners', function (Blueprint $t) { $t->ulid('id')->primary(); $t->string('user_id'); $t->string('agent_id')->nullable(); $t->timestamps(); });
        Schema::create('document_sequences', function (Blueprint $t) {
            $t->ulid('id')->primary(); $t->string('user_id'); $t->string('category'); $t->json('sequence'); $t->timestamps(); $t->unique(['user_id', 'category']);
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->ulid('id')->primary(); $t->string('user_id')->nullable();
            foreach (['event', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'ip_address', 'user_agent'] as $c) $t->text($c)->nullable();
            $t->timestamps();
        });
        // Tables the shared app layout reads; empty is fine.
        Schema::create('user_management', function (Blueprint $t) {
            $t->ulid('id')->primary(); foreach (['user_id', 'package_id', 'subscription_status', 'role'] as $c) $t->string($c)->nullable(); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('user_id'); $t->string('key'); $t->text('value'); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        // Rental tables the strata module must never write to.
        foreach (['invoices', 'transactions', 'wallets'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->ulid('id')->primary(); foreach (['user_id', 'context', 'status'] as $c) $t->string($c)->nullable(); $t->timestamps(); $t->softDeletes();
            });
        }
        (require database_path('migrations/2026_12_05_000001_create_strata_tables.php'))->up();

        foreach (['jmb' => User::ROLE_OWNER_ADMIN, 'other' => User::ROLE_AGENT_ADMIN, 'admin' => User::ROLE_ADMIN,
            'tan' => User::ROLE_OWNER, 'lim' => User::ROLE_OWNER, 'wong' => User::ROLE_OWNER] as $key => $role) {
            $this->insert('users', $key, ['name' => strtoupper($key), 'role' => $role, 'email' => $key.'@example.test', 'email_verified_at' => now(),
                'account_permissions' => json_encode(\App\Services\AccountPermissionService::names())]);
        }
        $this->insert('properties', 'awana', ['name' => 'Pangsapuri Awana', 'created_by' => $this->ids['jmb'], 'owner_id' => $this->ids['jmb']]);
        $this->insert('properties', 'elsewhere', ['name' => 'Other Tower', 'created_by' => $this->ids['other'], 'owner_id' => $this->ids['other']]);
        $this->insert('units', 'a1', ['property_id' => $this->ids['awana'], 'owner_id' => $this->ids['tan'], 'unit_no' => '1-1', 'block' => 'A', 'sqft' => '850.00']);
        $this->insert('units', 'a2', ['property_id' => $this->ids['awana'], 'owner_id' => $this->ids['wong'], 'unit_no' => '1-2', 'block' => 'A', 'sqft' => '1000.00']);
        $this->insert('units', 'o1', ['property_id' => $this->ids['elsewhere'], 'owner_id' => $this->ids['wong'], 'unit_no' => '9-9']);
        DB::table('leasable_owners')->insert([
            ['leasable_type' => \App\Models\Unit::class, 'leasable_id' => $this->ids['a1'], 'owner_id' => $this->ids['tan']],
            ['leasable_type' => \App\Models\Unit::class, 'leasable_id' => $this->ids['a1'], 'owner_id' => $this->ids['lim']],
        ]);
        Auth::login(User::find($this->ids['jmb']));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_scheme_setup_creates_unit_accounts_only_for_a_managed_property(): void
    {
        $scheme = $this->scheme();
        $this->assertSame(2, StrataUnitAccount::where('scheme_id', $scheme->id)->count());

        $this->expectException(ValidationException::class);
        app(StrataSetupService::class)->createScheme($this->user('jmb'), ['property_id' => $this->ids['elsewhere'], 'name' => 'X', 'body_type' => 'jmb', 'due_days' => 30], $this->user('jmb'));
    }

    public function test_monthly_billing_uses_exact_rates_joint_owner_names_and_never_bills_twice(): void
    {
        $scheme = $this->configuredScheme();
        $billing = app(StrataBillingService::class);
        $preview = $billing->preview($scheme, '2026-03');

        $this->assertSame(2, $preview['totals']['new']);
        $a1 = collect($preview['rows'])->firstWhere('unit', 'A / 1-1');
        // 12.5 share units x RM 3.3333 = 41.66625 -> 41.67; sinking 10% of 41.67 = 4.167 -> 4.17
        $this->assertSame([4167, 417], array_column($a1['items'], 'amount_cents'));
        $this->assertSame('TAN & LIM', $a1['bill_to']);

        $this->assertSame(2, $billing->generate($scheme, '2026-03', $preview['digest'], $this->user('jmb')));
        $invoice = StrataInvoice::where('unit_account_id', $this->account('a1')->id)->firstOrFail();
        $this->assertSame(['SI00001', 4584, '2026-03-31', 'issued'], [$invoice->invoice_no, $invoice->total_cents, $invoice->due_date->toDateString(), $invoice->status]);
        $this->assertSame(4584, app(StrataLedgerService::class)->balance($this->account('a1')->id));

        $again = $billing->preview($scheme, '2026-03');
        $this->assertSame([0, 2], [$again['totals']['new'], $again['totals']['billed']]);
        $this->assertSame(0, $billing->generate($scheme, '2026-03', $again['digest'], $this->user('jmb')));
        $this->assertSame(2, StrataInvoice::count());
    }

    public function test_generate_refuses_a_stale_preview_and_skips_units_missing_share_units(): void
    {
        $scheme = $this->configuredScheme();
        $this->account('a2')->update(['share_units' => null]);
        $billing = app(StrataBillingService::class);
        $preview = $billing->preview($scheme, '2026-03');
        $this->assertSame('Missing share units.', collect($preview['rows'])->firstWhere('unit', 'A / 1-2')['note']);

        $this->account('a1')->update(['share_units' => '20']);
        try {
            $billing->generate($scheme, '2026-03', $preview['digest'], $this->user('jmb'));
            $this->fail('Stale preview should be rejected.');
        } catch (ValidationException) {
            $this->assertSame(0, StrataInvoice::count());
        }
    }

    public function test_rate_change_keeps_issued_invoices_and_applies_from_its_start_month(): void
    {
        $scheme = $this->configuredScheme();
        $this->bill($scheme, '2026-03');
        app(StrataSetupService::class)->addRate($scheme, ['code' => 'maintenance', 'name' => 'Maintenance fee', 'fund' => 'maintenance',
            'basis' => 'share_unit', 'rate' => '4', 'effective_from' => '2026-04-01'], $this->user('jmb'));
        $this->bill($scheme, '2026-04');

        $totals = StrataInvoice::where('unit_account_id', $this->account('a1')->id)->orderBy('period')->pluck('total_cents')->all();
        $this->assertSame([4584, 5500], $totals); // April: 12.5 x 4 = 50.00 + 10% = 55.00
    }

    public function test_receipt_knocks_off_oldest_first_and_keeps_the_rest_as_prepayment_for_the_next_bill(): void
    {
        $scheme = $this->configuredScheme();
        $this->bill($scheme, '2026-01');
        $this->bill($scheme, '2026-02');
        $receipt = $this->pay('a1', 10000);

        $invoices = StrataInvoice::where('unit_account_id', $this->account('a1')->id)->orderBy('period')->get();
        $this->assertSame(['paid', 'paid'], $invoices->pluck('status')->all());
        $this->assertSame(10000 - 2 * 4584, $receipt->unallocated_cents);
        $this->assertSame(-(10000 - 2 * 4584), app(StrataLedgerService::class)->balance($this->account('a1')->id));

        $this->bill($scheme, '2026-03'); // prepayment of 8.32 applies automatically
        $march = StrataInvoice::where('unit_account_id', $this->account('a1')->id)->whereDate('period', '2026-03-01')->firstOrFail();
        $this->assertSame(['partial', 832, 3752], [$march->status, $march->paid_cents, $march->balance_cents]);
        $this->assertSame(0, $receipt->refresh()->unallocated_cents);
    }

    public function test_receipt_can_target_chosen_invoices_and_rejects_another_units_invoice(): void
    {
        $scheme = $this->configuredScheme();
        $this->bill($scheme, '2026-01');
        $this->bill($scheme, '2026-02');
        $feb = StrataInvoice::where('unit_account_id', $this->account('a1')->id)->whereDate('period', '2026-02-01')->firstOrFail();
        $this->pay('a1', 4584, [$feb->id]);
        $this->assertSame(['issued', 'paid'], StrataInvoice::where('unit_account_id', $this->account('a1')->id)->orderBy('period')->pluck('status')->all());

        $other = StrataInvoice::where('unit_account_id', $this->account('a2')->id)->firstOrFail();
        $this->expectException(ValidationException::class);
        $this->pay('a1', 100, [$other->id]);
    }

    public function test_cancelling_a_receipt_reopens_invoices_and_restores_the_balance(): void
    {
        $scheme = $this->configuredScheme();
        $this->bill($scheme, '2026-03');
        $receipt = $this->pay('a1', 2000);
        app(StrataReceiptService::class)->cancel($receipt, 'Cheque bounced', $this->user('jmb'));

        $invoice = StrataInvoice::where('unit_account_id', $this->account('a1')->id)->firstOrFail();
        $this->assertSame(['issued', 0, 4584], [$invoice->status, $invoice->paid_cents, $invoice->balance_cents]);
        $this->assertSame(4584, app(StrataLedgerService::class)->balance($this->account('a1')->id));
        $this->assertSame('cancelled', $receipt->refresh()->status);
        $this->expectException(ValidationException::class);
        app(StrataReceiptService::class)->cancel($receipt, 'Twice', $this->user('jmb'));
    }

    public function test_voiding_an_invoice_returns_its_payment_to_other_open_bills(): void
    {
        $scheme = $this->configuredScheme();
        $this->bill($scheme, '2026-01');
        $receipt = $this->pay('a1', 4584);
        $this->bill($scheme, '2026-02');
        $jan = StrataInvoice::where('unit_account_id', $this->account('a1')->id)->whereDate('period', '2026-01-01')->firstOrFail();

        app(StrataInvoiceService::class)->void($jan, 'Billed in error', $this->user('jmb'));

        $feb = StrataInvoice::where('unit_account_id', $this->account('a1')->id)->whereDate('period', '2026-02-01')->firstOrFail();
        $this->assertSame(['void', 'paid'], [$jan->refresh()->status, $feb->status]);
        $this->assertSame(0, $receipt->refresh()->unallocated_cents);
        $this->assertSame(0, app(StrataLedgerService::class)->balance($this->account('a1')->id));
    }

    public function test_statement_and_outstanding_ageing_match_the_ledger(): void
    {
        $scheme = $this->configuredScheme();
        $this->bill($scheme, '2026-01'); // due 31/01, 43 days overdue on 15/03
        $this->bill($scheme, '2026-03'); // due 31/03, not yet due
        $this->pay('a1', 1000);

        $statement = app(StrataStatementService::class)->statement($this->account('a1'), '2026-02-01', '2026-03-15');
        $this->assertSame([4584, 2, 8168], [$statement['opening_cents'], $statement['entries']->count(), $statement['closing_cents']]);
        $this->assertSame(['current' => 4584, 'd1_30' => 0, 'd31_60' => 3584, 'd61_90' => 0, 'd90_plus' => 0, 'prepayment' => 0], $statement['ageing']);

        $outstanding = app(StrataStatementService::class)->outstanding($scheme);
        $this->assertSame(8168 + 2 * 4584, $outstanding['totals']['balance_cents']);
        $this->assertCount(1, app(StrataStatementService::class)->outstanding($scheme, 'LIM')['rows']);
    }

    public function test_opening_balance_import_is_all_or_nothing_and_cannot_run_twice(): void
    {
        $scheme = $this->scheme();
        $importer = app(StrataOpeningBalanceImporter::class);
        $bad = $this->csv("block,unit_no,account_no,share_units,maintenance_balance,sinking_fund_balance,prepayment\nA,1-1,ACC1,12.5,100.00,10,\nA,404,ACC2,,5,,\n");
        try {
            $importer->import($scheme, $importer->parse($bad), '2026-02-28', $this->user('jmb'));
            $this->fail('Unknown unit should stop the import.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Row 3', $e->errors()['file'][0]);
            $this->assertSame(0, StrataInvoice::count());
        }

        $good = $this->csv("\xEF\xBB\xBFBlock,Unit_No,Account_No,Share_Units,Maintenance_Balance,Sinking_Fund_Balance,Prepayment\nA,1-1,ACC1,12.5,\"1,100.00\",10,\nA,1-2,ACC2,15,,,50.00\n");
        $summary = $importer->import($scheme, $importer->parse($good), '2026-02-28', $this->user('jmb'));
        $this->assertSame(['accounts' => 2, 'invoices' => 1, 'receipts' => 1, 'owed_cents' => 111000, 'prepaid_cents' => 5000], $summary);
        $this->assertSame('12.5000', $this->account('a1')->share_units);
        $this->assertSame(-5000, app(StrataLedgerService::class)->balance($this->account('a2')->id));

        $this->expectException(ValidationException::class);
        $importer->import($scheme, $importer->parse($good), '2026-02-28', $this->user('jmb'));
    }

    public function test_other_accounts_cannot_open_or_change_a_scheme(): void
    {
        $scheme = $this->configuredScheme();
        $this->bill($scheme, '2026-03');
        $invoice = StrataInvoice::firstOrFail();

        Auth::login($this->user('other'));
        $this->actingAs($this->user('other'));
        $this->get(route('admin.strata.show', $scheme))->assertNotFound();
        $this->get(route('admin.strata.invoices.show', $invoice))->assertNotFound();
        $this->get(route('admin.strata.accounts.show', $this->account('a1')))->assertNotFound();
        $this->post(route('admin.strata.receipts.store', $this->account('a1')), ['amount' => '10', 'received_on' => '2026-03-01', 'method' => 'cash'])->assertNotFound();
        $this->post(route('admin.strata.invoices.void', $invoice), ['reason' => 'Not mine at all'])->assertNotFound();
        $this->assertSame(0, StrataReceipt::count());
        $this->assertSame('issued', $invoice->refresh()->status);
    }

    public function test_actions_need_their_strata_permission(): void
    {
        $scheme = $this->configuredScheme();
        DB::table('users')->where('id', $this->ids['jmb'])->update(['account_permissions' => json_encode(['strata.tab'])]);
        $this->actingAs(User::find($this->ids['jmb']));

        $this->from(route('admin.strata.show', $scheme))->post(route('admin.strata.receipts.store', $this->account('a1')), ['amount' => '10', 'received_on' => '2026-03-01', 'method' => 'cash'])
            ->assertRedirect()->assertSessionHas('error', 'You have no permission.');
        $this->assertSame(0, StrataReceipt::count());
    }

    public function test_documents_render_and_strata_never_writes_rental_tables(): void
    {
        $scheme = $this->configuredScheme();
        $this->bill($scheme, '2026-03');
        $receipt = $this->pay('a1', 5000);
        $invoice = StrataInvoice::where('unit_account_id', $this->account('a1')->id)->firstOrFail();

        $this->actingAs($this->user('jmb'));
        $this->get(route('admin.strata.invoices.show', $invoice))->assertOk()->assertSee('SI00001')->assertSee('TAN &amp; LIM', false)->assertSee('45.84');
        $this->get(route('admin.strata.receipts.show', $receipt))->assertOk()->assertSee('OFFICIAL RECEIPT')->assertSee('Prepayment');
        $this->get(route('admin.strata.accounts.show', [$this->account('a1'), 'print' => 1, 'from' => '2026-03-01', 'to' => '2026-03-15']))
            ->assertOk()->assertSee('STATEMENT OF ACCOUNT')->assertSee('4.16'); // 50.00 paid - 45.84 billed = 4.16 CR

        foreach (['invoices', 'transactions', 'wallets'] as $table) $this->assertSame(0, DB::table($table)->count());
    }

    public function test_strata_pages_render_for_the_managing_account(): void
    {
        $scheme = $this->configuredScheme();
        $this->bill($scheme, '2026-03');
        $this->pay('a1', 1000);
        $this->actingAs($this->user('jmb'));

        $this->get(route('admin.strata.index'))->assertOk()->assertSee('JMB Pangsapuri Awana');
        foreach (['units' => 'A-1-1', 'rates' => 'Maintenance fee', 'billing' => 'Monthly billing', 'invoices' => 'SI00001',
            'receipts' => 'OR00001', 'outstanding' => 'TAN &amp; LIM', 'import' => 'Download the CSV template'] as $tab => $text) {
            $this->get(route('admin.strata.show', [$scheme, 'tab' => $tab]))->assertOk()->assertSee($text, false);
        }
        $this->get(route('admin.strata.show', [$scheme, 'tab' => 'billing', 'month' => '2026-04']))->assertOk()->assertSee('Generate 2 invoice(s)');
        $this->get(route('admin.strata.accounts.show', $this->account('a1')))->assertOk()->assertSee('Record official receipt')->assertSee('35.84');
        $this->get(route('admin.strata.import.template', $scheme))->assertOk()->assertStreamedContent("block,unit_no,account_no,share_units,maintenance_balance,sinking_fund_balance,prepayment\nA,1-1,A-1-1,12.5000,,,\nA,1-2,A-1-2,12.5000,,,\n");
    }

    public function test_full_workflow_through_the_pages(): void
    {
        $this->actingAs($this->user('jmb'));
        $this->post(route('admin.strata.store'), ['property_id' => $this->ids['awana'], 'name' => 'JMB Awana', 'body_type' => 'jmb', 'due_days' => 14])->assertRedirect();
        $scheme = StrataScheme::firstOrFail();

        $rows = [['id' => $this->account('a1')->id, 'account_no' => 'A-1-1', 'share_units' => '10', 'billing_starts_on' => null, 'is_active' => true],
            ['id' => $this->account('a2')->id, 'account_no' => 'A-1-1', 'share_units' => '10', 'billing_starts_on' => null, 'is_active' => true]];
        $this->patch(route('admin.strata.units.update', $scheme), ['rows' => json_encode($rows)])->assertSessionHasErrors('rows');
        $rows[1]['account_no'] = 'A-1-2';
        $this->patch(route('admin.strata.units.update', $scheme), ['rows' => json_encode($rows)])->assertSessionHas('success', '2 unit account(s) updated.');

        $this->post(route('admin.strata.rates.store', $scheme), ['code' => 'maintenance', 'name' => 'Maintenance fee', 'fund' => 'maintenance',
            'basis' => 'fixed', 'rate' => '50', 'effective_from' => '2026-03-01'])->assertSessionHas('success');
        $digest = app(StrataBillingService::class)->preview($scheme, '2026-03')['digest'];
        $this->post(route('admin.strata.billing.generate', $scheme), ['month' => '2026-03', 'digest' => $digest])->assertSessionHas('success', '2 invoice(s) generated for 03/2026.');

        $response = $this->post(route('admin.strata.receipts.store', $this->account('a1')), ['amount' => '60.00', 'received_on' => '2026-03-14', 'method' => 'cash']);
        $receipt = StrataReceipt::firstOrFail();
        $response->assertRedirect(route('admin.strata.receipts.show', $receipt));
        $this->assertSame([6000, 1000], [$receipt->amount_cents, $receipt->unallocated_cents]);
        $this->post(route('admin.strata.receipts.store', $this->account('a1')), ['amount' => '5', 'received_on' => '2026-03-16', 'method' => 'cash'])
            ->assertSessionHasErrors('received_on'); // no future-dated receipts
    }

    private function scheme(): StrataScheme
    {
        return app(StrataSetupService::class)->createScheme($this->user('jmb'),
            ['property_id' => $this->ids['awana'], 'name' => 'JMB Pangsapuri Awana', 'body_type' => 'jmb', 'registration_no' => 'JMB/123', 'due_days' => 30], $this->user('jmb'));
    }

    private function configuredScheme(): StrataScheme
    {
        $scheme = $this->scheme();
        $this->account('a1')->update(['share_units' => '12.5', 'account_no' => 'A-1-1']);
        $this->account('a2')->update(['share_units' => '12.5', 'account_no' => 'A-1-2']);
        $setup = app(StrataSetupService::class);
        $setup->addRate($scheme, ['code' => 'maintenance', 'name' => 'Maintenance fee', 'fund' => 'maintenance', 'basis' => 'share_unit', 'rate' => '3.3333', 'effective_from' => '2026-01-01'], $this->user('jmb'));
        $setup->addRate($scheme, ['code' => 'sinking_fund', 'name' => 'Sinking fund', 'fund' => 'sinking_fund', 'basis' => 'percent_of_maintenance', 'rate' => '10', 'effective_from' => '2026-01-01'], $this->user('jmb'));

        return $scheme;
    }

    private function bill(StrataScheme $scheme, string $month): void
    {
        $billing = app(StrataBillingService::class);
        $billing->generate($scheme, $month, $billing->preview($scheme, $month)['digest'], $this->user('jmb'));
    }

    private function pay(string $unit, int $cents, array $invoiceIds = []): StrataReceipt
    {
        return app(StrataReceiptService::class)->record($this->account($unit), ['amount_cents' => $cents, 'received_on' => '2026-03-10',
            'method' => 'bank_transfer', 'invoice_ids' => $invoiceIds], $this->user('jmb'));
    }

    private function csv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'strata');
        file_put_contents($path, $content);

        return $path;
    }

    private function account(string $unit): StrataUnitAccount
    {
        return StrataUnitAccount::where('unit_id', $this->ids[$unit])->firstOrFail();
    }

    private function user(string $key): User
    {
        return User::findOrFail($this->ids[$key]);
    }

    private function insert(string $table, string $key, array $values): void
    {
        $this->ids[$key] = (string) Str::ulid();
        DB::table($table)->insert(['id' => $this->ids[$key], 'created_at' => now(), 'updated_at' => now()] + $values);
    }
}
