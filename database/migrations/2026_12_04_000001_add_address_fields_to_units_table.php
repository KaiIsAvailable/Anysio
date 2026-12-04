<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->string('address')->nullable();
            $table->string('postcode', 5)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn(['address', 'postcode', 'city', 'state']);
        });
    }
};
