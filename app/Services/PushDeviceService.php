<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cookie, DB, Schema};

class PushDeviceService
{
    // Laravel encrypts this HttpOnly cookie; a submitted endpoint alone cannot claim a device.
    public const COOKIE = 'anysio_push_device';

    public function remember(PushSubscription $subscription): void
    {
        Cookie::queue(Cookie::make(self::COOKIE, (string) $subscription->id, 60 * 24 * 365 * 5,
            config('session.path', '/'), config('session.domain'), config('session.secure'), true, false, 'lax'));
    }

    public function login(Request $request): void
    {
        if (!Schema::hasTable('push_subscriptions')) return;
        $id = $request->cookie(self::COOKIE);
        if (!is_string($id) || $id === '') return;

        DB::transaction(function () use ($request, $id) {
            $subscription = PushSubscription::whereKey($id)->lockForUpdate()->first();
            if (!$subscription) return;
            if (!$request->user()->hasVerifiedEmail()) {
                $subscription->delete();
                Cookie::queue(Cookie::forget(self::COOKIE));
                return;
            }
            if ($subscription->user_id !== $request->user()->id) {
                // Replace the ID so old business AND test jobs cannot target the new account.
                $replacement = $subscription->replicate();
                $subscription->delete();
                $subscription = $replacement;
            }
            $subscription->fill(['user_id' => $request->user()->id,
                'session_hash' => hash('sha256', $request->session()->getId()), 'logged_out_at' => null])->save();
            $this->remember($subscription);
        });
    }

    public function logout(Request $request): void
    {
        if (!Schema::hasTable('push_subscriptions')) return;

        $query = PushSubscription::where('user_id', $request->user()->id);
        $id = $request->cookie(self::COOKIE);
        if (is_string($id) && $id !== '') {
            $query->whereKey($id);
        } else {
            $query->where('session_hash', hash('sha256', $request->session()->getId()));
        }
        $query->update(['logged_out_at' => now()]);
    }
}
