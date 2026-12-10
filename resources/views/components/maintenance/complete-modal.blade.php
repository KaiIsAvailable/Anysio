@props(['maintenance'])
<x-modal name="complete-maintenance" :centered="true" :overflow-visible="true" :shake-on-backdrop="true">
    <x-form.form data-maintenance-form="complete" data-reload="true" :async="true" method="POST"
        :action="route('admin.maintenance.work-orders.complete', $maintenance)" class="space-y-4 p-6">
        <input type="hidden" name="version" value="{{ $maintenance->version }}">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-semibold">Confirm completion</h2>
            <button type="button" aria-label="Close Confirm Completion" :disabled="loading"
                x-on:click="$dispatch('close-modal', 'complete-maintenance')" class="rounded-md p-1 text-gray-400 hover:text-gray-600 disabled:opacity-50">
                <svg class="h-6 w-6" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <p class="text-sm text-gray-600">Evidence is optional, then choose who pays for this job. @if($maintenance->ticket_id)Saved completion evidence will be visible to the tenant in the original conversation.@else Evidence is saved with this maintenance record.@endif Completion cannot be reopened or edited.</p>
        <x-maintenance.files />
        @php
            $payers = $maintenance->payerOptions();
            $charge = isset($payers['tenant']) ? app(\App\Services\MaintenanceService::class)->chargeOptions($maintenance) : null;
            $asksAmount = $charge && $maintenance->source_type !== 'refund';
        @endphp
        <div class="space-y-4" x-data="{ paidBy: @js(count($payers) === 1 ? [array_key_first($payers)] : []), chargedLease: @js($charge && count($charge['leases']) === 1 ? [$charge['leases'][0]['value']] : []), checkedOut: @js($charge['checked_out'] ?? []) }">
            <div>
                <x-form.input-label for="maintenance-paid-by" value="Who Pays" :required="true" />
                @if(count($payers) === 1)
                    <input type="hidden" name="paid_by" value="{{ array_key_first($payers) }}">
                    <x-form.text-input id="maintenance-paid-by" :value="reset($payers)" readonly class="bg-gray-50 text-gray-600" />
                    <p class="mt-1 text-xs text-gray-500">{{ $maintenance->isOutsider() ? 'An outsider job is paid by the outsider.' : 'This job came from a checkout deduction, so the tenant pays. It was already deducted from the deposit.' }}</p>
                @else
                    <x-form.input-select id="maintenance-paid-by" name="paid_by" :options="$payers" x-model="paidBy" disabled-when="loading" placeholder="Select who pays" required />
                @endif
            </div>
            @if($asksAmount)
                <div x-show="paidBy[0] === 'tenant'" x-cloak class="space-y-4">
                    @if(empty($charge['leases']))
                        <p class="rounded-md bg-amber-50 p-3 text-sm text-amber-800">No lease was running on this place on {{ $charge['reported_on'] }}, the day this job was reported. Choose Owner instead.</p>
                    @elseif(count($charge['leases']) === 1)
                        <div>
                            <x-form.input-label for="maintenance-charged-lease" value="Tenant's Lease" />
                            <input type="hidden" name="charged_lease_id" value="{{ $charge['leases'][0]['value'] }}" x-bind:disabled="paidBy[0] !== 'tenant'">
                            <x-form.text-input id="maintenance-charged-lease" :value="$charge['leases'][0]['label']" readonly class="bg-gray-50 text-gray-600" />
                        </div>
                    @else
                        <div>
                            <x-form.input-label for="maintenance-charged-lease" value="Tenant's Lease" :required="true" />
                            <x-form.input-select id="maintenance-charged-lease" name="charged_lease_id" :options="$charge['leases']" x-model="chargedLease" disabled-when="loading" placeholder="Select the lease that pays" />
                            <p class="mt-1 text-xs text-gray-500">More than one lease was running here on {{ $charge['reported_on'] }}. Choose who pays.</p>
                        </div>
                    @endif
                    @unless(empty($charge['leases']))
                        <div>
                            <x-form.input-label for="maintenance-charge-amount" value="Charge Amount (RM)" />
                            <x-form.text-input id="maintenance-charge-amount" :value="$charge['amount']" readonly class="bg-gray-50 text-gray-600" />
                            <p class="mt-1 text-xs text-gray-500">
                                @if($charge['amount'] === '0.00')
                                    This job's cost is RM 0.00, so no invoice is created. To charge the tenant, cancel and set the price in Edit Maintenance first.
                                @elseif($charge['can_invoice'])
                                    This is the job's cost (price × quantity). A tenant invoice is created for it. Record the payment or void it on the lease page. If it is still unpaid at checkout, it is taken from the deposit. To change the amount, edit the price in Edit Maintenance first.
                                @else
                                    You can't create invoices, so ask a manager to complete this job, or choose Owner.
                                @endif
                            </p>
                            <p x-show="checkedOut.includes(chargedLease[0])" x-cloak class="mt-2 rounded-md bg-amber-50 p-2 text-xs text-amber-800">This tenant has already checked out, so the deposit can't be used. The invoice must be paid directly.</p>
                        </div>
                    @endunless
                </div>
            @endif
        </div>
        <p data-maintenance-error role="alert" class="whitespace-pre-line text-red-700"></p>
        <div class="flex justify-end gap-2">
            <x-form.secondary-button type="button" ::disabled="loading" x-on:click="$dispatch('close-modal', 'complete-maintenance')">Cancel</x-form.secondary-button>
            <x-form.primary-button loading="loading">Confirm completed</x-form.primary-button>
        </div>
    </x-form.form>
</x-modal>
