@props(['manual' => false, 'leasableOptions' => [], 'itemOptions' => []])
<x-modal name="create-maintenance" :shake-on-backdrop="true">
    <x-form.form data-maintenance-form="create" :async="true" data-reload="{{ $manual ? 'true' : 'false' }}"
        :action="$manual ? route('admin.maintenance.work-orders.store-from-list') : ''" class="max-h-[calc(100dvh-3rem)] space-y-4 overflow-y-auto p-6" method="POST" enctype="multipart/form-data">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-semibold">Create Maintenance</h2>
            <button type="button" aria-label="Close" :disabled="loading" x-on:click="$dispatch('close-modal', 'create-maintenance')" class="rounded-md p-1 text-gray-400 hover:text-gray-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-500 disabled:opacity-50">
                <svg class="h-6 w-6" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        @unless($manual)
            <p class="text-sm text-gray-600">Create one work order covering this conversation. Include all verified repair or cleaning details in its description.</p>
        @endunless
        @if($manual)
            @php($oldCustomerType = old('customer_type', \App\Models\Maintenance::CUSTOMER_MANAGED))
            <div class="space-y-4" x-data="{
                maintenanceLocations: @js($leasableOptions),
                customerType: @js([$oldCustomerType]),
                locationType: @js(old('leasable_type') ? [old('leasable_type')] : []),
                locationId: @js(old('leasable_id') ? [old('leasable_id')] : []),
                get isOutsider() { return this.customerType[0] === 'outsider'; }
            }" x-init="$watch('locationType', () => locationId = []); $watch('customerType', () => { locationType = []; locationId = []; })"
                x-on:reset.window="if ($event.target === $el.closest('form')) { customerType = ['managed']; locationType = []; locationId = []; }">
                <div>
                    <x-form.input-label for="maintenance-customer-type" value="Maintenance For" :required="true" :floating-info="true"
                        info="Choose Managed Property for a property, unit or room you manage, or Outsider for a job at a place you do not manage. A lease is not required." />
                    <x-form.input-select id="maintenance-customer-type" name="customer_type" :options="\App\Models\Maintenance::CUSTOMER_TYPES"
                        x-model="customerType" disabled-when="loading" :value="$oldCustomerType" required />
                    <p class="mt-1 text-xs text-gray-500" x-text="isOutsider ? 'Someone whose place you do not manage asked you to do this job, for example fixing a light bulb.' : 'A property, unit or room under your management account.'"></p>
                </div>
                <div x-show="!isOutsider" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-form.input-label for="maintenance-location-type" value="Select Property Type" :required="true" />
                        <x-form.input-select id="maintenance-location-type" name="leasable_type"
                            :options="['property' => 'Property', 'unit' => 'Unit', 'room' => 'Room']"
                            x-model="locationType" disabled-when="loading || isOutsider" :value="old('leasable_type')" placeholder="Select property type" required />
                    </div>
                    <div>
                        <x-form.input-label for="maintenance-leasable" value="Select Property" :required="true" />
                        <x-form.input-select id="maintenance-leasable" name="leasable_id" :options="[]"
                            x-effect="options = maintenanceLocations.filter(location => location.type === locationType[0])"
                            x-model="locationId" disabled-when="loading || isOutsider || !locationType.length" :value="old('leasable_id')"
                            placeholder="Select property" required />
                    </div>
                    @if(empty($leasableOptions))<p class="text-sm text-gray-500 sm:col-span-2">No properties, units or rooms are available under your management account. Choose Outsider for a job at a place you do not manage.</p>@endif
                </div>
                <div x-show="isOutsider" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-form.input-label for="maintenance-customer-name" value="Customer Name" :required="true" />
                        <x-form.text-input id="maintenance-customer-name" name="customer_name" :value="old('customer_name')" maxlength="255" required
                            x-bind:disabled="loading || !isOutsider" />
                    </div>
                    <div>
                        <x-form.input-label for="maintenance-customer-phone" value="Customer Phone" :required="true" />
                        <x-form.text-input id="maintenance-customer-phone" name="customer_phone" type="tel" inputmode="numeric" pattern="[0-9]+" maxlength="20"
                            :value="old('customer_phone')" required placeholder="e.g. 0123456789" x-bind:disabled="loading || !isOutsider" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-form.input-label for="maintenance-customer-address" value="Customer Address" :required="true" />
                        <x-form.textarea id="maintenance-customer-address" name="customer_address" rows="2" maxlength="1000" required
                            x-bind:disabled="loading || !isOutsider">{{ old('customer_address') }}</x-form.textarea>
                    </div>
                </div>
            </div>
        @endif
        @unless($manual)<p data-maintenance-location class="text-sm font-medium"></p>@endunless
        <x-maintenance.item-fields :item-options="$itemOptions" />
        <div><x-form.input-label for="maintenance-description" value="Problem description" :required="true" /><x-form.textarea id="maintenance-description" name="desc" required maxlength="20000" rows="3">{{ old('desc') }}</x-form.textarea></div>
        <div><x-form.input-label for="maintenance-location" value="Exact location (for example, bedroom ceiling)" :required="true" /><x-form.text-input id="maintenance-location" name="location_detail" :value="old('location_detail')" required maxlength="255" /></div>
        @unless($manual)
            <fieldset class="space-y-2"><legend class="text-sm font-medium">Use existing chat evidence (optional)</legend><div data-maintenance-source-files class="grid max-h-72 grid-cols-4 gap-3 overflow-y-auto p-1"></div></fieldset>
            <p data-maintenance-existing class="text-xs text-gray-600"></p>
        @endunless
        <x-maintenance.files />
        <p data-maintenance-error role="alert" class="whitespace-pre-line text-sm text-red-700"></p>
        <div class="flex justify-end gap-2"><x-form.secondary-button type="button" x-on:click="$dispatch('close-modal', 'create-maintenance')">Cancel</x-form.secondary-button><x-form.primary-button loading="loading">Create Maintenance</x-form.primary-button></div>
    </x-form.form>
</x-modal>
<x-modals.add-fee-type-modal />
