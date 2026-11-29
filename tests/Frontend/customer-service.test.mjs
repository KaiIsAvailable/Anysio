import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const preparationSource = readFileSync(new URL('../../resources/js/prepare-ticket-attachments.js', import.meta.url), 'utf8').replace("import { compressPhoto } from './photo-compression.js';", readFileSync(new URL('../../resources/js/photo-compression.js', import.meta.url), 'utf8').replace('export async function ', 'async function ')).replace('export function ', 'function ');
const source = readFileSync(new URL('../../resources/js/customer-service.js', import.meta.url), 'utf8')
    .replace("import { prepareTicketAttachments } from './prepare-ticket-attachments';", preparationSource)
    .replace('chats.set(root, api);', 'chats.set(root, api); root.testApi = api;')
    .replace("import { createPdfThumbnails } from './ticket-pdf-thumbnails';", 'const createPdfThumbnails = () => ({ scan() {}, reset() {}, destroy() {} });');
class Element {
    constructor(tag = 'div') {
        this.tagName = tag.toUpperCase();
        this.children = [];
        this.listeners = {};
        this.dataset = {};
        this.value = '';
        this.textContent = '';
        this.hidden = false;
        this.open = false;
        this.controls = [];
        this.fields = [];
        this.style = { setProperty(name, value) { this[name] = value; } };
        this.scrollHeight = 44;
        this.classList = { toggle() {} };
    }
    set innerHTML(value) { this.html = value; if (this.onHTML) this.onHTML(value); }
    get innerHTML() { return this.html; }
    querySelector(selector) { return ['[data-read-receipt]', '[data-chat-attachment-grid]', '[data-chat-attachment-preview]', '[data-message-actions]', '[data-message-action]', '[data-message-quote]'].includes(selector) ? this.querySelectorAll(selector)[0] || null : this.children[0] || null; }
    contains(target) { return this === target || this.children.some(child => child.contains(target)); }
    focus() { this.focused = true; }
    click() { this.clicked = true; }
    requestSubmit() { return this.fire('submit'); }
    dispatchEvent(event) { this.lastEvent = event; if (event.type === 'form-loading') this.loading = event.detail; }
    setAttribute(name, value) { this[name] = value; }
    getAttribute(name) { return this[name] ?? null; }
    getBoundingClientRect() { return this.bounds || { top: 0, height: 40 }; }
    addEventListener(event, callback, options = {}) {
        (this.listeners[event] ??= []).push(callback);
        options.signal?.addEventListener('abort', () => { this.listeners[event] = this.listeners[event].filter((item) => item !== callback); });
    }
    async fire(event, extra = {}) {
        for (const callback of this.listeners[event] ?? []) await callback({ target: this, currentTarget: this, preventDefault() {}, ...extra });
    }
    remove() { if (this.parentElement) this.parentElement.children = this.parentElement.children.filter(child => child !== this); this.parentElement = null; }
    append(...children) { children.forEach(child => { child.remove(); child.parentElement = this; this.children.push(child); }); }
    insertBefore(child, anchor) { child.remove(); child.parentElement = this; this.children.splice(this.children.indexOf(anchor), 0, child); }
    replaceChildren(...children) { this.children = children; this.textContent = ''; }
    closest(selector) {
        if (selector === 'article') return this.tagName === 'ARTICLE' ? this : this.parentElement?.closest(selector) || null;
        if (/^\[data-[\w-]+\]$/.test(selector)) {
            const key = selector.slice(6, -1).replace(/-([a-z])/g, (_, letter) => letter.toUpperCase());
            return this.dataset[key] !== undefined ? this : this.parentElement?.closest(selector) || null;
        }
        if (selector === '[data-chat-attachment-preview]') return this.dataset.chatAttachmentPreview !== undefined ? this : this.parentElement?.closest(selector) || null;
        if (selector === '[data-back-to-list]' && this.dataset.backToList !== undefined) return this;
        return selector === 'a' && this.tagName === 'A' ? this : null;
    }
    querySelectorAll(selector) {
        if (selector === 'video') return this.children.flatMap(child => [...(child.tagName === 'VIDEO' ? [child] : []), ...child.querySelectorAll(selector)]);
        const key = { '[data-message-id]': 'messageId', '[data-unread-divider]': 'unreadDivider', '[data-read-receipt]': 'readReceipt', '[data-chat-attachment-grid]': 'chatAttachmentGrid', '[data-chat-attachment-preview]': 'chatAttachmentPreview', '[data-message-actions]': 'messageActions', '[data-message-action]': 'messageAction', '[data-message-quote]': 'messageQuote' }[selector];
        if (key) return this.children.flatMap(child => [...(child.dataset[key] !== undefined ? [child] : []), ...child.querySelectorAll(selector)]);
        if (selector === '[data-message-date]') return this.children.flatMap(child => [...(child.dataset.messageDate ? [child] : []), ...child.querySelectorAll(selector)]);
        return this.controls;
    }
    showModal() { this.open = true; }
    close() { this.open = false; this.fire('close'); }
    reset() { this.fields = this.fields.filter(([name]) => name === '_token'); }
}
class FormDataMock {
    constructor(form) {
        this.values = (form?.fields || []).filter(([name]) => !(form?.controls || []).some(control => control.name === name && control.disabled));
    }
    append(name, value) { this.values.push([name, value]); }
    get(name) { return this.values.find(([key]) => key === name)?.[1] ?? null; }
}
const settle = async () => { for (let i = 0; i < 4; i++) await new Promise(setImmediate); };

test('Subject selection stays committed across switching, failures and replaced search/page lists', async () => {
    for (const manager of [false, true]) {
        for (const mobile of [false, true]) {
            const { node, answers } = setup({ index: true, initial: 'first', manager, mobile });
            const list = node('[data-ticket-list]');
            const replaceList = () => {
                list.controls = ['first', 'middle', 'last'].map((id) => {
                    const link = new Element('a');
                    link.dataset.ticketId = id;
                    return link;
                });
            };
            const assertSelected = (id) => {
                for (const link of list.controls) {
                    assert.equal(link['aria-current'], String(link.dataset.ticketId === id));
                }
            };
            list.onHTML = replaceList;
            replaceList();
            for (const id of ['last', 'first', 'middle']) {
                answers.push({ data: { html: id } });
                await list.fire('click', { target: list.controls.find((link) => link.dataset.ticketId === id) });
                assertSelected(id);
            }
            let release;
            answers.push({ gate: new Promise((resolve) => { release = resolve; }), status: 500, data: {} });
            const failedSwitch = list.fire('click', { target: list.controls[2] });
            assertSelected('middle');
            release();
            await failedSwitch;
            assertSelected('middle');
            node('[data-ticket-search]').fields = [['search', 'leak']];
            answers.push({ data: { html: 'search results' } });
            await node('[data-ticket-search]').fire('submit');
            assertSelected('middle');
            const page = new Element('a');
            page.href = 'http://example.test/admin/tenant/customer-service?search=leak&page=2';
            answers.push({ data: { html: 'page results' } });
            await list.fire('click', { target: page });
            assertSelected('middle');
        }
    }
});

test('List replacement preserves the latest scroll position while keeping the selected subject', async () => {
    const { node, answers } = setup({ index: true, initial: 'first', manager: true });
    const list = node('[data-ticket-list]');
    list.scrollTop = 90;
    list.onHTML = () => {
        list.scrollTop = 0;
        const link = new Element('a');
        link.dataset.ticketId = 'first';
        list.controls = [link];
    };
    let release;
    answers.push({ gate: new Promise(resolve => { release = resolve; }), data: { html: 'updated' } });
    const pending = node('[data-ticket-search]').fire('submit');
    list.scrollTop = 170;
    release();
    await pending;
    assert.equal(list.scrollTop, 170);
    assert.equal(list.controls[0]['aria-current'], 'true');
});

function setup({ manager = false, multipleLeases = false, index = false, dashboard = false, chat = false, role = 'tenant', canSend = true, canAttach = true, closed = false, messages = [], mobile = false, initial = '', now = null } = {}) {
    const nodes = new Map();
    const node = (selector) => {
        if (manager && ['[data-complaint-modal]', '[data-open-complaint]', '[data-creation-reason]'].includes(selector)) return null;
        if (selector === '[data-lease-selection]' && !multipleLeases) return null;
        if (!nodes.has(selector)) nodes.set(selector, new Element());
        return nodes.get(selector);
    };
    const indexRoot = new Element();
    indexRoot.dataset = { indexUrl: 'http://example.test/admin/tenant/customer-service', ticketUrlTemplate: 'http://example.test/ticket/__TICKET__'  };
    indexRoot.dataset.selectedTicket = initial;
    indexRoot.querySelector = node;
    const chatRoot = new Element();
    chatRoot.dataset = {
        currentRole: role,
        canAttach: String(canAttach),
        canSend: String(canSend),
        sendUrl: 'http://example.test/shared/send',
        readUrl: 'http://example.test/shared/read',
        limits: JSON.stringify({ max_files: 10, max_total_kb: 102400, types: { txt: { max_kb: 3072 }, png: { max_kb: 2048 }, mp4: { max_kb: 20480 }, pdf: { max_kb: 3072 } } }),
    };
    chatRoot.querySelector = node;
    const document = new Element();
    document.visibilityState = 'visible';
    document.hasFocus = () => true;
    document.querySelector = () => index ? indexRoot : null;
    const dashboardRoot = new Element();
    dashboardRoot.dataset = { redirectAfterCreate: 'true' };
    dashboardRoot.querySelector = node;
    document.querySelectorAll = (selector) => selector === '[data-complaint-create]' ? (dashboard ? [dashboardRoot] : []) : (chat ? [chatRoot] : index && initial ? [node('[data-conversation-host]').children[0]] : []);
    document.createElement = (tag) => new Element(tag);
    const navigations = [];
    const window = new Element();
    if (mobile && index) {
        const frame = node('[data-chat-viewport]');
        frame.dataset.chatViewport = '';
        frame.append(indexRoot);
        window.visualViewport = Object.assign(new Element(), { height: 760, offsetTop: 0, scale: 1 });
    }
    window.requestAnimationFrame = (callback) => callback();
    window.matchMedia = () => ({ matches: !mobile });
    window.location = { href: indexRoot.dataset.indexUrl, assign(url) { navigations.push(url); this.href = url; } };
    window.confirm = () => true;
    window.history = { state: null, pushState(state, _title, url) { this.state = state; window.location.href = String(url); }, replaceState(state, _title, url) { this.state = state; window.location.href = String(url); } };
    const requests = [];
    const answers = [];
    const revoked = [];
    class TestURL extends URL {
        static createObjectURL() { return 'blob:preview'; }
        static revokeObjectURL(url) { revoked.push(url); }
    }
    const fetch = async (url, options = {}) => {
        requests.push({ url: String(url), ...options });
        const answer = answers.shift();
        assert.ok(answer, 'Every frontend request must have a test response');
        if (answer.gate) await answer.gate;
        if (String(url).includes('/ticket/') && answer.data?.html && !answer.data.ticket) {
            const id = answer.data.html;
            answer.data = { ticket: { id, subject: id, status: 'pending', closed: false, reply_url: '/ticket/' + id + '/reply', show_url: '/ticket/' + id }, messages: [] };
        }
        answer.data?.messages?.forEach((message, i) => { message.id ??= 'fixture-' + i; });
        return { ok: answer.status === undefined || answer.status < 400, status: answer.status ?? 200, json: async () => answer.data };
    };
    const ticket = { id: 'one', subject: 'Leaking tap', status: closed ? 'done' : 'pending', closed, reply_url: '/ignored/reply', show_url: '/ignored/show' };
    if (chat) answers.push({ data: { ticket, messages } });
    node('[data-chat-attachment-menu]').hidden = true;
    node('[data-chat-form]').fields = [['_token', 'csrf-token']];
    if (!manager) node('[data-complaint-modal]').dataset.limits = chatRoot.dataset.limits;
    node('[data-complaint-form]').action = indexRoot.dataset.indexUrl;
    const dynamicChats = [];
    node('[data-conversation-host]').onHTML = (id) => {
        const nodes = new Map();
        const chatNode = (selector) => { if (!nodes.has(selector)) nodes.set(selector, new Element()); return nodes.get(selector); };
        const dynamic = new Element();
        dynamic.dataset = { ...chatRoot.dataset, empty: String(!id), canSend: String(!!id), sendUrl: '/ticket/' + id + '/reply', readUrl: '/ticket/' + id };
        dynamic.querySelector = chatNode;
        chatNode('[data-chat-subject]').textContent = id || 'Customer Service';
        chatNode('[data-chat-form]').controls = [chatNode('[data-chat-draft]'), chatNode('[data-chat-attach]'), chatNode('[data-chat-send]')];
        chatNode('[data-chat-form]').fields = [['_token', 'token']];
        node('[data-conversation-host]').replaceChildren(dynamic);
        dynamicChats.push({ id, node: chatNode, root: dynamic });
    };
    if (index) node('[data-conversation-host]').innerHTML = initial;
    if (initial) window.location.href += '?ticket=' + initial;
    let currentTime = now ? new Date(now).getTime() : Date.now();
    class TestDate extends Date {
        constructor(...args) { super(...(args.length ? args : [currentTime])); }
        static now() { return currentTime; }
    }
    let timerId = 0;
    const timers = new Map();
    const setTimer = (callback, delay = 0) => { const id = ++timerId; timers.set(id, { callback, at: currentTime + delay }); return id; };
    const clock = {
        advanceTo(value) {
            currentTime = new Date(value).getTime();
            for (const [id, timer] of [...timers]) if (timer.at <= currentTime) { timers.delete(id); timer.callback(); }
        },
        async tick(ms) { this.advanceTo(currentTime + ms); await settle(); },
        pending: () => [...timers.values()].map(timer => timer.at - currentTime),
    };
    const resizeObservers = [];
    class ResizeObserverMock {
        constructor(callback) { this.callback = callback; this.targets = []; resizeObservers.push(this); }
        observe(target) { this.targets.push(target); }
        disconnect() { this.targets = []; }
    }
    vm.runInNewContext(source, { document, window, AbortController, CustomEvent, ResizeObserver: ResizeObserverMock, Date: TestDate, setTimeout: setTimer, clearTimeout: id => timers.delete(id), URL: TestURL, FormData: FormDataMock, fetch, console });
    document.fire('DOMContentLoaded');
    return { node, ticket, requests, answers, revoked, navigations, chatRoot, document, window, dynamicChats, clock, resizeObservers };
}

