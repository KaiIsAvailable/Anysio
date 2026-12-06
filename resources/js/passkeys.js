const supported = () => window.isSecureContext && !!window.PublicKeyCredential && !!navigator.credentials;
const decode = value => Uint8Array.from(atob(value.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - value.length % 4) % 4)), c => c.charCodeAt(0));
const encode = buffer => btoa(Array.from(new Uint8Array(buffer), byte => String.fromCharCode(byte)).join('')).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

async function request(url, body, signal) {
    const response = await fetch(url, {
        method: 'POST', credentials: 'same-origin', signal,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
        body: JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Unable to use the passkey. Please try again or use your password.');
    return data;
}

function optionsFromJSON(data, registration = false) {
    if (data.origin && data.origin !== window.location.origin) {
        throw new Error(`Open ${data.origin} to use device sign-in. Sign in with your password there to enable it.`);
    }
    const options = data.publicKey;
    options.challenge = decode(options.challenge);
    if (registration) options.user.id = decode(options.user.id);
    for (const field of ['excludeCredentials', 'allowCredentials']) {
        if (options[field]) options[field] = options[field].map(item => ({ ...item, id: decode(item.id) }));
    }
    return options;
}

function displayError(error) {
    const message = ['NotSupportedError', 'SecurityError'].includes(error.name)
        ? 'Passkeys are unavailable on this device or address. You can continue using your password.' : error.message;
    window.dispatchEvent(new CustomEvent('session-status', { detail: { type: 'error', message } }));
}

function rememberDevice(email) {
    if (!email) return;
    try {
        const normalized = email.trim().toLowerCase();
        localStorage.setItem('anysio.device-sign-in.' + normalized, 'enabled');
        localStorage.setItem('anysio.device-sign-in.last', normalized);
    } catch { /* Only a visibility preference; never used as authentication proof. */ }
}

export function passkeyLogin(options) {
    // AbortControllers live outside Alpine's reactive proxy.
    let controller, attempt = 0;
    return {
        supported: false, deviceEnabled: false, passkeyBusy: false,
        async init() {
            this.supported = supported();
            this.refreshDevice();
            if (!this.supported) return;
            try {
                if (await window.PublicKeyCredential.isConditionalMediationAvailable?.()) void this.authenticate(true);
            } catch { /* Password login and the explicit button remain available. */ }
        },
        cancelConditional() { controller?.abort(); },
        reset() { controller?.abort(); attempt++; this.passkeyBusy = false; },
        refreshDevice() {
            this.deviceEnabled = false;
            try {
                const email = document.getElementById('email')?.value?.trim().toLowerCase()
                    || localStorage.getItem('anysio.device-sign-in.last');
                this.deviceEnabled = !!email && localStorage.getItem('anysio.device-sign-in.' + email) === 'enabled';
            } catch { /* Password login is always available. */ }
        },
        // Any passkey works here: this device's fingerprint/face/PIN, a phone (QR code) or a security key.
        async fingerprint() {
            if (!this.supported || this.passkeyBusy) return;
            return this.authenticate();
        },
        async authenticate(conditional = false) {
            if (!this.supported || this.passkeyBusy) return;
            controller?.abort();
            controller = new AbortController();
            const current = controller, run = ++attempt;
            if (!conditional) this.passkeyBusy = true;
            try {
                const data = await request(options.optionsUrl, { conditional }, current.signal);
                const credential = await navigator.credentials.get({ publicKey: optionsFromJSON(data), signal: current.signal,
                    ...(conditional ? { mediation: 'conditional' } : {}) });
                if (!credential || run !== attempt) return;
                const result = await request(options.loginUrl, {
                    conditional, remember: !!document.getElementById('remember_me')?.checked,
                    credential_id: encode(credential.rawId), client_data: encode(credential.response.clientDataJSON),
                    authenticator_data: encode(credential.response.authenticatorData), signature: encode(credential.response.signature),
                    user_handle: credential.response.userHandle ? encode(credential.response.userHandle) : '',
                }, current.signal);
                window.location.assign(result.redirect);
            } catch (error) {
                if (run !== attempt || error.name === 'AbortError') return;
                if (error.name === 'NotAllowedError') {
                    if (!conditional) {
                        window.dispatchEvent(new CustomEvent('session-status', { detail: {
                            type: 'info', message: 'Passkey sign-in was cancelled. You can try again or use your password.',
                        } }));
                    }
                } else if (!conditional) displayError(error);
            } finally {
                if (run === attempt) this.passkeyBusy = false;
            }
        },
    };
}

export function passkeyManager(options) {
    // Keep decoded ArrayBuffers outside Alpine's reactive proxy.
    let preparedOptions = null;
    return {
        supported: supported(), registrationBusy: false, name: '', password: '',
        preparing: false, registrationReady: !options.loginSetup, status: '',
        selectedId: options.selectedId || '', selectedName: '',
        async init() {
            if (options.loginSetup && this.supported) await this.prepare();
        },
        async prepare() {
            if (this.preparing) return;
            this.preparing = true;
            this.registrationReady = false;
            this.status = 'Preparing device sign-in…';
            try {
                preparedOptions = optionsFromJSON(await request(options.optionsUrl, {}), true);
                this.registrationReady = true;
                this.status = '';
            } catch (error) {
                preparedOptions = null;
                this.status = error.message;
                displayError(error);
            } finally { this.preparing = false; }
        },
        reset() {
            this.registrationBusy = false;
            this.password = '';
            preparedOptions = null;
            if (options.loginSetup && this.supported) void this.prepare();
        },
        async register() {
            if (!this.supported || this.registrationBusy || this.preparing) return;
            if (options.loginSetup && !preparedOptions) {
                await this.prepare();
                if (this.registrationReady) this.status = 'Ready. Tap Enable again to open your device verification prompt.';
                return;
            }
            this.registrationBusy = true;
            this.status = 'Waiting for your device verification…';
            let submitted = false;
            try {
                let publicKey = preparedOptions;
                if (!options.loginSetup) {
                    const data = await request(options.optionsUrl, { name: this.name.trim() || 'My passkey', password: this.password });
                    this.password = '';
                    publicKey = optionsFromJSON(data, true);
                }
                // For post-login setup, invoke the device API directly from the click, without a network await.
                const credential = await navigator.credentials.create({ publicKey });
                if (!credential) throw new Error('Device verification did not return a credential. Try again or choose Skip.');
                this.status = 'Saving device sign-in…';
                submitted = true;
                const result = await request(options.storeUrl, {
                    credential_id: encode(credential.rawId), client_data: encode(credential.response.clientDataJSON),
                    attestation: encode(credential.response.attestationObject),
                    ...(options.loginSetup ? { login_setup: true } : {}),
                });
                try { localStorage.setItem(options.storageKey, 'dismissed'); } catch { /* Optional reminder preference. */ }
                rememberDevice(options.email);
                window.location.assign(result.redirect);
            } catch (error) {
                if (error.name === 'NotAllowedError') {
                    this.status = 'Passkey setup was cancelled or blocked. Your device needs a screen lock (PIN, password, pattern, fingerprint or face). You can also choose "Use a phone or security key" in the prompt, try again, or choose Skip.';
                } else if (error.name === 'AbortError') {
                    this.status = 'Device verification stopped. Try again or choose Skip.';
                } else if (error.name === 'InvalidStateError') {
                    rememberDevice(options.email);
                    this.status = 'A passkey for this account is already on this device. Choose Skip to continue.';
                } else {
                    this.status = error.message || 'Unable to enable device sign-in. Try again or choose Skip.';
                }
                if (!options.loginSetup || !['NotAllowedError', 'AbortError', 'InvalidStateError'].includes(error.name)) {
                    displayError({ name: error.name, message: this.status });
                }
            } finally {
                this.password = '';
                this.registrationBusy = false;
                if (submitted) preparedOptions = null;
                this.registrationReady = !options.loginSetup || !!preparedOptions;
            }
        },
    };
}

export function passkeySetupPrompt(storageKey) {
    return {
        visible: false,
        init() {
            if (!supported()) return;
            try { this.visible = localStorage.getItem(storageKey) !== 'dismissed'; } catch { this.visible = false; }
        },
        dismiss() {
            this.visible = false;
            try { localStorage.setItem(storageKey, 'dismissed'); } catch { /* Optional reminder preference. */ }
        },
    };
}
