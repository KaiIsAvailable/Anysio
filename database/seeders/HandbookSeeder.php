<?php

namespace Database\Seeders;

use App\Models\{HandbookChapter, HandbookChapterRevision};
use App\Services\HandbookService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\{DB, Storage};

/**
 * Starter handbook chapters from docs/handbook/{book}/{slug}.md, saved as drafts
 * for a super admin to check and publish. A file whose front matter says status: published is
 * published straight away instead. The seeder can be re-run safely:
 *
 * - A new chapter is added with its status (draft unless the file says published).
 * - A chapter whose text changed in its .md file is updated and given its status from the
 *   file again (draft unless the file says published). This happens only while the chapter still holds
 *   the seeded text: a chapter edited in Handbook Chapters keeps its wording and is reported.
 * - A deleted chapter stays deleted.
 *
 * While RESET is true (during development), every run first deletes all chapters, their
 * versions and their screenshots, then seeds the .md files from scratch. It never resets
 * in production. Set RESET to false once the starter chapters are final.
 *
 * Screenshots live in database/seeders/handbook/images/{book}/{slug}/ and are copied into
 * the chapter's image folder when missing; files already there are never replaced.
 */
class HandbookSeeder extends Seeder
{
    /** Development only: start from the .md files on every run. */
    private const RESET = true;

    public function run(): void
    {
        if ($this->resetsChapters()) $this->deleteAllChapters();

        foreach ($this->chapters() as $data) {
            $chapter = HandbookChapter::withTrashed()->where('book', $data['book'])->where('slug', $data['slug'])->first();

            if (!$chapter) {
                $chapter = new HandbookChapter();
                $this->saveChapter($chapter, $data);
            } elseif (!$chapter->trashed()) {
                $this->update($chapter, $data);
            }

            $this->copyImages($chapter, $data['book'], $data['slug']);
        }
    }

    protected function resetsChapters(): bool
    {
        return self::RESET && !app()->isProduction();
    }

    /** Removes every chapter, deleted ones included, with its versions and screenshots. */
    private function deleteAllChapters(): void
    {
        $disk = Storage::disk(HandbookService::DISK);
        $handbook = app(HandbookService::class);

        DB::transaction(function () use ($disk, $handbook) {
            foreach (HandbookChapter::withTrashed()->get() as $chapter) {
                $chapter->revisions()->delete();
                $chapter->forceDelete();
                $disk->deleteDirectory($handbook->imagePath($chapter->id));
            }
        });
        $this->command?->warn('Handbook reset: all chapters were deleted and are seeded again from docs/handbook.');
    }

    protected function chapters(): array
    {
        return require __DIR__.'/handbook/chapters.php';
    }

    private function update(HandbookChapter $chapter, array $data): void
    {
        $current = self::content($chapter->snapshot());
        if (self::content((clone $chapter)->fill($data)->snapshot()) == $current) {
            // Same text: only a status the file asks for is applied (e.g. a chapter newly marked published).
            if (self::status($data) === HandbookChapter::STATUS_PUBLISHED && !$chapter->isPublished()) $this->saveChapter($chapter, $data);
            return;
        }

        // Seeder revisions have no user; the newest one is the text this seeder last wrote.
        $seeded = $chapter->revisions()->whereNull('user_id')->first();
        if (!$seeded || self::content($seeded->data) != $current) {
            $this->command?->warn("Kept {$chapter->key()}: it was edited in Handbook Chapters. Copy the new text in there if you want it.");
            return;
        }

        $this->saveChapter($chapter, $data);
        $this->command?->info("Updated {$chapter->key()} as ".self::status($data).'.');
    }

    private function saveChapter(HandbookChapter $chapter, array $data): void
    {
        DB::transaction(function () use ($chapter, $data) {
            $chapter->fill(['status' => self::status($data)] + $data);
            if ($chapter->isPublished()) $chapter->published_at ??= now();
            $chapter->save();
            HandbookChapterRevision::create(['handbook_chapter_id' => $chapter->id, 'data' => $chapter->snapshot()]);
        });
    }

    private static function status(array $data): string
    {
        return ($data['status'] ?? null) === HandbookChapter::STATUS_PUBLISHED ? HandbookChapter::STATUS_PUBLISHED : HandbookChapter::STATUS_DRAFT;
    }

    /** Chapter text without its status, so publishing alone never counts as an edit. */
    private static function content(array $snapshot): array
    {
        return Arr::except($snapshot, 'status');
    }

    private function copyImages(HandbookChapter $chapter, string $book, string $slug): void
    {
        $handbook = app(HandbookService::class);
        $disk = Storage::disk(HandbookService::DISK);

        foreach (glob(__DIR__."/handbook/images/{$book}/{$slug}/*") ?: [] as $source) {
            $file = basename($source);
            $target = $handbook->imagePath($chapter->id, $file);
            if (!HandbookService::isImageName($file) || $disk->exists($target)) continue;
            $disk->put($target, file_get_contents($source));
        }
    }
}
