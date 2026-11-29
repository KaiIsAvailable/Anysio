import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import assert from 'node:assert/strict';
import test from 'node:test';

const workerSource = readFileSync('public/sw.js', 'utf8');

function offlineRetry({ failReload = false } = {}) {
    const html = readFileSync('public/pwa/offline.html', 'utf8');
    const events = {}, frames = new Map(), timers = new Map();
    let nextId = 0, reloads = 0;
    const button = {
        disabled: false, attributes: { 'aria-busy': 'false' },
        setAttribute(name, value) { this.attributes[name] = value; },
        addEventListener: (name, callback) => { events[name] = callback; },
    };
    const spinner = { hidden: true };
    vm.runInNewContext(html.match(/<script>([\s\S]*?)<\/script>/)[1], {
        document: { getElementById: id => id === 'retry-button' ? button : spinner },
        window: {
            addEventListener: (name, callback) => { events[name] = callback; },
            location: { reload() { reloads++; if (failReload) throw new Error('Cancelled'); } },
        },
        requestAnimationFrame: callback => { const id = ++nextId; frames.set(id, callback); return id; },
        cancelAnimationFrame: id => frames.delete(id),
        setTimeout: callback => { const id = ++nextId; timers.set(id, callback); return id; },
        clearTimeout: id => timers.delete(id),
    });
    const paint = () => {
        for (const [id, callback] of [...frames]) { frames.delete(id); callback(); }
    };
    return { button, spinner, events, frames, timers, paint, reloads: () => reloads };
}

test('offline retry shows a primary-button spinner before reloading and prevents repeat clicks', () => {
    const state = offlineRetry();
    state.events.click();
    state.events.click();
    assert.equal(state.button.disabled, true);
    assert.equal(state.button.attributes['aria-busy'], 'true');
    assert.equal(state.spinner.hidden, false);
    assert.equal(state.reloads(), 0);
    state.paint();
    assert.equal(state.reloads(), 0);
    state.paint();
    assert.equal(state.reloads(), 1);
    state.events.pageshow();
    assert.equal(state.button.disabled, false);
    assert.equal(state.spinner.hidden, true);
    assert.equal(state.button.attributes['aria-busy'], 'false');
});

test('offline retry resets loading if navigation fails or the page is restored', () => {
    const failed = offlineRetry({ failReload: true });
    failed.events.click();
    failed.paint();
    failed.paint();
    assert.equal(failed.button.disabled, false);
    assert.equal(failed.spinner.hidden, true);

    const restored = offlineRetry();
    restored.events.click();
    restored.events.pagehide();
    restored.paint();
    assert.equal(restored.reloads(), 0);
    assert.equal(restored.timers.size, 0);
});

test('manifest launches inside its scope and declares real PNG icons at the required sizes', () => {
    const manifest = JSON.parse(readFileSync('public/manifest.webmanifest', 'utf8'));
    const base = new URL('https://anysio.test/app/manifest.webmanifest');
    const scope = new URL(manifest.scope, base);
    assert.equal(manifest.display, 'standalone');
    assert.equal(new URL(manifest.start_url, base).href, 'https://anysio.test/app/dashboard');
    assert.equal(new URL(manifest.id, base).href, scope.href);
    for (const icon of [...manifest.icons, { src: 'pwa/icons/apple-touch-icon.png', sizes: '180x180' }]) {
        const png = readFileSync(`public/${icon.src}`);
        assert.equal(png.subarray(1, 4).toString(), 'PNG');
        assert.equal(`${png.readUInt32BE(16)}x${png.readUInt32BE(20)}`, icon.sizes);
        assert.ok(new URL(icon.src, base).href.startsWith(scope.href));
    }
});

function worker(fetch = async () => new Response('Online')) {
    const handlers = {}, added = [], removed = [], shown = [], opened = [], windows = [], badges = [];
    const offline = new Response('Offline');
    const scope = 'https://anysio.test/app/';
    const prefix = `anysio-pwa-${scope}-`;
    const cache = {
        add: async request => added.push(request),
        match: async url => url === `${scope}pwa/offline.html` ? offline : undefined,
    };
    const context = {
        URL, Request, Response, fetch,
        caches: {
            open: async () => cache,
            keys: async () => [`${prefix}v1`, `${prefix}v2`, 'other-app-cache'],
            delete: async name => removed.push(name),
        },
        self: {
            navigator: { setAppBadge: async count => badges.push(count), clearAppBadge: async () => badges.push(0) },
            registration: { scope, showNotification: async (...args) => shown.push(args) }, location: { origin: 'https://anysio.test' },
            skipWaiting: async () => {}, clients: { claim: async () => {}, matchAll: async () => windows, openWindow: async url => opened.push(url) },
            addEventListener: (type, callback) => { handlers[type] = callback; },
        },
    };
    vm.runInNewContext(workerSource, context);
    return { handlers, added, removed, offline, prefix, shown, opened, windows, badges, context };
}

