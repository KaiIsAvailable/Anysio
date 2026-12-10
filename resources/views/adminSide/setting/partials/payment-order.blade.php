{{-- Which invoice types are paid in date order on a lease (SettingService::oldestFirstGroups, PaymentProcessor::assertNoEarlierOutstanding). --}}
@php($oldestFirstGroups = old('payment_order_config.oldest_first_groups', \App\Services\SettingService::oldestFirstGroups($settings)))
<div x-data="{ editingPaymentOrder: false }">
<x-form.form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
    @csrf
    @method('PATCH')
    <input type="hidden" name="tab" value="invoice">
    <input type="hidden" name="payment_order_config[oldest_first_groups][]" value="">

    <div class="bg-white border border-gray-200 rounded-lg p-4 sm:p-6 shadow-sm space-y-6">
        <header class="flex items-center justify-between">
            <div>
                <h3 class="text-md font-medium text-gray-950">{{ __('Pay Older Invoices First') }}</h3>
                <p class="mt-0.5 text-sm text-gray-600">{{ __('Choose which invoices must be paid in date order. A ticked invoice cannot be paid while an older unpaid ticked invoice on the same lease is still open. Unticked invoices can be paid at any time and never hold others back.') }}</p>
            </div>
            @canany(['super-admin', 'settings.edit recurring invoice'])
            <x-form.section-edit-button state="editingPaymentOrder" />
            @endcanany
        </header>

        <div class="p-4 border border-gray-100 bg-gray-50 rounded-lg grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach(\App\Models\Invoice::PAYMENT_ORDER_GROUPS as $group => $config)
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <x-form.checkbox name="payment_order_config[oldest_first_groups][]" :value="$group"
                        :checked="in_array($group, (array) $oldestFirstGroups, true)" x-bind:disabled="!editingPaymentOrder" />
                    {{ __($config['label']) }}
                </label>
            @endforeach
        </div>
        <p class="text-xs text-gray-500">{{ __('Example: tick only Rent, and rent must be collected month by month, while maintenance, deposit and water invoices can be paid separately. Late penalties keep their own rule in the Payment tab.') }}</p>
        <x-form.input-error :messages="$errors->get('payment_order_config.oldest_first_groups')" />
        <x-form.input-error :messages="$errors->get('payment_order_config.oldest_first_groups.*')" />

        @canany(['super-admin', 'settings.edit recurring invoice'])
        <div class="flex items-center gap-4 pt-2" x-show="editingPaymentOrder" x-cloak>
            <x-form.primary-button x-bind:disabled="!editingPaymentOrder" loading="loading">
                {{ __('Save Payment Order') }}
            </x-form.primary-button>
        </div>
        @endcanany
    </div>
</x-form.form>
</div>
