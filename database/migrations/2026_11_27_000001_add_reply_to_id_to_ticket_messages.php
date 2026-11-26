<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_msgs', function (Blueprint $table) {
            // Keep the reference after deletion so replies can show an unavailable message.
            $table->ulid('reply_to_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_msgs', function (Blueprint $table) {
            $table->dropIndex(['reply_to_id']);
            $table->dropColumn('reply_to_id');
        });
    }
};
