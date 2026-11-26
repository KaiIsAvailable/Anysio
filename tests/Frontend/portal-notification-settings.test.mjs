import test from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import vm from 'node:vm';

const rendered = JSON.parse(execFileSync('php', ['-r', `
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
foreach (['users' => ['name', 'email', 'role'], 'settings' => ['user_id', 'key', 'value']] as $name => $columns) {
    Illuminate\\Support\\Facades\\Schema::create($name, function ($t) use ($columns) {
        $t->string('id')->primary();
        foreach ($columns as $column) $t->text($column);
    });
}
Illuminate\\Support\\Facades\\Gate::swap(new Illuminate\\Auth\\Access\\Gate($app, fn () => auth()->user()));
view()->share('errors', new Illuminate\\Support\\ViewErrorBag());
$rendered = [];
foreach (['ownerAdmin', 'agentAdmin', 'staff', 'admin', 'tenant', 'owner'] as $role) {
    Illuminate\\Support\\Facades\\DB::table('users')->insert(['id' => $role, 'name' => $role, 'email' => $role.'@example.test', 'role' => $role]);
    Illuminate\\Support\\Facades\\DB::table('settings')->insert(['id' => $role, 'user_id' => $role, 'key' => App\\Services\\PortalNotificationSettings::PERSONAL_KEY, 'value' => '{"enabled":false}']);
    Illuminate\\Support\\Facades\\Auth::setUser(App\\Models\\User::find($role));
    $rendered[$role] = view('adminSide.setting.partials.notification-preferences')->render();
}
echo json_encode($rendered);
`], { encoding: 'utf8', cwd: new URL('../../', import.meta.url), env: {
    ...process.env, APP_ENV: 'testing', DB_CONNECTION: 'sqlite', DB_DATABASE: ':memory:', CACHE_STORE: 'array', SESSION_DRIVER: 'array',
} }));

test('Every user type gets one toggle initialized from their own saved preference', () => {
    for (const html of Object.values(rendered)) {
        const context = vm.createContext(vm.runInNewContext('(' + html.match(/x-data="([\s\S]*?)"/)[1] + ')', {
            notificationPreferences: options => ({ notificationsEnabled: options.initialEnabled }),
        }));
        assert.equal(context.notificationsEnabled, false);
        const toggle = html.match(/id="personal-notifications-enabled"[\s\S]*?@click="([^"]+)"/)[1];
        vm.runInContext(toggle, context);
        assert.equal(context.notificationsEnabled, true);
        vm.runInContext(toggle, context);
        assert.equal(context.notificationsEnabled, false);
        assert.equal((html.match(/role="switch"/g) || []).length, 1);
        assert.match(html, /name="notification_preferences\[enabled\]"/);
        assert.match(html, /Enable Edit/);
        assert.match(html, /:disabled="!editingNotifications \|\| savingPreferences/);
        assert.doesNotMatch(html, /Send test notification|sendTestNotification\(\)/);
        assert.doesNotMatch(html, /Use account default|portal_notifications\[/);
    }
});

test('Portal headings match the target user and no person selector appears in personal settings', () => {
    assert.match(rendered.tenant, /Tenant Settings/);
    assert.doesNotMatch(rendered.tenant, /Owner Settings/);
    assert.match(rendered.owner, /Owner Settings/);
    assert.doesNotMatch(rendered.owner, /Tenant Settings/);
    for (const html of Object.values(rendered)) assert.doesNotMatch(html, /Select User|selectPerson|x-model="person"/);
});
