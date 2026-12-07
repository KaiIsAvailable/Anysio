<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Drafts get their update number when published, so `version` may be empty until then. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('releases', function (Blueprint $table) {
            $table->string('version', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Number or remove drafts without a number first.
        Schema::table('releases', function (Blueprint $table) {
            $table->string('version', 20)->nullable(false)->change();
        });
    }
};
