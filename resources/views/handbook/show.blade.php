<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-4">
            <div class="min-w-0 flex-1">
                <nav class="text-sm text-gray-500" aria-label="Breadcrumb">
                    <a href="{{ route(app(\App\Services\LandingPageService::class)->routeFor(auth()->user())) }}" class="hover:text-gray-700">Home</a>
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('handbook.index') }}" class="hover:text-gray-700">Handbook</a>
                    @if($chapter)
                        <span aria-hidden="true">/</span>
                        <span class="text-gray-700">{{ $chapter['title'] }}</span>
                    @endif
                </nav>
                <h1 class="mt-1 text-2xl font-semibold text-gray-900">Handbook</h1>
                <p class="mt-1 text-sm text-gray-600">{{ $book->description() }}</p>
            </div>
            @if($books->count() > 1)
            <div class="flex flex-wrap gap-1 rounded-lg bg-gray-100 p-1" aria-label="Books">
                @foreach($books as $item)
                    <a href="{{ $item['url'] }}" @if($item['key'] === $book->value) aria-current="page" @endif
                       @class([
                           'rounded-md px-3.5 py-2 text-sm font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500',
                           'bg-white text-gray-900 shadow-sm' => $item['key'] === $book->value,
                           'text-gray-600 hover:text-gray-900' => $item['key'] !== $book->value,
                       ])>{{ $item['label'] }}</a>
                @endforeach
            </div>
            @endif
            @if($editUrl)
                <a href="{{ $editUrl }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50">Edit chapter</a>
            @endif
        </div>
    </x-slot>

    <div class="mx-auto flex max-w-page flex-col gap-6 px-4 py-6 sm:px-6 lg:flex-row lg:items-start lg:px-8">
        <aside class="w-full rounded-lg bg-white p-4 shadow-sm lg:sticky lg:top-6 lg:w-72 lg:shrink-0"
               x-data="handbookSearch({ searchUrl: @js(route('handbook.search')) })">
            <label for="handbook-search" class="text-xs font-semibold text-gray-600">Search the whole handbook</label>
            <input id="handbook-search" type="search" x-model="query" @input="runSearch()" maxlength="100" autocomplete="off"
                   placeholder="e.g. refund, meter reading"
                   class="mt-1.5 h-[38px] w-full rounded-md border-gray-300 px-3 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">

            <x-handbook.search-results class="mt-2" />

            <div x-show="query.trim() === ''" class="mt-4 space-y-4">
                @forelse($chapters->groupBy('area') as $area => $items)
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500">{{ $area }}</p>
                        <ul class="mt-1.5 space-y-0.5 text-sm">
                            @foreach($items as $item)
                                @php $active = $chapter && $chapter['slug'] === $item['slug']; @endphp
                                <li>
                                    <a href="{{ $item['url'] }}" @if($active) aria-current="page" @endif
                                       @class(['block rounded-md px-2 py-1.5', 'bg-indigo-50 font-semibold text-indigo-800' => $active, 'text-gray-700 hover:bg-gray-50' => !$active])>{{ $item['title'] }}</a>
                                    @if($active && collect($item['headings'])->where('level', 2)->isNotEmpty())
                                        <ul class="mb-1 ml-3 mt-1 space-y-1 border-l-2 border-indigo-100 pl-3 text-[13px]" aria-label="On this page">
                                            @foreach(collect($item['headings'])->where('level', 2) as $heading)
                                                <li><a href="#{{ $heading['id'] }}" class="text-indigo-600 hover:text-indigo-800">{{ $heading['text'] }}</a></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No chapters in this book yet.</p>
                @endforelse
            </div>
        </aside>

        <main class="min-w-0 flex-1 rounded-lg bg-white px-5 py-6 shadow-sm sm:px-10 sm:py-8">
            @if($chapter)
                <x-handbook.chapter-view :chapter="$chapter" />
            @else
                <div class="py-16 text-center">
                    <p class="text-base font-semibold text-gray-900">There are no chapters here yet</p>
                    <p class="mt-1 text-sm text-gray-500">Chapters appear here once they are published.</p>
                </div>
            @endif
        </main>
    </div>
</x-app-layout>