test('Read interactions require visibility and focus, deduplicate, and preserve the visit divider', async () => {
    for (const interaction of ['mouseenter', 'mousemove', 'pointerdown', 'touchstart']) {
        const { node, answers, requests, chatRoot, ticket, document } = setup({ chat: true });
        await settle();
        const incoming = { id: 'incoming', incoming: true, status: 'unread', text: 'Hello' };
        const own = { id: 'own', own: true, incoming: false, status: 'unread', text: 'Mine' };
        chatRoot.testApi.apply({ ticket: { ...ticket, mark_read_url: '/read-receipts' }, messages: [incoming, own] });
        const history = node('[data-chat-messages]');
        const rows = history.children;
        assert.equal(history.querySelectorAll('[data-unread-divider]').length, 1);
        assert.equal(requests.length, 1, 'loading alone never marks read');
        await history.fire('mouseenter', { movementX: 0, movementY: 0 });
        assert.equal(requests.length, 1, 'layout changes under a stationary pointer do not count');
        document.visibilityState = 'hidden';
        await history.fire(interaction);
        assert.equal(requests.length, 1);
        document.visibilityState = 'visible';
        document.hasFocus = () => false;
        await history.fire(interaction);
        assert.equal(requests.length, 1);
        document.hasFocus = () => true;
        let release;
        answers.push({ gate: new Promise(resolve => { release = resolve; }), data: { messages: [{ id: 'incoming', status: 'read' }] } });
        const pending = history.fire(interaction);
        await history.fire(interaction);
        assert.equal(requests.length, 2);
        assert.deepEqual(requests[1].body.values, [['_token', 'csrf-token'], ['message_ids[]', 'incoming']]);
        release();
        await pending;
        await settle();
        assert.equal(history.children, rows, 'receipt updates do not rerender messages or PDFs');
        assert.equal(history.querySelectorAll('[data-unread-divider]').length, 1);
        await history.fire(interaction);
        assert.equal(requests.length, 2, 'already read IDs are not submitted again');
    }
});

test('Reading updates only the subject badge without fetching lists or replacing chat, drafts or previews', async () => {
    for (const manager of [false, true]) {
        const { node, dynamicChats, answers, requests } = setup({ index: true, initial: 'one', manager });
        const chat = dynamicChats[0];
        chat.root.testApi.apply({ ticket: { id: 'one', status: 'pending', show_url: '/one', reply_url: '/send', mark_read_url: '/receipt' }, messages: [{ id: 'incoming', incoming: true, status: 'unread' }] });
        const list = node('[data-ticket-list]');
        const link = new Element('a');
        link.dataset.ticketId = 'one';
        link.setAttribute('aria-current', 'true');
        const badge = new Element();
        badge.textContent = '1';
        link.append(badge);
        list.controls = [link];
        list.scrollTop = 123;
        list.onHTML = () => assert.fail('Reading must not replace the subject list');
        chat.node('[data-chat-draft]').value = 'Keep draft';
        const picker = chat.node('[data-chat-files="document"]');
        picker.files = [{ name: 'keep.pdf', type: 'application/pdf', size: 20 }];
        await picker.fire('change');
        const previews = chat.node('[data-attachment-previews]').children;
        const history = chat.node('[data-chat-messages]');
        const rows = history.children;
        history.scrollTop = 29;
        answers.push({ data: { ticket_id: 'one', unread_count: 0, messages: [{ id: 'incoming', status: 'read' }] } });
        await history.fire('mousemove', { movementX: 1, movementY: 0 });
        assert.equal(requests.length, 1);
        assert.equal(requests[0].url, '/receipt');
        assert.equal(badge.hidden, true);
        assert.equal(badge.textContent, 0);
        assert.equal(list.scrollTop, 123);
        assert.equal(link['aria-current'], 'true');
        assert.equal(history.children, rows);
        assert.equal(history.scrollTop, 29);
        assert.equal(chat.node('[data-chat-draft]').value, 'Keep draft');
        assert.equal(chat.node('[data-attachment-previews]').children, previews);
        assert.equal(node('[data-page-feedback]').textContent, '');
    }
});

test('Subject requests have no loading notice but retain failure feedback and switch protection', async () => {
    const { node, answers } = setup({ index: true, initial: 'one', manager: true });
    const link = new Element('a');
    link.dataset.ticketId = 'two';
    let release;
    answers.push({ gate: new Promise(resolve => { release = resolve; }), status: 500, data: {} });
    const pending = node('[data-ticket-list]').fire('click', { target: link });
    assert.equal(node('[data-page-feedback]').textContent, '');
    assert.equal(node('[data-conversation-feedback]').hidden, true);
    release();
    await pending;
    assert.equal(node('[data-conversation-feedback]').hidden, false);
    assert.match(node('[data-conversation-feedback]').textContent, /Unable to open/);
});

test('Subject click marks only successfully displayed conversations, including repeated clicks', async () => {
    const { node, answers, requests, dynamicChats } = setup({ index: true, initial: 'one', manager: true });
    const link = new Element('a');
    link.dataset.ticketId = 'one';
    const ticket = { id: 'one', subject: 'One', status: 'pending', show_url: '/one', reply_url: '/one/send', mark_read_url: '/one/read' };
    for (const id of ['first', 'second']) {
        answers.push({ data: { ticket, messages: [{ id, incoming: true, status: 'unread', text: id }] } });
        answers.push({ data: { messages: [{ id, status: 'read' }] } });
        await node('[data-ticket-list]').fire('click', { target: link });
        await settle();
        const posted = requests.filter(request => request.method === 'POST').at(-1);
        assert.deepEqual(posted.body.values.filter(([key]) => key === 'message_ids[]'), [['message_ids[]', id]]);
        assert.equal(dynamicChats[0].node('[data-chat-messages]').querySelectorAll('[data-unread-divider]').length, 1);
    }
    const before = requests.filter(request => request.method === 'POST').length;
    answers.push({ status: 500, data: {} });
    await node('[data-ticket-list]').fire('click', { target: link });
    await settle();
    assert.equal(requests.filter(request => request.method === 'POST').length, before);
});

test('Later arrivals need a new interaction; successful sends do not imply reading', async () => {
    const { node, answers, requests, chatRoot, ticket, clock } = setup({ chat: true });
    await settle();
    const active = { ...ticket, mark_read_url: '/read-receipts' };
    const first = { id: 'first', incoming: true, status: 'unread', text: 'First' };
    chatRoot.testApi.apply({ ticket: active, messages: [first] });
    answers.push({ data: { messages: [{ id: 'first', status: 'read' }] } });
    await chatRoot.testApi.confirmRead();
    const later = { id: 'later', incoming: true, status: 'unread', text: 'Arrived during sending' };
    answers.push({ data: { ticket: active, messages: [{ ...first, status: 'read' }, later] } });
    node('[data-chat-draft]').value = 'Reply';
    await node('[data-chat-form]').fire('submit');
    await settle();
    assert.equal(requests.filter(request => request.url === '/read-receipts').length, 1);
    const history = node('[data-chat-messages]');
    assert.equal(history.querySelectorAll('[data-unread-divider]')[0].children[1].textContent, '1 unread messages');
    clock.advanceTo(new Date(Date.now() + 2000));
    answers.push({ data: { messages: [{ id: 'later', status: 'read' }] } });
    await history.fire('mousemove');
    await settle();
    assert.deepEqual(requests.at(-1).body.values.filter(([key]) => key === 'message_ids[]'), [['message_ids[]', 'later']]);
});

test('New messages visible in the focused conversation refresh navigation without pointer movement', async () => {
    const { node, answers, requests, chatRoot, ticket, document, window } = setup({ chat: true });
    await settle();
    const active = { ...ticket, mark_read_url: '/read-receipts' };
    const earlier = { id: 'earlier', incoming: true, status: 'unread', text: 'Earlier' };
    const latest = { id: 'latest', incoming: true, status: 'unread', text: 'Latest' };
    chatRoot.testApi.apply({ ticket: active, messages: [earlier] });
    const history = node('[data-chat-messages]');
    history.clientHeight = 200;
    history.scrollHeight = 600;
    history.scrollTop = 100;
    history.children.find(row => row.dataset.messageId === 'earlier').bounds = { top: -100, height: 40 };
    await chatRoot.testApi.merge({ ticket: active, messages: [latest] });
    assert.equal(requests.filter(request => request.url === '/read-receipts').length, 0, 'scrolled away from latest');
    history.scrollTop = 400;
    document.hasFocus = () => false;
    await history.fire('scroll');
    assert.equal(requests.filter(request => request.url === '/read-receipts').length, 0, 'background window');
    document.hasFocus = () => true;
    answers.push({ data: { messages: [{ id: 'latest', status: 'read' }], unread_count: 1, ticket_id: ticket.id } });
    await chatRoot.testApi.merge({ ticket: active, messages: [] });
    assert.deepEqual(requests.at(-1).body.values.filter(([key]) => key === 'message_ids[]'), [['message_ids[]', 'latest']]);
    assert.equal(window.lastEvent.type, 'service-request-read');
    await chatRoot.testApi.merge({ ticket: active, messages: [] });
    assert.equal(requests.filter(request => request.url === '/read-receipts').length, 1);
});

test('Shared messages already read by a colleague acknowledge this viewer once after interaction', async () => {
    const { node, answers, requests, chatRoot, ticket } = setup({ chat: true });
    await settle();
    chatRoot.testApi.apply({ ticket: { ...ticket, mark_read_url: '/read-receipts' }, messages: [
        { id: 'shared', incoming: true, status: 'read', text: 'Read by a colleague' },
        { id: 'own', own: true, incoming: false, status: 'read', text: 'Mine' },
    ] });
    assert.equal(requests.length, 1, 'loading alone does not acknowledge notifications');
    answers.push({ data: { messages: [{ id: 'shared', status: 'read' }] } });
    await node('[data-chat-messages]').fire('pointerdown');
    assert.deepEqual(requests.at(-1).body.values.filter(([key]) => key === 'message_ids[]'), [['message_ids[]', 'shared']]);
    await chatRoot.testApi.confirmRead();
    assert.equal(requests.length, 2, 'acknowledged IDs are not resubmitted');
});

test('Read failure retries only after a new interaction and stale receipts cannot change a new ticket', async () => {
    const { node, answers, requests, chatRoot, ticket, clock } = setup({ chat: true });
    await settle();
    const active = { ...ticket, mark_read_url: '/read-receipts' };
    chatRoot.testApi.apply({ ticket: active, messages: [{ id: 'old', incoming: true, status: 'unread' }] });
    answers.push({ status: 500, data: {} });
    await chatRoot.testApi.confirmRead();
    await node('[data-chat-messages]').fire('mousemove');
    assert.equal(requests.length, 2, 'failed requests are throttled');
    clock.advanceTo(new Date(Date.now() + 2000));
    let release;
    answers.push({ gate: new Promise(resolve => { release = resolve; }), data: { messages: [{ id: 'old', status: 'read' }] } });
    const pending = chatRoot.testApi.confirmRead();
    chatRoot.testApi.apply({ ticket: { ...active, id: 'new' }, messages: [{ id: 'new', incoming: true, status: 'unread' }] });
    const rows = node('[data-chat-messages]').children;
    release();
    await pending;
    assert.equal(node('[data-chat-messages]').children, rows);
    assert.equal(node('[data-chat-messages]').querySelectorAll('[data-message-id]')[0].dataset.messageStatus, 'unread');
});

test('Unread and date boundaries share one separator and recalculate only on reentry', async () => {
    const { node, chatRoot, ticket } = setup({ chat: true });
    await settle();
    const message = { id: 'first', incoming: true, status: 'unread', date_key: '2026-10-18', text: 'Hi' };
    chatRoot.testApi.apply({ ticket, messages: [message] });
    const history = node('[data-chat-messages]');
    assert.equal(history.children.length, 2, 'one shared separator and one message');
    assert.equal(history.querySelectorAll('[data-unread-divider]').length, 1);
    assert.equal(history.querySelectorAll('[data-message-date]').length, 1);
    chatRoot.testApi.apply({ ticket, messages: [{ ...message, status: 'read' }] });
    assert.equal(history.querySelectorAll('[data-unread-divider]').length, 0);
    assert.equal(history.querySelectorAll('[data-message-date]').length, 1);
});

test('Large read snapshots are bounded and do not absorb messages from a later response', async () => {
    const { node, answers, requests, chatRoot, ticket } = setup({ chat: true });
    await settle();
    const messages = Array.from({ length: 501 }, (_, i) => ({ id: String(i), incoming: true, status: 'unread', text: 'Hi' }));
    chatRoot.testApi.apply({ ticket: { ...ticket, mark_read_url: '/receipt' }, messages });
    answers.push({ data: { messages: messages.slice(0, 500).map(m => ({ id: m.id, status: 'read' })) } });
    answers.push({ data: { messages: [{ id: '500', status: 'read' }] } });
    await chatRoot.testApi.confirmRead();
    assert.equal(requests.length, 3);
    assert.equal(requests[1].body.values.filter(([key]) => key === 'message_ids[]').length, 500);
    assert.deepEqual(requests[2].body.values.filter(([key]) => key === 'message_ids[]'), [['message_ids[]', '500']]);
    assert.equal(node('[data-chat-messages]').querySelectorAll('[data-message-id]').filter(row => row.dataset.messageStatus === 'read').length, 501);
});

test('A delayed Subject confirmation keeps its original IDs even if more messages are now displayed', async () => {
    const { chatRoot, ticket, answers, requests } = setup({ chat: true });
    await settle();
    chatRoot.testApi.apply({ ticket: { ...ticket, mark_read_url: '/receipt' }, messages: [
        { id: 'loaded-at-click', incoming: true, status: 'unread' },
        { id: 'arrived-after-click', incoming: true, status: 'unread' },
    ] });
    answers.push({ data: { messages: [{ id: 'loaded-at-click', status: 'read' }] } });
    await chatRoot.testApi.confirmRead(['loaded-at-click']);
    assert.deepEqual(requests.at(-1).body.values.filter(([key]) => key === 'message_ids[]'), [['message_ids[]', 'loaded-at-click']]);
});

test('Subject clicks in a background page do not mark read or schedule a later automatic read', async () => {
    const { node, document, answers, requests } = setup({ index: true, initial: 'one', manager: true });
    document.visibilityState = 'hidden';
    const link = new Element('a');
    link.dataset.ticketId = 'one';
    answers.push({ data: { ticket: { id: 'one', status: 'pending', show_url: '/one', reply_url: '/send', mark_read_url: '/receipt' }, messages: [{ id: 'incoming', incoming: true, status: 'unread' }] } });
    await node('[data-ticket-list]').fire('click', { target: link });
    await settle();
    document.visibilityState = 'visible';
    await document.fire('visibilitychange');
    assert.equal(requests.filter(request => request.method === 'POST').length, 0);
});

