<?php

namespace App\Services;

use App\Models\{NotificationRecipient, PushSubscription};
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\{Subscription, WebPush};

class WebPushService
{
    public function browserOptions(): array
    {
        if (!session()->has('subscription_notice_login')) {
            session()->put('subscription_notice_login', (string) \Illuminate\Support\Str::uuid());
        }
        return [
            'publicKey' => config('webpush.public_key'), 'configured' => $this->configured(),
            'storeUrl' => route('push-subscriptions.store'), 'statusUrl' => route('push-subscriptions.status'),
            'deleteUrl' => route('push-subscriptions.destroy'), 'testUrl' => route('push-subscriptions.test'),
            'storageKey' => 'anysio.push-notice.'.auth()->id(), 'loginKey' => session('subscription_notice_login'),
        ];
    }

    public function configured(): bool
    {
        return filled(config('webpush.public_key')) && filled(config('webpush.private_key'));
    }

    public static function validEndpoint(string $endpoint): bool
    {
        $parts = parse_url($endpoint);
        if (!$parts || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['fragment']) || ($parts['port'] ?? 443) !== 443) {
            return false;
        }
        $host = strtolower($parts['host'] ?? '');

        // Only browser push providers are allowed: never send to user-supplied internal servers.
        return in_array($host, ['fcm.googleapis.com', 'web.push.apple.com', 'updates.push.services.mozilla.com'], true)
            || (bool) preg_match('/\A[a-z0-9-]+\.notify\.windows\.com\z/', $host);
    }

    public function queueNotification(string $notificationId): void
    {
        if (!$this->configured()) return;

        $userIds = NotificationRecipient::where('notification_id', $notificationId)
            ->whereNull('read_at')->select('user_id');

        PushSubscription::whereIn('user_id', $userIds)->chunkById(100, function ($subscriptions) use ($notificationId) {
            foreach ($subscriptions as $subscription) {
                \App\Jobs\SendNotificationPush::dispatch($notificationId, (string) $subscription->id);
            }
        });
    }

    public function sendNotification(string $notificationId, string $subscriptionId): void
    {
        $subscription = PushSubscription::find($subscriptionId);
        if (!$subscription) return;
        $recipient = NotificationRecipient::where('notification_id', $notificationId)
            ->where('user_id', $subscription->user_id)->whereNull('read_at')
            ->with('notification')->first();
        if (!$recipient?->notification) return;
        if (!app(PortalNotificationSettings::class)->allows($subscription->user_id, $recipient->notification->data['management_user_id'] ?? null)) return;

        $this->sendToSubscription($subscription, 'notification-'.$notificationId,
            $subscription->logged_out_at && !config('notification-messages.types.'.$recipient->notification->type.'.preview_when_signed_out', false)
                ? config('notification-messages.default')
                : app(NotificationService::class)->pushMessage($recipient->notification));
    }

    public function sendToSubscription(PushSubscription $subscription, string $tag = 'anysio-test', ?array $message = null): bool
    {
        if (!$this->configured() || !self::validEndpoint($subscription->endpoint)) return false;

        $push = $this->client();

        $message ??= $tag === 'anysio-test'
            ? app(NotificationService::class)->pushMessage()
            : config('notification-messages.default');
        $payload = json_encode([
            'title' => $message['title'],
            'body' => $message['body'],
            'tag' => $tag,
            'unread_count' => NotificationRecipient::where('user_id', $subscription->user_id)->whereNull('read_at')->count(),
        ], JSON_THROW_ON_ERROR);

        $report = $push->sendOneNotification(Subscription::create([
            'endpoint' => $subscription->endpoint,
            'keys' => ['p256dh' => $subscription->public_key, 'auth' => $subscription->auth_token],
        ]), $payload);

        if ($report->isSubscriptionExpired()) {
            $subscription->delete();
        } elseif (!$report->isSuccess()) {
            Log::warning('Web push delivery failed.', [
                'subscription_id' => $subscription->id,
                'status' => $report->getResponse()?->getStatusCode(),
            ]);
        }

        return $report->isSuccess();
    }

    protected function client(): WebPush
    {
        return new WebPush(['VAPID' => [
            'subject' => config('webpush.subject'),
            'publicKey' => config('webpush.public_key'),
            'privateKey' => config('webpush.private_key'),
        ]], ['TTL' => 3600, 'urgency' => 'normal'], 15, ['allow_redirects' => false]);
    }
}
