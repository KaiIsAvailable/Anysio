@php
    $canEdit = Gate::any(['super-admin', 'strata.manage setup']);
    $rows = $accounts->map(fn ($a) => [
        'id' => $a->id, 'unit' => $a->label(), 'owner' => $a->billToName(), 'sqft' => $a->unit?->sqft,
        'account_no' => $a->account_no, 'share_units' => $a->share_units !== null ? rtrim(rtrim((string) $a->share_units, '0'), '.') : null,
        'billing_starts_on' => $a->billing_starts_on?->toDateString(), 'is_active' => $a->is_active,
    ])->values();
@endphp
<div class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden"
     x-data="{ rows: @js($rows), filter: '', dirty: false,
        visible(row) { const f = this.filter.trim().toLowerCase(); return !f || [row.unit, row.owner, row.account_no].some(v => (v || '').toLowerCase().includes(f)); } }">
    <div class="flex flex-col gap-3 border-b border-gray-100 p-5 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-lg font-semibold text-slate-900">Unit billing accounts</h2>
            <p class="mt-1 text-sm text-gray-500">Owners come from the unit's owner and co-owners. Share units drive per-share-unit charges.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <label for="unit-filter" class="sr-only">Filter units</label>
            <x-form.text-input id="unit-filter" type="search" x-model="filter" placeholder="Filter unit, owner or account no" class="md:w-72" />
            @if ($canEdit)
                <x-form.form action="{{ route('admin.strata.units.sync', $scheme) }}" method="POST" :autofocus="false">
                    <x-form.secondary-button type="submit">Add new units</x-form.secondary-button>
                </x-form.form>
            @endif
        </div>
    </div>

    <x-form.form action="{{ route('admin.strata.units.update', $scheme) }}" method="PATCH" :autofocus="false">
        <input type="hidden" name="rows" :value="JSON.stringify(rows.map(({id, account_no, share_units, billing_starts_on, is_active}) => ({id, account_no, share_units, billing_starts_on, is_active})))">
        <div class="overflow-x-auto max-h-[70vh]">
            <table class="w-full min-w-[960px] divide-y divide-gray-200 text-left">
                <thead class="bg-gray-50 sticky top-0 z-10">
                    <tr>
                        <x-table.th name="Unit" />
                        <x-table.th name="Owner(s)" />
                        <x-table.th name="Sq Ft" />
                        <x-table.th name="Account No." />
                        <x-table.th name="Share Units" />
                        <x-table.th name="Billing Starts" />
                        <x-table.th name="Active" />
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="row in rows" :key="row.id">
                        <tr x-show="visible(row)" class="hover:bg-indigo-50">
                            <td class="px-6 py-3 text-sm font-semibold text-slate-900" x-text="row.unit"></td>
                            <td class="px-6 py-3 text-sm text-slate-900" x-text="row.owner"></td>
                            <td class="px-6 py-3 text-sm tabular-nums text-gray-500" x-text="row.sqft ?? '—'"></td>
                            <td class="px-6 py-2"><x-form.text-input x-model="row.account_no" @input="dirty = true" maxlength="50" :disabled="!$canEdit" aria-label="Account no" /></td>
                            <td class="px-6 py-2"><x-form.text-input type="number" step="0.0001" min="0" x-model="row.share_units" @input="dirty = true" :disabled="!$canEdit" aria-label="Share units" /></td>
                            <td class="px-6 py-2"><x-form.text-input type="date" x-model="row.billing_starts_on" @input="dirty = true" :disabled="!$canEdit" aria-label="Billing starts on" /></td>
                            <td class="px-6 py-2"><input type="checkbox" x-model="row.is_active" @change="dirty = true" @disabled(!$canEdit) class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" aria-label="Active"></td>
                        </tr>
                    </template>
                    <tr x-show="rows.length === 0"><td colspan="7" class="px-6 py-10 text-center text-sm text-gray-500">This property has no units yet. Add units under Properties, then click Add new units.</td></tr>
                </tbody>
            </table>
        </div>
        @if ($canEdit)
            <div class="flex items-center justify-end gap-3 border-t border-gray-100 p-4">
                <span x-show="dirty" x-cloak class="text-sm text-amber-600">Unsaved changes</span>
                <x-form.primary-button loading="loading">Save units</x-form.primary-button>
            </div>
        @endif
    </x-form.form>
</div>
