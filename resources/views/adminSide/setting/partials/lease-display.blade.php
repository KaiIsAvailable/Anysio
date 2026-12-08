@php
    $displayKey = \App\Services\LeasableDisplayService::SETTING_KEY;
    $displayConfig = \App\Services\LeasableDisplayService::normalize(data_get($settings, $displayKey.'.value'));
    $showRoadNo = filter_var(old($displayKey.'.show_road_no', $displayConfig['show_road_no']), FILTER_VALIDATE_BOOLEAN);
    $applyTo = old($displayKey.'.apply_to', $displayConfig['apply_to']);
    $placeOptions = ['unit' => __('Units'), 'room' => __('Rooms'), 'property' => __('Whole properties')];
@endphp
<div x-data="{ editingLeaseDisplay: @js($errors->has($displayKey.'*')), showRoadNo: @js($showRoadNo), loading: false }">
<x-form.form method="POST" action="{{ route('admin.settings.update') }}" @submit="loading = true">
    @csrf
    @method('PATCH')
    <input type="hidden" name="tab" value="lease">
    <div class="bg-white border border-gray-200 rounded-lg p-4 sm:p-6 shadow-sm space-y-6">
        <header class="flex items-center justify-between gap-4">
            <div>
                <h3 class="text-md font-medium text-gray-950">{{ __('Lease Display') }}</h3>
                <p class="mt-0.5 text-sm text-gray-600">{{ __('How the property, unit or room is named on leases, lease lists and invoices.') }}</p>
            </div>
            @canany(['super-admin', 'settings.edit lease configuration'])
            <x-form.section-edit-button state="editingLeaseDisplay" />
            @endcanany
        </header>

        <div class="p-4 border border-gray-100 bg-gray-50 rounded-lg space-y-4">
            <div class="flex items-center justify-between gap-4">
                <x-form.input-label id="show_road_no_label" :value="__('Show road (Jalan) number')"
                    info="{{ __('Adds the road number from the address after the name, for example 23-1-1 becomes 23-1-1(10) for JALAN KAMPAR BARAT 10. The unit address is used; if the unit has no address, the property address is used. The number after Jalan, Jln, Lorong, Lrg, Persiaran or Lebuh is taken. If the address has no road number, the plain name is shown.') }}" />
                <input type="hidden" name="{{ $displayKey }}[show_road_no]" :value="showRoadNo ? 1 : 0">
                <button type="button" role="switch" aria-labelledby="show_road_no_label"
                    :disabled="!editingLeaseDisplay" :aria-checked="showRoadNo"
                    @click="if (editingLeaseDisplay) showRoadNo = !showRoadNo"
                    :class="[showRoadNo ? 'bg-indigo-600' : 'bg-gray-200', !editingLeaseDisplay ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer']"
                    class="relative inline-flex h-6 w-11 flex-shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <span :class="showRoadNo ? 'translate-x-5' : 'translate-x-0'"
                        class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                </button>
            </div>

            <fieldset x-show="showRoadNo" x-cloak class="space-y-2">
                <legend class="text-sm font-medium text-gray-700">{{ __('Show it for') }}</legend>
                <div class="flex flex-wrap gap-4">
                    @foreach($placeOptions as $value => $label)
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="{{ $displayKey }}[apply_to][]" value="{{ $value }}"
                                @checked(in_array($value, (array) $applyTo, true))
                                :disabled="!editingLeaseDisplay"
                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500 disabled:opacity-60">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <x-form.input-error :messages="$errors->get($displayKey.'.apply_to')" class="mt-2" />
                <p class="text-xs text-gray-500">{{ __('Examples: JALAN KAMPAR BARAT 10 shows (10); Jalan SS 2/24 shows (2/24); Jalan Mawar has no number, so only the name shows.') }}</p>
            </fieldset>
        </div>

        @canany(['super-admin', 'settings.edit lease configuration'])
        <div class="flex items-center gap-4 pt-2" x-show="editingLeaseDisplay" x-cloak>
            <x-form.primary-button x-bind:disabled="!editingLeaseDisplay" loading="loading">{{ __('Save Lease Display') }}</x-form.primary-button>
        </div>
        @endcanany
    </div>
</x-form.form>
</div>
