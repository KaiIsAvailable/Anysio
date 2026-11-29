@php
    $notificationUser = $settingsUser ?? auth()->user();
    $notificationEnabled = app(\App\Services\PortalNotificationSettings::class)->allows($notificationUser->id);
    $notificationInfo = __('Receive notifications on your phone or computer. Device permission must be granted on each device.')
        . '<span class="mt-2 block" x-show="notificationStatus" x-text="notificationStatus"></span>';
    $notificationOptions = app(\App\Services\WebPushService::class)->browserOptions() + [
        'initialEnabled' => filter_var(old('notification_preferences.enabled', $notificationEnabled), FILTER_VALIDATE_BOOLEAN),
        'savedEnabled' => $notificationEnabled, 'userId' => $notificationUser->id,
        'isOwnUser' => $notificationUser->id === auth()->id(),
        'editing' => $errors->has('notification_preferences.*'), 'saveUrl' => route('admin.settings.update'),
    ];
@endphp
<section class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6"
    x-data="notificationPreferences(@js($notificationOptions))"
    @anysio-push-preference.window="if (options.isOwnUser) preferenceChanged($event.detail)"
    @pageshow.window="if ($event.persisted) resetPreferencesLoading()">
    <header class="mb-5 flex items-center justify-between gap-3">
        <h3 class="text-lg font-medium text-gray-900">{{ match ($notificationUser->role) { 'tenant' => __('Tenant Settings'), 'owner' => __('Owner Settings'), default => __('Notification Settings') } }}</h3>
        <fieldset x-bind:disabled="savingPreferences || testingPreferences || busy">
            <x-form.section-edit-button state="editingNotifications" />
        </fieldset>
    </header>
    <x-form.form method="PATCH" action="{{ route('admin.settings.update') }}" :async="true" :autofocus="false" @submit.prevent="savePreferences()" class="space-y-4">
        <input type="hidden" name="notification_preferences[enabled]" :value="notificationsEnabled ? '1' : '0'">
        <div class="flex items-center justify-between gap-4">
            <x-form.input-label for="personal-notifications-enabled" :value="__('Enable notifications')" :floating-info="true"
                :info="$notificationInfo" />
            <button type="button" id="personal-notifications-enabled" role="switch" aria-label="{{ __('Enable notifications') }}"
                :aria-checked="notificationsEnabled" :disabled="!editingNotifications || savingPreferences || testingPreferences || busy" @click="notificationsEnabled = !notificationsEnabled"
                :class="notificationsEnabled ? 'bg-indigo-600' : 'bg-gray-200'"
                class="relative inline-flex h-6 w-11 shrink-0 rounded-full border-2 border-transparent transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60">
                <span :class="notificationsEnabled ? 'translate-x-5' : 'translate-x-0'" class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform"></span>
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div x-show="editingNotifications" x-cloak>
                <x-form.primary-button loading="savingPreferences" disabled-when="!editingNotifications || testingPreferences || busy">{{ __('Save Notification Settings') }}</x-form.primary-button>
            </div>
        </div>
    </x-form.form>
</section>