test('Own text, attachment and mixed sends restart bottom following on desktop and mobile for both sides', async () => {
    for (const role of ['tenant', 'agentAdmin']) for (const mobile of [false, true]) {
        for (const kind of ['text', 'attachment', 'mixed']) {
            const { node, answers, ticket, resizeObservers } = setup({ chat: true, role, mobile });
            await settle();
            const history = node('[data-chat-messages]');
            await history.fire(mobile ? 'touchmove' : 'wheel', { deltaY: -100 });
            history.scrollTop = 10;
            if (kind !== 'attachment') node('[data-chat-draft]').value = 'New message';
            if (kind !== 'text') {
                const picker = node('[data-chat-files="media"]');
                picker.files = [{ name: 'image.png', type: 'image/png', size: 100 }];
                await picker.fire('change');
            }
            history.scrollHeight = 500;
            answers.push({ data: { ticket, messages: [{ id: 'sent', own: true, text: 'Sent' }] } });
            await node('[data-chat-form]').fire('submit');
            assert.equal(history.scrollTop, 500, `${role}/${mobile}/${kind}`);
            assert.equal(node('[data-chat-draft]').focused, true, 'Successful sends refocus the message field');
            history.scrollHeight = 700;
            await history.fire('load');
            assert.equal(history.scrollTop, 700);
            history.scrollHeight = 800;
            await history.fire('loadedmetadata');
            assert.equal(history.scrollTop, 800);
            history.scrollHeight = 900;
            resizeObservers[0].callback();
            assert.equal(history.scrollTop, 900);
            await history.fire(mobile ? 'touchmove' : 'wheel', { deltaY: -100 });
            history.scrollTop = 200;
            history.scrollHeight = 1100;
            await history.fire('load');
            resizeObservers[0].callback();
            assert.equal(history.scrollTop, 200);
        }
    }
});

test('Failed sends preserve the scroll position, draft, attachments and existing message nodes', async () => {
    for (const status of [403, 422, 500]) {
        const { node, answers, ticket } = setup({ chat: true });
        await settle();
        const history = node('[data-chat-messages]');
        const children = history.children;
        history.scrollTop = 12;
        node('[data-chat-draft]').value = 'Keep';
        const picker = node('[data-chat-files="document"]');
        picker.files = [{ name: 'keep.pdf', type: 'application/pdf', size: 100 }];
        await picker.fire('change');
        answers.push({ status, data: { message: 'Rejected' } });
        if (status === 403) answers.push({ data: { ticket: { ...ticket, closed: true }, messages: [] } });
        await node('[data-chat-form]').fire('submit');
        assert.equal(history.scrollTop, 12);
        assert.equal(history.children, children);
        assert.equal(node('[data-chat-draft]').value, 'Keep');
        assert.equal(node('[data-attachment-previews]').children.length, 1);
        assert.notEqual(node('[data-chat-draft]').focused, true, 'Failed sends do not move focus');
    }
});

test('A send response from a previous conversation cannot scroll, replace or clear the new conversation', async () => {
    for (const status of [200, 500]) {
        const { node, answers, ticket, chatRoot } = setup({ chat: true });
        await settle();
        node('[data-chat-draft]').value = 'Old request';
        let release;
        answers.push({ gate: new Promise(resolve => { release = resolve; }), status, data: { ticket, messages: [] } });
        const pending = node('[data-chat-form]').fire('submit');
        chatRoot.testApi.apply({ ticket: { ...ticket, id: 'new', subject: 'New conversation' }, messages: [] });
        node('[data-chat-draft]').value = 'New draft';
        const history = node('[data-chat-messages]');
        history.scrollTop = 17;
        const children = history.children;
        release();
        await pending;
        assert.equal(history.scrollTop, 17);
        assert.equal(history.children, children);
        assert.equal(node('[data-chat-subject]').textContent, 'New conversation');
        assert.equal(node('[data-chat-draft]').value, 'New draft');
        assert.notEqual(node('[data-chat-draft]').focused, true, 'A previous conversation cannot take focus');
    }
});

test('Delayed media and PDF height follow the bottom only until the user scrolls up', async () => {
    const { node, resizeObservers } = setup({ chat: true });
    await settle();
    const history = node('[data-chat-messages]');
    history.scrollHeight = 500;
    await history.fire('load');
    assert.equal(history.scrollTop, 500);
    history.scrollHeight = 700;
    resizeObservers[0].callback();
    assert.equal(history.scrollTop, 700);
    await history.fire('wheel', { deltaY: -100 });
    history.scrollTop = 200;
    history.scrollHeight = 900;
    await history.fire('loadedmetadata');
    resizeObservers[0].callback();
    assert.equal(history.scrollTop, 200);
    assert.equal(node('[data-chat-status]').textContent, 'PENDING');
});

test('Clicking the current subject reloads messages while retaining the draft and attachments', async () => {
    for (const mobile of [false, true]) {
        const { node, answers, requests, dynamicChats } = setup({ index: true, initial: 'first', mobile });
        const chat = dynamicChats[0].node;
        chat('[data-chat-draft]').value = 'Keep this draft';
        const picker = chat('[data-chat-files="document"]');
        picker.files = [{ name: 'note.txt', size: 10, type: 'text/plain' }];
        await picker.fire('change');
        const link = new Element('a'); link.dataset.ticketId = 'first';
        answers.push({ data: { ticket: { id: 'first', subject: 'Refreshed', status: 'pending', closed: false, reply_url: '/reply', show_url: '/show' }, messages: [] } });
        await node('[data-ticket-list]').fire('click', { target: link });
        assert.equal(requests.length, 1);
        assert.equal(chat('[data-chat-subject]').textContent, 'Refreshed');
        assert.equal(chat('[data-chat-draft]').value, 'Keep this draft');
        assert.equal(chat('[data-attachment-previews]').children.length, 1);
        const history = chat('[data-chat-messages]');
        await history.fire('touchmove');
        history.scrollTop = 5;
        history.scrollHeight = 100;
        await history.fire('load');
        assert.equal(history.scrollTop, 5);
    }
});

test('A successful send refreshes the subject list without losing search, page or selection', async () => {
    const { node, answers, requests, window, dynamicChats } = setup({ index: true, initial: 'first' });
    const page = new Element('a'); page.href = 'http://example.test/admin/tenant/customer-service?search=leak&page=2';
    answers.push({ data: { html: 'page' } });
    await node('[data-ticket-list]').fire('click', { target: page });
    const chat = dynamicChats[0].node;
    chat('[data-chat-draft]').value = 'Reply';
    await chat('[data-chat-draft]').fire('input');
    answers.push({ data: { ticket: { id: 'first', subject: 'First', status: 'pending', closed: false }, messages: [] } }, { data: { html: 'reordered page' } });
    await chat('[data-chat-form]').fire('submit');
    assert.equal(requests.length, 3);
    assert.equal(requests[1].method, 'POST');
    assert.match(requests[2].url, /search=leak/);
    assert.match(requests[2].url, /page=2/);
    assert.match(window.location.href, /ticket=first/);
    assert.equal(node('[data-ticket-list]').innerHTML, 'reordered page');
});

test('Index creates a complaint, refreshes list and selects its conversation without navigation', async () => {
    const { node, requests, answers, navigations } = setup({ index: true });
    await node('[data-open-complaint]').fire('click');
    assert.equal(node('[data-complaint-modal]').open, true);
    node('[data-complaint-form]').fields = [['_token', 'token'], ['subject', 'Leaking tap'], ['details', 'Text']];
    answers.push({ data: { ticket: { id: 'one' }, messages: [] } }, { data: { html: 'one' } }, { data: { html: 'list', creation_reason: null } });
    await node('[data-complaint-form]').fire('submit');
    assert.equal(requests.length, 3);
    assert.deepEqual(requests[0].body.values.map(([name]) => name), ['_token', 'subject', 'details']);
    assert.equal(node('[data-complaint-modal]').open, false);
    assert.equal(node('[data-complaint-form]').loading, false);
    assert.deepEqual(navigations, []);
    assert.equal(node('[data-conversation-host]').children[0].querySelector('[data-chat-subject]').textContent, 'one');
});

test('Dashboard creates through the shared modal and redirects without a ticket table', async () => {
    const { node, requests, answers, navigations } = setup({ dashboard: true });
    await node('[data-open-complaint]').fire('click');
    assert.equal(node('[data-complaint-modal]').open, true);
    await node('[data-cancel-complaint]').fire('click');
    assert.equal(node('[data-complaint-modal]').open, false);
    await node('[data-open-complaint]').fire('click');
    node('[data-complaint-form]').fields = [['_token', 'token'], ['subject', 'Dashboard complaint'], ['details', 'Text']];
    answers.push({ status: 422, data: { errors: { subject: ['Please enter a subject.'] } } });
    await node('[data-complaint-form]').fire('submit');
    assert.equal(node('[data-complaint-modal]').open, true);
    assert.equal(node('[data-create-error]').textContent, 'Please enter a subject.');
    assert.equal(node('[data-complaint-form]').loading, false);
    answers.push({ data: { ticket: { index_url: '/tenant/customer-service?ticket=new' } } });
    await node('[data-complaint-form]').fire('submit');
    assert.equal(requests.length, 2);
    assert.deepEqual(navigations, ['/tenant/customer-service?ticket=new']);
    assert.deepEqual(requests[1].body.values.map(([name]) => name), ['_token', 'subject', 'details']);
});

test('Selecting subjects renders shared chats; a stale response cannot replace a newer selection', async () => {
    const { node, requests, answers, window, dynamicChats } = setup({ index: true });
    const link = (id) => { const link = new Element('a'); link.dataset.ticketId = id; return link; };
    let release;
    const gate = new Promise(resolve => { release = resolve; });
    answers.push({ gate, data: { html: 'old' } }, { data: { html: 'new' } });
    const pending = node('[data-ticket-list]').fire('click', { target: link('old') });
    await node('[data-ticket-list]').fire('click', { target: link('new') });
    release(); await pending;
    assert.equal(node('[data-conversation-host]').children[0].querySelector('[data-chat-subject]').textContent, 'new');
    assert.equal(dynamicChats.length, 1);
    assert.match(window.location.href, /ticket=new/);
    assert.equal(requests.length, 2);
});

test('Chat reads and sends through component endpoints, previews/removes files, and clears successful sends', async () => {
    const history = [
        { id: 'old', sender_type: 'owner', text: 'Earlier response', created_at: '09 Oct 2026 09:00' },
        { id: 'new', own: true, sender_type: 'agentAdmin', text: 'Agent message', created_at: '09 Oct 2026 09:01' },
    ];
    const { node, ticket, requests, answers, revoked, chatRoot } = setup({ chat: true, role: 'agentAdmin', messages: history });
    await settle();
    assert.equal(requests[0].url, chatRoot.dataset.readUrl);
    assert.equal(node('[data-chat-subject]').textContent, 'Leaking tap');
    assert.equal(node('[data-chat-form]').hidden, false);
    assert.equal(node('[data-chat-messages]').children[0].className, 'flex justify-start');
    assert.equal(node('[data-chat-messages]').children[1].className, 'flex justify-end');
    node('[data-chat-files="document"]').files = [{ name: 'image.png', type: 'image/png', size: 100 }, { name: 'note.txt', type: 'text/plain', size: 100 }];
    await node('[data-chat-files="document"]').fire('change');
    assert.equal(node('[data-attachment-previews]').children.length, 2);
    assert.equal(node('[data-attachment-previews]').children[0].children[1].tagName, 'IMG');
    await node('[data-attachment-previews]').children[0].children.at(-1).fire('click');
    assert.equal(node('[data-attachment-previews]').children.length, 1);
    node('[data-chat-draft]').value = 'Direct reply';
    answers.push({ data: { ticket, messages: [...history, { sender_type: 'agentAdmin', text: 'Direct reply' }, { sender_type: 'agentAdmin', extension: 'txt', attachment_url: '/private/file' }] } });
    await node('[data-chat-form]').fire('submit');
    assert.equal(requests[1].url, chatRoot.dataset.sendUrl);
    assert.deepEqual(requests[1].body.values.map(([name]) => name), ['_token', 'items[0][type]', 'items[0][text]', 'items[1][type]', 'items[1][file]']);
    assert.equal(node('[data-chat-messages]').children.length, 4);
    assert.equal(node('[data-chat-draft]').value, '');
    assert.equal(node('[data-attachment-previews]').children.length, 0);
    assert.ok(revoked.includes('blob:preview'));
});

test('Read-only prop remains read-only even if a ticket is open', async () => {
    const { node, requests } = setup({ chat: true, canSend: false });
    await settle();
    assert.equal(node('[data-chat-form]').hidden, true);
    assert.equal(node('[data-chat-closed]').hidden, false);
    await node('[data-chat-form]').fire('submit');
    assert.equal(requests.length, 1);
});

test('Closed tickets hide Send and a rejected send preserves the draft', async () => {
    const closed = setup({ chat: true, closed: true });
    await settle();
    assert.equal(closed.node('[data-chat-form]').hidden, true);
    await closed.node('[data-chat-form]').fire('submit');
    assert.equal(closed.requests.length, 1);
    const { node, answers } = setup({ chat: true });
    await settle();
    node('[data-chat-draft]').value = 'Keep this draft';
    answers.push({ status: 422, data: { errors: { items: ['Validation failed'] } } });
    await node('[data-chat-form]').fire('submit');
    assert.equal(node('[data-chat-draft]').value, 'Keep this draft');
    assert.equal(node('[data-chat-error]').textContent, 'Validation failed');
});

test('Create previews and removes files, preserves them on failure, and locks close and repeat submit while pending', async () => {
    const { node, requests, answers } = setup({ dashboard: true });
    await node('[data-open-complaint]').fire('click');
    node('[data-complaint-form]').fields = [['_token', 'token'], ['subject', 'Complaint'], ['details', 'Text']];
    const picker = node('[data-create-files="media"]');
    picker.files = [{ name: 'image.png', type: 'image/png', size: 100 }, { name: 'other.png', type: 'image/png', size: 100 }, { name: 'third.png', type: 'image/png', size: 100 }];
    await picker.fire('change');
    assert.equal(node('[data-create-previews]').children.length, 3);
    await node('[data-create-previews]').children[0].children.at(-1).fire('click');
    assert.equal(node('[data-create-previews]').children.length, 2);
    let release;
    const gate = new Promise((resolve) => { release = resolve; });
    answers.push({ gate, status: 422, data: { errors: { attachments: ['Manager conflict'] } } });
    const pending = node('[data-complaint-form]').fire('submit');
    assert.equal(node('[data-complaint-form]').loading, true);
    await node('[data-close-complaint]').fire('click');
    await node('[data-cancel-complaint]').fire('click');
    let prevented = false;
    await node('[data-complaint-modal]').fire('cancel', { preventDefault() { prevented = true; } });
    await node('[data-complaint-form]').fire('submit');
    assert.equal(requests.length, 1);
    assert.equal(prevented, true);
    assert.equal(node('[data-complaint-modal]').open, true);
    release();
    await pending;
    assert.equal(node('[data-complaint-modal]').open, true);
    assert.equal(node('[data-create-previews]').children.length, 2);
    assert.equal(node('[data-complaint-form]').fields[2][1], 'Text');
    assert.equal(node('[data-complaint-form]').loading, false);
    assert.deepEqual(requests[0].body.values.map(([name]) => name), ['_token', 'subject', 'details', 'attachments[]', 'attachments[]']);
    await node('[data-close-complaint]').fire('click');
    assert.equal(node('[data-complaint-modal]').open, false);
});

