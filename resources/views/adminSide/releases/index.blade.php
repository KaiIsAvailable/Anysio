<x-app-layout>
    <div class="min-h-screen bg-gray-50 py-10" x-data="{ deleting: null }">
        <div class="mx-auto max-w-page px-4 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight text-slate-900">Release Notes</h1>
                    <p class="mt-2 text-sm text-gray-500">Write what changed in each update, with before and after pictures. Published updates show in What's New for the readers you pick.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('whats-new.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50">Open What's New</a>
                    <div x-data="{ loading: false }">
                        <x-form.primary-button type="button" loading="loading" @click="loading = true; window.location.href = '{{ route('admin.releases.create') }}'">New Update</x-form.primary-button>
                    </div>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-lg">
                <div class="flex flex-wrap items-center justify-end gap-3 border-b border-gray-100 p-5">
                    <x-form.form method="GET" action="{{ route('admin.releases.index') }}" class="flex flex-wrap items-center gap-4">
                        <x-table.search placeholder="Search by update number or title..." :isAdvanceSearch="true"
                            :showStatusField="true" :statusOptions="['' => 'All statuses', 'draft' => 'Draft', 'published' => 'Published']" />
                    </x-form.form>
                </div>

                <div class="overflow-x-auto">
                    @if($releases->count())
                        <table class="w-full min-w-[860px] divide-y divide-gray-200 text-left">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Update</th>
                                    <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Changes</th>
                                    <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                    <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Published</th>
                                    <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Updated</th>
                                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach($releases as $release)
                                    <tr class="hover:bg-indigo-50/40">
                                        <td class="max-w-xl px-6 py-4">
                                            <div class="text-sm font-semibold text-gray-900">{{ $release->isPublished() ? $release->label() : $release->title }}</div>
                                            @if($release->isPublished())<div class="text-xs text-gray-500">{{ $release->title }}</div>@endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">{{ $release->changes_count }}</td>
                                        <td class="px-6 py-4">
                                            @if($release->isPublished())
                                                <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800">Published</span>
                                            @else
                                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">Draft</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">{{ $release->published_at?->format('d/m/Y') ?? '-' }}</td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                            {{ $release->updated_at?->format('d/m/Y') }}
                                            <div class="text-xs text-gray-500">{{ $release->editor?->name ? 'by '.$release->editor->name : '' }}</div>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            <div class="inline-flex items-center gap-3">
                                                <a href="{{ route('admin.releases.show', $release) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Preview</a>
                                                <a href="{{ route('admin.releases.edit', $release) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Edit</a>
                                                <button type="button" class="font-medium text-red-600 hover:text-red-800"
                                                    @click="deleting = { url: @js(route('admin.releases.destroy', $release)), name: @js($release->isPublished() ? $release->label() : $release->title) }; $dispatch('open-delete-release')">Delete</button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="py-16 text-center">
                            <p class="text-base font-semibold text-gray-900">No updates found</p>
                            <p class="mt-1 text-sm text-gray-500">Create the first update, or change the filters.</p>
                        </div>
                    @endif
                </div>

                @if($releases->hasPages())
                    <div class="border-t border-gray-100 px-6 py-4">{{ $releases->links() }}</div>
                @endif
            </div>
        </div>

        <x-modals.confirmation-modal id="delete-release" :title="__('Delete Update')">
            <x-form.form method="DELETE" :autofocus="false" x-bind:action="deleting?.url || ''">
                <p class="p-6 text-sm text-gray-600">Delete <strong x-text="deleting?.name || ''"></strong> and its pictures? Readers will no longer see it. This cannot be undone.</p>
                <div class="flex justify-end gap-3 border-t border-gray-100 p-4">
                    <x-form.secondary-button type="button" @click="$dispatch('close-delete-release')">Cancel</x-form.secondary-button>
                    <x-form.primary-button variant="danger" loading="loading">Delete Update</x-form.primary-button>
                </div>
            </x-form.form>
        </x-modals.confirmation-modal>
    </div>
</x-app-layout>
