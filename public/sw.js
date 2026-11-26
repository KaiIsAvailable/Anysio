// Increment when the offline page changes. Never cache account pages or API responses.
const CACHE_PREFIX = `anysio-pwa-${self.registration.scope}-`;
const CACHE_NAME = `${CACHE_PREFIX}v2`;
const OFFLINE_URL = new URL('pwa/offline.html', self.registration.scope).href;

self.addEventListener('push', event => {
    let payload = {};
    try { payload = event.data?.json() || {}; } catch { /* Show a safe fallback for malformed payloads. */ }
    const text = (value, limit, fallback) => typeof value === 'string'
        ? value.replace(/[\u0000-\u001f\u007f]/g, ' ').replace(/\s+/g, ' ').trim().slice(0, limit) || fallback
        : fallback;
    event.waitUntil((async () => {
        await self.registration.showNotification(text(payload.title, 100, 'Anysio'), {
            body: text(payload.body, 240, 'You have a new notification. Open Anysio to view it.'),
            icon: new URL('pwa/icons/icon-192.png', self.registration.scope).href,
            tag: text(payload.tag, 100, 'anysio-notification'),
            renotify: true,
            data: { url: new URL('dashboard', self.registration.scope).href },
        });
        // Badges are separate from notification banners and may be unsupported.
        try {
            if (Number.isSafeInteger(payload.unread_count) && payload.unread_count >= 0) {
                if (payload.unread_count > 0 && self.navigator?.setAppBadge) {
                    await self.navigator.setAppBadge(payload.unread_count);
                } else if (payload.unread_count === 0 && self.navigator?.clearAppBadge) {
                    await self.navigator.clearAppBadge();
                }
            }
        } catch { /* Badge permissions must not prevent notification delivery. */ }
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        windows.filter(client => client.url.startsWith(self.registration.scope))
            .forEach(client => client.postMessage({ type: 'anysio-notification' }));
    })());
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    event.waitUntil((async () => {
        const url = new URL('dashboard', self.registration.scope).href;
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        const existing = windows.find(client => client.url.startsWith(self.registration.scope));
        if (existing) {
            await existing.navigate(url);
            return existing.focus();
        }
        return self.clients.openWindow(url);
    })());
});

self.addEventListener('install', event => {
    event.waitUntil((async () => {
        const cache = await caches.open(CACHE_NAME);
        await cache.add(new Request(OFFLINE_URL, { cache: 'reload', credentials: 'omit' }));
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', event => {
    event.waitUntil((async () => {
        const names = await caches.keys();
        await Promise.all(names.filter(name => name.startsWith(CACHE_PREFIX) && name !== CACHE_NAME)
            .map(name => caches.delete(name)));
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', event => {
    const { request } = event;
    // Leave mutations, JSON, downloads/assets and other origins to the browser.
    if (request.method !== 'GET' || request.mode !== 'navigate'
        || new URL(request.url).origin !== self.location.origin) return;

    event.respondWith((async () => {
        try {
            return await fetch(request);
        } catch {
            const cache = await caches.open(CACHE_NAME);
            return await cache.match(OFFLINE_URL)
                || new Response('Anysio is offline. Reconnect to the internet and try again.', {
                    status: 503,
                    headers: { 'Content-Type': 'text/plain; charset=utf-8' },
                });
        }
    })());
});