test('Create rejects empty content and oversized selections before requesting', async () => {
    const { node, requests } = setup({ index: true });
    node('[data-complaint-form]').fields = [['subject', 'Complaint']];
    await node('[data-complaint-form]').fire('submit');
    assert.equal(requests.length, 0);
    assert.match(node('[data-create-error]').textContent, /details/);
    const picker = node('[data-create-files="document"]');
    picker.files = [{ name: 'large.txt', size: 10241 * 1024, type: 'text/plain' }];
    await picker.fire('change');
    assert.equal(node('[data-create-previews]').children.length, 0);
    assert.match(node('[data-create-error]').textContent, /maximum/);
});

const fileDrag = (files = []) => {
    const event = { dataTransfer: { types: ['Files'], files, items: files.map(() => ({ kind: 'file' })), dropEffect: 'none' }, prevented: false };
    event.preventDefault = () => { event.prevented = true; };
    return event;
};

test('Dropping files into tenant and management chats appends previews and sends them with the typed message', async () => {
    for (const role of ['tenant', 'agentAdmin', 'ownerAdmin', 'staff']) {
        const { node, chatRoot, ticket, requests, answers } = setup({ chat: true, role });
        await settle();
        const picker = node('[data-chat-files="document"]');
        const picked = { name: 'picked.txt', type: 'text/plain', size: 100 };
        picker.files = [picked];
        await picker.fire('change');
        const draft = node('[data-chat-draft]');
        draft.value = 'Please review these files';
        const files = [
            { name: 'damage.png', type: 'image/png', size: 100 },
            { name: 'report.pdf', type: 'application/pdf', size: 200 },
            { name: 'video.mp4', type: 'video/mp4', size: 300 },
        ];
        const drag = fileDrag(files);
        await chatRoot.fire('dragenter', drag);
        assert.equal(node('[data-chat-dropzone]').hidden, false);
        await chatRoot.fire('dragover', drag);
        assert.equal(drag.dataTransfer.dropEffect, 'copy');
        await chatRoot.fire('drop', drag);
        assert.equal(drag.prevented, true, 'Dropping a file must not open it in the browser');
        assert.equal(node('[data-chat-dropzone]').hidden, true);
        assert.equal(node('[data-attachment-previews]').children.length, 4);
        const remove = node('[data-attachment-previews]').children[1].children.at(-1);
        assert.equal(remove['aria-label'], 'Remove damage.png');
        assert.match(remove.innerHTML, /<svg/);
        assert.match(remove.className, /absolute right-1 top-1/);
        assert.equal(draft.value, 'Please review these files');
        assert.equal(draft.focused, true);
        assert.equal(requests.length, 1, 'Dropping files only queues them');
        answers.push({ data: { ticket, messages: [] } });
        await node('[data-chat-form]').fire('submit');
        const body = requests.at(-1).body;
        assert.equal(body.get('items[0][text]'), 'Please review these files');
        [picked, ...files].forEach((file, index) => assert.equal(body.get(`items[${index + 1}][file]`), file));
        assert.equal(node('[data-attachment-previews]').children.length, 0);
    }
});

test('Dropped files share picker limits and validation while preserving the existing caption and attachments', async () => {
    const { node, chatRoot, requests } = setup({ chat: true });
    await settle();
    const existing = { name: 'existing.png', type: 'image/png', size: 100 };
    await chatRoot.fire('drop', fileDrag([existing]));
    node('[data-chat-draft]').value = 'Keep this caption';
    const invalid = [
        [{ name: 'unsafe.exe', type: 'application/octet-stream', size: 100 }],
        [{ name: 'large.png', type: 'image/png', size: 2 * 1024 * 1024 + 1 }],
        Array.from({ length: 10 }, (_, index) => ({ name: `${index}.txt`, type: 'text/plain', size: 100 })),
        Array.from({ length: 6 }, (_, index) => ({ name: `${index}.mp4`, type: 'video/mp4', size: 20 * 1024 * 1024 })),
    ];
    for (const files of invalid) {
        await chatRoot.fire('drop', fileDrag(files));
        assert.ok(node('[data-chat-error]').textContent);
        assert.equal(node('[data-attachment-previews]').children.length, 1);
        assert.equal(node('[data-chat-draft]').value, 'Keep this caption');
    }
    const folder = fileDrag([]);
    folder.dataTransfer.items = [{ kind: 'file', webkitGetAsEntry: () => ({ isDirectory: true }) }];
    await chatRoot.fire('drop', folder);
    assert.match(node('[data-chat-error]').textContent, /Folders cannot be attached/);
    assert.equal(requests.length, 1);
    assert.equal(node('[data-attachment-previews]').children.length, 1);
    await node('[data-attachment-previews]').children[0].children.at(-1).fire('click');
    assert.equal(node('[data-attachment-previews]').children.length, 0);
});

test('Read-only, closed, empty, suspended and sending chats cannot accept dropped files', async () => {
    for (const state of ['read-only', 'closed', 'no-attachments', 'empty', 'suspended', 'sending']) {
        const { node, chatRoot, requests, answers, ticket } = setup({ chat: true, canSend: state !== 'read-only', canAttach: state !== 'no-attachments', closed: state === 'closed' });
        await settle();
        if (state === 'empty') chatRoot.testApi.clear();
        if (state === 'suspended') chatRoot.testApi.setSuspended(true);
        let release, pending;
        if (state === 'sending') {
            node('[data-chat-draft]').value = 'Sending';
            answers.push({ gate: new Promise(resolve => { release = resolve; }), data: { ticket, messages: [] } });
            pending = node('[data-chat-form]').fire('submit');
        }
        const before = requests.length;
        const event = fileDrag([{ name: 'image.png', type: 'image/png', size: 100 }]);
        await chatRoot.fire('dragenter', event);
        await chatRoot.fire('dragover', event);
        assert.equal(event.dataTransfer.dropEffect, 'none', state);
        assert.equal(node('[data-chat-dropzone]').hidden, true, state);
        await chatRoot.fire('drop', event);
        assert.equal(event.prevented, true);
        assert.equal(node('[data-attachment-previews]').children.length, 0, state);
        assert.equal(requests.length, before, state);
        if (release) { release(); await pending; }
    }
});

test('File drop indicators survive nested drag events and reset on exit, cancellation or conversation changes', async () => {
    const { node, chatRoot, document, window, ticket } = setup({ chat: true });
    await settle();
    const overlay = node('[data-chat-dropzone]');
    const event = fileDrag();
    await chatRoot.fire('dragenter', event);
    await chatRoot.fire('dragenter', event);
    await chatRoot.fire('dragleave');
    assert.equal(overlay.hidden, false);
    await chatRoot.fire('dragleave');
    assert.equal(overlay.hidden, true);
    for (const [target, type, detail] of [[document, 'keydown', { key: 'Escape' }], [window, 'blur', {}], [window, 'dragend', {}], [document, 'drop', {}]]) {
        await chatRoot.fire('dragenter', event);
        assert.equal(overlay.hidden, false);
        await target.fire(type, detail);
        assert.equal(overlay.hidden, true);
    }
    await chatRoot.fire('dragenter', event);
    chatRoot.testApi.setSuspended(true);
    assert.equal(overlay.hidden, true);
    chatRoot.testApi.setSuspended(false);
    await chatRoot.fire('dragenter', event);
    chatRoot.testApi.merge({ ticket: { ...ticket, closed: true, can_send: false }, messages: [], receipts: [] });
    assert.equal(overlay.hidden, true);
    chatRoot.testApi.apply({ ticket: { ...ticket, can_send: true }, messages: [] });
    let prevented = false;
    const text = { dataTransfer: { types: ['text/plain'], files: [], items: [{ kind: 'string' }] }, preventDefault() { prevented = true; } };
    await chatRoot.fire('dragover', text);
    await chatRoot.fire('drop', text);
    assert.equal(prevented, false, 'Text dragging must retain normal text-field behavior');
    assert.equal(overlay.hidden, true);
});

test('Chat menu closes on selection, outside click and Escape; file selections append across categories', async () => {
    const { node, document } = setup({ chat: true });
    await settle();
    const menu = node('[data-chat-attachment-menu]');
    const button = node('[data-chat-attach]');
    await button.fire('click');
    assert.equal(menu.hidden, false);
    await node('[data-chat-pick="document"]').fire('click');
    assert.equal(menu.hidden, true);
    assert.equal(node('[data-chat-files="document"]').clicked, true);
    for (const kind of ['document', 'media', 'camera']) {
        const picker = node('[data-chat-files="' + kind + '"]');
        picker.files = [{ name: kind + '.png', type: 'image/png', size: 100 }];
        await picker.fire('change');
    }
    assert.equal(node('[data-attachment-previews]').children.length, 3);
    assert.equal(node('[data-chat-send]').disabled, false);
    await button.fire('click');
    await document.fire('pointerdown', { target: new Element() });
    assert.equal(menu.hidden, true);
    await button.fire('click');
    await document.fire('keydown', { key: 'Escape' });
    assert.equal(menu.hidden, true);
    assert.equal(button.focused, true);
    while (node('[data-attachment-previews]').children.length) await node('[data-attachment-previews]').children[0].children.at(-1).fire('click');
    assert.equal(node('[data-chat-send]').disabled, true);
});

test('Desktop Enter sends, Shift+Enter and IME do not send; mobile Enter stays a newline', async () => {
    const { node, ticket, requests, answers } = setup({ chat: true });
    await settle();
    const draft = node('[data-chat-draft]');
    draft.value = '????';
    draft.scrollHeight = 250;
    await draft.fire('input');
    assert.equal(draft.style.height, '160px');
    await draft.fire('compositionstart');
    await draft.fire('keydown', { key: 'Enter' });
    await draft.fire('compositionend');
    await draft.fire('keydown', { key: 'Enter', isComposing: true });
    await draft.fire('keydown', { key: 'Enter', keyCode: 229 });
    await draft.fire('keydown', { key: 'Enter', shiftKey: true });
    assert.equal(requests.length, 1);
    answers.push({ data: { ticket, messages: [] } });
    await draft.fire('keydown', { key: 'Enter' });
    await settle();
    assert.equal(requests.length, 2);
    assert.equal(draft.value, '');
    assert.equal(node('[data-chat-send]').disabled, true);
    const mobile = setup({ chat: true, mobile: true });
    await settle();
    mobile.node('[data-chat-draft]').value = 'Mobile';
    await mobile.node('[data-chat-draft]').fire('input');
    let prevented = false;
    await mobile.node('[data-chat-draft]').fire('keydown', { key: 'Enter', preventDefault() { prevented = true; } });
    assert.equal(prevented, false);
    assert.equal(mobile.requests.length, 1);
});

test('Chat loading prevents duplicate requests and preserves text and attachments after failure', async () => {
    const { node, answers, requests } = setup({ chat: true });
    await settle();
    const draft = node('[data-chat-draft]');
    draft.value = 'Keep text';
    const picker = node('[data-chat-files="document"]');
    picker.files = [{ name: 'note.txt', type: 'text/plain', size: 100 }];
    await picker.fire('change');
    let release;
    const gate = new Promise(resolve => { release = resolve; });
    answers.push({ gate, status: 422, data: { message: 'Upload failed' } });
    const pending = node('[data-chat-form]').fire('submit');
    assert.equal(node('[data-chat-send]').disabled, true);
    assert.equal(node('[data-chat-loading]').hidden, false);
    await node('[data-chat-form]').fire('submit');
    assert.equal(requests.length, 2);
    release();
    await pending;
    assert.equal(draft.value, 'Keep text');
    assert.equal(node('[data-attachment-previews]').children.length, 1);
    assert.equal(node('[data-chat-loading]').hidden, true);
    assert.equal(node('[data-chat-send]').disabled, false);
    assert.equal(node('[data-chat-error]').textContent, 'Upload failed');
});

test('Typing sends a throttled session-protected signal without draft content and only displays the opposite side', async () => {
    const { node, ticket, answers, requests, chatRoot, clock } = setup({ chat: true });
    await settle();
    const conversation = { ...ticket, typing_url: '/typing' };
    chatRoot.testApi.apply({ ticket: conversation, messages: [] });
    const draft = node('[data-chat-draft]');
    const indicator = node('[data-chat-typing]');
    assert.equal(indicator.hidden, true);
    draft.value = 'Private draft';
    answers.push({ status: 204, data: {} });
    await draft.fire('input');
    await draft.fire('input');
    const signals = requests.filter(request => request.url === '/typing');
    assert.equal(signals.length, 1);
    assert.deepEqual(signals[0].body.values, [['_token', 'csrf-token']]);
    assert.equal(indicator.hidden, true);
    chatRoot.testApi.merge({ ticket: conversation, messages: [], opposite_typing: true });
    assert.equal(indicator.hidden, false);
    await clock.tick(4500);
    assert.equal(indicator.hidden, true);
    chatRoot.testApi.merge({ ticket: conversation, messages: [], opposite_typing: true });
    chatRoot.testApi.merge({ ticket: { ...conversation, closed: true, can_send: false }, messages: [], opposite_typing: true });
    assert.equal(indicator.hidden, true);
    await draft.fire('input');
    assert.equal(requests.filter(request => request.url === '/typing').length, 1);
});

test('A session rejection tells the sender to copy their draft before refreshing', async () => {
    const { node, answers } = setup({ chat: true });
    await settle();
    const draft = node('[data-chat-draft]');
    draft.value = 'Keep this draft';
    answers.push({ status: 419, data: { message: 'CSRF token mismatch.' } });
    await node('[data-chat-form]').fire('submit');

    const [title, guidance] = node('[data-chat-error]').children;
    assert.equal(title.tagName, 'STRONG');
    assert.equal(title.textContent + guidance.textContent, 'Your message wasn’t sent. Copy any unsent text before refreshing the page, then try again.');
    assert.equal(draft.value, 'Keep this draft');
    assert.equal(node('[data-chat-send]').disabled, false);
});

test('Chat file limits reject a new selection without losing queued files, and a server close disables sending', async () => {
    const { node, ticket, answers } = setup({ chat: true });
    await settle();
    const picker = node('[data-chat-files="document"]');
    picker.files = [{ name: 'valid.txt', type: 'text/plain', size: 100 }];
    await picker.fire('change');
    for (const files of [
        [{ name: 'large.txt', type: 'text/plain', size: 10241 * 1024 }],
        [{ name: 'bad.exe', type: 'application/octet-stream', size: 1 }],
        Array.from({ length: 10 }, () => ({ name: 'note.txt', type: 'text/plain', size: 1 })),
    ]) {
        picker.files = files;
        await picker.fire('change');
        assert.equal(node('[data-attachment-previews]').children.length, 1);
        assert.notEqual(node('[data-chat-error]').textContent, '');
    }
    answers.push({ status: 403, data: { message: 'Closed' } }, { data: { ticket: { ...ticket, closed: true }, messages: [] } });
    await node('[data-chat-form]').fire('submit');
    assert.equal(node('[data-chat-form]').hidden, true);
    assert.equal(node('[data-chat-send]').disabled, true);
    assert.equal(node('[data-attachment-previews]').children.length, 1);
});

