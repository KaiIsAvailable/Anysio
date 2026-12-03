<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emergency_contacts', function (Blueprint $table) {
            $table->ulid('tenant_id')->nullable()->change();
            $table->string('name')->nullable()->change();
            $table->string('relationship')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('emergency_contacts')->whereNull('tenant_id')->orWhereNull('name')->orWhereNull('relationship')->exists()) {
            throw new RuntimeException('Move owner phone numbers and fill missing tenant contact details before reverting this migration.');
        }

        Schema::table('emergency_contacts', function (Blueprint $table) {
            $table->ulid('tenant_id')->nullable(false)->change();
            $table->string('name')->nullable(false)->change();
            $table->string('relationship')->nullable(false)->change();
        });
    }
};
