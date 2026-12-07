{{-- One due date rule for every invoice the system creates (SettingService::dueDateDays). --}}
<div x-data="{ editingDueDate: false, get editing() { return this.editingDueDate; } }">
<x-form.form
    method="POST"
    action="{{ route('admin.settings.update') }}"
    class="space-y-6"
    @keydown.enter.capture="if ($event.target.type === 'number') { $event.preventDefault(); $event.stopImmediatePropagation(); if (editingDueDate) $el.requestSubmit(); }"
>
    @csrf
    @method('PATCH')
    <input type="hidden" name="tab" value="invoice">

    <div class="bg-white border border-gray-200 rounded-lg p-4 sm:p-6 shadow-sm space-y-6">
        <header class="flex items-center justify-between">
            <div>
                <h3 class="text-md font-medium text-gray-950">{{ __('Due Date') }}</h3>
                <p class="mt-0.5 text-sm text-gray-600">{{ __('How long tenants and owners have to pay. Used by every invoice: rent, lease charges, manual invoices, water bills, owner invoices, corrections, late penalties and processing fees.') }}</p>
            </div>
            @canany(['super-admin', 'settings.edit recurring invoice'])
            <x-form.section-edit-button state="editingDueDate" />
            @endcanany
        </header>

        <div class="p-4 border border-gray-100 bg-gray-50 rounded-lg space-y-2">
            <x-form.input-label for="due_date_days" :value="__('Due Date Days')" info="{{ __('Number of days after the invoice date before payment is due.') }}" />
            <div class="flex items-center gap-2">
                <x-form.text-input id="due_date_days" type="number" name="due_date_config[days]"
                    :value="old('due_date_config.days', data_get($settings, 'due_date_config.value.days'))"
                    min="0" max="365" step="1" class="block w-full" x-bind:disabled="!editingDueDate" />
                <span class="text-xs font-medium text-gray-600 shrink-0">{{ __('Days') }}</span>
            </div>
            <x-form.input-error :messages="$errors->get('due_date_config.days')" />
        </div>

        @canany(['super-admin', 'settings.edit recurring invoice'])
        <div class="flex items-center gap-4 pt-2" x-show="editingDueDate" x-cloak>
            <x-form.primary-button x-bind:disabled="!editingDueDate" loading="loading">
                {{ __('Save Due Date') }}
            </x-form.primary-button>
        </div>
        @endcanany
    </div>
</x-form.form>
</div>
