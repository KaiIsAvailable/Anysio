<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handbook_chapters', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('book', 20);
            $table->string('slug', 120);
            $table->string('title', 150);
            $table->string('area', 80);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('summary')->nullable();
            $table->longText('body');
            $table->json('sections')->nullable();
            $table->json('routes')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            // Slugs stay unique with deleted chapters so a restore never clashes.
            $table->unique(['book', 'slug']);
            $table->index(['status', 'book', 'sort_order']);
        });

        Schema::create('handbook_chapter_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('handbook_chapter_id')->constrained('handbook_chapters')->cascadeOnDelete();
            $table->json('data');
            $table->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handbook_chapter_revisions');
        Schema::dropIfExists('handbook_chapters');
    }
};