test('Switch confirmation protects drafts, reuses one listener, and sends only to the active ticket', async () => {
    const { node, answers, requests, window, dynamicChats } = setup({ index: true });
    const link = (id) => { const link = new Element('a'); link.dataset.ticketId = id; return link; };
    answers.push({ data: { html: 'first' } });
    await node('[data-ticket-list]').fire('click', { target: link('first') });
    const first = dynamicChats[0].node;
    first('[data-chat-draft]').value = 'Draft';
    window.confirm = () => false;
    await node('[data-ticket-list]').fire('click', { target: link('second') });
    assert.equal(requests.length, 1);
    assert.equal(first('[data-chat-draft]').value, 'Draft');
    window.confirm = () => true;
    answers.push({ data: { html: 'second' } });
    await node('[data-ticket-list]').fire('click', { target: link('second') });
    const second = dynamicChats[0].node;
    assert.equal(second('[data-chat-draft]').value, '');
    await first('[data-chat-form]').fire('submit');
    assert.equal(requests.length, 2);
    second('[data-chat-draft]').value = 'New message';
    let release;
    const gate = new Promise(resolve => { release = resolve; });
    answers.push({ gate, data: { ticket: { subject: 'second', status: 'pending', closed: false }, messages: [] } });
    const sending = second('[data-chat-form]').fire('submit');
    await node('[data-ticket-list]').fire('click', { target: link('third') });
    assert.equal(requests.length, 3);
    assert.equal(requests[2].url, '/ticket/second/reply');
    await node('[data-conversation-host]').fire('click', { target: Object.assign(new Element('button'), { dataset: { backToList: '' } }) });
    assert.match(window.location.href, /ticket=second/);
    await second('[data-chat-form]').fire('submit');
    assert.equal(requests.length, 3);
    release(); await sending;
    await node('[data-conversation-host]').fire('click', { target: Object.assign(new Element('button'), { dataset: { backToList: '' } }) });
    assert.equal(new URL(window.location.href).searchParams.has('ticket'), false);
});

test('Search and pagination keep the selected conversation; failed loads can retry', async () => {
    const { node, answers, requests, window } = setup({ index: true });
    const link = new Element('a'); link.dataset.ticketId = 'one';
    answers.push({ status: 500, data: { message: 'Failure' } });
    await node('[data-ticket-list]').fire('click', { target: link });
    assert.equal(node('[data-retry-conversation]').hidden, false);
    answers.push({ data: { html: 'one' } });
    await node('[data-retry-conversation]').fire('click');
    await settle();
    node('[data-ticket-search]').fields = [['search', 'leak']];
    answers.push({ data: { html: 'matches' } });
    await node('[data-ticket-search]').fire('submit');
    assert.match(window.location.href, /search=leak/);
    assert.match(window.location.href, /ticket=one/);
    const page = new Element('a'); page.href = 'http://example.test/admin/tenant/customer-service?search=leak&page=2';
    answers.push({ data: { html: 'page 2' } });
    await node('[data-ticket-list]').fire('click', { target: page });
    assert.match(requests.at(-1).url, /page=2/);
    assert.equal(node('[data-conversation-host]').children[0].querySelector('[data-chat-subject]').textContent, 'one');
});

test('Hydrated deep link initializes once; browser history and mobile back protect attachment drafts', async () => {
    const { node, dynamicChats, answers, requests, window } = setup({ index: true, initial: 'first' });
    assert.equal(requests.length, 0);
    const first = dynamicChats[0].node;
    assert.equal(first('[data-chat-form]').listeners.submit.length, 1);
    const picker = first('[data-chat-files="document"]');
    picker.files = [{ name: 'draft.txt', type: 'text/plain', size: 100 }];
    await picker.fire('change');
    window.confirm = () => false;
    await node('[data-conversation-host]').fire('click', { target: Object.assign(new Element('button'), { dataset: { backToList: '' } }) });
    assert.match(window.location.href, /ticket=first/);
    assert.equal(first('[data-attachment-previews]').children.length, 1);
    window.location.href = 'http://example.test/admin/tenant/customer-service?ticket=second';
    await window.fire('popstate');
    assert.match(window.location.href, /ticket=first/);
    window.confirm = () => true;
    window.location.href = 'http://example.test/admin/tenant/customer-service?ticket=second';
    answers.push({ data: { html: 'second' } }, { data: { html: 'list' } });
    await window.fire('popstate');
    assert.equal(node('[data-conversation-host]').children[0].querySelector('[data-chat-subject]').textContent, 'second');
    assert.equal(first('[data-chat-form]').listeners.submit.length, 1);
});

test('Persistent shell stays empty and disabled through the first load, then changes atomically', async () => {
    const { node, answers, requests, dynamicChats } = setup({ index: true });
    const shell = dynamicChats[0].root;
    const chat = dynamicChats[0].node;
    assert.equal(chat('[data-chat-subject]').textContent, 'Customer Service');
    assert.equal(chat('[data-chat-draft]').disabled, true);
    assert.equal(chat('[data-chat-attach]').disabled, true);
    assert.equal(chat('[data-chat-send]').disabled, true);
    let release;
    const gate = new Promise(resolve => { release = resolve; });
    answers.push({ gate, data: { html: 'first' } });
    const link = new Element('a'); link.dataset.ticketId = 'first';
    const pending = node('[data-ticket-list]').fire('click', { target: link });
    assert.equal(node('[data-conversation-host]').children[0], shell);
    assert.equal(chat('[data-chat-subject]').textContent, 'Customer Service');
    assert.equal(node('[data-conversation-feedback]').hidden, true);
    await chat('[data-chat-form]').fire('submit');
    assert.equal(requests.length, 1);
    release(); await pending;
    assert.equal(node('[data-conversation-host]').children[0], shell);
    assert.equal(chat('[data-chat-subject]').textContent, 'first');
    assert.equal(chat('[data-chat-form]').action, '/ticket/first/reply');
    assert.equal(chat('[data-chat-draft]').disabled, false);
    assert.equal(chat('[data-chat-form]').listeners.submit.length, 1);
});

test('A failed switch preserves history, endpoints and drafts; retry commits the newest conversation', async () => {
    const { node, answers, requests, dynamicChats, window } = setup({ index: true });
    const chat = dynamicChats[0].node;
    const shell = dynamicChats[0].root;
    const link = id => Object.assign(new Element('a'), { dataset: { ticketId: id } });
    answers.push({ data: { ticket: { id: 'first', subject: 'First', status: 'pending', closed: false, reply_url: '/first/send', show_url: '/first' }, messages: [{ sender_type: 'tenant', text: 'Original history' }] } });
    await node('[data-ticket-list]').fire('click', { target: link('first') });
    const history = chat('[data-chat-messages]').children[0];
    chat('[data-chat-draft]').value = 'Unsent text';
    const picker = chat('[data-chat-files="document"]');
    picker.files = [{ name: 'draft.txt', type: 'text/plain', size: 100 }];
    await picker.fire('change');
    let release;
    const gate = new Promise(resolve => { release = resolve; });
    answers.push({ gate, status: 403, data: {} });
    const pending = node('[data-ticket-list]').fire('click', { target: link('second') });
    assert.equal(chat('[data-chat-draft]').disabled, true);
    assert.equal(chat('[data-chat-subject]').textContent, 'First');
    assert.equal(chat('[data-chat-messages]').children[0], history);
    assert.equal(chat('[data-chat-form]').action, '/first/send');
    await chat('[data-chat-form]').fire('submit');
    assert.equal(requests.length, 2);
    release(); await pending;
    assert.equal(node('[data-conversation-host]').children[0], shell);
    assert.equal(chat('[data-chat-messages]').children[0], history);
    assert.equal(chat('[data-chat-draft]').value, 'Unsent text');
    assert.equal(chat('[data-attachment-previews]').children.length, 1);
    assert.equal(chat('[data-chat-draft]').disabled, false);
    assert.match(window.location.href, /ticket=first/);
    assert.equal(node('[data-retry-conversation]').hidden, false);
    answers.push({ data: { ticket: { id: 'second', subject: 'Closed second', status: 'closed', closed: true, reply_url: '/second/send', show_url: '/second' }, messages: [] } });
    await node('[data-retry-conversation]').fire('click'); await settle();
    assert.equal(chat('[data-chat-subject]').textContent, 'Closed second');
    assert.equal(chat('[data-chat-form]').action, '/second/send');
    assert.equal(chat('[data-chat-draft]').value, '');
    assert.equal(chat('[data-attachment-previews]').children.length, 0);
    assert.equal(chat('[data-chat-send]').disabled, true);
    answers.push({ data: { html: 'third' } });
    await node('[data-ticket-list]').fire('click', { target: link('third') });
    assert.equal(chat('[data-chat-draft]').disabled, false);
    assert.equal(chat('[data-chat-form]').listeners.submit.length, 1);
});

test('Message day groups use Malaysia dates, update at midnight and do not duplicate on refresh', async () => {
    const messages = [
        { id: '1', sender_type: 'tenant', text: 'Yesterday', sent_at: '2026-10-12T15:59:00Z' },
        { id: '2', sender_type: 'tenant', text: 'Today', sent_at: '2026-10-12T16:00:00Z' },
        { id: '3', sender_type: 'tenant', extension: 'pdf', filename: 'file.pdf', attachment_url: '/private/pdf', sent_at: '2026-10-12T16:01:00Z' },
    ];
    const { node, clock, answers, ticket } = setup({ chat: true, messages, now: '2026-10-13T23:59:59+08:00' });
    await settle();
    const labels = () => node('[data-chat-messages]').querySelectorAll('[data-message-date]').map(el => el.textContent);
    assert.deepEqual(labels(), ['Yesterday', 'Today']);
    clock.advanceTo('2026-10-14T00:00:00.020+08:00');
    assert.deepEqual(labels(), ['12 Oct 2026', 'Yesterday']);
    answers.push({ data: { ticket, messages } });
    node('[data-chat-draft]').value = 'Update';
    await node('[data-chat-form]').fire('submit');
    assert.deepEqual(labels(), ['12 Oct 2026', 'Yesterday']);
    const pdfBubble = node('[data-chat-messages]').children.at(-1).children[0];
    assert.equal(pdfBubble.children[0].children[0].textContent.endsWith('00:01'), true);
    const tile = pdfBubble.querySelector('[data-chat-attachment-grid]').children[0];
    assert.equal(tile.children[0].children[0].href, '/private/pdf');
    assert.equal(tile.children.length, 1, 'PDF cards have no separate download link');
    assert.equal(tile.children[0].children.length, 1, 'PDF preview shows only the clickable thumbnail');
    assert.equal(tile.children[0].children[0].dataset.previewName, 'PDF document', 'The modal hides generated PDF filenames');
});

test('Create and reply enforce the same per-file boundaries with filename feedback', async () => {
    for (const create of [true, false]) {
        const { node } = setup(create ? { dashboard: true } : { chat: true });
        await settle();
        const picker = node(create ? '[data-create-files="document"]' : '[data-chat-files="document"]');
        const previews = node(create ? '[data-create-previews]' : '[data-attachment-previews]');
        const error = node(create ? '[data-create-error]' : '[data-chat-error]');
        for (const [extension, mb] of [['png', 2], ['mp4', 20], ['pdf', 3]]) {
            const count = previews.children.length;
            picker.files = [{ name: 'limit.' + extension, type: 'application/octet-stream', size: mb * 1024 * 1024 }];
            await picker.fire('change');
            assert.equal(previews.children.length, count + 1);
            picker.files = [{ name: 'over.' + extension, type: 'application/octet-stream', size: mb * 1024 * 1024 + 1 }];
            await picker.fire('change');
            assert.equal(previews.children.length, count + 1);
            assert.equal(error.textContent, extension === 'png'
                ? 'over.png: could not prepare this photo. Try a smaller JPEG or PNG.'
                : 'over.' + extension + ': maximum ' + mb + ' MB per file.');
        }
    }
});

test('Lease selection is required, submitted and preserved with all inputs after validation failure', async () => {
    for (const surface of [{ dashboard: true }, { index: true }]) {
        const { node, requests, answers } = setup({ ...surface, multipleLeases: true });
        await node('[data-open-complaint]').fire('click');
        const form = node('[data-complaint-form]');
        form.fields = [['_token', 'token'], ['subject', 'Draft'], ['details', 'Keep details'], ['lease_id', '']];
        await form.fire('submit');
        assert.equal(requests.length, 0);
        assert.equal(node('[data-create-error]').textContent, 'Please select a lease.');
        form.fields.at(-1)[1] = 'chosen-lease';
        const picker = node('[data-create-files="document"]');
        picker.files = [{ name: 'note.txt', type: 'text/plain', size: 12 }];
        await picker.fire('change');
        let release;
        const gate = new Promise(resolve => { release = resolve; });
        answers.push({ gate, status: 422, data: { errors: { lease_id: ['Lease unavailable'] } } });
        const pending = form.fire('submit');
        await form.fire('submit');
        assert.equal(requests.length, 1);
        assert.equal(requests[0].body.get('lease_id'), 'chosen-lease');
        release();
        await pending;
        assert.deepEqual(form.fields, [['_token', 'token'], ['subject', 'Draft'], ['details', 'Keep details'], ['lease_id', 'chosen-lease']]);
        assert.equal(node('[data-create-previews]').children.length, 1);
        assert.equal(node('[data-complaint-modal]').open, true);
        assert.equal(form.loading, false);
    }
});
test('The phone chat frame follows the visible viewport when the keyboard opens and closes', async () => {
    const { node, window } = setup({ index: true, initial: 'one', mobile: true });
    const frame = node('[data-chat-viewport]');
    const viewport = window.visualViewport;
    assert.equal(frame.style['--chat-viewport-height'], '760px');
    viewport.height = 430;
    await viewport.fire('resize');
    assert.equal(frame.style['--chat-viewport-height'], '430px');
    viewport.offsetTop = 45;
    await viewport.fire('scroll');
    assert.equal(frame.style['--chat-viewport-top'], '45px');
    Object.assign(viewport, { height: 760, offsetTop: 0 });
    await viewport.fire('resize');
    assert.equal(frame.style['--chat-viewport-height'], '760px');
    assert.equal(frame.style['--chat-viewport-top'], '0px');
});

