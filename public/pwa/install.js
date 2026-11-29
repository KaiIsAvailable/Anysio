(() => {
    const script = document.currentScript;
    if (!window.isSecureContext) return;

    const panels = [...document.querySelectorAll('[data-pwa-install]')];
    const displayMode = window.matchMedia('(display-mode: standalone)');
    let deferredPrompt = null;
    let installed = false;
    let pending = false;
    const storageKey = `anysio-pwa-installed:${script?.dataset.serviceWorker || ''}`;
    try {
        installed = window.localStorage?.getItem(storageKey) === 'true';
    } catch (_) {
        // Installation still works when browser storage is unavailable.
    }

    const rememberInstalled = value => {
        installed = value;
        try {
            if (value) window.localStorage?.setItem(storageKey, 'true');
            else window.localStorage?.removeItem(storageKey);
        } catch (_) {
            // Keep the current page state when storage is blocked.
        }
    };

    const render = () => {
        if (displayMode.matches || window.navigator.standalone === true) rememberInstalled(true);
        const standalone = installed || displayMode.matches || window.navigator.standalone === true;
        const ios = /iPad|iPhone|iPod/.test(navigator.userAgent)
            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

        panels.forEach(panel => {
            panel.hidden = standalone || (panel.dataset.promptOnly === 'true' && !ios && !deferredPrompt);
            panel.querySelector('[data-pwa-prompt]').hidden = !deferredPrompt;
            panel.querySelector('[data-pwa-instructions]').hidden = !!deferredPrompt;
            const button = panel.querySelector('[data-pwa-install-button]');
            button.disabled = pending;
            button.setAttribute('aria-busy', String(pending));
            if (ios) {
                panel.querySelector('[data-pwa-instructions]').textContent =
                    'Open this page in Safari, tap Share, then Add to Home Screen and Add. If shown, keep Open as Web App enabled.';
            }
        });
        window.dispatchEvent(new CustomEvent('pwa-install-state', { detail: { pending } }));
    };

    window.addEventListener('beforeinstallprompt', event => {
        // Keep the native browser prompt when no custom install control is present.
        if (!panels.length) return;
        event.preventDefault();
        // A new prompt means the browser considers the app installable again.
        rememberInstalled(false);
        deferredPrompt = event;
        render();
    });

    panels.forEach(panel => {
        panel.querySelector('[data-pwa-install-button]').addEventListener('click', async () => {
            if (!deferredPrompt || pending) return;
            const prompt = deferredPrompt;
            pending = true;
            render();
            try {
                await prompt.prompt();
                await prompt.userChoice;
            } catch (error) {
                console.warn('Anysio installation prompt unavailable.', error);
            } finally {
                deferredPrompt = null;
                pending = false;
                render();
            }
        });
    });

    window.addEventListener('appinstalled', () => {
        rememberInstalled(true);
        deferredPrompt = null;
        render();
    });
    window.addEventListener('pageshow', () => {
        pending = false;
        render();
    });
    displayMode.addEventListener('change', render);
    render();

    if ('serviceWorker' in navigator && script?.dataset.serviceWorker) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register(script.dataset.serviceWorker, { updateViaCache: 'none' })
                .catch(error => console.warn('Anysio offline page unavailable.', error));
        });
    }
})();
