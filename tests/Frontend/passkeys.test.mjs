import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = readFileSync('resources/js/passkeys.js', 'utf8').replaceAll('export function', 'function');

function setup({ secure = true, failure, conditional = false, failSave = false,
    origin = 'https://anysio.test', configuredOrigin = 'https://anysio.test',
    email = '', password = '', failSetup = false } = {}) {
    const calls = [], events = [], redirects = [], storage = new Map(), credentialOptions = [];
    const bytes = (...values) => new Uint8Array(values).buffer;
    const credential = { rawId: bytes(1, 2), response: { clientDataJSON: bytes(3),
        authenticatorData: bytes(4), signature: bytes(5), userHandle: bytes(6), attestationObject: bytes(7) } };
    const credentials = {
        get: async options => {
            credentialOptions.push(options);
            if (failure) throw failure;
            return credential;
        },
        create: async options => {
            credentialOptions.push(options);
            if (failure) throw failure;
            return credential;
        },
    };
    const localStorage = { getItem: key => storage.get(key) ?? null, setItem: (key, value) => storage.set(key, value), removeItem: key => storage.delete(key) };
    const inputs = {
        email: { value: email, reportValidity: () => true },
        password: { value: password, reportValidity: () => true },
        remember_me: { checked: true },
    };
    const context = { Uint8Array, AbortController, atob, btoa, localStorage,
        window: { isSecureContext: secure, PublicKeyCredential: { isConditionalMediationAvailable: async () => conditional },
            dispatchEvent: event => events.push(event), location: { origin, assign: url => redirects.push(url) } },
        navigator: { credentials }, document: { querySelector: () => ({ content: 'csrf' }), getElementById: id => inputs[id] },
        CustomEvent: class { constructor(type, options) { this.type = type; this.detail = options.detail; } },
        fetch: async (url, options) => {
            calls.push({ url, body: JSON.parse(options.body), signal: options.signal });
            const failed = (failSave && url === '/store') || (failSetup && url === '/setup-options');
            return { ok: !failed, json: async () => failed ? { errors: { passkey: ['Registration failed'] } }
                : ['/register-options', '/setup-options'].includes(url) ? { origin: configuredOrigin, publicKey: { challenge: 'AQID', user: { id: 'AQI' }, excludeCredentials: [{ id: 'Aw' }] } }
                : url === '/auth-options' ? { origin: configuredOrigin, publicKey: { challenge: 'AQID' } } : { redirect: '/dashboard' } };
        },
    };
    vm.runInNewContext(source + '\nthis.factories = {passkeyLogin, passkeyManager, passkeySetupPrompt};', context);
    const login = context.factories.passkeyLogin({ optionsUrl: '/auth-options', loginUrl: '/login', setupOptionsUrl: '/setup-options', setupUrl: '/setup' });
    const manager = context.factories.passkeyManager({ optionsUrl: '/register-options', storeUrl: '/store', storageKey: 'offer.user1' });
    const setupManager = context.factories.passkeyManager({ optionsUrl: '/setup-options', storeUrl: '/store', storageKey: 'offer.user1', loginSetup: true, email: email || 'user@example.test' });
    return { login, manager, setupManager, factories: context.factories, calls, events, redirects, storage, credentialOptions, credentials, inputs };
}

test('post-login Enable creates the device credential without asking for the password again', async () => {
    const { setupManager, calls, credentialOptions, storage, redirects } = setup();
    await setupManager.init();
    await setupManager.register();
    assert.deepEqual(calls.map(call => call.url), ['/setup-options', '/store']);
    assert.equal(calls[0].body.password, undefined);
    assert.equal(calls[1].body.password, undefined);
    assert.equal(calls[1].body.login_setup, true);
    assert.deepEqual([...credentialOptions[0].publicKey.user.id], [1, 2]);
    assert.equal(storage.get('anysio.device-sign-in.user@example.test'), 'enabled');
    assert.equal(storage.get('anysio.device-sign-in.last'), 'user@example.test');
    assert.equal(setupManager.registrationBusy, false);
    assert.deepEqual(redirects, ['/dashboard']);
});

test('subsequent fingerprint taps open authentication even when the form is autofilled', async () => {
    const state = setup({ email: 'user@example.test', password: 'secret' });
    state.storage.set('anysio.device-sign-in.user@example.test', 'enabled');
    await state.login.init();
    await state.login.fingerprint();
    assert.deepEqual(state.calls.map(call => call.url), ['/auth-options', '/login']);
    assert.equal(state.calls[0].body.password, undefined);
});

