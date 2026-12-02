@php
    $accountErrors = $errors->getBag('accountPermissions');
    $accountPermissions = app(\App\Services\AccountPermissionService::class)->delegatablePermissions(auth()->user());
    $accountGrants = array_values(array_intersect($account->account_permissions ?? [], $accountPermissions));
    $submittedGrants = $accountErrors->any() ? old('permissions', $accountGrants) : $accountGrants;
    $selectedGrants = array_values(array_intersect(array_filter((array) $submittedGrants, 'is_string'), $accountPermissions));
@endphp

<details class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-5"
    x-data="{ editing: {{ $accountErrors->any() ? 'true' : 'false' }}, search: '', selected: @js($selectedGrants), original: @js($accountGrants) }"
    @if($accountErrors->any()) open @endif>
    <summary class="cursor-pointer text-lg font-medium text-gray-900">{{ __('Account Permissions') }}</summary>
    <p class="mt-2 text-sm text-gray-500">{{ __('Manage access for :name. Staff need both the account permission and their staff role permission.', ['name' => $account->name]) }}</p>

    <x-form.form method="PUT" :action="route('admin.settings.account-permissions.update', $account)"
        :autofocus="false" :preserve-settings-account="false" class="mt-4 space-y-3"
        @submit.capture="if (!editing || loading) { $event.preventDefault(); $event.stopImmediatePropagation(); }" @pageshow.window="loading = false">
        <div class="sticky top-0 z-30 flex flex-wrap items-center justify-between gap-3 border-y border-gray-100 bg-white py-3">
            <p class="text-sm text-gray-600"><span x-text="selected.length"></span> {{ __('permissions selected') }}</p>
            <div class="flex flex-wrap items-center gap-3">
                <x-form.text-input type="search" x-model="search" aria-label="{{ __('Find account permission module') }}" placeholder="{{ __('Find module...') }}" class="w-36 sm:w-48" />
                <fieldset :disabled="loading"><x-form.section-edit-button /></fieldset>
            </div>
        </div>
        <x-permissions.module-grid :modules="$modules" :allowed-permissions="$accountPermissions" />

        <div x-show="editing" x-cloak class="sticky bottom-0 z-30 flex justify-end gap-3 border-t border-gray-200 bg-white py-3">
            <x-form.secondary-button type="button" x-bind:disabled="loading" @click="selected = [...original]; editing = false">{{ __('Cancel') }}</x-form.secondary-button>
            <x-form.primary-button loading="loading">{{ __('Save Account Permissions') }}</x-form.primary-button>
        </div>
    </x-form.form>
</details>
