@php
    $phoneValues = old('additional_phones', old('additional_phones_present') ? [] : ($additionalPhones ?? []));
    $phoneRows = collect(is_array($phoneValues) ? $phoneValues : [])->map(fn ($phone, $index) => [
        'value' => is_string($phone) ? $phone : '',
        'error' => $errors->first('additional_phones.'.$index),
    ])->values()->map(fn ($row, $key) => $row + ['key' => $key])->all();
@endphp

<section class="space-y-3" aria-labelledby="additional-phones-heading"
    x-data="{ phones: @js($phoneRows), nextKey: {{ count($phoneRows) }} }">
    <input type="hidden" name="additional_phones_present" value="1">
    <h2 id="additional-phones-heading" class="text-sm font-medium text-gray-700">Additional phone numbers (optional)</h2>
    <x-form.input-error :messages="$errors->get('additional_phones')" />

    <div x-ref="phoneRows" class="max-w-md space-y-3">
        <template x-for="(phone, index) in phones" :key="phone.key">
            <div class="flex items-start gap-2">
                <div class="min-w-0 flex-1">
                    <x-form.input-label value="Additional phone number" x-bind:for="'additional-phone-' + phone.key" class="sr-only" />
                    <x-form.text-input type="tel" x-bind:id="'additional-phone-' + phone.key" x-bind:name="'additional_phones[' + index + ']'"
                        x-model="phone.value" @input="phone.error = ''" inputmode="numeric" pattern="[0-9]+" maxlength="20"
                        placeholder="Phone number" x-bind:aria-invalid="phone.error ? 'true' : null"
                        x-bind:aria-describedby="phone.error ? 'additional-phone-error-' + phone.key : null" />
                    <p x-show="phone.error" x-text="phone.error" :id="'additional-phone-error-' + phone.key" class="mt-1 text-sm text-red-600"></p>
                </div>
                <x-form.secondary-button x-bind:aria-label="'Remove additional phone number ' + (index + 1)"
                    @click="const addButton = $el.closest('section').querySelector('[x-ref=addPhone]'); phones.splice(index, 1); $nextTick(() => addButton.focus())">
                    Remove
                </x-form.secondary-button>
            </div>
        </template>
    </div>

    <x-form.secondary-button x-ref="addPhone" x-bind:disabled="phones.length >= 20"
        @click="phones.push({ key: nextKey++, value: '', error: '' }); $nextTick(() => $refs.phoneRows.lastElementChild.querySelector('input').focus())">
        Add phone number
    </x-form.secondary-button>
</section>
