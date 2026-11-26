@if(session('passkey_setup_offer') && auth()->user()?->hasVerifiedEmail()
    && \Illuminate\Support\Facades\Gate::any(['super-admin', 'settings.manage passkeys'])
    && !request()->routeIs('admin.settings.index') && \Illuminate\Support\Facades\Schema::hasTable('passkey_credentials')
    && !auth()->user()->passkeys()->exists())
<aside x-data="passkeySetupPrompt(@js('anysio.passkeys.offer.'.auth()->id()))" x-show="visible" x-cloak
    class="rounded-xl border border-gray-200 bg-white p-4 shadow-xl" aria-label="Set up passkey sign-in">
    <h2 class="text-sm font-semibold text-gray-900">Sign in faster with a passkey</h2>
    <p class="mt-2 text-sm text-gray-600">Use your device fingerprint, face, or screen lock. Your biometric data stays with your device.</p>
    <div class="mt-4 flex items-center gap-3">
        <a href="{{ route('admin.settings.index', ['tab' => 'system']) }}#passkeys" @click="dismiss()" class="rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700 focus-visible:ring-2 focus-visible:ring-indigo-500">Create passkey</a>
        <x-form.secondary-button type="button" @click="dismiss()">Maybe later</x-form.secondary-button>
    </div>
</aside>
@endif
