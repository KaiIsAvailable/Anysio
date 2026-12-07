<?php

namespace App\Services;

use App\Enums\HandbookBook;
use App\Models\HandbookChapter;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{Cache, Gate, Route, Storage};
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\{Heading, HtmlBlock};
use League\CommonMark\Extension\CommonMark\Node\Inline\{HtmlInline, Image, Link};
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Inline\{Newline, AbstractStringContainer};
use League\CommonMark\Node\Node;

class HandbookService
{
    private const CACHE_KEY = 'handbook.catalogue.v3';
    private const IMAGE_PATTERN = '/^[a-z0-9][a-z0-9._-]*\.(png|jpe?g|webp|gif)$/i';
    public const SECTION_ROUTE_PATTERN = '/^[A-Za-z0-9._-]+(#modal:[a-z0-9-]+)?$/';
    public const CHAPTER_ROUTE_PATTERN = '/^[A-Za-z0-9._-]+(\.\*)?$/';
    public const DISK = 'local';

    private static array $memo = [];
    private ?array $pages = null;

    /** Drops every cached copy: a new generation makes all earlier cache keys unused. */
    public static function flush(): void
    {
        Cache::forever(self::CACHE_KEY.'.generation', Str::random(12));
        self::$memo = [];
    }

    /**
     * Books this user may read. Each portal reads only its own guide: tenants the Tenant Guide,
     * owners the Owner Guide, staff the Staff Manual and Management Guide (plus the Owner Guide
     * when they also own places). The platform super admin reads every book.
     *
     * @return HandbookBook[] in book order
     */
    public function booksFor(?User $user): array
    {
        if (!$user) return [];
        $gate = Gate::forUser($user);
        if ($gate->allows('super-admin')) return HandbookBook::cases();

        $books = [];
        if ($gate->allows('is-tenant')) {
            $books[] = HandbookBook::TENANT;
        } elseif ($gate->denies('is-owner')) {
            array_push($books, HandbookBook::STAFF, HandbookBook::MANAGEMENT);
        }
        if ($gate->allows('is-owner') || $gate->allows('owner-portal')) $books[] = HandbookBook::OWNER;

        return $books;
    }

    public function canRead(?User $user): bool
    {
        return $this->booksFor($user) !== [];
    }

    public function canReadBook(?User $user, HandbookBook $book): bool
    {
        return in_array($book, $this->booksFor($user), true);
    }

    /** Published chapters of the books this user may read. */
    public function readableBy(?User $user): Collection
    {
        $books = array_map(fn (HandbookBook $book) => $book->value, $this->booksFor($user));

        return $this->catalogue()->whereIn('book', $books)->values();
    }

    // ------------------------------------------------------------------
    // Catalogue of published chapters (cached; flushed on every save)
    // ------------------------------------------------------------------

    public function catalogue(): Collection
    {
        // Rendered links are full addresses, so each site address (browser, console, queue) gets its own copy.
        $key = self::CACHE_KEY.'.'.Cache::get(self::CACHE_KEY.'.generation', '0').'.'.md5(url('/'));

        return self::$memo[$key] ??= collect(Cache::remember($key, now()->addWeek(), fn () => $this->buildCatalogue()));
    }

    private function buildCatalogue(): array
    {
        return HandbookChapter::published()->get()
            ->sortBy(fn (HandbookChapter $c) => sprintf('%02d-%08d-%s', $c->book->position(), $c->sort_order, Str::lower($c->title)))
            ->map(fn (HandbookChapter $chapter) => $this->entry($chapter))
            ->values()->all();
    }

    public function entry(HandbookChapter $chapter): array
    {
        $rendered = $this->render($chapter->body, $chapter);
        $sections = collect($rendered['sections'])->map(function (array $section) use ($chapter) {
            $mapped = collect($chapter->sections ?? [])->firstWhere('heading', $section['id']);
            return $section + ['routes' => $mapped['routes'] ?? []];
        })->all();

        return [
            'id' => $chapter->id,
            'book' => $chapter->book->value,
            'book_label' => $chapter->book->label(),
            'slug' => $chapter->slug,
            'title' => $chapter->title,
            'area' => $chapter->area,
            'summary' => $chapter->summary,
            'url' => route('handbook.show', [$chapter->book->value, $chapter->slug]),
            'headings' => $rendered['headings'],
            'sections' => $sections,
            'routes' => $chapter->routes ?? [],
            'html' => $rendered['html'],
        ];
    }

