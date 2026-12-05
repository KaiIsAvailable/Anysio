<x-app-layout>
    <div class="min-h-screen bg-gray-50 py-8" x-data="{ restoring: null }">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <nav class="text-sm text-gray-500" aria-label="Breadcrumb">
                <a href="{{ route('admin.handbook-chapters.index') }}" class="text-indigo-600 hover:text-indigo-800">Handbook Chapters</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('admin.handbook-chapters.edit', $chapter) }}" class="text-indigo-600 hover:text-indigo-800">{{ $chapter->title }}</a>
                <span aria-hidden="true">/</span> History
            </nav>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Version history</h1>
            <p class="mt-1 text-sm text-gray-500">Every save keeps a version. Restoring a version copies its content back; the chapter stays {{ $chapter->isPublished() ? 'published' : 'a draft' }}.</p>

            <div class="mt-6 overflow-hidden rounded-xl border border-gray-100 bg-white shadow-lg">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] divide-y divide-gray-200 text-left">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Saved</th>
                                <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">By</th>
                                <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Title</th>
                                <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Saved as</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($revisions as $revision)
                                <tr x-data="{ open: false }">
                                    <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">{{ $revision->created_at?->format('d/m/Y H:i') }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-700">{{ $revision->user?->name ?? '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        {{ $revision->data['title'] ?? '' }}
                                        <div x-show="open" x-cloak class="mt-2 max-h-64 overflow-y-auto whitespace-pre-wrap rounded-md bg-gray-50 p-3 font-mono text-xs text-gray-700">{{ $revision->data['body'] ?? '' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-700">{{ ($revision->data['status'] ?? '') === 'published' ? 'Published' : 'Draft' }}</td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                        <div class="inline-flex items-center gap-3">
                                            <button type="button" class="font-medium text-indigo-600 hover:text-indigo-800" @click="open = !open" :aria-expanded="open" x-text="open ? 'Hide text' : 'Show text'"></button>
                                            @unless($loop->first && $revisions->onFirstPage())
                                                <button type="button" class="font-medium text-indigo-600 hover:text-indigo-800"
                                                    @click="restoring = @js(route('admin.handbook-chapters.revisions.restore', [$chapter, $revision])); $dispatch('open-restore-handbook-revision')">Restore</button>
                                            @else
                                                <span class="text-xs text-gray-500">Current</span>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">No versions yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($revisions->hasPages())
                    <div class="border-t border-gray-100 px-6 py-4">{{ $revisions->links() }}</div>
                @endif
            </div>
        </div>

        <x-modals.confirmation-modal id="restore-handbook-revision" :title="__('Restore Version')">
            <x-form.form method="POST" :autofocus="false" x-bind:action="restoring || ''">
                <p class="p-6 text-sm text-gray-600">Replace the chapter's current content with this version? The current content stays in the history.</p>
                <div class="flex justify-end gap-3 border-t border-gray-100 p-4">
                    <x-form.secondary-button type="button" @click="$dispatch('close-restore-handbook-revision')">Cancel</x-form.secondary-button>
                    <x-form.primary-button loading="loading">Restore Version</x-form.primary-button>
                </div>
            </x-form.form>
        </x-modals.confirmation-modal>
    </div>
</x-app-layout>
