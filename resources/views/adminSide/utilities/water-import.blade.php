{{-- Temporary one-time water history import page: remove with its routes and controller methods once the import is done. --}}
<x-app-layout>
    <div class="py-12 bg-gray-50 min-h-screen font-sans">
        <div class="max-w-page mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div>
                <a href="{{ route('admin.utilities.index', ['management_user_id' => $manager->id]) }}" class="mb-3 inline-flex items-center text-indigo-600 hover:text-indigo-900 text-sm font-medium transition-colors">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    Back to Utilities
                </a>
                <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Import Water History</h1>
                <p class="mt-2 text-sm text-gray-500">Load readings that were already billed outside Anysio. Each unit gets an active water meter, and the readings are saved as history that is never invoiced. November's Previous reading then comes from the last imported reading.</p>
            </div>

            <div class="bg-white rounded-xl shadow-lg border border-gray-100 p-5">
                <x-form.form method="POST" action="{{ route('admin.utilities.water-import.preview') }}" enctype="multipart/form-data" :autofocus="false" class="flex flex-wrap items-end gap-4">
                    <input type="hidden" name="management_user_id" value="{{ $manager->id }}">
                    <div class="w-full md:w-96">
                        <x-form.input-label for="water-import-file" value="Excel or CSV file" class="mb-1" />
                        <x-form.file-input id="water-import-file" name="file" accept=".xlsx,.csv" required />
                    </div>
                    <x-form.primary-button loading="loading">Preview</x-form.primary-button>
                    <p class="w-full text-xs text-gray-500">Columns: Read Date (dd-mm-yyyy), Unit Number, Previous, Current, Usage, Bill Amount, Charge Date, Notes. Units are matched by unit no in your properties. Nothing is saved until you confirm.</p>
                </x-form.form>
            </div>

            @if($preview)
                <div class="bg-white rounded-xl shadow-lg border border-gray-100">
                    <div class="p-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-4">
                        <div class="text-sm text-slate-700">
                            <span class="font-semibold">{{ count($preview['units']) }}</span> unit(s) ready,
                            <span class="font-semibold">{{ collect($preview['units'])->where('new_meter', true)->count() }}</span> new water meter(s),
                            <span class="font-semibold {{ $preview['skipped'] ? 'text-red-600' : '' }}">{{ count($preview['skipped']) }}</span> skipped.
                        </div>
                        @if($preview['units'])
                            <x-form.form method="POST" action="{{ route('admin.utilities.water-import.confirm') }}" :autofocus="false">
                                <input type="hidden" name="management_user_id" value="{{ $manager->id }}">
                                <x-form.primary-button loading="loading">Confirm Import</x-form.primary-button>
                            </x-form.form>
                        @endif
                    </div>
                    @if($preview['skipped'])
                        <div class="p-5 border-b border-gray-100">
                            <h2 class="text-sm font-semibold text-red-700 mb-3">Skipped (fix these in the file and upload again, or enter them by hand)</h2>
                            <div class="overflow-x-auto"><table class="w-full divide-y divide-gray-200 text-left">
                                <thead class="bg-gray-50"><tr><x-table.th name="Line(s)" /><x-table.th name="Unit No" /><x-table.th name="Reason" /></tr></thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($preview['skipped'] as $row)
                                        <tr class="text-sm"><td class="px-6 py-3 text-gray-500">{{ $row['line'] }}</td><td class="px-6 py-3 font-medium text-slate-900">{{ $row['unit_no'] }}</td><td class="px-6 py-3 text-red-700">{{ $row['reason'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table></div>
                        </div>
                    @endif
                    <div class="overflow-x-auto max-h-[32rem]">
                        <table class="w-full divide-y divide-gray-200 text-left">
                            <thead class="bg-gray-50 sticky top-0"><tr><x-table.th name="Property" /><x-table.th name="Unit No" /><x-table.th name="Water Meter" /><x-table.th name="Readings (Previous → Current)" /></tr></thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($preview['units'] as $unit)
                                    <tr class="text-sm align-top">
                                        <td class="px-6 py-3 text-gray-600">{{ $unit['property'] ?? '-' }}</td>
                                        <td class="px-6 py-3 font-medium text-slate-900">{{ $unit['unit_no'] }}</td>
                                        <td class="px-6 py-3"><span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ $unit['new_meter'] ? 'bg-indigo-50 text-indigo-700' : 'bg-gray-100 text-gray-700' }}">{{ $unit['new_meter'] ? 'New' : 'Existing' }}</span></td>
                                        <td class="px-6 py-3 text-gray-700">{!! collect($unit['readings'])->map(fn ($r) => e($r))->implode('<br>') !!}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-6 py-8 text-center text-sm text-gray-500">No units can be imported from this file.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="bg-white rounded-xl shadow-lg border border-gray-100">
                <div class="p-5 border-b border-gray-100"><h2 class="text-lg font-semibold text-slate-900">Past Imports</h2>
                    <p class="mt-1 text-xs text-gray-500">Revert deletes that import's readings, removes the meters it created and restores the others. It is refused once later readings depend on it.</p></div>
                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-gray-200 text-left">
                        <thead class="bg-gray-50"><tr><x-table.th name="Imported At" /><x-table.th name="Readings" /><x-table.th name="Meters" /><x-table.th name="Action" /></tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($batches as $batch)
                                <tr class="text-sm">
                                    <td class="px-6 py-3 text-slate-900">{{ $batch['imported_at'] ? \Carbon\Carbon::parse($batch['imported_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') : '-' }}</td>
                                    <td class="px-6 py-3">{{ number_format($batch['readings']) }}</td>
                                    <td class="px-6 py-3">{{ number_format($batch['meters']) }}</td>
                                    <td class="px-6 py-3" x-data="{ confirming: false }">
                                        <x-form.form method="DELETE" action="{{ route('admin.utilities.water-import.revert') }}" :autofocus="false" class="flex items-center gap-2">
                                            <input type="hidden" name="management_user_id" value="{{ $manager->id }}">
                                            <input type="hidden" name="batch" value="{{ $batch['batch'] }}">
                                            <x-form.secondary-button type="button" x-show="!confirming" @click="confirming = true">Revert</x-form.secondary-button>
                                            <template x-if="confirming">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-xs text-red-700">Delete {{ number_format($batch['readings']) }} reading(s)?</span>
                                                    <x-form.primary-button variant="danger" size="sm" loading="loading">Confirm Revert</x-form.primary-button>
                                                    <x-form.secondary-button type="button" @click="confirming = false">Cancel</x-form.secondary-button>
                                                </div>
                                            </template>
                                        </x-form.form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-8 text-center text-sm text-gray-500">No imports yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
