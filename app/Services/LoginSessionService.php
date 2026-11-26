<?php

namespace App\Services;

use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LoginSessionService
{
    /** Both password and passkey login must complete exactly the same account workflow. */
    public function complete(Request $request, bool $passwordAuthenticated = false): RedirectResponse
    {
        $request->session()->regenerate();
        app(PushDeviceService::class)->login($request);
        $request->session()->put('subscription_notice_login', (string) Str::uuid());
        $request->session()->put('passkey_setup_offer', $passwordAuthenticated);
        if ($passwordAuthenticated) {
            $request->session()->put('auth.password_confirmed_at', time());
        } else {
            $request->session()->forget('auth.password_confirmed_at');
        }
        $effective = get_effective_user();
        if (in_array($effective->role, ['ownerAdmin', 'agentAdmin'], true)) {
            app(SubscriptionService::class)->ensureRenewalInvoice($effective);
        } else {
            Log::info('Redirecting based on role', ['role' => $effective->role]);
        }

        return redirect()->route(app(LandingPageService::class)->routeFor($request->user()));
    }
}
