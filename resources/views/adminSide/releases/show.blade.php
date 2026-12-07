<x-app-layout>
    <div class="min-h-screen bg-gray-50 py-8" x-data="{ zoom: null }">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <nav class="text-sm text-gray-500" aria-label="Breadcrumb">
                        <a href="{{ route('admin.releases.index') }}" class="text-indigo-600 hover:text-indigo-800">Release Notes</a>
                        <span aria-hidden="true">/</span> Preview
                    </nav>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">Preview: {{ $release->title }}</h1>
                    <p class="mt-1 text-sm text-gray-500">Every change is shown here. Each reader sees only the changes picked for them.</p>
                </div>
                <a href="{{ route('admin.releases.edit', $release) }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50">Edit</a>
            </div>

            <x-whats-new.release :release="$release" />
        </div>

        <x-whats-new.zoom />
    </div>
</x-app-layout>