test('Maintenance reuses the persistent desktop/mobile shell without a create modal and preserves drafts', async () => {
    for (const mobile of [false, true]) {
        const { node, requests, answers, window } = setup({ index: true, manager: true, mobile });
        const link = new Element('a'); link.dataset.ticketId = 'managed';
        answers.push({ data: { ticket: { id: 'managed', subject: 'Leak', context: 'Tenant · Room A', closed: false, reply_url: '/maintenance/managed/messages', show_url: '/maintenance/managed' },
            messages: [{ id: 'a', sender_type: 'agentAdmin', own: false, text: 'Another agent' }, { id: 'b', sender_type: 'agentAdmin', own: true, text: 'My reply' }] } });
        await node('[data-ticket-list]').fire('click', { target: link });
        const chat = node('[data-conversation-host]').children[0];
        const field = selector => chat.querySelector(selector);
        assert.equal(field('[data-chat-context]').textContent, 'Tenant · Room A');
        assert.equal(field('[data-chat-attach]').hidden, false);
        assert.equal(field('[data-chat-messages]').children[0].className, 'flex justify-start');
        assert.equal(field('[data-chat-messages]').children[1].className, 'flex justify-end');
        field('[data-chat-draft]').value = 'Keep my draft';
        await field('[data-chat-draft]').fire('input');
        window.confirm = () => false;
        const back = new Element('button'); back.dataset.backToList = '';
        await node('[data-conversation-host]').fire('click', { target: back });
        assert.equal(field('[data-chat-draft]').value, 'Keep my draft');
        assert.equal(node('[data-conversation-host]').children[0], chat);
        answers.push({ status: 422, data: { errors: { items: ['Try again'] } } });
        await field('[data-chat-form]').fire('submit');
        assert.equal(requests.at(-1).url, '/maintenance/managed/messages');
        assert.equal(field('[data-chat-draft]').value, 'Keep my draft');
        answers.push({ data: { html: 'filtered list' } });
        await node('[data-ticket-search]').fire('submit');
        assert.equal(node('[data-page-feedback]').textContent, '');
    }
});
test('Maintenance roles reuse attachment previews, removal, batch submission and failure recovery', async () => {
    for (const role of ['agentAdmin', 'ownerAdmin', 'owner']) {
        const { node, ticket, answers, requests } = setup({ chat: true, manager: true, role });
        await settle();
        assert.equal(node('[data-chat-attach]').hidden, false);
        const picker = node('[data-chat-files="document"]');
        picker.files = [{ name: 'proof.txt', type: 'text/plain', size: 100 }, { name: 'remove.txt', type: 'text/plain', size: 100 }];
        await picker.fire('change');
        const previews = node('[data-attachment-previews]');
        assert.equal(previews.children.length, 2);
        await previews.children[1].children.at(-1).fire('click');
        assert.equal(previews.children.length, 1);
        const draft = node('[data-chat-draft]');
        draft.value = 'Manager with attachment';
        let release;
        answers.push({ gate: new Promise(resolve => { release = resolve; }), status: 500, data: { message: 'Storage failed' } });
        const pending = node('[data-chat-form]').fire('submit');
        assert.equal(node('[data-chat-loading]').hidden, false);
        await node('[data-chat-form]').fire('submit');
        assert.equal(requests.length, 2);
        assert.equal(requests[1].body.get('items[0][text]'), 'Manager with attachment');
        assert.equal(requests[1].body.get('items[1][file]').name, 'proof.txt');
        release(); await pending;
        assert.equal(draft.value, 'Manager with attachment');
        assert.equal(previews.children.length, 1);
        assert.equal(node('[data-chat-loading]').hidden, true);
        draft.value = '';
        answers.push({ data: { ticket, messages: [{ own: true, sender_type: role, attachment_url: '/private/proof', extension: 'txt' }] } });
        await node('[data-chat-form]').fire('submit');
        assert.equal(requests[2].body.get('items[0][type]'), 'file');
        assert.equal(requests[2].body.get('items[0][file]').name, 'proof.txt');
        assert.equal(previews.children.length, 0);
    }
});

test('Polling is serialized, backs off, pauses when hidden and resumes immediately without notices', async () => {
    const { clock, answers, requests, document, window, node } = setup({ index: true });
    let release;
    answers.push({ gate: new Promise(resolve => { release = resolve; }), data: { messages: [], cursor: 'one', list_html: null } });
    await clock.tick(1000);
    assert.equal(requests.length, 1);
    await clock.tick(5000);
    assert.equal(requests.length, 1);
    release(); await settle();
    answers.push({ status: 500, data: {} });
    await clock.tick(1000);
    assert.equal(requests.length, 2);
    await clock.tick(1000);
    assert.equal(requests.length, 2);
    answers.push({ status: 503, data: {} });
    await clock.tick(1000);
    assert.equal(requests.length, 3);
    assert.equal(node('[data-page-feedback]').textContent, '');
    assert.ok(clock.pending().includes(4000));
    document.visibilityState = 'hidden'; await document.fire('visibilitychange');
    await clock.tick(30000);
    assert.equal(requests.length, 3);
    answers.push({ data: { messages: [], cursor: 'two', list_html: 'changed subjects' } });
    document.visibilityState = 'visible'; await document.fire('visibilitychange');
    await clock.tick(0);
    assert.equal(requests.length, 4);
    assert.ok(clock.pending().includes(1000));
    await window.fire('pagehide'); await clock.tick(10000);
    assert.equal(requests.length, 4);
});

test('Incremental merge retains nodes, drafts and attachments, deduplicates send overlap and updates receipts', async () => {
    const { node, ticket, chatRoot, answers, requests } = setup({ chat: true, messages: [
        { id: 'a', own: true, text: 'Mine', status: 'unread', sent_at: '2026-11-01T01:00:00Z' },
    ] });
    await settle();
    const history = node('[data-chat-messages]');
    const original = history.querySelectorAll('[data-message-id]')[0];
    history.scrollHeight = 1000; history.clientHeight = 200; history.scrollTop = 150;
    node('[data-chat-draft]').value = 'Keep draft';
    node('[data-chat-draft]').focus();
    const picker = node('[data-chat-files="document"]'); picker.files = [{ name: 'keep.txt', type: 'text/plain', size: 1 }];
    await picker.fire('change');
    const packet = { ticket, cursor: 'next', messages: [{ id: 'b', text: 'Incoming', incoming: true, status: 'unread', sent_at: '2026-11-01T01:00:00Z' }], receipts: [{ id: 'a', status: 'read' }] };
    chatRoot.testApi.merge(packet); chatRoot.testApi.merge(packet);
    assert.equal(history.querySelectorAll('[data-message-id]').length, 2);
    assert.equal(history.querySelectorAll('[data-message-id]')[0], original);
    assert.equal(original.querySelector('[data-read-receipt]').textContent, 'Read');
    assert.equal(history.scrollTop, 150);
    assert.equal(node('[data-chat-draft]').value, 'Keep draft');
    assert.equal(node('[data-chat-draft]').focused, true);
    assert.equal(node('[data-attachment-previews]').children.length, 1);
    assert.equal(requests.length, 1, 'poll arrival never reads');
    answers.push({ data: { ticket, messages: [...packet.messages, { id: 'c', own: true, text: 'Sent', status: 'unread' }] } });
    await node('[data-chat-form]').fire('submit');
    chatRoot.testApi.merge({ ticket, messages: [{ id: 'c', own: true, text: 'Sent', status: 'unread' }], receipts: [] });
    assert.equal(history.querySelectorAll('[data-message-id]').length, 3);
    assert.equal(history.scrollTop, 1000);
    history.scrollTop = 790;
    chatRoot.testApi.merge({ ticket, messages: [{ id: 'd', incoming: true, text: 'Bottom arrival' }], receipts: [] });
    assert.equal(history.scrollTop, 1000);
});

test('A delayed poll cannot update a switched subject or a hidden/departed page', async () => {
    for (const action of ['switch', 'hide', 'leave']) {
        const { node, answers, clock, dynamicChats, document, window } = setup({ index: true, initial: 'first' });
        let release;
        answers.push({ gate: new Promise(resolve => { release = resolve; }), data: { ticket: { subject: 'STALE' }, messages: [{ id: 'stale', text: 'wrong' }], list_html: 'STALE' } });
        await clock.tick(1000);
        if (action === 'switch') {
            const link = new Element('a'); link.dataset.ticketId = 'second';
            answers.push({ data: { html: 'second' } });
            await node('[data-ticket-list]').fire('click', { target: link });
        } else if (action === 'hide') { document.visibilityState = 'hidden'; await document.fire('visibilitychange'); }
        else await window.fire('pagehide');
        release(); await settle();
        assert.notEqual(dynamicChats[0].node('[data-chat-subject]').textContent, 'STALE');
        assert.notEqual(node('[data-ticket-list]').innerHTML, 'STALE');
    }
});

test('Maintenance system notices keep details and evidence inside the chat history', async () => {
    const notice = { id: 'maintenance-complete', sender_type: 'system', sender_label: 'System',
        maintenance_status: 'completed',
        maintenance_status_class: 'bg-emerald-100 text-emerald-800 border border-emerald-200',
        text: 'Maintenance completed\nReference: MNT-1\nIssue: <repair>\nLease: 80-1 - Room\nStatus: Completed\nDescription: Light bulb', incoming: true, status: 'unread',
        maintenance_evidence: [{ filename: '<proof>.png', url: '/private/evidence' }] };
    const { node, chatRoot, ticket } = setup({ chat: true, messages: [notice] });
    await settle();
    const row = node('[data-chat-messages]').querySelectorAll('[data-message-id]')[0];
    assert.equal(row.className, 'flex justify-center');
    const bubble = row.children[0];
    const lines = bubble.children[1].children;
    assert.equal(lines[0].children[0].tagName, 'STRONG');
    assert.equal(lines[0].children[0].textContent, 'Maintenance completed');
    assert.equal(lines[0].children[1].textContent, 'COMPLETED');
    assert.ok(lines[0].children[1].className.includes('bg-emerald-100'));
    assert.equal(lines.length, 5);
    for (const [index, label] of ['Reference:', 'Issue:', 'Lease:', 'Description:'].entries()) {
        assert.equal(lines[index + 1].children[0].tagName, 'STRONG');
        assert.equal(lines[index + 1].children[0].textContent, label);
    }
    assert.equal(lines[2].children[1].textContent, ' <repair>');
    assert.equal(lines[3].children[1].textContent, ' 80-1 - Room');
    const evidence = bubble.children.find(child => child.tagName === 'DETAILS');
    assert.equal(evidence.open, false);
    assert.equal(evidence.children[0].textContent, 'Completion evidence (1)');
    const links = evidence.children[1].children[0].children;
    assert.equal(links[0].href, '/private/evidence');
    assert.equal(links[0].textContent, '<proof>.png');
    assert.equal(links[1].href, '/private/evidence?download=1');
    evidence.open = true;
    chatRoot.testApi.merge({ ticket, messages: [], receipts: [] });
    assert.equal(row.children[0].children.find(child => child.tagName === 'DETAILS'), evidence);
    assert.equal(evidence.open, true);
});

test('Closed and read-only conversations retain CSRF when confirming read without enabling replies', async () => {
    for (const status of ['completed', 'closed', 'pending']) {
        const { node, ticket, chatRoot, answers, requests } = setup({ chat: true, canSend: false });
        await settle();
        const form = node('[data-chat-form]');
        const token = new Element('input');
        token.name = '_token'; token.type = 'hidden'; token.value = 'csrf-token'; token.disabled = false;
        form.controls = [token, node('[data-chat-draft]'), node('[data-chat-send]')];
        chatRoot.testApi.apply({
            ticket: { ...ticket, status, closed: status !== 'pending', can_send: false, mark_read_url: '/read-receipts' },
            messages: [{ id: 'manager', incoming: true, status: 'unread', text: 'Repair completed' }],
        });
        answers.push({ data: { ticket_id: ticket.id, unread_count: 0, messages: [{ id: 'manager', status: 'read' }] } });
        await node('[data-chat-messages]').fire('touchstart');
        assert.equal(requests.at(-1).url, '/read-receipts');
        assert.equal(requests.at(-1).body.get('_token'), 'csrf-token');
        assert.equal(token.disabled, false);
        assert.equal(node('[data-chat-messages]').querySelectorAll('[data-message-id]')[0].dataset.messageStatus, 'read');
        assert.equal(form.hidden, true);
        assert.equal(node('[data-chat-send]').disabled, true);
        const count = requests.length;
        await form.fire('submit');
        assert.equal(requests.length, count);
    }
});

test('Maintenance completion makes an open conversation read-only for every chat role', async () => {
    for (const role of ['tenant', 'staff', 'agentAdmin', 'ownerAdmin', 'owner']) {
        const { node, ticket, chatRoot, requests } = setup({ chat: true, role });
        await settle();
        const before = requests.length;
        chatRoot.testApi.merge({ ticket: { ...ticket, status: 'completed', closed: true, can_send: false, maintenance: [] }, messages: [], receipts: [] });
        assert.equal(node('[data-chat-status]').textContent, 'COMPLETED');
        assert.equal(node('[data-chat-form]').hidden, true);
        assert.equal(node('[data-chat-closed]').hidden, false);
        assert.equal(node('[data-chat-attach]').disabled, true);
        assert.equal(node('[data-create-maintenance]').hidden, true);
        node('[data-chat-draft]').value = 'Must not send';
        await node('[data-chat-form]').fire('submit');
        assert.equal(requests.length, before);
    }
});

test('Text and its image, document and video share one bubble and aggregate read receipts', async () => {
    const parts = [
        { id: 'a', text: 'Please repair this damage' },
        { id: 'b', extension: 'png', attachment_url: '/image' },
        { id: 'c', extension: 'pdf', attachment_url: '/document' },
        { id: 'd', extension: 'mp4', attachment_url: '/video' },
    ].map(part => ({ ...part, own: true, status: 'unread', group_id: 'send-one', sent_at: '2026-11-26T01:00:00Z' }));
    const { node, ticket, chatRoot } = setup({ chat: true, messages: parts });
    await settle();
    const history = node('[data-chat-messages]');
    const rows = () => history.children.filter(child => child.dataset.messageId);
    const group = rows()[0];
    const descendants = element => element.children.flatMap(child => [child, ...descendants(child)]);
    assert.equal(rows().length, 1);
    assert.equal(history.querySelectorAll('[data-message-id]').length, 4);
    assert.equal(group.querySelectorAll('[data-read-receipt]').length, 1);
    assert.ok(descendants(group).some(child => child.textContent === 'Please repair this damage'));
    const video = descendants(group).find(child => child.tagName === 'VIDEO');
    assert.ok(video);
    assert.ok(descendants(group).some(child => child.tagName === 'IMG'));
    assert.ok(descendants(group).some(child => child.dataset.pdfUrl === '/document'));
    const grid = group.querySelector('[data-chat-attachment-grid]');
    assert.equal(grid.children.length, 3);
    assert.ok(grid.children.every(tile => !tile.hidden));
    assert.equal(grid.style['--chat-attachment-columns'], '3');
    const content = group.children[0].children.filter(child => child.className === 'relative mt-2 space-y-2');
    assert.ok(descendants(grid.children[0]).some(child => child.tagName === 'IMG'), 'Attachments appear first');
    assert.equal(content.at(-1).children[0].textContent, 'Please repair this damage', 'The caption appears below the attachments');
    assert.ok(!descendants(group).some(child => child.textContent === 'Download PNG attachment'));
    assert.ok(descendants(group).some(child => child['aria-label'] === 'Open image preview' && child.href === '/image'));
    chatRoot.testApi.merge({ ticket, messages: [], receipts: [{ id: 'a', status: 'read' }] });
    assert.equal(group.querySelector('[data-read-receipt]').textContent, 'Unread');
    chatRoot.testApi.merge({ ticket, messages: [], receipts: ['b', 'c', 'd'].map(id => ({ id, status: 'read' })) });
    assert.equal(group.querySelector('[data-read-receipt]').textContent, 'Read');
    chatRoot.testApi.merge({ ticket, messages: [{ id: 'e', own: true, status: 'unread', text: 'Separate send', group_id: 'send-two', sent_at: '2026-11-26T01:00:00Z' }], receipts: [] });
    assert.equal(rows().length, 2);
    assert.equal(rows()[0], group);
    assert.equal(descendants(group).find(child => child.tagName === 'VIDEO'), video);
    assert.equal(group.querySelector('[data-chat-attachment-grid]'), grid, 'Live updates retain the thumbnail grid');
    chatRoot.testApi.merge({ ticket, messages: [], receipts: [{ id: 'b', status: 'unread' }] });
    assert.equal(group.querySelector('[data-read-receipt]').textContent, 'Read');
});

