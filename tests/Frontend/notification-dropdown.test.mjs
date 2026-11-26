import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import test from 'node:test';
import assert from 'node:assert/strict';

function setup({ fail = false, deferred = false, arriveAfterBulk = false, mixedTickets = false } = {}) {
    const calls = [], navigations = [], events = [];
    let finish, readAll = false;
    const context = { URL, encodeURIComponent,
        window: { location: { href: 'https://anysio.local/admin/maintenance', origin: 'https://anysio.local', assign: url => navigations.push(url) },
            dispatchEvent: event => events.push(event) },
        CustomEvent: class { constructor(type, options) { this.type = type; this.detail = options.detail; } },
        fetch: async (url, options) => {
            calls.push({ url, options });
            if (deferred && options.method === 'PATCH') await new Promise(resolve => { finish = resolve; });
            if (!fail && url === '/notifications/read-all') readAll = true;
            return { ok: !fail, json: async () => url === '/notifications'
                ? (readAll ? [{ ...item, is_read: true }, ...(mixedTickets ? [ticket] : []), ...(arriveAfterBulk ? [{ id: 'new', is_read: false, data: {} }] : [])] : [])
                : { success: true } };
        },
    };
    const source = readFileSync('resources/js/notification-dropdown.js', 'utf8').replace('export function', 'function');
    vm.runInNewContext(source + '\nthis.create = notificationDropdown;', context);
    const state = context.create({ indexUrl: '/notifications', readUrl: '/notifications/__id__/read', readAllUrl: '/notifications/read-all', csrf: 'csrf' });
    const item = { id: 'notice', is_read: false, data: { url: '/admin/maintenance?ticket=one' } };
    const ticket = { id: 'ticket-notice', type: 'ticket_reply', is_read: false, data: { url: '/admin/maintenance?ticket=one' } };
    state.notifications = mixedTickets ? [item, ticket] : [item];
    return { state, item, calls, navigations, events, finish: () => finish() };
}

test('the tick marks read and updates the badge without navigation or reloading', async () => {
    const { state, item, calls, navigations, events } = setup();
    assert.equal(await state.markAsRead(item), true);
    assert.equal(item.is_read, true);
    assert.equal(calls.length, 1);
    assert.equal(calls[0].options.method, 'PATCH');
    assert.equal(events[0].detail.count, 0);
    assert.deepEqual(navigations, []);
    assert.equal(state.pending[item.id], undefined);
});

test('clicking the notification opens its same-site page after marking read', async () => {
    const { state, item, navigations } = setup();
    await state.openNotification(item);
    assert.deepEqual(navigations, ['https://anysio.local/admin/maintenance?ticket=one']);
});

test('an already read notification opens without another update request', async () => {
    const { state, item, calls, navigations } = setup();
    item.is_read = true;
    await state.openNotification(item);
    assert.equal(calls.length, 0);
    assert.equal(navigations.length, 1);
});

test('a failed read does not navigate, change the count, or leave the tick locked', async () => {
    const { state, item, navigations } = setup({ fail: true });
    await state.openNotification(item);
    assert.equal(item.is_read, false);
    assert.equal(state.pending[item.id], undefined);
    assert.match(state.error, /Unable to mark/);
    assert.equal(navigations.length, 0);
});

test('repeated tick clicks issue only one pending request', async () => {
    const { state, item, calls, finish } = setup({ deferred: true });
    const pending = state.markAsRead(item);
    assert.equal(await state.markAsRead(item), false);
    assert.equal(calls.length, 1);
    finish();
    await pending;
    assert.equal(item.is_read, true);
});

test('missing, stale external, and executable URLs never navigate', async () => {
    for (const url of [null, '', 'https://old-host.test/admin/maintenance', '//other.test/', 'javascript:alert(1)']) {
        const { state, item, calls, navigations } = setup();
        item.data.url = url;
        await state.openNotification(item);
        assert.equal(calls.length, 0);
        assert.equal(navigations.length, 0);
        assert.match(state.error, /no available page/);
    }
});

test('dropdown markup keeps the mark-read button outside the navigation link', () => {
    const source = readFileSync('resources/views/components/ui/notification-dropdown.blade.php', 'utf8');
    assert.match(source, /@click\.prevent="openNotification\(item\)"/);
    assert.match(source, /@click\.stop\.prevent="markAsRead\(item\)"/);
    const tick = source.indexOf('aria-label="Mark notification as read"');
    assert.ok(source.lastIndexOf('</a>', tick) > source.lastIndexOf('<a ', tick));
});

test('read all refreshes saved read states and clears the badge without navigating', async () => {
    const { state, calls, navigations, events } = setup();
    assert.equal(await state.markAllAsRead(), true);
    assert.deepEqual(calls.map(call => call.url), ['/notifications/read-all', '/notifications']);
    assert.equal(calls[0].options.method, 'PATCH');
    assert.equal(state.notifications[0].is_read, true);
    assert.equal(events.at(-1).detail.count, 0);
    assert.equal(state.readAllBusy, false);
    assert.equal(navigations.length, 0);
});

test('messages arriving after read all remain unread after refresh', async () => {
    const { state, events } = setup({ arriveAfterBulk: true });
    await state.markAllAsRead();
    assert.equal(state.notifications[1].is_read, false);
    assert.equal(events.at(-1).detail.count, 1);
});

test('failed read all keeps unread state and releases loading for retry', async () => {
    const { state, item } = setup({ fail: true });
    assert.equal(await state.markAllAsRead(), false);
    assert.equal(item.is_read, false);
    assert.equal(state.readAllBusy, false);
    assert.match(state.error, /Unable to mark all/);
});

test('read all blocks duplicate requests and individual updates while pending', async () => {
    const { state, item, calls, finish } = setup({ deferred: true });
    const pending = state.markAllAsRead();
    assert.equal(await state.markAllAsRead(), false);
    assert.equal(await state.markAsRead(item), false);
    assert.equal(calls.length, 1);
    finish();
    await pending;
    assert.equal(state.readAllBusy, false);
});

test('customer service alerts open the conversation without marking the alert read', async () => {
    for (const type of ['ticket_received', 'ticket_reply']) {
        const { state, item, calls, navigations } = setup();
        item.type = type;
        assert.equal(state.canMarkAsRead(item), false);
        assert.equal(await state.markAsRead(item), false);
        await state.openNotification(item);
        assert.equal(item.is_read, false);
        assert.equal(calls.length, 0);
        assert.equal(navigations.length, 1);
    }
});

test('read all preserves customer service alerts and their badge count', async () => {
    const { state, events } = setup({ mixedTickets: true });
    await state.markAllAsRead();
    assert.equal(state.notifications[0].is_read, true);
    assert.equal(state.notifications[1].is_read, false);
    assert.equal(events.at(-1).detail.count, 1);
});

test('read all does nothing when only customer service alerts are unread', async () => {
    const { state, item, calls } = setup();
    item.type = 'ticket_reply';
    assert.equal(await state.markAllAsRead(), false);
    assert.equal(item.is_read, false);
    assert.equal(calls.length, 0);
});
