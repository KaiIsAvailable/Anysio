<?php

namespace App\Http\Controllers;

use App\Enums\HandbookBook;
use App\Models\{HandbookChapter, HandbookChapterRevision};
use App\Services\HandbookService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Super admin editing of the platform-wide handbook. */
class HandbookChapterController extends Controller
{
    public function __construct(private HandbookService $handbook) {}

    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'handbook_book' => ['nullable', Rule::enum(HandbookBook::class)],
            'status' => ['nullable', Rule::in([HandbookChapter::STATUS_DRAFT, HandbookChapter::STATUS_PUBLISHED])],
            'trashed' => ['nullable', 'boolean'],
        ]);

        $query = HandbookChapter::query()->with('editor:id,name')
            ->when($request->boolean('trashed'), fn ($q) => $q->onlyTrashed())
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = '%'.$request->search.'%';
                $q->where(fn ($q) => $q->where('title', 'like', $search)->orWhere('area', 'like', $search)->orWhere('slug', 'like', $search));
            })
            ->when($request->filled('handbook_book'), fn ($q) => $q->where('book', $request->handbook_book))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('book')->orderBy('sort_order')->orderBy('title');

        $chapters = $query->paginate(15)->onEachSide(1)->withQueryString();
        $problems = $chapters->getCollection()->mapWithKeys(fn ($c) => [$c->id => $this->handbook->problems($c)]);

        $all = HandbookChapter::get(['id', 'book', 'slug', 'body', 'sections', 'routes', 'status']);
        $pages = $this->handbook->pageRoutes();
        $uncovered = $this->handbook->uncoveredPages();

        return view('adminSide.handbook.index', [
            'chapters' => $chapters,
            'problems' => $problems,
            'stats' => [
                'published' => $all->where('status', HandbookChapter::STATUS_PUBLISHED)->count(),
                'drafts' => $all->where('status', HandbookChapter::STATUS_DRAFT)->count(),
                'pages' => count($pages),
                'covered' => count($pages) - count($uncovered),
                'needs_fixing' => $all->filter(fn ($c) => $this->handbook->problems($c))->count(),
            ],
            'uncovered' => $uncovered,
        ]);
    }

    public function create(Request $request)
    {
        $chapter = new HandbookChapter([
            'book' => HandbookBook::tryFrom((string) $request->query('book')) ?? HandbookBook::STAFF,
            'sort_order' => 100,
            'status' => HandbookChapter::STATUS_DRAFT,
            'body' => '',
        ]);

        return $this->form($chapter);
    }

    public function store(Request $request)
    {
        $chapter = new HandbookChapter();
        $data = $this->validated($request, $chapter);
        $this->save($chapter, $data, $request->input('action'));

        return redirect()->route('admin.handbook-chapters.edit', $chapter)->with('success', $this->savedMessage($chapter));
    }

    public function show(HandbookChapter $handbookChapter)
    {
        $chapter = $this->handbook->entry($handbookChapter);

        return view('adminSide.handbook.show', ['model' => $handbookChapter, 'chapter' => $chapter]);
    }

    public function edit(HandbookChapter $handbookChapter)
    {
        return $this->form($handbookChapter);
    }

    public function update(Request $request, HandbookChapter $handbookChapter)
    {
        $data = $this->validated($request, $handbookChapter);
        $this->save($handbookChapter, $data, $request->input('action'));

        return redirect()->route('admin.handbook-chapters.edit', $handbookChapter)->with('success', $this->savedMessage($handbookChapter));
    }

    public function destroy(HandbookChapter $handbookChapter)
    {
        $handbookChapter->delete();

        return redirect()->route('admin.handbook-chapters.index')
            ->with('success', "\"{$handbookChapter->title}\" was deleted. You can restore it from Deleted chapters.");
    }

    public function restore(string $id)
    {
        $chapter = HandbookChapter::onlyTrashed()->findOrFail($id);
        $chapter->restore();

        return redirect()->route('admin.handbook-chapters.index')->with('success', "\"{$chapter->title}\" was restored.");
    }

    public function history(HandbookChapter $handbookChapter)
    {
        return view('adminSide.handbook.history', [
            'chapter' => $handbookChapter,
            'revisions' => $handbookChapter->revisions()->with('user:id,name')->paginate(20),
        ]);
    }

    public function restoreRevision(HandbookChapter $handbookChapter, HandbookChapterRevision $revision)
    {
        abort_unless($revision->handbook_chapter_id === $handbookChapter->id, 404);

        // The current status is kept: restoring old wording never publishes or hides a chapter by itself.
        $data = collect($revision->data)->only(HandbookChapter::CONTENT_FIELDS)->except('status')->all();
        $data['book'] = HandbookBook::from($data['book']);
        $errors = $this->handbook->contentErrors(['book' => $data['book']->value] + $data, $handbookChapter);
        $clash = HandbookChapter::withTrashed()->where('book', $data['book'])->where('slug', $data['slug'])->whereKeyNot($handbookChapter->id)->exists();
        if ($errors || $clash) {
            $messages = collect($errors)->flatten()->all();
            if ($clash) $messages[] = 'Another chapter now uses this version\'s slug.';

            return redirect()->back()->with('error', 'This version cannot be restored: '.implode(' ', $messages));
        }

        $this->save($handbookChapter, $data, $handbookChapter->isPublished() ? 'publish' : 'draft');

        return redirect()->route('admin.handbook-chapters.edit', $handbookChapter)->with('success', 'The selected version was restored.');
    }

    /** Server-rendered preview, identical to what readers get. */
    public function preview(Request $request)
    {
        $request->validate([
            'body' => ['nullable', 'string', 'max:200000'],
            'chapter_id' => ['nullable', 'string', 'exists:handbook_chapters,id'],
        ]);
        $chapter = $request->filled('chapter_id') ? HandbookChapter::find($request->chapter_id) : null;
        $rendered = $this->handbook->render((string) $request->input('body', ''), $chapter);

        return response()->json(['html' => $rendered['html'], 'headings' => $rendered['headings']]);
    }

    public function uploadImage(Request $request, HandbookChapter $handbookChapter)
    {
        $request->validate(['image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        $file = $request->file('image');
        $extension = strtolower($file->guessExtension() === 'jpeg' ? 'jpg' : ($file->guessExtension() ?: 'png'));
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $disk = Storage::disk(HandbookService::DISK);

        $name = "{$base}.{$extension}";
        for ($n = 2; $disk->exists($this->handbook->imagePath($handbookChapter->id, $name)); $n++) $name = "{$base}-{$n}.{$extension}";
        $file->storeAs($this->handbook->imagePath($handbookChapter->id), $name, HandbookService::DISK);

        return response()->json(['file' => $name, 'url' => route('handbook.image', [$handbookChapter->id, $name])]);
    }

    private function form(HandbookChapter $chapter)
    {
        return view('adminSide.handbook.form', [
            'chapter' => $chapter,
            'books' => HandbookBook::options(),
            'images' => $chapter->exists ? $this->handbook->images($chapter) : [],
            'pages' => $this->handbook->pageRoutes(),
            'headings' => $this->handbook->render(old('body', $chapter->body ?? ''), $chapter)['headings'],
            'imageUrlBase' => $chapter->exists ? route('handbook.image', [$chapter->id, '__file__']) : null,
        ]);
    }

    private function validated(Request $request, HandbookChapter $chapter): array
    {
        // Pages are typed comma-separated; store them as clean lists.
        $list = fn ($value) => collect(explode(',', (string) $value))->map(fn ($v) => trim($v))->filter()->unique()->values()->all();
        $sections = collect($request->input('sections', []))
            ->filter(fn ($s) => is_array($s) && (trim($s['heading'] ?? '') !== '' || trim($s['routes'] ?? '') !== ''))
            ->map(fn ($s) => ['heading' => trim($s['heading'] ?? ''), 'routes' => $list($s['routes'] ?? '')])
            ->values()->all();
        $request->merge(['sections_clean' => $sections, 'routes_clean' => $list($request->input('routes'))]);

        $data = $request->validate([
            'book' => ['required', Rule::enum(HandbookBook::class)],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::unique('handbook_chapters')->where('book', $request->input('book'))->ignore($chapter->id)],
            'title' => ['required', 'string', 'max:150'],
            'area' => ['required', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:99999'],
            'summary' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:200000'],
            'sections_clean' => ['array', 'max:50'],
            'sections_clean.*.heading' => ['required', 'string', 'max:120'],
            'sections_clean.*.routes' => ['required', 'array', 'min:1', 'max:20'],
            'routes_clean' => ['array', 'max:20'],
            'action' => ['required', Rule::in(['draft', 'publish'])],
        ], [
            'slug.regex' => 'Use lower-case letters, numbers and single hyphens only, e.g. record-a-payment.',
            'slug.unique' => 'Another chapter in this book (or a deleted one) already uses this slug.',
            'sections_clean.*.heading.required' => 'Choose the section this page opens.',
            'sections_clean.*.routes.required' => 'Enter at least one page for this section.',
        ]);

        $data = [
            'book' => $data['book'], 'slug' => $data['slug'], 'title' => $data['title'], 'area' => $data['area'],
            'sort_order' => (int) $data['sort_order'], 'summary' => $data['summary'] ?? null, 'body' => $data['body'],
            'sections' => $sections, 'routes' => $request->input('routes_clean'),
        ];

        $errors = $this->handbook->contentErrors($data, $chapter);
        if ($errors) throw ValidationException::withMessages($errors);

        $data['book'] = HandbookBook::from($data['book']);

        return $data;
    }

    private function save(HandbookChapter $chapter, array $data, ?string $action): void
    {
        DB::transaction(function () use ($chapter, $data, $action) {
            $publish = $action === 'publish';
            $chapter->fill($data + [
                'status' => $publish ? HandbookChapter::STATUS_PUBLISHED : HandbookChapter::STATUS_DRAFT,
                'updated_by' => auth()->id(),
            ]);
            if (!$chapter->exists) $chapter->created_by = auth()->id();
            if ($publish && !$chapter->published_at) $chapter->published_at = now();
            $chapter->save();

            HandbookChapterRevision::create([
                'handbook_chapter_id' => $chapter->id,
                'data' => $chapter->snapshot(),
                'user_id' => auth()->id(),
            ]);
        });
    }

    private function savedMessage(HandbookChapter $chapter): string
    {
        return $chapter->isPublished() ? 'Chapter saved and published.' : 'Chapter saved as a draft. Readers cannot see it yet.';
    }
}
