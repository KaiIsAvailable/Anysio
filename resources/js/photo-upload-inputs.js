import { compressPhoto } from './photo-compression.js';

// Capture selection before page-specific preview and upload handlers read the files.
export function initializePhotoUploads() {
    const pending = new Map();
    const versions = new WeakMap();
    const replaying = new WeakSet();
    document.addEventListener('change', async event => {
        const input = event.target;
        if (input.type !== 'file' || replaying.has(input) || input.dataset.photoCompression === 'false') return;
        // These queues already prepare files and manage their own loading state.
        if (input.hasAttribute('data-chat-files') || input.hasAttribute('data-create-files') || input.hasAttribute('data-maintenance-files')) return;
        const files = Array.from(input.files || []);
        const maxBytes = Number(input.dataset.photoMaxBytes) || 2 * 1024 * 1024;
        const needsCompression = file => /\.(jpe?g|png)$/i.test(file.name) && file.size > maxBytes;
        const version = (versions.get(input) || 0) + 1;
        versions.set(input, version);
        input.setCustomValidity('');
        if (!files.some(needsCompression)) {
            pending.delete(input);
            return;
        }
        event.stopImmediatePropagation();
        const status = document.createElement('p');
        status.className = 'mt-1 text-sm text-indigo-700';
        status.setAttribute('role', 'status');
        status.textContent = 'Preparing photos…';
        input.insertAdjacentElement('afterend', status);
        pending.set(input, input.form);
        try {
            const prepared = [];
            for (const file of files) {
                prepared.push(needsCompression(file) ? await compressPhoto(file, { maxBytes }) : file);
            }
            if (versions.get(input) !== version || !input.isConnected) return;
            const transfer = new DataTransfer();
            prepared.forEach(file => transfer.items.add(file));
            input.files = transfer.files;
            pending.delete(input);
            replaying.add(input);
            try {
                input.dispatchEvent(new Event('change', { bubbles: true }));
            } finally {
                replaying.delete(input);
            }
        } catch (error) {
            if (versions.get(input) === version && input.isConnected) {
                input.value = '';
                input.setCustomValidity(error.message);
                input.reportValidity();
            }
        } finally {
            status.remove();
            if (versions.get(input) === version) pending.delete(input);
        }
    }, true);
    document.addEventListener('submit', event => {
        if (!Array.from(pending).some(([input, form]) => input.isConnected && form === event.target)) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    }, true);
    document.addEventListener('reset', event => {
        event.target.querySelectorAll?.('input[type="file"]').forEach(input => input.setCustomValidity(''));
        for (const [input, form] of pending) {
            if (form !== event.target) continue;
            versions.set(input, versions.get(input) + 1);
            pending.delete(input);
        }
    }, true);
    window.addEventListener('pagehide', () => {
        for (const input of pending.keys()) versions.set(input, versions.get(input) + 1);
        pending.clear();
    });
}
