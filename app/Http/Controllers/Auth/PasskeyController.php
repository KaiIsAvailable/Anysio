<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\{LoginSessionService, PasskeyService};
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Routing\Controllers\{HasMiddleware, Middleware};
use Illuminate\Validation\ValidationException;
use lbuchs\WebAuthn\WebAuthnException;

class PasskeyController extends Controller implements HasMiddleware
{
    public function __construct(private readonly PasskeyService $passkeys) {}

    public static function middleware(): array
    {
        return [new Middleware(function (Request $request, $next) {
            if (Gate::any(['super-admin', 'settings.manage passkeys'])) return $next($request);
            if ($request->expectsJson()) return response()->json(['message' => 'You have no permission.'], 403);
            if ($request->routeIs('passkeys.setup')) return response()->view('errors.403', [], 403);
            return redirect()->back()->with('error', 'You have no permission.');
        }, only: ['setup', 'setupOptions', 'registrationOptions', 'store', 'destroy'])];
    }

    private function setupContext(Request $request): array
    {
        $context = $request->session()->get('device_sign_in_offer');
        if (!is_array($context) || ($context['user_id'] ?? null) !== (string) $request->user()->id
            || ($context['expires_at'] ?? 0) <= now()->timestamp
            || !hash_equals($context['password_hash'] ?? '', hash('sha256', $request->user()->getAuthPassword()))
            || $request->user()->status !== 'active') {
            throw ValidationException::withMessages(['passkey' => 'Device setup expired. Continue to your dashboard and sign in again to enable it.']);
        }
        return $context;
    }

    public function setup(Request $request): \Illuminate\View\View|\Illuminate\Http\RedirectResponse
    {
        try {
            $this->setupContext($request);
        } catch (ValidationException) {
            return $this->skipSetup($request);
        }
        return view('auth.device-sign-in-setup');
    }

    public function setupOptions(Request $request): JsonResponse
    {
        $this->setupContext($request);
        $options = $this->passkeys->registrationOptions($request, 'Device sign-in');
        $request->session()->put('passkeys.registration.login_setup', true);
        return response()->json($options);
    }

    public function skipSetup(Request $request): \Illuminate\Http\RedirectResponse
    {
        $context = $request->session()->pull('device_sign_in_offer');
        $request->session()->forget(['passkeys.registration', 'passkey_setup_offer']);
        $redirect = is_array($context) && ($context['user_id'] ?? null) === (string) $request->user()->id
            ? redirect()->to($context['redirect'])
            : redirect()->route(app(\App\Services\LandingPageService::class)->routeFor($request->user()));
        return $redirect->with('success', 'No problem. You can set up a passkey any time in Settings > System > Passkeys.');
    }

    public function registrationOptions(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'password' => ['required', 'current_password:web']]);
        return response()->json($this->passkeys->registrationOptions($request, trim($data['name'])));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'credential_id' => ['required', 'string', 'max:4096'], 'client_data' => ['required', 'string', 'max:16384'],
            'attestation' => ['required', 'string', 'max:65536'],
            'login_setup' => ['sometimes', 'boolean'],
        ]);
        $setup = $request->session()->get('passkeys.registration.login_setup') === true ? $this->setupContext($request) : null;
        try {
            $this->passkeys->register($request, $data);
        } catch (WebAuthnException|\Illuminate\Database\UniqueConstraintViolationException) {
            $this->verificationFailed();
        }
        $request->session()->forget('passkey_setup_offer');
        $request->session()->forget('device_sign_in_offer');
        $request->session()->flash('success', 'Device sign-in enabled successfully.');
        return response()->json(['redirect' => $setup ? $setup['redirect'] : route('admin.settings.index', ['tab' => 'system']).'#passkeys']);
    }

    public function authenticationOptions(Request $request): JsonResponse
    {
        $request->validate(['conditional' => ['sometimes', 'boolean']]);
        return response()->json($this->passkeys->authenticationOptions($request));
    }

    public function authenticate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'credential_id' => ['required', 'string', 'max:4096'], 'client_data' => ['required', 'string', 'max:16384'],
            'authenticator_data' => ['required', 'string', 'max:16384'], 'signature' => ['required', 'string', 'max:16384'],
            'user_handle' => ['required', 'string', 'max:1024'], 'conditional' => ['sometimes', 'boolean'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        try {
            $user = $this->passkeys->authenticate($request, $data);
        } catch (WebAuthnException) {
            $this->verificationFailed();
        }
        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->forget('passkeys');
        $redirect = app(LoginSessionService::class)->complete($request);
        return response()->json(['redirect' => $redirect->getTargetUrl()]);
    }

    public function destroy(Request $request, string $passkey): \Illuminate\Http\RedirectResponse
    {
        $credential = $request->user()->passkeys()->findOrFail($passkey);
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), ['password' => ['required', 'current_password:web']]);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator, 'passkeyDeletion')
                ->withInput($request->only('passkey_id'))->with('error', $validator->errors()->first());
        }
        $credential->delete();
        return redirect()->route('admin.settings.index', ['tab' => 'system'])->with('success', 'Passkey removed.');
    }

    private function verificationFailed(): never
    {
        throw ValidationException::withMessages(['passkey' => 'Unable to verify this passkey. Try again or sign in with your password.']);
    }
}
