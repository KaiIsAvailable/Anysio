// In-app handbook: reader search, the help side panel and the super-admin editor.

const jsonHeaders = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };

async function getJson(url, signal) {
    const response = await fetch(url, { credentials: 'same-origin', headers: jsonHeaders, signal });
    if (!response.ok) throw new Error(`Request failed (${response.status})`);
    return response.json();
}

/** Debounced handbook search shared by the reader page and the panel. */
export function createSearch(searchUrl) {
    let timer = null;
    let controller = null;

    return {
        query: '',
        hits: [],
        searching: false,
        searchFailed: false,

        runSearch() {
            clearTimeout(timer);
            controller?.abort();
            const query = this.query.trim();
            if (query === '') {
                this.hits = [];
                this.searching = false;
                this.searchFailed = false;
                return;
            }
            this.searching = true;
            timer = setTimeout(async () => {
                controller = new AbortController();
                try {
                    const data = await getJson(`${searchUrl}?q=${encodeURIComponent(query)}`, controller.signal);
                    this.hits = data.hits ?? [];
                    this.searchFailed = false;
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    this.hits = [];
                    this.searchFailed = true;
                }
                this.searching = false;
            }, 250);
        },
    };
}

export function handbookSearch(config) {
    return createSearch(config.searchUrl);
}

/** Right-hand panel opened by the book icon; keeps the page underneath untouched. */
export function handbookPanel(config) {
    let controller = null;

    return {
        ...createSearch(config.searchUrl),
        open: false,
        loading: false,
        failed: false,
        chapter: null,
        target: null,
        context: '',

        async show() {
            this.open = true;
            this.failed = false;
            this.chapter = null;
            this.query = '';
            this.hits = [];
            this.loading = true;
            this.$nextTick(() => this.$refs.close?.focus());
            try {
                const route = document.querySelector('meta[name="route-name"]')?.content ?? '';
                this.target = await getJson(`${config.helpUrl}?route=${encodeURIComponent(route)}`);
            } catch {
                this.loading = false;
                this.failed = true;
                return;
            }

            if (this.target.book) {
                this.context = this.target.overview
                    ? `No step-by-step guide for this page yet — here is the ${this.target.title}.`
                    : `For this page: ${this.target.section_title ?? this.target.title}`;
                await this.load(this.target.book, this.target.slug, this.target.section_id);
            } else {
                this.loading = false;
                this.context = 'There is no step-by-step guide for this page yet. Search the handbook instead.';
                this.query = this.target.query ?? '';
                this.runSearch();
                this.$nextTick(() => this.$refs.search?.focus());
            }
        },

        async load(book, slug, sectionId = null) {
            controller?.abort();
            controller = new AbortController();
            this.loading = true;
            this.failed = false;
            try {
                this.chapter = await getJson(config.panelUrl.replace('__book__', book).replace('__slug__', slug), controller.signal);
            } catch (error) {
                if (error.name === 'AbortError') return;
                this.failed = true;
            }
            this.loading = false;
            this.$nextTick(() => this.scrollTo(sectionId));
        },

        pick(hit) {
            this.query = '';
            this.hits = [];
            this.load(hit.book, hit.slug, hit.section_id || null);
        },

        scrollTo(id) {
            const body = this.$refs.body;
            if (!body) return;
            if (!id) {
                body.scrollTop = 0;
                return;
            }
            const element = body.querySelector(`[id="${CSS.escape(id)}"]`);
            if (!element) return;
            body.scrollTop = element.offsetTop - body.offsetTop - 16;
            element.classList.add('handbook-target');
            setTimeout(() => element.classList.remove('handbook-target'), 2000);
        },

        /** Keep handbook links and in-chapter anchors inside the panel. */
        bodyClick(event) {
            const link = event.target.closest('a');
            if (!link) return;
            const key = link.dataset.handbookLink;
            const hash = link.getAttribute('href')?.startsWith('#') ? link.getAttribute('href').slice(1) : null;
            if (key) {
                event.preventDefault();
                const [book, slug] = key.split('/');
                this.load(book, slug, link.hash ? link.hash.slice(1) : null);
            } else if (hash !== null) {
                event.preventDefault();
                this.scrollTo(hash);
            }
        },

        fullUrl() {
            if (!this.chapter) return config.indexUrl;
            return this.chapter.url;
        },

        close() {
            this.open = false;
            controller?.abort();
        },
    };
}

