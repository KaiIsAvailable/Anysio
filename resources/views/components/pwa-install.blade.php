<section data-pwa-install hidden {{ $attributes->class(['rounded-lg border border-gray-200 bg-white p-4']) }} aria-label="Install Anysio">
    <h2 class="text-base font-semibold text-gray-900">Install Anysio</h2>
    <p class="mt-1 text-sm text-gray-600">Open Anysio from your home screen. An internet connection is required.</p>
    <div data-pwa-prompt hidden class="mt-3">
        <x-form.primary-button type="button" data-pwa-install-button>Install app</x-form.primary-button>
    </div>
    <p data-pwa-instructions class="mt-3 text-sm text-gray-600">In your browser menu, choose Install app or Add to Home screen. If unavailable, open this page in Chrome on Android or Safari on iPhone.</p>
</section>
