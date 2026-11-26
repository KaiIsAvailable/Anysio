import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import assert from 'node:assert/strict';
import test from 'node:test';

const source = readFileSync('public/pwa/navigation.js', 'utf8');

function setup({ standalone = true, ios = false, readyState = 'complete', displayMode = 'standalone' } = {}) {
    const events = {}, eventOptions = {}, navigationEvents = {}, timers = new Map(), elements = [];
    let nextTimer = 0;
    const window = {
        matchMedia: query => ({ matches: standalone && query === `(display-mode: ${displayMode})` }),
        location: new URL('https://anysio.test/dashboard'),
        addEventListener: (name, callback, options) => { events[name] = callback; eventOptions[name] = options; },
        navigation: { addEventListener: (name, callback) => { navigationEvents[name] = callback; } },
    };
    vm.runInNewContext(source, {
        window, navigator: { standalone: ios }, URL, queueMicrotask,
        setTimeout: (callback, delay) => { const id = ++nextTimer; timers.set(id, { callback, delay }); return id; },
        clearTimeout: id => timers.delete(id),
        document: {
            readyState, querySelector: () => null,
            body: { append: element => elements.push(element) },
            createElement: () => ({ dataset: {}, attributes: {}, setAttribute(name, value) { this.attributes[name] = value; } }),
        },
    });
    const flushNavigation = () => {
        for (const [id, timer] of [...timers]) {
            if (timer.delay === 0) { timers.delete(id); timer.callback(); }
        }
    };
    return { events, eventOptions, navigationEvents, timers, elements, indicator: elements[0], flushNavigation };
}

function linkEvent(href = '/profile', attributes = {}, overrides = {}) {
    const link = {
        href: new URL(href, 'https://anysio.test/dashboard').href,
        getAttribute: name => name === 'href' ? href : attributes[name] ?? null,
        hasAttribute: name => Object.hasOwn(attributes, name),
    };
    return { button: 0, target: { closest: () => link }, ...overrides };
}

function formEvent({ attributes = {}, submitter = {}, method = 'post' } = {}) {
    return {
        target: {
            action: 'https://anysio.test/profile', method,
            getAttribute: name => attributes[name] ?? null,
            hasAttribute: name => Object.hasOwn(attributes, name),
        },
        submitter: { getAttribute: name => submitter[name] ?? null },
    };
}

test('loading indicator is limited to installed apps, including iOS standalone mode', () => {
    assert.equal(setup({ standalone: false }).elements.length, 0);
    assert.equal(setup({ standalone: false, ios: true }).elements.length, 1);
    assert.equal(setup({ displayMode: 'minimal-ui' }).elements.length, 1);
    assert.equal(setup({ displayMode: 'fullscreen' }).elements.length, 1);
});

test('indicator uses only the SVG visually and retains an accessible label', () => {
    const { indicator } = setup();
    assert.match(indicator.innerHTML, /^<svg /);
    assert.doesNotMatch(indicator.innerHTML, /Loading/);
    assert.equal(indicator.attributes['aria-label'], 'Loading');
});

test('navigation handlers capture taps before dropdowns can stop propagation', () => {
    const state = setup();
    assert.equal(state.eventOptions.click.capture, true);
    assert.equal(state.eventOptions.submit.capture, true);
});

test('initial page loading shows feedback until load completes', () => {
    const state = setup({ readyState: 'interactive' });
    assert.equal(state.indicator.hidden, false);
    state.events.load();
    assert.equal(state.indicator.hidden, true);
});

test('internal link navigation shows feedback and history restoration clears it', async () => {
    const state = setup();
    state.events.click(linkEvent());
    state.flushNavigation();
    assert.equal(state.indicator.hidden, false);
    state.events.pagehide();
    assert.equal(state.indicator.hidden, true);
    state.events.pageshow();
    assert.equal(state.indicator.hidden, true);
    assert.equal(state.timers.size, 0);
});

test('popups, anchors, downloads, external URLs and modified clicks do not start loading', async () => {
    const state = setup();
    for (const event of [
        linkEvent('#'), linkEvent('#details'), linkEvent('/dashboard#details'),
        linkEvent('/report', { download: '' }), linkEvent('/profile', { target: '_blank' }),
        linkEvent('/profile', { 'data-no-app-loading': '' }),
        linkEvent('https://external.test/'), linkEvent('mailto:user@example.test'),
        linkEvent('/profile', {}, { defaultPrevented: true }),
        linkEvent('/profile', {}, { ctrlKey: true }), linkEvent('/profile', {}, { button: 1 }),
    ]) {
        state.events.click(event);
        state.flushNavigation();
        assert.equal(state.indicator.hidden, true);
    }
});

test('native form submission shows loading; AJAX and new-window submissions do not', async () => {
    const state = setup();
    for (const event of [
        { ...formEvent(), defaultPrevented: true },
        formEvent({ attributes: { target: '_blank' } }),
        formEvent({ submitter: { formtarget: '_blank' } }),
        formEvent({ submitter: { formaction: 'https://external.test/' } }),
        formEvent({ method: 'dialog' }),
        formEvent({ attributes: { 'data-no-app-loading': '' } }),
    ]) {
        state.events.submit(event);
        state.flushNavigation();
        assert.equal(state.indicator.hidden, true);
    }
    state.events.submit(formEvent());
    state.flushNavigation();
    assert.equal(state.indicator.hidden, false);
});

test('programmatic navigation shows loading and navigation failure clears it', async () => {
    const state = setup();
    state.navigationEvents.navigate({ destination: { url: 'https://anysio.test/profile', sameDocument: false }, downloadRequest: null });
    state.flushNavigation();
    assert.equal(state.indicator.hidden, false);
    state.navigationEvents.navigateerror();
    assert.equal(state.indicator.hidden, true);
});

test('same-document and cancelled Navigation API events are ignored', async () => {
    const state = setup();
    for (const overrides of [{ hashChange: true }, { downloadRequest: 'report.pdf' }, { defaultPrevented: true }]) {
        state.navigationEvents.navigate({ destination: { url: 'https://anysio.test/profile' }, ...overrides });
        state.flushNavigation();
        assert.equal(state.indicator.hidden, true);
    }
});

test('forms with their own button spinner also bypass the Navigation API indicator', () => {
    const state = setup();
    state.navigationEvents.navigate({
        destination: { url: 'https://anysio.test/login', sameDocument: false },
        sourceElement: { closest: selector => selector === '[data-no-app-loading]' ? {} : null },
    });
    state.flushNavigation();
    assert.equal(state.indicator.hidden, true);
});

test('handlers that cancel navigation later in the event do not leave loading feedback', async () => {
    const state = setup();
    for (const [name, event] of [['click', linkEvent()], ['submit', formEvent()]]) {
        state.events[name](event);
        event.defaultPrevented = true;
        state.flushNavigation();
        assert.equal(state.indicator.hidden, true);
    }
});

test('cancelled navigation or unmarked downloads cannot leave a stuck loading indicator', async () => {
    const state = setup();
    state.events.click(linkEvent());
    state.flushNavigation();
    [...state.timers.values()][0].callback();
    assert.equal(state.indicator.hidden, true);
});

test('restoring a page cancels a scheduled indicator before it becomes visible', () => {
    const state = setup();
    state.events.click(linkEvent());
    state.events.pageshow();
    state.flushNavigation();
    assert.equal(state.indicator.hidden, true);
    assert.equal(state.timers.size, 0);
});
