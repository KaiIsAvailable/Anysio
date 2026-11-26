<?php

namespace App\Services;

use App\Models\{PasskeyCredential, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use lbuchs\WebAuthn\WebAuthn;

class PasskeyService
{
    public function webAuthn(): WebAuthn
    {
        return new WebAuthn(config('app.name', 'Anysio'), $this->rpId(), ['none'], true);
    }

    public function origin(): string
    {
        $parts = parse_url(config('passkeys.origin') ?: config('app.url'));
        if (!$parts || !isset($parts['scheme'], $parts['host'])
            || filter_var(trim($parts['host'], '[]'), FILTER_VALIDATE_IP)
            || ($parts['scheme'] !== 'https' && !($parts['scheme'] === 'http' && $parts['host'] === 'localhost'))) {
            throw ValidationException::withMessages(['passkey' => 'Passkeys require a trusted HTTPS hostname, or localhost for laptop testing. A raw IP address cannot be used. Use your password to sign in.']);
        }
        $port = $parts['port'] ?? null;
        $suffix = $port && !(($parts['scheme'] === 'https' && $port === 443) || ($parts['scheme'] === 'http' && $port === 80)) ? ':'.$port : '';
        return $parts['scheme'].'://'.$parts['host'].$suffix;
    }

    private function rpId(): string
    {
        $host = parse_url($this->origin(), PHP_URL_HOST);
        $rpId = config('passkeys.rp_id') ?: $host;
        if ($rpId !== $host && !str_ends_with($host, '.'.$rpId)) $this->invalid();
        return $rpId;
    }

    public function registrationOptions(Request $request, string $name): object
    {
        $user = $request->user();
        $this->assertActive($user);
        if ($user->passkeys()->count() >= 20) {
            throw ValidationException::withMessages(['passkey' => 'Remove an unused passkey before adding another.']);
        }
        $auth = $this->webAuthn();
        $excluded = $user->passkeys()->pluck('credential_id')->map(fn ($id) => $this->decode($id))->all();
        $args = $auth->getCreateArgs((string) $user->id, $user->email, $user->name,
            config('passkeys.timeout'), true, true, null, $excluded);
        $args->origin = $this->origin();
        $this->rememberChallenge($request, 'registration', $auth, [
            'user_id' => $user->id, 'name' => $name,
            'password_hash' => hash('sha256', $user->getAuthPassword()),
        ]);
        return $args;
    }

    public function register(Request $request, array $data): PasskeyCredential
    {
        $context = $this->consumeChallenge($request, 'registration');
        $user = $request->user();
        $this->assertActive($user);
        if ($context['user_id'] !== $user->id
            || !hash_equals($context['password_hash'], hash('sha256', $user->getAuthPassword()))) $this->invalid();
        $clientData = $this->clientData($data['client_data']);
        $result = $this->webAuthn()->processCreate($clientData, $this->decode($data['attestation']),
            $this->decode($context['challenge']), true, true);
        if (!hash_equals($result->credentialId, $this->decode($data['credential_id']))) $this->invalid();

        return DB::transaction(function () use ($user, $context, $result) {
            $current = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->assertActive($current);
            if (!hash_equals($context['password_hash'], hash('sha256', $current->getAuthPassword()))) $this->invalid();
            if ($user->passkeys()->count() >= 20
                || PasskeyCredential::where('credential_hash', hash('sha256', $result->credentialId))->exists()) $this->invalid();
            return $user->passkeys()->create([
                'name' => $context['name'], 'credential_id' => $this->encode($result->credentialId),
                'credential_hash' => hash('sha256', $result->credentialId),
                'public_key' => $result->credentialPublicKey, 'sign_count' => $result->signatureCounter ?? 0,
            ]);
        });
    }

    public function authenticationOptions(Request $request): object
    {
        $auth = $this->webAuthn();
        $args = $auth->getGetArgs([], config('passkeys.timeout'), true, true, true, true, true, true);
        $args->origin = $this->origin();
        $this->rememberChallenge($request, $request->boolean('conditional') ? 'conditional' : 'authentication', $auth);
        return $args;
    }

    public function authenticate(Request $request, array $data): User
    {
        $context = $this->consumeChallenge($request, $request->boolean('conditional') ? 'conditional' : 'authentication');
        $id = $this->decode($data['credential_id']);
        $clientData = $this->clientData($data['client_data']);
        return DB::transaction(function () use ($context, $data, $id, $clientData) {
            $credential = PasskeyCredential::where('credential_hash', hash('sha256', $id))->lockForUpdate()->first();
            if (!$credential || !hash_equals((string) $credential->user_id, $this->decode($data['user_handle']))) $this->invalid();
            $user = $credential->user()->lockForUpdate()->first();
            if (!$user) $this->invalid();
            $this->assertActive($user);
            $auth = $this->webAuthn();
            if (!$auth->processGet($clientData, $this->decode($data['authenticator_data']), $this->decode($data['signature']),
                $credential->public_key, $this->decode($context['challenge']), $credential->sign_count, true, true)) $this->invalid();
            $credential->update(['sign_count' => $auth->getSignatureCounter() ?? 0, 'last_used_at' => now()]);
            return $user;
        });
    }

    private function rememberChallenge(Request $request, string $purpose, WebAuthn $auth, array $extra = []): void
    {
        $request->session()->put('passkeys.'.$purpose, [
            ...$extra, 'challenge' => $this->encode($auth->getChallenge()->getBinaryString()),
            'expires_at' => now()->timestamp + config('passkeys.timeout'),
        ]);
    }

    private function consumeChallenge(Request $request, string $purpose): array
    {
        $context = $request->session()->pull('passkeys.'.$purpose);
        if (!is_array($context) || ($context['expires_at'] ?? 0) <= now()->timestamp) $this->invalid();
        return $context;
    }

    private function clientData(string $encoded): string
    {
        $raw = $this->decode($encoded);
        try {
            $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->invalid();
        }
        // Require the exact configured origin, not merely a matching domain suffix.
        if (!is_array($data) || ($data['origin'] ?? null) !== $this->origin()
            || ($data['crossOrigin'] ?? false) !== false || isset($data['topOrigin'])
            || (($data['tokenBinding']['status'] ?? null) === 'present')) $this->invalid();
        return $raw;
    }

    private function assertActive(User $user): void
    {
        if ($user->status !== 'active' || !$user->hasVerifiedEmail()) $this->invalid();
    }

    public function encode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    public function decode(string $encoded): string
    {
        if (!preg_match('/\A[A-Za-z0-9_-]+\z/', $encoded)) $this->invalid();
        $binary = base64_decode(strtr($encoded, '-_', '+/').str_repeat('=', (4 - strlen($encoded) % 4) % 4), true);
        if ($binary === false || $this->encode($binary) !== $encoded) $this->invalid();
        return $binary;
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['passkey' => 'Unable to verify this passkey. Try again or sign in with your password.']);
    }
}
