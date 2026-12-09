<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance', function (Blueprint $table) {
            // managed = a property, unit or room under the account; outsider = a job for someone whose place is not managed.
            $table->string('customer_type', 20)->default('managed');
            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 30)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('maintenance')->where('customer_type', 'outsider')->exists()) {
            throw new RuntimeException('Outsider maintenance exists. Preserve these records before rolling back.');
        }
        Schema::table('maintenance', fn (Blueprint $table) => $table->dropColumn(['customer_type', 'customer_name', 'customer_phone']));
    }
};
