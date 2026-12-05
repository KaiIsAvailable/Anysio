{{-- Side panel over the current page, so a half-filled form underneath keeps its input. --}}
<div x-data="handbookPanel({
        helpUrl: @js(route('handbook.help')),
        searchUrl: @js(route('handbook.search')),
        panelUrl: @js(route('handbook.panel', ['__book__', '__slug__'])),
        indexUrl: @js(route('handbook.index')),
     })"
     @handbook-open.window="show()"
     @keydown.escape.window="if (open) close()">
    <div x-show="open" x-cloak class="fixed inset-0 z-[60]" role="dialog" aria-modal="true" aria-labelledby="handbook-panel-title">
        <div x-show="open" x-transition.opacity class="absolute inset-0 bg-gray-900/40" @click="close()"></div>

        <aside x-show="open"
               x-transition:enter="transform transition ease-out duration-200 motion-reduce:transition-none" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
               x-transition:leave="transform transition ease-in duration-150 motion-reduce:transition-none" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
               class="absolute inset-y-0 right-0 flex w-full max-w-xl flex-col bg-white shadow-xl">
            <div class="border-b border-gray-200 px-5 py-4">
                <div class="flex items-center gap-3">
                    <h2 id="handbook-panel-title" class="flex-1 text-lg font-semibold text-gray-900">Handbook</h2>
                    <button type="button" x-ref="close" @click="close()" aria-label="Close the handbook"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-md text-gray-500 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" /></svg>
                    </button>
                </div>
                <p class="mt-0.5 text-sm text-gray-600" x-text="context" x-show="context"></p>
                <label for="handbook-panel-search" class="sr-only">Search the whole handbook</label>
                <input id="handbook-panel-search" x-ref="search" type="search" x-model="query" @input="runSearch()" maxlength="100" autocomplete="off"
                       placeholder="Search the whole handbook"
                       class="mt-3 h-[38px] w-full rounded-md border-gray-300 px-3 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div x-ref="body" class="relative flex-1 overflow-y-auto px-5 py-5" @click="bodyClick($event)">
                <x-handbook.search-results :pick="true" />

                <div x-show="query.trim() === ''">
                    <p x-show="loading" class="text-sm text-gray-500">Loading…</p>
                    <p x-show="!loading && failed" class="text-sm text-red-600">The handbook could not be loaded. Please try again.</p>
                    <template x-if="!loading && chapter">
                        <article>
                            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600" x-text="chapter.book_label + ' · ' + chapter.area"></p>
                            <h3 class="mt-1 text-xl font-bold text-gray-900" x-text="chapter.title"></h3>
                            <p class="mt-1.5 text-sm text-gray-600" x-show="chapter.summary" x-text="chapter.summary"></p>
                            <div class="handbook-prose mt-5" x-html="chapter.html"></div>
                        </article>
                    </template>
                </div>
            </div>

            <div class="flex justify-end border-t border-gray-200 px-5 py-3">
                <a :href="fullUrl()" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">Open in Handbook</a>
            </div>
        </aside>
    </div>
</div>
