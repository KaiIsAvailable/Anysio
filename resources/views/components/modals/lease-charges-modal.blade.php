{{-- Lease page > Modify Lease (current term): dates, agreement and charges. Rules are enforced in LeaseChargeService. --}}
@props(['editor', 'depositFeeTypes' => [], 'rentFeeTypes' => [], 'serviceFeeTypes' => [], 'managementFeeTypes' => [], 'open' => false])

@php
    $feeOptions = fn ($types) => collect($types)->map(fn ($fee) => ['value' => (string) $fee->id, 'label' => $fee->name])->values()->all();
    $depositOptions = $feeOptions($depositFeeTypes);
    $chargeOptions = $feeOptions(collect($rentFeeTypes)->concat($managementFeeTypes)->concat($serviceFeeTypes));
    $frequencyOptions = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'];
    $leaseEnd = $editor['end_date'];
    $datesLocked = $editor['date_lock'] ? 'true' : 'false';
    $agreementLocked = $editor['agreement_lock'] ? 'true' : 'false';
@endphp

<x-modal name="modify-lease" maxWidth="7xl" :shake-on-backdrop="true" :show="(bool) $open">
    <div class="p-6 space-y-6"
        x-data="{
            locked: @js($editor['locked']),
            original: { start: @js($editor['start_date']), end: @js($editor['end_date']), document: @js($editor['document_id']) },
            details: { start: @js($editor['start_date']), end: @js($editor['end_date']), document: @js($editor['document_id']) },
            documentSelection: @js(array_filter([$editor['document_id']])),
            charges: @js($editor['charges']).map(charge => ({ ...charge, newAmount: charge.amount, newDescription: charge.description,
                newFrequency: charge.frequency, frequencySelection: [charge.frequency],
                effectiveFrom: '', stopAfter: '', showStop: false, remove: false })),
            added: [],
            reason: '',
            saving: false,
            error: '',
            termsChanged(charge) {
                return charge.charge_type === 'recurring'
                    && (Number(charge.newAmount) !== Number(charge.amount) || charge.newFrequency !== charge.frequency);
            },
            addRow(kind) {
                this.added.push({ key: Date.now() + Math.random(), kind, fee_type_id: '', feeSelection: [], amount: '', description: '',
                    frequency: 'monthly', frequencySelection: ['monthly'], effective_from: '' });
            },
            kindLabel(kind) {
                return { deposit: 'Deposit', recurring: 'Recurring charge', one_time: 'One-time charge' }[kind];
            },
            payload() {
                const charges = {};
                this.charges.forEach(charge => {
                    const row = {};
                    if (charge.remove) row.remove = true;
                    if (charge.newDescription !== charge.description) row.description = charge.newDescription;
                    if (this.termsChanged(charge)) {
                        row.amount = charge.newAmount; row.frequency = charge.newFrequency; row.effective_from = charge.effectiveFrom;
                    }
                    if (charge.showStop && charge.stopAfter) row.stop_after = charge.stopAfter;
                    if (Object.keys(row).length) charges[charge.id] = row;
                });
                const newCharges = this.added.map(({ kind, fee_type_id, amount, description, frequency, effective_from }) =>
                    kind === 'recurring' ? { kind, fee_type_id, amount, description, frequency, effective_from }
                        : { kind, fee_type_id, amount, description });
                const details = {};
                if (this.details.start !== this.original.start) details.start_date = this.details.start;
                if (this.details.end !== this.original.end) details.end_date = this.details.end;
                if (this.details.document && this.details.document !== this.original.document) details.document_id = this.details.document;
                return { ...details, charges, new_charges: newCharges, reason: this.reason };
            },
            async save() {
                if (this.saving || this.locked) return;
                this.error = '';
                this.saving = true;
                try {
                    const response = await fetch(@js(route('admin.leases.charges.update', $editor['lease_id'])), {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
                        body: JSON.stringify(this.payload()),
                    });
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok || !data.success) {
                        this.error = data.message || 'The changes could not be saved.';
                        this.saving = false;
                        return;
                    }
                    window.location.reload();
                } catch (e) {
                    this.error = 'The changes could not be saved. Check your connection and try again.';
                    this.saving = false;
                }
            }
        }"
        @pageshow.window="saving = false">

        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Modify Lease</h2>
                <p class="text-sm text-gray-500 mt-1">
                    Changes apply to the current term only. Invoices already issued are not changed: void an invoice to correct it.
                </p>
            </div>
            <button type="button" @click="$dispatch('close-modal', 'modify-lease')" class="text-gray-400 hover:text-rose-500 text-2xl leading-none" aria-label="Close">&times;</button>
        </div>

        <div x-show="locked" x-cloak class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800" x-text="locked"></div>

        {{-- 1. Lease details --}}
        <section>
            <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wider mb-3">Lease Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <x-form.input-label value="Start Date" class="!text-xs" />
                    <x-form.date-input id="modify-lease-start" name="modify_lease_start_date" x-model="details.start"
                        x-bind:disabled="locked || {{ $datesLocked }}" />
                </div>
                <div>
                    <x-form.input-label value="End Date" class="!text-xs" />
                    <x-form.date-input id="modify-lease-end" name="modify_lease_end_date" x-model="details.end"
                        x-bind:disabled="locked || {{ $datesLocked }}" />
                </div>
                <div>
                    <x-form.input-label value="Agreement Template" class="!text-xs" />
                    <x-form.input-select :options="$editor['agreements']" placeholder="-- Select Agreement --" :ignore-checkout-or-renew="true"
                        x-model="documentSelection" @change="details.document = $event.detail?.value ?? ''"
                        :disabledWhen="'locked || ' . $agreementLocked" />
                </div>
            </div>
            @if($editor['date_lock'])
                <p class="mt-2 text-xs text-gray-500">{{ $editor['date_lock'] }}</p>
            @endif
            @if($editor['agreement_lock'])
                <p class="mt-1 text-xs text-gray-500">{{ $editor['agreement_lock'] }}</p>
            @endif
        </section>

        {{-- 2. Current charges --}}
        <section>
            <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wider mb-3">Current Charges</h3>
            <div class="overflow-x-auto border border-gray-100 rounded-lg">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-3 py-2 text-left">Charge</th>
                            <th class="px-3 py-2 text-left">Type</th>
                            <th class="px-3 py-2 text-left w-40">Amount (RM)</th>
                            <th class="px-3 py-2 text-left w-36">Frequency</th>
                            <th class="px-3 py-2 text-left">Description</th>
                            <th class="px-3 py-2 text-left">Change</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="charge in charges" :key="charge.id">
                            <tr :class="charge.remove ? 'bg-rose-50/60' : ''">
                                <td class="px-3 py-3 align-top">
                                    <div class="font-semibold text-gray-800" x-text="charge.name"></div>
                                    <div class="text-xs text-gray-500" x-show="charge.period" x-text="charge.period"></div>
                                    <div class="text-xs text-gray-400" x-show="charge.ended">Ended</div>
                                </td>
                                <td class="px-3 py-3 align-top text-gray-600" x-text="charge.type_label"></td>
                                <td class="px-3 py-3 align-top">
                                    <template x-if="charge.charge_type === 'recurring'">
                                        <x-form.text-input type="number" step="0.01" min="0.01" x-model="charge.newAmount" x-bind:disabled="locked || charge.remove || charge.ended" />
                                    </template>
                                    <template x-if="charge.charge_type !== 'recurring'">
                                        <span class="font-semibold text-gray-900" x-text="charge.amount"></span>
                                    </template>
                                    <div x-show="termsChanged(charge) && charge.invoiced" x-cloak class="mt-2">
                                        <x-form.input-label value="Effective From" :required="true" class="!text-xs" info="Must be the start of a billing period. Periods from this date use the new amount and frequency; earlier periods keep the old ones." />
                                        <x-form.date-input id="lease-charge-effective-from" name="charge_effective_from" :maxDate="$leaseEnd" x-model="charge.effectiveFrom" />
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <template x-if="charge.charge_type === 'recurring'">
                                        <x-form.input-select :options="$frequencyOptions" :ignore-checkout-or-renew="true"
                                            x-model="charge.frequencySelection" @change="charge.newFrequency = $event.detail?.value ?? charge.frequency"
                                            :disabledWhen="'locked || charge.remove || charge.ended'" />
                                    </template>
                                    <template x-if="charge.charge_type !== 'recurring'">
                                        <span class="text-gray-500">One-time</span>
                                    </template>
                                </td>
                                <td class="px-3 py-3 align-top">
                                    <x-form.text-input type="text" maxlength="255" x-model="charge.newDescription" x-bind:disabled="locked || charge.remove" placeholder="Optional" />
                                </td>
                                <td class="px-3 py-3 align-top text-xs space-y-2">
                                    <template x-if="charge.charge_type === 'recurring' && !charge.ended">
                                        <div>
                                            <button type="button" class="text-indigo-600 font-semibold hover:underline" x-show="!charge.showStop" @click="charge.showStop = true" :disabled="locked">Stop this charge</button>
                                            <div x-show="charge.showStop" x-cloak>
                                                <x-form.input-label value="Last period starts on or before" class="!text-xs" />
                                                <x-form.date-input id="lease-charge-stop-after" name="charge_stop_after" :maxDate="$leaseEnd" x-model="charge.stopAfter" />
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="!charge.invoiced">
                                        <label class="inline-flex items-center gap-2 text-rose-600 font-semibold">
                                            <x-form.checkbox x-model="charge.remove" x-bind:disabled="locked" class="!text-rose-600 focus:!ring-rose-500" />
                                            Remove (never invoiced)
                                        </label>
                                    </template>
                                    <template x-if="charge.invoiced && charge.charge_type !== 'recurring'">
                                        <span class="text-gray-400">On an invoice. Void the invoice to remove it.</span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="!charges.length"><td colspan="6" class="px-3 py-6 text-center text-gray-400">This term has no charges yet.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 3. Add charges --}}
        <section class="space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wider mr-auto">Add Charges</h3>
                <x-form.secondary-button type="button" @click="addRow('deposit')" x-bind:disabled="locked">+ Add Deposit</x-form.secondary-button>
                <x-form.secondary-button type="button" @click="addRow('recurring')" x-bind:disabled="locked">+ Add Recurring Charge</x-form.secondary-button>
                <x-form.secondary-button type="button" @click="addRow('one_time')" x-bind:disabled="locked">+ Add One-time Charge</x-form.secondary-button>
            </div>

            <template x-for="(row, index) in added" :key="row.key">
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider" x-text="kindLabel(row.kind)"></span>
                        <button type="button" class="text-xs text-rose-600 font-semibold hover:underline" @click="added.splice(index, 1)">Remove</button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <div>
                            <x-form.input-label value="Fee Type" :required="true" class="!text-xs" />
                            <template x-if="row.kind === 'deposit'">
                                <x-form.input-select :options="$depositOptions" placeholder="-- Select Fee Type --" :ignore-checkout-or-renew="true"
                                    x-model="row.feeSelection" @change="row.fee_type_id = $event.detail?.value ?? ''" />
                            </template>
                            <template x-if="row.kind !== 'deposit'">
                                <x-form.input-select :options="$chargeOptions" placeholder="-- Select Fee Type --" :ignore-checkout-or-renew="true"
                                    x-model="row.feeSelection" @change="row.fee_type_id = $event.detail?.value ?? ''" />
                            </template>
                        </div>
                        <div>
                            <x-form.input-label value="Amount (RM)" :required="true" class="!text-xs" />
                            <x-form.text-input type="number" step="0.01" min="0.01" x-model="row.amount" placeholder="0.00" />
                        </div>
                        <div class="md:col-span-2">
                            <x-form.input-label value="Description" class="!text-xs" />
                            <x-form.text-input type="text" maxlength="255" x-model="row.description" placeholder="Optional" />
                        </div>

                        <template x-if="row.kind === 'recurring'">
                            <div class="md:col-span-4 grid grid-cols-1 md:grid-cols-4 gap-3">
                                <div>
                                    <x-form.input-label value="Frequency" :required="true" class="!text-xs" />
                                    <x-form.input-select :options="$frequencyOptions" :ignore-checkout-or-renew="true"
                                        x-model="row.frequencySelection" @change="row.frequency = $event.detail?.value ?? 'monthly'" />
                                </div>
                                <div>
                                    <x-form.input-label value="Start Billing From" :required="true" class="!text-xs" info="Recurring invoices bill this charge for periods starting on or after this date." />
                                    <x-form.date-input id="lease-charge-start-billing" name="new_charge_effective_from" :maxDate="$leaseEnd" x-model="row.effective_from" />
                                </div>
                            </div>
                        </template>

                        <template x-if="row.kind === 'deposit'">
                            <p class="md:col-span-4 text-xs text-gray-500">An invoice for this deposit is created today. If the tenant already paid it, open the invoice and use <span class="font-semibold">Record Payment</span> with the date it was really paid.</p>
                        </template>
                        <template x-if="row.kind === 'one_time'">
                            <p class="md:col-span-4 text-xs text-gray-500">An invoice for this charge is created today.</p>
                        </template>
                    </div>
                </div>
            </template>
        </section>

        {{-- 4. Reason --}}
        <section>
            <x-form.input-label for="lease-charge-reason" value="Reason for Change" :required="true" />
            <x-form.text-input id="lease-charge-reason" type="text" maxlength="1000" x-model="reason" class="mt-1" autocomplete="off"
                placeholder="e.g. Deposit collected before system cut-off was not keyed in" x-bind:disabled="locked" />
        </section>

        <div x-show="error" x-cloak class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-sm text-rose-700" x-text="error" role="alert"></div>

        <div class="flex justify-end gap-3">
            <x-form.secondary-button type="button" @click="$dispatch('close-modal', 'modify-lease')">Cancel</x-form.secondary-button>
            <x-form.primary-button type="button" loading="saving" disabledWhen="locked || reason.trim().length < 5" @click="save()">
                Save Changes
            </x-form.primary-button>
        </div>

        {{-- 5. Change history --}}
        @if(!empty($editor['history']))
            <details class="border-t border-gray-100 pt-4">
                <summary class="cursor-pointer text-sm font-bold text-slate-700 uppercase tracking-wider">Change History</summary>
                <ul class="mt-3 space-y-3 text-sm">
                    @foreach($editor['history'] as $entry)
                        <li class="rounded-lg border border-gray-100 p-3">
                            <div class="text-xs text-gray-500">{{ $entry['when'] }} · {{ $entry['by'] }}</div>
                            <div class="mt-1 text-gray-800"><span class="font-semibold">Reason:</span> {{ $entry['reason'] }}</div>
                            <ul class="mt-1 list-disc list-inside text-gray-600">
                                @foreach($entry['changes'] as $change)
                                    <li>
                                        {{ ucfirst($change['action']) }}: {{ $change['charge'] }}
                                        @if($change['before']) <span class="text-gray-400">({{ $change['before'] }} →</span> @else <span class="text-gray-400">(</span> @endif
                                        <span class="text-gray-400">{{ $change['after'] ?? 'removed' }})</span>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
</x-modal>
