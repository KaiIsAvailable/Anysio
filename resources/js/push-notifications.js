import { advancePaymentNotice } from './advance-payment-notice';

window.addEventListener('anysio-notification-count', async event => {
    const count = event.detail?.count;
    if (!Number.isSafeInteger(count) || count < 0) return;
    try {
        if (count > 0 && navigator.setAppBadge) await navigator.setAppBadge(count);
        else if (count === 0 && navigator.clearAppBadge) await navigator.clearAppBadge();
    } catch { /* The phone controls badge permission and platform support. */ }
});

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', event => {
        if (event.data?.type === 'anysio-notification') {
            window.dispatchEvent(new CustomEvent('anysio-notification'));
        }
    });
}

export function pushNotifications(options) {
    return {
        options, supported: false, enabled: false, busy: false, checked: false,
        permission: 'default', error: '', status: 'Checking notification support…',
        reminder: advancePaymentNotice({ storageKey: options.storageKey, loginKey: options.loginKey }),

        get showNotice() {
            return this.checked && this.supported && options.configured && !this.enabled && this.reminder.visible;
        },

        preferenceChanged(detail) {
            this.enabled = detail.enabled;
            this.status = this.enabled ? 'Notifications are enabled on this device.' : 'Notifications are disabled on this device.';
            if (detail.disabledByUser) {
                this.reminder.persist('hidden');
                this.reminder.visible = false;
            }
        },

        publishPreference(disabledByUser = false) {
            window.dispatchEvent(new CustomEvent('anysio-push-preference', {
                detail: { enabled: this.enabled, disabledByUser },
            }));
        },

        async request(url, method, subscription, extra = {}) {
            const response = await fetch(url, {
                method, credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json', Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ ...subscription.toJSON(), ...extra }),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(data.message || 'Unable to update notifications. Please try again.');
            return data;
        },

        async registration() {
            let timer;
            try {
                return await Promise.race([
                    navigator.serviceWorker.ready,
                    new Promise((_, reject) => {
                        timer = setTimeout(() => reject(new Error('The app is not ready for notifications. Refresh the page and try again.')), 10000);
                    }),
                ]);
            } finally { clearTimeout(timer); }
        },

        async createSubscription(registration) {
            const key = options.publicKey.replace(/-/g, '+').replace(/_/g, '/');
            const bytes = Uint8Array.from(atob(key + '='.repeat((4 - key.length % 4) % 4)), character => character.charCodeAt(0));
            return registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes });
        },

        async init() {
            if (this.busy) return;
            this.checked = false;
            this.error = '';
            this.reminder.init();
            this.supported = window.isSecureContext && 'Notification' in window && 'PushManager' in window && 'serviceWorker' in navigator;
            if (!this.supported) {
                this.status = 'Notifications require a supported browser and trusted HTTPS. On iPhone, open the installed home-screen app.';
                return;
            }
            if (!options.configured) {
                this.status = 'Device notifications have not been configured on the server yet.';
                return;
            }
            this.busy = true;
            let created;
            try {
                this.permission = Notification.permission;
                this.enabled = false;
                const registration = await this.registration();
                let subscription = await registration.pushManager.getSubscription();
                if (subscription && this.permission === 'granted') {
                    if (!(await this.request(options.statusUrl, 'POST', subscription)).enabled) {
                        // Legacy devices or cleared cookies need a fresh endpoint, never an
                        // unauthenticated transfer of another account's existing endpoint.
                        await subscription.unsubscribe();
                        subscription = await this.createSubscription(registration);
                        created = subscription;
                    }
                    // Refresh the encrypted device cookie and bind it to this login.
                    await this.request(options.storeUrl, 'POST', subscription, { silent: true });
                    this.enabled = true;
                }
                this.status = Notification.permission === 'denied'
                    ? 'Notifications are blocked. Allow them in this site’s browser settings, then refresh.'
                    : this.enabled ? 'Notifications are enabled on this device.' : 'Notifications are disabled on this device.';
                this.checked = true;
            } catch (error) {
                if (created) await created.unsubscribe().catch(() => {});
                this.error = error.message;
            }
            finally { this.busy = false; }
        },

        async enable() {
            if (this.busy) return;
            this.busy = true;
            this.error = '';
            let created;
            try {
                // Ask directly from the user's click, before awaiting registration/network work.
                const permission = await Notification.requestPermission();
                this.permission = permission;
                if (permission !== 'granted') {
                    this.status = permission === 'denied'
                        ? 'Notifications are blocked by your browser. Open this site’s browser settings, set Notifications to Allow, then reload and save again.'
                        : 'Notification permission is still needed. If you see a notification icon beside the address bar, open it and choose Allow. Otherwise, click Enable again and choose Allow.';
                    if (permission === 'default') this.error = this.status;
                    return;
                }
                const registration = await this.registration();
                let subscription = await registration.pushManager.getSubscription();
                if (subscription && !(await this.request(options.statusUrl, 'POST', subscription)).enabled) {
                    // Never claim another account's endpoint without this browser's cookie.
                    await subscription.unsubscribe();
                    subscription = null;
                }
                if (!subscription) {
                    subscription = await this.createSubscription(registration);
                    created = subscription;
                }
                const data = await this.request(options.storeUrl, 'POST', subscription);
                this.enabled = true;
                this.status = 'Notifications are enabled on this device.';
                this.publishPreference();
                if (data.session_status) {
                    window.dispatchEvent(new CustomEvent('session-status', { detail: data.session_status }));
                }
            } catch (error) {
                if (created) await created.unsubscribe().catch(() => {});
                this.error = error.message;
            } finally { this.busy = false; }
        },

        async disable() {
            if (this.busy) return;
            this.busy = true;
            this.error = '';
            try {
                const subscription = await (await this.registration()).pushManager.getSubscription();
                if (subscription) {
                    await this.request(options.deleteUrl, 'DELETE', subscription);
                    await subscription.unsubscribe();
                }
                this.enabled = false;
                this.status = 'Notifications are disabled on this device.';
                this.publishPreference(true);
            } catch (error) { this.error = error.message; }
            finally { this.busy = false; }
        },

        async test() {
            if (this.busy) return;
            this.busy = true;
            this.error = '';
            try {
                const subscription = await (await this.registration()).pushManager.getSubscription();
                if (!subscription) throw new Error('Enable notifications first.');
                await this.request(options.testUrl, 'POST', subscription);
                this.status = 'Test notification requested. Check your device’s notification center.';
            } catch (error) { this.error = error.message; }
            finally { this.busy = false; }
        },
    };
}
