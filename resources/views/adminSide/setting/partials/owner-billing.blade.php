@php
    $ownerBillingKey = \App\Services\OwnerBillingService::SETTING_KEY;
    $ownerBillingTargets = ['property' => 'Property', 'unit' => 'Unit', 'room' => 'Room'];
    // Stored amounts are cents; the form edits RM.
    $ownerBillingRules = old($ownerBillingKey.'.rules', collect(data_get($settings, $ownerBillingKey.'.value.rules', []))
        ->map(fn ($rule) => [
            'targets' => $rule['targets'] ?? [],
            'fee_type_id' => $rule['fee_type_id'] ?? '',
            'amount' => number_format(((int) ($rule['amount'] ?? 0)) / 100, 2, '.', ''),
            'billing_day' => $rule['billing_day'] ?? 1,
        ])->all()) ?: [];
    // Alpine rows: the shared select binds arrays, so the fee type is a one-item array.
    $ownerBillingRows = collect($ownerBillingRules)->values()->map(fn ($rule, $i) => [
        'uid' => $i + 1,
        'targets' => array_values((array) ($rule['targets'] ?? [])),
        'fee' => filled($rule['fee_type_id'] ?? null) ? [(string) $rule['fee_type_id']] : [],
        'amount' => $rule['amount'] ?? '',
        'billing_day' => $rule['billing_day'] ?? 1,
    ])->all();
    $ownerBillingActive = filter_var(old('is_active.'.$ownerBillingKey, data_get($settings, $ownerBillingKey.'.is_active', true)), FILTER_VALIDATE_BOOLEAN);
@endphp

