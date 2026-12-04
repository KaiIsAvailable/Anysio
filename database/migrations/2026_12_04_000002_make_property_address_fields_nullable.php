<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            foreach (['address', 'postcode', 'city', 'state'] as $column) {
                $table->string($column)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        foreach (['address', 'postcode', 'city', 'state'] as $column) {
            if (DB::table('properties')->whereNull($column)->exists()) {
                throw new RuntimeException('Fill missing property address fields before reverting this migration.');
            }
        }

        Schema::table('properties', function (Blueprint $table) {
            foreach (['address', 'postcode', 'city', 'state'] as $column) {
                $table->string($column)->nullable(false)->change();
            }
        });
    }
};
