let previewSequence = 0;
const stateKey = 'anysioReceiptPreview';

export function createReceiptPreviewHistory({ browser = window, setOpen }) {
    const owner = 'receipt-preview-' + Date.now() + '-' + ++previewSequence;
    let requestedOpen = false, entryActive = false, backPending = false, disposed = false;
    let baseUrl = '', baseState = null;
    const ownsCurrentEntry = () => browser.history.state?.[stateKey] === owner;
    const pushEntry = () => {
        baseUrl = browser.location.href;
        baseState = browser.history.state;
        browser.history.pushState({ ...baseState, [stateKey]: owner }, '', baseUrl);
        entryActive = true;
    };
    const onPopState = (event) => {
        const samePage = browser.location.href === baseUrl;
        if (backPending) {
            backPending = false;
            entryActive = false;
            if (samePage) event.stopImmediatePropagation();
            // A user can reopen the preview before the close button's Back completes.
            if (requestedOpen && samePage && !disposed) pushEntry();
            else if (requestedOpen) { requestedOpen = false; setOpen(false); }
            return;
        }
        if (ownsCurrentEntry() && samePage) {
            // Forward restores this preview without creating another history entry.
            entryActive = true;
            requestedOpen = true;
            event.stopImmediatePropagation();
            setOpen(true);
        } else if (entryActive) {
            entryActive = false;
            requestedOpen = false;
            if (samePage) event.stopImmediatePropagation();
            setOpen(false);
        }
    };
    // Run before page navigation handlers: closing a preview must not reload its chat.
    browser.addEventListener('popstate', onPopState, { capture: true });
    return {
        update(open) {
            requestedOpen = !!open;
            if (disposed || backPending) return;
            if (requestedOpen && !entryActive) pushEntry();
            else if (!requestedOpen && entryActive) {
                if (ownsCurrentEntry() && browser.location.href === baseUrl) {
                    backPending = true;
                    browser.history.back();
                } else entryActive = false;
            }
        },
        destroy() {
            disposed = true;
            browser.removeEventListener('popstate', onPopState, { capture: true });
            if (ownsCurrentEntry()) browser.history.replaceState(baseState, '', browser.location.href);
        },
    };
}

export function receiptPreviewHistoryDirective(_element, _binding, { effect, evaluate, cleanup }) {
    const preview = createReceiptPreviewHistory({ setOpen: open => evaluate('openReceipt = ' + open) });
    effect(() => preview.update(evaluate('openReceipt')));
    cleanup(() => preview.destroy());
}
