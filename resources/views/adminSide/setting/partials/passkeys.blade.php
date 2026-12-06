<section id="passkeys" class="scroll-mt-24 rounded-lg bg-white p-4 shadow sm:p-8"
    x-data="passkeyManager(@js(['optionsUrl' => route('passkeys.registration.options'), 'storeUrl' => route('passkeys.store'),
        'storageKey' => 'anysio.passkeys.offer.'.auth()->id(), 'selectedId' => old('passkey_id', ''), 'email' => auth()->user()->email]))"
    @pageshow.window="if ($event.persisted) reset()">
    <div x-data="{ editingPasskeys: {{ $errors->passkeyDeletion->isNotEmpty() ? 'true' : 'false' }} }">
    <header class="flex items-start justify-between gap-3">
        <div>
        <h2>
            <x-form.input-label value="Passkeys" class="!normal-case !text-lg !font-medium !text-gray-900" :floating-info="true"
                info="Sign in without your password using a passkey. It works with fingerprint or face, your device PIN, password or screen lock, a phone (scan a QR code), or a security key. Anysio stores no biometric data. Your password remains available. To add a passkey, verify your email and use a supported browser on the secure HTTPS version of Anysio." />
        </h2>
        </div>
        <fieldset class="shrink-0" x-bind:disabled="registrationBusy">
            <x-form.section-edit-button state="editingPasskeys" />
        </fieldset>
    </header>
    <div class="mt-5 space-y-3">
        @forelse($passkeys as $passkey)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-200 p-4">
                <div class="min-w-0">
                    <p class="break-words text-sm font-medium text-gray-900">{{ $passkey->name }}</p>
                    <p class="mt-1 text-xs text-gray-500">Added {{ $passkey->created_at->format('d/m/Y') }} · Last used {{ $passkey->last_used_at?->format('d/m/Y') ?? 'Not yet used' }}</p>
                </div>
                <button type="button" x-show="editingPasskeys" x-cloak :disabled="!editingPasskeys || registrationBusy"
                    class="rounded-lg bg-red-50 p-2 text-red-600 transition-colors hover:bg-red-100 hover:text-red-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 disabled:opacity-50"
                    title="Delete passkey" aria-label="Delete passkey"
                    data-passkey-id="{{ $passkey->id }}" data-passkey-name="{{ $passkey->name }}"
                    @click="if (editingPasskeys) { selectedId = $el.dataset.passkeyId; selectedName = $el.dataset.passkeyName; $dispatch('open-modal', 'remove-passkey'); }">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                </button>
            </div>
        @empty
            <p class="text-sm text-gray-500">No passkeys added yet.</p>
        @endforelse
    </div>
    @if(auth()->user()->hasVerifiedEmail())
    <div class="mt-5" x-show="editingPasskeys && supported" x-cloak>
        <x-form.primary-button type="button" disabled-when="!editingPasskeys || registrationBusy" @click="if (editingPasskeys) { name = ''; password = ''; $dispatch('open-modal', 'add-passkey'); }">Add passkey</x-form.primary-button>
    </div>
    @endif

    <x-modal name="add-passkey" maxWidth="md" focusable>
        <x-form.form :action="route('passkeys.registration.options')" :async="true" :autofocus="false" class="space-y-5 p-6" @submit.prevent="if (editingPasskeys) register()">
            <h2 class="text-lg font-medium text-gray-900">Add a passkey</h2>
            <p class="text-sm text-gray-600">Confirm your password, then follow your device prompt. No fingerprint reader? Use your device PIN, password or screen lock, or choose a phone or security key in the prompt.</p>
            <div>
                <x-form.input-label for="passkey-name" value="Passkey name" />
                <x-form.text-input id="passkey-name" name="name" class="mt-1 block w-full" maxlength="80" x-model="name" placeholder="Personal phone" autocomplete="off" />
            </div>
            <div>
                <x-form.input-label for="passkey-password" value="Current password" />
                <x-form.password-input id="passkey-password" name="password" class="mt-1 block w-full" x-model="password" autocomplete="current-password" required />
            </div>
            <div class="flex justify-end gap-3">
                <x-form.secondary-button type="button" x-bind:disabled="registrationBusy" @click="password = ''; $dispatch('close-modal', 'add-passkey')">Cancel</x-form.secondary-button>
                <x-form.primary-button type="submit" loading="registrationBusy" disabled-when="!editingPasskeys">Create passkey</x-form.primary-button>
            </div>
        </x-form.form>
    </x-modal>

    <x-modal name="remove-passkey" maxWidth="md" :show="$errors->passkeyDeletion->isNotEmpty()" focusable>
        <x-form.form :action="route('passkeys.destroy', '__id__')" method="DELETE" class="space-y-5 p-6"
            x-bind:action="$el.getAttribute('action').replace(/[^/]+$/, selectedId)" @submit="if (!editingPasskeys) $event.preventDefault()">
            <h2 class="text-lg font-medium text-gray-900">Remove passkey?</h2>
            <p class="text-sm text-gray-600">This passkey will no longer sign in to Anysio. You can still use your password or another passkey.</p>
            <input type="hidden" name="passkey_id" x-bind:value="selectedId" />
            <div>
                <x-form.input-label for="remove-passkey-password" value="Current password" />
                <x-form.password-input id="remove-passkey-password" name="password" class="mt-1 block w-full" autocomplete="current-password" required />
            </div>
            <div class="flex justify-end gap-3">
                <x-form.secondary-button type="button" @click="$dispatch('close-modal', 'remove-passkey')">Cancel</x-form.secondary-button>
                <x-form.primary-button type="submit" variant="danger" loading="loading" disabled-when="!editingPasskeys">Remove passkey</x-form.primary-button>
            </div>
        </x-form.form>
    </x-modal>
    </div>
</section>
