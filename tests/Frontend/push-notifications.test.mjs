import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import assert from 'node:assert/strict';
import test from 'node:test';

function setup({ permission = 'granted', secure = true, failSave = false, initialPermission = 'default',
    existing = false, serverEnabled = true, configured = true, loginKey = 'login-one',
    storageKey = 'anysio.push-notice.user-one', storage = new Map() } = {}) {
    const calls = [], order = [], events = [], listeners = {}, badges = [];
    let unsubscribed = false;
    const subscription = {
        toJSON: () => ({ endpoint: 'https://fcm.googleapis.com/device', keys: {} }),
        unsubscribe: async () => { unsubscribed = true; },
    };
    const options = { configured, publicKey: 'BA', storeUrl: '/store', deleteUrl: '/delete', statusUrl: '/status', testUrl: '/test', loginKey, storageKey };
    const context = {
        Uint8Array, atob, setTimeout, clearTimeout, CustomEvent: class { constructor(type, options) { this.type = type; this.detail = options?.detail; } },
        window: { isSecureContext: secure, Notification: {}, PushManager: {}, dispatchEvent: event => events.push(event),
            addEventListener: (type, listener) => { listeners[type] = listener; },
            localStorage: { getItem: key => storage.get(key) ?? null, setItem: (key, value) => storage.set(key, value) } },
        Notification: { permission: initialPermission, requestPermission: async () => { order.push('permission'); return permission; } },
        navigator: { setAppBadge: async count => badges.push(count), clearAppBadge: async () => badges.push(0), serviceWorker: {
            addEventListener() {},
            ready: Promise.resolve({ pushManager: {
                getSubscription: async () => existing ? subscription : null,
                subscribe: async () => { order.push('subscribe'); return subscription; },
            } }),
        } },
        document: { querySelector: () => ({ content: 'csrf' }) },
        fetch: async (url, request) => {
            calls.push({ url, request });
            const failed = failSave && url === '/store';
            return { ok: !failed, json: async () => failed ? { message: 'Save failed' } : {
                enabled: serverEnabled,
                ...(url === '/store' ? { session_status: { type: 'success', message: 'Notifications enabled successfully on this device.' } } : {}),
            } };
        },
    };
    const noticeSource = readFileSync('resources/js/advance-payment-notice.js', 'utf8').replace('export function', 'function');
    const pushSource = readFileSync('resources/js/push-notifications.js', 'utf8').replace(/^import .*;\r?\n/m, '').replace('export function', 'function');
    vm.runInNewContext(noticeSource + '\n' + pushSource + '\nglobalThis.create = pushNotifications;', context);
    return { state: context.create(options), calls, order, events, listeners, badges, wasUnsubscribed: () => unsubscribed };
}

test('the app badge follows the current accounts unread count and clears at zero', async () => {
    const { listeners, badges } = setup();
    await listeners['anysio-notification-count']({ detail: { count: 4 } });
    await listeners['anysio-notification-count']({ detail: { count: 0 } });
    for (const count of [-1, '3', NaN]) await listeners['anysio-notification-count']({ detail: { count } });
    assert.deepEqual(badges, [4, 0]);
});

test('unsupported HTTP devices cannot enable push and receive guidance', async () => {
    const { state, calls } = setup({ secure: false });
    await state.init();
    assert.equal(state.supported, false);
    assert.match(state.status, /trusted HTTPS/);
    assert.equal(calls.length, 0);
});

test('permission is requested from the user action before subscription or network work', async () => {
    const { state, calls, order, events } = setup();
    await state.enable();
    assert.deepEqual(order, ['permission', 'subscribe']);
    assert.equal(state.enabled, true);
    assert.equal(state.busy, false);
    assert.equal(calls[0].request.headers['X-CSRF-TOKEN'], 'csrf');
    assert.equal(calls[0].url, '/store');
    const messages = events.filter(event => event.type === 'session-status');
    assert.equal(messages.length, 1);
    assert.equal(messages[0].detail.type, 'success');
    assert.equal(messages[0].detail.message, 'Notifications enabled successfully on this device.');
});

