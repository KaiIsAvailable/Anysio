{{--
    One "Add Charge" window for the Check Out window. "Charge For" picks what is made:
      - Maintenance: a work order for the lease's place; its total is invoiced to the tenant at once.
      - Deduction:   a plain charge (TNB, water, lost key...) invoiced to the tenant at once.
    Either way the invoice is taken from the deposit by the refund.
    Open with:   $dispatch('open-checkout-charge', { leaseId, place })
    Remove with: $dispatch('remove-checkout-charge', { leaseId, charge })   (charge = { id, invoice_no, total }, deductions only)
    On success it dispatches 'checkout-maintenance-added' { leaseId, jobs, message } or 'checkout-charges-changed' { leaseId, charges, message }.
--}}
@php
    $canAddMaintenance = Gate::allows('super-admin') || Gate::allows('maintenance.create');
    $canAddDeduction = Gate::allows('super-admin') || (Gate::allows('leases.add deduction item') && Gate::allows('leases.add manual invoice'));
    $chargeKinds = array_filter(['maintenance' => $canAddMaintenance ? 'Maintenance' : null, 'deduction' => $canAddDeduction ? 'Deduction' : null]);
@endphp
@if($chargeKinds)
@php
    // Maintenance uses Item fee types (with a sale price); deductions use Invoice fee types, the same list as Add Manual Invoice.
    $chargeItemOptions = $canAddMaintenance && app(\App\Services\MaintenanceService::class)->ready() ? app(\App\Services\MaintenanceService::class)->itemOptions() : [];
    $deductionFeeOptions = $canAddDeduction ? app(\App\Services\FeeTypeService::class)->getActiveInvoiceFeeTypes()->sortBy('name')
        ->map(fn ($fee) => ['value' => (string) $fee->id, 'label' => $fee->name])->values()->all() : [];
    $canAddInvoiceFeeType = Gate::allows('super-admin') || (Gate::allows('fee types.invoice') && Gate::any(['leases.add fee type', 'fee types.create']));
