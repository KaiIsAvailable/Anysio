@php
    $agreementKey = \App\Services\SettingService::LEASE_AGREEMENT_KEY;
    $premisesUse = filter_var(old($agreementKey.'.premises_use', data_get($settings, $agreementKey.'.value.premises_use', false)), FILTER_VALIDATE_BOOLEAN);
@endphp
<div x-data="{ editingAgreementFields: @js($errors->has($agreementKey.'*')), premisesUse: @js($premisesUse), loading: false }">
<x-form.form method="POST" action="{{ route('admin.settings.update') }}" @submit="loading = true">
    @csrf
    @method('PATCH')
    <input type="hidden" name="tab" value="lease">
    <div class="bg-white border border-gray-200 rounded-lg p-4 sm:p-6 shadow-sm space-y-6">
        <header class="flex items-center justify-between gap-4">
            <div>
                <h3 class="text-md font-medium text-gray-950">{{ __('Agreement Fields') }}</h3>
                <p class="mt-0.5 text-sm text-gray-600">{{ __('Extra lease fields that only some agreements need. A field shows on Create Lease and Renew Lease only when it is turned on here and the chosen agreement template uses it.') }}</p>
            </div>
            @canany(['super-admin', 'settings.edit agreement fields'])
            <x-form.section-edit-button state="editingAgreementFields" />
            @endcanany
        </header>

        <div class="p-4 border border-gray-100 bg-gray-50 rounded-lg">
            <div class="flex items-center justify-between gap-4">
                <x-form.input-label id="premises_use_setting_label" :value="__('Use of Premises')"
                    info="{{ __('What the tenant uses the place for, for example Residential, Retail shop or Fish farming. Turn it on, then add the Use of Premises variable to your agreement template. The field then shows when that template is chosen. When it is off, the variable is hidden from the template editor.') }}" />
                <input type="hidden" name="{{ $agreementKey }}[premises_use]" :value="premisesUse ? 1 : 0">
                <button type="button" role="switch" aria-labelledby="premises_use_setting_label"
                    :disabled="!editingAgreementFields" :aria-checked="premisesUse"
                    @click="if (editingAgreementFields) premisesUse = !premisesUse"
                    :class="[premisesUse ? 'bg-indigo-600' : 'bg-gray-200', !editingAgreementFields ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer']"
                    class="relative inline-flex h-6 w-11 flex-shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <span :class="premisesUse ? 'translate-x-5' : 'translate-x-0'"
                        class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                </button>
            </div>
            <x-form.input-error :messages="$errors->get($agreementKey.'.premises_use')" class="mt-2" />
        </div>

        @canany(['super-admin', 'settings.edit agreement fields'])
        <div class="flex items-center gap-4 pt-2" x-show="editingAgreementFields" x-cloak>
            <x-form.primary-button x-bind:disabled="!editingAgreementFields" loading="loading">{{ __('Save Agreement Fields') }}</x-form.primary-button>
        </div>
        @endcanany
    </div>
</x-form.form>
</div>
