import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

test('shared photo inputs block submission until the compressed file reaches existing change handlers', async () => {
    const source = readFileSync(new URL('../../resources/js/photo-upload-inputs.js', import.meta.url), 'utf8')
        .replace("import { compressPhoto } from './photo-compression.js';", '')
        .replace('export function ', 'function ');
    const handlers = {};
    let complete;
    const compressed = { name: 'photo.jpg', size: 1024 };
    const form = {};
    const input = {
        type: 'file', dataset: {}, files: [{ name: 'photo.jpg', size: 4 * 1024 * 1024 }],
        form, isConnected: true, hasAttribute: () => false, setCustomValidity() {},
        insertAdjacentElement() {},
        dispatchEvent() { assert.equal(this.files[0], compressed); },
    };
    const document = {
        addEventListener(type, handler) { handlers[type] = handler; },
        createElement: () => ({ setAttribute() {}, remove() {} }),
    };
    class Transfer {
        files = [];
        items = { add: file => this.files.push(file) };
    }
    vm.runInNewContext(source + ';initializePhotoUploads();', {
        document, window: { addEventListener() {} }, DataTransfer: Transfer, Event,
        compressPhoto: () => new Promise(resolve => { complete = resolve; }),
    });
    let intercepted = false;
    const pending = handlers.change({ target: input, stopImmediatePropagation() { intercepted = true; } });
    assert.equal(intercepted, true);
    let blocked = false;
    handlers.submit({ target: form, preventDefault() { blocked = true; }, stopImmediatePropagation() {} });
    assert.equal(blocked, true);
    complete(compressed);
    await pending;
    blocked = false;
    handlers.submit({ target: form, preventDefault() { blocked = true; }, stopImmediatePropagation() {} });
    assert.equal(blocked, false);
    // Resetting a form while preparing must discard the old selection.
    input.files = [{ name: 'other.jpg', size: 4 * 1024 * 1024 }];
    const discarded = handlers.change({ target: input, stopImmediatePropagation() {} });
    handlers.reset({ target: form });
    complete(compressed);
    await discarded;
    assert.equal(input.files[0].name, 'other.jpg');
});
