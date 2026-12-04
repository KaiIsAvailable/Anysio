<?php

namespace Tests\Feature;

use App\Models\{Invoice, Unit};
use App\Services\InvoiceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Support\Str;
use Tests\TestCase;

class InvoiceDocumentVariablesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        foreach ([
            'users' => ['name', 'email', 'phone', 'password', 'role', 'created_by'],
            'companies' => ['name', 'logo_path', 'ssm_old_number', 'ssm_new_number', 'address', 'phone', 'email'],
            'company_user' => ['company_id', 'user_id'],
            'bank_user' => ['user_id', 'bank_detail_id', 'is_default'],
            'bank_details' => ['bank_name', 'bank_code', 'account_holder_name', 'account_number'],
            'tenants' => ['user_id', 'created_by'],
            'properties' => ['name', 'address', 'postcode', 'city', 'state', 'owner_id'],
            'units' => ['property_id', 'owner_id', 'unit_no', 'address', 'postcode', 'city', 'state'],
            'leases' => ['tenant_id', 'leasable_type', 'leasable_id', 'start_date', 'end_date'],
            'invoices' => ['lease_id', 'user_id', 'context', 'billable_type', 'billable_id', 'invoice_no', 'type', 'period', 'due_date', 'status', 'remarks'],
            'invoice_items' => ['invoice_id', 'fee_type_id', 'description'],
            'wallets' => ['user_id'],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($table, $columns) {
                $t->string('id')->primary(); $t->timestamps();
                foreach ($columns as $column) $t->text($column)->nullable();
                if ($table === 'invoices') $t->softDeletes();
                foreach (match ($table) {
                    'invoices' => ['total_amount', 'amount_paid', 'amount_balance'], 'wallets' => ['balance'], default => [],
                } as $column) $t->bigInteger($column)->default(0);
            });
        }
    }

    private function row(string $table, array $values): string
    {
        $id = $values['id'] ?? (string) Str::ulid();
        DB::table($table)->insert(['id' => $id, 'created_at' => now(), 'updated_at' => now(), ...$values]);

        return $id;
    }

    private function invoice(string $leaseId, string $status, int $balance, string $createdAt): Invoice
    {
        $id = $this->row('invoices', [
            'lease_id' => $leaseId, 'context' => Invoice::CONTEXT_TENANT, 'invoice_no' => 'IV-'.Str::random(5),
            'type' => 'manual', 'period' => '2026-11-01', 'due_date' => '2026-11-16',
            'total_amount' => 6200, 'amount_paid' => 6200 - $balance, 'amount_balance' => $balance,
            'status' => $status, 'created_at' => $createdAt,
        ]);

        return Invoice::findOrFail($id);
    }

    public function test_statement_variables_cover_company_address_outstanding_and_prepayment(): void
    {
        $agent = $this->row('users', ['name' => 'Agent', 'email' => 'agent@example.test', 'phone' => '012-000 0000']);
        $tenantUser = $this->row('users', ['name' => 'Wong Chee Soon', 'email' => 'tenant@example.test']);
        $company = $this->row('companies', ['name' => 'Menglembu Management', 'address' => '19/E/1-1 Lorong Kledang', 'phone' => '016-463 5555', 'email' => 'office@example.test']);
        $this->row('company_user', ['company_id' => $company, 'user_id' => $agent]);
        $owner = $this->row('users', ['name' => 'Owner', 'created_by' => $agent]);
        $property = $this->row('properties', ['name' => 'Awana', 'address' => 'Projek Menglembu', 'postcode' => '31450', 'city' => 'Ipoh', 'state' => 'Perak', 'owner_id' => $owner]);
        $unit = $this->row('units', ['property_id' => $property, 'owner_id' => $owner, 'unit_no' => '21/A/1-1', 'address' => 'No. A21-A-1-1, Lorong Kledang Timur 10', 'postcode' => '31450', 'city' => 'Ipoh', 'state' => 'Perak']);
        $tenant = $this->row('tenants', ['user_id' => $tenantUser, 'created_by' => $agent]);
        $lease = $this->row('leases', ['tenant_id' => $tenant, 'leasable_type' => Unit::class, 'leasable_id' => $unit, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        $otherLease = $this->row('leases', ['tenant_id' => $tenant, 'leasable_type' => Unit::class, 'leasable_id' => $unit, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31']);
        $this->row('wallets', ['user_id' => $tenantUser, 'balance' => 1500]);

        $this->invoice($lease, Invoice::STATUS_UNPAID, 40000, '2026-09-03 10:00:00');
        $this->invoice($lease, Invoice::STATUS_PARTIAL, 20000, '2026-10-03 10:00:00');
        $this->invoice($lease, Invoice::STATUS_PAID, 0, '2026-10-04 10:00:00');
        $this->invoice($lease, Invoice::STATUS_VOID, 9900, '2026-10-05 10:00:00');
        $this->invoice($otherLease, Invoice::STATUS_UNPAID, 7700, '2026-10-05 10:00:00');
        $current = $this->invoice($lease, Invoice::STATUS_UNPAID, 6200, '2026-11-03 10:00:00');
        $this->invoice($lease, Invoice::STATUS_UNPAID, 5000, '2026-12-03 10:00:00');

        $variables = app(InvoiceService::class)->getInvoiceVariables($current);

        $this->assertSame('Wong Chee Soon', $variables['user_name'], 'user_name keeps its billed-party meaning');
        $this->assertSame('Menglembu Management', $variables['user_company_name']);
        $this->assertSame('19/E/1-1 Lorong Kledang', $variables['user_company_address']);
        $this->assertSame('016-463 5555', $variables['user_company_phone_number']);
        $this->assertSame('No. A21-A-1-1, Lorong Kledang Timur 10, 31450 Ipoh, Perak', $variables['property_address']);
        $this->assertSame('03/11/2026', $variables['invoice_date']);
        $this->assertSame('16/11/2026', $variables['invoice_duedate']);
        $this->assertSame('01/11/2026', $variables['invoice_effective_date']);
        $this->assertSame('600.00', $variables['previous_outstanding']);
        $this->assertSame('15.00', $variables['prepayment_amount']);
        $this->assertSame('647.00', $variables['net_amount']);
    }
}
