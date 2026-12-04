<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('phone')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('tenants')->whereNull('phone')->exists()) {
            throw new RuntimeException('Tenant phone numbers must be populated before reverting this migration.');
        }
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('phone')->nullable(false)->change();
        });
    }
};
