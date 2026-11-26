<x-guest-layout>
    <div x-data="passkeyManager(@js([
        'optionsUrl' => route('passkeys.setup.options'), 'storeUrl' => route('passkeys.store'),
        'storageKey' => 'anysio.passkeys.offer.'.auth()->id(), 'loginSetup' => true, 'email' => auth()->user()->email,
    ]))" @pageshow.window="if ($event.persisted) reset()">
        <x-auth-session-status :status="session('status')" />
        <h1 class="text-lg font-semibold text-gray-900">Enable fingerprint sign-in?</h1>
        <p class="mt-3 text-sm leading-6 text-gray-600">You’re signed in. Enable quick sign-in on this browser before continuing. Your device may use fingerprint, face, or PIN.</p>
        <p class="mt-3 text-sm text-gray-600" role="status" x-show="!supported" x-cloak>Device sign-in is unavailable in this browser. You can skip and continue.</p>
        <p class="mt-3 text-sm leading-6 text-gray-600" role="status" aria-live="polite" x-text="status" x-show="status" x-cloak></p>
        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <x-form.form method="POST" :action="route('passkeys.setup.skip')" :autofocus="false">
                <fieldset :disabled="registrationBusy">
                    <x-form.secondary-button type="submit" loading="loading">Skip</x-form.secondary-button>
                </fieldset>
            </x-form.form>
            <x-form.primary-button type="button" loading="registrationBusy" disabledWhen="preparing" x-show="supported" x-cloak @click="register()">Enable</x-form.primary-button>
        </div>
    </div>
</x-guest-layout>
