{{-- Lease page > Modify Lease Charges (current term). Rules are enforced in LeaseChargeService. --}}
@props(['editor', 'depositFeeTypes' => [], 'rentFeeTypes' => [], 'serviceFeeTypes' => [], 'managementFeeTypes' => []])

@php
    $feeOptions = fn ($types) => collect($types)->map(fn ($fee) => ['id' => (string) $fee->id, 'name' => $fee->name])->values();
    $depositOptions = $feeOptions($depositFeeTypes);
    $chargeOptions = $feeOptions(collect($rentFeeTypes)->concat($managementFeeTypes)->concat($serviceFeeTypes));
    $fieldClass = 'h-[38px] w-full text-sm px-3 py-1.5 border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm disabled:bg-gray-50 disabled:text-gray-500';
@endphp

<x-modal name="modify-lease-charges" maxWidth="7xl">
    <div class="p-6 space-y-6"
        x-data="{
            locked: @js($editor['locked']),
            startDate: @js($editor['start_date']),
            endDate: @js($editor['end_date']),
            today: @js(now(config('app.timezone'))->toDateString()),
            depositOptions: @js($depositOptions),
            chargeOptions: @js($chargeOptions),
            charges: @js($editor['charges']).map(charge => ({ ...charge, newAmount: charge.amount, newDescription: charge.description,
                effectiveFrom: '', stopAfter: '', showStop: false, remove: false })),
            added: [],
            reason: '',
            saving: false,
            error: '',
            amountChanged(charge) {
                return charge.charge_type === 'recurring' && Number(charge.newAmount) !== Number(charge.amount);
            },
            addRow(kind) {
                this.added.push({ kind, fee_type_id: '', amount: '', description: '', frequency: 'monthly',
                    effective_from: '', deposit_mode: 'brought_forward', received_date: '', reference: '' });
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
                    if (this.amountChanged(charge)) { row.amount = charge.newAmount; row.effective_from = charge.effectiveFrom; }
                    if (charge.showStop && charge.stopAfter) row.stop_after = charge.stopAfter;
                    if (Object.keys(row).length) charges[charge.id] = row;
                });
                return { charges, new_charges: this.added, reason: this.reason };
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
                <h2 class="text-lg font-bold text-slate-800">Modify Lease Charges</h2>
                <p class="text-sm text-gray-500 mt-1">
                    Changes apply to the current term only. Invoices already issued are not changed: void an invoice to correct it.
                </p>
            </div>
            <button type="button" @click="$dispatch('close-modal', 'modify-lease-charges')" class="text-gray-400 hover:text-rose-500 text-2xl leading-none" aria-label="Close">&times;</button>
        </div>

        <div x-show="locked" x-cloak class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800" x-text="locked"></div>

        {{-- 1. Current charges --}}
        <section>
            <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wider mb-3">Current Charges</h3>
            <div class="overflow-x-auto border border-gray-100 rounded-lg">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-3 py-2 text-left">Charge</th>
                            <th class="px-3 py-2 text-left">Type</th>
                            <th class="px-3 py-2 text-left w-40">Amount (RM)</th>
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
                                    <div x-show="amountChanged(charge) && charge.invoiced" x-cloak class="mt-2">
                                        <x-form.input-label value="Effective From" :required="true" class="!text-xs" info="Periods starting on or after this date use the new amount. Earlier periods keep the old amount." />
                                        <x-form.text-input type="date" x-model="charge.effectiveFrom" x-bind:min="startDate" x-bind:max="endDate" />
                                    </div>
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
                                                <x-form.text-input type="date" x-model="charge.stopAfter" x-bind:min="startDate" x-bind:max="endDate" />
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="!charge.invoiced">
                                        <label class="inline-flex items-center gap-2 text-rose-600 font-semibold">
                                            <input type="checkbox" x-model="charge.remove" :disabled="locked" class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                                            Remove (never invoiced)
                                        </label>
                                    </template>
                                    <template x-if="charge.invoiced && charge.charge_type !== 'recurring'">
                                        <span class="text-gray-400">On an invoice. Void the invoice to remove it.</span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="!charges.length"><td colspan="5" class="px-3 py-6 text-center text-gray-400">This term has no charges yet.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 2. Add charges --}}
        <section class="space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wider mr-auto">Add Charges</h3>
                <x-form.secondary-button type="button" @click="addRow('deposit')" x-bind:disabled="locked">+ Add Deposit</x-form.secondary-button>
                <x-form.secondary-button type="button" @click="addRow('recurring')" x-bind:disabled="locked">+ Add Recurring Charge</x-form.secondary-button>
                <x-form.secondary-button type="button" @click="addRow('one_time')" x-bind:disabled="locked">+ Add One-time Charge</x-form.secondary-button>
            </div>

            <template x-for="(row, index) in added" :key="index">
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider" x-text="kindLabel(row.kind)"></span>
                        <button type="button" class="text-xs text-rose-600 font-semibold hover:underline" @click="added.splice(index, 1)">Remove</button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <div>
                            <x-form.input-label value="Fee Type" :required="true" class="!text-xs" />
                            <select x-model="row.fee_type_id" class="{{ $fieldClass }}">
                                <option value="">-- Select Fee Type --</option>
                                <template x-for="fee in (row.kind === 'deposit' ? depositOptions : chargeOptions)" :key="fee.id">
                                    <option :value="fee.id" x-text="fee.name"></option>
                                </template>
                            </select>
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
                                    <select x-model="row.frequency" class="{{ $fieldClass }}">
                                        <option value="daily">Daily</option>
                                        <option value="weekly">Weekly</option>
                                        <option value="monthly">Monthly</option>
                                        <option value="yearly">Yearly</option>
                                    </select>
                                </div>
                                <div>
                                    <x-form.input-label value="Start Billing From" :required="true" class="!text-xs" info="Recurring invoices bill this charge for periods starting on or after this date." />
                                    <x-form.text-input type="date" x-model="row.effective_from" x-bind:min="startDate" x-bind:max="endDate" />
                                </div>
                            </div>
                        </template>

                        <template x-if="row.kind === 'deposit'">
                            <div class="md:col-span-4 space-y-3">
                                <div class="flex flex-wrap gap-4 text-sm">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="radio" value="brought_forward" x-model="row.deposit_mode" class="text-indigo-600 focus:ring-indigo-500">
                                        Already received (brought forward)
                                    </label>
                                    <label class="inline-flex items-center gap-2">
                                        <input type="radio" value="bill" x-model="row.deposit_mode" class="text-indigo-600 focus:ring-indigo-500">
                                        Bill tenant now
                                    </label>
                                </div>
                                <div x-show="row.deposit_mode === 'brought_forward'" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                    <div>
                                        <x-form.input-label value="Date Received" :required="true" class="!text-xs" />
                                        <x-form.text-input type="date" x-model="row.received_date" x-bind:max="today" />
                                    </div>
                                    <div>
                                        <x-form.input-label value="Old Receipt / Reference No" class="!text-xs" />
                                        <x-form.text-input type="text" maxlength="100" x-model="row.reference" placeholder="Optional" />
                                    </div>
                                    <p class="md:col-span-2 text-xs text-gray-500 self-end">
                                        Recorded as already paid. The tenant is not billed or notified, and the deposit is refunded at check-out.
                                    </p>
                                </div>
                                <p x-show="row.deposit_mode === 'bill'" class="text-xs text-gray-500">An invoice for this deposit is created today.</p>
                            </div>
                        </template>
                        <template x-if="row.kind === 'one_time'">
                            <p class="md:col-span-4 text-xs text-gray-500">An invoice for this charge is created today.</p>
                        </template>
                    </div>
                </div>
            </template>
        </section>

        {{-- 3. Reason --}}
        <section>
            <x-form.input-label for="lease-charge-reason" value="Reason for Change" :required="true" />
            <x-form.textarea id="lease-charge-reason" rows="2" maxlength="1000" x-model="reason"
                placeholder="e.g. Deposit collected before system cut-off was not keyed in" x-bind:disabled="locked"></x-form.textarea>
        </section>

        <div x-show="error" x-cloak class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-sm text-rose-700" x-text="error" role="alert"></div>

        <div class="flex justify-end gap-3">
            <x-form.secondary-button type="button" @click="$dispatch('close-modal', 'modify-lease-charges')">Cancel</x-form.secondary-button>
            <x-form.primary-button type="button" loading="saving" disabledWhen="locked || reason.trim().length < 5" @click="save()">
                Save Changes
            </x-form.primary-button>
        </div>

        {{-- 4. Change history --}}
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
