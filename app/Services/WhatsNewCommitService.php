<?php

namespace App\Services;

use App\Enums\ReleaseChangeType;
use App\Models\{Release, ReleaseChange, ReleaseCommit};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Process};
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Turns git commits into What's New drafts (one draft per commit) and merges drafts before publishing.
 * A commit is imported once: published, merged and deleted drafts are never made or changed again.
 */
class WhatsNewCommitService
{
    /** Where the exported commit list lives; the seeder reads it, so the server needs no git. */
    public const FILE = 'database/seeders/whats-new/commits.json';

    /** Commits that say nothing to users: merges, retries, deploy and test saves. */
    private const NOISE = '/^(merge\b|commit( again| agian| change)?\b|git commit|test\b|need to commit|forget to pull|fix(ed)? (git )?(merge )?confl?ict|solve conf|settile merger|fix merge|modify (git )?cpanel|add the cpanel|remove build\.zip|add seeder$|\d{1,2}\/\d{1,2} not yet done|first commit|installed filament|opened folder|change github account|upgrading and make it into version)/i';

    /** Commits on the current branch, oldest first, as rows for the export file. */
    public function fromGit(string $path): array
    {
        $result = Process::path($path)->run(['git', 'log', '--no-merges', '--reverse', '--format=%H%x1f%aI%x1f%s%x1f%b%x1e']);
        if ($result->failed()) throw new RuntimeException('git log failed: '.trim($result->errorOutput()));

        return collect(explode("\x1e", $result->output()))
            ->map(fn ($record) => explode("\x1f", trim($record, "\n")))
            ->filter(fn ($parts) => count($parts) === 4)
            ->map(fn ($parts) => ['hash' => $parts[0], 'date' => $parts[1], 'subject' => trim($parts[2]), 'body' => trim($parts[3])])
            ->reject(fn ($commit) => $this->isNoise($commit['subject']))
            ->values()->all();
    }

    public function isNoise(string $subject): bool
    {
        return $subject === '' || (bool) preg_match(self::NOISE, trim($subject));
    }

    /** "feat: add PWA installation" -> "Add PWA installation". */
    public function cleanSubject(string $subject): string
    {
        $subject = trim(preg_replace('/^(feat|fix|chore|refactor|docs|style|perf)(\([^)]*\))?:\s*/i', '', trim($subject)));

        // Title columns hold 150 characters and the … counts as one.
        return Str::limit(Str::ucfirst($subject), 149, '…');
    }

    public function guessType(string $subject): ReleaseChangeType
    {
        $subject = trim($subject);
        if (preg_match('/^(fix(ed|es)?|solve|bug)\b|^fix:/i', $subject)) return ReleaseChangeType::FIXED;
        if (preg_match('/^(feat:\s*)?(add(ed)?|create|new|done)\b/i', $subject)) return ReleaseChangeType::NEW;

        return ReleaseChangeType::IMPROVED;
    }

    /**
     * Makes one draft per new commit. A draft from an earlier run is refreshed only while it is still
     * a single, unedited draft; anything published, merged, edited or deleted is left alone.
     *
     * @param  array<int, array{hash: string, date: ?string, subject: string, body?: ?string}>  $commits
     * @return array{created: int, refreshed: int, skipped: int}
     */
    public function import(array $commits): array
    {
        $stats = ['created' => 0, 'refreshed' => 0, 'skipped' => 0];
        $known = ReleaseCommit::with('release.commits')->whereIn('hash', array_column($commits, 'hash'))->get()->keyBy('hash');

        foreach ($commits as $commit) {
            if (!preg_match('/^[0-9a-f]{7,40}$/', $commit['hash'] ?? '') || $this->isNoise($commit['subject'] ?? '')) {
                $stats['skipped']++;
                continue;
            }

            $title = $this->cleanSubject($commit['subject']);
            $change = [
                'type' => $this->guessType($commit['subject']),
                'title' => $title,
                'description' => ($commit['body'] ?? '') !== '' ? Str::limit($commit['body'], 5000, '…') : null,
            ];
            $existing = $known->get($commit['hash']);

            if ($existing) {
                $release = $existing->release;
                $untouched = $release && !$release->isPublished() && $release->updated_by === null && $release->commits->count() === 1;
                if (!$untouched) {
                    $stats['skipped']++;
                    continue;
                }
                DB::transaction(function () use ($release, $existing, $commit, $title, $change) {
                    $release->update(['title' => $title]);
                    ReleaseChange::whereKey($existing->release_change_id)->update(['type' => $change['type']->value] + $change);
                    $existing->update(['subject' => $commit['subject'] ?? $title]);
                });
                $stats['refreshed']++;
                continue;
            }

            DB::transaction(function () use ($commit, $title, $change) {
                $release = Release::create(['title' => $title, 'status' => Release::STATUS_DRAFT]);
                $row = $release->changes()->create($change + ['for_staff' => true, 'sort_order' => 0]);
                ReleaseCommit::create([
                    'hash' => $commit['hash'], 'release_id' => $release->getKey(), 'release_change_id' => $row->getKey(),
                    'subject' => Str::limit($commit['subject'], 250, '…'),
                    'committed_at' => isset($commit['date']) ? \Illuminate\Support\Carbon::parse($commit['date']) : null,
                ]);
            });
            $stats['created']++;
        }

        return $stats;
    }

    /**
     * Merges drafts into the one with the oldest commit. Their changes and commits move across,
     * ordered by commit date; the other drafts are removed. Published updates cannot be merged.
     */
    public function merge(Collection $releases, ?string $userId): Release
    {
        if ($releases->count() < 2) throw new InvalidArgumentException('Pick at least two drafts to merge.');
        if ($releases->contains(fn (Release $r) => $r->isPublished())) throw new InvalidArgumentException('Published updates cannot be merged.');

        $releases->load(['changes', 'commits']);
        $firstCommit = fn (Release $r) => $r->commits->min('committed_at') ?? $r->created_at;
        $ordered = $releases->sortBy(fn (Release $r) => [$firstCommit($r)?->getTimestamp() ?? PHP_INT_MAX, $r->created_at?->getTimestamp()])->values();
        $target = $ordered->first();

        return DB::transaction(function () use ($ordered, $target, $userId) {
            $order = 0;
            foreach ($ordered as $release) {
                foreach ($release->changes as $change) {
                    $change->forceFill(['release_id' => $target->getKey(), 'sort_order' => $order++])->save();
                }
                // Commits keep pointing at the merged draft, so the seeder never brings the old drafts back.
                ReleaseCommit::where('release_id', $release->getKey())->update(['release_id' => $target->getKey()]);
            }
            Release::whereKey($ordered->skip(1)->modelKeys())->get()->each->delete();

            $target->forceFill(['updated_by' => $userId])->save();

            return $target->fresh(['changes', 'commits']);
        });
    }
}
