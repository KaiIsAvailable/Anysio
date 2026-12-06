<x-app-layout>
    <div class="min-h-screen bg-gray-50 py-10" x-data="{ deleting: null }">
        <div class="mx-auto max-w-page px-4 sm:px-6 lg:px-8">
            <div class="mb-6 flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight text-slate-900">Handbook Chapters</h1>
                    <p class="mt-2 text-sm text-gray-500">The in-app manual every staff-side user reads. Only published chapters are shown to readers.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('handbook.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50">Open Handbook</a>
                    <div x-data="{ loading: false }">
                        <x-form.primary-button type="button" loading="loading" @click="loading = true; window.location.href = '{{ route('admin.handbook-chapters.create') }}'">New Chapter</x-form.primary-button>
                    </div>
                </div>
            </div>

            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
                    <p class="text-sm text-gray-500">Published chapters</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ $stats['published'] }}</p>
                </div>
                <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm">
                    <p class="text-sm text-gray-500">Drafts</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ $stats['drafts'] }}</p>
                </div>
                <div class="rounded-xl border border-gray-100 bg-white p-4 shadow-sm" x-data="{ showPages: false }">
                    <p class="text-sm text-gray-500">Pages with help</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ $stats['covered'] }} <span class="text-base font-medium text-gray-500">of {{ $stats['pages'] }}</span></p>
                    @if($uncovered)
                        <button type="button" class="mt-1 text-sm font-medium text-indigo-600 hover:text-indigo-800" @click="showPages = !showPages" :aria-expanded="showPages">See pages without help</button>
                        <ul x-show="showPages" x-cloak class="mt-2 max-h-48 space-y-0.5 overflow-y-auto font-mono text-xs text-gray-600">
                            @foreach($uncovered as $page)
                                <li>{{ $page }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <div @class(['rounded-xl border p-4 shadow-sm', 'border-amber-200 bg-amber-50' => $stats['needs_fixing'], 'border-gray-100 bg-white' => !$stats['needs_fixing']])>
                    <p @class(['text-sm', 'text-amber-800' => $stats['needs_fixing'], 'text-gray-500' => !$stats['needs_fixing']])>Need fixing</p>
                    <p @class(['mt-1 text-2xl font-bold', 'text-amber-800' => $stats['needs_fixing'], 'text-gray-900' => !$stats['needs_fixing']])>{{ $stats['needs_fixing'] }}</p>
                    <p @class(['text-xs', 'text-amber-800' => $stats['needs_fixing'], 'text-gray-500' => !$stats['needs_fixing']])>A page or linked chapter no longer exists</p>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-gray-100 bg-white shadow-lg">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 p-5">
                    <div class="flex gap-1 rounded-lg bg-gray-100 p-1 text-sm">
                        <a href="{{ route('admin.handbook-chapters.index') }}" @class(['rounded-md px-3 py-1.5 font-medium', 'bg-white shadow-sm text-gray-900' => !request()->boolean('trashed'), 'text-gray-600' => request()->boolean('trashed')])>Chapters</a>
                        <a href="{{ route('admin.handbook-chapters.index', ['trashed' => 1]) }}" @class(['rounded-md px-3 py-1.5 font-medium', 'bg-white shadow-sm text-gray-900' => request()->boolean('trashed'), 'text-gray-600' => !request()->boolean('trashed')])>Deleted chapters</a>
                    </div>
                    <x-form.form method="GET" action="{{ route('admin.handbook-chapters.index') }}" class="flex flex-wrap items-center gap-4">
                        @if(request()->boolean('trashed'))
                            <input type="hidden" name="trashed" value="1">
                        @endif
                        <x-table.search placeholder="Search by title, area or slug..." :isAdvanceSearch="true"
                            :showStatusField="true" :statusOptions="['' => 'All statuses', 'draft' => 'Draft', 'published' => 'Published']"
                            :customFilterDefaults="['handbook_book' => '']"
                            :selectFilters="['handbook_book' => ['Book', ['' => 'All books'] + \App\Enums\HandbookBook::options()]]" />
                    </x-form.form>
                </div>

                <div class="overflow-x-auto">
                    @if($chapters->count())
                        <table class="w-full min-w-[960px] divide-y divide-gray-200 text-left">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Chapter</th>
                                    <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Book</th>
                                    <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Area</th>
                                    <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                    <th class="px-6 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">Updated</th>
                                    <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach($chapters as $chapter)
                                    @php $chapterProblems = $problems[$chapter->id] ?? []; @endphp
                                    <tr class="hover:bg-indigo-50/40">
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-semibold text-gray-900">{{ $chapter->title }}</div>
                                            <div class="text-xs text-gray-500">{{ $chapter->slug }} · order {{ $chapter->sort_order }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">{{ $chapter->book->label() }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-700">{{ $chapter->area }}</td>
                                        <td class="px-6 py-4">
                                            <div class="flex flex-wrap gap-1.5">
                                                @if($chapter->isPublished())
                                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800">Published</span>
                                                @else
                                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700">Draft</span>
                                                @endif
                                                @if($chapterProblems)
                                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800" title="{{ implode(' ', $chapterProblems) }}">Needs fixing</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-600">
                                            {{ $chapter->updated_at?->format('d/m/Y') }}
                                            <div class="text-xs text-gray-500">{{ $chapter->editor?->name ? 'by '.$chapter->editor->name : '' }}</div>
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-sm">
                                            @if($chapter->trashed())
                                                <x-form.form method="PATCH" action="{{ route('admin.handbook-chapters.restore', $chapter->id) }}" :autofocus="false" class="inline">
                                                    <x-form.primary-button size="sm" loading="loading">Restore</x-form.primary-button>
                                                </x-form.form>
                                            @else
                                                <div class="inline-flex items-center gap-3">
                                                    <a href="{{ route('admin.handbook-chapters.show', $chapter) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Preview</a>
                                                    <a href="{{ route('admin.handbook-chapters.edit', $chapter) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Edit</a>
                                                    <a href="{{ route('admin.handbook-chapters.history', $chapter) }}" class="font-medium text-indigo-600 hover:text-indigo-800">History</a>
                                                    <button type="button" class="font-medium text-red-600 hover:text-red-800"
                                                        @click="deleting = { url: @js(route('admin.handbook-chapters.destroy', $chapter)), name: @js($chapter->title) }; $dispatch('open-delete-handbook-chapter')">Delete</button>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="py-16 text-center">
                            <p class="text-base font-semibold text-gray-900">{{ request()->boolean('trashed') ? 'No deleted chapters' : 'No chapters found' }}</p>
                            <p class="mt-1 text-sm text-gray-500">{{ request()->boolean('trashed') ? 'Deleted chapters appear here and can be restored.' : 'Create the first chapter, or change the filters.' }}</p>
                        </div>
                    @endif
                </div>

                @if($chapters->hasPages())
                    <div class="border-t border-gray-100 px-6 py-4">{{ $chapters->links() }}</div>
                @endif
            </div>
        </div>

        <x-modals.confirmation-modal id="delete-handbook-chapter" :title="__('Delete Chapter')">
            <x-form.form method="DELETE" :autofocus="false" x-bind:action="deleting?.url || ''">
                <p class="p-6 text-sm text-gray-600">Delete <strong x-text="deleting?.name || ''"></strong>? Readers will no longer see it. You can restore it later from Deleted chapters.</p>
                <div class="flex justify-end gap-3 border-t border-gray-100 p-4">
                    <x-form.secondary-button type="button" @click="$dispatch('close-delete-handbook-chapter')">Cancel</x-form.secondary-button>
                    <x-form.primary-button variant="danger" loading="loading">Delete Chapter</x-form.primary-button>
                </div>
            </x-form.form>
        </x-modals.confirmation-modal>
    </div>
</x-app-layout>