/** Markdown editor with a server-rendered preview and image upload. */
export function handbookEditor(config) {
    let timer = null;
    let controller = null;

    return {
        body: config.body ?? '',
        previewHtml: '',
        headings: config.headings ?? [],
        previewing: false,
        previewFailed: false,
        sections: config.sections.length ? config.sections : [{ heading: '', routes: '' }],
        images: config.images ?? [],
        uploading: false,
        uploadError: '',
        // Pressing Enter in a field saves a draft; never publishes by accident.
        saveAction: 'draft',

        init() {
            this.refreshPreview(0);
            this.$watch('body', () => this.refreshPreview());
        },

        refreshPreview(delay = 400) {
            clearTimeout(timer);
            timer = setTimeout(async () => {
                controller?.abort();
                controller = new AbortController();
                this.previewing = true;
                try {
                    const response = await fetch(config.previewUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { ...jsonHeaders, 'Content-Type': 'application/json', 'X-CSRF-TOKEN': config.csrf },
                        body: JSON.stringify({ body: this.body, chapter_id: config.chapterId }),
                        signal: controller.signal,
                    });
                    if (!response.ok) throw new Error('Preview failed');
                    const data = await response.json();
                    this.previewHtml = data.html;
                    this.headings = data.headings;
                    this.previewFailed = false;
                } catch (error) {
                    if (error.name === 'AbortError') return;
                    this.previewFailed = true;
                }
                this.previewing = false;
            }, delay);
        },

        addSection() {
            this.sections.push({ heading: '', routes: '' });
        },

        removeSection(index) {
            this.sections.splice(index, 1);
            if (!this.sections.length) this.addSection();
        },

        insert(text) {
            const area = this.$refs.markdown;
            const start = area.selectionStart ?? this.body.length;
            const end = area.selectionEnd ?? start;
            this.body = this.body.slice(0, start) + text + this.body.slice(end);
            this.$nextTick(() => {
                area.focus();
                area.selectionStart = area.selectionEnd = start + text.length;
            });
        },

        insertImage(file) {
            this.insert(`\n![Describe what the picture shows](${file})\n`);
        },

        async upload(event) {
            const input = event.target;
            const selected = input.files?.[0];
            input.value = '';
            if (!selected || !config.uploadUrl) return;
            this.uploading = true;
            this.uploadError = '';
            try {
                const prepared = await window.compressPhoto(selected);
                const form = new FormData();
                form.append('image', prepared);
                const response = await fetch(config.uploadUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { ...jsonHeaders, 'X-CSRF-TOKEN': config.csrf },
                    body: form,
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(data.errors?.image?.[0] ?? data.message ?? 'Upload failed.');
                this.images.push(data.file);
                this.insertImage(data.file);
            } catch (error) {
                this.uploadError = error.message || 'Upload failed.';
            }
            this.uploading = false;
        },
    };
}

/**
 * Click a handbook picture to see it full size. Works in the reader, the help panel and the editor
 * preview, because all three render chapter pictures as links marked data-handbook-zoom.
 */
export function enableHandbookImageZoom() {
    let dialog = null;

    function open(link) {
        if (!dialog) {
            dialog = document.createElement('dialog');
            dialog.className = 'handbook-zoom';
            dialog.setAttribute('aria-label', 'Enlarged picture');
            dialog.innerHTML = '<button type="button" class="handbook-zoom-close" aria-label="Close the enlarged picture">&times;</button><img alt="">';
            // Any click closes it: the picture, the dark backdrop or the close button.
            dialog.addEventListener('click', () => dialog.close());
            // Keep Escape from also closing the help panel underneath.
            dialog.addEventListener('keydown', (event) => {
                if (event.key !== 'Escape') return;
                event.preventDefault();
                event.stopPropagation();
                dialog.close();
            });
            dialog.addEventListener('close', () => dialog.querySelector('img').removeAttribute('src'));
            document.body.appendChild(dialog);
        }
        const image = dialog.querySelector('img');
        image.src = link.href;
        image.alt = link.querySelector('img')?.alt ?? '';
        dialog.showModal();
        dialog.querySelector('button').focus();
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-handbook-zoom]');
        // Leave Ctrl/Cmd/Shift-click and middle-click to the browser (open in a new tab).
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey) return;
        if (typeof HTMLDialogElement === 'undefined') return;
        event.preventDefault();
        open(link);
    });
}
