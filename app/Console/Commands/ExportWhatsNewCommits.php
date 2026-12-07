<?php

namespace App\Console\Commands;

use App\Services\WhatsNewCommitService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Writes the git history to database/seeders/whats-new/commits.json for WhatsNewSeeder.
 * Run it on a computer that has the repository (not on the server), then commit the file.
 */
class ExportWhatsNewCommits extends Command
{
    protected $signature = 'whats-new:export-commits';

    protected $description = "Export git commits to the file What's New drafts are seeded from";

    public function handle(WhatsNewCommitService $commits): int
    {
        try {
            $rows = $commits->fromGit(base_path());
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        File::ensureDirectoryExists(dirname(base_path(WhatsNewCommitService::FILE)));
        File::put(base_path(WhatsNewCommitService::FILE), json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        $this->info(count($rows).' commits written to '.WhatsNewCommitService::FILE.'. Run: php artisan db:seed --class=WhatsNewSeeder');

        return self::SUCCESS;
    }
}
