<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PushSubscriptionController extends Controller
{
    private function endpoint(Request $request): string
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2048']]);
        if (!WebPushService::validEndpoint($data['endpoint'])) {
            throw ValidationException::withMessages(['endpoint' => 'Invalid browser push endpoint.']);
        }

        return $data['endpoint'];
    }

    public function status(Request $request): JsonResponse
    {
        $hash = hash('sha256', $this->endpoint($request));

        return response()->json(['enabled' => PushSubscription::where('user_id', $request->user()->id)
            ->where('endpoint_hash', $hash)->exists()]);
    }

    public function store(Request $request, WebPushService $push): JsonResponse
    {
        abort_unless($push->configured(), 503, 'Push notifications are not configured.');
        $endpoint = $this->endpoint($request);
        $data = $request->validate([
            'silent' => ['sometimes', 'boolean'],
            'keys.p256dh' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{87}=?\z/'],
            'keys.auth' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{22}(==)?\z/'],
        ]);
        $publicKey = base64_decode(strtr($data['keys']['p256dh'], '-_', '+/'), true);
        $auth = base64_decode(strtr($data['keys']['auth'], '-_', '+/'), true);
        if (strlen($publicKey ?: '') !== 65 || $publicKey[0] !== "\x04" || strlen($auth ?: '') !== 16) {
            throw ValidationException::withMessages(['keys' => 'Invalid browser subscription keys.']);
        }

        $subscription = DB::transaction(function () use ($request, $endpoint, $data) {
            $hash = hash('sha256', $endpoint);
            $subscription = PushSubscription::where('endpoint_hash', $hash)->lockForUpdate()->first();
            // Another account cannot overwrite a device subscription it does not own.
            abort_if($subscription && $subscription->user_id !== $request->user()->id, 409,
                'This browser is subscribed to another account. Disable notifications there first, or reset this site’s notification permission.');
            $subscription ??= new PushSubscription;
            $subscription->fill([
                'user_id' => $request->user()->id, 'endpoint_hash' => $hash, 'endpoint' => $endpoint,
                'public_key' => $data['keys']['p256dh'], 'auth_token' => $data['keys']['auth'],
                'session_hash' => hash('sha256', $request->session()->getId()),
                'logged_out_at' => null,
            ])->save();
            return $subscription;
        });
        app(\App\Services\PushDeviceService::class)->remember($subscription);

        if (!$request->boolean('silent')) {
            $request->session()->flash('success', 'Notifications enabled successfully on this device.');
        }

        return response()->json([
            'enabled' => true,
            ...($request->boolean('silent') ? [] : [
                'session_status' => ['type' => 'success', 'message' => $request->session()->get('success')],
            ]),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        PushSubscription::where('user_id', $request->user()->id)
            ->where('endpoint_hash', hash('sha256', $this->endpoint($request)))->delete();

        return response()->json(['enabled' => false]);
    }

    public function test(Request $request, WebPushService $push): JsonResponse
    {
        abort_unless($push->configured(), 503, 'Push notifications are not configured.');
        $data = $request->validate(['account_id' => ['nullable', 'string']]);
        $targetId = $data['account_id'] ?? $request->user()->id;
        if ($targetId !== $request->user()->id) {
            \Illuminate\Support\Facades\Gate::authorize('super-admin');
            \App\Models\User::whereNotNull('email_verified_at')->findOrFail($targetId);
        }
        abort_unless(app(\App\Services\PortalNotificationSettings::class)->allows($targetId), 403, 'Notifications are disabled for this user.');
        if ($targetId !== $request->user()->id) {
            $subscriptions = PushSubscription::where('user_id', $targetId)->get(['id']);
            abort_if($subscriptions->isEmpty(), 422, 'This user has not enabled notifications on any device.');
            foreach ($subscriptions as $device) \App\Jobs\SendNotificationPush::dispatch(null, (string) $device->id);
            return response()->json(['queued' => true, 'message' => 'Test notification requested for the selected user.']);
        }
        $subscription = PushSubscription::where('user_id', $request->user()->id)
            ->where('endpoint_hash', hash('sha256', $this->endpoint($request)))->firstOrFail();
        \App\Jobs\SendNotificationPush::dispatch(null, (string) $subscription->id);

        return response()->json(['queued' => true]);
    }
}