test('denied permission does not create a subscription or contact the server', async () => {
    const { state, calls, order, events } = setup({ permission: 'denied' });
    await state.enable();
    assert.deepEqual(order, ['permission']);
    assert.equal(state.enabled, false);
    assert.equal(state.busy, false);
    assert.equal(calls.length, 0);
    assert.equal(events.filter(event => event.type === 'session-status').length, 0);
});

test('an unanswered browser prompt shows guidance and can be retried', async () => {
    const { state, calls, order } = setup({ permission: 'default' });
    await state.enable();
    assert.match(state.error, /notification icon beside the address bar/);
    assert.equal(state.enabled, false);
    assert.equal(state.busy, false);
    assert.equal(calls.length, 0);
    await state.enable();
    assert.deepEqual(order, ['permission', 'permission']);
});

test('failed registration removes an orphan browser subscription and resets loading', async () => {
    const { state, wasUnsubscribed, events } = setup({ failSave: true });
    await state.enable();
    assert.equal(wasUnsubscribed(), true);
    assert.equal(state.enabled, false);
    assert.equal(state.busy, false);
    assert.equal(state.error, 'Save failed');
    assert.equal(events.filter(event => event.type === 'session-status').length, 0);
});

test('disabled devices show the reminder after checking without requesting browser permission', async () => {
    const { state, order } = setup();
    assert.equal(state.showNotice, false);
    await state.init();
    assert.equal(state.showNotice, true);
    assert.deepEqual(order, []);
    await state.enable();
    assert.equal(state.showNotice, false);
});

test('enabled devices refresh their login binding without another permission prompt', async () => {
    const { state, calls, order, wasUnsubscribed } = setup({ existing: true, initialPermission: 'granted' });
    await state.init();
    assert.equal(state.showNotice, false);
    assert.equal(state.enabled, true);
    assert.deepEqual(calls.map(call => call.url), ['/status', '/store']);
    assert.equal(JSON.parse(calls[1].request.body).silent, true);
    assert.deepEqual(order, []);
    assert.equal(wasUnsubscribed(), false);
});

test('a legacy account switch replaces the endpoint automatically using existing browser permission', async () => {
    const { state, calls, order, wasUnsubscribed } = setup({ existing: true, initialPermission: 'granted', serverEnabled: false });
    await state.init();
    assert.equal(state.showNotice, false);
    assert.equal(state.enabled, true);
    assert.equal(wasUnsubscribed(), true);
    assert.deepEqual(order, ['subscribe']);
    assert.deepEqual(calls.map(call => call.url), ['/status', '/store']);
});

test('a failed automatic switch cleans up its new endpoint and resets loading', async () => {
    const { state, wasUnsubscribed } = setup({ existing: true, initialPermission: 'granted', serverEnabled: false, failSave: true });
    await state.init();
    assert.equal(state.enabled, false);
    assert.equal(state.busy, false);
    assert.equal(state.error, 'Save failed');
    assert.equal(wasUnsubscribed(), true);
});

test('blocked devices show browser-setting guidance without requesting permission automatically', async () => {
    const { state, order } = setup({ initialPermission: 'denied' });
    await state.init();
    assert.equal(state.showNotice, true);
    assert.equal(state.permission, 'denied');
    assert.match(state.status, /blocked/);
    assert.deepEqual(order, []);
});

test('dismissal lasts only for this user and login and follows the existing reminder behavior', async () => {
    const storage = new Map();
    const first = setup({ storage }).state;
    await first.init();
    first.reminder.savePreference(true);
    first.reminder.close();
    assert.equal(first.showNotice, false);
    const same = setup({ storage }).state;
    await same.init();
    assert.equal(same.showNotice, false);
    const next = setup({ storage, loginKey: 'login-two' }).state;
    await next.init();
    assert.equal(next.showNotice, true);
    const other = setup({ storage, storageKey: 'anysio.push-notice.user-two' }).state;
    await other.init();
    assert.equal(other.showNotice, true);
});

test('unsupported and unconfigured devices are not prompted', async () => {
    for (const options of [{ secure: false }, { configured: false }]) {
        const { state } = setup(options);
        await state.init();
        assert.equal(state.showNotice, false);
    }
});

test('explicitly disabling notifications suppresses the reminder for this login', async () => {
    const { state } = setup();
    await state.init();
    state.preferenceChanged({ enabled: false, disabledByUser: true });
    assert.equal(state.showNotice, false);
});
