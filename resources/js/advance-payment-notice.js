// Shared state for login notices (install app, device notifications, advance payment).
// Minimize keeps a small bar on every page; Close hides the notice until the next login.
export function advancePaymentNotice({ storageKey, loginKey }, storage = null) {
    return {
        visible: true,
        expanded: true,
        init() {
            try {
                storage ??= window.localStorage;
                const preference = storage.getItem(storageKey);
                this.visible = preference !== `${loginKey}:hidden`;
                this.expanded = this.visible && preference !== `${loginKey}:minimized` && preference !== loginKey;
            } catch {
                // The notice still works when browser storage is unavailable.
            }
        },
        persist(mode) {
            try {
                storage?.setItem(storageKey, `${loginKey}:${mode}`);
            } catch {
                // Keep the choice for this page if storage is blocked or full.
            }
        },
        collapse() {
            this.persist('minimized');
            this.expanded = false;
        },
        close() {
            this.persist('hidden');
            this.expanded = false;
            this.visible = false;
        },
        expand() {
            this.expanded = true;
        },
    };
}
