<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_msgs', function (Blueprint $table) {
            $table->uuid('group_id')->nullable();
            $table->index(['ticket_id', 'group_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('ticket_msgs')->whereNotNull('group_id')->exists()) {
            throw new RuntimeException('Grouped chat messages exist. Preserve their attachment links before rolling back.');
        }
        Schema::table('ticket_msgs', function (Blueprint $table) {
            $table->dropIndex(['ticket_id', 'group_id']);
            $table->dropColumn('group_id');
        });
    }
};
