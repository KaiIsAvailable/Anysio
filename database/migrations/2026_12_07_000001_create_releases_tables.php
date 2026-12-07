<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What's New: versioned release notes the platform admin publishes to every portal. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('releases', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('version', 20)->unique();
            $table->string('title', 150);
            $table->text('summary')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });

        Schema::create('release_changes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('release_id')->constrained('releases')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('area', 80)->nullable();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('before_image')->nullable();
            $table->string('after_image')->nullable();
            // Who the change is shown to: staff and agents, tenants, owners.
            $table->boolean('for_staff')->default(true);
            $table->boolean('for_tenants')->default(false);
            $table->boolean('for_owners')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['release_id', 'sort_order']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('whats_new_seen_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('whats_new_seen_at');
        });
        Schema::dropIfExists('release_changes');
        Schema::dropIfExists('releases');
    }
};
