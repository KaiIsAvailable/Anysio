@props(['promptOnly' => false, 'notice' => false])
<x-ui.login-notice title="Install ANYSIO PMS APP" :storage-key="'anysio.install-notice.'.auth()->id()" :dismissible="$notice"
    data-pwa-install data-prompt-only="{{ $promptOnly ? 'true' : 'false' }}" hidden {{ $attributes }}>
    <x-slot name="icon">
        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m-4-4 4 4 4-4M5 16v4a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4" />
        </svg>
    </x-slot>
    <div x-data="{ installing: false }" @pwa-install-state.window="installing = $event.detail.pending">
        <p class="text-sm text-gray-600">Open Anysio directly from your home screen.</p>
        <div data-pwa-prompt hidden class="mt-3">
            <x-form.primary-button type="button" loading="installing" data-pwa-install-button>Install app</x-form.primary-button>
        </div>
        <p data-pwa-instructions class="mt-3 text-sm text-gray-600">In your browser menu, choose Install app or Add to Home screen. If unavailable, open this page in Chrome on Android or Safari on iPhone.</p>
    </div>
</x-ui.login-notice>
