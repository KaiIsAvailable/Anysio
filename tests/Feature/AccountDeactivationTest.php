<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAccountIsActive;
use App\Models\{Lease, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Hash, Route, Schema};
use Tests\TestCase;

class AccountDeactivationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        Schema::create('users', function (Blueprint $t) {
            $t->ulid('id')->primary(); $t->string('name'); $t->string('email')->unique();
            $t->string('password'); $t->string('role')->default('tenant'); $t->string('status')->default('active');
            $t->timestamp('email_verified_at')->nullable(); $t->rememberToken(); $t->timestamps();
        });
        Schema::create('leases', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('tenant_id'); $t->string('status');
            $t->timestamp('cancelled_at')->nullable(); $t->timestamps();
        });
        Schema::create('refunds', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('lease_id'); $t->string('status'); $t->timestamps();
        });
        Route::middleware(['web', 'auth'])->get('/__account-active-check', fn () => 'ok');
    }

    private function user(string $status): User
    {
        return User::withoutEvents(fn () => User::create(['name' => 'Team member', 'email' => uniqid().'@example.test',
            'password' => Hash::make('password'), 'role' => 'agentAdmin', 'status' => $status, 'email_verified_at' => now()]));
    }

    public function test_an_account_made_inactive_is_signed_out_on_its_next_request(): void
    {
        $this->actingAs($this->user('active'))->get('/__account-active-check')->assertOk()->assertSee('ok');

        $this->actingAs($this->user('inactive'))->get('/__account-active-check')
            ->assertRedirect(route('login'))->assertSessionHasErrors(['email' => EnsureAccountIsActive::MESSAGE]);
        $this->assertGuest();

        $this->actingAs($this->user('inactive'))->getJson('/__account-active-check')->assertUnauthorized();
    }

    public function test_an_inactive_account_cannot_sign_in_with_its_password(): void
    {
        $user = $this->user('inactive');

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => EnsureAccountIsActive::MESSAGE]);
        $this->assertGuest();
    }

    public function test_unsettled_leases_block_a_tenant_until_checkout_and_refund_are_finished(): void
    {
        $leases = [
            'new' => 'New', 'renew' => 'Renew', 'ended' => 'End',
            'checkout-open' => 'Check Out', 'checkout-paid' => 'Check Out', 'checkout-none' => 'Check Out',
            'cancelled' => 'cancelled', 'legacy-refunded' => 'refunded',
        ];
        foreach ($leases as $id => $status) {
            DB::table('leases')->insert(['id' => $id, 'tenant_id' => 't1', 'status' => $status,
                'cancelled_at' => $status === 'cancelled' ? now() : null]);
        }
        DB::table('refunds')->insert([
            ['id' => 'r1', 'lease_id' => 'checkout-open', 'status' => 'approved'],
            ['id' => 'r2', 'lease_id' => 'checkout-paid', 'status' => 'paid'],
        ]);

        $this->assertEqualsCanonicalizing(['new', 'renew', 'ended', 'checkout-open', 'checkout-none'],
            Lease::query()->unsettled()->pluck('id')->all());
    }
}
