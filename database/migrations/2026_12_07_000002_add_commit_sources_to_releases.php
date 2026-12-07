<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What's New drafts made from git commits.
 * Drafts get their update number when published, so `version` may be empty until then.
 * Each commit is remembered for good, so a published, merged or deleted draft is never made again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('releases', function (Blueprint $table) {
            $table->string('version', 20)->nullable()->change();
        });

        Schema::create('release_commits', function (Blueprint $table) {
            $table->id();
            $table->string('hash', 40)->unique();
            // Null once its draft is deleted: the commit is then skipped for good.
            $table->foreignUlid('release_id')->nullable()->constrained('releases')->nullOnDelete();
            $table->foreignUlid('release_change_id')->nullable()->constrained('release_changes')->nullOnDelete();
            $table->string('subject');
            $table->timestamp('committed_at')->nullable();
            $table->timestamps();

            $table->index(['release_id', 'committed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('release_commits');
        // Drafts without a number must be numbered or removed before the column is required again.
    }
};
