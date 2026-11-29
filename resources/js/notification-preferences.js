import { pushNotifications } from './push-notifications';

export function notificationPreferences(options) {
    const device = pushNotifications(options);
    return {
        ...device,
        editingNotifications: !!options.editing,
        notificationsEnabled: options.initialEnabled,
        savedNotificationsEnabled: options.savedEnabled,
        savingPreferences: false, testingPreferences: false,
        get notificationStatus() {
            if (this.editingNotifications && this.notificationsEnabled !== this.savedNotificationsEnabled) {
                return this.notificationsEnabled
                    ? 'Notifications will be enabled after saving.'
                    : 'Notifications will be disabled after saving.';
            }
            if (!this.savedNotificationsEnabled) return 'Notifications are disabled for your user.';
            if (!options.isOwnUser) return 'Notifications are enabled for this user.';
            return this.status;
        },
        async init() {
            if (options.isOwnUser) {
                await device.init.call(this);
                if (this.checked && !this.editingNotifications) this.notificationsEnabled = this.savedNotificationsEnabled && this.enabled;
                if (this.checked && !this.savedNotificationsEnabled) this.status = 'Notifications are disabled for your user.';
            }
            else this.status = options.configured ? '' : 'Device notifications have not been configured on the server yet.';
        },
        preferenceChanged(detail) {
            device.preferenceChanged.call(this, detail);
            if (options.isOwnUser && !this.editingNotifications && !this.savingPreferences) {
                this.notificationsEnabled = this.savedNotificationsEnabled && detail.enabled;
            }
        },
        resetPreferencesLoading() {
            this.savingPreferences = false; this.testingPreferences = false; this.busy = false;
            this.init();
        },
        async savePreferences() {
            if (!this.editingNotifications || this.savingPreferences || this.testingPreferences || this.busy) return;
            this.savingPreferences = true;
            this.error = '';
            try {
                if (options.isOwnUser && this.supported && options.configured) {
                    if (this.notificationsEnabled && !this.enabled) {
                        await device.enable.call(this);
                        if (!this.enabled) throw new Error(this.error || this.status);
                    } else if (!this.notificationsEnabled && this.enabled) {
                        await device.disable.call(this);
                        if (this.error) throw new Error(this.error);
                    }
                }
                const { data } = await window.axios.patch(options.saveUrl, {
                    account_id: options.userId, notification_preferences: { enabled: this.notificationsEnabled },
                }, { headers: { Accept: 'application/json' } });
                if (!data.success) throw new Error('Unable to save notification settings. Please try again.');
                this.savedNotificationsEnabled = data.enabled;
                this.notificationsEnabled = data.enabled;
                this.editingNotifications = false;
                if (options.isOwnUser) {
                    if (!data.enabled) {
                        this.publishPreference(true);
                        this.status = 'Notifications are disabled for your user.';
                    } else if (this.enabled) this.status = 'Notifications are enabled on this device.';
                }
                this.$dispatch('session-status', data.session_status);
            } catch (error) {
                this.error = error.response?.data?.message || error.message;
                this.$dispatch('session-status', { type: 'error', message: this.error });
            } finally { this.savingPreferences = false; }
        },
        async sendTestNotification() {
            if (!options.configured || !this.savedNotificationsEnabled || this.savingPreferences || this.testingPreferences || this.busy || (options.isOwnUser && !this.enabled)) return;
            this.testingPreferences = true;
            this.error = '';
            try {
                if (options.isOwnUser) {
                    await device.test.call(this);
                    if (this.error) throw new Error(this.error);
                } else {
                    const { data } = await window.axios.post(options.testUrl, { account_id: options.userId }, { headers: { Accept: 'application/json' } });
                    this.status = data.message;
                }
            } catch (error) { this.error = error.response?.data?.message || error.message; }
            finally { this.testingPreferences = false; }
        },
    };
}