test('cancelling the post-login device prompt keeps the Skip choice and does not enable the button', async () => {
    const state = setup({ email: 'user@example.test', password: 'secret', failure: Object.assign(new Error('Cancelled'), { name: 'NotAllowedError' }) });
    await state.setupManager.init();
    await state.setupManager.register();
    assert.equal(state.calls.length, 1);
    assert.equal(state.redirects.length, 0);
    assert.equal(state.storage.size, 0);
    assert.equal(state.setupManager.registrationBusy, false);
    assert.match(state.setupManager.status, /cancelled or blocked/);
});

test('expired setup proof does not open the device prompt', async () => {
    const state = setup({ email: 'user@example.test', password: 'wrong', failSetup: true });
    await state.setupManager.init();
    await state.setupManager.register();
    assert.equal(state.credentialOptions.length, 0);
    assert.equal(state.redirects.length, 0);
    assert.equal(state.events[0].detail.type, 'error');
    assert.equal(state.setupManager.registrationBusy, false);
});

test('the login passkey button works without a remembered device so phones and security keys can be used', async () => {
    const state = setup();
    await state.login.init();
    assert.equal(state.login.deviceEnabled, false);
    await state.login.fingerprint();
    assert.deepEqual(state.calls.map(call => call.url), ['/auth-options', '/login']);
    assert.equal(state.calls[0].body.conditional, false);
});

test('button visibility remembers successful setup and isolates the selected account', async () => {
    const state = setup();
    await state.setupManager.init();
    await state.setupManager.register();
    await state.login.init();
    assert.equal(state.login.deviceEnabled, true);
    state.inputs.email.value = 'other@example.test';
    state.login.refreshDevice();
    assert.equal(state.login.deviceEnabled, false);
    state.inputs.email.value = 'user@example.test';
    state.login.refreshDevice();
    assert.equal(state.login.deviceEnabled, true);
});

test('post-login Enable invokes the device API synchronously from the click after preparation', async () => {
    const state = setup();
    await state.setupManager.init();
    assert.equal(state.calls.length, 1);
    assert.equal(state.setupManager.registrationReady, true);
    let invoked = false;
    const create = state.credentials.create;
    state.credentials.create = options => {
        invoked = true;
        assert.equal(state.calls.length, 1);
        return create(options);
    };
    const pending = state.setupManager.register();
    assert.equal(invoked, true);
    await pending;
});

test('retrying cancelled device verification reuses the prepared challenge without another network wait', async () => {
    const state = setup({ failure: Object.assign(new Error(), { name: 'NotAllowedError' }) });
    await state.setupManager.init();
    await state.setupManager.register();
    await state.setupManager.register();
    assert.equal(state.calls.length, 1);
    assert.equal(state.credentialOptions.length, 2);
    assert.equal(state.setupManager.registrationBusy, false);
    assert.equal(state.setupManager.registrationReady, true);
    assert.match(state.setupManager.status, /screen lock/);
});

test('unsupported contexts preserve password login without invoking credentials', async () => {
    const { login, calls } = setup({ secure: false });
    await login.init();
    await login.authenticate();
    assert.equal(login.supported, false);
    assert.equal(calls.length, 0);
});

test('sign-in from an IP address points to the configured hostname before opening the authenticator', async () => {
    const { login, events, credentialOptions, calls } = setup({ origin: 'https://192.168.1.104' });
    await login.init();
    await login.authenticate();
    assert.equal(credentialOptions.length, 0);
    assert.equal(calls.length, 1);
    assert.match(events[0].detail.message, /Open https:\/\/anysio.test/);
    assert.equal(login.passkeyBusy, false);
});

test('enrollment from the wrong origin is rejected before creating a passkey', async () => {
    const { manager, events, credentialOptions } = setup({ origin: 'https://192.168.1.104' });
    manager.password = 'secret';
    await manager.register();
    assert.equal(credentialOptions.length, 0);
    assert.equal(manager.password, '');
    assert.equal(manager.registrationBusy, false);
    assert.match(events[0].detail.message, /Open https:\/\/anysio.test/);
});

