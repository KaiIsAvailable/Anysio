@php
    $payerAccount = $tariffManager ?? get_effective_user();
    $payerMode = old('utility_payer_config.mode', data_get(app(\App\Services\SettingService::class)->getEffectiveSettings($payerAccount), 'utility_payer_config.value.mode', 'tenant_period'));
    $skipMasters = filter_var(old('utility_payer_config.skip_master_meters', data_get(app(\App\Services\SettingService::class)->getEffectiveSettings($payerAccount), 'utility_payer_config.value.skip_master_meters', true)), FILTER_VALIDATE_BOOLEAN);
    $payerOptions = [
        'tenant_period' => __('Tenant pays their own lease days, owner pays the rest'),
        'owner_all' => __('Owner pays the whole bill'),
    ];
@endphp
<div x-data="{ editingUtilityPayer: @js($errors->has('utility_payer_config*')), payerMode: @js([(string) $payerMode]), skipMasters: @js($skipMasters) }">
<x-form.form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf
    @method('PATCH')
    <input type="hidden" name="tab" value="utility">
    <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
        <section>
            <header class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-medium text-gray-900">{{ __('Who Pays the Water Bill') }}</h2>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Water invoices belong to the property, unit or room with the meter. This decides who each invoice is billed to.') }}</p>
                </div>
                @canany(['super-admin', 'settings.edit utility meter prices'])
                <x-form.section-edit-button state="editingUtilityPayer" />
                @endcanany
            </header>
            <div class="mt-6 max-w-xl">
                <x-form.input-label :value="__('Bill payer')"
                    info="{{ __('Tenant period: a reading is split by days between the tenants whose leases cover it; days with no lease go to the owner. Owner pays: every meter is billed to the place owner, whatever the leases.') }}" />
                <x-form.input-select :options="$payerOptions" x-model="payerMode" disabledWhen="!editingUtilityPayer" />
                <input type="hidden" name="utility_payer_config[mode]" :value="payerMode[0] || ''">
                <x-form.input-error :messages="$errors->get('utility_payer_config.mode')" class="mt-2" />
            </div>
            <div class="mt-6 max-w-xl flex items-center justify-between gap-4">
                <x-form.input-label id="skip_master_meters_label" :value="__('Skip master meters')"
                    info="{{ __('A master meter is a property or unit meter whose units or rooms have their own meters (or that has sub-meters linked to it), so that usage is already billed on those meters. When on, master meters are left out of invoice generation unless you set them as shared and split them.') }}" />
                <input type="hidden" name="utility_payer_config[skip_master_meters]" :value="skipMasters ? 1 : 0">
                <button type="button" role="switch" aria-labelledby="skip_master_meters_label"
                    :disabled="!editingUtilityPayer" :aria-checked="skipMasters"
                    @click="if (editingUtilityPayer) skipMasters = !skipMasters"
                    :class="[skipMasters ? 'bg-indigo-600' : 'bg-gray-200', !editingUtilityPayer ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer']"
                    class="relative inline-flex h-6 w-11 flex-shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <span :class="skipMasters ? 'translate-x-5' : 'translate-x-0'"
                        class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                </button>
            </div>
        </section>
        @canany(['super-admin', 'settings.edit utility meter prices'])
        <div class="mt-6 flex items-center gap-4" x-show="editingUtilityPayer" x-cloak>
            <x-form.primary-button x-bind:disabled="!editingUtilityPayer" loading="loading">{{ __('Save Bill Payer') }}</x-form.primary-button>
        </div>
        @endcanany
    </div>
</x-form.form>
</div>