test('push displays the server message and updates open app windows without trusting payload URLs', async () => {
    const state = worker();
    const messages = [];
    state.windows.push({ url: 'https://anysio.test/app/profile', postMessage: value => messages.push(value.type) });
    let pending;
    state.handlers.push({ data: { json: () => ({ title: 'Anysio - New invoice', body: 'Invoice INV00159 is ready.', url: 'https://evil.test/' }) }, waitUntil: promise => { pending = promise; } });
    await pending;
    assert.equal(state.shown[0][0], 'Anysio - New invoice');
    assert.equal(state.shown[0][1].body, 'Invoice INV00159 is ready.');
    assert.equal(state.shown[0][1].renotify, true);
    assert.equal(state.shown[0][1].silent, undefined);
    assert.equal(state.shown[0][1].data.url, 'https://anysio.test/app/dashboard');
    assert.deepEqual(messages, ['anysio-notification']);
});

test('background pushes set the unread badge and clear it at zero', async () => {
    const state = worker();
    for (const count of [5, 0, -1, '7']) {
        let pending;
        state.handlers.push({ data: { json: () => ({ unread_count: count, tag: '' }) }, waitUntil: promise => { pending = promise; } });
        await pending;
    }
    assert.deepEqual(state.badges, [5, 0]);
    assert.ok(state.shown.every(([, options]) => options.tag === 'anysio-notification'));
});

test('badge permission failures do not prevent notification delivery or app refresh', async () => {
    const state = worker();
    state.context.self.navigator.setAppBadge = async () => { throw new Error('Not supported'); };
    const messages = [];
    state.windows.push({ url: 'https://anysio.test/app/dashboard', postMessage: value => messages.push(value.type) });
    let pending;
    state.handlers.push({ data: { json: () => ({ unread_count: 2 }) }, waitUntil: promise => { pending = promise; } });
    await pending;
    assert.equal(state.shown.length, 1);
    assert.deepEqual(messages, ['anysio-notification']);
});

test('push bounds notification text and uses safe fallbacks for malformed payloads', async () => {
    for (const payload of [{ title: {}, body: 123 }, { title: ' ', body: null }, null]) {
        const state = worker();
        let pending;
        state.handlers.push({ data: { json: () => payload }, waitUntil: promise => { pending = promise; } });
        await pending;
        assert.equal(state.shown[0][0], 'Anysio');
        assert.equal(state.shown[0][1].body, 'You have a new notification. Open Anysio to view it.');
    }
    const state = worker();
    let pending;
    state.handlers.push({ data: { json: () => ({ title: '\u0000' + 't'.repeat(150), body: '\n' + 'b'.repeat(500) }) }, waitUntil: promise => { pending = promise; } });
    await pending;
    assert.equal(state.shown[0][0].length, 100);
    assert.equal(state.shown[0][1].body.length, 240);
});

test('notification clicks open only the app dashboard and ignore payload URLs', async () => {
    const state = worker();
    let pending, closed = false;
    state.handlers.notificationclick({ notification: { data: { url: 'https://evil.test/' }, close: () => { closed = true; } }, waitUntil: promise => { pending = promise; } });
    await pending;
    assert.equal(closed, true);
    assert.deepEqual(state.opened, ['https://anysio.test/app/dashboard']);
});

function navigate(handlers, overrides = {}) {
    let response;
    handlers.fetch({
        request: { method: 'GET', mode: 'navigate', url: 'https://anysio.test/app/dashboard', ...overrides },
        respondWith: promise => { response = promise; },
    });
    return response;
}

test('only the public offline page is precached, without credentials, relative to the app scope', async () => {
    const { handlers, added } = worker();
    let pending;
    handlers.install({ waitUntil: promise => { pending = promise; } });
    await pending;
    assert.equal(added.length, 1);
    assert.equal(added[0].url, 'https://anysio.test/app/pwa/offline.html');
    assert.equal(added[0].credentials, 'omit');
    assert.equal(added[0].cache, 'reload');
});

test('activation removes only obsolete Anysio caches for this scope', async () => {
    const { handlers, removed, prefix } = worker();
    let pending;
    handlers.activate({ waitUntil: promise => { pending = promise; } });
    await pending;
    assert.deepEqual(removed, [`${prefix}v1`]);
});

test('mutations, API calls, assets and other origins bypass the worker', () => {
    const { handlers } = worker();
    for (const request of [
        { method: 'POST' }, { method: 'PATCH' }, { method: 'DELETE' },
        { mode: 'cors' }, { mode: 'same-origin' }, { url: 'https://other.test/' },
    ]) assert.equal(navigate(handlers, request), undefined);
});

test('online authenticated pages are returned from the network and never added to the cache', async () => {
    const { handlers, added } = worker(async () => new Response('Private account data'));
    assert.equal(await (await navigate(handlers)).text(), 'Private account data');
    assert.equal(added.length, 0);
});

test('network failures show the public offline page', async () => {
    const { handlers, offline } = worker(async () => { throw new TypeError('Offline'); });
    assert.equal(await navigate(handlers), offline);
});

test('server errors remain visible instead of being replaced by the offline page', async () => {
    const { handlers } = worker(async () => new Response('Server unavailable', { status: 503 }));
    assert.equal((await navigate(handlers)).status, 503);
});

