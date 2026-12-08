@php
    $displayKey = \App\Services\LeasableDisplayService::SETTING_KEY;
    $displayConfig = \App\Services\LeasableDisplayService::normalize(data_get($settings, $displayKey.'.value'));
    $showRoadNo = filter_var(old($displayKey.'.show_road_no', $displayConfig['show_road_no']), FILTER_VALIDATE_BOOLEAN);
    $applyTo = array_values((array) old($displayKey.'.apply_to', $displayConfig['apply_to']));
    $placeOptions = [
        ['value' => 'property', 'label' => __('Property')],
        ['value' => 'unit', 'label' => __('Unit')],
        ['value' => 'room', 'label' => __('Room')],
    ];
@endphp
<div x-data="{ editingPlaceNames: @js($errors->has($displayKey.'*')), showRoadNo: @js($showRoadNo), loading: false }">
<x-form.form method="POST" action="{{ route('admin.settings.update') }}" @submit="loading = true">
    @csrf
    @method('PATCH')
    <input type="hidden" name="tab" value="system">
    <div class="bg-white border border-gray-200 rounded-lg p-4 sm:p-6 shadow-sm space-y-6">
        <header class="flex items-center justify-between gap-4">
            <div>
                <h3 class="text-md font-medium text-gray-950">{{ __('Property, Unit and Room Names') }}</h3>
                <p class="mt-0.5 text-sm text-gray-600">{{ __('How property names, unit numbers and room numbers are shown on every page, and what you can search them by.') }}</p>
            </div>
            @canany(['super-admin', 'settings.edit place names'])
            <x-form.section-edit-button state="editingPlaceNames" />
            @endcanany
        </header>

        <div class="p-4 border border-gray-100 bg-gray-50 rounded-lg space-y-4">
            <div class="flex items-center justify-between gap-4">
                <x-form.input-label id="show_road_no_label" :value="__('Show road (Jalan) number')"
                    info="{{ __('Adds the road number from the address after the name, for example 23-1-1 becomes 23-1-1(10) for JALAN KAMPAR BARAT 10. The unit address is used; if the unit has no address, the property address is used. The number after Jalan, Jln, Lorong, Lrg, Persiaran or Lebuh is taken. If the address has no road number, the plain name is shown. Searches then also find 23-1-1(10), (10) or 10.') }}" />
                <input type="hidden" name="{{ $displayKey }}[show_road_no]" :value="showRoadNo ? 1 : 0">
                <button type="button" role="switch" aria-labelledby="show_road_no_label"
                    :disabled="!editingPlaceNames" :aria-checked="showRoadNo"
                    @click="if (editingPlaceNames) showRoadNo = !showRoadNo"
                    :class="[showRoadNo ? 'bg-indigo-600' : 'bg-gray-200', !editingPlaceNames ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer']"
                    class="relative inline-flex h-6 w-11 flex-shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <span :class="showRoadNo ? 'translate-x-5' : 'translate-x-0'"
                        class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                </button>
            </div>

            <div x-show="showRoadNo" x-cloak class="max-w-xl space-y-1">
                <x-form.input-label :value="__('Apply to')" :required="true"
                    info="{{ __('Choose Unit to add the road number wherever a unit number is shown, including inside room and lease names. The same for Property and Room.') }}" />
                <x-form.input-select name="{{ $displayKey }}[apply_to]" :options="$placeOptions" :value="$applyTo" :multiple="true"
                    :placeholder="__('Choose Property, Unit or Room')" disabledWhen="!editingPlaceNames" />
                <x-form.input-error :messages="$errors->get($displayKey.'.apply_to')" class="mt-2" />
                <p class="text-xs text-gray-500">{{ __('Examples: JALAN KAMPAR BARAT 10 shows (10); Jalan SS 2/24 shows (2/24); Jalan Mawar has no number, so only the name shows.') }}</p>
            </div>
        </div>

        @canany(['super-admin', 'settings.edit place names'])
        <div class="flex items-center gap-4 pt-2" x-show="editingPlaceNames" x-cloak>
            <x-form.primary-button x-bind:disabled="!editingPlaceNames" loading="loading">{{ __('Save Names') }}</x-form.primary-button>
        </div>
        @endcanany
    </div>
</x-form.form>
</div>
