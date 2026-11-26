<?php

namespace Tests\Feature;

use App\Http\Controllers\SettingsController;
use App\Models\{NotificationRecipient, Setting, User};
use App\Services\{NotificationService, PortalNotificationSettings, SettingService};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PortalNotificationSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        Schema::create('users', function (Blueprint $table) {
            $table->string('id')->primary(); $table->string('name'); $table->string('email'); $table->string('role'); $table->json('account_permissions')->nullable(); $table->timestamps();
        });
        Schema::create('settings', function (Blueprint $table) {
            $table->id(); $table->string('user_id'); $table->string('key'); $table->json('value'); $table->boolean('is_active')->default(true); $table->timestamps(); $table->unique(['user_id', 'key']);
        });
        foreach (['tenants' => 'created_by', 'owners' => 'agent_id'] as $name => $column) {
            Schema::create($name, function (Blueprint $table) use ($column) {
                $table->string('id')->primary(); $table->string('user_id'); $table->string($column);
            });
        }
        Schema::create('notifications', function (Blueprint $table) {
            $table->string('id')->primary(); $table->string('created_by')->nullable(); $table->string('type'); $table->string('title'); $table->json('data'); $table->timestamps();
        });
        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->string('id')->primary(); $table->string('notification_id'); $table->string('user_id'); $table->timestamp('read_at')->nullable(); $table->timestamps();
        });
        (require database_path('migrations/2026_06_21_233437_create_audit_logs_table.php'))->up();
        foreach (['a' => 'agentAdmin', 'b' => 'ownerAdmin', 't1' => 'tenant', 't2' => 'tenant', 't3' => 'tenant', 'o1' => 'owner'] as $id => $role) {
            DB::table('users')->insert(['id' => $id, 'name' => $id, 'email' => $id.'@example.test', 'role' => $role,
                'account_permissions' => json_encode(['settings.tenant tab', 'settings.owner tab', 'settings.edit tenant notifications', 'settings.edit owner notifications'])]);
        }
        foreach (['t1' => 'a', 't2' => 'a', 't3' => 'b'] as $id => $manager) DB::table('tenants')->insert(['id' => $id, 'user_id' => $id, 'created_by' => $manager]);
        DB::table('owners')->insert(['id' => 'o1', 'user_id' => 'o1', 'agent_id' => 'a']);
        config(['webpush.public_key' => null]);
        $this->actingAs(User::findOrFail('a'));
    }

    private function save(array $data): void
    {
        app(PortalNotificationSettings::class)->save(User::findOrFail('a'), $data + ['kind' => 'tenant', 'scope' => 'default', 'enabled' => false]);
    }

    public function test_defaults_individual_overrides_and_reset_are_independent_by_account_and_portal(): void
    {
        $service = app(PortalNotificationSettings::class);
        $users = User::all();
        $this->assertCount(6, $service->filterRecipients($users));
        $this->save([]);
        $this->save(['scope' => 'individual', 'recipient_id' => 't1', 'enabled' => true]);
        $this->assertEqualsCanonicalizing(['a', 'b', 't1', 't3', 'o1'], $service->filterRecipients($users)->pluck('id')->all());
        $this->save(['kind' => 'owner']);
        $this->assertFalse($service->allows('o1'));
        $this->assertTrue($service->allows('t3'));
        $this->save(['scope' => 'individual', 'recipient_id' => 't1', 'use_default' => true, 'enabled' => true]);
        $this->assertFalse($service->allows('t1'));
        $this->assertArrayNotHasKey('t1', $service->configuration('a', 'tenant')['overrides']);
        $this->save(['enabled' => true]);
        $this->assertTrue($service->allows('t2'));
        $this->assertFalse($service->allows('o1'));
        $this->assertSame(0, Setting::where('user_id', 'b')->count());
    }

    public function test_account_scope_on_notification_overrides_creator_fallback_and_history_is_preserved(): void
    {
        $notices = app(NotificationService::class);
        $notices->send('a', 'test', 'Before disabling', [], ['t2']);
        $this->save([]);
        $this->assertNull($notices->send('a', 'test', 'Blocked', [], ['t2']));
        $this->assertSame(1, NotificationRecipient::where('user_id', 't2')->count());
        $notices->send('b', 'test', 'Different management context', ['management_user_id' => 'b'], ['t2']);
        $this->assertSame(2, NotificationRecipient::where('user_id', 't2')->count());
        $notices->send('a', 'test', 'Managers keep their notifications', ['management_user_id' => 'a'], ['a']);
        $this->assertSame(1, NotificationRecipient::where('user_id', 'a')->count());
    }

    public function test_foreign_and_wrong_portal_individuals_cannot_be_modified(): void
    {
        foreach (['t3', 'o1'] as $id) {
            try {
                $this->save(['scope' => 'individual', 'recipient_id' => $id]);
                $this->fail('A foreign or wrong-portal user was accepted.');
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
                $this->assertSame(0, Setting::count());
            }
        }
    }

    public function test_every_user_can_save_only_their_personal_notification_preference_and_payload_is_validated(): void
    {
        $actor = User::findOrFail('a');
        $actor->account_permissions = [];
        $this->actingAs($actor);
        $controller = app(SettingsController::class);
        $payload = ['portal_notifications' => ['kind' => 'tenant', 'scope' => 'default', 'enabled' => false]];
        $response = $controller->update(Request::create('/settings', 'PATCH', $payload), app(SettingService::class));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('You have no permission.', session('error'));
        $this->assertSame(0, Setting::count());
        foreach ([['enabled' => 'invalid'], ['enabled' => false, 'recipient_id' => 't3'], []] as $invalid) {
            try {
                $controller->update(Request::create('/settings', 'PATCH', ['notification_preferences' => $invalid]), app(SettingService::class));
                $this->fail('Invalid preference payload accepted.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $response = $controller->update(Request::create('/settings', 'PATCH', ['notification_preferences' => ['enabled' => false]]), app(SettingService::class));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertFalse(app(PortalNotificationSettings::class)->allows('a'));
        $this->assertTrue(app(PortalNotificationSettings::class)->allows('t1'));
    }

    public function test_rendered_personal_setting_has_one_toggle_and_no_other_user_selector(): void
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $html = view('adminSide.setting.partials.notification-preferences')->render();
        $this->assertStringNotContainsString('t1@example.test', $html);
        $this->assertStringNotContainsString('t3@example.test', $html);
        $this->assertStringNotContainsString('Use account default', $html);
        $this->assertSame(1, substr_count($html, 'role="switch"'));
        $this->assertStringContainsString('Save Notification Settings', $html);
    }

    public function test_personal_preferences_apply_to_every_role_and_override_legacy_account_defaults(): void
    {
        $service = app(PortalNotificationSettings::class);
        $this->save([]);
        $this->assertFalse($service->allows('t1'));
        foreach (['staff', 'admin'] as $role) DB::table('users')->insert(['id' => $role, 'name' => $role, 'email' => $role.'@example.test', 'role' => $role]);
        foreach (['a', 'b', 't1', 'o1', 'staff', 'admin'] as $id) {
            $user = User::findOrFail($id);
            $this->actingAs($user);
            $service->savePersonal($user, false);
            $this->assertFalse($service->allows($id, 'a'));
            $service->savePersonal($user, true);
            $this->assertTrue($service->allows($id, 'a'));
            $this->assertTrue($service->allows($id, 'b'));
        }
        $this->assertFalse($service->allows('t2'));
        $this->actingAs(User::findOrFail('a'));
        try {
            $service->savePersonal(User::findOrFail('t3'), false);
            $this->fail('A non-admin changed another user.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }
}
