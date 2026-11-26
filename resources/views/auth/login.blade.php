<x-guest-layout>
    <div x-data="passkeyLogin(@js(['optionsUrl' => route('passkeys.authentication.options'), 'loginUrl' => route('passkeys.authenticate')]))"
        @pagehide.window="cancelConditional()" @pageshow.window="if ($event.persisted) reset()"
        @submit.capture="if (passkeyBusy) { $event.preventDefault(); $event.stopImmediatePropagation(); } else { refreshDevice(); document.getElementById('offer-device-setup').value = supported && !deviceEnabled ? '1' : '0'; cancelConditional(); }">
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <x-form.form method="POST" action="{{ route('login') }}" data-no-app-loading @pageshow.window="loading = false">
        <input type="hidden" name="offer_device_setup" id="offer-device-setup" value="0">

        <!-- Email Address -->
        <div>
            <x-form.input-label for="email" :value="__('Email')" />
            <x-form.text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username webauthn" @input="refreshDevice()" @change="refreshDevice()" />
            <x-form.input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-form.input-label for="password" :value="__('Password')" />

            <x-form.password-input id="password" 
                                class="block mt-1 w-full"
                                name="password"
                                @keydown.enter.stop.prevent="if (!loading && !$event.isComposing && $event.keyCode !== 229) $el.form.requestSubmit()"
                                required 
                            autocomplete="current-password" />

            <x-form.input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <div class="inline-flex shrink-0 items-center gap-3">
                <x-form.primary-button class="h-10 min-w-24" loading="loading" disabledWhen="passkeyBusy">
                    {{ __('Log in') }}
                </x-form.primary-button>
                <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-md text-indigo-600 hover:text-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed"
                    :disabled="loading || passkeyBusy" :aria-busy="passkeyBusy"
                    x-show="supported && deviceEnabled" x-cloak @click="fingerprint()" aria-label="Sign in with fingerprint, face, or device PIN"
                    title="Sign in with fingerprint, face, or device PIN">
                    <svg class="h-7 w-7" :class="{ 'animate-pulse': passkeyBusy }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 5a7 7 0 0 1 11 5.7c0 4.8-.5 8-2 10M5 8a7 7 0 0 0-.8 3.3c0 2.7-.4 5-1.2 7M8 9a4 4 0 0 1 8 2c0 4-.5 7-1.7 9.5M8 12c0 3-.4 5.5-1.5 8M12 11c0 4-.4 7-1.5 10" />
                    </svg>
                </button>
            </div>
        </div>

        <div class="mt-6 text-center">
            
            <span class="text-sm text-gray-600">New to Anysio?</span>
            <a class="ms-1 underline text-sm text-indigo-600 hover:text-indigo-900 font-semibold" href="{{ route('register') }}">
                Create an account
            </a>
        </div>
    </x-form.form>
    </div>
</x-guest-layout>
