export function notificationDropdown(options) {
    return {
        open: false, notifications: [], pending: {}, readAllBusy: false, error: '',
        init() { return this.fetchNotifications(); },
        updateBadge() {
            window.dispatchEvent(new CustomEvent('anysio-notification-count', {
                detail: { count: this.notifications.filter(item => !item.is_read).length },
            }));
        },
        async fetchNotifications() {
            try {
                const response = await fetch(options.indexUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                if (!response.ok) throw new Error();
                const items = await response.json();
                if (!Array.isArray(items)) throw new Error();
                this.notifications = items;
                this.error = '';
                this.updateBadge();
            } catch { this.error = 'Unable to load notifications. Please refresh and try again.'; }
        },
        safeUrl(item) {
            if (typeof item.data?.url !== 'string' || !item.data.url.trim()) return null;
            try {
                const url = new URL(item.data.url, window.location.href);
                return ['http:', 'https:'].includes(url.protocol) && url.origin === window.location.origin ? url.href : null;
            } catch { return null; }
        },
        isCustomerService(item) {
            return ['ticket_received', 'ticket_reply'].includes(item.type);
        },
        canMarkAsRead(item) {
            return !item.is_read && !this.isCustomerService(item);
        },
        async markAsRead(item) {
            if (item.is_read) return true;
            if (!this.canMarkAsRead(item)) return false;
            if (this.pending[item.id] || this.readAllBusy) return false;
            this.pending[item.id] = true;
            this.error = '';
            try {
                const response = await fetch(options.readUrl.replace('__id__', encodeURIComponent(item.id)), {
                    method: 'PATCH', credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': options.csrf, Accept: 'application/json', 'Content-Type': 'application/json' },
                });
                if (!response.ok || !(await response.json()).success) throw new Error();
                item.is_read = true;
                this.updateBadge();
                return true;
            } catch {
                this.error = 'Unable to mark this notification as read. Please try again.';
                return false;
            } finally { delete this.pending[item.id]; }
        },
        async markAllAsRead() {
            if (this.readAllBusy || Object.keys(this.pending).length || !this.notifications.some(item => this.canMarkAsRead(item))) return false;
            this.readAllBusy = true;
            this.error = '';
            try {
                const response = await fetch(options.readAllUrl, {
                    method: 'PATCH', credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': options.csrf, Accept: 'application/json', 'Content-Type': 'application/json' },
                });
                if (!response.ok || !(await response.json()).success) throw new Error();
                // Reload authoritative state so messages arriving after the update stay unread.
                await this.fetchNotifications();
                return true;
            } catch {
                this.error = 'Unable to mark all notifications as read. Please try again.';
                return false;
            } finally { this.readAllBusy = false; }
        },
        async openNotification(item) {
            const url = this.safeUrl(item);
            if (!url) { this.error = 'This notification has no available page.'; return; }
            if (this.isCustomerService(item) || await this.markAsRead(item)) window.location.assign(url);
        },
    };
}
