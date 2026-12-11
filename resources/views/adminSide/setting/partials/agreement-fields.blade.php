@php
    $agreementKey = \App\Services\PremisesUseService::KEY;
    $premisesService = app(\App\Services\PremisesUseService::class);
    $premisesRule = \App\Services\PremisesUseService::normalize(data_get($settings, $agreementKey.'.value'));
    $premisesOptions = $premisesService->options();
    $selectedFloors = array_values(array_filter((array) old($agreementKey.'.premises_use_floors', $premisesRule['floors'])));
    $selectedTypes = array_values(array_filter((array) old($agreementKey.'.premises_use_unit_types', $premisesRule['unit_types'])));
    // Keep saved choices selectable even if no unit uses them any more.
    $floorOptions = collect($premisesOptions['floors'])->merge($selectedFloors)->unique()->values()
        ->map(fn ($floor) => ['value' => $floor, 'label' => __('Floor :floor', ['floor' => $floor])])->all();
    $typeOptions = collect($premisesOptions['unit_types'])->merge($selectedTypes)->unique()->values()
        ->map(fn ($type) => ['value' => $type, 'label' => $type])->all();
@endphp
<div x-data="{ editingAgreementFields: @js($errors->has($agreementKey.'*')), loading: false }">
<x-form.form method="POST" action="{{ route('admin.settings.update') }}" @submit="loading = true">
    @csrf
    @method('PATCH')
    <input type="hidden" name="tab" value="lease">
    <div class="bg-white border border-gray-200 rounded-lg p-4 sm:p-6 shadow-sm space-y-6">
        <header class="flex items-center justify-between gap-4">
            <div>
                <h3 class="text-md font-medium text-gray-950">{{ __('Agreement Fields') }}</h3>
                <p class="mt-0.5 text-sm text-gray-600">{{ __('Extra lease fields that only some places need.') }}</p>
            </div>
            @canany(['super-admin', 'settings.edit agreement fields'])
            <x-form.section-edit-button state="editingAgreementFields" />
            @endcanany
        </header>

        <div class="p-4 border border-gray-100 bg-gray-50 rounded-lg space-y-4">
            <div>
                <p class="text-sm font-semibold text-gray-800">{{ __('Use of Premises') }}</p>
                <p class="mt-0.5 text-xs text-gray-500">{{ __('Choose the units that use it, for example floor G for shop lots. On Create Lease and Renew Lease, only these units (and their rooms) are offered the agreement templates that print Use of Premises, and the field shows when such a template is chosen. Leave both empty if no place uses it.') }}</p>
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="space-y-1">
                    <x-form.input-label :value="__('Floors')"
                        info="{{ __('Units on any of these floors use it. Leave empty for any floor.') }}" />
                    <x-form.input-select name="{{ $agreementKey }}[premises_use_floors]" :options="$floorOptions" :value="$selectedFloors" :multiple="true"
                        :placeholder="__('Any floor')" disabledWhen="!editingAgreementFields" />
                    <x-form.input-error :messages="$errors->get($agreementKey.'.premises_use_floors')" class="mt-2" />
                </div>
                <div class="space-y-1">
                    <x-form.input-label :value="__('Unit Types')"
                        info="{{ __('Units of any of these types use it. Leave empty for any type.') }}" />
                    <x-form.input-select name="{{ $agreementKey }}[premises_use_unit_types]" :options="$typeOptions" :value="$selectedTypes" :multiple="true"
                        :placeholder="__('Any unit type')" disabledWhen="!editingAgreementFields" />
                    <x-form.input-error :messages="$errors->get($agreementKey.'.premises_use_unit_types')" class="mt-2" />
                </div>
            </div>
            <p class="text-xs text-gray-500">{{ __('When you choose both, a unit must match both: for example floor G and type Shop Lot.') }}</p>
        </div>

        @canany(['super-admin', 'settings.edit agreement fields'])
        <div class="flex items-center gap-4 pt-2" x-show="editingAgreementFields" x-cloak>
            <x-form.primary-button x-bind:disabled="!editingAgreementFields" loading="loading">{{ __('Save Agreement Fields') }}</x-form.primary-button>
        </div>
        @endcanany
    </div>
</x-form.form>
</div>
