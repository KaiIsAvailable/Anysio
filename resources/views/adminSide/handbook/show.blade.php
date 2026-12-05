<x-app-layout>
    <div class="min-h-screen bg-gray-50 py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <nav class="text-sm text-gray-500" aria-label="Breadcrumb">
                    <a href="{{ route('admin.handbook-chapters.index') }}" class="text-indigo-600 hover:text-indigo-800">Handbook Chapters</a>
                    <span aria-hidden="true">/</span> Preview
                </nav>
                <div class="flex flex-wrap items-center gap-3">
                    @if($model->isPublished())
                        <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800">Published</span>
                        <a href="{{ $chapter['url'] }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">Open in Handbook</a>
                    @else
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">Draft — readers cannot see this yet</span>
                    @endif
                    <a href="{{ route('admin.handbook-chapters.edit', $model) }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700">Edit chapter</a>
                </div>
            </div>
            <div class="rounded-lg bg-white px-5 py-6 shadow-sm sm:px-10 sm:py-8">
                <x-handbook.chapter-view :chapter="$chapter" />
            </div>
        </div>
    </div>
</x-app-layout>
