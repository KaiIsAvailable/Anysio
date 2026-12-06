<?php

namespace Tests\Feature;

use App\Models\{PasskeyCredential, User};
use App\Services\PasskeyService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Hash, Schema};
use lbuchs\WebAuthn\Binary\ByteBuffer;
use Tests\TestCase;

class PasskeyAuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        config(['passkeys.origin' => 'https://anysio.test', 'passkeys.rp_id' => null]);
        Schema::create('users', function (Blueprint $t) {
            $t->ulid('id')->primary(); $t->string('name'); $t->string('email')->unique();
            $t->string('password'); $t->string('role')->default('tenant'); $t->string('status')->default('active');
            $t->timestamp('email_verified_at')->nullable(); $t->timestamp('passkey_prompted_at')->nullable(); $t->rememberToken(); $t->timestamps();
            $t->json('account_permissions')->nullable();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->ulid('id')->primary(); $table->string('user_id')->nullable(); $table->string('event');
            $table->string('auditable_type'); $table->string('auditable_id');
            $table->text('old_values')->nullable(); $table->text('new_values')->nullable();
            $table->string('ip_address')->nullable(); $table->text('user_agent')->nullable(); $table->timestamps();
        });
        (require database_path('migrations/2026_11_24_000001_create_passkey_credentials_table.php'))->up();
    }

    private function user(): User
    {
        return User::withoutEvents(fn () => User::create(['name' => 'Test user', 'email' => uniqid().'@example.test',
            'password' => Hash::make('password'), 'role' => 'tenant', 'status' => 'active', 'email_verified_at' => now()]));
    }

    private function encode(string $value): string
    {
        return app(PasskeyService::class)->encode($value);
    }

    /** Minimal CBOR encoder for a real RSA/none WebAuthn registration fixture. */
    private function cbor(mixed $value): string
    {
        $head = static function (int $major, int $size): string {
            if ($size < 24) return chr(($major << 5) | $size);
            if ($size <= 255) return chr(($major << 5) | 24).chr($size);
            return chr(($major << 5) | 25).pack('n', $size);
        };
        if ($value instanceof ByteBuffer) return $head(2, $value->getLength()).$value->getBinaryString();
        if (is_string($value)) return $head(3, strlen($value)).$value;
        if (is_int($value)) return $value >= 0 ? $head(0, $value) : $head(1, -1 - $value);
        $map = (array) $value;
        $encoded = $head(5, count($map));
        foreach ($map as $key => $item) $encoded .= $this->cbor($key).$this->cbor($item);
        return $encoded;
    }

    private function enrollment(User $user, ?\Illuminate\Testing\TestResponse $response = null): array
    {
        $response ??= $this->actingAs($user)->postJson(route('passkeys.registration.options'), ['name' => 'Personal phone', 'password' => 'password'])->assertOk();
        $privateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->assertNotFalse($privateKey, 'OpenSSL must be configured for the cryptographic test.');
        $details = openssl_pkey_get_details($privateKey);
        $id = random_bytes(32);
        $publicKey = $this->cbor([1 => 3, 3 => -257, -1 => new ByteBuffer($details['rsa']['n']), -2 => new ByteBuffer($details['rsa']['e'])]);
        $authData = hash('sha256', 'anysio.test', true).chr(0x45).pack('N', 0).str_repeat("\0", 16).pack('n', strlen($id)).$id.$publicKey;
        $clientData = json_encode(['type' => 'webauthn.create', 'challenge' => $response->json('publicKey.challenge'),
            'origin' => 'https://anysio.test', 'crossOrigin' => false]);
        $payload = ['credential_id' => $this->encode($id), 'client_data' => $this->encode($clientData),
            'attestation' => $this->encode($this->cbor(['fmt' => 'none', 'attStmt' => (object) [], 'authData' => new ByteBuffer($authData)]))];
        return compact('payload', 'privateKey', 'id');
    }

    private function enroll(User $user): array
    {
        $fixture = $this->enrollment($user);
        $this->postJson(route('passkeys.store'), $fixture['payload'])->assertOk()->assertSessionHas('success');
        return $fixture;
    }

    private function assertion(User $user, array $fixture, int $counter = 1, array $clientOverrides = [], int $flags = 5): array
    {
        $options = $this->postJson(route('passkeys.authentication.options'))->assertOk();
        $clientData = json_encode([...['type' => 'webauthn.get', 'challenge' => $options->json('publicKey.challenge'),
            'origin' => 'https://anysio.test', 'crossOrigin' => false], ...$clientOverrides]);
        $authData = hash('sha256', 'anysio.test', true).chr($flags).pack('N', $counter);
        openssl_sign($authData.hash('sha256', $clientData, true), $signature, $fixture['privateKey'], OPENSSL_ALGO_SHA256);
        return ['credential_id' => $this->encode($fixture['id']), 'client_data' => $this->encode($clientData),
            'authenticator_data' => $this->encode($authData), 'signature' => $this->encode($signature), 'user_handle' => $this->encode($user->id)];
    }

    public function test_registration_requires_a_verified_session_and_current_password(): void
    {
        $this->postJson(route('passkeys.registration.options'), [])->assertUnauthorized();
        $user = $this->user();
        $this->actingAs($user)->postJson(route('passkeys.registration.options'), ['name' => 'Phone', 'password' => 'wrong'])->assertUnprocessable();
        $user->email_verified_at = null;
        $this->postJson(route('passkeys.registration.options'), ['name' => 'Phone', 'password' => 'password'])->assertForbidden();
        $this->assertDatabaseCount('passkey_credentials', 0);
    }

    public function test_registration_challenge_cannot_be_used_after_password_change_or_by_another_user(): void
    {
        $user = $this->user();
        $fixture = $this->enrollment($user);
        DB::table('users')->where('id', $user->id)->update(['password' => Hash::make('changed-password')]);
        $this->actingAs($user->fresh())->postJson(route('passkeys.store'), $fixture['payload'])->assertUnprocessable();
        $this->assertDatabaseCount('passkey_credentials', 0);
        $fixture = $this->enrollment($this->user());
        $this->actingAs($user)->postJson(route('passkeys.store'), $fixture['payload'])->assertUnprocessable();
        $this->assertDatabaseCount('passkey_credentials', 0);
    }

    public function test_real_registration_stores_only_public_credential_and_challenge_is_single_use(): void
    {
        $user = $this->user();
        $fixture = $this->enroll($user);
        $credential = PasskeyCredential::sole();
        $this->assertSame($user->id, $credential->user_id);
        $this->assertSame('Personal phone', $credential->name);
        $this->assertStringContainsString('PUBLIC KEY', $credential->public_key);
        $this->assertArrayNotHasKey('public_key', $credential->toArray());
        $this->postJson(route('passkeys.store'), $fixture['payload'])->assertUnprocessable();
        $this->assertDatabaseCount('passkey_credentials', 1);
    }

    public function test_real_passkey_login_preserves_redirect_and_rotates_session(): void
    {
        $user = $this->user();
        $fixture = $this->enroll($user);
        $this->post('/logout')->assertRedirect('/login');
        $payload = $this->assertion($user, $fixture);
        $before = session()->getId();
        $this->postJson(route('passkeys.authenticate'), $payload)->assertOk()->assertJsonPath('redirect', route('tenants.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());
        $this->assertSame(1, PasskeyCredential::sole()->sign_count);
        $this->assertNotNull(PasskeyCredential::sole()->last_used_at);
        $this->assertFalse(session('passkey_setup_offer'));
        $this->assertNull(session('auth.password_confirmed_at'));
    }

    public function test_wrong_origins_cross_origin_requests_and_missing_user_verification_are_rejected(): void
    {
        $user = $this->user();
        $fixture = $this->enroll($user);
        $this->post('/logout');
        foreach ([['origin' => 'https://other.anysio.test'], ['crossOrigin' => true], ['challenge' => 'wrong']] as $override) {
            $this->postJson(route('passkeys.authenticate'), $this->assertion($user, $fixture, 1, $override))->assertUnprocessable();
            $this->assertGuest();
        }
        $this->postJson(route('passkeys.authenticate'), $this->assertion($user, $fixture, 1, [], 1))->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_expired_challenge_and_wrong_account_handle_are_rejected(): void
    {
        $user = $this->user();
        $fixture = $this->enroll($user);
        $this->post('/logout');
        $payload = $this->assertion($user, $fixture);
        $this->travel(121)->seconds();
        $this->postJson(route('passkeys.authenticate'), $payload)->assertUnprocessable();
        $payload = $this->assertion($user, $fixture);
        $payload['user_handle'] = $this->encode($this->user()->id);
        $this->postJson(route('passkeys.authenticate'), $payload)->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_bad_signature_and_disabled_account_cannot_sign_in(): void
    {
        $user = $this->user();
        $fixture = $this->enroll($user);
        $this->post('/logout');
        $payload = $this->assertion($user, $fixture);
        $payload['signature'] = $this->encode(str_repeat('x', 256));
        $this->postJson(route('passkeys.authenticate'), $payload)->assertUnprocessable();
        $payload = $this->assertion($user, $fixture);
        DB::table('users')->where('id', $user->id)->update(['status' => 'inactive']);
        $this->postJson(route('passkeys.authenticate'), $payload)->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_removal_requires_ownership_and_password_and_revokes_login(): void
    {
        $user = $this->user();
        $fixture = $this->enroll($user);
        $credential = PasskeyCredential::sole();
        $other = $this->user();
        $this->actingAs($other)->delete(route('passkeys.destroy', $credential), ['password' => 'password'])->assertNotFound();
        $this->actingAs($user)->delete(route('passkeys.destroy', $credential), ['password' => 'wrong'])
            ->assertSessionHasErrors('password', null, 'passkeyDeletion')->assertSessionHas('error');
        $this->assertDatabaseCount('passkey_credentials', 1);
        $this->delete(route('passkeys.destroy', $credential), ['password' => 'password'])->assertRedirect(route('admin.settings.index', ['tab' => 'system']))->assertSessionHas('success');
        $this->assertDatabaseCount('passkey_credentials', 0);
        $this->post('/logout');
        $this->postJson(route('passkeys.authenticate'), $this->assertion($user, $fixture))->assertUnprocessable();
    }

    public function test_consumed_challenges_and_repeated_signature_counters_are_rejected(): void
    {
        $user = $this->user();
        $fixture = $this->enroll($user);
        $this->post('/logout');
        $payload = $this->assertion($user, $fixture);
        $this->postJson(route('passkeys.authenticate'), $payload)->assertOk();
        $this->post('/logout');
        $this->postJson(route('passkeys.authenticate'), $payload)->assertUnprocessable();
        $this->postJson(route('passkeys.authenticate'), $this->assertion($user, $fixture))->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_passkey_ui_renders_with_password_fallback_and_existing_components(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Sign in with a passkey (fingerprint, face, PIN, phone or security key)')->assertSee('username webauthn', false)
            ->assertDontSee('First time? Enter your email and password')
            ->assertSee('deviceEnabled', false);
        $user = $this->user();
        $this->enroll($user);
        $html = view('adminSide.setting.partials.passkeys', ['passkeys' => $user->passkeys()->get(),
            'errors' => new \Illuminate\Support\ViewErrorBag()])->render();
        $this->assertStringContainsString('Personal phone', $html);
        $this->assertStringContainsString('Remove passkey?', $html);
        $this->assertStringNotContainsString('@js(', $html);
        $this->assertStringContainsString('editingPasskeys: false', $html);
        $this->assertStringContainsString('Enable Edit', $html);
        $this->assertStringContainsString('x-show="editingPasskeys && supported"', $html);
        $this->assertStringContainsString('aria-label="Delete passkey"', $html);
        $this->assertStringContainsString('x-show="editingPasskeys"', $html);
    }

    public function test_management_cannot_bypass_passkey_permission_through_direct_endpoints(): void
    {
        $user = $this->user();
        $user->forceFill(['role' => User::ROLE_AGENT_ADMIN, 'account_permissions' => []])->saveQuietly();
        $this->actingAs($user);
        $this->postJson(route('passkeys.registration.options'), ['name' => 'Phone', 'password' => 'password'])->assertForbidden();
        $this->postJson(route('passkeys.setup.options'))->assertForbidden();
        $this->postJson(route('passkeys.store'), [])->assertForbidden();
        $this->deleteJson(route('passkeys.destroy', 'unknown'))->assertForbidden();
        $this->assertDatabaseCount('passkey_credentials', 0);
    }

    private function loginEnrollment(User $user): array
    {
        $this->post('/login', [
            'email' => $user->email, 'password' => 'password', 'remember' => true, 'offer_device_setup' => true,
        ])->assertRedirect(route('passkeys.setup'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('passkey_credentials', 0);
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get(route('passkeys.setup'))->assertOk()->assertSee('Set up a passkey?')->assertSee('Skip');
        $response = $this->postJson(route('passkeys.setup.options'))->assertOk();
        return $this->enrollment($user, $response);
    }

    public function test_first_time_device_setup_verifies_password_then_creates_credential_and_logs_in(): void
    {
        $user = $this->user();
        $other = $this->user();
        $fixture = $this->loginEnrollment($user);
        $this->postJson(route('passkeys.store'), [...$fixture['payload'], 'login_setup' => true, 'user_id' => $other->id])
            ->assertOk()->assertJsonPath('redirect', route('tenants.dashboard'))
            ->assertSessionHas('success', 'Device sign-in enabled successfully.');
        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->id, PasskeyCredential::sole()->user_id);
        $this->assertNull(session('device_sign_in_offer'));
        $this->assertNull(session('passkey_setup_offer'));
    }

    public function test_first_time_setup_rejects_wrong_credentials_and_shares_the_login_attempt_limit(): void
    {
        $user = $this->user();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', ['email' => $user->email, 'password' => 'wrong', 'offer_device_setup' => true])
                ->assertUnprocessable();
        }
        $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest();
        $this->assertNull(session('device_sign_in_offer'));
        $this->assertDatabaseCount('passkey_credentials', 0);
    }

    public function test_first_time_setup_rejects_unverified_and_inactive_accounts(): void
    {
        foreach (['email_verified_at' => null, 'status' => 'inactive'] as $field => $value) {
            $user = $this->user();
            DB::table('users')->where('id', $user->id)->update([$field => $value]);
            $response = $this->postJson('/login', ['email' => $user->email, 'password' => 'password', 'offer_device_setup' => true]);
            if ($field === 'status') {
                $response->assertUnprocessable();
                $this->assertGuest();
            } else {
                $response->assertRedirect(route('tenants.dashboard'));
                $this->postJson(route('passkeys.setup.options'))->assertForbidden();
                $this->post('/logout');
            }
        }
        $this->assertDatabaseCount('passkey_credentials', 0);
    }

    public function test_first_time_setup_rechecks_the_password_and_expiry_before_signing_in(): void
    {
        $user = $this->user();
        $fixture = $this->loginEnrollment($user);
        DB::table('users')->where('id', $user->id)->update(['password' => Hash::make('changed-password')]);
        $this->postJson(route('passkeys.store'), [...$fixture['payload'], 'login_setup' => false])->assertUnprocessable();
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $user = $this->user();
        $fixture = $this->loginEnrollment($user);
        $this->travel(config('passkeys.timeout') + 1)->seconds();
        $this->postJson(route('passkeys.store'), [...$fixture['payload'], 'login_setup' => false])->assertUnprocessable();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('passkey_credentials', 0);
    }

    public function test_first_time_setup_rejects_incorrect_origin_without_creating_a_session(): void
    {
        $user = $this->user();
        $fixture = $this->loginEnrollment($user);
        $client = json_decode(app(PasskeyService::class)->decode($fixture['payload']['client_data']), true);
        $client['origin'] = 'https://evil.test';
        $fixture['payload']['client_data'] = $this->encode(json_encode($client));
        $this->postJson(route('passkeys.store'), [...$fixture['payload'], 'login_setup' => true])->assertUnprocessable();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('passkey_credentials', 0);
    }

    public function test_skip_continues_to_dashboard_without_enabling_device_sign_in(): void
    {
        $user = $this->user();
        $this->loginEnrollment($user);
        $this->post(route('passkeys.setup.skip'))->assertRedirect(route('tenants.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('passkey_credentials', 0);
        $this->assertNull(session('device_sign_in_offer'));
        $this->assertNull(session('passkeys.registration'));
        $this->postJson(route('passkeys.setup.options'))->assertUnprocessable();
    }

    public function test_skip_tells_the_user_where_to_set_up_a_passkey_later(): void
    {
        $this->loginEnrollment($this->user());
        $this->post(route('passkeys.setup.skip'))
            ->assertSessionHas('success', 'No problem. You can set up a passkey any time in Settings > System > Passkeys.');
    }

    public function test_setup_screen_is_offered_only_once_per_account(): void
    {
        $user = $this->user();
        $this->loginEnrollment($user);
        $this->assertNotNull($user->fresh()->passkey_prompted_at);
        $this->post(route('passkeys.setup.skip'));
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'offer_device_setup' => true])
            ->assertRedirect(route('tenants.dashboard'));
        $this->assertNull(session('device_sign_in_offer'));
    }

    public function test_setup_screen_is_not_offered_to_accounts_that_already_have_a_passkey(): void
    {
        $user = $this->user();
        $user->passkeys()->create(['name' => 'Phone', 'credential_id' => 'AQI', 'credential_hash' => hash('sha256', 'x'),
            'public_key' => 'key', 'sign_count' => 0]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'offer_device_setup' => true])
            ->assertRedirect(route('tenants.dashboard'));
        $this->assertNull($user->fresh()->passkey_prompted_at);
    }

    public function test_setup_requires_an_authenticated_recent_password_login(): void
    {
        $this->postJson(route('passkeys.setup.options'))->assertUnauthorized();
        $this->actingAs($this->user())->postJson(route('passkeys.setup.options'))->assertUnprocessable();
        $this->assertDatabaseCount('passkey_credentials', 0);
    }

    public function test_insecure_production_origins_cannot_generate_options(): void
    {
        config(['passkeys.origin' => 'http://pms.anysio.com']);
        $this->postJson(route('passkeys.authentication.options'))->assertUnprocessable();
    }

    public function test_raw_ip_origins_are_rejected_with_hostname_guidance(): void
    {
        foreach (['https://192.168.1.104', 'https://127.0.0.1', 'https://[::1]'] as $origin) {
            config(['passkeys.origin' => $origin]);
            $this->postJson(route('passkeys.authentication.options'))->assertUnprocessable()
                ->assertJsonValidationErrors('passkey');
        }
    }

    public function test_local_test_and_production_use_separate_relying_parties(): void
    {
        foreach (['http://localhost' => 'localhost', 'https://anysio.local' => 'anysio.local', 'https://test-pms.anysio.com' => 'test-pms.anysio.com',
            'https://pms.anysio.com' => 'pms.anysio.com'] as $origin => $rpId) {
            config(['passkeys.origin' => $origin]);
            $this->postJson(route('passkeys.authentication.options'))->assertOk()
                ->assertJsonPath('publicKey.rpId', $rpId)->assertJsonPath('origin', $origin);
        }
    }

    public function test_passkey_login_switches_the_notification_device_to_the_authenticated_account(): void
    {
        $first = $this->user();
        $second = $this->user();
        $fixture = $this->enroll($second);
        $this->post('/logout');
        (require database_path('migrations/2026_11_23_000001_create_push_subscriptions_table.php'))->up();
        (require database_path('migrations/2026_11_23_000002_add_logged_out_at_to_push_subscriptions_table.php'))->up();
        $device = \App\Models\PushSubscription::create(['user_id' => $first->id,
            'endpoint_hash' => hash('sha256', 'device'), 'endpoint' => 'https://fcm.googleapis.com/device',
            'public_key' => 'key', 'auth_token' => 'token', 'session_hash' => hash('sha256', 'previous-login'), 'logged_out_at' => now()]);
        $this->withCredentials()->withCookie(\App\Services\PushDeviceService::COOKIE, $device->id);
        $this->postJson(route('passkeys.authenticate'), $this->assertion($second, $fixture))->assertOk();
        $this->assertDatabaseMissing('push_subscriptions', ['id' => $device->id]);
        $this->assertSame($second->id, \App\Models\PushSubscription::sole()->user_id);
        $this->assertNull(\App\Models\PushSubscription::sole()->logged_out_at);
    }

    public function test_login_options_do_not_disclose_account_credentials_and_require_user_verification(): void
    {
        $response = $this->postJson(route('passkeys.authentication.options'))->assertOk();
        $this->assertSame('required', $response->json('publicKey.userVerification'));
        $this->assertEmpty($response->json('publicKey.allowCredentials'));
        $this->assertNotEmpty($response->json('publicKey.challenge'));
    }
}
