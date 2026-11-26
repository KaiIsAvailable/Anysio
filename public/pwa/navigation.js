(() => {
    const appDisplay = ['standalone', 'minimal-ui', 'fullscreen']
        .some(mode => window.matchMedia(`(display-mode: ${mode})`).matches);
    if (!appDisplay && navigator.standalone !== true) return;

    const indicator = document.createElement('div');
    indicator.dataset.appLoading = '';
    indicator.setAttribute('role', 'status');
    indicator.setAttribute('aria-live', 'polite');
    indicator.setAttribute('aria-label', 'Loading');
    indicator.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true">'
        + '<circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" opacity="0.25" />'
        + '<path fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />'
        + '</svg>';
    indicator.hidden = true;
    document.body.append(indicator);
    let resetTimer;
    let startTimer;

    const reset = () => {
        clearTimeout(resetTimer);
        clearTimeout(startTimer);
        indicator.hidden = true;
    };
    const show = () => {
        clearTimeout(resetTimer);
        indicator.hidden = false;
        // Recover if a navigation is cancelled, or an unmarked link returns a download.
        resetTimer = setTimeout(reset, 30000);
    };
    const sameOrigin = value => {
        const url = new URL(value, window.location.href);
        return url.origin === window.location.origin && /^https?:$/.test(url.protocol);
    };
    const currentWindow = target => !target || target.toLowerCase() === '_self';
    const baseTarget = () => document.querySelector('base[target]')?.target;
    const showUnlessCancelled = event => {
        // Let existing form, popup and confirmation handlers finish first.
        clearTimeout(startTimer);
        startTimer = setTimeout(() => { if (!event.defaultPrevented) show(); }, 0);
    };

    window.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest?.('a[href]');
        if (!link || link.hasAttribute('download') || link.hasAttribute('data-no-app-loading')
            || !currentWindow(link.getAttribute('target') ?? baseTarget()) || !sameOrigin(link.href)) return;
        const url = new URL(link.href);
        if (url.pathname === window.location.pathname && url.search === window.location.search
            && (url.hash || link.getAttribute('href').startsWith('#'))) return;
        showUnlessCancelled(event);
    }, { capture: true });

    window.addEventListener('submit', event => {
        if (event.defaultPrevented) return;
        const form = event.target;
        const submitter = event.submitter;
        const target = submitter?.getAttribute('formtarget') ?? form.getAttribute('target') ?? baseTarget();
        const method = submitter?.getAttribute('formmethod') ?? form.method;
        const action = submitter?.getAttribute('formaction') ?? form.action;
        if (method.toLowerCase() !== 'dialog' && currentWindow(target) && sameOrigin(action)
            && !form.hasAttribute('data-no-app-loading')) showUnlessCancelled(event);
    }, { capture: true });

    // Covers programmatic navigation, reloads and history where supported.
    if (window.navigation) {
        window.navigation.addEventListener('navigate', event => {
            if (event.hashChange || event.destination.sameDocument || event.downloadRequest != null
                || event.sourceElement?.closest('[data-no-app-loading]')
                || !sameOrigin(event.destination.url)) return;
            showUnlessCancelled(event);
        });
        window.navigation.addEventListener('navigateerror', reset);
        window.navigation.addEventListener('navigatesuccess', reset);
    }

    window.addEventListener('load', reset);
    window.addEventListener('pageshow', reset);
    window.addEventListener('pagehide', reset);
    if (document.readyState !== 'complete') show();
})();