    public function inBook(HandbookBook $book): Collection
    {
        return $this->catalogue()->where('book', $book->value)->values();
    }

    public function find(HandbookBook $book, string $slug): ?array
    {
        return $this->catalogue()->first(fn ($c) => $c['book'] === $book->value && $c['slug'] === $slug);
    }

    public static function listItem(array $chapter): array
    {
        return collect($chapter)->except(['sections', 'routes', 'html', 'id'])->all();
    }

    // ------------------------------------------------------------------
    // Markdown rendering (sanitised: raw HTML stripped, unsafe links dropped)
    // ------------------------------------------------------------------

    /**
     * @return array{html: string, headings: array, sections: array, images: array, links: array}
     */
    public function render(string $body, ?HandbookChapter $chapter = null): array
    {
        $collected = ['headings' => [], 'sections' => [], 'images' => [], 'links' => []];

        $environment = new Environment([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 50,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addEventListener(DocumentParsedEvent::class, function (DocumentParsedEvent $event) use (&$collected, $chapter) {
            $document = $event->getDocument();
            $used = [];
            $zoomable = [];

            foreach ($document->iterator() as $node) {
                if ($node instanceof Heading && in_array($node->getLevel(), [2, 3], true)) {
                    $text = $this->plainText($node);
                    $id = $base = Str::slug($text) ?: 'section';
                    for ($n = 2; isset($used[$id]); $n++) $id = "{$base}-{$n}";
                    $used[$id] = true;
                    $node->data->set('attributes/id', $id);
                    $node->data->set('handbook_id', $id);
                    $collected['headings'][] = ['id' => $id, 'text' => $text, 'level' => $node->getLevel()];
                } elseif ($node instanceof Image) {
                    if ($this->resolveImage($node, $chapter, $collected['images'])) $zoomable[] = $node;
                } elseif ($node instanceof Link && str_starts_with($node->getUrl(), 'handbook:')) {
                    $target = $this->parseLink($node->getUrl());
                    $collected['links'][] = $target ? $target['key'] : $node->getUrl();
                    $node->setUrl($target ? $target['url'] : '#');
                    $node->data->set('attributes/data-handbook-link', $target['key'] ?? '');
                }
            }

            // Wrap each uploaded picture in a link to the full-size file: the page opens it in a
            // viewer, and the link still works from the keyboard or without scripts.
            foreach ($zoomable as $image) {
                if ($image->parent() instanceof Link) continue;
                $link = new Link($image->getUrl());
                $link->data->set('attributes/data-handbook-zoom', '');
                $link->data->set('attributes/aria-label', trim('Enlarge picture: '.$this->plainText($image), ': '));
                $image->replaceWith($link);
                $link->appendChild($image);
            }

            // Cut the chapter into sections at ## / ### for search and help.
            $current = ['id' => '', 'title' => '', 'level' => 0, 'text' => ''];
            foreach ($document->children() as $block) {
                if ($block instanceof Heading && $block->data->has('handbook_id')) {
                    $collected['sections'][] = $current;
                    $current = ['id' => $block->data->get('handbook_id'), 'title' => $this->plainText($block), 'level' => $block->getLevel(), 'text' => ''];
                } else {
                    $current['text'] = trim($current['text'].' '.$this->plainText($block));
                }
            }
            $collected['sections'][] = $current;
            $collected['sections'] = array_values(array_filter($collected['sections'], fn ($s) => $s['id'] !== '' || $s['text'] !== ''));
        });

        $html = (string) (new MarkdownConverter($environment))->convert($body);

        return ['html' => $html] + $collected;
    }

    private function plainText(Node $node): string
    {
        $text = '';
        foreach ($node->iterator() as $child) {
            // Raw HTML is stripped from the output, so it must not reach ids or search text either.
            if ($child instanceof HtmlInline || $child instanceof HtmlBlock) continue;
            if ($child instanceof AbstractStringContainer) $text .= $child->getLiteral();
            elseif ($child instanceof Newline) $text .= ' ';
        }

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** Points a chapter picture at its stored file; true when it is an uploaded picture. */
    private function resolveImage(Image $node, ?HandbookChapter $chapter, array &$images): bool
    {
        $url = $node->getUrl();
        if (str_contains($url, ':') || str_starts_with($url, '/')) return false; // absolute URLs are left alone

        $images[] = $url;
        if (!$chapter?->exists || !preg_match(self::IMAGE_PATTERN, $url)) {
            $node->setUrl('');
            return false;
        }

        $node->setUrl(route('handbook.image', [$chapter->id, $url]));
        $node->data->set('attributes/loading', 'lazy');
        $path = Storage::disk(self::DISK)->path($this->imagePath($chapter->id, $url));
        if (is_file($path) && ($size = @getimagesize($path))) {
            $node->data->set('attributes/width', (string) $size[0]);
            $node->data->set('attributes/height', (string) $size[1]);
        }

        return true;
    }

    /** handbook:<book>/<slug>#anchor → reader URL. */
    public function parseLink(string $href): ?array
    {
        if (!preg_match('~^handbook:([a-z]+)/([a-z0-9-]+)(?:#([a-z0-9-]*))?$~', $href, $m)) return null;
        $book = HandbookBook::tryFrom($m[1]);
        if (!$book) return null;

        return [
            'key' => "{$m[1]}/{$m[2]}",
            'url' => route('handbook.show', [$m[1], $m[2]]).(!empty($m[3]) ? '#'.$m[3] : ''),
        ];
    }

    public function imagePath(string $chapterId, string $file = ''): string
    {
        return rtrim("handbook/{$chapterId}/{$file}", '/');
    }

    public function images(HandbookChapter $chapter): array
    {
        return collect(Storage::disk(self::DISK)->files($this->imagePath($chapter->id)))
            ->map(fn ($path) => basename($path))->sort()->values()->all();
    }

    public static function isImageName(string $file): bool
    {
        return (bool) preg_match(self::IMAGE_PATTERN, $file);
    }

    // ------------------------------------------------------------------
    // Search
    // ------------------------------------------------------------------

    public function search(string $query, ?User $reader): array
    {
        $words = array_values(array_filter(preg_split('/\s+/u', mb_strtolower(trim(mb_substr($query, 0, 100))))));
        if (!$words) return [];

        $hits = [];
        foreach ($this->readableBy($reader) as $position => $chapter) {
            $chapterText = mb_strtolower($chapter['title'].' '.$chapter['area']);
            foreach ($chapter['sections'] as $section) {
                $sectionTitle = mb_strtolower($section['title']);
                $haystack = $chapterText.' '.$sectionTitle.' '.mb_strtolower($section['text']);
                if (collect($words)->contains(fn ($w) => !str_contains($haystack, $w))) continue;

                $rank = collect($words)->every(fn ($w) => str_contains(mb_strtolower($chapter['title']), $w)) ? 0
                    : (collect($words)->every(fn ($w) => str_contains($sectionTitle, $w)) ? 1 : 2);
                $hits[] = [
                    'rank' => $rank, 'position' => $position,
                    'book' => $chapter['book'], 'book_label' => $chapter['book_label'],
                    'slug' => $chapter['slug'], 'title' => $chapter['title'], 'area' => $chapter['area'],
                    'url' => $chapter['url'].($section['id'] !== '' ? '#'.$section['id'] : ''),
                    'section_id' => $section['id'], 'section_title' => $section['title'],
                    'snippet' => $this->snippet($section['text'] ?: $chapter['summary'] ?? '', $words),
                ];
            }
        }

        usort($hits, fn ($a, $b) => [$a['rank'], $a['position']] <=> [$b['rank'], $b['position']]);

        return array_map(fn ($hit) => collect($hit)->except(['rank', 'position'])->all(), array_slice($hits, 0, 30));
    }

    private function snippet(string $text, array $words): string
    {
        $lower = mb_strtolower($text);
        $at = collect($words)->map(fn ($w) => mb_strpos($lower, $w))->filter(fn ($p) => $p !== false)->min() ?? 0;
        $start = max(0, $at - 60);
        $snippet = mb_substr($text, $start, 160);

        return ($start > 0 ? '…' : '').$snippet.(mb_strlen($text) > $start + 160 ? '…' : '');
    }

    // ------------------------------------------------------------------
    // Contextual help: page route → chapter section
    // ------------------------------------------------------------------

    public function helpFor(?string $routeName, ?User $reader): array
    {
        $empty = ['book' => null, 'slug' => null, 'title' => null, 'section_id' => null, 'section_title' => null,
            'url' => route('handbook.index'), 'overview' => false, 'query' => $this->moduleWords($routeName)];
        if (!$routeName) return $empty;
        $chapters = $this->readableBy($reader);

        // 1. A section mapped to this page (book order first, so staff get the Staff Manual).
        foreach ($chapters as $chapter) {
            foreach ($chapter['sections'] as $section) {
                if ($this->matchesRoute($section['routes'], $routeName)) {
                    return $this->target($chapter, $section) + ['query' => $empty['query']];
                }
            }
        }

        // 2. A chapter that explains the page as a whole (usually a module overview).
        $chapter = $chapters->first(fn ($c) => $this->matchesRoute($c['routes'], $routeName));

        return $chapter ? $this->target($chapter, null) + ['query' => $empty['query']] : $empty;
    }

    private function target(array $chapter, ?array $section): array
    {
        return [
            'book' => $chapter['book'], 'slug' => $chapter['slug'], 'title' => $chapter['title'],
            'section_id' => $section['id'] ?? null, 'section_title' => $section['title'] ?? null,
            'url' => $chapter['url'].(($section['id'] ?? '') !== '' ? '#'.$section['id'] : ''),
            'overview' => $section === null,
        ];
    }

    public function matchesRoute(array $patterns, string $name): bool
    {
        foreach ($patterns as $pattern) {
            if ($pattern === $name) return true;
            if (str_ends_with($pattern, '.*') && !str_contains($name, '#') && Str::is($pattern, $name)) return true;
        }

        return false;
    }

    /** admin.purchase-orders.show → "purchase orders". */
    private function moduleWords(?string $routeName): string
    {
        $parts = explode('.', (string) $routeName);
        if (in_array($parts[0], ['admin', 'tenants', 'owner-portal'], true)) array_shift($parts);

        return Str::of(Str::snake($parts[0] ?? ''))->replace(['-', '_'], ' ')->trim()->value();
    }

    // ------------------------------------------------------------------
    // Pages (for coverage and the route picker)
    // ------------------------------------------------------------------

    /** Named GET routes behind auth whose controller action returns a view. */
    public function pageRoutes(): array
    {
        if ($this->pages !== null) return $this->pages;

        $pages = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (!$name || !in_array('GET', $route->methods(), true) || str_starts_with($name, 'handbook.')
                || str_starts_with($name, 'admin.handbook-chapters.') || !in_array('auth', $route->gatherMiddleware(), true)) continue;

            $action = $route->getAction('uses');
            if (!is_string($action) || !str_contains($action, '@')) continue;
            [$class, $method] = explode('@', $action);
            try {
                $reflection = new \ReflectionMethod($class, $method);
                $lines = array_slice(file($reflection->getFileName()), $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1);
                if (preg_match('/\bview\(|View::make\(/', implode('', $lines))) $pages[] = $name;
            } catch (\ReflectionException) {
                continue;
            }
        }
        sort($pages);

        return $this->pages = $pages;
    }

    public function uncoveredPages(): array
    {
        $mapped = $this->catalogue()->flatMap(fn ($c) => collect($c['sections'])->flatMap(fn ($s) => $s['routes']))->unique()->all();

        return array_values(array_filter($this->pageRoutes(), fn ($page) => !$this->matchesRoute($mapped, $page)));
    }

    // ------------------------------------------------------------------
    // Validation shared by save and the list's "needs fixing" badge
    // ------------------------------------------------------------------

    /**
     * Checks that need the parsed body or the app's routes. Returns field => messages.
     */
    public function contentErrors(array $data, ?HandbookChapter $chapter = null): array
    {
        $errors = [];
        $rendered = $this->render($data['body'] ?? '', $chapter);
        $headingIds = array_column($rendered['headings'], 'id');

        $seen = [];
        foreach ($data['sections'] ?? [] as $i => $section) {
            $heading = $section['heading'] ?? '';
            if (!in_array($heading, $headingIds, true)) {
                $errors["sections.$i.heading"][] = "Section \"{$heading}\" is mapped to a page, but the content has no ## or ### heading with that id.";
            } elseif (isset($seen[$heading])) {
                $errors["sections.$i.heading"][] = "Section \"{$heading}\" is listed twice.";
            }
            $seen[$heading] = true;
            foreach ($section['routes'] ?? [] as $route) {
                if ($message = $this->sectionRouteError($route)) $errors["sections.$i.routes"][] = $message;
            }
        }

        foreach ($data['routes'] ?? [] as $route) {
            if ($message = $this->chapterRouteError($route)) $errors['routes'][] = $message;
        }

        foreach (array_unique($rendered['links']) as $link) {
            if ($message = $this->linkError($link, $data)) $errors['body'][] = $message;
        }

        $available = $chapter?->exists ? $this->images($chapter) : [];
        foreach (array_unique($rendered['images']) as $image) {
            if (!$chapter?->exists) {
                $errors['body'][] = "Image \"{$image}\": save the chapter first, then upload its images.";
            } elseif (!self::isImageName($image) || !in_array($image, $available, true)) {
                $errors['body'][] = "Image \"{$image}\" has not been uploaded to this chapter.";
            }
        }

        return $errors;
    }

    /** Quick check for the list page: routes and links that no longer exist. */
    public function problems(HandbookChapter $chapter): array
    {
        $problems = [];
        foreach ($chapter->sections ?? [] as $section) {
            foreach ($section['routes'] ?? [] as $route) {
                if ($message = $this->sectionRouteError($route)) $problems[] = $message;
            }
        }
        foreach ($chapter->routes ?? [] as $route) {
            if ($message = $this->chapterRouteError($route)) $problems[] = $message;
        }
        preg_match_all('~\(handbook:([a-z]+/[a-z0-9-]+)~', $chapter->body, $matches);
        foreach (array_unique($matches[1]) as $key) {
            if ($message = $this->linkError($key, $chapter->snapshot())) $problems[] = $message;
        }

        return $problems;
    }

    private function sectionRouteError(string $route): ?string
    {
        if (!preg_match(self::SECTION_ROUTE_PATTERN, $route)) return "\"{$route}\" is not a page name.";

        return Route::has(Str::before($route, '#')) ? null : "Page \"{$route}\" does not exist.";
    }

    private function chapterRouteError(string $route): ?string
    {
        if (!preg_match(self::CHAPTER_ROUTE_PATTERN, $route)) return "\"{$route}\" is not a page name or family (name.*).";
        if (str_ends_with($route, '.*')) {
            return collect($this->pageRoutes())->contains(fn ($page) => Str::is($route, $page)) ? null : "No page matches \"{$route}\".";
        }

        return Route::has($route) ? null : "Page \"{$route}\" does not exist.";
    }

    private function linkError(string $key, array $data): ?string
    {
        if (!preg_match('~^([a-z]+)/([a-z0-9-]+)$~', $key, $m) || !HandbookBook::tryFrom($m[1])) {
            return "Link \"{$key}\" is not a handbook chapter link (handbook:book/slug).";
        }
        $self = ($data['book'] ?? null) === $m[1] && ($data['slug'] ?? null) === $m[2];

        return $self || HandbookChapter::where('book', $m[1])->where('slug', $m[2])->exists()
            ? null : "Link to \"{$key}\" points at a chapter that does not exist.";
    }
}
