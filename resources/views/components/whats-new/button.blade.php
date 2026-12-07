{{--
    Top bar entry to What's New, with the number of versions this user has not opened yet.
    The super admin goes to the full page; everyone else gets a pop-up that shows one version at a time.
    With unread updates, the pop-up opens by itself (for example right after login). Opening it marks
    them as read, so it does not open again on the next page.
--}}
@php($whatsNew = app(\App\Services\WhatsNewService::class))
@if($whatsNew->canRead(auth()->user()))
@php($unread = $whatsNew->unreadCount(auth()->user()))
@php($iconClass = 'relative inline-flex h-10 w-10 items-center justify-center rounded-md transition hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 '.(request()->routeIs('whats-new.*') ? 'text-indigo-600' : 'text-gray-500'))
@php($icon = '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z" /><path d="M19 15l.8 1.9 1.9.8-1.9.8L19 20.4l-.8-1.9-1.9-.8 1.9-.8L19 15z" /></svg>')

@can('super-admin')
    <a href="{{ route('whats-new.index') }}" title="What's New" aria-label="{{ $unread ? "What's New, {$unread} unread" : "What's New" }}" class="{{ $iconClass }}">
        {!! $icon !!}
        @if($unread)
            <span class="absolute right-0.5 top-0.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full border-2 border-white bg-red-600 px-0.5 text-[10px] font-bold leading-none text-white" aria-hidden="true">{{ $unread > 9 ? '9+' : $unread }}</span>
        @endif
    </a>
