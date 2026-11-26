@php
    $portalSettings = app(\App\Services\PortalNotificationSettings::class);
    $manager = get_effective_user();
    $preferences = $portalSettings->configuration($manager->id, $kind);
    $people = $portalSettings->people($manager, $kind)->orderBy('name')->get(['users.id', 'users.name', 'users.email']);
    $options = ['default' => __('All :people — account default', ['people' => $kind === 'tenant' ? 'tenants' : 'owners'])]
        + $people->mapWithKeys(fn ($person) => [$person->id => $person->name.' — '.$person->email])->all();
    $restoring = old('portal_notifications.kind') === $kind;
    $selected = $restoring ? old('portal_notifications.recipient_id', 'default') : request('portal_user', 'default');
    if (!isset($options[$selected ?? ''])) $selected = 'default';
    $inheriting = $selected !== 'default' && !array_key_exists($selected, $preferences['overrides']);
    $enabled = $inheriting || $selected === 'default' ? $preferences['enabled'] : $preferences['overrides'][$selected];
@endphp
<section class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6"
    x-data="{ editingNotifications: @js($restoring), person: @js([$selected]), activePerson: @js($selected), defaults: @js((bool) $preferences['enabled']), overrides: @js($preferences['overrides']),
        enabled: @js($restoring ? filter_var(old('portal_notifications.enabled'), FILTER_VALIDATE_BOOLEAN) : (bool) $enabled),
        useDefault: @js($restoring ? filter_var(old('portal_notifications.use_default'), FILTER_VALIDATE_BOOLEAN) : $inheriting),
        selectPerson() { const id = this.person[0]; if (id === this.activePerson) return; this.activePerson = id; this.useDefault = id !== 'default' && !Object.hasOwn(this.overrides, id); this.enabled = id === 'default' || this.useDefault ? this.defaults : this.overrides[id]; }
    }" x-init="$watch('person', () => selectPerson()); $watch('useDefault', value => { if (value) enabled = defaults; })">
    <header class="mb-5 flex items-center justify-between gap-3">
        <h2 class="text-lg font-medium text-gray-900">{{ $kind === 'tenant' ? __('Tenant Notifications') : __('Owner Notifications') }}</h2>
        @canany(['super-admin', 'settings.edit '.$kind.' notifications'])
            <x-form.section-edit-button state="editingNotifications" />
        @endcanany
    </header>
    <x-form.form method="PATCH" action="{{ route('admin.settings.update') }}" :autofocus="false" class="space-y-5" @pageshow.window="loading = false">
        <input type="hidden" name="portal_notifications[kind]" value="{{ $kind }}">
        <input type="hidden" name="portal_notifications[scope]" :value="person[0] === 'default' ? 'default' : 'individual'">
        <input type="hidden" name="portal_notifications[recipient_id]" :value="person[0] === 'default' ? '' : person[0]">
        <input type="hidden" name="portal_notifications[enabled]" :value="enabled ? '1' : '0'">
        <input type="hidden" name="portal_notifications[use_default]" :value="useDefault ? '1' : '0'">
        <div class="sm:max-w-lg">
            <x-form.input-label for="{{ $kind }}-notification-person" :value="$kind === 'tenant' ? __('Tenant') : __('Owner')" />
            <x-form.input-select id="{{ $kind }}-notification-person" :options="$options" x-model="person" disabled-when="loading" />
        </div>
        <label x-show="person[0] !== 'default'" x-cloak class="flex items-center gap-2 text-sm text-gray-700">
            <x-form.checkbox x-model="useDefault" x-bind:disabled="!editingNotifications || loading" />
            {{ __('Use account default') }}
        </label>
        <div class="flex items-center justify-between gap-4 rounded-lg bg-gray-50 p-4">
            <div>
                <x-form.input-label for="{{ $kind }}-notifications-enabled" :value="__('Enable notifications')" />
                <p class="mt-1 text-sm text-gray-500">{{ __('Controls new in-app and browser push notifications. Existing notifications remain in history.') }}</p>
            </div>
            <button type="button" id="{{ $kind }}-notifications-enabled" role="switch" aria-label="{{ __('Enable notifications') }}"
                :aria-checked="enabled" :disabled="!editingNotifications || useDefault || loading" @click="enabled = !enabled"
                :class="enabled ? 'bg-indigo-600' : 'bg-gray-200'"
                class="relative inline-flex h-6 w-11 shrink-0 rounded-full border-2 border-transparent transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                <span :class="enabled ? 'translate-x-5' : 'translate-x-0'" class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform"></span>
            </button>
        </div>
        @canany(['super-admin', 'settings.edit '.$kind.' notifications'])
        <div x-show="editingNotifications" x-cloak>
            <x-form.primary-button loading="loading" disabled-when="!editingNotifications">{{ __('Save Notification Settings') }}</x-form.primary-button>
        </div>
        @endcanany
    </x-form.form>
</section>
