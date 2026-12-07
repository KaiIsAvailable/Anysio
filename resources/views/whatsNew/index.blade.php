<x-app-layout>
    <div class="min-h-screen bg-gray-50 py-8" x-data="{ zoom: null }">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight text-slate-900">What's New</h1>
                    <p class="mt-2 text-sm text-gray-500">What we changed in Anysio, update by update. Pictures show the page before and after the change.</p>
                </div>
                @can('super-admin')
                    <a href="{{ route('admin.releases.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50">Manage Releases</a>
                @endcan
            </div>

            <div class="space-y-6">
                @forelse($releases as $release)
                    <x-whats-new.release :release="$release" :is-new="$seenSince === null || $release->published_at->gt($seenSince)" />
                @empty
                    <div class="rounded-xl border border-gray-100 bg-white py-16 text-center shadow-sm">
                        <p class="text-base font-semibold text-gray-900">Nothing new yet</p>
                        <p class="mt-1 text-sm text-gray-500">When we change something you use, it will be listed here.</p>
                    </div>
                @endforelse
            </div>

            @if($releases->hasPages())
                <div class="mt-6">{{ $releases->links() }}</div>
            @endif
        </div>

        <x-whats-new.zoom />
    </div>
</x-app-layout>
