@props(['notice' => false])
@php
    $pushOptions = app(\App\Services\WebPushService::class)->browserOptions();
@endphp
<div x-data="pushNotifications(@js($pushOptions))"
    @if(!$notice) x-show="enabled" x-cloak @endif
    @anysio-push-preference.window="preferenceChanged($event.detail)"
    @pageshow.window="if ($event.persisted) { busy = false; init(); }">
@if($notice)
    <aside x-show="showNotice" x-cloak x-transition.opacity aria-label="Enable device notifications">
        <div class="overflow-hidden rounded-xl border border-indigo-100 bg-white shadow-xl">
            <div x-show="reminder.expanded" id="push-notification-notice-details" class="max-h-[calc(100dvh-2rem)] overflow-y-auto">
                <div class="flex items-center justify-between gap-2 border-b border-gray-100 px-4 py-3">
                    <div class="flex items-center gap-2 text-indigo-600">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                        <h2 class="text-sm font-semibold text-gray-900">Enable notifications</h2>
                    </div>
                    <div class="flex shrink-0 items-center gap-1">
                        <button type="button" @click="reminder.collapse()" aria-label="Minimize notification reminder" aria-controls="push-notification-notice-details" :aria-expanded="reminder.expanded"
                            class="rounded-md p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
                        </button>
                        <button type="button" @click="reminder.close()" aria-label="Close notification reminder"
                            class="rounded-md p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M6 18 18 6" /></svg>
                        </button>
                    </div>
                </div>
                <div class="space-y-4 p-4">
                    <p class="text-sm leading-6 text-gray-600">Get alerts on this device when you receive an Anysio notification. Ticket alerts show the subject and a short message preview.</p>
                    <p x-show="permission === 'denied'" class="rounded-lg bg-indigo-50 px-3 py-2.5 text-sm text-gray-600">Notifications are blocked. Open this site's browser settings, allow notifications, then reload this page.</p>
                    <p x-show="error" x-text="error" role="alert" class="text-sm text-red-600"></p>
                    <x-form.primary-button type="button" loading="busy" x-show="permission !== 'denied'" class="w-full justify-center" @click="enable()">Enable notifications</x-form.primary-button>
                    <label class="flex cursor-pointer items-start gap-2 text-xs leading-5 text-gray-500">
                        <x-form.checkbox class="mt-0.5 shrink-0" x-bind:checked="reminder.remember" @change="reminder.savePreference($event.target.checked)" />
                        <span>Do not show again during this login</span>
                    </label>
                </div>
            </div>
            <button type="button" x-show="!reminder.expanded" @click="reminder.expand()" :aria-expanded="reminder.expanded" aria-controls="push-notification-notice-details"
                class="flex w-full items-center justify-between gap-3 rounded-xl px-4 py-3 text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500 hover:bg-indigo-50">
                <span class="text-sm font-medium text-gray-700">Enable device notifications</span>
                <svg class="h-4 w-4 shrink-0 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 15 6-6 6 6" /></svg>
            </button>
        </div>
    </aside>
@else
<section class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
    <div class="max-w-xl">
        <h2 class="text-lg font-medium text-gray-900">Device notifications</h2>
        <p class="mt-1 text-sm text-gray-600">Get alerts on this phone or computer when you receive an Anysio notification. Enable this separately on each device.</p>
        <p class="mt-2 text-sm text-gray-600" role="status" x-text="status"></p>
        <p class="mt-2 text-sm text-red-600" role="alert" x-text="error" x-show="error" x-cloak></p>
        <div class="mt-4 flex flex-wrap gap-3" x-show="supported && options.configured" x-cloak>
            <x-form.secondary-button type="button" loading="busy" x-show="enabled" @click="disable()">Disable notifications</x-form.secondary-button>
            <x-form.secondary-button type="button" loading="busy" x-show="enabled" @click="test()">Send test notification</x-form.secondary-button>
        </div>
        <p class="mt-3 text-sm text-gray-500">Notifications continue after you sign out. Signing in to another account switches this device to that account. Ticket alerts include the subject and a short message preview, including when signed out. Device settings and Do Not Disturb control banners and sounds.</p>
    </div>
</section>
@endif
</div>
