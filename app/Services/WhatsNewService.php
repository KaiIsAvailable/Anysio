<?php

namespace App\Services;

use App\Enums\{HandbookBook, ReleaseAudience};
use App\Models\{Release, ReleaseChange, User};
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{DB, Gate, Log, Storage};
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;

/** What's New: who sees which release notes, what is unread, and where pictures are kept. */
class WhatsNewService
{
    public const DISK = 'local';
    public const PER_PAGE = 10;

    /** Unread counts for this request, by user id. */
    private array $unread = [];

    public function __construct(private HandbookService $handbook) {}

    /** @return ReleaseAudience[] */
    public function audiencesFor(?User $user): array
    {
        $audiences = array_map(fn (HandbookBook $book) => ReleaseAudience::fromBook($book), $this->handbook->booksFor($user));
        // System Admin notes are for the platform super admin only, who also reads every other side's notes.
        if ($user && Gate::forUser($user)->allows('super-admin')) $audiences[] = ReleaseAudience::ADMIN;

        return array_values(array_unique($audiences, SORT_REGULAR));
    }

    public function canRead(?User $user): bool
    {
        return $this->audiencesFor($user) !== [];
    }

    /** Published releases for this reader, each holding only the changes meant for them. */
    public function feedFor(User $user, int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        $audiences = $this->audiencesFor($user);

        return Release::visibleTo($audiences)
            ->with(['changes' => fn ($q) => $q->forAudiences($audiences)])
            ->newestFirst()
            ->paginate($perPage)
            ->withQueryString();
    }

    /** Releases published since the reader last opened What's New. New accounts start from their sign-up. */
    public function seenSince(User $user): ?Carbon
    {
        return $user->whats_new_seen_at ?? $user->created_at;
    }

    public function unreadCount(?User $user): int
    {
        if (!$user || !$this->canRead($user)) return 0;

        return $this->unread[$user->getKey()] ??= $this->countUnread($user);
    }

    /**
     * The badge is on every page, so it must never break one: right after new code is deployed and
     * before Run Migrations is clicked, the What's New tables or columns may not exist yet.
     */
    private function countUnread(User $user): int
    {
        try {
            return Release::visibleTo($this->audiencesFor($user))
                ->when($this->seenSince($user), fn ($q, $since) => $q->where('published_at', '>', $since))
                ->count();
        } catch (QueryException $e) {
            Log::warning("What's New badge skipped: run the migrations.", ['error' => $e->getMessage()]);

            return 0;
        }
    }

    public function markSeen(User $user): void
    {
        // A plain update: opening a page is not an account change worth an audit entry.
        $now = now();
        DB::table('users')->where('id', $user->getKey())->update(['whats_new_seen_at' => $now]);
        $user->setAttribute('whats_new_seen_at', $now)->syncOriginalAttribute('whats_new_seen_at');
        unset($this->unread[$user->getKey()]);
    }

    /** Whether this user may see a change's picture. The platform admin also sees drafts. */
    public function canSeeChange(?User $user, ReleaseChange $change): bool
    {
        if (!$user) return false;
        if ($user->can('super-admin')) return true;

        return $change->release->isPublished()
            && ReleaseChange::whereKey($change->getKey())->forAudiences($this->audiencesFor($user))->exists();
    }

    /** Markdown for change descriptions: no raw HTML, no unsafe links. */
    public function renderDescription(?string $text): string
    {
        if (blank($text)) return '';

        $environment = new Environment(['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 20]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());

        return (string) (new MarkdownConverter($environment))->convert($text);
    }

    public function storeImage(Release $release, UploadedFile $file): string
    {
        $extension = $file->guessExtension() === 'jpeg' ? 'jpg' : ($file->guessExtension() ?: 'png');

        return $file->storeAs("whats-new/{$release->getKey()}", Str::ulid()->toBase32().'.'.strtolower($extension), self::DISK);
    }

    public function deleteImages(array $paths): void
    {
        $paths = array_values(array_filter($paths));
        if ($paths) Storage::disk(self::DISK)->delete($paths);
    }

    public function deleteReleaseFolder(Release $release): void
    {
        Storage::disk(self::DISK)->deleteDirectory("whats-new/{$release->getKey()}");
    }
}
