import test from 'node:test';
import assert from 'node:assert/strict';
import { prepareTicketAttachments } from '../../resources/js/prepare-ticket-attachments.js';

test('oversized photos are resized and retried while video and document bytes are preserved', async (t) => {
    const mb = 1024 * 1024;
    const sizes = [];
    let closed = false;
    const canvas = {
        getContext: () => ({ drawImage() {} }),
        toBlob(callback, type) {
            sizes.push([this.width, this.height]);
            callback(new Blob([new Uint8Array((sizes.length === 1 ? 3 : 1) * mb)], { type }));
        },
    };
    const previous = { createImageBitmap: globalThis.createImageBitmap, document: globalThis.document };
    t.after(() => Object.assign(globalThis, previous));
    globalThis.createImageBitmap = async () => ({ width: 4000, height: 3000, close() { closed = true; } });
    globalThis.document = { createElement: () => canvas };
    const limits = {
        max_files: 10, max_total_kb: 102400, image_max_dimension: 1920,
        types: { jpg: { max_kb: 2048 }, mp4: { max_kb: 51200 }, pdf: { max_kb: 10240 } },
    };
    const photo = new File([new Uint8Array(5 * mb)], 'phone.jpg', { type: 'image/jpeg' });
    const video = { name: 'video.mp4', size: 50 * mb };
    const document = { name: 'report.pdf', size: 10 * mb };
    const prepared = await prepareTicketAttachments([], [photo, video, document], limits);
    assert.deepEqual(sizes, [[1920, 1440], [1536, 1152]]);
    assert.equal(prepared[0].name, photo.name);
    assert.equal(prepared[0].type, 'image/jpeg');
    assert.equal(prepared[0].size, mb);
    assert.equal(prepared[1], video);
    assert.equal(prepared[2], document);
    assert.equal(closed, true);
    assert.throws(() => prepareTicketAttachments([], [{ ...video, size: video.size + 1 }], limits), /maximum 50 MB/);
    assert.throws(() => prepareTicketAttachments([video, video], [document], limits), /total size limit/);
});
