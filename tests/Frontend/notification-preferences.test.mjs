import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = ['advance-payment-notice', 'push-notifications', 'notification-preferences'].map(name =>
    readFileSync(`resources/js/${name}.js`, 'utf8').replace(/^import .*;\r?\n/gm, '').replace('export function', 'function')).join('\n');

function setup({ own = true, existing = false, permission = 'granted', saved = false, failSave = false, failTest = false } = {}) {
    const calls = [], events = [];
    let subscribed = existing;
    const subscription = { toJSON: () => ({ endpoint: 'https://fcm.googleapis.com/device' }),
        unsubscribe: async () => { calls.push('unsubscribe'); subscribed = false; } };
    const options = { isOwnUser: own, initialEnabled: saved, savedEnabled: saved, userId: own ? 'self' : 'selected-user',
        configured: true, publicKey: 'BA', saveUrl: '/settings', testUrl: '/test', storeUrl: '/store', statusUrl: '/status', deleteUrl: '/delete', storageKey: 'notice', loginKey: 'login' };
    const context = { Uint8Array, atob, setTimeout, clearTimeout, document: { querySelector: () => ({ content: 'csrf' }) },
        CustomEvent: class { constructor(type, options) { this.type = type; this.detail = options.detail; } },
        Notification: { permission, requestPermission: async () => { calls.push('permission'); return permission; } },
        navigator: { serviceWorker: { addEventListener() {}, ready: Promise.resolve({ pushManager: {
            getSubscription: async () => subscribed ? subscription : null,
            subscribe: async () => { calls.push('subscribe'); subscribed = true; return subscription; },
        } }) } },
        window: { isSecureContext: true, Notification: {}, PushManager: {}, localStorage: { getItem: () => null, setItem() {} },
            addEventListener() {},
            dispatchEvent: event => events.push(event), axios: {
                patch: async (url, body) => { calls.push({ url, body }); if (failSave) throw new Error('Save failed');
                    return { data: { success: true, enabled: body.notification_preferences.enabled, session_status: { type: 'success', message: 'Saved' } } }; },
                post: async (url, body) => { calls.push({ url, body }); if (failTest) throw { response: { data: { message: 'No registered devices' } } };
                    return { data: { message: 'Test queued for selected user' } }; },
            } },
        fetch: async (url, request) => { calls.push(url); return { ok: true, json: async () => ({ enabled: true }) }; },
    };
    vm.runInNewContext(source + '\nthis.factory = notificationPreferences;', context);
    const state = context.factory(options);
    state.$dispatch = (type, detail) => events.push({ type, detail });
    return { state, calls, events };
}

test('Save stays locked until Enable Edit; enabling requests device permission before saving and prevents duplicates', async () => {
    const { state, calls } = setup();
    await state.init();
    state.notificationsEnabled = true;
    await state.savePreferences();
    assert.equal(calls.length, 0);
    state.editingNotifications = true;
    const pending = state.savePreferences();
    assert.equal(calls[0], 'permission');
    assert.equal(state.savingPreferences, true);
    await state.savePreferences();
    await pending;
    assert.equal(calls.filter(call => call?.url === '/settings').length, 1);
    assert.equal(state.enabled, true);
    assert.equal(state.savedNotificationsEnabled, true);
    assert.equal(state.editingNotifications, false);
    assert.equal(state.savingPreferences, false);
});

test('Denied device permission leaves the saved preference unchanged and unlocks retry', async () => {
    const { state, calls, events } = setup({ permission: 'denied' });
    await state.init();
    state.editingNotifications = true; state.notificationsEnabled = true;
    await state.savePreferences();
    assert.equal(calls.includes('permission'), true);
    assert.equal(calls.some(call => call?.url === '/settings'), false);
    assert.equal(state.savedNotificationsEnabled, false);
    assert.equal(state.editingNotifications, true);
    assert.equal(state.savingPreferences, false);
    assert.match(state.error, /blocked by your browser/);
    assert.equal(events.at(-1).type, 'session-status');
    assert.equal(events.at(-1).detail.type, 'error');
    assert.equal(events.at(-1).detail.message, state.error);
});

