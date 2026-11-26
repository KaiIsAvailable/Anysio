import test from 'node:test';
import assert from 'node:assert/strict';
import { createReceiptPreviewHistory } from '../../resources/js/receipt-preview-history.js';

function setup() {
    const listeners = [], pending = [];
    const baseState = { ticket: 'one', scroll: 120 };
    const entries = [
        { url: 'https://example.test/dashboard', state: null },
        { url: 'https://example.test/chat?ticket=one', state: baseState },
    ];
    let index = 1, open = false, routeChanges = 0, backCalls = 0, preview;
    const browser = {
        location: { href: entries[index].url },
        addEventListener(type, callback, options = {}) { listeners.push({ type, callback, capture: !!options.capture }); },
        removeEventListener(type, callback, options = {}) {
            const position = listeners.findIndex(item => item.type === type && item.callback === callback && item.capture === !!options.capture);
            if (position >= 0) listeners.splice(position, 1);
        },
        history: {
            get state() { return entries[index].state; },
            pushState(state, _title, url) { entries.splice(index + 1); entries.push({ state, url }); index++; browser.location.href = url; },
            replaceState(state, _title, url) { entries[index] = { state, url }; browser.location.href = url; },
            back() { backCalls++; this.go(-1); },
            go(amount) {
                pending.push(() => {
                    const next = index + amount;
                    if (next < 0 || next >= entries.length) return;
                    index = next;
                    browser.location.href = entries[index].url;
                    let stopped = false;
                    const event = { state: entries[index].state, stopImmediatePropagation() { stopped = true; } };
                    for (const listener of [...listeners].sort((left, right) => Number(right.capture) - Number(left.capture))) {
                        if (stopped) break;
                        if (listener.type === 'popstate') listener.callback(event);
                    }
                });
            },
        },
    };
    // The page registers its navigation handler before the teleported modal mounts.
    browser.addEventListener('popstate', () => { routeChanges++; });
    preview = createReceiptPreviewHistory({ browser, setOpen(value) { open = value; preview.update(value); } });
    return {
        browser, baseState, entries, preview,
        change(value) { open = value; preview.update(value); },
        flush() { while (pending.length) pending.shift()(); },
        open: () => open, routes: () => routeChanges, backs: () => backCalls,
    };
}

test('Phone Back closes the preview before page navigation and preserves the conversation state', () => {
    const ui = setup();
    const url = ui.browser.location.href;
    ui.change(true);
    assert.equal(ui.browser.location.href, url);
    assert.equal(ui.browser.history.state.ticket, 'one');
    assert.ok(ui.browser.history.state.anysioReceiptPreview);
    ui.browser.history.back();
    ui.flush();
    assert.equal(ui.open(), false);
    assert.equal(ui.browser.location.href, url);
    assert.deepEqual(ui.browser.history.state, ui.baseState);
    assert.equal(ui.routes(), 0, 'Closing the preview must not refresh chat or discard drafts');
    assert.equal(ui.backs(), 1, 'Reactive close must not trigger a second Back');
    ui.browser.history.back();
    ui.flush();
    assert.equal(ui.browser.location.href, 'https://example.test/dashboard');
    assert.equal(ui.routes(), 1, 'Normal navigation still works after the preview closes');
});

test('Close button, Escape and backdrop closes consume only the preview history entry', () => {
    const ui = setup();
    for (let repeat = 0; repeat < 3; repeat++) {
        ui.change(true);
        ui.change(true); // Opening another attachment while open must not add another entry.
        assert.equal(ui.entries.length, 3);
        ui.change(false);
        ui.change(false);
        assert.equal(ui.backs(), repeat + 1);
        ui.flush();
        assert.equal(ui.open(), false);
        assert.equal(ui.routes(), 0);
        assert.deepEqual(ui.browser.history.state, ui.baseState);
    }
});

test('Forward restores the same preview without adding more entries', () => {
    const ui = setup();
    ui.change(true);
    ui.browser.history.back();
    ui.flush();
    ui.browser.history.go(1);
    ui.flush();
    assert.equal(ui.open(), true);
    assert.equal(ui.entries.length, 3);
    assert.equal(ui.routes(), 0);
    ui.browser.history.back();
    ui.flush();
    assert.equal(ui.open(), false);
    assert.equal(ui.routes(), 0);
});

test('Reopening during a pending close keeps Back bound to the new preview', () => {
    const ui = setup();
    ui.change(true);
    ui.change(false);
    ui.change(true);
    ui.flush();
    assert.equal(ui.open(), true);
    assert.equal(ui.entries.length, 3);
    ui.browser.history.back();
    ui.flush();
    assert.equal(ui.open(), false);
    assert.equal(ui.routes(), 0);
});

test('Skipping past the conversation closes the preview and allows genuine page navigation', () => {
    const ui = setup();
    ui.change(true);
    ui.browser.history.go(-2);
    ui.flush();
    assert.equal(ui.open(), false);
    assert.equal(ui.routes(), 1);
    assert.equal(ui.browser.location.href, 'https://example.test/dashboard');
});

test('Destroying a modal removes its listener and does not navigate the user away', () => {
    const ui = setup();
    ui.change(true);
    const url = ui.browser.location.href;
    ui.preview.destroy();
    assert.equal(ui.browser.location.href, url);
    assert.deepEqual(ui.browser.history.state, ui.baseState);
    assert.equal(ui.backs(), 0);
    ui.browser.history.back();
    ui.flush();
    assert.equal(ui.routes(), 1);
});
