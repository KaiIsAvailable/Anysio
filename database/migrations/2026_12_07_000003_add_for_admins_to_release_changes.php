<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** "System Admin" audience: changes only the platform super admin sees in What's New. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('release_changes', function (Blueprint $table) {
            $table->boolean('for_admins')->default(false)->after('after_image');
        });
    }

    public function down(): void
    {
        Schema::table('release_changes', function (Blueprint $table) {
            $table->dropColumn('for_admins');
        });
    }
};