test('An enabled user preference does not show this device as enabled before it subscribes', async () => {
    const { state } = setup({ saved: true });
    await state.init();
    assert.equal(state.notificationsEnabled, false);
    assert.equal(state.savedNotificationsEnabled, true);
    state.preferenceChanged({ enabled: true });
    assert.equal(state.notificationsEnabled, true);
    state.preferenceChanged({ enabled: false, disabledByUser: true });
    assert.equal(state.notificationsEnabled, false);
});

test('Disabling saves the personal preference and unsubscribes this device through the shared profile flow', async () => {
    const { state, calls } = setup({ existing: true, saved: true });
    await state.init();
    state.editingNotifications = true; state.notificationsEnabled = false;
    await state.savePreferences();
    assert.equal(calls.includes('/delete'), true);
    assert.equal(calls.includes('unsubscribe'), true);
    assert.equal(state.enabled, false);
    assert.equal(state.savedNotificationsEnabled, false);
    assert.equal(state.notificationStatus, 'Notifications are disabled for your user.');
});

test('Tooltip tracks pending changes and the saved state instead of stale device status', async () => {
    const { state } = setup({ existing: true, saved: true });
    await state.init();
    assert.equal(state.notificationStatus, 'Notifications are enabled on this device.');
    state.editingNotifications = true;
    state.notificationsEnabled = false;
    assert.equal(state.notificationStatus, 'Notifications will be disabled after saving.');
    state.notificationsEnabled = true;
    assert.equal(state.notificationStatus, 'Notifications are enabled on this device.');
    state.notificationsEnabled = false;
    await state.savePreferences();
    state.preferenceChanged({ enabled: true });
    assert.equal(state.notificationStatus, 'Notifications are disabled for your user.');
    state.editingNotifications = true;
    state.notificationsEnabled = true;
    assert.equal(state.notificationStatus, 'Notifications will be enabled after saving.');
});

test('Selected-user tooltip follows that users setting without reporting the admin device status', async () => {
    const { state } = setup({ own: false, saved: true });
    await state.init();
    assert.equal(state.notificationStatus, 'Notifications are enabled for this user.');
    state.editingNotifications = true;
    state.notificationsEnabled = false;
    assert.equal(state.notificationStatus, 'Notifications will be disabled after saving.');
    await state.savePreferences();
    assert.equal(state.notificationStatus, 'Notifications are disabled for your user.');
});

test('Admin edits and tests the selected user without touching their own browser subscription', async () => {
    const { state, calls } = setup({ own: false });
    await state.init();
    state.editingNotifications = true; state.notificationsEnabled = true;
    await state.savePreferences();
    assert.equal(calls.includes('permission'), false);
    assert.equal(calls.includes('subscribe'), false);
    assert.equal(calls[0].body.account_id, 'selected-user');
    const pending = state.sendTestNotification();
    assert.equal(state.testingPreferences, true);
    assert.equal(state.savingPreferences, false);
    await pending;
    assert.equal(calls.at(-1).body.account_id, 'selected-user');
    assert.equal(state.testingPreferences, false);
});

test('Save and test failures retain edits and reset only their own loading flags', async () => {
    const { state } = setup({ own: false, saved: true, failSave: true, failTest: true });
    await state.init();
    state.editingNotifications = true; state.notificationsEnabled = false;
    await state.savePreferences();
    assert.equal(state.savedNotificationsEnabled, true);
    assert.equal(state.editingNotifications, true);
    assert.equal(state.savingPreferences, false);
    assert.equal(state.error, 'Save failed');
    await state.sendTestNotification();
    assert.equal(state.error, 'No registered devices');
    assert.equal(state.testingPreferences, false);
});

test('Own-user tests use the existing device endpoint and need a saved enabled preference', async () => {
    const { state, calls } = setup({ existing: true, saved: true });
    await state.init();
    await state.sendTestNotification();
    assert.equal(calls.includes('/test'), true);
    state.savedNotificationsEnabled = false;
    const count = calls.length;
    await state.sendTestNotification();
    assert.equal(calls.length, count);
});
