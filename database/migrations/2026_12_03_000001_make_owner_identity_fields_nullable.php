<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('owners', function (Blueprint $table) {
            foreach (['ic_number', 'phone', 'gender'] as $column) {
                $table->string($column)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        foreach (['ic_number', 'phone', 'gender'] as $column) {
            if (DB::table('owners')->whereNull($column)->exists()) {
                throw new RuntimeException('Fill missing owner identity fields before reverting this migration.');
            }
        }
        Schema::table('owners', function (Blueprint $table) {
            foreach (['ic_number', 'phone', 'gender'] as $column) {
                $table->string($column)->nullable(false)->change();
            }
        });
    }
};
