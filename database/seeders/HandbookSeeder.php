<?php

namespace Database\Seeders;

use App\Models\{HandbookChapter, HandbookChapterRevision};
use App\Services\HandbookService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Starter handbook chapters from database/seeders/handbook/chapters.php, saved as drafts
 * for a super admin to check and publish. Existing chapters with the same book and slug
 * (deleted ones included) keep their text, so the seeder can be re-run safely.
 *
 * Screenshots live in database/seeders/handbook/images/{book}/{slug}/ and are copied into
 * the chapter's image folder when missing; files already there are never replaced.
 */
class HandbookSeeder extends Seeder
{
    public function run(): void
    {
        foreach (require __DIR__.'/handbook/chapters.php' as $data) {
            $chapter = HandbookChapter::withTrashed()->where('book', $data['book'])->where('slug', $data['slug'])->first();

            if (!$chapter) {
                $chapter = HandbookChapter::create($data + ['status' => HandbookChapter::STATUS_DRAFT]);
                HandbookChapterRevision::create(['handbook_chapter_id' => $chapter->id, 'data' => $chapter->snapshot()]);
            }

            $this->copyImages($chapter, $data['book'], $data['slug']);
        }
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
