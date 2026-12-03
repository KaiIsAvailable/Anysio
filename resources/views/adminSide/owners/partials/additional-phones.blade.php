@php
    $phoneValues = old('additional_phones', old('additional_phones_present') ? [] : ($additionalPhones ?? []));
    $phoneRows = collect(is_array($phoneValues) ? $phoneValues : [])->map(fn ($phone, $index) => [
        'value' => is_array($phone) ? ($phone['phone'] ?? '') : (is_string($phone) ? $phone : ''),
        'error' => $errors->first('additional_phones.'.$index),
        'name' => old('additional_phone_details.'.$index.'.name', is_array($phone) ? ($phone['name'] ?? '') : ''),
        'relationship' => old('additional_phone_details.'.$index.'.relationship', is_array($phone) ? ($phone['relationship'] ?? '') : ''),
        'nameError' => $errors->first('additional_phone_details.'.$index.'.name'),
        'relationshipError' => $errors->first('additional_phone_details.'.$index.'.relationship'),
    ])->values()->map(fn ($row, $key) => $row + ['key' => $key])->all();
@endphp

<section class="space-y-4 border-t border-gray-100 pt-4" aria-labelledby="additional-phones-heading"
    x-data="{ phones: @js($phoneRows), nextKey: {{ count($phoneRows) }} }">
    <input type="hidden" name="additional_phones_present" value="1">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="additional-phones-heading" class="text-xl font-semibold text-slate-800">Additional Phone Numbers</h2>
        <x-form.primary-button type="button" x-ref="addPhone" x-bind:disabled="phones.length >= 20"
            @click="phones.push({ key: nextKey++, value: '', error: '', name: '', relationship: '' }); $nextTick(() => $refs.phoneRows.lastElementChild.querySelector('[data-additional-phone]').focus())">
            + Add Phone Number
        </x-form.primary-button>
    </div>
    <x-form.input-error :messages="$errors->get('additional_phones')" />

    <div x-ref="phoneRows" :class="{ hidden: !phones.length }" class="space-y-4">
        <template x-for="(phone, index) in phones" :key="phone.key">
            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500" x-text="'Additional Phone ' + (index + 1)"></span>
                    <button type="button" class="rounded text-sm font-medium text-red-600 hover:text-red-800 focus-visible:ring-2 focus-visible:ring-red-500"
                        x-bind:aria-label="'Remove additional phone number ' + (index + 1)"
                        @click="const addButton = $el.closest('section').querySelector('[x-ref=addPhone]'); phones.splice(index, 1); $nextTick(() => addButton.focus())">
                        Remove
                    </button>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    @foreach(['name' => ['Name', 'Contact name'], 'relationship' => ['Relationship', 'e.g. Spouse, Parent']] as $field => [$label, $placeholder])
                        <div class="min-w-0">
                            <x-form.input-label :value="$label" x-bind:for="'additional-phone-{{ $field }}-' + phone.key" class="mb-1 normal-case" />
                            <x-form.text-input x-bind:id="'additional-phone-{{ $field }}-' + phone.key"
                                x-bind:name="'additional_phone_details[' + index + '][{{ $field }}]'"
                                x-model="phone.{{ $field }}" maxlength="255" :placeholder="$placeholder" />
                            <p x-show="phone.{{ $field }}Error" x-text="phone.{{ $field }}Error" class="mt-1 text-sm text-red-600"></p>
                        </div>
                    @endforeach
                    <div class="min-w-0">
                        <x-form.input-label value="Phone" x-bind:for="'additional-phone-' + phone.key" class="mb-1 normal-case" />
                        <x-form.text-input type="tel" data-additional-phone x-bind:id="'additional-phone-' + phone.key" x-bind:name="'additional_phones[' + index + ']'"
                            x-model="phone.value" @input="phone.error = ''" inputmode="numeric" pattern="[0-9]+" maxlength="20"
                            placeholder="Phone number" x-bind:aria-invalid="phone.error ? 'true' : null"
                            x-bind:aria-describedby="phone.error ? 'additional-phone-error-' + phone.key : null" />
                        <p x-show="phone.error" x-text="phone.error" :id="'additional-phone-error-' + phone.key" class="mt-1 text-sm text-red-600"></p>
                    </div>
                </div>
            </div>
        </template>
    </div>

</section>