test('explicit sign-in decodes the challenge, sends the signed response, and follows the server redirect', async () => {
    const { login, calls, redirects, credentialOptions } = setup();
    await login.init();
    await login.authenticate();
    assert.deepEqual([...credentialOptions[0].publicKey.challenge], [1, 2, 3]);
    assert.deepEqual(calls.map(call => call.url), ['/auth-options', '/login']);
    assert.equal(calls[1].body.credential_id, 'AQI');
    assert.equal(calls[1].body.remember, true);
    assert.equal(calls[1].body.conditional, false);
    assert.equal(login.passkeyBusy, false);
    assert.deepEqual(redirects, ['/dashboard']);
});

test('cancelling the device prompt leaves password login available without an error alert', async () => {
    const error = Object.assign(new Error('Cancelled'), { name: 'NotAllowedError' });
    const { login, events, calls } = setup({ failure: error });
    await login.init();
    await login.authenticate();
    assert.equal(events[0].type, 'session-status');
    assert.match(events[0].detail.message, /cancelled/);
    assert.equal(events[0].detail.type, 'info');
    assert.equal(login.passkeyBusy, false);
    assert.equal(events.length, 1);
    assert.equal(calls.length, 1);
});

test('conditional autofill does not display an error when dismissed', async () => {
    const { login, events, credentialOptions, calls } = setup({ failure: Object.assign(new Error(), { name: 'NotAllowedError' }) });
    await login.init();
    await login.authenticate(true);
    assert.equal(credentialOptions[0].mediation, 'conditional');
    assert.equal(calls[0].body.conditional, true);
    assert.equal(events.length, 0);
});

test('enrollment confirms the password, decodes exclusions, and never stores the password', async () => {
    const { manager, calls, storage, redirects, credentialOptions } = setup();
    manager.name = 'My phone'; manager.password = 'secret';
    await manager.register();
    assert.equal(calls[0].body.password, 'secret');
    assert.equal(calls[1].body.password, undefined);
    assert.deepEqual([...credentialOptions[0].publicKey.user.id], [1, 2]);
    assert.deepEqual([...credentialOptions[0].publicKey.excludeCredentials[0].id], [3]);
    assert.equal(manager.password, '');
    assert.equal(manager.registrationBusy, false);
    assert.equal(storage.get('offer.user1'), 'dismissed');
    assert.deepEqual(redirects, ['/dashboard']);
});

test('failed enrollment clears the password and loading and uses the shared notification', async () => {
    const { manager, events, redirects } = setup({ failSave: true });
    manager.password = 'secret';
    await manager.register();
    assert.equal(manager.password, '');
    assert.equal(manager.registrationBusy, false);
    assert.equal(events[0].type, 'session-status');
    assert.equal(events[0].detail.message, 'Registration failed');
    assert.equal(redirects.length, 0);
});

test('settings enrollment cancellation and device errors use the shared error notification', async () => {
    for (const name of ['NotAllowedError', 'AbortError', 'InvalidStateError']) {
        const { manager, events } = setup({ failure: Object.assign(new Error(), { name }) });
        await manager.register();
        assert.equal(events.length, 1);
        assert.equal(events[0].type, 'session-status');
        assert.equal(events[0].detail.type, 'error');
        assert.equal(events[0].detail.message, manager.status);
        assert.equal(manager.registrationBusy, false);
    }
});

test('setup dismissal persists for its account and does not hide another accounts prompt', () => {
    const { factories } = setup();
    const first = factories.passkeySetupPrompt('offer.user1'); first.init();
    assert.equal(first.visible, true);
    first.dismiss();
    const nextLogin = factories.passkeySetupPrompt('offer.user1'); nextLogin.init();
    assert.equal(nextLogin.visible, false);
    const other = factories.passkeySetupPrompt('offer.user2'); other.init();
    assert.equal(other.visible, true);
});

test('restoring history resets loading and aborts an outstanding sign-in', async () => {
    const { login, credentials, calls } = setup();
    credentials.get = options => new Promise((resolve, reject) => {
        options.signal.addEventListener('abort', () => reject(Object.assign(new Error(), { name: 'AbortError' })));
    });
    await login.init();
    const pending = login.authenticate();
    await new Promise(resolve => setImmediate(resolve));
    login.reset();
    await pending;
    assert.equal(login.passkeyBusy, false);
    assert.equal(calls[0].signal.aborted, true);
});
