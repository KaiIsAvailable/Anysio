<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Owner invoices keep the payer's details as they were on the invoice date. */
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->json('billed_to')->nullable()->after('user_id');
            $table->index(['context', 'billable_type', 'billable_id', 'period'], 'invoices_owner_billing_index');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('invoices_owner_billing_index');
            $table->dropColumn('billed_to');
        });
    }
};
