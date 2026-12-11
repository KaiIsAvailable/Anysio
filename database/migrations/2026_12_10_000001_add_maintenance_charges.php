<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance', function (Blueprint $table) {
            // What the payer is charged when the job is completed, and the lease a tenant charge was billed to.
            $table->unsignedBigInteger('charge_cents')->nullable();
            $table->foreignUlid('charged_lease_id')->nullable()->constrained('leases')->nullOnDelete();
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignUlid('maintenance_id')->nullable()->constrained('maintenance')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('invoices')->whereNotNull('maintenance_id')->exists()) {
            throw new RuntimeException('Maintenance invoices exist. Preserve these records before rolling back.');
        }
        Schema::table('invoices', fn (Blueprint $table) => $table->dropConstrainedForeignId('maintenance_id'));
        Schema::table('maintenance', function (Blueprint $table) {
            $table->dropConstrainedForeignId('charged_lease_id');
            $table->dropColumn('charge_cents');
        });
    }
};
