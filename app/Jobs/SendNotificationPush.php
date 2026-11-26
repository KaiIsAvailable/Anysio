<?php

namespace App\Jobs;

use App\Services\WebPushService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendNotificationPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(public ?string $notificationId, public string $subscriptionId)
    {
        $this->onConnection('database')->onQueue('push');
    }

    public function handle(WebPushService $push): void
    {
        if ($this->notificationId === null) {
            $subscription = \App\Models\PushSubscription::find($this->subscriptionId);
            if ($subscription && app(\App\Services\PortalNotificationSettings::class)->allows($subscription->user_id)) {
                $push->sendToSubscription($subscription);
            }
            return;
        }
        $push->sendNotification($this->notificationId, $this->subscriptionId);
    }
}