@endphp
{{-- z-[60]: opens on top of the Check Out window, which is also a z-50 overlay. --}}
<div class="relative z-[60]" x-data="{
        kinds: @js(array_keys($chargeKinds)),
        kind: [@js(array_key_first($chargeKinds))],
        leaseId: '',
        place: '',
        removing: null,
        busy: false,
        error: '',
        deductionFees: @js($deductionFeeOptions),
        deductionFee: [],
        addDeductionFee(fee) {
            const category = typeof fee?.category === 'object' ? fee.category?.value : fee?.category;
            if (category !== 'invoice' || !fee?.id || !fee?.name) return;
            const option = { value: String(fee.id), label: fee.name };
            this.deductionFees = [...this.deductionFees.filter(existing => existing.value !== option.value), option];
            this.deductionFee = [option.value];
        },
        get isMaintenance() { return this.kind[0] === 'maintenance'; },
        open(detail) {
            this.leaseId = detail?.leaseId || '';
            this.place = detail?.place || '';
            this.error = '';
            // The form has its own Alpine scope, so it is found by id rather than $refs.
            const form = document.getElementById('checkout-charge-form');
            form?.reset();
            this.kind = [this.kinds[0]];
            this.deductionFee = [];
            if (form) form.querySelector('[name=request_key]').value = this.requestKey();
            this.$dispatch('open-modal', 'checkout-charge');
        },
        requestKey() {
            // randomUUID only exists on https or localhost; fall back for other local addresses.
            if (window.crypto?.randomUUID) return window.crypto.randomUUID();
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
                const r = Math.random() * 16 | 0;
                return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
            });
        },
        confirmRemove(detail) {
            this.leaseId = detail?.leaseId || '';
            this.removing = detail?.charge || null;
            if (this.removing) this.$dispatch('open-remove-checkout-charge');
        },
        fail(message, title) {
            this.error = message;
            if (typeof window.showErrorModal === 'function') window.showErrorModal(message, title);
        },
        async send(url, method, body) {
            const response = await fetch(url, {
                method,
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
                body,
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                const messages = Object.values(result.errors || {}).flat();
                throw new Error(messages.length ? messages.join('\n') : (result.message || `Please try again (error ${response.status}).`));
            }
            return result;
        },
        deductionUrl(invoiceId = '') {
            return @js(url('admin/leases')) + '/' + encodeURIComponent(this.leaseId) + '/checkout-charges' + (invoiceId ? '/' + encodeURIComponent(invoiceId) : '');
        },
        deductionsChanged(result) {
            window.dispatchEvent(new CustomEvent('checkout-charges-changed', { detail: { leaseId: this.leaseId, charges: result.charges || [], message: result.message } }));
        },
        async submit(form) {
            if (!this.leaseId) return;
            this.error = '';
            form.dispatchEvent(new CustomEvent('form-loading', { detail: true }));
            try {
                if (this.isMaintenance) {
                    const result = await this.send(@js(url('admin/maintenance/work-orders/checkout')) + '/' + encodeURIComponent(this.leaseId), 'POST', new FormData(form));
                    window.dispatchEvent(new CustomEvent('checkout-maintenance-added', { detail: { leaseId: this.leaseId, jobs: result.jobs || [], message: result.message } }));
                } else {
                    this.deductionsChanged(await this.send(this.deductionUrl(), 'POST', new FormData(form)));
                }
                this.$dispatch('close-modal', 'checkout-charge');
            } catch (exception) {
                this.fail(exception.message || 'The charge could not be added. Check your connection and try again.', 'Unable to add charge');
            } finally {
                form.dispatchEvent(new CustomEvent('form-loading', { detail: false }));
            }
        },
        async remove() {
            if (!this.removing || this.busy) return;
            this.busy = true;
            try {
                this.deductionsChanged(await this.send(this.deductionUrl(this.removing.id), 'DELETE'));
                this.$dispatch('close-remove-checkout-charge');
                this.removing = null;
            } catch (exception) {
                this.$dispatch('close-remove-checkout-charge');
                this.fail(exception.message || 'The deduction could not be removed. Check your connection and try again.', 'Unable to remove deduction');
            } finally {
                this.busy = false;
            }
        },
    }" x-on:open-checkout-charge.window="open($event.detail)" x-on:remove-checkout-charge.window="confirmRemove($event.detail)" x-on:fee-type-added.window="addDeductionFee($event.detail)">
    <x-modal name="checkout-charge" :shake-on-backdrop="true">
        <x-form.form :async="true" id="checkout-charge-form" class="max-h-[calc(100dvh-3rem)] space-y-4 overflow-y-auto p-6" x-on:submit.prevent="submit($el)">
            <input type="hidden" name="request_key">
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-xl font-semibold">Add Charge</h2>
                <button type="button" aria-label="Close" :disabled="loading" x-on:click="$dispatch('close-modal', 'checkout-charge')" class="rounded-md p-1 text-gray-400 hover:text-gray-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-500 disabled:opacity-50">
                    <svg class="h-6 w-6" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <div>
                <x-form.input-label for="checkout-charge-kind" value="Charge For" :required="true" />
                <x-form.input-select id="checkout-charge-kind" name="charge_kind" :options="$chargeKinds" x-model="kind"
                    disabled-when="loading" :value="array_key_first($chargeKinds)" required />
                <p class="mt-1 text-sm text-gray-600" x-show="isMaintenance">A repair or cleaning job. A work order is created for <span class="font-semibold text-gray-900" x-text="place || 'this lease'"></span>; assign, add photos and complete it later in Maintenance.</p>
                <p class="mt-1 text-sm text-gray-600" x-show="!isMaintenance">Any other charge, such as the last TNB or water bill, a lost key or a notice fee.</p>
                <p class="mt-1 text-sm text-gray-600">Either way the total is invoiced to the tenant now and taken from the deposit in this refund.</p>
            </div>
            {{-- x-if (not x-show) so the hidden kind's fields are not in the form at all. --}}
            <template x-if="isMaintenance">
                <div class="space-y-4">
                    <x-maintenance.item-fields :item-options="$chargeItemOptions" id-prefix="checkout-charge" />
                    <div>
                        <x-form.input-label for="checkout-charge-problem" value="Problem description" :required="true" />
                        <x-form.textarea id="checkout-charge-problem" name="desc" required maxlength="20000" rows="3" placeholder="e.g. Hole in the bedroom wall found at check-out" />
                    </div>
                    <div>
                        <x-form.input-label for="checkout-charge-location" value="Exact location (optional)" />
                        <x-form.text-input id="checkout-charge-location" name="location_detail" maxlength="255" class="w-full" placeholder="e.g. bedroom wall" />
                    </div>
                </div>
            </template>
            <template x-if="!isMaintenance">
                <div class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <x-form.input-label for="checkout-charge-fee" value="Fee Type" :required="true" />
                                @if($canAddInvoiceFeeType)
                                    <button type="button" :disabled="loading" class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-800 disabled:opacity-50 disabled:cursor-not-allowed"
                                        title="Add Fee Type" aria-label="Add Fee Type" x-on:click="$dispatch('open-fee-type-modal', { category: 'invoice' })">
                                        <svg class="w-4 h-4 bg-indigo-50 rounded-full p-0.5 border border-indigo-200" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                        Add Fee Type
                                    </button>
                                @endif
                            </div>
                            <div class="mt-1">
                                <x-form.input-select id="checkout-charge-fee" name="fee_type_id" :options="$deductionFeeOptions"
                                    x-model="deductionFee" x-effect="options = deductionFees" disabled-when="loading" placeholder="Select a fee type" required />
                            </div>
                        </div>
                        <div>
                            <x-form.input-label for="checkout-charge-amount" value="Amount (RM)" :required="true" />
                            <x-form.text-input id="checkout-charge-amount" type="text" inputmode="decimal" name="amount" class="w-full"
                                pattern="\d{1,8}(\.\d{1,2})?" placeholder="0.00" title="Enter an amount like 86 or 86.40" required />
                        </div>
                    </div>
                    <p x-show="deductionFees.length === 0" class="text-sm text-gray-500">No active Invoice fee types are available. Add one with Add Fee Type or in Fee Types.</p>
                    <div>
                    <x-form.input-label for="checkout-charge-description" value="Note on the invoice (optional)" />
                    <x-form.text-input id="checkout-charge-description" name="description" maxlength="255" class="w-full" placeholder="e.g. TNB bill 01/11/2026 - 30/11/2026" />
                    </div>
                </div>
            </template>
            <p x-show="error" x-text="error" role="alert" class="whitespace-pre-line text-sm text-red-700"></p>
            <div class="flex justify-end gap-2">
                <x-form.secondary-button type="button" x-on:click="$dispatch('close-modal', 'checkout-charge')">Cancel</x-form.secondary-button>
                <x-form.primary-button loading="loading">Add and Charge Tenant</x-form.primary-button>
            </div>
        </x-form.form>
    </x-modal>

    @if($canAddDeduction)
    <x-modals.confirmation-modal id="remove-checkout-charge" title="Remove deduction?" zIndex="z-[130]">
        <div class="space-y-4 p-6">
            <p class="text-sm text-gray-700">Invoice <span class="font-semibold" x-text="removing?.invoice_no"></span> (RM <span x-text="removing?.total"></span>) will be voided and no longer taken from the deposit. Anything already paid on it goes back to the tenant's wallet.</p>
            <div class="flex justify-end gap-2">
                <x-form.secondary-button type="button" x-on:click="$dispatch('close-remove-checkout-charge')">Cancel</x-form.secondary-button>
                <x-form.primary-button type="button" variant="danger" loading="busy" x-on:click="remove()">Remove</x-form.primary-button>
            </div>
        </div>
    </x-modals.confirmation-modal>
    @endif
</div>
@endif