test('Own text can be edited from the time dropdown while preserving drafts and unrelated media', async () => {
    for (const role of ['tenant', 'staff', 'agentAdmin', 'ownerAdmin', 'owner']) {
        const text = { id: 'text', own: true, sender_type: role, text: 'Original', revision: 0, status: 'read', update_url: '/text/edit', delete_url: '/text/delete' };
        const other = { id: 'other', incoming: true, text: 'Reply', attachment_url: '/image', extension: 'png' };
        const { node, answers, requests, chatRoot, ticket, window } = setup({ chat: true, role, messages: [text, other] });
        await settle();
        const history = node('[data-chat-messages]');
        const unrelated = history.children.find(row => row.dataset.messageId === 'other');
        const menu = history.querySelector('[data-message-actions]');
        assert.equal(menu.parentElement.children[0].tagName, 'P', 'The dropdown sits beside the send time');
        const edit = history.querySelectorAll('[data-message-action]').find(button => button.dataset.messageAction === 'edit');
        assert.equal(history.querySelectorAll('[data-message-actions]').length, 1, 'Incoming messages have no actions');
        node('[data-chat-draft]').value = 'Unsent draft';
        await history.fire('click', { target: edit });
        assert.equal(window.lastEvent.detail, 'ticket-chat-message-action');
        assert.equal(node('[data-message-edit-text]').value, 'Original');
        assert.equal(node('[data-message-edit-text]').focused, true);
        node('[data-message-edit-text]').value = 'Edited caption';
        let release;
        answers.push({ gate: new Promise(resolve => { release = resolve; }), data: { ticket, message_ids: ['text', 'other'], messages: [{ ...text, text: 'Edited caption', revision: 1 }, other] } });
        const requestCount = requests.length;
        const pending = node('[data-message-action-form]').fire('submit');
        assert.equal(chatRoot.testApi.canSync(), false);
        await node('[data-message-action-form]').fire('submit');
        assert.equal(requests.length, requestCount + 1);
        assert.equal(requests.at(-1).body.get('_method'), 'PATCH');
        assert.equal(requests.at(-1).body.get('_token'), 'csrf-token');
        assert.equal(requests.at(-1).body.get('items[0][text]'), 'Edited caption');
        release();
        await pending;
        const editedRow = history.children.find(row => row.dataset.messageId === 'text');
        assert.ok(editedRow.children[0].children.some(child => child.textContent === 'Edited caption'));
        assert.ok(editedRow.children[0].children.some(child => child.textContent === 'Edited'));
        assert.equal(editedRow.querySelector('[data-read-receipt]').textContent, 'Read');
        assert.equal(history.children.find(row => row.dataset.messageId === 'other'), unrelated);
        assert.equal(node('[data-chat-draft]').value, 'Unsent draft');
        assert.equal(node('[data-message-action-form]').loading, false);
    }
});

test('Right-click opens the group menu at the pointer and respects ownership and read-only restrictions', async () => {
    for (const canSend of [true, false]) {
        const messages = [
            { id: 'own', own: true, text: 'My message', update_url: '/edit', delete_url: '/delete', can_reply: true },
            { id: 'incoming', text: 'Their message', can_reply: true },
            { id: 'system', text: 'Maintenance created', sender_type: 'system' },
        ];
        const { node, document, ticket, chatRoot } = setup({ chat: true, canSend, messages });
        await settle();
        const history = node('[data-chat-messages]');
        const own = history.children.find(row => row.dataset.messageId === 'own');
        let prevented = false;
        await history.fire('contextmenu', { target: own.children[0].children[0], clientX: 200, clientY: 150,
            preventDefault() { prevented = true; } });
        assert.equal(prevented, canSend);
        if (!canSend) continue;
        const menu = own.querySelector('[data-message-actions]');
        assert.equal(menu.open, true);
        assert.equal(menu.children[1].style.left, '200px');
        assert.equal(menu.children[1].style.top, '150px');
        assert.deepEqual(menu.querySelectorAll('[data-message-action]').map(button => button.dataset.messageAction), ['reply', 'edit', 'delete']);
        const incoming = history.children.find(row => row.dataset.messageId === 'incoming');
        await history.fire('contextmenu', { target: incoming.children[0], clientX: 100, clientY: 100 });
        assert.equal(menu.open, false);
        assert.deepEqual(incoming.querySelectorAll('[data-message-action]').map(button => button.dataset.messageAction), ['reply']);
        await document.fire('keydown', { key: 'Escape' });
        assert.equal(incoming.querySelector('[data-message-actions]').open, false);
        const system = history.children.find(row => row.dataset.messageId === 'system');
        prevented = false;
        await history.fire('contextmenu', { target: system.children[0], preventDefault() { prevented = true; } });
        assert.equal(prevented, false);
        chatRoot.testApi.merge({ ticket: { ...ticket, closed: true, can_send: false }, messages: [] });
        await history.fire('contextmenu', { target: own.children[0], preventDefault() { prevented = true; } });
        assert.equal(prevented, false);
    }
});

test('One group menu edits its caption and deletes the complete message without affecting other rows', async () => {
    const base = { own: true, sender_type: 'tenant', group_id: 'one-send', status: 'unread', sent_at: '2026-11-26T01:00:00Z' };
    const messages = [
        { ...base, id: 'a', attachment_url: '/image-one', extension: 'png', delete_url: '/a/delete' },
        { ...base, id: 'b', attachment_url: '/image-two', extension: 'png', delete_url: '/b/delete' },
        { ...base, id: 'c', text: 'Caption', update_url: '/c/edit', delete_url: '/c/delete' },
        { id: 'unrelated', text: 'Keep this row', sender_type: 'system', sent_at: '2026-11-26T02:00:00Z' },
    ];
    const { node, chatRoot, ticket, answers, requests } = setup({ chat: true, messages });
    await settle();
    const history = node('[data-chat-messages]');
    const originalOther = history.children.find(row => row.dataset.messageId === 'unrelated');
    assert.equal(history.querySelectorAll('[data-message-actions]').length, 1);
    const actions = history.querySelectorAll('[data-message-action]');
    assert.deepEqual(actions.map(button => button.dataset.messageAction), ['edit', 'delete']);
    assert.ok(actions.every(button => button.dataset.actionMessageId === 'c'));
    const fileButton = actions.find(button => button.dataset.messageAction === 'delete');
    await history.fire('click', { target: fileButton });
    assert.equal(node('[data-message-edit-fields]').hidden, true);
    assert.equal(node('[data-message-action-title]').textContent, 'Delete message?');
    assert.match(node('[data-message-delete-warning]').textContent, /all attachments/);
    answers.push({ data: { ticket, messages: [messages[3]], message_ids: ['unrelated'] } });
    await node('[data-message-action-form]').fire('submit');
    assert.equal(requests.at(-1).body.get('_method'), 'DELETE');
    assert.deepEqual(history.querySelectorAll('[data-message-id]').map(row => row.dataset.messageId), ['unrelated']);
    node('[data-chat-draft]').value = 'Keep draft';
    chatRoot.testApi.merge({ ticket, messages: [], deleted_ids: ['a', 'b', 'c'] });
    assert.equal(history.children.find(row => row.dataset.messageId === 'unrelated'), originalOther);
    assert.equal(node('[data-chat-draft]').value, 'Keep draft');
    assert.equal(history.querySelector('[data-chat-attachment-grid]'), null);
});

test('Live edits update the other side, retain scroll position and closed conversations reject all action clicks', async () => {
    const message = { id: 'a', own: true, sender_type: 'tenant', text: 'Before', update_url: '/edit', delete_url: '/delete' };
    const { node, chatRoot, ticket, requests } = setup({ chat: true, messages: [message] });
    await settle();
    const history = node('[data-chat-messages]');
    await history.fire('wheel', { deltaY: -10 });
    history.scrollTop = 20;
    chatRoot.testApi.merge({ ticket, messages: [{ ...message, text: 'Live edit', revision: 1 }], message_ids: ['a'] });
    assert.equal(history.scrollTop, 20);
    assert.ok(history.children[0].children[0].children.some(child => child.textContent === 'Live edit'));
    const edit = history.querySelectorAll('[data-message-action]').find(button => button.dataset.messageAction === 'edit');
    await history.fire('click', { target: edit });
    chatRoot.testApi.merge({ ticket: { ...ticket, closed: true, can_send: false }, messages: [], message_ids: ['a'] });
    assert.equal(history.querySelector('[data-message-actions]').hidden, true);
    assert.equal(node('[data-chat-form]').hidden, true);
    const count = requests.length;
    await history.fire('click', { target: edit });
    await node('[data-message-action-form]').fire('submit');
    assert.equal(requests.length, count);
});

test('Edit failures retain the editor and stale mutation responses cannot replace another conversation', async () => {
    const message = { id: 'a', own: true, sender_type: 'tenant', text: 'Before', update_url: '/edit', delete_url: '/delete' };
    const { node, chatRoot, ticket, answers } = setup({ chat: true, messages: [message] });
    await settle();
    const history = node('[data-chat-messages]');
    await history.fire('click', { target: history.querySelectorAll('[data-message-action]').find(button => button.dataset.messageAction === 'edit') });
    assert.equal(chatRoot.testApi.isDirty(), true);
    node('[data-message-edit-text]').value = ' ';
    await node('[data-message-action-form]').fire('submit');
    assert.equal(node('[data-message-action-error]').textContent, 'Please enter a non-empty text message.');
    node('[data-message-edit-text]').value = 'Keep my edit';
    answers.push({ status: 500, data: { message: 'Unable to save' } });
    await node('[data-message-action-form]').fire('submit');
    assert.equal(node('[data-message-edit-text]').value, 'Keep my edit');
    assert.equal(node('[data-message-action-error]').textContent, 'Unable to save');
    assert.equal(node('[data-message-action-form]').loading, false);
    let release;
    answers.push({ gate: new Promise(resolve => { release = resolve; }), data: { ticket, messages: [{ ...message, text: 'Keep my edit', revision: 1 }], message_ids: ['a'] } });
    const pending = node('[data-message-action-form]').fire('submit');
    chatRoot.testApi.apply({ ticket: { ...ticket, id: 'new', subject: 'New conversation' }, messages: [{ id: 'b', text: 'New history' }] });
    node('[data-chat-draft]').value = 'New draft';
    release();
    await pending;
    assert.equal(node('[data-chat-subject]').textContent, 'New conversation');
    assert.equal(node('[data-chat-draft]').value, 'New draft');
    assert.equal(history.children[0].dataset.messageId, 'b');
    assert.equal(node('[data-message-action-form]').loading, false);
});

test('Quoted replies jump within the chat and the latest button only appears away from the bottom', async () => {
    for (const canSend of [true, false]) {
        const original = { id: 'original', text: 'Original message' };
        const answer = { id: 'answer', text: 'Reply', reply_to: { id: 'original', sender_label: 'Alicia', text: 'Original message' } };
        const { node, chatRoot, ticket, clock } = setup({ chat: true, canSend, messages: [original, answer] });
        await settle();
        const history = node('[data-chat-messages]');
        const button = node('[data-chat-bottom]');
        history.scrollHeight = 1200;
        history.clientHeight = 400;
        history.scrollTop = 800;
        await history.fire('scroll');
        assert.equal(button.hidden, true);
        const row = history.children.find(child => child.dataset.messageId === 'original');
        row.bounds = { top: -700, height: 80 };
        const highlights = [];
        row.classList.toggle = (name, value) => highlights.push([name, value]);
        const quote = history.querySelector('[data-message-quote]');
        await history.fire('click', { target: quote.children[1] });
        assert.equal(history.scrollTop, 0);
        assert.equal(row.focused, true);
        history.scrollTop = 0;
        await history.fire('scroll');
        assert.equal(button.hidden, false);
        assert.deepEqual(highlights.at(-1), ['chat-message-highlight', true]);
        await clock.tick(1800);
        assert.deepEqual(highlights.at(-1), ['chat-message-highlight', false]);
        await button.fire('click');
        assert.equal(history.scrollTop, 1200);
        assert.equal(button.hidden, true);
        history.scrollTop = 350;
        await history.fire('scroll');
        assert.equal(button.hidden, false);
        history.scrollTop = 800;
        await history.fire('scroll');
        assert.equal(button.hidden, true);
        chatRoot.testApi.merge({ ticket, messages: [], deleted_ids: ['original'] });
        const deletedQuote = history.querySelector('[data-message-quote]');
        const before = history.scrollTop;
        await history.fire('keydown', { target: deletedQuote, key: 'Enter' });
        assert.equal(history.scrollTop, before);
        chatRoot.testApi.clear();
        assert.equal(button.hidden, true);
    }
});

test('Replying from any part selects the complete caption and attachment group', async () => {
    const base = { group_id: 'sent-group', sender_label: 'Alicia', can_reply: true };
    const messages = [{ ...base, id: 'caption', text: 'test 18' },
        { ...base, id: 'pdf', attachment_url: '/pdf', extension: 'pdf' },
        { ...base, id: 'png', attachment_url: '/png', extension: 'png' },
        { ...base, id: 'video', attachment_url: '/mp4', extension: 'mp4' }];
    const { node, answers, requests, ticket } = setup({ chat: true, messages });
    await settle();
    const history = node('[data-chat-messages]');
    for (const button of history.querySelectorAll('[data-message-action]')) {
        await history.fire('click', { target: button });
        assert.equal(node('[data-chat-reply-text]').textContent, 'test 18 · 3 attachments');
    }
    node('[data-chat-draft]').value = 'Reply to everything';
    answers.push({ data: { ticket, messages } });
    await node('[data-chat-form]').fire('submit');
    assert.equal(requests.at(-1).body.get('reply_to_id'), 'caption');
});

