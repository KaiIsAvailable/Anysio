<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Records when the one-time "set up a passkey" screen was offered after login. */
    public function up(): void
    {
        if (Schema::hasColumn('users', 'passkey_prompted_at')) return;
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('passkey_prompted_at')->nullable()->after('email_verified_at');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('users', 'passkey_prompted_at')) return;
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('passkey_prompted_at'));
    }
};