function install({ secure = true, ios = false, standalone = false, storage = new Map(), blockedStorage = false, promptOnly = false } = {}) {
    const events = {}, buttonEvents = {}, registrations = [];
    const states = [];
    const button = {
        disabled: false, setAttribute() {},
        addEventListener: (name, handler) => { buttonEvents[name] = handler; },
    };
    const prompt = {}, instructions = {};
    const panel = {
        hidden: true,
        dataset: { promptOnly: String(promptOnly) },
        querySelector: selector => ({
            '[data-pwa-install-button]': button,
            '[data-pwa-prompt]': prompt,
            '[data-pwa-instructions]': instructions,
        })[selector],
    };
    const navigator = {
        userAgent: ios ? 'iPhone' : 'Android', standalone,
        serviceWorker: { register: async (...args) => registrations.push(args) },
    };
    vm.runInNewContext(readFileSync('public/pwa/install.js', 'utf8'), {
        console: { warn() {} }, navigator,
        CustomEvent: class { constructor(type, options) { this.type = type; this.detail = options.detail; } },
        document: {
            currentScript: { dataset: { serviceWorker: 'https://anysio.test/app/sw.js' } },
            querySelectorAll: () => [panel],
        },
        window: {
            navigator, isSecureContext: secure,
            localStorage: {
                getItem(key) { if (blockedStorage) throw new Error('Blocked'); return storage.get(key); },
                setItem(key, value) { if (blockedStorage) throw new Error('Blocked'); storage.set(key, value); },
                removeItem(key) { if (blockedStorage) throw new Error('Blocked'); storage.delete(key); },
            },
            dispatchEvent: event => states.push(event.detail),
            matchMedia: () => ({ matches: standalone, addEventListener() {} }),
            addEventListener: (name, handler) => { events[name] = handler; },
        },
    });
    return { events, buttonEvents, registrations, button, panel, prompt, instructions, states, storage };
}

test('insecure sites do not register a service worker or offer installation', () => {
    const state = install({ secure: false });
    assert.equal(state.panel.hidden, true);
    assert.equal(state.events.load, undefined);
});

test('iPhones receive manual installation instructions; installed apps hide the controls', () => {
    assert.match(install({ ios: true }).instructions.textContent, /Safari.*Share.*Add to Home Screen/);
    assert.equal(install({ standalone: true }).panel.hidden, true);
});

test('installation registers the same-origin worker and resets loading after a failed prompt', async () => {
    const state = install();
    state.events.load();
    assert.equal(state.registrations[0][0], 'https://anysio.test/app/sw.js');
    let prevented = false;
    state.events.beforeinstallprompt({
        preventDefault: () => { prevented = true; },
        prompt: async () => { throw new Error('Unavailable'); },
    });
    assert.equal(prevented, true);
    assert.equal(state.prompt.hidden, false);
    const pending = state.buttonEvents.click();
    assert.equal(state.button.disabled, true);
    assert.equal(state.states.at(-1).pending, true);
    await pending;
    assert.equal(state.button.disabled, false);
    assert.equal(state.states.at(-1).pending, false);
    assert.equal(state.prompt.hidden, true);
});

test('installation acceptance hides controls when appinstalled fires', async () => {
    const state = install();
    state.events.beforeinstallprompt({
        preventDefault() {}, prompt: async () => {},
        userChoice: Promise.resolve({ outcome: 'accepted' }),
    });
    await state.buttonEvents.click();
    state.events.appinstalled();
    assert.equal(state.panel.hidden, true);
});

test('successful installation stays hidden after reload and an available prompt clears stale installation state', () => {
    const state = install();
    state.events.appinstalled();
    const reloaded = install({ storage: state.storage });
    assert.equal(reloaded.panel.hidden, true);
    reloaded.events.beforeinstallprompt({ preventDefault() {} });
    assert.equal(reloaded.panel.hidden, false);
    assert.equal(reloaded.prompt.hidden, false);
    assert.equal(state.storage.size, 0);
});

test('standalone launches remember installation and blocked storage never breaks the installer', () => {
    const state = install({ standalone: true });
    assert.equal(install({ storage: state.storage }).panel.hidden, true);
    const blocked = install({ blockedStorage: true });
    assert.equal(blocked.panel.hidden, false);
    blocked.events.appinstalled();
    assert.equal(blocked.panel.hidden, true);
});

test('dismissing the browser prompt does not mark the app installed', async () => {
    const state = install();
    state.events.beforeinstallprompt({
        preventDefault() {}, prompt: async () => {},
        userChoice: Promise.resolve({ outcome: 'dismissed' }),
    });
    await state.buttonEvents.click();
    assert.equal(state.panel.hidden, false);
    assert.equal(state.button.disabled, false);
    assert.equal(state.storage.size, 0);
});

test('dashboard notice waits for browser install availability and hides after installation', () => {
    const state = install({ promptOnly: true });
    assert.equal(state.panel.hidden, true);
    state.events.beforeinstallprompt({ preventDefault() {} });
    assert.equal(state.panel.hidden, false);
    state.events.appinstalled();
    assert.equal(state.panel.hidden, true);
    assert.equal(install({ promptOnly: true, ios: true }).panel.hidden, false);
});
