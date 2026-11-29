import { createPdfThumbnails } from './ticket-pdf-thumbnails';
import { prepareTicketAttachments } from './prepare-ticket-attachments';

document.addEventListener('DOMContentLoaded', () => {
    const request = async (url, options = {}) => {
        const response = await fetch(url, { ...options, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...options.headers } });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const error = new Error(response.status === 413 ? 'This upload exceeds the server POST limit. Use fewer or smaller files.'
                : data.errors ? Object.values(data.errors).flat().join('\n') : data.message || 'Unable to complete the request. Please try again.');
            error.status = response.status;
            throw error;
        }
        return data;
    };
    const toggleControls = (form, disabled) => form.querySelectorAll('button, input, textarea').forEach((control) => {
        // Read receipts still need CSRF when the reply form is read-only.
        if (control.name !== '_token') control.disabled = disabled;
    });

    const messageDay = (date) => {
        const parts = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Kuala_Lumpur', year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(date);
        const part = (type) => parts.find((p) => p.type === type).value;
        return part('year') + '-' + part('month') + '-' + part('day');
    };
    const dateLabel = (key, now = new Date()) => {
        if (key === messageDay(now)) return 'Today';
        if (key === messageDay(new Date(now.getTime() - 86400000))) return 'Yesterday';
        return new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Kuala_Lumpur', day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(key + 'T00:00:00+08:00'));
    };

    const chats = new WeakMap();
    const index = document.querySelector('[data-customer-service]');
    if (index?.dataset.syncInitialized === 'true') return;
    if (index) index.dataset.syncInitialized = 'true';
    if (index) initIndex(index);
    document.querySelectorAll('[data-complaint-create]').forEach((root) => initComplaint(root));
    document.querySelectorAll('[data-ticket-chat]').forEach((root) => { if (!chats.has(root)) initChat(root); });

    function initComplaint(root, onCreated = null, beforeOpen = () => true) {
        const find = (selector) => root.querySelector(selector);
        const complaint = find('[data-complaint-modal]');
        if (!complaint) return;
        const createForm = find('[data-complaint-form]');
        const createError = find('[data-create-error]');
        const limits = JSON.parse(complaint.dataset.limits);
        const previews = find('[data-create-previews]');
        const setLoading = (loading) => {
            createForm.dispatchEvent(new CustomEvent('form-loading', { detail: loading }));
            createForm.setAttribute('aria-busy', String(loading));
        };
        const attachments = [];
        let creating = false;
        let preparing = false;
        let preparationVersion = 0;
        const clearAttachments = () => {
            ++preparationVersion;
            if (preparing) find('[data-create-submit]').disabled = false;
            preparing = false;
            find('[data-create-preparing]').textContent = '';
            attachments.forEach((item) => { if (item.url) URL.revokeObjectURL(item.url); });
            attachments.length = 0;
            previews.replaceChildren();
        };
        const renderPreviews = () => {
            previews.replaceChildren();
            attachments.forEach((item, index) => {
                const card = document.createElement('div');
                card.className = 'relative shrink-0 rounded-xl border p-2 w-40';
                const name = document.createElement('p');
                name.className = 'pr-6 text-xs break-words';
                name.textContent = item.file.name;
                card.append(name);
                if (item.url) {
                    const media = document.createElement(item.file.type.startsWith('image/') ? 'img' : 'video');
                    media.src = item.url;
                    media.className = 'max-h-24 max-w-full my-2';
                    if (media.tagName === 'VIDEO') { media.controls = true; media.preload = 'metadata'; }
                    else media.alt = item.file.name;
                    card.append(media);
                }
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.setAttribute('aria-label', 'Remove ' + item.file.name);
                remove.title = 'Remove attachment';
                remove.innerHTML = '<svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>';
                remove.className = 'absolute right-1 top-1 z-10 flex h-6 w-6 items-center justify-center rounded-full bg-white text-gray-500 shadow-sm ring-1 ring-gray-200 hover:bg-red-50 hover:text-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-500 disabled:opacity-50';
                remove.addEventListener('click', () => {
                    if (creating) return;
                    if (item.url) URL.revokeObjectURL(item.url);
                    attachments.splice(index, 1);
                    renderPreviews();
                });
                card.append(remove);
                previews.append(card);
            });
        };
        ['document', 'media', 'camera'].forEach((kind) => {
            const picker = find('[data-create-files="' + kind + '"]');
            find('[data-create-pick="' + kind + '"]').addEventListener('click', () => {
                if (!creating) picker.click();
            });
            picker.addEventListener('change', async () => {
                const incoming = Array.from(picker.files);
                picker.value = '';
                if (creating || preparing) return;
                const version = preparationVersion;
                createError.textContent = '';
                try {
                    let files = prepareTicketAttachments(attachments.map(item => item.file), incoming, limits);
                    if (files instanceof Promise) {
                        preparing = true;
                        find('[data-create-preparing]').textContent = 'Preparing photos…';
                        find('[data-create-submit]').disabled = true;
                        files = await files;
                    }
                    if (version !== preparationVersion) return;
                    files.forEach((file) => attachments.push({ file, url: /^(image|video)\//.test(file.type) ? URL.createObjectURL(file) : null }));
                    renderPreviews();
                } catch (error) {
                    if (version === preparationVersion) createError.textContent = error.message;
                } finally {
                    if (version === preparationVersion && preparing) {
                        preparing = false;
                        find('[data-create-preparing]').textContent = '';
                        find('[data-create-submit]').disabled = false;
                    }
                }
            });
        });
        window.addEventListener('pagehide', clearAttachments);
        complaint.addEventListener('close', () => {
            if (preparing) clearAttachments();
        });
        find('[data-open-complaint]').addEventListener('click', () => {
            createError.textContent = '';
            if (creating || !beforeOpen()) return;
            createForm.reset();
            window.dispatchEvent(new CustomEvent('complaint-reset'));
            clearAttachments();
            complaint.showModal();
        });
        find('[data-cancel-complaint]').addEventListener('click', () => { if (!creating) complaint.close(); });
        find('[data-close-complaint]').addEventListener('click', () => { if (!creating) complaint.close(); });
        complaint.addEventListener('cancel', (event) => { if (creating) event.preventDefault(); });
        createForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (creating || preparing) return;
            createError.textContent = '';
            const body = new FormData(createForm);
            if (find('[data-lease-selection]') && !body.get('lease_id')) { createError.textContent = 'Please select a lease.'; return; }
            if (!String(body.get('subject') || '').trim()) { createError.textContent = 'Please enter a subject.'; return; }
            if (!String(body.get('details') || '').trim() && !attachments.length) { createError.textContent = 'Enter details or choose at least one attachment.'; return; }
            attachments.forEach((item) => body.append('attachments[]', item.file));
            creating = true;
            setLoading(true);
            toggleControls(createForm, true);
            try {
                const data = await request(createForm.action, { method: 'POST', body });
                complaint.close();
                createForm.reset();
                window.dispatchEvent(new CustomEvent('complaint-reset'));
                clearAttachments();
                if (onCreated) await onCreated(data);
                else window.location.assign(data.ticket.index_url);
            } catch (error) { createError.textContent = error.message; }
            finally { creating = false; toggleControls(createForm, false); setLoading(false); }
        });
    }

    function initIndex(root) {
        const viewport = window.visualViewport;
        const frame = root.closest('[data-chat-viewport]');
        if (viewport && frame) {
            const fitViewport = () => {
                if (viewport.scale !== 1) return;
                frame.style.setProperty('--chat-viewport-height', viewport.height + 'px');
                frame.style.setProperty('--chat-viewport-top', viewport.offsetTop + 'px');
            };
            fitViewport();
            viewport.addEventListener('resize', fitViewport);
            viewport.addEventListener('scroll', fitViewport);
            window.addEventListener('pageshow', fitViewport);
        }
        const find = (selector) => root.querySelector(selector);
        const list = find('[data-ticket-list]');
        const feedback = find('[data-page-feedback]');
        const host = find('[data-conversation-host]');
        const status = find('[data-conversation-feedback]');
        const retry = find('[data-retry-conversation]');
        const searchForm = find('[data-ticket-search]');
        let selected = root.dataset.selectedTicket || '';
        const active = host.querySelector('[data-ticket-chat]');
        const chat = initChat(active, false, true, () => refreshList(selectedUrl()), (ticketId, count) => {
            const scrollTop = list.scrollTop;
            list.querySelectorAll('[data-ticket-id]').forEach(link => {
                if (link.dataset.ticketId !== String(ticketId)) return;
                const badge = link.querySelector('[data-ticket-unread]');
                if (!badge) return;
                badge.textContent = count;
                badge.hidden = count === 0;
                badge.setAttribute('aria-label', count + ' unread messages');
            });
            list.scrollTop = scrollTop;
        });
        let requested = selected;
        let listSequence = 0;
        let selectionSequence = 0;
        let listUrl = new URL(window.location.href);
        const selectedUrl = () => {
            const url = new URL(listUrl);
            if (selected) url.searchParams.set('ticket', selected);
            else url.searchParams.delete('ticket');
            return url;
        };
        const writeUrl = (push = false) => {
            const url = selectedUrl();
            // Background list updates must preserve an open preview's history marker.
            const state = !push && url.href === window.location.href ? window.history.state : null;
            window.history[push ? 'pushState' : 'replaceState'](state, '', url);
        };
        const highlight = () => list.querySelectorAll('[data-ticket-id]').forEach((link) => link.setAttribute('aria-current', String(link.dataset.ticketId === selected)));
        const showPane = (show) => {
            find('[data-ticket-sidebar]').classList.toggle('hidden', show);
            find('[data-ticket-sidebar]').classList.toggle('flex', !show);
            find('[data-conversation-pane]').classList.toggle('hidden', !show);
            find('[data-conversation-pane]').classList.toggle('flex', show);
        };
        const canLeave = () => {
            if (chat?.isSending()) { feedback.textContent = 'Please wait until the message finishes sending.'; return false; }
            return !chat?.isDirty() || window.confirm('Discard the unsent message and attachments?');
        };
        const select = async (id, push = true, force = false, confirmed = false, readAfterDisplay = false) => {
            const sameConversation = !!id && id === selected;
            if (sameConversation && chat?.isSending()) {
                feedback.textContent = 'Please wait until the message finishes sending.';
                return false;
            }
            if (!id && id === selected && !force) {
                ++selectionSequence;
                requested = selected;
                chat.setSuspended(false);
                status.hidden = true;
                retry.hidden = true;
                showPane(!!id);
                writeUrl();
                return true;
            }
            if (!confirmed && !sameConversation && !canLeave()) return false;
            const sequence = ++selectionSequence;
            requested = id;
            retry.hidden = true;
            status.hidden = true;
            showPane(!!id);
            if (!id) {
                chat.clear();
                selected = '';
                highlight();
                writeUrl(push);
                return true;
            }
            chat.setSuspended(true);
            try {
                const url = new URL(root.dataset.ticketUrlTemplate.replace('__TICKET__', encodeURIComponent(id)), window.location.href);
                const data = await request(url);
                if (sequence !== selectionSequence) return false;
                // Commit the title, history and send endpoint together, without replacing the shell.
                chat.apply(data, { preserveDraft: sameConversation });
                selected = id;
                highlight();
                writeUrl(push && !sameConversation);
                if (readAfterDisplay && document.visibilityState === 'visible' && document.hasFocus()) {
                    const loadedIds = data.messages.filter(message => message.incoming && message.status === 'unread').map(message => message.id);
                    // Allow a paint of the new conversation before confirming the click's snapshot.
                    window.requestAnimationFrame(() => window.requestAnimationFrame(() => {
                        if (sequence === selectionSequence) chat.confirmRead(loadedIds);
                    }));
                }
            } catch (error) {
                if (sequence !== selectionSequence) return false;
                chat.setSuspended(false);
                status.textContent = 'Unable to open conversation. Please retry.';
                status.hidden = false;
                retry.hidden = false;
                writeUrl();
            }
            return true;
        };
        const refreshList = async (url) => {
            const sequence = ++listSequence;
            feedback.textContent = '';
            try {
                const data = await request(url);
                if (sequence !== listSequence) return false;
                // Capture at replacement time so scrolling during the request is preserved.
                const scrollTop = list.scrollTop;
                list.innerHTML = data.html;
                list.scrollTop = scrollTop;
                listUrl = new URL(url);
                const reason = find('[data-creation-reason]');
                if (reason) reason.textContent = data.creation_reason || '';
                if (reason) reason.hidden = !data.creation_reason;
                if (find('[data-open-complaint]')) find('[data-open-complaint]').disabled = !!data.creation_reason;
                highlight();
                writeUrl();
                feedback.textContent = '';
                return true;
            } catch (error) {
                if (sequence === listSequence) feedback.textContent = error.message;
                return false;
            }
        };
        initComplaint(root, async (data) => {
            // Opening the modal already confirmed discarding the current draft.

            const url = new URL(root.dataset.indexUrl);
            searchForm.reset();
            const searchInput = searchForm.querySelector('[name="search"]');
            if (searchInput) { searchInput.value = ''; searchInput.dispatchEvent(new Event('input', { bubbles: true })); }
            const selection = select(data.ticket.id, true, false, true);
            const refreshed = await refreshList(url);
            await selection;
            if (!refreshed) feedback.textContent = 'Complaint created. Refresh the list to see it.';
        }, () => canLeave());
        searchForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const url = new URL(root.dataset.indexUrl);
            const search = new FormData(searchForm).get('search');
            if (search) url.searchParams.set('search', search);
            await refreshList(url);
        });
        list.addEventListener('click', async (event) => {
            const link = event.target.closest('a');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (link.dataset.ticketId) await select(link.dataset.ticketId, true, false, false, true);
            else await refreshList(new URL(link.href));
        });
        retry.addEventListener('click', () => select(requested, false, true));
        host.addEventListener('click', (event) => {
            if (event.target.closest('[data-back-to-list]')) return select('');
        });
        window.addEventListener('popstate', async () => {
            const url = new URL(window.location.href);
            const id = url.searchParams.get('ticket') || '';
            if (!(await select(id, false))) { writeUrl(); return; }
            await refreshList(url);
        });
        window.addEventListener('beforeunload', (event) => {
            if (chat?.isDirty() || chat?.isSending()) { event.preventDefault(); event.returnValue = ''; }
        });
        // One serialized loop for the shared page, including the unopened subjects.
        let pollTimer, pollRequest = null, pollDelay = 1000, pageActive = true, resumeImmediately = false;
        const schedulePoll = (delay = pollDelay) => {
            clearTimeout(pollTimer);
            if (pageActive && document.visibilityState === 'visible') pollTimer = setTimeout(poll, delay);
        };
        const poll = async () => {
            if (pollRequest || !pageActive || document.visibilityState !== 'visible') return;
            if (root.getClientRects && !root.getClientRects().length) { schedulePoll(); return; }
            const selection = selectionSequence, listing = listSequence;
            const version = chat.syncVersion();
            const controller = new AbortController();
            pollRequest = controller;
            const timeout = setTimeout(() => controller.abort(), 20000);
            try {
                if (!chat.canSync()) return;
                const url = selectedUrl();
                url.searchParams.set('sync', '1');
                if (chat.cursor()) url.searchParams.set('cursor', chat.cursor());
                const data = await request(url, { signal: controller.signal, cache: 'no-store' });
                if (!pageActive || document.visibilityState !== 'visible' || selection !== selectionSequence
                    || listing !== listSequence || version !== chat.syncVersion() || !chat.canSync()) return;
                chat.merge(data);
                if (data.list_html !== null && data.list_html !== undefined) {
                    const top = list.scrollTop;
                    list.innerHTML = data.list_html;
                    list.scrollTop = top;
                    highlight();
                }
                pollDelay = 1000;
            } catch { pollDelay = Math.min(pollDelay * 2, 30000); }
            finally {
                clearTimeout(timeout);
                pollRequest = null;
                schedulePoll(resumeImmediately ? 0 : pollDelay);
                resumeImmediately = false;
            }
        };
        document.addEventListener('visibilitychange', () => {
            clearTimeout(pollTimer);
            if (document.visibilityState === 'visible') { resumeImmediately = !!pollRequest; schedulePoll(0); }
            else pollRequest?.abort();
        });
        window.addEventListener('pagehide', () => { pageActive = false; clearTimeout(pollTimer); pollRequest?.abort(); });
        window.addEventListener('pageshow', () => { pageActive = true; resumeImmediately = !!pollRequest; schedulePoll(0); });
        schedulePoll();
        highlight();
    }

    function initChat(root, load = true, switchable = false, onSent = async () => {}, onRead = () => {}) {
        if (chats.has(root)) return chats.get(root);
        const listeners = new AbortController();
        const on = (target, type, handler, options = {}) => target.addEventListener(type, handler, { ...options, signal: listeners.signal });
        let destroyed = false;
        let conversationVersion = 0;
        let syncCursor = root.querySelector('[data-sync-cursor]')?.value || '';
        let syncRevision = 0;
        let readUrl = root.dataset.readUrl;
        let sendUrl = root.dataset.sendUrl;
        const find = (selector) => root.querySelector(selector);
        const limits = JSON.parse(root.dataset.limits);
        const canAttach = root.dataset.canAttach !== 'false';
        const permitted = switchable || root.dataset.canSend === 'true';
        let empty = root.dataset.empty === 'true';
        const chatForm = find('[data-chat-form]');
        const chatError = find('[data-chat-error]');
        const history = find('[data-chat-messages]');
        let markReadUrl = root.dataset.markReadUrl || '';
        let displayedMessages = find('[data-initial-messages]')?.value ? JSON.parse(find('[data-initial-messages]').value) : Array.from(history.querySelectorAll('[data-message-id]')).map(row => ({
            sent_at: row.dataset.sentAt, date_key: row.dataset.dateKey, id: row.dataset.messageId, group_id: row.dataset.groupId, incoming: row.dataset.incoming === 'true', status: row.dataset.messageStatus,
        }));
        const groupMessages = (messages) => {
            const groups = [];
            messages.forEach(message => {
                const previous = groups.at(-1);
                if (message.group_id && message.sender_type !== 'system' && previous?.[0].group_id === message.group_id) previous.push(message);
                else groups.push([message]);
            });
            return groups;
        };
        const receiptLabel = (messages) => messages.every(message => message.status === 'read') ? 'Read'
            : messages.some(message => message.status === 'unread') ? 'Unread' : 'Read status unknown';
        const setPreviewData = (link, message, type) => {
            link.dataset.chatAttachmentPreview = '';
            link.dataset.previewType = type;
            link.dataset.previewName = type === 'pdf' ? 'PDF document' : (message.filename || (type === 'video' ? 'Video attachment' : 'Image attachment'));
            link.dataset.previewDate = message.sent_at || '';
        };
        const unreadSnapshot = (messages) => messages.filter(message => message.incoming && message.status === 'unread');
        let visitUnread = unreadSnapshot(displayedMessages);
        const confirmedReadIds = new Set();
        let readPending = false;
        let lastReadAttempt = 0;
        const canConfirmRead = () => !destroyed && !suspended && !empty && markReadUrl
            && document.visibilityState === 'visible' && document.hasFocus()
            && (!root.getClientRects || root.getClientRects().length > 0);
        const confirmRead = async (explicit = false, loadedIds = null) => {
            if (!canConfirmRead() || readPending || (!explicit && Date.now() - lastReadAttempt < 1000)) return;
            // Freeze the acknowledged IDs for this request.
            const allowedIds = loadedIds === null ? null : new Set(loadedIds);
            // A colleague may have already read a shared message. Acknowledge this
            // viewer's notification only after their own conversation interaction.
            const ids = displayedMessages.filter(message => message.incoming && ['unread', 'read'].includes(message.status))
                .map(message => message.id).filter(id => !confirmedReadIds.has(id) && (!allowedIds || allowedIds.has(id)));
            if (!ids.length) return;
            const version = conversationVersion;
            const endpoint = markReadUrl;
            readPending = true;
            ++syncRevision;
            lastReadAttempt = Date.now();
            try {
                for (let offset = 0; offset < ids.length; offset += 500) {
                    if (version !== conversationVersion || !canConfirmRead()) break;
                    const body = new FormData();
                    body.append('_token', new FormData(chatForm).get('_token'));
                    ids.slice(offset, offset + 500).forEach(id => body.append('message_ids[]', id));
                    const data = await request(endpoint, { method: 'POST', body });
                    if (version !== conversationVersion || destroyed) return;
                    const readIds = new Set(data.messages.filter(message => message.status === 'read').map(message => message.id));
                    readIds.forEach(id => confirmedReadIds.add(id));
                    displayedMessages.forEach(message => { if (readIds.has(message.id)) message.status = 'read'; });
                    history.querySelectorAll('[data-message-id]').forEach(row => {
                        if (readIds.has(row.dataset.messageId)) row.dataset.messageStatus = 'read';
                    });
                    if (Number.isInteger(data.unread_count) && data.unread_count >= 0) onRead(data.ticket_id, data.unread_count);
                    window.dispatchEvent(new CustomEvent('service-request-read'));
                }
            } catch { /* Keep unread state so a later viewing check can retry. */ }
            finally { if (version === conversationVersion) readPending = false; }
        };
        ['mouseenter', 'mousemove', 'pointerdown', 'touchstart'].forEach(type => on(history, type, (event) => {
            // Layout changes can generate an enter event under a stationary pointer.
            if ((type === 'mouseenter' || type === 'mousemove') && event.movementX === 0 && event.movementY === 0) return;
            return confirmRead();
        }, { passive: true }));
        let followBottom = true;
        const bottomButton = find('[data-chat-bottom]');
        const atBottom = () => history.scrollHeight - history.scrollTop - (history.clientHeight || 0) <= 24;
        const confirmVisibleNewMessages = () => {
            if (!canConfirmRead() || readPending || !atBottom() || !history.clientHeight) return;
            const unread = new Set(displayedMessages
                .filter(message => message.incoming && message.status === 'unread' && !confirmedReadIds.has(message.id))
                .map(message => message.id));
            if (!unread.size) return;
            const viewport = history.getBoundingClientRect();
            const visibleIds = [];
            for (const row of history.children) {
                if (!row.dataset.messageId) continue;
                const ids = JSON.parse(row.dataset.groupMessageIds || JSON.stringify([row.dataset.messageId]));
                if (!ids.some(id => unread.has(id))) continue;
                const bounds = row.getBoundingClientRect();
                const visibleHeight = Math.min(viewport.top + history.clientHeight, bounds.top + bounds.height)
                    - Math.max(viewport.top, bounds.top);
                if (bounds.height > 0 && visibleHeight >= Math.min(32, bounds.height / 2)) {
                    visibleIds.push(...ids.filter(id => unread.has(id)));
                }
            }
            if (visibleIds.length) return confirmRead(false, visibleIds);
        };
        const updateBottomButton = () => { if (bottomButton) bottomButton.hidden = empty || atBottom(); };
        let highlightedRow = null;
        let highlightTimer;
        const clearHighlight = () => {
            clearTimeout(highlightTimer);
            highlightedRow?.classList.toggle('chat-message-highlight', false);
            highlightedRow = null;
        };
        const jumpToReply = (event) => {
            const quote = event.target.closest('[data-reply-target]');
            if (!quote) return;
            event.preventDefault();
            if (quote.getAttribute('aria-disabled') === 'true') return;
            let row = Array.from(history.querySelectorAll('[data-message-id]')).find(row => row.dataset.messageId === quote.dataset.replyTarget);
            if (!row) { chatError.textContent = 'The original message is no longer available.'; return; }
            while (row.parentElement !== history && row.parentElement) row = row.parentElement;
            followBottom = false;
            const bounds = row.getBoundingClientRect();
            history.scrollTop = Math.max(0, Math.min(history.scrollHeight - history.clientHeight,
                history.scrollTop + bounds.top - history.getBoundingClientRect().top - Math.max(0, (history.clientHeight - bounds.height) / 2)));
            previousScrollTop = history.scrollTop;
            row.setAttribute('tabindex', '-1');
            row.focus({ preventScroll: true });
            clearHighlight();
            highlightedRow = row;
            row.classList.toggle('chat-message-highlight', true);
            highlightTimer = setTimeout(clearHighlight, 1800);
            updateBottomButton();
        };
        on(history, 'click', jumpToReply);
        on(history, 'keydown', event => { if (['Enter', ' '].includes(event.key)) jumpToReply(event); });
        let previousScrollTop = history.scrollTop || 0;
        const scrollToBottom = () => {
            if (destroyed) return;
            if (followBottom) {
                history.scrollTop = history.scrollHeight;
                previousScrollTop = history.scrollTop;
            }
            updateBottomButton();
        };
        on(bottomButton, 'click', () => { followBottom = true; scrollToBottom(); return confirmVisibleNewMessages(); });
        const stopFollowing = () => { followBottom = false; };
        on(history, 'wheel', (event) => { if (event.deltaY < 0) stopFollowing(); }, { passive: true });
        on(history, 'touchmove', stopFollowing, { passive: true });
        on(history, 'keydown', (event) => {
            if (['ArrowUp', 'PageUp', 'Home'].includes(event.key)) stopFollowing();
        });
        on(history, 'scroll', () => {
            if (history.scrollTop < previousScrollTop) stopFollowing();
            previousScrollTop = history.scrollTop;
            if (atBottom()) followBottom = true;
            updateBottomButton();
            return confirmVisibleNewMessages();
        }, { passive: true });
        on(history, 'load', scrollToBottom, { capture: true });
        on(history, 'loadedmetadata', scrollToBottom, { capture: true });
        on(window, 'resize', scrollToBottom);
        const contentResize = typeof ResizeObserver === 'undefined' ? null : new ResizeObserver(scrollToBottom);
        const watchContentHeight = () => {
            contentResize?.disconnect();
            contentResize?.observe(history);
            Array.from(history.children).forEach((child) => contentResize?.observe(child));
            scrollToBottom();
        };
        const pdfThumbnails = createPdfThumbnails(history);
        on(history, 'click', (event) => {
            const attachment = event.target.closest('[data-chat-attachment-preview]');
            if (!attachment || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            try {
                const type = attachment.dataset.previewType;
                if (!['image', 'pdf', 'video'].includes(type)) return;
                const url = new URL(attachment.href, window.location.href);
                if (!['http:', 'https:'].includes(url.protocol) || url.origin !== new URL(window.location.href).origin) return;
                const sent = attachment.dataset.previewDate ? new Date(attachment.dataset.previewDate) : null;
                const date = sent && !Number.isNaN(sent.getTime()) ? new Intl.DateTimeFormat('en-GB', {
                    timeZone: 'Asia/Kuala_Lumpur', day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
                }).format(sent) : '';
                root.dispatchEvent(new CustomEvent('chat-attachment-preview', { detail: { url: url.href, name: attachment.dataset.previewName || 'Attachment', date, type } }));
            } catch { /* Ignore malformed preview URLs. */ }
        });
        on(window, 'pagehide', () => pdfThumbnails.reset());
        on(window, 'pageshow', () => pdfThumbnails.scan());
        let dateTimer;
        const refreshDates = () => {
            history.querySelectorAll('[data-message-date]').forEach((label) => {
                label.textContent = dateLabel(label.dataset.messageDate);
                label.parentElement?.setAttribute('aria-label', label.textContent);
            });
            clearTimeout(dateTimer);
            const now = new Date();
            const midnight = new Date(messageDay(now) + 'T00:00:00+08:00').getTime() + 86400000;
            dateTimer = setTimeout(refreshDates, midnight - now.getTime() + 20);
        };
        on(document, 'visibilitychange', refreshDates);
        on(window, 'pageshow', refreshDates);
        on(window, 'pagehide', () => clearTimeout(dateTimer));
        refreshDates();
        const draft = find('[data-chat-draft]');
        const typingIndicator = find('[data-chat-typing]');
        let typingUrl = find('[data-chat-typing-url]')?.value || '';
        let lastTyping;
        let typingExpiry;
        const showTyping = (visible) => {
            clearTimeout(typingExpiry);
            if (!typingIndicator) return;
            if (typingIndicator.hidden === visible) {
                typingIndicator.hidden = !visible;
                scrollToBottom();
            }
            if (visible) typingExpiry = setTimeout(() => showTyping(false), 4500);
        };
        const sendTyping = () => {
            if (!typingUrl || !canSend || suspended || sending || destroyed || empty
                || document.visibilityState !== 'visible' || !draft.value.trim()
                || (lastTyping !== undefined && Date.now() - lastTyping < 2000)) return;
            const body = new FormData();
            const token = new FormData(chatForm).get('_token');
            if (!token) return;
            body.append('_token', token);
            lastTyping = Date.now();
            request(typingUrl, { method: 'POST', body }).catch(() => {});
        };
        on(window, 'pagehide', () => showTyping(false));
        on(document, 'visibilitychange', () => { if (document.visibilityState !== 'visible') showTyping(false); });
        const attachButton = find('[data-chat-attach]');
        const menu = find('[data-chat-attachment-menu]');
        const sendButton = find('[data-chat-send]');
        const pickers = ['document', 'media', 'camera'].map((kind) => find('[data-chat-files="' + kind + '"]'));
        const previews = find('[data-attachment-previews]');
        const dropzone = find('[data-chat-dropzone]');
        const attachments = [];
        let replyToId = null;
        const replyPreview = find('[data-chat-reply-preview]');
        const replySummary = (message, id = null, messages = displayedMessages) => {
            if (!message || message.sender_type === 'system') return { id, deleted: true, own: false, sender_label: 'Deleted message', text: 'This message is no longer available.' };
            const group = message.group_id ? messages.filter(part => part.group_id === message.group_id && part.sender_type !== 'system') : [message];
            const caption = group.find(part => !part.attachment_url);
            const files = group.filter(part => part.attachment_url).length;
            let text = message.attachment_url ? String(message.extension || 'File').toUpperCase() + ' attachment' : String(message.text || '').replace(/\s+/gu, ' ').trim();
            if (group.length > 1) text = (caption ? String(caption.text || '').replace(/\s+/gu, ' ').trim() : '') + (caption && files ? ' · ' : '') + (files ? files + ' attachment' + (files === 1 ? '' : 's') : '');
            const characters = Array.from(text);
            return { id: message.id, deleted: false, own: message.own === true, sender_label: message.sender_label || 'Unverified sender', text: characters.length > 180 ? characters.slice(0, 180).join('') + '…' : text };
        };
        const updateReplyPreview = () => {
            if (!replyPreview) return;
            replyPreview.hidden = !replyToId;
            if (!replyToId) return;
            const quote = replySummary(displayedMessages.find(message => message.id === replyToId), replyToId);
            find('[data-chat-reply-sender]').textContent = quote.deleted ? 'Original message deleted' : 'Replying to ' + (quote.own ? 'You' : quote.sender_label);
            find('[data-chat-reply-text]').textContent = quote.deleted ? 'Cancel this reply to send a new message. Your draft has been kept.' : quote.text;
        };
        let mutating = false;
        let preparing = false;
        let preparationVersion = 0;
        let activeAction = null;
        const actionForm = find('[data-message-action-form]');
        const actionText = find('[data-message-edit-text]');
        const actionError = find('[data-message-action-error]');
        const actionModal = find('[data-message-action-modal]')?.value || 'ticket-chat-message-action';
        const closeAction = () => {
            activeAction = null;
            window.dispatchEvent(new CustomEvent('close-modal', { detail: actionModal }));
        };
        const resetAction = () => {
            closeAction();
            mutating = false;
            toggleControls(actionForm, false);
            actionForm.dispatchEvent(new CustomEvent('form-loading', { bubbles: true, detail: false }));
        };
        let canSend = root.dataset.canSend === 'true' && !empty;
        let suspended = false;
        let sending = false;
        let readSequence = 0;
        let composing = false;
        let dragDepth = 0;
        const canQueueFiles = () => !destroyed && !empty && !sending && !mutating && !preparing && !suspended && canSend && canAttach;
        const resetDropzone = () => { dragDepth = 0; if (dropzone) dropzone.hidden = true; };
        const setMenu = (open, restoreFocus = false) => {
            menu.hidden = !open;
            attachButton.setAttribute('aria-expanded', String(open));
            if (restoreFocus) attachButton.focus();
        };
        const updateComposer = () => {
            toggleControls(chatForm, sending || mutating || suspended || !canSend);
            attachButton.hidden = !canAttach;
            attachButton.disabled = !canAttach || sending || mutating || preparing || suspended || !canSend;
            const replyMissing = replyToId && !displayedMessages.some(message => message.id === replyToId);
            sendButton.disabled = sending || mutating || preparing || suspended || !canSend || replyMissing || (!draft.value.trim() && !attachments.length);
            sendButton.setAttribute('aria-label', sending ? 'Sending message' : 'Send message');
            chatForm.setAttribute('aria-busy', String(sending));
            find('[data-chat-send-icon]').hidden = sending;
            find('[data-chat-loading]').hidden = !sending;
            if (!canSend || suspended) setMenu(false);
            if (!canQueueFiles()) resetDropzone();
            updateReplyPreview();
        };
        on(find('[data-chat-reply-cancel]'), 'click', () => {
            if (sending || mutating) return;
            replyToId = null;
            updateComposer();
            if (canSend && !suspended) draft.focus({ preventScroll: true });
        });
        on(window, 'pageshow', (event) => {
            if (!event.persisted || !mutating) return;
            ++conversationVersion;
            ++syncRevision;
            readPending = false;
            resetAction();
            updateComposer();
        });
        const resizeDraft = () => {
            draft.style.height = 'auto';
            draft.style.height = Math.min(draft.scrollHeight, 160) + 'px';
        };
        on(attachButton, 'click', () => {
            if (!sending && !suspended && canSend) setMenu(menu.hidden);
        });
        on(document, 'pointerdown', (event) => {
            if (!menu.contains(event.target) && !attachButton.contains(event.target)) setMenu(false);
        });
        on(document, 'keydown', (event) => {
            if (event.key === 'Escape' && !menu.hidden) {
                event.preventDefault();
                setMenu(false, true);
            }
        });
        on(document, 'focusin', (event) => {
            if (!menu.contains(event.target) && !attachButton.contains(event.target)) setMenu(false);
        });
        on(window, 'resize', resizeDraft);
        on(draft, 'input', () => { resizeDraft(); updateComposer(); sendTyping(); });
        on(draft, 'compositionstart', () => { composing = true; });
        on(draft, 'compositionend', () => { composing = false; });
        on(draft, 'keydown', (event) => {
            if (event.key !== 'Enter' || event.shiftKey || event.isComposing || composing || event.keyCode === 229) return;
            if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
            event.preventDefault();
            if (!sendButton.disabled) chatForm.requestSubmit();
        });
        const clearAttachments = () => {
            ++preparationVersion;
            preparing = false;
            find('[data-chat-preparing]').textContent = '';
            attachments.forEach((item) => { if (item.url) URL.revokeObjectURL(item.url); });
            attachments.length = 0;
            previews.replaceChildren();
            pickers.forEach((picker) => { picker.value = ''; });
            updateComposer();
        };
        const renderPreviews = () => {
            previews.replaceChildren();
            attachments.forEach((item, index) => {
                const card = document.createElement('div');
                card.className = 'relative shrink-0 rounded-xl border p-2 w-40';
                const name = document.createElement('p');
                name.className = 'pr-6 text-xs break-words';
                name.textContent = item.file.name + ' (' + (item.file.size / 1024 / 1024).toFixed(2) + ' MB)';
                card.append(name);
                if (item.url) {
                    const media = document.createElement(item.file.type.startsWith('image/') ? 'img' : 'video');
                    media.src = item.url;
                    media.className = 'max-h-24 max-w-full my-2';
                    if (media.tagName === 'VIDEO') { media.controls = true; media.preload = 'metadata'; }
                    else media.alt = item.file.name;
                    card.append(media);
                }
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.setAttribute('aria-label', 'Remove ' + item.file.name);
                remove.title = 'Remove attachment';
                remove.innerHTML = '<svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>';
                remove.className = 'absolute right-1 top-1 z-10 flex h-6 w-6 items-center justify-center rounded-full bg-white text-gray-500 shadow-sm ring-1 ring-gray-200 hover:bg-red-50 hover:text-red-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-500 disabled:opacity-50';
                remove.disabled = sending;
                on(remove, 'click', () => {
                    if (sending || suspended) return;
                    if (item.url) URL.revokeObjectURL(item.url);
                    attachments.splice(index, 1);
                    renderPreviews();
                    updateComposer();
                });
                card.append(remove);
                previews.append(card);
            });
        };
        const appendActions = (parent, message, overlay = false) => {
            if (!canSend || message.sender_type === 'system' || (!message.can_reply && !(message.own && message.delete_url))) return;
            const menu = document.createElement('details');
            menu.dataset.messageActions = '';
            menu.className = overlay ? 'absolute right-1 top-1 z-10 rounded-full bg-white/95 shadow-sm' : 'relative shrink-0';
            const summary = document.createElement('summary');
            summary.setAttribute('aria-label', 'Message actions');
            summary.className = 'flex h-7 w-7 cursor-pointer list-none items-center justify-center rounded-full text-gray-500 hover:bg-white hover:text-indigo-700 focus-visible:ring-2 focus-visible:ring-indigo-500 [&::-webkit-details-marker]:hidden';
            summary.innerHTML = '<svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>';
            const actions = document.createElement('div');
            actions.className = 'absolute right-0 z-40 mt-1 flex w-max gap-1 rounded-xl border border-gray-100 bg-white p-1 shadow-lg';
            const types = message.can_reply ? ['reply'] : [];
            if (message.own && message.update_url) types.push('edit');
            if (message.own && message.delete_url) types.push('delete');
            for (const type of types) {
                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.messageAction = type;
                button.dataset.actionMessageId = message.id;
                const label = type === 'reply' ? 'Reply to message' : (type === 'edit' ? 'Edit message' : 'Delete message');
                button.setAttribute('aria-label', label);
                button.title = type.charAt(0).toUpperCase() + type.slice(1);
                const path = type === 'edit'
                    ? 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z'
                    : (type === 'reply' ? 'm9 10-5 5 5 5M4 15h10a6 6 0 000-12h-2' : 'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16');
                button.innerHTML = '<svg aria-hidden="true" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="' + path + '"></path></svg>';
                button.className = 'flex h-11 w-11 items-center justify-center rounded-lg focus-visible:ring-2 ' + (type === 'delete' ? 'text-red-600 hover:bg-red-50 focus-visible:ring-red-500' : (type === 'reply' ? 'text-indigo-600 hover:bg-indigo-50 focus-visible:ring-indigo-500' : 'text-gray-700 hover:bg-indigo-50 focus-visible:ring-indigo-500'));
                actions.append(button);
            }
            menu.append(summary, actions);
            parent.append(menu);
        };
        const updateTicket = (ticket) => {
            canSend = permitted && !ticket.closed && ticket.can_send !== false;
            typingUrl = ticket.typing_url || '';
            if (ticket.closed) showTyping(false);
            if (!canSend) replyToId = null;
            find('[data-chat-subject]').textContent = ticket.subject;
            const maintenanceButton = find('[data-create-maintenance]');
            if (maintenanceButton) {
                maintenanceButton.hidden = !ticket.maintenance?.create_url;
                maintenanceButton.dataset.createUrl = ticket.maintenance?.create_url || '';
                maintenanceButton.dataset.contextUrl = ticket.maintenance?.context_url || '';
                maintenanceButton.title = ticket.maintenance?.reason || 'Create Maintenance';
            }
            find('[data-chat-context]').textContent = ticket.context || '';
            find('[data-chat-context]').hidden = !ticket.context;
            find('[data-chat-status]').textContent = String(ticket.status || '').toUpperCase();
            find('[data-chat-status]').className = 'mt-2 shrink-0 rounded-full px-3 py-1 text-xs font-semibold ' + (ticket.status_badge_class || '');
            find('[data-chat-status]').hidden = false;
            chatForm.hidden = !canSend;
            updateComposer();
            find('[data-chat-closed]').hidden = canSend;
            history.querySelectorAll('[data-message-actions]').forEach(menu => {
                menu.hidden = !canSend;
                if (!canSend) menu.open = false;
            });
            if (!canSend && activeAction && !mutating) closeAction();
        };
        const renderConversation = (data, newVisit = false, incremental = false) => {
            updateTicket(data.ticket);
            showTyping(!data.ticket.closed && data.opposite_typing === true);
            if (data.cursor && !incremental) syncCursor = data.cursor;
            const existing = new Map(Array.from(history.querySelectorAll('[data-message-id]')).map(row => [row.dataset.messageId, row]));
            if (incremental) {
                const known = new Map(displayedMessages.map(message => [message.id, message]));
                const ids = data.message_ids ? new Set(data.message_ids) : null;
                const removed = new Set(data.deleted_ids || []);
                const changed = new Set();
                const changedGroups = new Set();
                for (const [id, message] of known) {
                    if ((ids && !ids.has(id)) || removed.has(id)) { changed.add(id); if (message.group_id) changedGroups.add(message.group_id); known.delete(id); }
                }
                for (const message of data.messages) {
                    const previous = known.get(message.id);
                    if (!previous || (message.revision || 0) !== (previous.revision || 0)) {
                        changed.add(message.id);
                        if (message.group_id) changedGroups.add(message.group_id);
                        known.set(message.id, { ...message, status: previous?.status === 'read' ? 'read' : message.status });
                    }
                }
                // Quotes follow changes to their original message without keeping deleted text.
                for (const [id, message] of known) {
                    if (message.reply_to && (changed.has(message.reply_to.id) || changedGroups.has(known.get(message.reply_to.id)?.group_id))) {
                        known.set(id, { ...message, reply_to: replySummary(known.get(message.reply_to.id), message.reply_to.id, Array.from(known.values())) });
                        changed.add(id);
                    }
                }
                // Rebuild only groups whose content changed; keep unrelated media loaded.
                Array.from(history.children).forEach(row => {
                    if (!row.dataset.messageId) return;
                    const members = JSON.parse(row.dataset.groupMessageIds || JSON.stringify([row.dataset.messageId]));
                    if (members.some(id => changed.has(id)) || changedGroups.has(row.dataset.groupId)) {
                        row.remove();
                        members.forEach(id => existing.delete(id));
                    }
                });
                displayedMessages = Array.from(known.values()).sort((a, b) =>
                    String(a.sent_at || '').localeCompare(String(b.sent_at || '')) || String(a.id).localeCompare(String(b.id)));
                data = { ...data, messages: displayedMessages };
            } else displayedMessages = data.messages.map(message => ({ ...message }));
            updateComposer();
            const liveIds = new Set(displayedMessages.map(message => message.id));
            visitUnread = visitUnread.filter(message => liveIds.has(message.id));
            markReadUrl = data.ticket.mark_read_url || markReadUrl;
            if (newVisit) visitUnread = unreadSnapshot(displayedMessages);
            const savedScrollTop = history.scrollTop;
            contentResize?.disconnect();
            if (!incremental) {
                pdfThumbnails.reset();
                history.replaceChildren();
            } else {
                Array.from(history.children).filter(child => !child.dataset.messageId).forEach(child => child.remove());
            }
            if (!data.messages.length) {
                const empty = document.createElement('p');
                empty.textContent = 'No messages yet. Start the conversation below.';
                empty.className = 'text-center text-sm text-gray-500';
                history.append(empty);
            }
            let previousDate = null;
            // Insert around existing rows without detaching loaded media or PDFs.
            const anchors = new Map();
            let nextRow = null;
            if (incremental) [...data.messages].reverse().forEach(message => {
                nextRow = existing.get(message.id) || nextRow;
                anchors.set(message.id, nextRow);
            });
            groupMessages(data.messages).forEach((messageGroup) => {
                const message = messageGroup[0];
                const appendHistory = (node) => {
                    let anchor = anchors.get(message.id);
                    while (anchor && anchor.parentElement !== history) anchor = anchor.parentElement;
                    if (anchor) history.insertBefore(node, anchor);
                    else history.append(node);
                };
                const sent = message.sent_at ? new Date(message.sent_at) : null;
                const day = sent ? messageDay(sent) : message.date_key;
                const startsDay = day && day !== previousDate;
                const startsUnread = messageGroup.some(item => item.id && item.id === visitUnread[0]?.id);
                if (startsDay) {
                    const divider = document.createElement('div');
                    divider.className = 'flex items-center gap-3 py-2';
                    divider.setAttribute('role', 'separator');
                    divider.setAttribute('aria-label', dateLabel(day));
                    const label = document.createElement('span');
                    label.dataset.messageDate = day;
                    label.className = 'text-xs font-medium text-indigo-700';
                    label.textContent = dateLabel(day);
                    const line = () => { const el = document.createElement('span'); el.className = 'h-px flex-1 bg-indigo-100'; return el; };
                    divider.append(line(), label);
                    if (startsUnread) {
                        divider.dataset.unreadDivider = '';
                        const unread = document.createElement('span');
                        unread.className = 'text-xs font-medium text-indigo-700';
                        unread.textContent = visitUnread.length + ' unread messages';
                        // A single separator carries both date and unread boundary.
                        divider.append(unread);
                    }
                    divider.append(line());
                    appendHistory(divider);
                    previousDate = day;
                }
                const own = message.own === true;
                if (startsUnread && !startsDay) {
                    const divider = document.createElement('div');
                    divider.dataset.unreadDivider = '';
                    divider.className = 'flex items-center gap-3 py-2';
                    divider.setAttribute('role', 'separator');
                    const label = document.createElement('span');
                    label.className = 'text-xs font-medium text-indigo-700';
                    label.textContent = visitUnread.length + ' unread messages';
                    const line = () => { const el = document.createElement('span'); el.className = 'h-px flex-1 bg-indigo-100'; return el; };
                    divider.append(line(), label, line());
                    appendHistory(divider);
                }
                if (incremental && existing.has(message.id)) return;
                const row = document.createElement('div');
                row.dataset.messageId = message.id;
                row.dataset.incoming = String(message.incoming === true);
                row.dataset.messageStatus = message.status || '';
                row.dataset.groupId = message.group_id || '';
                row.dataset.groupMessageIds = JSON.stringify(messageGroup.map(item => item.id));
                const deletionNotice = message.deletion_notice === true;
                const system = message.sender_type === 'system' && !deletionNotice;
                row.className = system ? 'flex justify-center' : (own ? 'flex justify-end' : 'flex justify-start');
                const bubble = document.createElement('article');
                const attachmentCount = messageGroup.filter(item => item.attachment_url).length;
                bubble.className = system ? 'w-full max-w-2xl rounded-2xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-slate-900'
                    : (own ? 'max-w-[85%] rounded-2xl bg-indigo-100 px-4 py-3 text-slate-900' : 'max-w-[85%] rounded-2xl bg-white border px-4 py-3 text-slate-900');
                const heading = document.createElement('div');
                heading.className = 'mb-1 flex items-center gap-1';
                const label = document.createElement('p');
                label.className = 'text-xs text-gray-500';
                const displayTime = !deletionNotice && sent
                    ? new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Kuala_Lumpur', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(sent)
                    : message.created_at || '';
                label.textContent = (own && !deletionNotice ? 'You' : (message.sender_label || 'Unverified sender')) + ' · ' + displayTime;
                heading.append(label);
                const headerAction = messageGroup.find(item => !item.attachment_url) || message;
                if (headerAction) appendActions(heading, headerAction);
                bubble.append(heading);
                if (message.reply_to) {
                    const quote = document.createElement('blockquote');
                    quote.dataset.messageQuote = '';
                    quote.dataset.replyTarget = message.reply_to.id;
                    quote.setAttribute('role', 'button');
                    quote.setAttribute('tabindex', '0');
                    quote.setAttribute('aria-label', 'Go to replied message');
                    quote.setAttribute('aria-disabled', String(message.reply_to.deleted === true));
                    quote.className = 'mb-2 cursor-pointer rounded-lg border-l-4 border-indigo-400 bg-indigo-50/80 px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-indigo-500';
                    const sender = document.createElement('p');
                    sender.className = 'font-semibold text-indigo-700';
                    sender.textContent = message.reply_to.own ? 'You' : message.reply_to.sender_label;
                    const excerpt = document.createElement('p');
                    excerpt.className = 'line-clamp-2 break-words text-gray-600';
                    excerpt.textContent = message.reply_to.text;
                    quote.append(sender, excerpt);
                    bubble.append(quote);
                }
                let attachmentGrid;
                if (attachmentCount) {
                    attachmentGrid = document.createElement('div');
                    attachmentGrid.dataset.chatAttachmentGrid = '';
                    attachmentGrid.className = 'chat-attachment-grid';
                    attachmentGrid.style.setProperty('--chat-attachment-columns', String(Math.min(attachmentCount, 4)));
                    bubble.append(attachmentGrid);
                }
                [...messageGroup].sort((left, right) => Number(!!right.attachment_url) - Number(!!left.attachment_url)).forEach((message) => {
                    const content = messageGroup.length > 1 || message.attachment_url ? document.createElement('div') : bubble;
                    if (content !== bubble) {
                        content.className = message.attachment_url ? 'relative chat-attachment-tile' : 'relative mt-2 space-y-2';
                        if (message.id !== messageGroup[0].id) {
                            content.dataset.messageId = message.id;
                            content.dataset.groupId = message.group_id;
                            content.dataset.incoming = String(message.incoming === true);
                            content.dataset.messageStatus = message.status || '';
                            content.dataset.sentAt = message.sent_at || '';
                            content.dataset.dateKey = message.date_key || '';
                        }
                        if (message.attachment_url) attachmentGrid.append(content);
                        else bubble.append(content);
                    }
                    if (message.attachment_url) {
                        const extension = message.extension;
                        if (extension === 'pdf') {
                            const card = document.createElement('div');
                            card.dataset.pdfUrl = message.attachment_url;
                            card.className = 'w-40 max-w-full';
                            const open = document.createElement('a');
                            open.href = message.attachment_url;
                            open.target = '_blank';
                            open.rel = 'noopener';
                            open.setAttribute('aria-label', 'Open PDF preview');
                            setPreviewData(open, message, 'pdf');
                            open.className = 'block rounded-lg border border-indigo-200 bg-white p-2';
                            const canvas = document.createElement('canvas');
                            canvas.dataset.pdfCanvas = '';
                            canvas.hidden = true;
                            canvas.className = 'mx-auto max-w-full';
                            canvas.style.maxHeight = '160px';
                            canvas.setAttribute('aria-label', 'PDF first page');
                            const fallback = document.createElement('span');
                            fallback.dataset.pdfFallback = '';
                            fallback.className = 'flex h-28 items-center justify-center gap-2 text-indigo-700';
                            fallback.innerHTML = '<svg aria-hidden="true" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z M14 2v6h6 M8 13h8 M8 17h5"/></svg>PDF';
                            open.append(canvas, fallback);
                            card.append(open);
                            content.append(card);
                        }
                        if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'mov'].includes(extension)) {
                            const image = ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(extension);
                            const media = document.createElement(image ? 'img' : 'video');
                            media.src = message.attachment_url;
                            media.className = 'chat-attachment-thumbnail';
                            if (image) { media.alt = 'Ticket attachment'; media.loading = 'lazy'; }
                            else { media.muted = true; media.playsInline = true; media.preload = 'metadata'; }
                            const open = document.createElement('a');
                            open.href = message.attachment_url;
                            open.target = '_blank';
                            open.rel = 'noopener';
                            open.setAttribute('aria-label', image ? 'Open image preview' : 'Open video preview');
                            setPreviewData(open, message, image ? 'image' : 'video');
                            open.className = image ? 'block' : 'relative block';
                            open.append(media);
                            if (!image) {
                                const play = document.createElement('span');
                                play.className = 'pointer-events-none absolute inset-0 flex items-center justify-center rounded-lg bg-black/20';
                                play.innerHTML = '<svg aria-hidden="true" class="h-9 w-9 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="m8 5 11 7-11 7z"/></svg>';
                                open.append(play);
                            }
                            content.append(open);
                        }
                        if (!['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'mp4', 'webm', 'mov'].includes(extension)) {
                            const download = document.createElement('a');
                            download.href = message.attachment_url + '?download=1';
                            download.textContent = 'Download ' + extension.toUpperCase() + ' attachment';
                            download.className = 'inline-block mt-2 text-sm text-indigo-700 underline';
                            content.append(download);
                        }
                    } else {
                        const text = document.createElement(system ? 'div' : 'p');
                        text.className = system ? 'space-y-1 text-sm break-words' : 'text-sm whitespace-pre-wrap break-words';
                        if (system) {
                            const lines = String(message.text || '').split(/\r?\n/);
                            const noticeStatus = message.maintenance_status;
                            const statusLine = noticeStatus ? lines.findIndex(line => line === 'Status: ' + noticeStatus.charAt(0).toUpperCase() + noticeStatus.slice(1)) : -1;
                            lines.forEach((line, index) => {
                                if (index === statusLine) return;
                                const paragraph = document.createElement('p');
                                paragraph.className = index === 0 ? 'flex flex-wrap items-center gap-2 whitespace-pre-wrap' : 'whitespace-pre-wrap';
                                const field = line.match(/^(Reference|Issue|Quantity|Lease|Status|Description):\s?(.*)$/);
                                if (index === 0 || field) {
                                    const label = document.createElement('strong');
                                    label.textContent = index === 0 ? line : field[1] + ':';
                                    paragraph.append(label);
                                    if (index === 0 && noticeStatus) {
                                        const badge = document.createElement('span');
                                        badge.className = 'shrink-0 rounded-full px-3 py-1 text-xs font-semibold ' + (message.maintenance_status_class || '');
                                        badge.textContent = noticeStatus.toUpperCase();
                                        paragraph.append(badge);
                                    }
                                    if (index !== 0) {
                                        const value = document.createElement('span');
                                        value.textContent = ' ' + field[2];
                                        paragraph.append(value);
                                    }
                                } else paragraph.textContent = line;
                                text.append(paragraph);
                            });
                        } else text.textContent = message.text;
                        content.append(text);
                        if (!system && !deletionNotice && message.revision > 0) {
                            const edited = document.createElement('span');
                            edited.className = 'text-xs text-gray-500';
                            edited.textContent = 'Edited';
                            content.append(edited);
                        }
                    }
                    if (message.maintenance_evidence?.length) {
                        const evidence = document.createElement('details');
                        evidence.className = 'mt-3 border-t border-indigo-100 pt-2';
                        const summary = document.createElement('summary');
                        summary.className = 'cursor-pointer text-sm font-semibold text-indigo-700';
                        summary.textContent = 'Completion evidence (' + message.maintenance_evidence.length + ')';
                        const files = document.createElement('ul');
                        files.className = 'mt-2 space-y-2';
                        for (const file of message.maintenance_evidence) {
                            const item = document.createElement('li');
                            item.className = 'text-sm break-words';
                            const open = document.createElement('a');
                            open.href = file.url;
                            open.target = '_blank';
                            open.rel = 'noopener';
                            open.className = 'text-indigo-700 underline';
                            open.textContent = file.filename;
                            const download = document.createElement('a');
                            download.href = file.url + '?download=1';
                            download.className = 'ms-2 text-indigo-700 underline';
                            download.textContent = 'Download';
                            item.append(open, download);
                            files.append(item);
                        }
                        evidence.append(summary, files);
                        content.append(evidence);
                    }
                });
                if (own && !deletionNotice) {
                    const receipt = document.createElement('p');
                    receipt.dataset.readReceipt = '';
                    receipt.className = 'mt-1 text-right text-xs text-gray-500';
                    receipt.textContent = receiptLabel(messageGroup);
                    bubble.append(receipt);
                }
                row.append(bubble);
                appendHistory(row);
            });
            if (!followBottom) history.scrollTop = savedScrollTop;
            watchContentHeight();
            pdfThumbnails.scan();
        };
        const closeMessageMenus = () => {
            history.querySelectorAll('[data-message-actions]').forEach(menu => {
                menu.open = false;
                const panel = menu.children[1];
                if (panel) for (const property of ['position', 'left', 'top', 'right', 'marginTop']) panel.style[property] = '';
            });
        };
        on(history, 'contextmenu', event => {
            if (destroyed || !canSend || sending || mutating || preparing || suspended) return;
            const bubble = event.target.closest('article');
            if (!bubble || !history.contains(bubble)) return;
            let row = bubble.closest('[data-message-id]');
            while (row?.parentElement && row.parentElement !== history) row = row.parentElement;
            const menu = row?.querySelector('[data-message-actions]');
            if (!menu || menu.hidden) return;
            event.preventDefault();
            closeMessageMenus();
            menu.open = true;
            const panel = menu.children[1];
            panel.style.position = 'fixed';
            panel.style.right = 'auto';
            panel.style.marginTop = '0';
            const bounds = panel.getBoundingClientRect();
            const origin = bubble.getBoundingClientRect();
            const left = event.clientX || origin.left || 8;
            const top = event.clientY || origin.top || 8;
            panel.style.left = Math.max(8, Math.min(left, (window.innerWidth || 1024) - (bounds.width || 160) - 8)) + 'px';
            panel.style.top = Math.max(8, Math.min(top, (window.innerHeight || 768) - bounds.height - 8)) + 'px';
            panel.querySelector('[data-message-action]')?.focus({ preventScroll: true });
        });
        on(history, 'scroll', closeMessageMenus, { passive: true });
        on(window, 'resize', closeMessageMenus);
        on(document, 'keydown', event => { if (event.key === 'Escape') closeMessageMenus(); });
        on(history, 'toggle', event => {
            if (event.target.dataset.messageActions !== undefined && !event.target.open) {
                const panel = event.target.children[1];
                if (panel) for (const property of ['position', 'left', 'top', 'right', 'marginTop']) panel.style[property] = '';
            }
        }, { capture: true });
        on(document, 'pointerdown', (event) => {
            history.querySelectorAll('[data-message-actions]').forEach(menu => {
                if (!menu.contains(event.target)) menu.open = false;
            });
        });
        on(root, 'chat-message-action-closed', () => { if (!mutating) activeAction = null; });
        on(history, 'click', (event) => {
            const button = event.target.closest('[data-message-action]');
            if (!button) return;
            event.preventDefault();
            if (destroyed || !canSend || sending || mutating || suspended) return;
            const message = displayedMessages.find(message => message.id === button.dataset.actionMessageId);
            const type = button.dataset.messageAction;
            if (type === 'reply') {
                if (!message?.can_reply || message.sender_type === 'system') return;
                history.querySelectorAll('[data-message-actions]').forEach(menu => { menu.open = false; });
                const group = message.group_id ? displayedMessages.filter(part => part.group_id === message.group_id && part.sender_type !== 'system') : [message];
                replyToId = (group.find(part => !part.attachment_url) || group[0]).id;
                updateComposer();
                draft.focus({ preventScroll: true });
                return;
            }
            if (!message?.own || message.sender_type === 'system' || !message.delete_url || !['edit', 'delete'].includes(type)) return;
            if (type === 'edit' && (!message.update_url || message.attachment_url)) return;
            history.querySelectorAll('[data-message-actions]').forEach(menu => { menu.open = false; });
            activeAction = { id: message.id, type };
            const editing = type === 'edit';
            actionText.value = message.text || '';
            actionText.disabled = !editing;
            find('[data-message-action-title]').textContent = editing ? 'Edit message' : 'Delete message?';
            find('[data-message-edit-fields]').hidden = !editing;
            find('[data-message-delete-warning]').hidden = editing;
            find('[data-message-delete-warning]').textContent = 'This will delete this message, including its text and all attachments.';
            find('[data-message-action-save]').hidden = !editing;
            find('[data-message-action-delete]').hidden = editing;
            actionError.textContent = '';
            window.dispatchEvent(new CustomEvent('open-modal', { detail: actionModal }));
            (editing ? actionText : find('[data-message-action-delete]')).focus({ preventScroll: true });
        });
        on(find('[data-message-action-cancel]'), 'click', () => { if (!mutating) closeAction(); });
        on(actionForm, 'submit', async (event) => {
            event.preventDefault();
            if (!activeAction || destroyed || mutating || sending || !canSend || suspended) return;
            const message = displayedMessages.find(message => message.id === activeAction.id);
            const editing = activeAction.type === 'edit';
            const url = editing ? message?.update_url : message?.delete_url;
            if (!url || !message.own || message.sender_type === 'system') return;
            if (editing && !actionText.value.trim()) { actionError.textContent = 'Please enter a non-empty text message.'; return; }
            const body = new FormData();
            body.append('_token', new FormData(chatForm).get('_token'));
            body.append('_method', editing ? 'PATCH' : 'DELETE');
            if (editing) {
                body.append('items[0][type]', 'text');
                body.append('items[0][text]', actionText.value);
            }
            const version = conversationVersion;
            const isCurrent = () => !destroyed && version === conversationVersion;
            mutating = true;
            ++syncRevision;
            actionError.textContent = '';
            actionForm.dispatchEvent(new CustomEvent('form-loading', { bubbles: true, detail: true }));
            toggleControls(actionForm, true);
            updateComposer();
            try {
                const data = await request(url, { method: 'POST', body });
                if (!isCurrent()) return;
                renderConversation(data, false, true);
                closeAction();
                await onSent();
            } catch (error) {
                if (!isCurrent()) return;
                actionError.textContent = error.message;
                if (error.status === 403) {
                    chatError.textContent = error.message;
                    try {
                        const data = await request(readUrl);
                        if (isCurrent()) { updateTicket(data.ticket); if (!canSend) closeAction(); }
                    } catch { /* Preserve the error and editor for retry. */ }
                }
            } finally {
                if (isCurrent()) {
                    mutating = false;
                    ++syncRevision;
                    actionForm.dispatchEvent(new CustomEvent('form-loading', { bubbles: true, detail: false }));
                    toggleControls(actionForm, false);
                    actionText.disabled = !editing;
                    updateComposer();
                }
            }
        });
        const loadConversation = async () => {
            const sequence = ++readSequence;
            const data = await request(readUrl);
            if (!destroyed && sequence === readSequence) renderConversation(data, true);
        };
        const queueFiles = async (incoming) => {
            if (!canQueueFiles() || !incoming.length) return false;
            const version = preparationVersion;
            chatError.textContent = '';
            try {
                let files = prepareTicketAttachments(attachments.map(item => item.file), incoming, limits);
                if (files instanceof Promise) {
                    preparing = true;
                    find('[data-chat-preparing]').textContent = 'Preparing photos…';
                    updateComposer();
                    files = await files;
                }
                if (version !== preparationVersion || destroyed || !canSend || sending || mutating || suspended) return false;
                files.forEach((file) => attachments.push({ file, url: /^(image|video)\//.test(file.type) ? URL.createObjectURL(file) : null }));
                renderPreviews();
                return true;
            } catch (error) {
                if (version === preparationVersion) chatError.textContent = error.message;
                return false;
            } finally {
                if (version === preparationVersion) {
                    preparing = false;
                    find('[data-chat-preparing]').textContent = '';
                    updateComposer();
                }
            }
        };
        const isFileDrag = (event) => Array.from(event.dataTransfer?.types || []).includes('Files')
            || Array.from(event.dataTransfer?.items || []).some(item => item.kind === 'file')
            || !!event.dataTransfer?.files?.length;
        on(root, 'dragenter', (event) => {
            if (!isFileDrag(event)) return;
            event.preventDefault();
            if (!canQueueFiles()) return;
            dragDepth++;
            if (dropzone) dropzone.hidden = false;
        });
        on(root, 'dragover', (event) => {
            if (!isFileDrag(event)) return;
            event.preventDefault();
            event.dataTransfer.dropEffect = canQueueFiles() ? 'copy' : 'none';
            if (dropzone) dropzone.hidden = !canQueueFiles();
        });
        on(root, 'dragleave', () => {
            dragDepth = Math.max(0, dragDepth - 1);
            if (!dragDepth) resetDropzone();
        });
        on(root, 'drop', async (event) => {
            if (!isFileDrag(event)) return;
            event.preventDefault();
            resetDropzone();
            if (!canQueueFiles()) return;
            if (Array.from(event.dataTransfer.items || []).some(item => item.webkitGetAsEntry?.()?.isDirectory)) {
                chatError.textContent = 'Folders cannot be attached. Drop individual files instead.';
                return;
            }
            if (await queueFiles(Array.from(event.dataTransfer.files || []))) draft.focus({ preventScroll: true });
        });
        on(document, 'drop', resetDropzone);
        on(document, 'keydown', (event) => { if (event.key === 'Escape') resetDropzone(); });
        on(window, 'dragend', resetDropzone);
        on(window, 'blur', resetDropzone);
        on(window, 'pagehide', resetDropzone);
        ['document', 'media', 'camera'].forEach((kind, index) => {
            const picker = pickers[index];
            on(find('[data-chat-pick="' + kind + '"]'), 'click', () => {
                if (destroyed || sending || suspended || !canSend) return;
                setMenu(false, true);
                picker.click();
            });
            on(picker, 'change', () => {
                if (destroyed || sending || suspended || !canSend) return;
                const pending = queueFiles(Array.from(picker.files));
                picker.value = '';
                return pending;
            });
        });
        on(chatForm, 'submit', async (event) => {
            event.preventDefault();
            if (destroyed || sending || mutating || preparing || suspended || !canSend) return;
            if (replyToId && !displayedMessages.some(message => message.id === replyToId)) return;
            chatError.textContent = '';
            const items = [];
            if (draft.value.trim()) items.push({ type: 'text', text: draft.value });
            attachments.forEach((item) => items.push({ type: 'file', file: item.file }));
            if (!items.length) { chatError.textContent = 'Enter a message or choose an attachment.'; return; }
            const body = new FormData(chatForm);
            if (replyToId) body.append('reply_to_id', replyToId);
            items.forEach((item, index) => {
                body.append('items[' + index + '][type]', item.type);
                body.append('items[' + index + '][' + (item.type === 'text' ? 'text' : 'file') + ']', item.type === 'text' ? item.text : item.file);
            });
            sending = true;
            const sendVersion = conversationVersion;
            const isCurrentSend = () => !destroyed && sendVersion === conversationVersion;
            let sent = false;
            setMenu(false);
            ++readSequence;
            toggleControls(chatForm, true);
            updateComposer();
            try {
                const data = await request(sendUrl, { method: 'POST', body });
                if (!isCurrentSend()) return;
                // A successful own send starts a new bottom-follow session, even after reading older messages.
                followBottom = true;
                ++syncRevision;
                renderConversation(data, false, true);
                replyToId = null;
                draft.value = '';
                resizeDraft();
                clearAttachments();
                scrollToBottom();
                sent = true;
                await onSent();
            } catch (error) {
                if (!isCurrentSend()) return;
                if (error.status === 419) {
                    const title = document.createElement('strong');
                    title.textContent = 'Your message wasn’t sent.';
                    const guidance = document.createElement('span');
                    guidance.textContent = ' Copy any unsent text before refreshing the page, then try again.';
                    chatError.replaceChildren(title, guidance);
                    return;
                }
                chatError.textContent = error.status ? error.message : 'The connection failed. Refresh this conversation before retrying to avoid duplicate messages.';
                if (error.status === 403) {
                    try {
                        const data = await request(readUrl);
                        // Refresh closed/permission UI without replacing messages, PDFs or the scroll position.
                        if (isCurrentSend()) updateTicket(data.ticket);
                    } catch { /* Keep the error and draft. */ }
                }
            } finally {
                if (isCurrentSend()) {
                    sending = false;
                    toggleControls(chatForm, !canSend);
                    updateComposer();
                    if (sent && canSend && !suspended && document.visibilityState === 'visible' && document.hasFocus()) {
                        draft.focus({ preventScroll: true });
                    }
                }
            }
        });
        updateComposer();
        resizeDraft();
        on(window, 'pagehide', clearAttachments);
        const api = {
            cursor: () => syncCursor,
            syncVersion: () => syncRevision + ':' + conversationVersion,
            canSync: () => !destroyed && !suspended && !sending && !mutating && !readPending,
            merge: (data) => {
                syncCursor = data.cursor || syncCursor;
                if (data.ticket) {
                    updateTicket(data.ticket);
                    showTyping(!data.ticket.closed && data.opposite_typing === true);
                    const known = new Map(displayedMessages.map(message => [message.id, message]));
                    const liveIds = data.message_ids ? new Set(data.message_ids) : null;
                    if ((liveIds && displayedMessages.some(message => !liveIds.has(message.id))) || (data.deleted_ids || []).some(id => known.has(id)) || data.messages.some(message => !known.has(message.id)
                        || (message.revision || 0) !== (known.get(message.id).revision || 0))) {
                        followBottom = history.scrollHeight - history.scrollTop - history.clientHeight < 80;
                        renderConversation(data, false, true);
                    }
                }
                // A cache-expiry resync may carry a receipt on an already known
                // message body. Merge it too, without replacing that message node.
                const receipts = new Map([...data.messages, ...(data.receipts || [])]
                    .filter(message => message.status !== undefined).map(message => [message.id, message.status]));
                displayedMessages.forEach(message => {
                    if (receipts.has(message.id) && message.status !== 'read') message.status = receipts.get(message.id);
                });
                history.querySelectorAll('[data-message-id]').forEach(row => {
                    if (!receipts.has(row.dataset.messageId) || row.dataset.messageStatus === 'read') return;
                    row.dataset.messageStatus = receipts.get(row.dataset.messageId);
                });
                const states = new Map(displayedMessages.map(message => [message.id, message]));
                history.querySelectorAll('[data-message-id]').forEach(row => {
                    const receipt = row.querySelector('[data-read-receipt]');
                    if (receipt) receipt.textContent = receiptLabel(JSON.parse(row.dataset.groupMessageIds || JSON.stringify([row.dataset.messageId])).map(id => states.get(id) || {}));
                });
                if (activeAction && !mutating && !states.has(activeAction.id)) closeAction();
                if (data.ticket) return confirmVisibleNewMessages();
            },
            confirmRead: (loadedIds = null) => confirmRead(true, loadedIds),
            setSuspended: (value) => { ++syncRevision; suspended = value; updateComposer(); },
            apply: (data, { preserveDraft = false } = {}) => {
                lastTyping = undefined;
                showTyping(false);
                clearHighlight();
                resetAction();
                ++conversationVersion;
                confirmedReadIds.clear();
                readPending = false;
                lastReadAttempt = 0;
                sending = false;
                ++readSequence;
                followBottom = true;
                empty = false;
                root.dataset.empty = 'false';
                suspended = false;
                readUrl = data.ticket.show_url;
                markReadUrl = data.ticket.mark_read_url || '';
                sendUrl = data.ticket.reply_url;
                root.dataset.readUrl = readUrl;
                root.dataset.sendUrl = sendUrl;
                chatForm.action = sendUrl;
                if (!preserveDraft) {
                    replyToId = null;
                    draft.value = '';
                    clearAttachments();
                }
                chatError.textContent = '';
                renderConversation(data, true);
                resizeDraft();
            },
            clear: () => {
                lastTyping = undefined;
                typingUrl = '';
                showTyping(false);
                clearHighlight();
                if (bottomButton) bottomButton.hidden = true;
                resetAction();
                ++conversationVersion;
                confirmedReadIds.clear();
                readPending = false;
                markReadUrl = '';
                replyToId = null;
                syncCursor = '';
                displayedMessages = [];
                visitUnread = [];
                sending = false;
                ++readSequence;
                empty = true;
                root.dataset.empty = 'true';
                const maintenanceButton = find('[data-create-maintenance]');
                if (maintenanceButton) { maintenanceButton.hidden = true; maintenanceButton.dataset.createUrl = ''; }
                suspended = false;
                canSend = false;
                readUrl = '';
                sendUrl = '';
                root.dataset.readUrl = '';
                root.dataset.sendUrl = '';
                chatForm.action = '';
                draft.value = '';
                clearAttachments();
                chatError.textContent = '';
                find('[data-chat-subject]').textContent = 'Customer Service';
                find('[data-chat-context]').textContent = '';
                find('[data-chat-context]').hidden = true;
                find('[data-chat-status]').textContent = '';
                find('[data-chat-status]').hidden = true;
                find('[data-chat-closed]').hidden = true;
                chatForm.hidden = false;
                const prompt = document.createElement('p');
                prompt.className = 'h-full flex items-center justify-center text-sm text-gray-500';
                prompt.textContent = 'Select a conversation';
                pdfThumbnails.reset();
                history.replaceChildren(prompt);
                resizeDraft();
            },

            isDirty: () => !!draft.value.trim() || attachments.length > 0 || preparing || !!activeAction || !!replyToId,
            isSending: () => sending || mutating,
            destroy: () => {
                showTyping(false);
                clearHighlight();
                resetAction();
                ++conversationVersion;
                destroyed = true;
                ++readSequence;
                listeners.abort();
                clearTimeout(dateTimer);
                pdfThumbnails.destroy();
                contentResize?.disconnect();
                clearAttachments();
                chats.delete(root);
            },
        };
        chats.set(root, api);
        pdfThumbnails.scan();
        if (!load) watchContentHeight();
        if (load) loadConversation().catch((error) => { if (!destroyed) chatError.textContent = error.message; });
        return api;
    }
});