test('Reply is available for both sides while only own messages have edit/delete icons in the same row', async () => {
    for (const role of ['tenant', 'staff', 'agentAdmin', 'ownerAdmin', 'owner']) {
        const messages = [
            { id: 'incoming', sender_label: 'Alicia', sender_type: 'tenant', text: 'Incoming', can_reply: true },
            { id: 'own', own: true, sender_type: role, text: 'Own', can_reply: true, update_url: '/edit', delete_url: '/delete' },
            { id: 'file', sender_label: 'Alicia', attachment_url: '/file', extension: 'pdf', can_reply: true },
            { id: 'system', sender_type: 'system', text: 'Maintenance created', can_reply: true },
        ];
        const { node } = setup({ chat: true, role, messages });
        await settle();
        const buttons = node('[data-chat-messages]').querySelectorAll('[data-message-action]');
        assert.deepEqual(buttons.filter(button => button.dataset.actionMessageId === 'incoming').map(button => button.dataset.messageAction), ['reply']);
        assert.deepEqual(buttons.filter(button => button.dataset.actionMessageId === 'own').map(button => button.dataset.messageAction), ['reply', 'edit', 'delete']);
        assert.deepEqual(buttons.filter(button => button.dataset.actionMessageId === 'file').map(button => button.dataset.messageAction), ['reply']);
        assert.ok(!buttons.some(button => button.dataset.actionMessageId === 'system'));
        for (const button of buttons) {
            assert.ok(button.parentElement.className.includes('flex w-max'));
            assert.equal(button.title, button.dataset.messageAction.charAt(0).toUpperCase() + button.dataset.messageAction.slice(1));
        }
    }
});

test('Reply selection keeps text and files, survives failure, and sends one persisted quote with its attachments', async () => {
    const original = { id: 'original', sender_type: 'staff', sender_label: 'Alicia', text: 'When can we visit?', can_reply: true, sent_at: '2026-11-27T01:00:00Z' };
    const { node, answers, requests, ticket, chatRoot } = setup({ chat: true, messages: [original] });
    await settle();
    const history = node('[data-chat-messages]');
    const reply = history.querySelector('[data-message-action]');
    node('[data-chat-draft]').value = 'Tomorrow morning';
    node('[data-chat-files="document"]').files = [{ name: 'access.txt', size: 32, type: 'text/plain' }];
    await node('[data-chat-files="document"]').fire('change');
    await history.fire('click', { target: reply });
    assert.equal(node('[data-chat-reply-sender]').textContent, 'Replying to Alicia');
    assert.equal(node('[data-chat-reply-text]').textContent, 'When can we visit?');
    assert.equal(node('[data-chat-reply-preview]').hidden, false);
    assert.equal(node('[data-chat-draft]').focused, true);
    assert.equal(chatRoot.testApi.isDirty(), true);
    answers.push({ status: 500, data: { message: 'Try again' } });
    await node('[data-chat-form]').fire('submit');
    assert.equal(requests.at(-1).body.get('reply_to_id'), 'original');
    assert.equal(node('[data-chat-draft]').value, 'Tomorrow morning');
    assert.equal(node('[data-chat-reply-preview]').hidden, false);
    const quote = { id: 'original', own: false, sender_label: 'Alicia', text: original.text, deleted: false };
    const response = [
        original,
        { id: 'reply-text', own: true, text: 'Tomorrow morning', group_id: 'reply-send', reply_to: quote, sent_at: '2026-11-27T02:00:00Z' },
        { id: 'reply-file', own: true, attachment_url: '/access', extension: 'txt', group_id: 'reply-send', reply_to: quote, sent_at: '2026-11-27T02:00:00Z' },
    ];
    answers.push({ data: { ticket, messages: response, message_ids: response.map(message => message.id) } });
    await node('[data-chat-form]').fire('submit');
    assert.equal(requests.at(-1).body.get('reply_to_id'), 'original');
    assert.equal(requests.at(-1).body.get('items[0][text]'), 'Tomorrow morning');
    assert.equal(requests.at(-1).body.get('items[1][file]').name, 'access.txt');
    assert.equal(history.querySelectorAll('[data-message-quote]').length, 1);
    assert.equal(history.querySelector('[data-message-quote]').children[0].textContent, 'Alicia');
    assert.equal(node('[data-chat-reply-preview]').hidden, true);
    assert.equal(node('[data-chat-draft]').value, '');
    assert.equal(node('[data-chat-draft]').focused, true);
});

test('Quoted messages follow live edits and deletion while a missing reply target keeps the draft until cancelled', async () => {
    const original = { id: 'original', sender_type: 'staff', sender_label: 'Alicia', text: 'Before', can_reply: true, sent_at: '2026-11-27T01:00:00Z' };
    const answer = { id: 'answer', own: true, text: 'My answer', reply_to: { id: 'original', sender_label: 'Alicia', text: 'Before' }, sent_at: '2026-11-27T02:00:00Z' };
    const { node, chatRoot, ticket, requests } = setup({ chat: true, messages: [original, answer] });
    await settle();
    const history = node('[data-chat-messages]');
    await history.fire('click', { target: history.querySelector('[data-message-action]') });
    node('[data-chat-draft]').value = 'Keep draft';
    chatRoot.testApi.merge({ ticket, messages: [{ ...original, text: 'After', revision: 1 }] });
    assert.equal(history.querySelector('[data-message-quote]').children[1].textContent, 'After');
    assert.equal(node('[data-chat-reply-text]').textContent, 'After');
    chatRoot.testApi.merge({ ticket, messages: [], deleted_ids: ['original'] });
    assert.equal(history.querySelector('[data-message-quote]').children[0].textContent, 'Deleted message');
    assert.equal(history.querySelector('[data-message-quote]').children[1].textContent, 'This message is no longer available.');
    assert.equal(node('[data-chat-reply-sender]').textContent, 'Original message deleted');
    assert.equal(node('[data-chat-send]').disabled, true);
    const count = requests.length;
    await node('[data-chat-form]').fire('submit');
    assert.equal(requests.length, count);
    await node('[data-chat-reply-cancel]').fire('click');
    assert.equal(node('[data-chat-draft]').value, 'Keep draft');
    assert.equal(node('[data-chat-send]').disabled, false);
    assert.equal(node('[data-chat-reply-preview]').hidden, true);
});

test('Replying to files shows the type and conversation reloads, switches and completion manage reply state safely', async () => {
    const file = { id: 'file', sender_label: 'Alicia', attachment_url: '/private/pdf', extension: 'pdf', can_reply: true };
    const { node, chatRoot, ticket, requests } = setup({ chat: true, messages: [file] });
    await settle();
    const history = node('[data-chat-messages]');
    await history.fire('click', { target: history.querySelector('[data-message-action]') });
    assert.equal(node('[data-chat-reply-text]').textContent, 'PDF attachment');
    node('[data-chat-draft]').value = 'Keep caption';
    chatRoot.testApi.apply({ ticket, messages: [file] }, { preserveDraft: true });
    assert.equal(node('[data-chat-reply-preview]').hidden, false);
    assert.equal(node('[data-chat-draft]').value, 'Keep caption');
    const reply = history.querySelector('[data-message-action]');
    chatRoot.testApi.merge({ ticket: { ...ticket, closed: true, can_send: false }, messages: [] });
    assert.equal(node('[data-chat-reply-preview]').hidden, true);
    const count = requests.length;
    await history.fire('click', { target: reply });
    await node('[data-chat-form]').fire('submit');
    assert.equal(requests.length, count);
    chatRoot.testApi.apply({ ticket: { ...ticket, id: 'other' }, messages: [file] });
    assert.equal(node('[data-chat-reply-preview]').hidden, true);
});

test('Refreshing the current conversation list preserves attachment-preview history state', async () => {
    const { node, answers, window } = setup({ index: true, initial: 'one' });
    const state = { anysioReceiptPreview: 'active-preview', scroll: 120 };
    window.history.replaceState(state, '', window.location.href);
    answers.push({ data: { html: 'Updated list' } });
    await node('[data-ticket-search]').fire('submit');
    assert.deepEqual(window.history.state, state);
});

test('Fixed thumbnail grids cap each row at four and image clicks open the shared preview without navigation', async () => {
    for (const count of [1, 2, 4, 5]) {
        const messages = Array.from({ length: count }, (_, index) => ({
            id: `file-${index}`, group_id: 'photos', incoming: true, status: 'unread', filename: `${index}.png`,
            extension: 'png', attachment_url: `/photos/${index}`, sent_at: '2026-11-26T01:00:00Z',
        }));
        const { node, chatRoot, navigations } = setup({ chat: true, canSend: false, messages });
        await settle();
        const history = node('[data-chat-messages]');
        const grid = history.querySelector('[data-chat-attachment-grid]');
        assert.equal(grid.children.length, count);
        assert.equal(grid.style['--chat-attachment-columns'], String(Math.min(count, 4)));
        for (const tile of grid.children) {
            const image = tile.children[0].children[0];
            assert.equal(image.className, 'chat-attachment-thumbnail');
            assert.equal(tile.hidden, false);
        }
        let prevented = false;
        await history.fire('click', { target: grid.children[0].children[0].children[0], preventDefault() { prevented = true; } });
        assert.equal(prevented, true);
        assert.equal(chatRoot.lastEvent.type, 'chat-attachment-preview');
        assert.equal(chatRoot.lastEvent.detail.type, 'image');
        assert.equal(chatRoot.lastEvent.detail.url, 'http://example.test/photos/0');
        assert.equal(chatRoot.lastEvent.detail.name, '0.png');
        assert.equal(chatRoot.lastEvent.detail.date, '26/11/2026, 09:00');
        assert.equal(navigations.length, 0);
        const link = grid.children[0].children[0];
        for (const invalid of ['javascript:alert(1)', 'https://other.test/image.png']) {
            link.href = invalid;
            chatRoot.lastEvent = null;
            await history.fire('click', { target: link });
            assert.equal(chatRoot.lastEvent, null);
        }
    }
});

test('PDF previews and video thumbnails open the shared modal with the correct media type in read-only chats', async () => {
    for (const extension of ['pdf', 'mp4', 'webm', 'mov']) {
        const { node, chatRoot, navigations } = setup({ chat: true, canSend: false, messages: [{
            id: 'file', extension, filename: `proof.${extension}`, attachment_url: `/proof/${extension}`,
        }] });
        await settle();
        const history = node('[data-chat-messages]');
        const links = history.querySelectorAll('[data-chat-attachment-preview]');
        assert.equal(links.length, 1, 'The clickable thumbnail opens the modal without an extra preview link');
        assert.equal(history.querySelector('[data-chat-attachment-grid]').children[0].children.length, 1, 'PDF and video tiles have no separate download link');
        for (const link of links) {
            let prevented = false;
            await history.fire('click', { target: link.children[0] || link, preventDefault() { prevented = true; } });
            assert.equal(prevented, true);
            assert.equal(chatRoot.lastEvent.type, 'chat-attachment-preview');
            assert.equal(chatRoot.lastEvent.detail.type, extension === 'pdf' ? 'pdf' : 'video');
            assert.equal(chatRoot.lastEvent.detail.url, `http://example.test/proof/${extension}`);
            assert.equal(chatRoot.lastEvent.detail.name, extension === 'pdf' ? 'PDF document' : `proof.${extension}`);
        }
        if (extension !== 'pdf') {
            const video = history.querySelectorAll('video')[0];
            assert.equal(video.muted, true);
            assert.notEqual(video.controls, true, 'Playback controls belong to the modal');
        }
        assert.equal(navigations.length, 0);
    }
});

test('Shared receipt modal selects one media viewer, preserves legacy callers, and pauses closed videos', () => {
    const modal = readFileSync(new URL('../../resources/views/components/modals/receipt-preview-modal.blade.php', import.meta.url), 'utf8');
    const viewers = [...modal.matchAll(/<template x-if="([^"]+)"/g)].map(match => match[1]).filter(condition => condition !== 'receiptImage');
    for (const [context, expected] of [
        [{ isPdf: false }, [false, false, true]],
        [{ isPdf: true }, [true, false, false]],
        [{ isPdf: false, isVideo: true }, [false, true, false]],
        [{ isPdf: true, isVideo: false }, [true, false, false]],
        [{ isPdf: false, isVideo: false }, [false, false, true]],
    ]) assert.deepEqual(viewers.map(condition => vm.runInNewContext(condition, context)), expected);
    const effect = modal.match(/x-effect="([^"]+)"/)[1];
    let pauses = 0;
    const video = { pause() { pauses++; } };
    vm.runInNewContext(effect, { openReceipt: true, $el: video });
    assert.equal(pauses, 0);
    vm.runInNewContext(effect, { openReceipt: false, $el: video });
    assert.equal(pauses, 1);
});

test('Grouped incoming messages confirm every attachment ID while legacy messages stay separate', async () => {
    const messages = [
        { id: 'a', group_id: 'incoming-group', text: 'Attached evidence' },
        { id: 'b', group_id: 'incoming-group', extension: 'txt', attachment_url: '/evidence' },
        { id: 'c', text: 'Legacy text' },
        { id: 'd', extension: 'png', attachment_url: '/legacy-image' },
    ].map(message => ({ ...message, incoming: true, status: 'unread' }));
    const { node, ticket, chatRoot, answers, requests } = setup({ chat: true, messages });
    await settle();
    chatRoot.testApi.apply({ ticket: { ...ticket, mark_read_url: '/receipt' }, messages });
    const history = node('[data-chat-messages]');
    assert.equal(history.children.filter(child => child.dataset.messageId).length, 3);
    answers.push({ data: { ticket_id: ticket.id, unread_count: 0, messages: messages.map(message => ({ id: message.id, status: 'read' })) } });
    await history.fire('touchstart');
    assert.deepEqual(requests.at(-1).body.values.filter(([name]) => name === 'message_ids[]').map(([, id]) => id), ['a', 'b', 'c', 'd']);
    assert.ok(history.querySelectorAll('[data-message-id]').every(row => row.dataset.messageStatus === 'read'));
});

test('Cache-expiry resync updates existing receipts and inserts late commits without replacing rows', async () => {
    const { node, ticket, chatRoot } = setup({ chat: true, messages: [{ id: 'b', own: true, text: 'Existing', status: 'unread', sent_at: '2026-11-01T01:00:00Z' }] });
    await settle();
    const history = node('[data-chat-messages]');
    const existing = history.querySelectorAll('[data-message-id]')[0];
    chatRoot.testApi.merge({ ticket, messages: [
        { id: 'a', incoming: true, text: 'Late commit', status: 'unread', sent_at: '2026-11-01T01:00:00Z' },
        { id: 'b', own: true, text: 'Existing', status: 'read', sent_at: '2026-11-01T01:00:00Z' },
    ], receipts: [] });
    assert.deepEqual(history.querySelectorAll('[data-message-id]').map(row => row.dataset.messageId), ['a', 'b']);
    assert.equal(history.querySelectorAll('[data-message-id]')[1], existing);
    assert.equal(existing.querySelector('[data-read-receipt]').textContent, 'Read');
    chatRoot.testApi.merge({ ticket, messages: [], receipts: [{ id: 'b', status: 'unread' }] });
    assert.equal(existing.querySelector('[data-read-receipt]').textContent, 'Read');
});
