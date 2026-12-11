{{--
    Add or remove a deduction (TNB, water, lost key...) in the Check Out window. Each deduction is invoiced
    to the tenant at once, so the refund deducts it from the deposit like any other unpaid invoice.
    Open with:   $dispatch('open-checkout-charge', { leaseId })
    Remove with: $dispatch('remove-checkout-charge', { leaseId, charge })   (charge = { id, invoice_no, total })
    On success it dispatches 'checkout-charges-changed' with { leaseId, charges, message }.
--}}
@if(Gate::allows('super-admin') || (Gate::allows('leases.add deduction item') && Gate::allows('leases.add manual invoice')))
@php($chargeItemOptions = app(\App\Services\MaintenanceService::class)->itemOptions())
{{-- z-[60]: opens on top of the Check Out window, which is also a z-50 overlay. --}}
<div class="relative z-[60]" x-data="{
        leaseId: '',
        removing: null,
        busy: false,
        error: '',
        endpoint(leaseId, invoiceId = '') {
            return @js(url('admin/leases')) + '/' + encodeURIComponent(leaseId) + '/checkout-charges' + (invoiceId ? '/' + encodeURIComponent(invoiceId) : '');
        },
        open(detail) {
            this.leaseId = detail?.leaseId || '';
            this.error = '';
            // The form has its own Alpine scope, so it is found by id rather than $refs.
            document.getElementById('checkout-charge-form')?.reset();
            this.$dispatch('open-modal', 'checkout-charge');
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
            window.dispatchEvent(new CustomEvent('checkout-charges-changed', { detail: { leaseId: this.leaseId, charges: result.charges || [], message: result.message } }));
        },
        async submit(form) {
            if (!this.leaseId) return;
            this.error = '';
            form.dispatchEvent(new CustomEvent('form-loading', { detail: true }));
            try {
                await this.send(this.endpoint(this.leaseId), 'POST', new FormData(form));
                this.$dispatch('close-modal', 'checkout-charge');
            } catch (exception) {
                this.fail(exception.message || 'The deduction could not be added. Check your connection and try again.', 'Unable to add deduction');
            } finally {
                form.dispatchEvent(new CustomEvent('form-loading', { detail: false }));
            }
        },
        async remove() {
            if (!this.removing || this.busy) return;
            this.busy = true;
            try {
                await this.send(this.endpoint(this.leaseId, this.removing.id), 'DELETE');
                this.$dispatch('close-remove-checkout-charge');
                this.removing = null;
            } catch (exception) {
                this.$dispatch('close-remove-checkout-charge');
                this.fail(exception.message || 'The deduction could not be removed. Check your connection and try again.', 'Unable to remove deduction');
            } finally {
                this.busy = false;
            }
        },
    }" x-on:open-checkout-charge.window="open($event.detail)" x-on:remove-checkout-charge.window="confirmRemove($event.detail)">
    <x-modal name="checkout-charge" :shake-on-backdrop="true">
        <x-form.form :async="true" id="checkout-charge-form" class="max-h-[calc(100dvh-3rem)] space-y-4 overflow-y-auto p-6" x-on:submit.prevent="submit($el)">
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-xl font-semibold">Add Deduction</h2>
                <button type="button" aria-label="Close" :disabled="loading" x-on:click="$dispatch('close-modal', 'checkout-charge')" class="rounded-md p-1 text-gray-400 hover:text-gray-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-500 disabled:opacity-50">
                    <svg class="h-6 w-6" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            <p class="text-sm text-gray-600">For charges that are not repairs, such as the last TNB or water bill, a lost key or a notice fee. An invoice is created for the tenant now and taken from the deposit in this refund.</p>
            <x-maintenance.item-fields :item-options="$chargeItemOptions" id-prefix="checkout-charge" price-note="Price starts at the item's sale price. Change it to the real amount, e.g. the TNB bill." />
            <div>
                <x-form.input-label for="checkout-charge-description" value="Note on the invoice (optional)" />
                <x-form.text-input id="checkout-charge-description" name="description" maxlength="255" class="w-full" placeholder="e.g. TNB bill 01/11/2026 - 30/11/2026" />
            </div>
            <p x-show="error" x-text="error" role="alert" class="whitespace-pre-line text-sm text-red-700"></p>
            <div class="flex justify-end gap-2">
                <x-form.secondary-button type="button" x-on:click="$dispatch('close-modal', 'checkout-charge')">Cancel</x-form.secondary-button>
                <x-form.primary-button loading="loading">Add and Charge Tenant</x-form.primary-button>
            </div>
        </x-form.form>
    </x-modal>

    <x-modals.confirmation-modal id="remove-checkout-charge" title="Remove deduction?" zIndex="z-[130]">
        <div class="space-y-4 p-6">
            <p class="text-sm text-gray-700">Invoice <span class="font-semibold" x-text="removing?.invoice_no"></span> (RM <span x-text="removing?.total"></span>) will be voided and no longer taken from the deposit. Anything already paid on it goes back to the tenant's wallet.</p>
            <div class="flex justify-end gap-2">
                <x-form.secondary-button type="button" x-on:click="$dispatch('close-remove-checkout-charge')">Cancel</x-form.secondary-button>
                <x-form.primary-button type="button" variant="danger" loading="busy" x-on:click="remove()">Remove</x-form.primary-button>
            </div>
        </div>
    </x-modals.confirmation-modal>
</div>
@endif
