<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Strata (JMB/MC) billing lives in its own tables so rental invoices,
 * payments and wallets are never read or changed by strata workflows.
 * All money columns are integer cents.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('strata_schemes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->restrictOnDelete(); // managing account
            $table->foreignUlid('property_id')->unique()->constrained('properties')->restrictOnDelete();
            $table->string('name');
            $table->string('body_type', 20); // jmb | mc | developer
            $table->string('registration_no', 100)->nullable();
            $table->unsignedSmallInteger('due_days')->default(30);
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('user_id');
        });

        Schema::create('strata_unit_accounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('scheme_id')->constrained('strata_schemes')->restrictOnDelete();
            $table->foreignUlid('unit_id')->unique()->constrained('units')->restrictOnDelete();
            $table->string('account_no', 50)->nullable();
            $table->decimal('share_units', 12, 4)->nullable();
            $table->date('billing_starts_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['scheme_id', 'account_no']);
        });

        Schema::create('strata_charge_rates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('scheme_id')->constrained('strata_schemes')->restrictOnDelete();
            $table->string('code', 30);  // maintenance | sinking_fund | insurance | other
            $table->string('name', 100);
            $table->string('fund', 20);  // maintenance | sinking_fund
            $table->string('basis', 30); // share_unit | sqft | fixed | percent_of_maintenance
            $table->decimal('rate', 14, 4);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['scheme_id', 'code', 'effective_from']);
        });

        Schema::create('strata_invoices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUlid('scheme_id')->constrained('strata_schemes')->restrictOnDelete();
            $table->foreignUlid('unit_account_id')->constrained('strata_unit_accounts')->restrictOnDelete();
            $table->string('invoice_no', 40);
            $table->string('type', 30); // charges | opening_balance
            $table->date('period');
            $table->date('issue_date');
            $table->date('due_date');
            $table->string('bill_to_name');
            $table->unsignedBigInteger('total_cents');
            $table->unsignedBigInteger('paid_cents')->default(0);
            $table->unsignedBigInteger('balance_cents');
            $table->string('status', 20); // issued | partial | paid | void
            $table->string('remarks', 500)->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->foreignUlid('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason', 500)->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'invoice_no']);
            // A unit is billed at most once per type and period (re-runs create nothing).
            $table->unique(['unit_account_id', 'type', 'period']);
            $table->index(['scheme_id', 'period']);
            $table->index(['unit_account_id', 'status', 'due_date']);
        });

        Schema::create('strata_invoice_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('invoice_id')->constrained('strata_invoices')->cascadeOnDelete();
            $table->foreignUlid('charge_rate_id')->nullable()->constrained('strata_charge_rates')->restrictOnDelete();
            $table->string('fund', 20);
            $table->string('description');
            $table->decimal('quantity', 14, 4)->nullable();
            $table->decimal('rate', 14, 4)->nullable();
            $table->string('basis', 30)->nullable();
            $table->unsignedBigInteger('amount_cents');
            $table->unsignedBigInteger('paid_cents')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('strata_receipts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUlid('scheme_id')->constrained('strata_schemes')->restrictOnDelete();
            $table->foreignUlid('unit_account_id')->constrained('strata_unit_accounts')->restrictOnDelete();
            $table->string('receipt_no', 40);
            $table->string('source', 30)->default('payment'); // payment | opening_balance
            $table->date('received_on');
            $table->unsignedBigInteger('amount_cents');
            $table->unsignedBigInteger('unallocated_cents'); // prepayment still available
            $table->string('method', 30); // cash | bank_transfer | cheque | online | other
            $table->string('reference', 100)->nullable();
            $table->string('received_from')->nullable();
            $table->string('remarks', 500)->nullable();
            $table->string('status', 20)->default('posted'); // posted | cancelled
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignUlid('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 500)->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'receipt_no']);
            $table->index(['unit_account_id', 'status', 'received_on']);
        });

        Schema::create('strata_allocations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('receipt_id')->constrained('strata_receipts')->restrictOnDelete();
            $table->foreignUlid('invoice_item_id')->constrained('strata_invoice_items')->restrictOnDelete();
            $table->unsignedBigInteger('amount_cents');
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();
            $table->index(['receipt_id', 'reversed_at']);
            $table->index(['invoice_item_id', 'reversed_at']);
        });

        // Append-only account history; statements and balances read from here.
        Schema::create('strata_ledger_entries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('unit_account_id')->constrained('strata_unit_accounts')->restrictOnDelete();
            $table->date('entry_date');
            $table->string('document_type', 30); // invoice | invoice_void | receipt | receipt_cancel
            $table->ulid('document_id');
            $table->string('document_no', 40);
            $table->string('description');
            $table->unsignedBigInteger('debit_cents')->default(0);
            $table->unsignedBigInteger('credit_cents')->default(0);
            $table->timestamps();
            $table->index(['unit_account_id', 'entry_date']);
            $table->index(['document_type', 'document_id']);
        });
    }

    public function down(): void
    {
        foreach (['strata_ledger_entries', 'strata_allocations', 'strata_receipts', 'strata_invoice_items',
            'strata_invoices', 'strata_charge_rates', 'strata_unit_accounts', 'strata_schemes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