@else
    <div x-data="{
            open: false, loading: false, failed: false, zoom: null,
            unread: {{ $unread }}, page: 1, total: 0, since: null, pages: {},
            url: @js(route('whats-new.version')),
            get current() { return this.pages[this.page] ?? null; },
            show() {
                this.open = true;
                this.unread = 0;
                document.body.classList.add('overflow-hidden');
                this.load(1);
                this.$nextTick(() => this.$refs.close?.focus());
            },
            close() {
                this.open = false;
                this.zoom = null;
                document.body.classList.remove('overflow-hidden');
                this.$refs.trigger.focus();
            },
            // Page 1 is the newest version; Previous goes back to older ones.
            older() { if (this.page < this.total) this.load(this.page + 1); },
            newer() { if (this.page > 1) this.load(this.page - 1); },
            async load(page) {
                if (this.pages[page]) { this.page = page; this.$refs.body?.scrollTo(0, 0); return; }
                this.loading = true;
                this.failed = false;
                try {
                    const query = new URLSearchParams({ page });
                    if (this.since) query.set('since', this.since);
                    const response = await fetch(this.url + '?' + query, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!response.ok) throw new Error(response.status);
                    const data = await response.json();
                    this.since ??= data.since;
                    this.total = data.total;
                    this.pages[data.page] = data;
                    this.page = data.page;
                    this.$refs.body?.scrollTo(0, 0);
                } catch (error) {
                    this.failed = true;
                } finally {
                    this.loading = false;
                }
            },
         }"
         x-init="if (unread > 0 && @js(!request()->routeIs('whats-new.*'))) setTimeout(() => { if (!open) show() }, 400)"
         @keydown.escape.window="if (open) { zoom ? zoom = null : close() }"
         @keydown.left.window="if (open && !zoom) older()"
         @keydown.right.window="if (open && !zoom) newer()">
        <button type="button" x-ref="trigger" @click="show()" title="What's New" aria-haspopup="dialog"
                :aria-label="unread ? `What's New, ${unread} unread` : `What's New`" class="{{ $iconClass }}">
            {!! $icon !!}
            <span x-show="unread > 0" x-cloak x-text="unread > 9 ? '9+' : unread"
                  class="absolute right-0.5 top-0.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full border-2 border-white bg-red-600 px-0.5 text-[10px] font-bold leading-none text-white" aria-hidden="true"></span>
        </button>

        <template x-teleport="body">
            <div x-show="open" x-cloak class="fixed inset-0 z-[110]" role="dialog" aria-modal="true" aria-labelledby="whats-new-modal-title">
                <div x-show="open" x-transition.opacity class="absolute inset-0 bg-gray-900/50" @click="close()" aria-hidden="true"></div>

                <div x-show="open"
                     x-transition:enter="transition ease-out duration-300 motion-reduce:transition-none"
                     x-transition:enter-start="-translate-y-full opacity-0"
                     x-transition:enter-end="translate-y-0 opacity-100"
                     x-transition:leave="transition ease-in duration-200 motion-reduce:transition-none"
                     x-transition:leave-start="translate-y-0 opacity-100"
                     x-transition:leave-end="-translate-y-full opacity-0"
                     class="pointer-events-none relative mx-auto flex w-full max-w-4xl items-start gap-2 px-2 pt-4 sm:gap-3 sm:px-4 sm:pt-8">

                    {{-- Previous: older version --}}
                    <button type="button" @click="older()" :disabled="loading || page >= total"
                            class="pointer-events-auto mt-40 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-gray-700 shadow-lg transition hover:bg-indigo-50 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-40"
                            aria-label="Previous update" title="Previous update">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 01-.02 1.06L8.832 10l3.938 3.71a.75.75 0 11-1.04 1.08l-4.5-4.25a.75.75 0 010-1.08l4.5-4.25a.75.75 0 011.06.02z" clip-rule="evenodd" /></svg>
                    </button>

                    <div class="pointer-events-auto flex max-h-[calc(100dvh-2rem)] min-w-0 flex-1 flex-col overflow-hidden rounded-2xl bg-white shadow-2xl sm:max-h-[calc(100dvh-4rem)]">
                        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                            <div class="min-w-0">
                                <h2 id="whats-new-modal-title" class="text-lg font-semibold text-gray-900">What's New</h2>
                                <p class="text-xs text-gray-500" x-show="total > 0" x-text="`Update ${current?.version ?? ''} · ${page} of ${total}`"></p>
                            </div>
                            <button type="button" x-ref="close" @click="close()" class="rounded-full p-2 text-gray-500 hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500" aria-label="Close What's New">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>

                        <div x-ref="body" class="relative min-h-[12rem] flex-1 overflow-y-auto" aria-live="polite">
                            <div x-show="loading" class="absolute inset-0 z-10 flex items-center justify-center bg-white/70">
                                <svg class="h-6 w-6 animate-spin text-indigo-600" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25" /><path fill="currentColor" class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" /></svg>
                                <span class="sr-only">Loading</span>
                            </div>
                            <p x-show="failed && !loading" class="p-8 text-center text-sm text-red-700">Could not load this update. Please try again.</p>
                            <div x-show="!failed && current && !current.html" class="p-10 text-center">
                                <p class="text-base font-semibold text-gray-900">Nothing new yet</p>
                                <p class="mt-1 text-sm text-gray-500">When we change something you use, it will be listed here.</p>
                            </div>
                            <div x-show="!failed && current?.html" x-html="current?.html ?? ''"></div>
                        </div>

                        <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-5 py-3 text-sm">
                            <span class="hidden text-xs text-gray-500 sm:inline">Use ← and → to switch updates.</span><span class="sm:hidden"></span>
                            <a href="{{ route('whats-new.index') }}" class="font-medium text-indigo-600 hover:text-indigo-800">See all updates</a>
                        </div>
                    </div>

                    {{-- Next: newer version --}}
                    <button type="button" @click="newer()" :disabled="loading || page <= 1"
                            class="pointer-events-auto mt-40 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white text-gray-700 shadow-lg transition hover:bg-indigo-50 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-40"
                            aria-label="Next update" title="Next update">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" /></svg>
                    </button>
                </div>

                <x-whats-new.zoom :escape="false" :teleport="false" />
            </div>
        </template>
    </div>
@endcan
@endif