<div x-data="{
    editingOwnerBilling: @js($errors->has($ownerBillingKey.'*')),
    ownerBillingActive: @js($ownerBillingActive),
    rules: @js($ownerBillingRows),
    nextUid: {{ count($ownerBillingRows) + 1 }},
    addRule() { this.rules.push({ uid: this.nextUid++, targets: ['unit'], fee: [], amount: '', billing_day: 1 }); },
    removeRule(index) { this.rules.splice(index, 1); },
}">
<x-form.form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
    @csrf
    @method('PATCH')
    <input type="hidden" name="tab" value="payment">
    {{-- Always submit the section, so removing every rule clears the list. --}}
    <input type="hidden" name="{{ $ownerBillingKey }}[rules]" value="" x-bind:disabled="rules.length > 0">

    <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
        <section>
            <header class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-medium text-gray-900">{{ __('Owner Auto Invoices') }}</h2>
                    <p class="mt-1 text-sm text-gray-600">
                        {{ __('Automatically bill the owner of every active property, unit or room on the chosen day each month. A room without its own owner is billed to the unit owner.') }}
                    </p>
                </div>
                @canany(['super-admin', 'settings.edit payment collection'])
                <x-form.section-edit-button state="editingOwnerBilling" />
                @endcanany
            </header>

            <div class="mt-6 space-y-6">
                <div class="flex items-center justify-between gap-4">
                    <x-form.input-label id="owner_billing_active_label" for="owner_billing_active" :value="__('Auto-generate Owner Invoices')"
                        info="{{ __('When enabled, invoices are generated every day the rules below are due. Invoices are never generated twice for the same place, fee type and date.') }}" />
                    <input type="hidden" name="is_active[{{ $ownerBillingKey }}]" value="0">
                    <button type="button" role="switch" aria-labelledby="owner_billing_active_label"
                        :disabled="!editingOwnerBilling" :aria-checked="ownerBillingActive"
                        @click="if (editingOwnerBilling) ownerBillingActive = !ownerBillingActive"
                        :class="[ownerBillingActive ? 'bg-indigo-600' : 'bg-gray-200', !editingOwnerBilling ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer']"
                        class="relative inline-flex h-6 w-11 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        <span :class="ownerBillingActive ? 'translate-x-5' : 'translate-x-0'"
                            class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"></span>
                    </button>
                    <input type="checkbox" id="owner_billing_active" name="is_active[{{ $ownerBillingKey }}]" value="1" x-model="ownerBillingActive" class="hidden">
                </div>

                <x-form.input-error :messages="$errors->get($ownerBillingKey.'.rules')" />

                <p x-show="rules.length === 0" class="rounded-lg border border-dashed border-gray-300 p-4 text-sm text-gray-500">
                    {{ __('No charges yet. Add a charge to start billing owners.') }}
                </p>

                {{-- One compact row per charge; the header labels apply to every row on wider screens. --}}
                <div x-show="rules.length > 0" class="space-y-2">
                    <div class="hidden md:grid md:grid-cols-12 md:gap-3 px-1">
                        <x-form.input-label class="md:col-span-4" :value="__('Generate For')" :required="true" />
                        <x-form.input-label class="md:col-span-4" :value="__('Fee Type')" :required="true" />
                        <x-form.input-label class="md:col-span-2" :value="__('Price (RM)')" :required="true" />
                        <x-form.input-label class="md:col-span-1" :value="__('Day')" :required="true"
                            info="{{ __('Monthly on this day (1 to 28), for example 1 = every 1st of the month.') }}" />
                    </div>

                    <template x-for="(rule, index) in rules" :key="rule.uid">
                        <div class="grid grid-cols-1 gap-3 rounded-lg border border-gray-100 bg-gray-50 p-3 md:grid-cols-12 md:items-start">
                            <div class="md:col-span-4">
                                <span class="mb-1 block text-xs font-medium uppercase text-gray-600 md:hidden">{{ __('Generate For') }}</span>
                                <x-form.input-select :multiple="true" :options="$ownerBillingTargets" x-model="rule.targets"
                                    disabledWhen="!editingOwnerBilling" />
                                <template x-for="target in rule.targets" :key="target">
                                    <input type="hidden" :name="`{{ $ownerBillingKey }}[rules][${index}][targets][]`" :value="target" :disabled="!editingOwnerBilling">
                                </template>
                            </div>
                            <div class="md:col-span-4">
                                <span class="mb-1 block text-xs font-medium uppercase text-gray-600 md:hidden">{{ __('Fee Type') }}</span>
                                <x-form.input-select :options="$ownerBillingFeeTypes ?? []" x-model="rule.fee"
                                    disabledWhen="!editingOwnerBilling" placeholder="{{ __('Select fee type') }}" />
                                <input type="hidden" :name="`{{ $ownerBillingKey }}[rules][${index}][fee_type_id]`" :value="rule.fee[0] || ''" :disabled="!editingOwnerBilling">
                            </div>
                            <div class="md:col-span-2">
                                <span class="mb-1 block text-xs font-medium uppercase text-gray-600 md:hidden">{{ __('Price (RM)') }}</span>
                                <x-form.text-input type="number" min="0.01" step="0.01" required x-model="rule.amount" aria-label="{{ __('Price (RM)') }}"
                                    x-bind:name="`{{ $ownerBillingKey }}[rules][${index}][amount]`" x-bind:disabled="!editingOwnerBilling" />
                            </div>
                            <div class="md:col-span-1">
                                <span class="mb-1 block text-xs font-medium uppercase text-gray-600 md:hidden">{{ __('Day of Month') }}</span>
                                <x-form.text-input type="number" min="1" max="28" step="1" required x-model="rule.billing_day" aria-label="{{ __('Day of month') }}"
                                    x-bind:name="`{{ $ownerBillingKey }}[rules][${index}][billing_day]`" x-bind:disabled="!editingOwnerBilling" />
                            </div>
                            <div class="md:col-span-1 flex md:justify-end">
                                <button type="button" x-show="editingOwnerBilling" x-cloak @click="removeRule(index)"
                                    class="inline-flex h-[38px] items-center justify-center rounded-md px-2 text-sm font-medium text-rose-600 hover:bg-rose-50 focus:outline-none focus:ring-2 focus:ring-rose-500"
                                    aria-label="{{ __('Remove charge') }}">{{ __('Remove') }}</button>
                            </div>
                        </div>
                    </template>
                </div>

                @foreach ($errors->get($ownerBillingKey.'.rules.*') as $messages)
                    <x-form.input-error :messages="$messages" />
                @endforeach

                @canany(['super-admin', 'settings.edit payment collection'])
                <div x-show="editingOwnerBilling && rules.length < {{ \App\Services\OwnerBillingService::MAX_RULES }}" x-cloak>
                    <x-form.secondary-button @click="addRule()">{{ __('Add Charge') }}</x-form.secondary-button>
                </div>
                @endcanany
            </div>
        </section>

        @canany(['super-admin', 'settings.edit payment collection'])
        <div class="mt-6 flex items-center gap-4" x-show="editingOwnerBilling" x-cloak>
            <x-form.primary-button x-bind:disabled="!editingOwnerBilling" loading="loading">{{ __('Save Owner Auto Invoices') }}</x-form.primary-button>
        </div>
        @endcanany
    </div>
</x-form.form>
</div>
