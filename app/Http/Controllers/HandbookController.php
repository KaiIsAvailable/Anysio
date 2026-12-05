<?php

namespace App\Http\Controllers;

use App\Enums\HandbookBook;
use App\Models\HandbookChapter;
use App\Services\HandbookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Gate, Storage};

/** Read-only handbook for staff-side users. */
class HandbookController extends Controller
{
    public function __construct(private HandbookService $handbook) {}

    public function index()
    {
        $first = $this->handbook->catalogue()->first();

        return $first ? redirect($first['url']) : $this->page(HandbookBook::STAFF, null);
    }

    public function book(HandbookBook $book)
    {
        $first = $this->handbook->inBook($book)->first();

        return $first ? redirect($first['url']) : $this->page($book, null);
    }

    public function show(HandbookBook $book, string $slug)
    {
        $chapter = $this->handbook->find($book, $slug);
        abort_unless($chapter, 404);

        return $this->page($book, $chapter);
    }

    public function panel(HandbookBook $book, string $slug)
    {
        $chapter = $this->handbook->find($book, $slug);
        abort_unless($chapter, 404);

        return response()->json(HandbookService::listItem($chapter) + ['html' => $chapter['html']]);
    }

    public function search(Request $request)
    {
        $request->validate(['q' => ['nullable', 'string', 'max:500']]);

        return response()->json(['hits' => $this->handbook->search((string) $request->query('q', ''))]);
    }

    public function help(Request $request)
    {
        $request->validate(['route' => ['nullable', 'string', 'max:150']]);

        return response()->json($this->handbook->helpFor($request->query('route')));
    }

    public function image(string $chapter, string $file)
    {
        abort_unless(HandbookService::isImageName($file), 404);
        $model = HandbookChapter::find($chapter);
        // Draft images are visible only to the editors who preview them.
        abort_unless($model && ($model->isPublished() || Gate::allows('super-admin')), 404);

        $path = $this->handbook->imagePath($model->id, $file);
        abort_unless(Storage::disk(HandbookService::DISK)->exists($path), 404);

        return Storage::disk(HandbookService::DISK)->response($path, $file, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    private function page(HandbookBook $book, ?array $chapter)
    {
        $books = collect(HandbookBook::cases())->map(fn (HandbookBook $b) => [
            'key' => $b->value,
            'label' => $b->label(),
            'description' => $b->description(),
            'url' => route('handbook.book', $b->value),
            'chapter_count' => $this->handbook->inBook($b)->count(),
        ]);

        return view('handbook.show', [
            'books' => $books,
            'book' => $book,
            'chapters' => $this->handbook->inBook($book)->map(fn ($c) => HandbookService::listItem($c)),
            'chapter' => $chapter,
            'editUrl' => $chapter && Gate::allows('super-admin') ? route('admin.handbook-chapters.edit', $chapter['id']) : null,
        ]);
    }
}
