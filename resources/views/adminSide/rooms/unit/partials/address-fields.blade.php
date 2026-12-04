<section>
    <h2 class="mb-4 border-b pb-2 text-lg font-semibold text-slate-900">Unit Address</h2>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="md:col-span-3">
            <x-form.input-label for="address" value="Address" class="mb-1" />
            <x-form.textarea id="address" name="address" rows="2" maxlength="255">{{ old('address', $unit?->address) }}</x-form.textarea>
            <x-form.input-error :messages="$errors->get('address')" class="mt-1" />
        </div>
        <div>
            <x-form.input-label for="postcode" value="Postcode" class="mb-1" />
            <x-form.text-input id="postcode" name="postcode" inputmode="numeric" maxlength="5" pattern="[0-9]{5}" :value="old('postcode', $unit?->postcode)" />
            <x-form.input-error :messages="$errors->get('postcode')" class="mt-1" />
        </div>
        <div>
            <x-form.input-label for="city" value="City" class="mb-1" />
            <x-form.text-input id="city" name="city" maxlength="100" :value="old('city', $unit?->city)" />
            <x-form.input-error :messages="$errors->get('city')" class="mt-1" />
        </div>
        <div>
            <x-form.input-label for="state" value="State" class="mb-1" />
            <x-form.input-select id="state" name="state" :options="['' => 'Not specified'] + \App\WorldCountries::worldCountries()" :value="$unit?->state" placeholder="Select a State" />
            <x-form.input-error :messages="$errors->get('state')" class="mt-1" />
        </div>
    </div>
</section>
