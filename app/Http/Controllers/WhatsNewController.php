<?php

namespace App\Http\Controllers;

use App\Models\ReleaseChange;
use App\Services\WhatsNewService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{Blade, Storage};

/** Every signed-in user: read the release notes meant for their side of Anysio. */
class WhatsNewController extends Controller
{
    public function __construct(private WhatsNewService $whatsNew) {}

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($this->whatsNew->canRead($user), 403);

        $seenSince = $this->whatsNew->seenSince($user);
        $releases = $this->whatsNew->feedFor($user);
        $this->whatsNew->markSeen($user);

        return view('whatsNew.index', [
            'releases' => $releases,
            'seenSince' => $seenSince,
            'whatsNew' => $this->whatsNew,
        ]);
    }

    /**
     * One version at a time for the pop-up: page 1 is the newest.
     * The pop-up sends back the first answer's `since`, so versions stay marked new while the reader pages through.
     */
    public function version(Request $request)
    {
        $user = $request->user();
        abort_unless($this->whatsNew->canRead($user), 403);
        $request->validate(['page' => ['nullable', 'integer', 'min:1'], 'since' => ['nullable', 'date']]);

        $seenSince = $this->whatsNew->seenSince($user);
        if ($request->filled('since')) {
            $since = Carbon::parse($request->input('since'));
            $seenSince = $seenSince ? $since->min($seenSince) : $since;
        }

        $releases = $this->whatsNew->feedFor($user, 1);
        $this->whatsNew->markSeen($user);
        $release = $releases->first();

        return response()->json([
            'total' => $releases->total(),
            'page' => $releases->currentPage(),
            'since' => $seenSince?->toIso8601String(),
            'version' => $release?->version,
            'html' => $release ? Blade::render('<x-whats-new.release :release="$release" :is-new="$isNew" class="border-0 shadow-none" />', [
                'release' => $release,
                'isNew' => $seenSince === null || $release->published_at->gt($seenSince),
            ]) : null,
        ]);
    }

    public function image(Request $request, ReleaseChange $change, string $side)
    {
        $path = $change->imagePath($side);
        abort_unless($path && $this->whatsNew->canSeeChange($request->user(), $change), 404);
        abort_unless(Storage::disk(WhatsNewService::DISK)->exists($path), 404);

        return Storage::disk(WhatsNewService::DISK)->response($path, basename($path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
