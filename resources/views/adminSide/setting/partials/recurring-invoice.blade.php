{{-- Recurring invoice generation. Saves only the recurring keys of due_date_config; Due Date Days has its own card. --}}
<div x-data="{
    editingRecurring: false,
    get editing() { return this.editingRecurring; },
    recurringTypes: @js([old('due_date_config.recurring_type', data_get($settings, 'due_date_config.value.recurring_type'))]),
    get recurringType() { return this.recurringTypes[0]; }
}">
<x-form.form
    method="POST"
    action="{{ route('admin.settings.update') }}"
    class="space-y-6"
    @keydown.enter.capture="if ($event.target.type === 'number') { $event.preventDefault(); $event.stopImmediatePropagation(); if (editingRecurring) $el.requestSubmit(); }"
>
    @csrf
    @method('PATCH')
    <input type="hidden" name="tab" value="invoice">

    <div class="bg-white border border-gray-200 rounded-lg p-4 sm:p-6 shadow-sm space-y-6">
        <header class="flex items-center justify-between">
            <div>
                <h3 class="text-md font-medium text-gray-950">{{ __('Recurring Invoice Settings') }}</h3>
                <p class="mt-0.5 text-sm text-gray-600">{{ __('Choose how recurring lease invoices are generated.') }}</p>
            </div>
            @canany(['super-admin', 'settings.edit recurring invoice'])
            <x-form.section-edit-button state="editingRecurring" />
            @endcanany
        </header>

        <div class="grid grid-cols-1 gap-6 pt-2">
            <div class="p-4 border border-gray-100 bg-gray-50 rounded-lg space-y-2">
                <x-form.input-label for="recurring_type" :value="__('Recurring Type')" />
                <x-form.input-select id="recurring_type" name="due_date_config[recurring_type]"
                    :options="['auto' => 'Auto', 'manual' => 'Manual', 'both' => 'Both']"
                    :value="old('due_date_config.recurring_type', data_get($settings, 'due_date_config.value.recurring_type'))"
                    x-model="recurringTypes" x-bind:disabled="!editingRecurring" />
                <x-form.input-error :messages="$errors->get('due_date_config.recurring_type')" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" x-show="recurringType === 'auto' || recurringType === 'both'" x-cloak>
                <div class="p-4 border border-gray-100 bg-gray-50 rounded-lg space-y-2">
                    <x-form.input-label for="recurring_feq" :value="__('Auto Generate Frequency')" />
                    <x-form.input-select id="recurring_feq" name="due_date_config[recurring_feq]"
                        :options="['before' => 'Before', 'after' => 'After']"
                        :value="old('due_date_config.recurring_feq', data_get($settings, 'due_date_config.value.recurring_feq'))"
                        x-bind:disabled="!editingRecurring" />
                    <x-form.input-error :messages="$errors->get('due_date_config.recurring_feq')" />
                </div>
                <div class="p-4 border border-gray-100 bg-gray-50 rounded-lg space-y-2">
                    <x-form.input-label for="recurring_feq_days" :value="__('Days')" />
                    <x-form.text-input id="recurring_feq_days" type="number" name="due_date_config[recurring_feq_days]"
                        :value="old('due_date_config.recurring_feq_days', data_get($settings, 'due_date_config.value.recurring_feq_days'))"
                        min="0" max="31" step="1" class="block w-full" x-bind:disabled="!editingRecurring" />
                    <x-form.input-error :messages="$errors->get('due_date_config.recurring_feq_days')" />
                </div>
            </div>
        </div>

        @canany(['super-admin', 'settings.edit recurring invoice'])
        <div class="flex items-center gap-4 pt-2" x-show="editingRecurring" x-cloak>
            <x-form.primary-button x-bind:disabled="!editingRecurring" loading="loading">
                {{ __('Save Recurring Invoice Settings') }}
            </x-form.primary-button>
        </div>
        @endcanany
    </div>
</x-form.form>
</div>
