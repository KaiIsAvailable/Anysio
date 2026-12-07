<?php

namespace Tests\Feature;

use App\Models\{Lease, Notification, Property, Room, Ticket, TicketMsg, Unit, User};
use App\Services\NotificationService;
use App\Services\TenantCustomerService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Schema, Storage};
use Illuminate\Support\Str;
use Tests\TestCase;

class TenantCustomerServiceTest extends TestCase
{
    private User $tenantUser;
    private string $tenantId;
    private string $ownerId;
    private string $managerId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        foreach (['users', 'owners', 'tenants', 'properties', 'units', 'rooms', 'leases', 'tickets', 'ticket_msgs', 'audit_logs'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->string('id')->primary();
                $t->timestamps();
                $columns = match ($table) {
                    'users' => ['name', 'email', 'password', 'role', 'email_verified_at', 'account_permissions'],
                    'tenants' => ['user_id', 'created_by'],
                    'owners' => ['user_id', 'agent_id'],
                    'properties' => ['name', 'owner_id', 'created_by'],
                    'units' => ['unit_no', 'owner_id', 'property_id', 'created_by'],
                    'rooms' => ['room_no', 'owner_id', 'unit_id'],
                    'leases' => ['tenant_id', 'leasable_type', 'leasable_id', 'status', 'start_date', 'end_date', 'checked_out_at', 'agreement_ended_at'],
                    'tickets' => ['sender_id', 'receive_id', 'lease_id', 'category', 'subject', 'status'],
                    'ticket_msgs' => ['ticket_id', 'sender_type', 'message', 'status', 'read_at', 'read_by', 'group_id', 'reply_to_id'],
                    'audit_logs' => ['user_id', 'event', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'ip_address', 'user_agent'],
                };
                foreach ($columns as $column) $t->text($column)->nullable();
                if ($table === 'ticket_msgs') $t->unsignedInteger('revision')->default(0);
                if ($table === 'leases') $t->boolean('is_current')->default(true);
            });
        }
        Schema::create('staff', function (Blueprint $t) { $t->string('id'); $t->string('user_id'); $t->string('user_mgnt_id')->nullable(); });
        Schema::create('permissions', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('guard_name'); });
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('guard_name'); $t->string('team_id')->nullable(); });
        Schema::create('role_has_permissions', function (Blueprint $t) { $t->unsignedBigInteger('permission_id'); $t->unsignedBigInteger('role_id'); });
        Schema::create('model_has_roles', function (Blueprint $t) { $t->unsignedBigInteger('role_id'); $t->string('model_type'); $t->string('model_id'); $t->string('team_id'); });
        Schema::create('model_has_permissions', function (Blueprint $t) { $t->unsignedBigInteger('permission_id'); $t->string('model_type'); $t->string('model_id'); $t->string('team_id'); });
        Schema::create('user_management', function (Blueprint $t) { $t->string('id'); $t->string('user_id'); $t->softDeletes(); });
        Schema::create('invoices', function (Blueprint $t) { $t->string('id'); $t->string('user_id'); $t->string('context'); $t->string('status'); $t->timestamps(); $t->softDeletes(); });
        \Tests\Support\NotificationSchema::create();
        Storage::fake('local');
        $this->tenantUser = $this->user('tenant');
        $this->ownerId = $this->user('owner')->id;
        $this->managerId = $this->user('agentAdmin')->id;
        $this->tenantId = (string) Str::ulid();
        DB::table('tenants')->insert(['id' => $this->tenantId, 'user_id' => $this->tenantUser->id, 'created_by' => $this->managerId]);
        $this->actingAs($this->tenantUser);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $role): User
    {
        $id = (string) Str::ulid();
        DB::table('users')->insert(['id' => $id, 'name' => $role, 'email' => $id.'@example.test', 'role' => $role, 'email_verified_at' => now(),
            'account_permissions' => in_array($role, ['agentAdmin', 'ownerAdmin'], true) ? json_encode(['service request.tab', 'service request.reply']) : null]);
        return User::findOrFail($id);
    }

    private function lease(array $overrides = []): Lease
    {
        $property = (string) Str::ulid();
        DB::table('properties')->insert(['id' => $property, 'name' => 'Test Property', 'owner_id' => $this->ownerId, 'created_by' => $this->managerId]);
        $id = (string) Str::ulid();
        DB::table('leases')->insert(array_merge([
            'id' => $id, 'tenant_id' => $this->tenantId, 'leasable_type' => Property::class, 'leasable_id' => $property,
            'status' => 'New', 'is_current' => true, 'start_date' => today()->toDateString(), 'end_date' => today()->toDateString(),
        ], $overrides));
        return Lease::findOrFail($id);
    }

    private function ticket(string $status = 'pending', ?string $sender = null): Ticket
    {
        $id = (string) Str::ulid();
        DB::table('tickets')->insert(['id' => $id, 'sender_id' => $sender ?? $this->tenantUser->id, 'status' => $status, 'category' => 'QNA', 'subject' => 'Test']);
        return Ticket::findOrFail($id);
    }

    public function test_replying_to_any_attachment_quotes_the_entire_sent_group(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->managerId]);
        $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [
            ['type' => 'text', 'text' => 'test 18'],
            ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('one.txt', 'One')],
            ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('two.txt', 'Two')],
        ]])->assertOk();
        $parts = $ticket->messages()->orderBy('id')->get();
        $this->actingAs(User::findOrFail($this->managerId));
        $response = $this->postJson(route('admin.maintenance.reply', $ticket), ['reply_to_id' => $parts->last()->id,
            'items' => [['type' => 'text', 'text' => 'Reply to all']]])->assertOk();
        $this->assertSame($parts->first()->id, $response->json('messages.3.reply_to.id'));
        $this->assertSame('test 18 · 2 attachments', $response->json('messages.3.reply_to.text'));
        $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()->assertJsonPath('messages.3.reply_to.text', 'test 18 · 2 attachments');
    }

    public function test_quoted_replies_persist_with_text_and_files_and_sync_the_real_sender_name(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->ownerId, 'lease_id' => $this->lease()->id]);
        DB::table('users')->where('id', $this->managerId)->update(['name' => 'Alicia Manager']);
        $this->actingAs(User::findOrFail($this->managerId));
        $original = $ticket->messages()->create(['sender_type' => 'agentAdmin', 'message' => "When can we visit?\nPlease confirm."]);
        $cursor = $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()->json('cursor');
        $this->actingAs($this->tenantUser);
        $response = $this->postJson(route('tenants.customerService.reply', $ticket), [
            'reply_to_id' => $original->id,
            'items' => [
                ['type' => 'text', 'text' => 'Tomorrow morning.'],
                ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('details.txt', 'Access details')],
            ],
        ])->assertOk();
        $replies = $ticket->messages()->where('reply_to_id', $original->id)->get();
        $this->assertCount(2, $replies);
        $this->assertCount(1, $replies->pluck('group_id')->unique());
        $this->assertSame('Alicia Manager', $response->json('messages.1.reply_to.sender_label'));
        $this->assertSame('When can we visit? Please confirm.', $response->json('messages.1.reply_to.text'));
        $html = $this->getJson(route('tenants.customerService.show', [$ticket, 'fragment' => 1]))->assertOk()->json('html');
        $this->assertSame(1, substr_count($html, 'data-message-quote'));
        $this->assertStringContainsString('title="Reply"', $html);
        $this->actingAs(User::findOrFail($this->managerId));
        $sync = $this->getJson(route('admin.maintenance.index', ['sync' => 1, 'ticket' => $ticket->id, 'cursor' => $cursor]))
            ->assertOk()->assertJsonCount(2, 'messages')->assertJsonPath('messages.0.reply_to.own', true);
        $this->assertSame('Alicia Manager', $sync->json('messages.0.reply_to.sender_label'));
        $this->actingAs($this->tenantUser);
        $answer = $replies->firstWhere('message', 'Tomorrow morning.');
        $this->patchJson(route('tenants.customerService.messages.update', [$ticket, $answer]), ['items' => [['type' => 'text', 'text' => 'Tomorrow afternoon.']]])->assertOk();
        $this->assertSame($original->id, $answer->fresh()->reply_to_id);
        $this->actingAs(User::findOrFail($this->managerId));
        $this->patchJson(route('admin.maintenance.messages.update', [$ticket, $original]), ['items' => [['type' => 'text', 'text' => 'Updated appointment']]])->assertOk();
        $this->actingAs($this->tenantUser);
        $this->getJson(route('tenants.customerService.show', $ticket))->assertOk()->assertJsonPath('messages.1.reply_to.text', 'Updated appointment');
        $this->actingAs(User::findOrFail($this->managerId));
        $this->deleteJson(route('admin.maintenance.messages.destroy', [$ticket, $original]))->assertOk();
        $this->actingAs($this->tenantUser);
        $this->getJson(route('tenants.customerService.show', $ticket))->assertOk()->assertJsonCount(3, 'messages')
            ->assertJsonPath('messages.1.reply_to.deleted', true)->assertJsonPath('messages.1.reply_to.text', 'This message is no longer available.');
    }

    public function test_quoted_replies_validate_ticket_scope_permission_and_closed_conversations_before_upload(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->ownerId, 'lease_id' => $this->lease()->id]);
        $original = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Reported issue']);
        $foreign = $this->ticket()->messages()->create(['sender_type' => 'tenant', 'message' => 'Other conversation']);
        $system = $ticket->messages()->create(['sender_type' => 'system', 'message' => 'Maintenance created']);
        $payload = fn ($id) => ['reply_to_id' => $id, 'items' => [['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('note.txt', 'Note')]]];
        foreach ([$foreign->id, $system->id, (string) Str::ulid(), 'invalid'] as $id) {
            $this->postJson(route('tenants.customerService.reply', $ticket), $payload($id))->assertUnprocessable();
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(2, $ticket->messages()->count());
        foreach (config('customer_service.closed_statuses') as $status) {
            $ticket->update(['status' => $status]);
            $this->postJson(route('tenants.customerService.reply', $ticket), $payload($original->id))->assertForbidden();
            $this->getJson(route('tenants.customerService.show', $ticket))->assertOk()->assertJsonPath('messages.0.can_reply', false);
        }
        $ticket->update(['status' => 'pending']);
        $this->actingAs($this->staffFor($this->managerId));
        $this->postJson(route('admin.maintenance.reply', $ticket), $payload($original->id))->assertForbidden();
        $this->actingAs($this->staffFor($this->managerId, reply: true));
        $this->postJson(route('admin.maintenance.reply', $ticket), $payload($original->id))->assertOk()->assertJsonPath('messages.2.reply_to.id', $original->id);
    }

    public function test_attachment_reply_uses_type_without_filename_and_historical_bad_references_do_not_leak(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->managerId]);
        $path = 'ticket-attachments/'.$ticket->id.'/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4');
        $file = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => $path]);
        $this->postJson(route('tenants.customerService.reply', $ticket), ['reply_to_id' => $file->id, 'items' => [['type' => 'text', 'text' => 'This is the document.']]])
            ->assertOk()->assertJsonPath('messages.1.reply_to.text', 'PDF attachment');
        $this->deleteJson(route('tenants.customerService.messages.destroy', [$ticket, $file]))->assertOk()->assertJsonPath('messages.1.reply_to.deleted', true);
        $other = $this->ticket('pending', $this->user('tenant')->id)->messages()->create(['sender_type' => 'tenant', 'message' => 'Foreign confidential content']);
        $bad = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Legacy reply', 'reply_to_id' => $other->id]);
        $result = $this->getJson(route('tenants.customerService.show', $ticket))->assertOk()->assertDontSee('Foreign confidential content');
        $this->assertTrue(collect($result->json('messages'))->firstWhere('id', $bad->id)['reply_to']['deleted']);
        $long = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => str_repeat('界', 181)]);
        $this->assertSame(str_repeat('界', 180).'…', app(TenantCustomerService::class)->replyExcerpt($long));
    }

    public function test_message_edit_and_delete_sync_without_losing_receipts_or_same_second_edits(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->managerId]);
        $message = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Original']);
        $message->status = 'read';
        $message->read_at = now();
        $message->read_by = $this->ownerId;
        $message->save();
        $initial = $this->getJson(route('tenants.customerService.show', [$ticket, 'fragment' => 1]))->assertOk();
        $this->assertStringContainsString('data-message-action="edit"', $initial->json('html'));
        $this->actingAs(User::findOrFail($this->managerId));
        $ownerCursor = $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()->json('cursor');
        $this->actingAs($this->tenantUser);
        Carbon::setTestNow('2026-11-26 12:00:00');
        foreach (['First edit', 'Second edit'] as $revision => $text) {
            $this->patchJson(route('tenants.customerService.messages.update', [$ticket, $message]), ['items' => [['type' => 'text', 'text' => $text]]])
                ->assertOk()->assertJsonPath('messages.0.text', $text)->assertJsonPath('messages.0.revision', $revision + 1)
                ->assertJsonPath('messages.0.status', 'read');
        }
        $this->assertTrue($message->read_at->equalTo($message->fresh()->read_at));
        $this->actingAs(User::findOrFail($this->managerId));
        $sync = fn ($cursor) => $this->getJson(route('admin.maintenance.index', ['sync' => 1, 'ticket' => $ticket->id, 'cursor' => $cursor]));
        $edited = $sync($ownerCursor)->assertOk()->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.text', 'Second edit');
        $this->assertNull($edited->json('messages.0.update_url'));
        $this->actingAs($this->tenantUser);
        $deletion = $this->deleteJson(route('tenants.customerService.messages.destroy', [$ticket, $message]))
            ->assertOk()->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.text', 'Message deleted')
            ->assertJsonPath('messages.0.sender_label', $this->tenantUser->name)
            ->assertJsonPath('messages.0.deletion_notice', true)
            ->assertJsonPath('messages.0.own', true)
            ->assertJsonPath('messages.0.created_at', now('Asia/Kuala_Lumpur')->format('H:i'))
            ->assertJsonPath('messages.0.status', 'read')
            ->assertJsonPath('messages.0.can_reply', false);
        $this->assertDatabaseMissing('ticket_msgs', ['id' => $message->id, 'message' => 'Second edit']);
        $this->assertDatabaseHas('audit_logs', ['auditable_id' => $message->id, 'event' => 'updated', 'user_id' => $this->tenantUser->id]);
        $this->actingAs(User::findOrFail($this->managerId));
        $noticeId = $deletion->json('messages.0.id');
        $this->assertSame($message->id, $noticeId);
        $sync($edited->json('cursor'))->assertOk()->assertJsonPath('deleted_ids', [])
            ->assertJsonPath('messages.0.id', $noticeId)->assertJsonPath('messages.0.deletion_notice', true);
        $sync($edited->json('cursor'))->assertOk()->assertJsonPath('message_ids', [$noticeId]); // Expired/lost cursor also reconciles deletions.
    }

    public function test_message_actions_require_actual_authorship_ticket_scope_and_reply_permission(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->ownerId, 'lease_id' => $this->lease()->id]);
        $tenantMessage = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Tenant message']);
        $system = $ticket->messages()->create(['sender_type' => 'system', 'message' => 'Maintenance created']);
        $staff = $this->staffFor($this->managerId, reply: true);
        foreach ([$this->user('tenant'), User::findOrFail($this->managerId), $staff] as $actor) {
            $this->actingAs($actor);
            $prefix = $actor->isTenant() ? 'tenants.customerService' : 'admin.maintenance';
            foreach ([$tenantMessage, $system] as $message) {
                $this->patchJson(route($prefix.'.messages.update', [$ticket, $message]), ['items' => [['type' => 'text', 'text' => 'Forged']]])->assertForbidden();
                $this->deleteJson(route($prefix.'.messages.destroy', [$ticket, $message]))->assertForbidden();
            }
        }
        $this->actingAs($staff);
        $own = $ticket->messages()->create(['sender_type' => 'staff', 'message' => 'Staff message']);
        $this->patchJson(route('admin.maintenance.messages.update', [$ticket, $own]), ['items' => [['type' => 'text', 'text' => 'Staff edit']]])->assertOk();
        $this->actingAs($this->staffFor($this->managerId, reply: true));
        $this->deleteJson(route('admin.maintenance.messages.destroy', [$ticket, $own]))->assertForbidden();
        $this->actingAs($staff);
        DB::table('role_has_permissions')->where('permission_id', DB::table('permissions')->where('name', 'service request.reply')->value('id'))->delete();
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($staff->fresh());
        $this->deleteJson(route('admin.maintenance.messages.destroy', [$ticket, $own]))->assertForbidden();
        $this->actingAs($this->tenantUser);
        $otherTicket = $this->ticket();
        $this->deleteJson(route('tenants.customerService.messages.destroy', [$otherTicket, $tenantMessage]))->assertNotFound();
        $this->assertSame('Tenant message', $tenantMessage->fresh()->message);
    }

    public function test_group_edit_changes_only_text_and_delete_removes_the_entire_message(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->managerId]);
        $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [
            ['type' => 'text', 'text' => 'Keep this caption'],
            ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('one.txt', 'One')],
            ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('two.txt', 'Two')],
        ]])->assertOk();
        $messages = $ticket->messages()->orderBy('id')->get();
        $caption = $messages->firstWhere('message', 'Keep this caption');
        $files = $messages->reject(fn ($message) => $message->id === $caption->id)->values();
        $file = $files[0];
        $html = $this->getJson(route('tenants.customerService.show', [$ticket, 'fragment' => 1]))->assertOk()->json('html');
        $this->assertSame(1, substr_count($html, 'data-message-actions '));
        $this->patchJson(route('tenants.customerService.messages.update', [$ticket, $file]), ['items' => [['type' => 'text', 'text' => 'Replace file']]])->assertUnprocessable();
        $this->patchJson(route('tenants.customerService.messages.update', [$ticket, $caption]), ['items' => [['type' => 'text', 'text' => 'Edited caption']]])->assertOk();
        Storage::disk('local')->assertExists($file->message);
        Storage::disk('local')->assertExists($files[1]->message);
        $this->assertSame('Edited caption', $caption->fresh()->message);
        foreach ([' ', str_repeat('x', config('customer_service.max_text_length') + 1), $files[1]->message] as $text) {
            $this->patchJson(route('tenants.customerService.messages.update', [$ticket, $caption]), ['items' => [['type' => 'text', 'text' => $text]]])->assertUnprocessable();
        }
        $this->actingAs(User::findOrFail($this->managerId));
        $later = $ticket->messages()->create(['sender_type' => 'owner', 'message' => 'Later reply']);
        $this->actingAs($this->tenantUser);
        $this->travel(1)->minutes();
        $this->deleteJson(route('tenants.customerService.messages.destroy', [$ticket, $file]))
            ->assertOk()->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.id', $caption->id)
            ->assertJsonPath('messages.0.text', 'Message deleted')
            ->assertJsonPath('messages.0.created_at', now('Asia/Kuala_Lumpur')->format('H:i'))
            ->assertJsonPath('messages.1.id', $later->id);
        Storage::disk('local')->assertMissing($file->message);
        Storage::disk('local')->assertMissing($files[1]->message);
        $this->getJson(route('tenants.customerService.attachment', [$ticket, $file]))->assertNotFound();
        foreach ($files as $part) $this->assertDatabaseMissing('ticket_msgs', ['id' => $part->id]);
    }

    public function test_owner_and_management_can_edit_and_delete_their_own_messages(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->ownerId, 'lease_id' => $this->lease()->id]);
        foreach ([User::findOrFail($this->managerId)] as $actor) {
            $this->actingAs($actor);
            $own = $ticket->messages()->create(['sender_type' => $actor->role, 'message' => 'Own message']);
            $this->patchJson(route('admin.maintenance.messages.update', [$ticket, $own]), ['items' => [['type' => 'text', 'text' => 'Edited message']]])->assertOk();
            $this->assertSame('Edited message', $own->fresh()->message);
            $this->deleteJson(route('admin.maintenance.messages.destroy', [$ticket, $own]))->assertOk();
            $this->assertDatabaseHas('ticket_msgs', ['id' => $own->id, 'sender_type' => 'system']);
        }
    }

    public function test_closed_conversations_block_own_text_and_attachment_actions_for_both_sides(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->ownerId, 'lease_id' => $this->lease()->id]);
        $actors = [$this->tenantUser, User::findOrFail($this->managerId), $this->staffFor($this->managerId, reply: true)];
        foreach ($actors as $actor) {
            $this->actingAs($actor);
            $prefix = $actor->isTenant() ? 'tenants.customerService' : 'admin.maintenance';
            $own = $ticket->messages()->create(['sender_type' => $actor->role, 'message' => 'Own text']);
            $path = 'ticket-attachments/'.$ticket->id.'/'.Str::uuid().'.txt';
            Storage::disk('local')->put($path, 'Evidence');
            $file = $ticket->messages()->create(['sender_type' => $actor->role, 'message' => $path]);
            foreach (config('customer_service.closed_statuses') as $status) {
                $ticket->update(['status' => $status]);
                foreach ([$own, $file] as $message) {
                    $this->patchJson(route($prefix.'.messages.update', [$ticket, $message]), ['items' => [['type' => 'text', 'text' => 'Changed']]])->assertForbidden();
                    $this->deleteJson(route($prefix.'.messages.destroy', [$ticket, $message]))->assertForbidden();
                }
            }
            $html = $this->getJson(route($prefix.'.show', [$ticket, 'fragment' => 1]))->assertOk()->json('html');
            $this->assertStringNotContainsString('data-message-action="edit"', $html);
            $this->assertStringNotContainsString('data-message-action="delete"', $html);
            $this->assertSame('Own text', $own->fresh()->message);
            Storage::disk('local')->assertExists($path);
            $ticket->update(['status' => 'pending']);
        }
    }

    public function test_incremental_sync_two_identities_receipts_and_late_commit_order(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->managerId]);
        $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [['type' => 'text', 'text' => 'First']]])->assertOk();
        $first = $ticket->messages()->firstOrFail();
        $tenantCursor = $this->getJson(route('tenants.customerService.show', $ticket))->assertOk()->json('cursor');
        $this->actingAs(User::findOrFail($this->managerId));
        $ownerCursor = $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()->json('cursor');
        $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => [$first->id]])->assertOk();
        $readAt = $first->fresh()->read_at;
        $this->postJson(route('admin.maintenance.reply', $ticket), ['items' => [['type' => 'text', 'text' => 'Reply']]])->assertOk();
        $reply = $ticket->messages()->where('sender_type', 'agentAdmin')->firstOrFail();
        $this->actingAs($this->tenantUser);
        $sync = fn ($cursor) => $this->getJson(route('tenants.customerService.index', ['sync' => 1, 'ticket' => $ticket->id, 'cursor' => $cursor]));
        $result = $sync($tenantCursor)->assertOk()->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.id', $reply->id)->assertJsonPath('receipts.0.id', $first->id)->assertJsonPath('receipts.0.status', 'read');
        $cursor = $result->json('cursor');
        $unchanged = $sync($cursor)->assertOk()->assertJsonCount(0, 'messages')->assertJsonCount(0, 'receipts')->assertJsonPath('list_html', null);
        $this->assertSame('unread', $reply->fresh()->status, 'Fetching never marks read');
        $this->assertTrue($readAt->equalTo($first->fresh()->read_at));
        // An older ULID inserted after the snapshot models a transaction committing late.
        $late = '00000000000000000000000001';
        DB::table('ticket_msgs')->insert(['id' => $late, 'ticket_id' => $ticket->id, 'sender_type' => 'owner', 'message' => 'Late commit', 'status' => 'unread', 'created_at' => $first->created_at]);
        $sync($unchanged->json('cursor'))->assertOk()->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.id', $late);
        // A lost response consumes its cursor; replay must safely resync all IDs.
        $sync($unchanged->json('cursor'))->assertOk()->assertJsonCount(3, 'messages');
        $this->postJson(route('tenants.customerService.markRead', $ticket), ['message_ids' => [$reply->id]])->assertOk();
        $this->actingAs(User::findOrFail($this->managerId));
        $this->getJson(route('admin.maintenance.index', ['sync' => 1, 'ticket' => $ticket->id, 'cursor' => $ownerCursor]))
            ->assertOk()->assertJsonFragment(['id' => $reply->id, 'status' => 'read']);
    }

    public function test_sync_rechecks_scope_and_does_not_trust_another_users_cursor(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->ownerId, 'lease_id' => $this->lease()->id]);
        $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Private']);
        $cursor = $this->getJson(route('tenants.customerService.show', $ticket))->json('cursor');
        $other = $this->user('tenant');
        $this->actingAs($other);
        $this->getJson(route('tenants.customerService.index', ['sync' => 1, 'ticket' => $ticket->id, 'cursor' => $cursor]))->assertForbidden();
        $this->getJson(route('tenants.customerService.index', ['sync' => 1, 'cursor' => $cursor]))->assertOk()->assertDontSee('Private');
        $staff = $this->staffFor($this->managerId);
        $this->actingAs($staff);
        $this->getJson(route('admin.maintenance.index', ['sync' => 1, 'ticket' => $ticket->id]))->assertOk()->assertJsonPath('ticket.can_send', false);
        DB::table('staff')->where('user_id', $staff->id)->update(['user_mgnt_id' => null]);
        $this->getJson(route('admin.maintenance.index', ['sync' => 1, 'ticket' => $ticket->id]))->assertForbidden();
    }

    public function test_sync_isolated_measurement_and_unopened_subject_window(): void
    {
        $tickets = [];
        for ($i = 0; $i < 20; $i++) {
            $ticket = $this->ticket();
            $ticket->update(['subject' => 'Sync '.$i, 'receive_id' => $this->managerId]);
            $tickets[] = $ticket;
            for ($j = 0; $j < 10; $j++) $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'History '.$j]);
        }
        foreach ([$this->tenantUser, User::findOrFail($this->managerId)] as $actor) {
            $this->actingAs($actor);
            $prefix = $actor->isTenant() ? 'tenants.customerService' : 'admin.maintenance';
            $params = ['sync' => 1, 'ticket' => $tickets[0]->id, 'search' => 'Sync', 'page' => 2];
            $result = $this->getJson(route($prefix.'.index', $params))->assertOk();
            $samples = [];
            for ($i = 0; $i < 5; $i++) {
                $params['cursor'] = $result->json('cursor');
                DB::flushQueryLog(); DB::enableQueryLog();
                $start = hrtime(true);
                $result = $this->getJson(route($prefix.'.index', $params))->assertOk()->assertJsonCount(0, 'messages')->assertJsonPath('list_html', null);
                $samples[] = ['ms' => round((hrtime(true) - $start) / 1e6, 2), 'queries' => count(DB::getQueryLog())];
                DB::disableQueryLog();
            }
            fwrite(STDERR, "\nSync isolated ".$actor->role.' (20 tickets / 200 messages, SQLite memory, array cache, 5 warm requests): '.json_encode($samples)."\n");
        }
        $this->actingAs($this->tenantUser);
        $params = ['sync' => 1, 'ticket' => $tickets[0]->id, 'search' => 'Sync'];
        $initial = $this->getJson(route('tenants.customerService.index', $params))->assertOk();
        $this->actingAs(User::findOrFail($this->managerId));
        Carbon::setTestNow(now()->addMinute());
        $tickets[1]->messages()->create(['sender_type' => 'owner', 'message' => 'Unopened']);
        $this->actingAs($this->tenantUser);
        $params['cursor'] = $initial->json('cursor');
        $changed = $this->getJson(route('tenants.customerService.index', $params))->assertOk()->assertJsonCount(0, 'messages');
        $html = $changed->json('list_html');
        $this->assertStringContainsString('1 unread messages', $html);
        preg_match('/data-ticket-id="([^"]+)"/', $html, $firstRow);
        $this->assertSame($tickets[1]->id, $firstRow[1]);
        $this->assertStringContainsString('search=Sync', $html);
        // Also expose the existing relationship authorization cost, rather than
        // extrapolating the inexpensive legacy-owner fixture to managed leases.
        foreach ($tickets as $ticket) $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId]);
        foreach ([User::findOrFail($this->managerId), $this->staffFor($this->managerId)] as $actor) {
            $this->actingAs($actor);
            $params = ['sync' => 1, 'ticket' => $tickets[0]->id];
            $result = $this->getJson(route('admin.maintenance.index', $params))->assertOk();
            $samples = [];
            for ($i = 0; $i < 3; $i++) {
                $params['cursor'] = $result->json('cursor');
                DB::flushQueryLog(); DB::enableQueryLog(); $start = hrtime(true);
                $result = $this->getJson(route('admin.maintenance.index', $params))->assertOk()->assertJsonCount(0, 'messages')->assertJsonPath('list_html', null);
                $samples[] = ['ms' => round((hrtime(true) - $start) / 1e6, 2), 'queries' => count(DB::getQueryLog())];
                DB::disableQueryLog();
            }
            fwrite(STDERR, "\nSync managed leases ".$actor->role.' (20 leases / 201 messages, SQLite memory, array cache): '.json_encode($samples)."\n");
        }
    }

    public function test_bulk_scope_matches_single_ticket_checks_for_mixed_assets_and_actors(): void
    {
        $otherOwner = $this->user('owner');
        $otherManager = $this->user('ownerAdmin');
        $otherTenant = $this->user('tenant');
        $make = function (?Lease $lease, ?string $owner, ?string $sender = null) {
            $ticket = $this->ticket('pending', $sender);
            $ticket->update(['lease_id' => $lease?->id, 'receive_id' => $owner]);
            return $ticket;
        };
        $propertyLease = $this->lease();
        $good = [$make($propertyLease, $this->ownerId)->id];
        $good[] = $make($this->lease(['status' => 'expired', 'is_current' => false,
            'end_date' => today()->subYear()->toDateString()]), $this->ownerId)->id;
        $unitId = (string) Str::ulid();
        DB::table('units')->insert(['id' => $unitId, 'unit_no' => 'U', 'owner_id' => $otherOwner->id,
            'created_by' => $this->managerId, 'property_id' => $propertyLease->leasable_id]);
        $roomId = (string) Str::ulid();
        DB::table('rooms')->insert(['id' => $roomId, 'room_no' => 'R', 'unit_id' => $unitId]);
        foreach ([[Unit::class, $unitId], [Room::class, $roomId]] as [$type, $id]) {
            $lease = $this->lease(['leasable_type' => $type, 'leasable_id' => $id]);
            $good[] = $make($lease, $otherOwner->id)->id;
            $make($lease, $this->ownerId); // Property owner cannot replace unit owner.
        }
        $fallbackUnit = (string) Str::ulid();
        DB::table('units')->insert(['id' => $fallbackUnit, 'unit_no' => 'Fallback', 'owner_id' => $otherOwner->id,
            'created_by' => null, 'property_id' => $propertyLease->leasable_id]);
        $good[] = $make($this->lease(['leasable_type' => Unit::class, 'leasable_id' => $fallbackUnit]), $otherOwner->id)->id;
        $missingOwner = (string) Str::ulid();
        $missingOwnerLease = $this->lease();
        DB::table('properties')->where('id', $missingOwnerLease->leasable_id)->update(['owner_id' => $missingOwner]);
        $make($missingOwnerLease, $missingOwner);
        $ambiguousOwner = $this->user('owner');
        DB::table('owners')->insert(['id' => (string) Str::ulid(), 'user_id' => $ambiguousOwner->id, 'agent_id' => $otherManager->id]);
        $ambiguous = $this->lease();
        DB::table('properties')->where('id', $ambiguous->leasable_id)->update(['owner_id' => $ambiguousOwner->id]);
        $make($ambiguous, $ambiguousOwner->id); // Creator and owner-agent disagree.
        $missingAsset = $this->lease(['leasable_id' => (string) Str::ulid()]);
        $make($missingAsset, $this->ownerId);
        $make($this->lease(['tenant_id' => (string) Str::ulid()]), $this->ownerId);
        $make($propertyLease, $this->ownerId, $otherTenant->id);
        $make($propertyLease, $this->ownerId, $this->managerId); // Non-tenant sender.
        $missingLease = $make(null, $this->ownerId);
        $missingLease->update(['lease_id' => (string) Str::ulid()]);
        $make(null, null);
        $legacyOwner = $this->user('owner');
        DB::table('owners')->insert(['id' => (string) Str::ulid(), 'user_id' => $legacyOwner->id, 'agent_id' => $this->managerId]);
        $good[] = $make(null, $legacyOwner->id)->id;
        $make(null, $otherOwner->id); // No recorded legacy management relationship.

        $service = app(TenantCustomerService::class);
        $actors = [$this->tenantUser, $otherTenant, User::findOrFail($this->managerId), $otherOwner,
            User::findOrFail($this->managerId), $otherManager, $this->user('admin'),
            $this->staffFor($this->managerId), $this->staffFor($this->ownerId), $this->staffFor($otherManager->id),
            $this->staffFor($this->managerId, false), $this->staffFor($this->managerId, true, $otherManager->id)];
        foreach ($actors as $actor) {
            $this->actingAs($actor);
            $expected = Ticket::all()->filter(fn ($ticket) => $service->canAccess($ticket, $actor))->modelKeys();
            try {
                $actual = $service->visibleTickets($actor)->pluck('id')->all();
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
                $actual = [];
            }
            $this->assertEqualsCanonicalizing($expected, $actual, $actor->role.' '.$actor->id);
            if ($actor->id === $this->managerId) $this->assertEqualsCanonicalizing($good, $actual);
        }
        // Reusing the same resolver must not retain another lease/user's scope.
        $resolver = app(\App\Services\LeaseManagementResolver::class);
        $leases = Lease::with('leasable')->get();
        $expected = $leases->mapWithKeys(fn ($lease) => [$lease->id => $resolver->resolve($lease)?->id])->all();
        $this->assertSame($expected, $resolver->resolveMany(Lease::with('leasable')->get()));
        $this->actingAs($otherTenant);
        $this->assertFalse($service->canAccess(Ticket::findOrFail($good[0]), User::findOrFail($this->managerId)), 'An arbitrary actor cannot borrow the current login mapping');
    }

    public function test_bulk_scope_rechecks_staff_mapping_permissions_and_ownership_between_calls(): void
    {
        $lease = $this->lease();
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->ownerId, 'lease_id' => $lease->id]);
        $staff = $this->staffFor($this->managerId);
        $this->actingAs($staff);
        $service = app(TenantCustomerService::class);
        $this->assertSame([$ticket->id], $service->visibleTickets($staff)->pluck('id')->all());
        DB::table('properties')->where('id', $lease->leasable_id)->update(['created_by' => $this->user('agentAdmin')->id]);
        $this->assertSame([], $service->visibleTickets($staff)->pluck('id')->all());
        DB::table('properties')->where('id', $lease->leasable_id)->update(['created_by' => $this->managerId]);
        $this->assertSame([$ticket->id], $service->visibleTickets($staff)->pluck('id')->all());
        $mapping = DB::table('staff')->where('user_id', $staff->id)->value('user_mgnt_id');
        DB::table('staff')->where('user_id', $staff->id)->update(['user_mgnt_id' => null]);
        $this->getJson(route('admin.maintenance.index', ['sync' => 1]))->assertForbidden();
        DB::table('staff')->where('user_id', $staff->id)->update(['user_mgnt_id' => $mapping]);
        $this->getJson(route('admin.maintenance.index', ['sync' => 1]))->assertOk();
        DB::table('model_has_roles')->where('model_id', $staff->id)->delete();
        $this->getJson(route('admin.maintenance.index', ['sync' => 1]))->assertForbidden();
    }

    public function test_bulk_scope_query_count_does_not_grow_per_ticket(): void
    {
        $staff = $this->staffFor($this->managerId);
        $this->actingAs($staff);
        $counts = [];
        app(TenantCustomerService::class)->visibleTickets($staff)->get(); // Warm Gate/permission setup equally.
        foreach ([5, 35] as $additional) {
            for ($i = 0; $i < $additional; $i++) {
                $ticket = $this->ticket();
                $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId]);
            }
            DB::flushQueryLog(); DB::enableQueryLog();
            app(TenantCustomerService::class)->visibleTickets($staff)->get();
            $counts[] = count(DB::getQueryLog()); DB::disableQueryLog();
        }
        $this->assertLessThanOrEqual($counts[0], $counts[1], '5 versus 40 distinct leases must not introduce per-ticket queries');
        fwrite(STDERR, "\nBulk staff scope queries (5 / 40 leases): ".json_encode($counts)."\n");
    }

    public function test_ticket_creation_notifies_only_its_authorized_management_and_staff_and_queues_push(): void
    {
        $this->lease();
        $staff = $this->staffFor($this->managerId);
        $denied = $this->staffFor($this->managerId, false);
        $foreign = $this->staffFor($this->user('agentAdmin')->id);
        (require database_path('migrations/2026_11_23_000001_create_push_subscriptions_table.php'))->up();
        \App\Models\PushSubscription::create(['user_id' => $staff->id, 'endpoint_hash' => hash('sha256', 'staff-device'),
            'endpoint' => 'https://fcm.googleapis.com/device', 'public_key' => 'key', 'auth_token' => 'token', 'session_hash' => hash('sha256', 'session')]);
        config(['webpush.public_key' => 'public', 'webpush.private_key' => 'private']);
        \Illuminate\Support\Facades\Bus::fake();
        $response = $this->postJson(route('tenants.customerService.store'), $this->batch())->assertCreated();
        $this->assertDatabaseCount('notifications', 1);
        $notice = \App\Models\Notification::sole();
        $this->assertSame('ticket_received', $notice->type);
        // The owner receives the ticket on record but is not notified: owners don't use service requests.
        $expected = collect([$this->managerId, $staff->id])->sort()->values()->all();
        $this->assertSame($expected, \App\Models\NotificationRecipient::orderBy('user_id')->pluck('user_id')->all());
        $this->assertSame(route('admin.maintenance.index', ['ticket' => $response->json('ticket.id')]), $notice->data['url']);
        \Illuminate\Support\Facades\Bus::assertDispatched(\App\Jobs\SendNotificationPush::class, 1);
        $this->assertDatabaseMissing('notification_recipients', ['user_id' => $denied->id]);
        $this->assertDatabaseMissing('notification_recipients', ['user_id' => $foreign->id]);
    }

    public function test_ticket_reply_batch_creates_one_notice_and_management_reply_notifies_only_tenant(): void
    {
        $this->lease();
        $created = $this->postJson(route('tenants.customerService.store'), $this->batch())->assertCreated();
        $ticket = Ticket::findOrFail($created->json('ticket.id'));
        $ticket->update(['subject' => 'Light Bulb Rosak']);
        $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [
            ['type' => 'text', 'text' => 'One'], ['type' => 'text', 'text' => 'Two'],
        ]])->assertOk();
        $this->assertSame(1, \App\Models\Notification::where('type', 'ticket_reply')->count());
        $this->assertSame('One Two', \App\Models\Notification::where('type', 'ticket_reply')->sole()->data['message_preview']);
        $staff = $this->staffFor($this->managerId, reply: true);
        $this->actingAs($staff)->postJson(route('admin.maintenance.reply', $ticket), ['items' => [
            ['type' => 'text', 'text' => 'abc'],
        ]])->assertOk();
        $notice = \App\Models\Notification::where('created_by', $staff->id)->sole();
        $this->assertSame([$this->tenantUser->id], $notice->recipients()->pluck('user_id')->all());
        $this->assertSame(route('tenants.customerService.index', ['ticket' => $ticket->id]), $notice->data['url']);
        $this->assertSame(['title' => 'Light Bulb Rosak', 'body' => 'abc'], app(\App\Services\NotificationService::class)->pushMessage($notice));
        $this->assertSame('abc', $notice->data['details']);
    }

    public function test_customer_service_alerts_require_message_read_receipts_and_skip_notification_read_all(): void
    {
        Carbon::setTestNow(now()->startOfSecond());
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->ownerId, 'lease_id' => $this->lease()->id]);
        $staff = $this->staffFor($this->managerId, reply: true);
        $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [
            ['type' => 'text', 'text' => 'One'], ['type' => 'text', 'text' => 'Two'],
        ]])->assertOk();
        $notice = Notification::where('type', 'ticket_reply')->sole();
        $ids = $notice->data['message_ids'];
        $this->assertCount(2, $ids);
        $recipient = $notice->recipients()->where('user_id', $staff->id)->sole();
        $managerRecipient = $notice->recipients()->where('user_id', $this->managerId)->sole();

        // Another batch at the same timestamp must remain unread.
        $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [['type' => 'text', 'text' => 'Later']]])->assertOk();
        $later = Notification::whereKeyNot($notice->id)->sole()->recipients()->where('user_id', $staff->id)->sole();
        $ordinary = app(NotificationService::class)->sendType('invoice_received', ['id' => 'invoice', 'name' => 'INV01', 'amount' => '1.00'], [$staff->id]);

        $this->actingAs($staff);
        $this->patchJson(route('admin.notifications.read-all'))->assertOk()->assertJsonPath('updated', 1);
        $this->assertNull($recipient->fresh()->read_at);
        $this->assertNull($later->fresh()->read_at);
        $this->assertNotNull($ordinary->recipients()->sole()->read_at);
        $this->assertSame(3, $ticket->messages()->where('status', 'unread')->count());
        $this->patchJson(route('admin.notifications.read', $recipient))->assertStatus(409);
        $this->getJson(route('admin.maintenance.show', $ticket))->assertOk();
        $this->assertNull($recipient->fresh()->read_at, 'Fetching a conversation is not a read receipt.');

        $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => [$ids[0]]])->assertOk();
        $this->assertNull($recipient->fresh()->read_at, 'The whole notification batch must be read.');
        $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => [$ids[1]]])->assertOk();
        $this->assertNotNull($recipient->fresh()->read_at);
        $this->assertNull($later->fresh()->read_at);
        $this->assertNull($managerRecipient->fresh()->read_at, 'Only the reader\'s own notification is acknowledged.');

        $this->actingAs(User::findOrFail($this->managerId))
            ->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => $ids])->assertOk();
        $this->assertNotNull($managerRecipient->fresh()->read_at, 'A second authorized reader can acknowledge already-read messages.');
    }

    public function test_tenant_alert_is_acknowledged_only_after_reading_its_incoming_message(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->managerId]);
        $this->actingAs(User::findOrFail($this->managerId))
            ->postJson(route('admin.maintenance.reply', $ticket), ['items' => [['type' => 'text', 'text' => 'Please check']]])->assertOk();
        $notification = Notification::where('type', 'ticket_reply')->sole();
        $recipient = $notification->recipients()->where('user_id', $this->tenantUser->id)->sole();
        $messageId = $notification->data['message_ids'][0];

        $this->actingAs($this->tenantUser)->patchJson(route('admin.notifications.read-all'))
            ->assertOk()->assertJsonPath('updated', 0);
        $this->patchJson(route('admin.notifications.read', $recipient))->assertStatus(409);
        $this->assertNull($recipient->fresh()->read_at);
        $this->postJson(route('tenants.customerService.markRead', $ticket), ['message_ids' => [$messageId]])->assertOk();
        $readAt = $recipient->fresh()->read_at;
        $this->assertNotNull($readAt);
        $this->getJson(route('admin.notifications.index'))->assertOk()->assertJsonPath('0.is_read', true);
        $this->postJson(route('tenants.customerService.markRead', $ticket), ['message_ids' => [$messageId]])->assertOk();
        $this->assertTrue($readAt->equalTo($recipient->fresh()->read_at));
    }

    public function test_legacy_customer_service_alerts_follow_read_messages_without_clearing_new_arrivals(): void
    {
        Carbon::setTestNow(now()->startOfSecond());
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->managerId]);
        $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [['type' => 'text', 'text' => 'Legacy']]])->assertOk();
        $notification = Notification::where('type', 'ticket_reply')->sole();
        $ids = $notification->data['message_ids'];
        $notification->update(['data' => array_diff_key($notification->data, ['message_ids' => true])]);
        $recipient = $notification->recipients()->where('user_id', $this->managerId)->sole();

        Carbon::setTestNow(now()->addSecond());
        $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [['type' => 'text', 'text' => 'New arrival']]])->assertOk();
        $later = Notification::whereKeyNot($notification->id)->sole()->recipients()->where('user_id', $this->managerId)->sole();
        $this->actingAs(User::findOrFail($this->managerId))
            ->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => $ids])->assertOk();
        $this->assertNotNull($recipient->fresh()->read_at);
        $this->assertNull($later->fresh()->read_at);
    }

    public function test_attachment_only_ticket_preview_never_contains_the_upload_path(): void
    {
        $this->lease();
        $created = $this->postJson(route('tenants.customerService.store'), $this->batch())->assertCreated();
        $ticket = Ticket::findOrFail($created->json('ticket.id'));
        $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [
            ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('proof.txt', 'Private attachment')],
        ]])->assertOk();
        $notice = \App\Models\Notification::where('type', 'ticket_reply')->sole();
        $this->assertSame('1 attachment (TXT)', $notice->data['message_preview']);
        $this->assertSame('1 attachment (TXT)', app(\App\Services\NotificationService::class)->pushMessage($notice)['body']);
    }

    public function test_ticket_attachment_summary_is_shared_by_bell_and_phone_banner_and_survives_long_captions(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId]);
        $manager = User::findOrFail($this->managerId);
        $this->actingAs($manager);
        $service = app(\App\Services\NotificationService::class);
        $files = [
            ['type' => 'file', 'extension' => 'png'],
            ['type' => 'file', 'extension' => 'mp4'],
            ['type' => 'file', 'extension' => 'pdf'],
            ['type' => 'file', 'extension' => 'png'],
        ];
        $service->ticketMessageSent($ticket, $manager, false, [['type' => 'text', 'text' => 'Please check the damage'], ...$files]);
        $notice = \App\Models\Notification::where('type', 'ticket_reply')->sole();
        $expected = 'Please check the damage · 4 attachments (PNG, MP4, PDF)';
        $this->assertSame(4, $notice->data['attachment_count']);
        $this->assertSame(['PNG', 'MP4', 'PDF'], $notice->data['attachment_types']);
        $this->assertSame($expected, $notice->data['message_preview']);
        $this->assertSame($expected, $notice->data['details']);
        $this->assertSame($expected, $service->pushMessage($notice)['body']);
        $this->actingAs($this->tenantUser)->getJson('/admin/notifications')->assertOk()
            ->assertJsonPath('0.data.details', $expected)->assertJsonPath('0.data.attachment_count', 4);
        $this->actingAs($manager);
        $service->ticketMessageSent($ticket, $manager, false, [['type' => 'text', 'text' => str_repeat('Long caption ', 100)], ...$files]);
        $latest = \App\Models\Notification::where('type', 'ticket_reply')->orderByDesc('id')->firstOrFail();
        $body = $service->pushMessage($latest)['body'];
        $this->assertLessThanOrEqual(240, mb_strlen($body));
        $this->assertStringEndsWith('4 attachments (PNG, MP4, PDF)', $body);
    }

    public function test_owner_admin_receives_one_notice_when_also_the_recorded_owner(): void
    {
        $this->lease();
        DB::table('users')->where('id', $this->managerId)->update(['role' => 'ownerAdmin']);
        DB::table('properties')->update(['owner_id' => $this->managerId]);
        $this->postJson(route('tenants.customerService.store'), $this->batch())->assertCreated();
        $this->assertSame([$this->managerId], \App\Models\NotificationRecipient::pluck('user_id')->all());
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_ticket_notifications_respect_preferences_and_roll_back_with_failed_message_batches(): void
    {
        $this->lease();
        DB::table('settings')->insert(['user_id' => $this->ownerId, 'key' => \App\Services\PortalNotificationSettings::PERSONAL_KEY,
            'value' => json_encode(['enabled' => false])]);
        $created = $this->postJson(route('tenants.customerService.store'), $this->batch())->assertCreated();
        $this->assertDatabaseMissing('notification_recipients', ['user_id' => $this->ownerId]);
        $ticket = Ticket::findOrFail($created->json('ticket.id'));
        $before = \App\Models\Notification::count();
        $messageCount = $ticket->messages()->count();
        (require database_path('migrations/2026_11_23_000001_create_push_subscriptions_table.php'))->up();
        \App\Models\PushSubscription::create(['user_id' => $this->managerId, 'endpoint_hash' => hash('sha256', 'manager-device'),
            'endpoint' => 'https://fcm.googleapis.com/device', 'public_key' => 'key', 'auth_token' => 'token', 'session_hash' => hash('sha256', 'session')]);
        config(['webpush.public_key' => 'public', 'webpush.private_key' => 'private']);
        \Illuminate\Support\Facades\Bus::fake();
        DB::beginTransaction();
        $uploaded = [];
        app(TenantCustomerService::class)->append($ticket, [['type' => 'text', 'text' => 'Rolled back']], $uploaded, $this->tenantUser);
        \Illuminate\Support\Facades\Bus::assertNothingDispatched();
        DB::rollBack();
        $this->assertSame($before, \App\Models\Notification::count());
        $this->assertSame($messageCount, $ticket->messages()->count());
        \Illuminate\Support\Facades\Bus::assertNothingDispatched();
    }

    private function batch(array $extra = []): array
    {
        return array_merge(['category' => 'QNA', 'subject' => 'Question', 'details' => 'Hello', 'items' => [['type' => 'text', 'text' => 'Hello']]], $extra);
    }

    private function staffFor(string $boss, bool $permission = true, ?string $permissionTeam = null, bool $reply = false): User
    {
        $staff = $this->user('staff');
        $management = (string) Str::ulid();
        DB::table('user_management')->insert(['id' => $management, 'user_id' => $boss]);
        DB::table('staff')->insert(['id' => (string) Str::ulid(), 'user_id' => $staff->id, 'user_mgnt_id' => $management]);
        if ($permission) {
            $permissionId = DB::table('permissions')->where('name', 'service request.tab')->value('id')
                ?? DB::table('permissions')->insertGetId(['name' => 'service request.tab', 'guard_name' => 'web']);
            $team = $permissionTeam ?? $boss;
            $roleId = DB::table('roles')->insertGetId(['name' => 'Maintenance '.$staff->id, 'guard_name' => 'web', 'team_id' => $team]);
            DB::table('role_has_permissions')->insert(['permission_id' => $permissionId, 'role_id' => $roleId]);
            if ($reply) {
                $replyId = DB::table('permissions')->where('name', 'service request.reply')->value('id')
                    ?? DB::table('permissions')->insertGetId(['name' => 'service request.reply', 'guard_name' => 'web']);
                DB::table('role_has_permissions')->insert(['permission_id' => $replyId, 'role_id' => $roleId]);
            }
            DB::table('model_has_roles')->insert(['role_id' => $roleId, 'model_type' => User::class, 'model_id' => $staff->id, 'team_id' => $team]);
        }
        return $staff;
    }

    public function test_staff_uses_own_permission_and_effective_scope_to_send(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId, 'subject' => 'Scoped ticket']);
        $path = 'ticket-attachments/'.$ticket->id.'/'.Str::uuid().'.txt';
        Storage::disk('local')->put($path, 'Private attachment');
        $message = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => $path]);
        foreach ([$this->managerId] as $boss) {
            $staff = $this->staffFor($boss, reply: true);
            $this->actingAs($staff);
            $this->get(route('admin.maintenance.index'))->assertOk()->assertSee('Scoped ticket')->assertSee('Maintenance');
            $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()->assertJsonPath('ticket.can_send', true);
            foreach ([false, true] as $download) $this->get(route('admin.maintenance.attachment', [$ticket, $message, 'download' => $download]))->assertOk();
            DB::table('ticket_msgs')->where('id', $message->id)->update(['status' => 'unread', 'read_at' => null, 'read_by' => null]);
            $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => [$message->id]])->assertOk()->assertJsonPath('unread_count', 0);
            $this->assertSame($staff->id, $message->fresh()->read_by);
            $this->assertDatabaseHas('audit_logs', ['auditable_id' => $message->id, 'event' => 'updated', 'user_id' => $staff->id]);
            $this->postJson(route('admin.maintenance.reply', $ticket), $this->batch())->assertOk();
            $this->post(route('admin.maintenance.reply', $ticket), ['items' => [['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('test.txt', 'Staff upload')]]], ['Accept' => 'application/json'])->assertOk();
            $this->assertSame(3, $ticket->messages()->count());
            $this->assertCount(2, Storage::disk('local')->allFiles());
            $this->getJson(route('admin.customerService.show', $ticket))->assertForbidden();
            $this->patchJson(route('admin.customerService.update', $ticket), ['message' => 'Bypass'])->assertForbidden();
        }
    }

    public function test_service_request_opens_first_visible_conversation_and_preserves_explicit_selection(): void
    {
        $lease = $this->lease();
        $first = $this->ticket();
        $first->update(['lease_id' => $lease->id, 'receive_id' => $this->ownerId, 'subject' => 'First visible']);
        $second = $this->ticket();
        $second->update(['lease_id' => $lease->id, 'receive_id' => $this->ownerId, 'subject' => 'Second visible']);
        $first->messages()->create(['sender_type' => 'tenant', 'message' => 'Latest conversation']);
        $staff = $this->staffFor($this->managerId);
        $this->actingAs($staff);

        $this->get(route('admin.maintenance.index'))->assertOk()
            ->assertViewHas('selectedTicket', fn ($selected) => $selected->is($first))
            ->assertSee('data-selected-ticket="'.$first->id.'"', false)
            ->assertSee('Latest conversation');
        $this->get(route('admin.maintenance.index', ['ticket' => $second->id]))->assertOk()
            ->assertViewHas('selectedTicket', fn ($selected) => $selected->is($second));
        $this->get(route('admin.maintenance.index', ['search' => 'Second visible']))->assertOk()
            ->assertViewHas('selectedTicket', fn ($selected) => $selected->is($second));
        $this->get(route('admin.maintenance.index', ['search' => 'No matching conversation']))->assertOk()
            ->assertViewHas('selectedTicket', null);
        $foreign = $this->ticket(sender: $this->user('tenant')->id);
        $this->get(route('admin.maintenance.index', ['ticket' => $foreign->id]))->assertForbidden();
        $this->actingAs($this->tenantUser)->get(route('tenants.customerService.index'))->assertOk()
            ->assertViewHas('selectedTicket', fn ($selected) => $selected->is($first))
            ->assertSee('Latest conversation');
        $this->get(route('tenants.customerService.index', ['ticket' => $second->id]))->assertOk()
            ->assertViewHas('selectedTicket', fn ($selected) => $selected->is($second));
        $this->get(route('tenants.customerService.index', ['search' => 'Second visible']))->assertOk()
            ->assertViewHas('selectedTicket', fn ($selected) => $selected->is($second));
        $this->get(route('tenants.customerService.index', ['search' => 'No matching conversation']))->assertOk()
            ->assertViewHas('selectedTicket', null);
        $this->get(route('tenants.customerService.index', ['ticket' => $foreign->id]))->assertForbidden();
    }

    public function test_chat_sender_labels_use_recorded_users_names_in_history_and_sync(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId]);
        $manager = User::findOrFail($this->managerId);
        $manager->update(['name' => 'Alice Manager']);
        $this->actingAs($manager);
        $ticket->messages()->create(['sender_type' => 'agentAdmin', 'message' => 'Manager response']);
        $this->actingAs($this->tenantUser);
        $history = $this->getJson(route('tenants.customerService.show', $ticket))->assertOk()
            ->assertJsonPath('messages.0.sender_label', 'Alice Manager');

        $staff = $this->staffFor($this->managerId, reply: true);
        $staff->update(['name' => 'Bob <Support>']);
        $this->actingAs($staff);
        $ticket->messages()->create(['sender_type' => 'staff', 'message' => 'Staff response']);
        $this->actingAs($this->tenantUser);
        $this->getJson(route('tenants.customerService.index', [
            'sync' => 1, 'ticket' => $ticket->id, 'cursor' => $history->json('cursor'),
        ]))->assertOk()->assertJsonPath('messages.0.sender_label', 'Bob <Support>');
        $this->get(route('tenants.customerService.index', ['ticket' => $ticket->id]))->assertOk()
            ->assertSee('Alice Manager')->assertSee('Bob &lt;Support&gt;', false)
            ->assertDontSee('Bob <Support>', false);

        DB::table('users')->where('id', $staff->id)->delete();
        $this->getJson(route('tenants.customerService.show', $ticket))->assertOk()
            ->assertJsonPath('messages.1.sender_label', 'Unverified sender');
    }

    public function test_service_request_navigation_unread_state_respects_scope_and_message_direction(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId]);
        $message = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Unread request']);
        $secondMessage = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Another unread message']);
        $secondTicket = $this->ticket();
        $secondTicket->update(['lease_id' => $ticket->lease_id, 'receive_id' => $this->ownerId]);
        $thirdMessage = $secondTicket->messages()->create(['sender_type' => 'tenant', 'message' => 'Another conversation']);
        $staff = $this->staffFor($this->managerId);
        $url = route('admin.maintenance.unread');
        $this->actingAs($staff);
        $this->getJson($url)->assertOk()->assertJsonPath('unread_count', 3);
        $ticket->messages()->create(['sender_type' => 'staff', 'message' => 'Outgoing reply']);
        $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Incorrectly attributed tenant message']);
        $ticket->messages()->create(['sender_type' => 'system', 'message' => 'System update']);
        $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => [$message->id]])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('unread_count', 2);
        $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => [$secondMessage->id]])->assertOk();
        $this->postJson(route('admin.maintenance.markRead', $secondTicket), ['message_ids' => [$thirdMessage->id]])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('unread_count', 0);

        $otherTenant = $this->user('tenant');
        $foreign = $this->ticket(sender: $otherTenant->id);
        $foreign->update(['receive_id' => $this->user('owner')->id]);
        $this->actingAs($otherTenant);
        $foreign->messages()->create(['sender_type' => 'tenant', 'message' => 'Private unread']);
        $this->actingAs($staff)->getJson($url)->assertOk()->assertExactJson(['unread_count' => 0]);
        $this->actingAs($this->tenantUser)->getJson($url)->assertForbidden();
        $this->actingAs($this->staffFor($this->managerId, false))->getJson($url)->assertForbidden();
    }

    public function test_tenant_help_and_support_badge_counts_only_own_incoming_unread_messages(): void
    {
        $ticket = $this->ticket();
        $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Own unread message']);
        $this->actingAs(User::findOrFail($this->managerId));
        $reply = $ticket->messages()->create(['sender_type' => 'agentAdmin', 'message' => 'Management reply']);
        $secondTicket = $this->ticket();
        $secondReply = $secondTicket->messages()->create(['sender_type' => 'staff', 'message' => 'Another reply']);
        $system = $ticket->messages()->create(['sender_type' => 'system', 'message' => 'Maintenance update']);
        $foreign = $this->ticket(sender: $this->user('tenant')->id);
        $foreign->messages()->create(['sender_type' => 'agentAdmin', 'message' => 'Foreign reply']);
        DB::table('ticket_msgs')->insert([
            'id' => (string) Str::ulid(), 'ticket_id' => $ticket->id,
            'sender_type' => 'agentAdmin', 'message' => 'Unverified author', 'status' => 'unread',
        ]);
        $url = route('tenants.customerService.unread');
        $this->getJson($url)->assertForbidden();
        $this->actingAs($this->tenantUser);
        $this->getJson($url)->assertOk()->assertExactJson(['unread_count' => 3]);
        $this->get(route('tenants.customerService.index'))->assertOk()
            ->assertSee('data-unread-url="'.$url.'"', false)->assertSee('Help &amp; Support', false);
        $this->postJson(route('tenants.customerService.markRead', $ticket), ['message_ids' => [$reply->id]])->assertOk();
        $this->getJson($url)->assertOk()->assertExactJson(['unread_count' => 2]);
        $this->postJson(route('tenants.customerService.markRead', $ticket), ['message_ids' => [$system->id]])->assertOk();
        $this->postJson(route('tenants.customerService.markRead', $secondTicket), ['message_ids' => [$secondReply->id]])->assertOk();
        $this->getJson($url)->assertOk()->assertExactJson(['unread_count' => 0]);
    }

    public function test_staff_without_reply_permission_can_only_view_chat(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId]);
        $staff = $this->staffFor($this->managerId);
        $this->actingAs($staff);

        $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()
            ->assertJsonPath('ticket.can_send', false);
        $this->get(route('admin.maintenance.index', ['ticket' => $ticket->id]))->assertOk()
            ->assertSee('data-can-send="false"', false)->assertSee('data-can-attach="false"', false);
        $url = route('admin.maintenance.reply', $ticket);
        $this->postJson($url, $this->batch())->assertForbidden();
        $this->from('/previous')->post($url, $this->batch())->assertRedirect('/previous')->assertSessionHas('error');
        $this->post($url, ['items' => [['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('test.txt', 'Blocked')]]], ['Accept' => 'application/json'])->assertForbidden();
        $this->assertSame(0, $ticket->messages()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_staff_reply_permission_is_rechecked_and_cannot_bypass_scope_or_closed_tickets(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId]);
        $staff = $this->staffFor($this->managerId, reply: true);
        $this->actingAs($staff);
        $url = route('admin.maintenance.reply', $ticket);
        $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()->assertJsonPath('ticket.can_send', true);

        $ticket->update(['status' => 'closed']);
        $this->postJson($url, $this->batch())->assertForbidden();
        $ticket->update(['status' => 'pending']);
        $otherStaff = $this->staffFor($this->user('agentAdmin')->id, reply: true);
        $this->actingAs($otherStaff)->postJson($url, $this->batch())->assertForbidden();

        DB::table('role_has_permissions')->where('permission_id', DB::table('permissions')->where('name', 'service request.reply')->value('id'))->delete();
        $this->actingAs($staff)->postJson($url, $this->batch())->assertForbidden();
        $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()->assertJsonPath('ticket.can_send', false);
        $this->assertSame(0, $ticket->messages()->count());
    }

    public function test_staff_cannot_inherit_boss_permission_or_cross_ticket_scope(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId, 'subject' => 'Private scoped ticket']);
        $message = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Private']);
        $otherBoss = $this->user('agentAdmin');
        $noPermission = $this->staffFor($this->managerId, false);
        $wrongTeam = $this->staffFor($this->managerId, true, $otherBoss->id);
        $otherStaff = $this->staffFor($otherBoss->id);
        foreach ([$noPermission, $wrongTeam, $otherStaff] as $staff) {
            $this->actingAs($staff);
            $list = $this->getJson(route('admin.maintenance.index'));
            if ($staff->id === $otherStaff->id) $list->assertOk()->assertDontSee('Private scoped ticket');
            else $list->assertForbidden();
            $this->get(route('admin.maintenance.index', ['ticket' => $ticket->id]))->assertForbidden();
            $this->get(route('admin.maintenance.show', $ticket))->assertForbidden();
            $this->get(route('admin.maintenance.attachment', [$ticket, $message]))->assertForbidden();
            $this->postJson(route('admin.maintenance.reply', $ticket), $this->batch())->assertForbidden();
            $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => [$message->id]])->assertForbidden();
        }
        $this->assertNull($message->fresh()->read_by);
        $mapped = $this->staffFor($this->managerId);
        DB::table('staff')->where('user_id', $mapped->id)->update(['user_mgnt_id' => null]);
        $this->actingAs($mapped)->get(route('admin.maintenance.index'))->assertForbidden();
    }

    public function test_forbidden_pages_have_403_and_form_operations_redirect_while_ajax_stays_json(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId]);
        foreach ([$this->staffFor($this->managerId, false), $this->staffFor($this->managerId), $this->user('agentAdmin')] as $user) {
            $this->actingAs($user);
            $url = route('admin.maintenance.reply', $ticket);
            $this->from('/previous')->post($url, $this->batch())->assertRedirect('/previous')->assertSessionHas('error');
            $this->postJson($url, $this->batch())->assertForbidden()->assertJsonStructure(['message']);
            $this->from('/previous')->post(route('tenants.customerService.store'), $this->batch())->assertRedirect('/previous')->assertSessionHas('error');
        }
        $this->actingAs($this->tenantUser)->get(route('admin.maintenance.index'))->assertForbidden();
        $this->assertSame(0, $ticket->messages()->count());
    }

    public function test_read_receipts_follow_participant_direction_and_preserve_first_reader(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId]);
        $tenantMessage = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Tenant']);
        $this->assertSame('unread', $tenantMessage->status);
        $this->postJson(route('tenants.customerService.markRead', $ticket), ['message_ids' => [$tenantMessage->id]])->assertOk()->assertJsonCount(0, 'messages');
        $this->assertSame('unread', $tenantMessage->fresh()->status);
        $this->actingAs(User::findOrFail($this->managerId));
        $managerMessage = $ticket->messages()->create(['sender_type' => 'agentAdmin', 'message' => 'Manager']);
        $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()->assertJsonPath('messages.0.incoming', true);
        $this->assertNull($tenantMessage->fresh()->read_at); // GET never reads.
        $staff = $this->staffFor($this->managerId, reply: true);
        $this->actingAs($staff);
        $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => [$managerMessage->id]])->assertOk()->assertJsonCount(0, 'messages');
        Carbon::setTestNow('2026-10-18 10:00:00');
        $this->postJson(route('admin.maintenance.markRead', $ticket), [
            'message_ids' => [$tenantMessage->id], 'read_by' => 'spoofed', 'read_at' => '2000-01-01',
        ])->assertOk()->assertJsonCount(1, 'messages');
        $first = $tenantMessage->fresh();
        $this->assertSame($staff->id, $first->read_by);
        $this->assertSame(now()->toDateTimeString(), $first->read_at->toDateTimeString());
        $this->actingAs(User::findOrFail($this->managerId));
        Carbon::setTestNow('2026-10-18 11:00:00');
        $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => [$tenantMessage->id]])->assertOk();
        $this->assertSame($first->read_by, $tenantMessage->fresh()->read_by);
        $this->assertTrue($first->read_at->equalTo($tenantMessage->fresh()->read_at));
        $this->assertSame(1, DB::table('audit_logs')->where('auditable_id', $tenantMessage->id)->where('event', 'updated')->count());
        $ticket->update(['status' => 'closed']);
        $this->actingAs($this->tenantUser)->postJson(route('tenants.customerService.markRead', $ticket), ['message_ids' => [$managerMessage->id]])->assertOk();
        $this->assertSame('read', $managerMessage->fresh()->status);
        $this->assertSame($this->tenantUser->id, $managerMessage->fresh()->read_by);
    }

    public function test_read_scope_excludes_unloaded_foreign_unknown_and_unverified_messages(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId]);
        $loaded = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Loaded']);
        $late = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Arrived later']);
        $foreign = $this->ticket()->messages()->create(['sender_type' => 'tenant', 'message' => 'Another ticket']);
        $legacy = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Legacy']);
        DB::table('ticket_msgs')->where('id', $legacy->id)->update(['status' => null]);
        $this->actingAs(User::findOrFail($this->managerId));
        $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => [$loaded->id, $foreign->id, $legacy->id]])->assertOk()->assertJsonCount(1, 'messages');
        $this->assertSame('unread', $late->fresh()->status);
        $this->assertSame('unread', $foreign->fresh()->status);
        $this->assertNull($legacy->fresh()->status);
        $this->assertNull($legacy->fresh()->read_at);
        $unverified = $ticket->messages()->create(['sender_type' => 'agentAdmin', 'message' => 'Unverified']);
        DB::table('audit_logs')->where('auditable_id', $unverified->id)->delete();
        $this->actingAs($this->tenantUser)->postJson(route('tenants.customerService.markRead', $ticket), ['message_ids' => [$unverified->id]])->assertOk()->assertJsonCount(0, 'messages');
        $this->assertSame('unread', $unverified->fresh()->status);
    }

    public function test_read_endpoint_and_counts_use_existing_ticket_authorization(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['lease_id' => $this->lease()->id, 'receive_id' => $this->ownerId]);
        $message = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'Tenant']);
        foreach (['tenant', 'agentAdmin', 'owner', 'staff'] as $role) {
            $actor = $this->user($role);
            $prefix = $role === 'tenant' ? 'tenants.customerService' : 'admin.maintenance';
            $this->actingAs($actor)->postJson(route($prefix.'.markRead', $ticket), ['message_ids' => [$message->id]])->assertForbidden();
        }
        $this->actingAs(User::findOrFail($this->managerId));
        $this->getJson(route('admin.maintenance.index'))->assertOk()->assertSee('1 unread messages');
        $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => ['invalid']])->assertUnprocessable();
        $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => []])->assertUnprocessable();
        $this->postJson(route('admin.maintenance.markRead', $ticket), ['message_ids' => [$message->id]])->assertOk();
        $this->getJson(route('admin.maintenance.index'))->assertOk()->assertDontSee('1 unread messages');
        $this->actingAs($this->tenantUser)->getJson(route('tenants.customerService.show', $ticket))->assertOk()->assertJsonPath('messages.0.status', 'read')->assertJsonPath('messages.0.read_by', $this->managerId);
    }

    public function test_new_text_and_attachment_messages_start_unread_without_touching_ticket_status(): void
    {
        $ticket = $this->ticket('in_progress');
        $response = $this->post(route('tenants.customerService.reply', $ticket), ['items' => [
            ['type' => 'text', 'text' => 'Hello'],
            ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('test.txt', 'Plain text attachment')],
        ]], ['Accept' => 'application/json'])->assertOk();
        $response->assertJsonPath('messages.0.status', 'unread')->assertJsonPath('messages.1.status', 'unread');
        foreach ($ticket->messages as $message) {
            $this->assertNull($message->read_at);
            $this->assertNull($message->read_by);
        }
        $this->assertSame('in_progress', $ticket->fresh()->status);
    }

    public function test_lists_use_latest_message_creation_time_with_stable_fallback_and_shared_status(): void
    {
        $lease = $this->lease();
        $older = $this->ticket();
        $empty = $this->ticket();
        $tie = $this->ticket();
        foreach ([[$older, 'Old ticket new reply', '2026-01-01'], [$empty, 'Empty ticket', '2026-02-01'], [$tie, 'Tied ticket', '2026-01-02']] as [$ticket, $subject, $created]) {
            $ticket->update(['subject' => $subject, 'receive_id' => $this->ownerId, 'lease_id' => $lease->id]);
            DB::table('tickets')->where('id', $ticket->id)->update(['created_at' => $created.' 00:00:00']);
        }
        foreach ([$older, $tie] as $ticket) {
            $message = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'New reply']);
            DB::table('ticket_msgs')->where('id', $message->id)->update(['created_at' => '2026-03-02 12:00:00']);
        }
        $expected = collect([$older, $tie])->sortByDesc('id')->pluck('subject')->push('Empty ticket')->all();
        foreach ([$this->tenantUser, User::findOrFail($this->managerId)] as $user) {
            $prefix = $user->isTenant() ? 'tenants.customerService' : 'admin.maintenance';
            $this->actingAs($user)->get(route($prefix.'.index'))->assertOk()
                ->assertSeeInOrder($expected)->assertSee('02 Mar 2026')->assertSee('01 Feb 2026')->assertSee('PENDING');
            // Updating a message must never promote a conversation by updated_at.
            DB::table('ticket_msgs')->where('ticket_id', $older->id)->update(['updated_at' => '2030-01-01 00:00:00']);
            $html = $this->getJson(route($prefix.'.index'))->assertOk()->json('html');
            $this->assertLessThan(strpos($html, $expected[1]), strpos($html, $expected[0]));
            $filtered = $this->getJson(route($prefix.'.index', ['search' => 'Empty']))->assertOk()->json('html');
            $this->assertStringContainsString('Empty ticket', $filtered);
            $this->assertStringNotContainsString('Old ticket new reply', $filtered);
        }
    }

    public function test_creation_requires_content_and_ignores_client_routing_fields(): void
    {
        $this->lease();
        $url = route('tenants.customerService.store');
        $this->postJson($url, ['subject' => 'Empty'])->assertUnprocessable()->assertJsonValidationErrors('details');
        $this->postJson($url, ['subject' => '  ', 'details' => 'Text'])->assertUnprocessable()->assertJsonValidationErrors('subject');
        $response = $this->postJson($url, ['subject' => 'Complaint', 'details' => 'First text', 'category' => 'QNA', 'sender_id' => $this->ownerId, 'receive_id' => $this->tenantUser->id])->assertCreated()->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.text', 'First text');
        $ticket = Ticket::findOrFail($response->json('ticket.id'));
        $this->assertSame($this->tenantUser->id, $ticket->sender_id);
        $this->assertSame($this->ownerId, $ticket->receive_id);
        $this->assertSame('complain', $ticket->category);
        $this->assertSame('pending', $ticket->status);
    }

    public function test_no_lease_blocks_creation_but_allows_reply_without_resetting_status(): void
    {
        $this->postJson(route('tenants.customerService.store'), $this->batch())->assertUnprocessable()->assertJsonValidationErrors('subject');
        $ticket = $this->ticket('in_progress');
        $this->postJson(route('tenants.customerService.reply', $ticket), $this->batch())->assertOk();
        $this->assertSame('in_progress', $ticket->fresh()->status);
        $this->assertCount(1, $ticket->messages);
    }

    public function test_multiple_leases_require_choice_and_use_selected_owner(): void
    {
        $first = $this->lease();
        $second = $this->lease();
        $url = route('tenants.customerService.store');
        $this->postJson($url, $this->batch())->assertUnprocessable()->assertJsonValidationErrors('lease_id');
        $this->postJson($url, $this->batch(['lease_id' => $first->id]))->assertCreated();
        $owner = $this->user('owner')->id;
        DB::table('properties')->where('id', $second->leasable_id)->update(['owner_id' => $owner]);
        $response = $this->postJson($url, $this->batch(['lease_id' => $second->id, 'receive_id' => $this->ownerId]))->assertCreated();
        $ticket = Ticket::findOrFail($response->json('ticket.id'));
        $this->assertSame($second->id, $ticket->lease_id);
        $this->assertSame($owner, $ticket->receive_id);
        $this->getJson(route('tenants.customerService.index'))->assertOk()->assertJsonPath('creation_reason', null);
        $this->get(route('tenants.customerService.index'))->assertOk()->assertSee('Select a lease')->assertSee('Test Property');
    }

    public function test_single_lease_is_saved_and_foreign_or_expired_selections_are_rejected(): void
    {
        $lease = $this->lease();
        $url = route('tenants.customerService.store');
        $this->get(route('tenants.customerService.index'))->assertOk()->assertDontSee('name="lease_id"', false);
        $response = $this->postJson($url, $this->batch())->assertCreated();
        $this->assertSame($lease->id, Ticket::findOrFail($response->json('ticket.id'))->lease_id);
        $foreign = $this->lease(['tenant_id' => (string) Str::ulid()]);
        $this->postJson($url, $this->batch(['lease_id' => $foreign->id]))->assertUnprocessable()->assertJsonValidationErrors('lease_id');
        foreach ([['is_current' => false], ['status' => 'End'], ['checked_out_at' => today()], ['agreement_ended_at' => today()], ['start_date' => today()->addDay()], ['end_date' => today()->subDay()]] as $invalid) {
            $expired = $this->lease($invalid);
            $this->postJson($url, $this->batch(['lease_id' => $expired->id]))->assertUnprocessable()->assertJsonValidationErrors('lease_id');
        }
        $this->assertSame(1, Ticket::count());
    }

    public function test_reply_attachments_keep_saved_lease_after_expiry_and_reject_changed_manager(): void
    {
        $lease = $this->lease();
        $other = $this->lease();
        DB::table('properties')->where('id', $other->leasable_id)->update(['created_by' => $this->user('agentAdmin')->id]);
        $response = $this->postJson(route('tenants.customerService.store'), [
            'subject' => 'Attachment', 'lease_id' => $lease->id,
            'attachments' => [UploadedFile::fake()->createWithContent('first.txt', 'First')],
        ])->assertCreated();
        $ticket = Ticket::findOrFail($response->json('ticket.id'));
        DB::table('leases')->where('id', $lease->id)->update(['is_current' => false]);
        $reply = fn () => $this->postJson(route('tenants.customerService.reply', $ticket), [
            'items' => [['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('next.txt', 'Next')]],
        ]);
        $reply()->assertOk();
        foreach ($ticket->messages()->get() as $message) {
            $this->assertStringStartsWith('uploads/user_'.$this->managerId.'/tenants/tickets/', $message->message);
        }
        $changed = $this->user('agentAdmin')->id;
        DB::table('properties')->where('id', $lease->leasable_id)->update(['created_by' => $changed]);
        DB::table('tenants')->where('id', $this->tenantId)->update(['created_by' => $changed]);
        $reply()->assertUnprocessable()->assertJsonValidationErrors('attachments');
        $this->assertSame(2, $ticket->messages()->count());
    }
    public function test_valid_lease_criteria_use_project_timezone_and_inclusive_dates(): void
    {
        config(['app.timezone' => 'Asia/Kuala_Lumpur']);
        Carbon::setTestNow(Carbon::parse('2026-10-08 17:00:00', 'UTC'));
        foreach (['New', 'Renew', 'active'] as $status) $this->lease(['status' => $status, 'start_date' => '2026-10-09', 'end_date' => '2026-10-09']);
        foreach ([['is_current' => false], ['status' => 'End'], ['checked_out_at' => '2026-10-09'], ['agreement_ended_at' => '2026-10-09'], ['start_date' => '2026-10-10'], ['end_date' => '2026-10-08']] as $invalid) {
            $this->lease(array_merge(['start_date' => '2026-10-09', 'end_date' => '2026-10-09'], $invalid));
        }
        $this->assertSame(3, app(TenantCustomerService::class)->validLeases($this->tenantUser)->count());
    }

    public function test_owner_resolution_uses_unit_owner_for_units_and_rooms(): void
    {
        $lease = $this->lease();
        $unitOwner = $this->user('owner')->id;
        $unitId = (string) Str::ulid();
        $roomId = (string) Str::ulid();
        DB::table('units')->insert(['id' => $unitId, 'property_id' => $lease->leasable_id, 'owner_id' => $unitOwner]);
        DB::table('rooms')->insert(['id' => $roomId, 'unit_id' => $unitId, 'owner_id' => $this->ownerId]);
        $service = app(TenantCustomerService::class);
        $this->assertSame($this->ownerId, $service->ownerId($lease));
        $this->assertSame($unitOwner, $service->ownerId($this->lease(['leasable_type' => Unit::class, 'leasable_id' => $unitId])));
        $this->assertSame($unitOwner, $service->ownerId($this->lease(['leasable_type' => Room::class, 'leasable_id' => $roomId])));
    }

    public function test_all_closed_statuses_block_replies(): void
    {
        foreach (['done', 'complete', 'archive', 'closed'] as $status) {
            $ticket = $this->ticket($status);
            $this->postJson(route('tenants.customerService.reply', $ticket), $this->batch())->assertForbidden();
            $this->assertCount(0, $ticket->messages);
            $this->assertSame($status, $ticket->fresh()->status);
        }
    }

    public function test_ticket_and_attachment_authorization_and_legacy_routes(): void
    {
        $ticket = $this->ticket('pending', $this->user('tenant')->id);
        $this->getJson(route('tenants.customerService.show', $ticket))->assertForbidden();
        $this->postJson(route('tenants.customerService.reply', $ticket), $this->batch())->assertForbidden();
        $message = new TicketMsg(['ticket_id' => $ticket->id, 'message' => 'ticket-attachments/'.$ticket->id.'/'.Str::uuid().'.txt', 'sender_type' => 'tenant']);
        $message->saveQuietly();
        Storage::disk('local')->put($message->message, 'secret');
        $this->getJson(route('tenants.customerService.attachment', [$ticket, $message]))->assertForbidden();
        $own = $this->ticket();
        $this->getJson(route('tenants.customerService.attachment', [$own, $message]))->assertNotFound();
        $this->getJson(route('admin.customerService.index'))->assertForbidden();
        $this->getJson(route('admin.customerService.show', $ticket))->assertForbidden();
        $this->postJson(route('admin.customerService.store'), ['category' => 'QNA', 'subject' => 'X', 'message' => 'X'])->assertForbidden();
        $this->patchJson(route('admin.customerService.update', $ticket), ['message' => 'X'])->assertForbidden();
        $this->getJson(route('admin.customerService.newMessages', $ticket))->assertForbidden();
        $this->postJson(route('admin.customerService.grab', $ticket))->assertForbidden();
        $this->postJson(route('admin.customerService.close', $ticket))->assertForbidden();
    }

    public function test_invalid_files_limits_and_empty_messages_leave_no_partial_reply(): void
    {
        $ticket = $this->ticket();
        $url = route('tenants.customerService.reply', $ticket);
        $bad = UploadedFile::fake()->createWithContent('fake.jpg', 'This is text, not an image');
        $this->postJson($url, $this->batch(['items' => [['type' => 'text', 'text' => 'Hello'], ['type' => 'file', 'file' => $bad]]]))->assertUnprocessable();
        $this->assertSame(0, TicketMsg::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->postJson($url, $this->batch(['items' => [['type' => 'text', 'text' => '  ']]]))->assertUnprocessable();
        $this->postJson($url, $this->batch(['items' => array_map(fn ($i) => ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent("file$i.txt", 'text')], range(1, 11))]))->assertUnprocessable();
        config(['customer_service.types.txt.max_kb' => 1]);
        $this->postJson($url, $this->batch(['items' => [['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('big.txt', str_repeat('a', 1025))]]]))->assertUnprocessable();
        config(['customer_service.types.txt.max_kb' => 10240, 'customer_service.max_total_kb' => 1]);
        $this->postJson($url, $this->batch(['items' => [['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('one.txt', str_repeat('a', 700))], ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('two.txt', str_repeat('b', 700))]]]))->assertUnprocessable();
        $this->assertSame(0, TicketMsg::count());
    }

    public function test_show_page_and_json_history_preserve_order_legacy_text_and_closed_state(): void
    {
        $ticket = $this->ticket('closed');
        $later = new TicketMsg(['ticket_id' => $ticket->id, 'sender_type' => 'tenant', 'message' => 'Later tenant message']);
        $later->created_at = now();
        $later->saveQuietly();
        $earlier = new TicketMsg(['ticket_id' => $ticket->id, 'sender_type' => 'owner', 'message' => '<script>Legacy plain text</script>']);
        $earlier->created_at = now()->subMinute();
        $earlier->saveQuietly();
        $this->get(route('tenants.customerService.show', $ticket))->assertRedirect(route('tenants.customerService.index', ['ticket' => $ticket->id]));
        $this->get(route('tenants.customerService.index', ['ticket' => $ticket->id]))->assertOk()->assertSee('Back to conversations')->assertSee('data-ticket-chat', false)->assertSee('data-can-send="false"', false)->assertSee('<script>Legacy plain text</script>')->assertDontSee('data-chat-modal', false);
        $this->getJson(route('tenants.customerService.show', $ticket))->assertOk()->assertJsonPath('ticket.closed', true)->assertJsonPath('messages.0.text', '<script>Legacy plain text</script>')->assertJsonPath('messages.0.own', false)->assertJsonPath('messages.1.own', true);
    }

    public function test_index_uses_create_component_and_show_links_and_searches_own_subjects(): void
    {
        $this->get(route('tenants.customerService.index'))->assertOk()->assertSee('no valid lease')->assertSee('data-complaint-modal', false)->assertDontSee('data-chat-modal', false)->assertDontSee('name="lease_id"', false)->assertDontSee('name="category"', false)->assertDontSee('Add Text to Batch')->assertSee('data-ticket-chat', false)->assertSee('data-empty="true"', false);
        $ticket = $this->ticket();
        DB::table('tickets')->where('id', $ticket->id)->update(['subject' => 'Leaking tap']);
        $other = $this->ticket();
        DB::table('tickets')->where('id', $other->id)->update(['subject' => 'Noise complaint']);
        $foreign = $this->ticket('pending', $this->user('tenant')->id);
        DB::table('tickets')->where('id', $foreign->id)->update(['subject' => 'Leaking private ticket']);
        $response = $this->getJson(route('tenants.customerService.index', ['search' => 'Leaking']))->assertOk();
        $this->assertStringContainsString('Leaking tap', $response->json('html'));
        $this->assertStringContainsString('data-ticket-id=', $response->json('html'));
        $this->assertStringContainsString('href="'.route('tenants.customerService.index', ['ticket' => $ticket->id]).'"', $response->json('html'));
        $this->assertStringNotContainsString('Noise complaint', $response->json('html'));
        $this->assertStringNotContainsString('Leaking private ticket', $response->json('html'));
        $this->lease();
        $this->get(route('tenants.customerService.index'))->assertOk()->assertSee('Complaint');
    }

    public function test_send_adds_text_and_multiple_files_to_current_chat_and_returns_updated_history(): void
    {
        $ticket = $this->ticket('in_progress');
        $other = $this->ticket();
        $response = $this->postJson(route('tenants.customerService.reply', $ticket), ['group_id' => 'client-cannot-choose-this', 'items' => [
            ['type' => 'text', 'text' => 'Hello'],
            ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('one.txt', 'First document')],
            ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('two.txt', 'Second document')],
        ]])->assertOk()->assertJsonCount(3, 'messages')->assertJsonPath('messages.0.text', 'Hello')->assertJsonPath('messages.1.extension', 'txt')->assertJsonPath('ticket.status', 'in_progress');
        $groupId = $response->json('messages.0.group_id');
        $this->assertTrue(Str::isUuid($groupId));
        $this->assertSame([$groupId], array_values(array_unique(array_column($response->json('messages'), 'group_id'))));
        $page = $this->get(route('tenants.customerService.index', ['ticket' => $ticket->id]))->assertOk();
        $this->assertSame(1, substr_count($page->getContent(), '<article '), 'Text and both documents share one bubble after reloading.');
        $article = substr($page->getContent(), strpos($page->getContent(), '<article '));
        $this->assertLessThan(strpos($article, 'Hello'), strpos($article, 'Download TXT attachment'), 'Documents appear above the caption after reloading.');
        $page->assertSee('data-chat-attachment-grid', false)->assertSee('--chat-attachment-columns: 2')
            ->assertSee('Attachment Preview')->assertDontSee('Previous attachment')->assertDontSee('Next attachment')
            ->assertDontSee('data-chat-gallery-slide', false);
        $response = $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [['type' => 'text', 'text' => 'Separate send']]])->assertOk();
        $this->assertNotSame($groupId, $response->json('messages.3.group_id'));
        $this->assertSame($groupId, $this->getJson(route('tenants.customerService.show', $ticket))->assertOk()->json('messages.0.group_id'));
        $this->assertCount(4, $ticket->messages);
        $this->assertCount(0, $other->messages);
        $attachment = $ticket->messages->first(fn ($message) => str_starts_with($message->message, 'uploads/'));
        Storage::disk('local')->assertExists($attachment->message);
        $this->getJson(route('tenants.customerService.attachment', [$ticket, $attachment]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_storage_is_cleaned_and_reply_is_rolled_back_when_message_save_fails(): void
    {
        $ticket = $this->ticket();
        TicketMsg::creating(function ($message) {
            if (str_starts_with($message->message, 'uploads/')) throw new \RuntimeException('Simulated message failure');
        });
        $this->postJson(route('tenants.customerService.reply', $ticket), $this->batch(['items' => [
            ['type' => 'text', 'text' => 'First'], ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('note.txt', 'Real text')],
        ]]))->assertStatus(500);
        $this->assertSame(1, Ticket::count());
        $this->assertSame(0, TicketMsg::count());
        $this->assertSame('pending', $ticket->fresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_ooxml_package_is_verified_and_generic_zip_is_rejected(): void
    {
        $ticket = $this->ticket();
        $file = tempnam(sys_get_temp_dir(), 'ticket-test-');
        try {
            $zip = new \ZipArchive();
            $zip->open($file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            $zip->addFromString('word/document.xml', '<document/>');
            $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
            $zip->close();
            $this->postJson(route('tenants.customerService.reply', $ticket), $this->batch(['items' => [['type' => 'file', 'file' => new UploadedFile($file, 'document.docx', null, null, true)]]]))->assertOk();
            $zip->open($file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
            $zip->addFromString('random.txt', 'Just a zip');
            $zip->close();
            $this->postJson(route('tenants.customerService.reply', $ticket), $this->batch(['items' => [['type' => 'file', 'file' => new UploadedFile($file, 'fake.docx', null, null, true)]]]))->assertUnprocessable();
        } finally {
            unlink($file);
        }
    }

    public function test_chat_component_accepts_other_roles_and_custom_endpoints_without_tenant_routes(): void
    {
        $ticket = $this->ticket();
        $html = \Illuminate\Support\Facades\Blade::render('<x-customer-service.chat :ticket="$ticket" current-role="agentAdmin" send-url="/agent/ticket/reply" read-url="/agent/ticket/messages" :can-send="false" :messages="$messages" />', [
            'ticket' => $ticket,
            'messages' => [['own' => true, 'sender_type' => 'agentAdmin', 'text' => 'Agent message', 'created_at' => '09 Oct 2026 09:00', 'attachment_url' => null, 'extension' => null]],
        ]);
        $this->assertStringContainsString('data-current-role="agentAdmin"', $html);
        $this->assertStringContainsString('data-send-url="/agent/ticket/reply"', $html);
        $this->assertStringContainsString('data-read-url="/agent/ticket/messages"', $html);
        $this->assertStringContainsString('justify-end', $html);
        $this->assertStringContainsString('Agent message', $html);
        $this->assertStringContainsString('data-chat-form  hidden', $html);
        $this->assertStringNotContainsString('/admin/tenant/', $html);
    }

    public function test_non_tenant_cannot_access_tenant_endpoints(): void
    {
        $this->actingAs($this->user('owner'));
        $this->getJson(route('tenants.customerService.index'))->assertForbidden();
        $this->postJson(route('tenants.customerService.store'), $this->batch())->assertForbidden();
    }

    public function test_create_text_and_multiple_attachments_use_manager_path_and_are_immediately_readable(): void
    {
        $this->lease();
        $response = $this->postJson(route('tenants.customerService.store'), [
            'subject' => 'Leak', 'details' => 'Please repair', 'manager_id' => $this->tenantUser->id,
            'attachments' => [UploadedFile::fake()->createWithContent('one.TXT', 'First'), UploadedFile::fake()->createWithContent('two.txt', 'Second')],
        ])->assertCreated()->assertJsonCount(3, 'messages')->assertJsonPath('messages.0.text', 'Please repair')->assertJsonPath('messages.1.extension', 'txt');
        $ticket = Ticket::findOrFail($response->json('ticket.id'));
        $this->assertSame($this->ownerId, $ticket->receive_id);
        foreach ($ticket->messages()->get()->slice(1) as $message) {
            $this->assertStringStartsWith('uploads/user_'.$this->managerId.'/tenants/tickets/', $message->message);
            Storage::disk('local')->assertExists($message->message);
            $this->get(route('tenants.customerService.attachment', [$ticket, $message, 'download' => 1]))->assertOk();
            $this->actingAs($this->user('tenant'))->get(route('tenants.customerService.attachment', [$ticket, $message]))->assertForbidden();
            $this->actingAs($this->tenantUser);
        }
        $this->getJson($response->json('ticket.show_url'))->assertOk()->assertJsonCount(3, 'messages');
        $this->postJson(route('tenants.customerService.store'), ['subject' => 'File only', 'attachments' => [UploadedFile::fake()->createWithContent('note.txt', 'Only file')]])->assertCreated()->assertJsonCount(1, 'messages');
    }

    public function test_create_invalid_file_and_failed_second_upload_leave_no_ticket_messages_or_files(): void
    {
        $this->lease();
        $url = route('tenants.customerService.store');
        $this->postJson($url, ['subject' => 'Bad file', 'details' => 'Text', 'attachments' => [UploadedFile::fake()->createWithContent('bad.jpg', 'Text')]])->assertUnprocessable();
        $real = new \App\Services\FileService();
        $mock = \Mockery::mock(\App\Services\FileService::class);
        $calls = 0;
        $mock->shouldReceive('upload')->twice()->andReturnUsing(function ($file, $id, $category) use (&$calls, $real) {
            if (++$calls === 2) throw new \RuntimeException('Upload failed');
            return $real->upload($file, $id, $category);
        });
        $this->app->instance(\App\Services\FileService::class, $mock);
        $this->postJson($url, ['subject' => 'Rollback', 'details' => 'Text', 'attachments' => [UploadedFile::fake()->createWithContent('one.txt', 'First'), UploadedFile::fake()->createWithContent('two.txt', 'Second')]])->assertStatus(500);
        $this->assertSame(0, Ticket::count());
        $this->assertSame(0, TicketMsg::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_management_resolution_supports_owner_admin_and_agent_relation_and_rejects_conflicts(): void
    {
        $lease = $this->lease();
        $service = app(TenantCustomerService::class);
        DB::table('properties')->where('id', $lease->leasable_id)->update(['created_by' => null]);
        DB::table('owners')->insert(['id' => (string) Str::ulid(), 'user_id' => $this->ownerId, 'agent_id' => $this->managerId]);
        $this->assertSame($this->managerId, $service->attachmentManagerId($this->tenantUser->fresh(), $lease->fresh()));
        $ownerAdmin = $this->user('ownerAdmin');
        DB::table('properties')->where('id', $lease->leasable_id)->update(['created_by' => $ownerAdmin->id]);
        $this->postJson(route('tenants.customerService.store'), ['subject' => 'Conflict', 'attachments' => [UploadedFile::fake()->createWithContent('one.txt', 'First')]])->assertUnprocessable()->assertJsonValidationErrors('attachments');
        DB::table('properties')->where('id', $lease->leasable_id)->update(['owner_id' => $ownerAdmin->id]);
        DB::table('tenants')->where('id', $this->tenantId)->update(['created_by' => $ownerAdmin->id]);
        $this->assertSame($ownerAdmin->id, $service->attachmentManagerId($this->tenantUser->fresh(), $lease->fresh()));
        DB::table('tenants')->where('id', $this->tenantId)->update(['created_by' => $this->managerId]);
        $linked = $this->ticket();
        $linked->update(['lease_id' => $lease->id]);
        $this->postJson(route('tenants.customerService.reply', $linked), ['items' => [['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('one.txt', 'First')]]])->assertUnprocessable();
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_old_attachments_remain_readable_and_text_cannot_impersonate_new_paths(): void
    {
        $ticket = $this->ticket();
        $message = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'ticket-attachments/'.$ticket->id.'/'.Str::uuid().'.txt']);
        Storage::disk('local')->put($message->message, 'Old attachment');
        $this->get(route('tenants.customerService.attachment', [$ticket, $message]))->assertOk();
        $this->getJson(route('tenants.customerService.show', $ticket))->assertJsonPath('messages.0.extension', 'txt');
        $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [['type' => 'text', 'text' => 'uploads/user_'.$this->managerId.'/tenants/tickets/'.Str::uuid().'.txt']]])->assertUnprocessable();
    }

    public function test_legacy_ticket_does_not_choose_a_lease_and_selected_lease_resolves_missing_creator(): void
    {
        DB::table('tenants')->where('id', $this->tenantId)->update(['created_by' => null]);
        $ticket = $this->ticket();
        $this->postJson(route('tenants.customerService.reply', $ticket), ['items' => [['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('one.txt', 'First')]]])->assertUnprocessable()->assertJsonValidationErrors('attachments');
        $this->postJson(route('tenants.customerService.reply', $ticket), $this->batch())->assertOk();
        $first = $this->lease();
        $this->assertSame($this->managerId, app(TenantCustomerService::class)->attachmentManagerId($this->tenantUser->fresh(), $first));
        $second = $this->lease();
        DB::table('properties')->where('id', $second->leasable_id)->update(['created_by' => $this->user('agentAdmin')->id]);
        $this->postJson(route('tenants.customerService.store'), ['subject' => 'Conflicting leases', 'lease_id' => $first->id, 'attachments' => [UploadedFile::fake()->createWithContent('one.txt', 'First')]])->assertCreated();
        $this->assertSame(2, Ticket::count());
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_owner_admin_upload_uses_users_id_and_keeps_existing_receiver_rule(): void
    {
        $manager = $this->user('ownerAdmin');
        $lease = $this->lease();
        DB::table('tenants')->where('id', $this->tenantId)->update(['created_by' => $manager->id]);
        DB::table('properties')->where('id', $lease->leasable_id)->update(['created_by' => $manager->id]);
        $result = $this->postJson(route('tenants.customerService.store'), ['subject' => 'Owner admin', 'attachments' => [UploadedFile::fake()->createWithContent('one.txt', 'First')]])->assertCreated();
        $ticket = Ticket::findOrFail($result->json('ticket.id'));
        $this->assertSame($this->ownerId, $ticket->receive_id);
        $this->assertStringStartsWith('uploads/user_'.$manager->id.'/tenants/tickets/', $ticket->messages()->first()->message);
    }

    public function test_split_view_fragment_and_direct_links_enforce_ownership_and_use_shared_chat(): void
    {
        $ticket = $this->ticket();
        $ticket->messages()->create(['sender_type' => 'tenant', 'message' => 'First details']);
        $this->get(route('tenants.customerService.index'))->assertOk()->assertSee('First details')->assertSee('aria-label="New Complaint"', false)->assertDontSee('<table', false);
        $this->get(route('tenants.customerService.index', ['ticket' => $ticket->id]))->assertOk()->assertSee('First details')->assertSee('data-selected-ticket="'.$ticket->id.'"', false)->assertSee('data-ticket-chat', false);
        $response = $this->getJson(route('tenants.customerService.show', [$ticket, 'fragment' => 1]))->assertOk()->assertJsonPath('ticket.id', $ticket->id)->assertJsonPath('messages.0.text', 'First details');
        $this->assertStringContainsString('data-ticket-chat', $response->json('html'));
        $this->assertStringContainsString(route('tenants.customerService.reply', $ticket), $response->json('html'));
        $foreign = $this->ticket('pending', $this->user('tenant')->id);
        $this->get(route('tenants.customerService.index', ['ticket' => $foreign->id]))->assertForbidden();
        $this->getJson(route('tenants.customerService.show', [$foreign, 'fragment' => 1]))->assertForbidden();
        $this->get(route('tenants.customerService.show', $foreign))->assertForbidden();
    }

    public function test_subject_list_search_and_second_page_keep_all_own_tickets_accessible(): void
    {
        for ($i = 0; $i < 17; $i++) {
            $ticket = $this->ticket();
            DB::table('tickets')->where('id', $ticket->id)->update(['subject' => 'Searchable '.$i]);
        }
        $first = $this->getJson(route('tenants.customerService.index', ['search' => 'Searchable']))->assertOk()->json('html');
        $second = $this->getJson(route('tenants.customerService.index', ['search' => 'Searchable', 'page' => 2]))->assertOk()->json('html');
        $this->assertSame(15, substr_count($first, 'data-ticket-id='));
        $this->assertSame(2, substr_count($second, 'data-ticket-id='));
        $this->assertStringContainsString('page=2', $first);
        $this->assertStringContainsString('search=Searchable', $first);
        $this->assertStringNotContainsString('<table', $first);
    }

    public function test_attachment_limits_accept_boundaries_and_report_the_offending_filename(): void
    {
        $service = app(TenantCustomerService::class);
        $mp4 = pack('N', 24).'ftypisom'.pack('N', 0).'isommp42';
        foreach ([['note.txt', 'plain text', 10240], ['clip.mp4', $mp4, 51200]] as [$name, $prefix, $kb]) {
            foreach ([0, 1] as $over) {
                $file = UploadedFile::fake()->createWithContent($name, $prefix.str_repeat(' ', $kb * 1024 - strlen($prefix) + $over));
                $request = new \Illuminate\Http\Request(['items' => [['type' => 'file']]]);
                $request->files->set('items', [['file' => $file]]);
                if (!$over) $this->assertCount(1, $service->validateBatch($request));
                else {
                    try { $service->validateBatch($request); $this->fail('Oversize file accepted'); }
                    catch (\Illuminate\Validation\ValidationException $e) {
                        $this->assertStringContainsString($name.': maximum '.($kb / 1024).' MB', json_encode($e->errors()));
                    }
                }
            }
        }
    }

    public function test_images_are_resized_with_transparency_and_original_size_limit_is_enforced(): void
    {
        $this->lease();
        $image = imagecreatetruecolor(2400, 1200);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        ob_start(); imagepng($image); $bytes = ob_get_clean(); imagedestroy($image);
        $bytes = str_pad($bytes, 2048 * 1024, ' ');
        $result = $this->postJson(route('tenants.customerService.store'), ['subject' => 'Image', 'details' => 'Text', 'attachments' => [UploadedFile::fake()->createWithContent('transparent.png', $bytes)]])->assertCreated();
        $message = Ticket::findOrFail($result->json('ticket.id'))->messages()->where('message', 'like', 'uploads/%')->firstOrFail();
        $path = Storage::disk('local')->path($message->message);
        $this->assertSame([1920, 960], array_slice(getimagesize($path), 0, 2));
        $decoded = imagecreatefrompng($path);
        $this->assertSame(127, (imagecolorat($decoded, 0, 0) >> 24) & 127);
        imagedestroy($decoded);
        $this->assertLessThanOrEqual(2048 * 1024, filesize($path));
        $this->postJson(route('tenants.customerService.store'), ['subject' => 'Too big', 'attachments' => [UploadedFile::fake()->createWithContent('too-big.png', $bytes.' ')]] )->assertUnprocessable()->assertSee('too-big.png');
        $this->assertSame(1, Ticket::count());
    }

    public function test_image_orientation_small_images_and_temporary_cleanup_on_storage_failure(): void
    {
        $image = imagecreatetruecolor(40, 20);
        ob_start(); imagejpeg($image); $jpeg = ob_get_clean(); imagedestroy($image);
        // TIFF orientation tag 6 (90 degrees clockwise) in a JPEG APP1 segment.
        $exif = "Exif\0\0".'II'.pack('vV', 42, 8).pack('v', 1).pack('vvVv', 0x112, 3, 1, 6)."\0\0".pack('V', 0);
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
        $processor = app(\App\Services\TicketImageProcessor::class);
        $file = UploadedFile::fake()->createWithContent('phone.jpeg', $jpeg);
        $path = $processor->upload($file, $this->managerId);
        $this->assertSame([20, 40], array_slice(getimagesize(Storage::disk('local')->path($path)), 0, 2));
        $temporary = null;
        $mock = \Mockery::mock(\App\Services\FileService::class);
        $mock->shouldReceive('upload')->once()->andReturnUsing(function ($file) use (&$temporary) {
            $temporary = $file->getRealPath();
            $this->assertFileExists($temporary);
            throw new \RuntimeException('Storage failed');
        });
        $this->app->instance(\App\Services\FileService::class, $mock);
        try { $processor->upload($file, $this->managerId); $this->fail('Expected storage failure'); }
        catch (\RuntimeException $e) { $this->assertSame('Storage failed', $e->getMessage()); }
        $this->assertFileDoesNotExist($temporary);
    }

    public function test_image_processing_failure_rolls_back_prior_files_and_rejects_unsafe_dimensions(): void
    {
        $this->lease();
        $image = imagecreatetruecolor(2, 2);
        ob_start(); imagepng($image); $png = ob_get_clean(); imagedestroy($image);
        $oversized = substr_replace($png, pack('NN', 10000, 10000), 16, 8);
        $this->postJson(route('tenants.customerService.store'), ['subject' => 'Rollback', 'details' => 'Text', 'attachments' => [
            UploadedFile::fake()->createWithContent('first.txt', 'Text'), UploadedFile::fake()->createWithContent('huge.png', $oversized),
        ]])->assertUnprocessable()->assertSee('huge.png');
        $this->assertSame(0, Ticket::count());
        $this->assertSame(0, TicketMsg::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_message_dates_use_malaysia_midnight_without_changing_stored_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-13T00:01:00+08:00'));
        $ticket = $this->ticket();
        foreach (['2026-10-11 23:59:00', '2026-10-12 23:59:00', '2026-10-13 00:00:00', '2026-10-13 00:01:00'] as $time) {
            $message = new TicketMsg(['ticket_id' => $ticket->id, 'sender_type' => 'tenant', 'message' => 'Text']);
            $message->created_at = Carbon::parse($time, 'Asia/Kuala_Lumpur')->setTimezone(config('app.timezone'));
            $message->saveQuietly();
        }
        $response = $this->getJson(route('tenants.customerService.show', $ticket))->assertOk()
            ->assertJsonPath('messages.0.date_label', '11 Oct 2026')->assertJsonPath('messages.1.date_label', 'Yesterday')
            ->assertJsonPath('messages.2.date_label', 'Today')->assertJsonPath('messages.2.created_at', '00:00');
        $html = $this->getJson(route('tenants.customerService.show', [$ticket, 'fragment' => 1]))->json('html');
        $this->assertSame(3, substr_count($html, 'data-message-date='));
        Carbon::setTestNow(Carbon::parse('2026-10-14T00:00:00+08:00'));
        $this->getJson(route('tenants.customerService.show', $ticket))->assertJsonPath('messages.2.date_label', 'Yesterday');
    }

    public function test_pdf_preview_and_download_remain_private_and_cross_tenant_access_is_denied(): void
    {
        $ticket = $this->ticket();
        $path = 'ticket-attachments/'.$ticket->id.'/'.Str::uuid().'.pdf';
        $message = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => $path]);
        Storage::disk('local')->put($path, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF");
        $url = route('tenants.customerService.attachment', [$ticket, $message]);
        $preview = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringStartsWith('inline;', $preview->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('attachment;', $this->get($url.'?download=1')->assertOk()->headers->get('Content-Disposition'));
        $html = $this->getJson(route('tenants.customerService.show', [$ticket, 'fragment' => 1]))->assertOk()->json('html');
        $this->assertStringContainsString('data-pdf-url=', $html);
        $this->assertSame(1, substr_count($html, 'data-preview-type="pdf"'), 'The PDF thumbnail opens the shared modal.');
        $this->assertStringNotContainsString('>Open preview</a>', $html);
        $this->assertStringNotContainsString('Download PDF attachment', $html);
        $this->assertStringNotContainsString(basename($path), $html);
        $this->assertStringContainsString('data-preview-name="PDF document"', $html);
        $this->assertStringContainsString('Back to chat', $html);
        $this->actingAs($this->user('tenant'))->get($url)->assertForbidden();
    }

    public function test_file_service_removes_partial_ticket_file_if_storage_returns_false(): void
    {
        $file = \Mockery::mock(UploadedFile::class);
        $file->shouldReceive('getClientOriginalExtension')->andReturn('txt');
        $file->shouldReceive('storeAs')->once()->andReturnUsing(function ($directory, $filename, $disk) {
            Storage::disk($disk)->put($directory.'/'.$filename, 'Partial write');
            return false;
        });
        $this->assertFalse(app(\App\Services\FileService::class)->upload($file, $this->managerId, 'tenant_ticket'));
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
    public function test_maintenance_reuses_page_and_manager_reply_is_visible_to_tenant(): void
    {
        $lease = $this->lease();
        $created = $this->postJson(route('tenants.customerService.store'), [
            'subject' => 'Source ticket', 'details' => 'Tenant details',
            'attachments' => [UploadedFile::fake()->createWithContent('proof.txt', 'Proof')],
        ])->assertCreated();
        $ticket = Ticket::findOrFail($created->json('ticket.id'));
        $manager = User::findOrFail($this->managerId);
        $this->actingAs($manager);
        $this->get(route('admin.maintenance.index'))->assertOk()
            ->assertViewIs('tenantSide.customerService.index')->assertSee('Source ticket')
            ->assertSee('Test Property')->assertDontSee('data-open-complaint', false)->assertDontSee('data-complaint-modal', false);
        $this->get(route('admin.maintenance.index', ['ticket' => $ticket->id]))->assertOk()
            ->assertSee('data-can-attach="true"', false)->assertSee('Tenant details');
        $read = $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()
            ->assertJsonPath('messages.0.own', false);
        $this->get($read->json('messages.1.attachment_url'))->assertOk();
        $this->get($read->json('messages.1.attachment_url').'?download=1')->assertOk();
        $reply = $this->postJson(route('admin.maintenance.reply', $ticket), [
            'sender_type' => 'tenant', 'sender_id' => $this->tenantUser->id,
            'items' => [['type' => 'text', 'text' => 'Manager reply']],
        ])->assertOk()->assertJsonPath('messages.2.sender_type', 'agentAdmin')->assertJsonPath('messages.2.own', true);
        $message = $ticket->messages()->latest('id')->first();
        $this->assertSame($manager->id, $message->authorId());
        $this->assertSame($this->ownerId, $ticket->fresh()->receive_id);
        $this->assertSame($lease->id, $ticket->fresh()->lease_id);
        $this->actingAs($this->tenantUser)->getJson(route('tenants.customerService.show', $ticket))
            ->assertOk()->assertJsonPath('messages.0.own', true)->assertJsonPath('messages.2.own', false)
            ->assertJsonPath('messages.2.text', 'Manager reply');
        $this->actingAs($this->staffFor($this->managerId, reply: true))->getJson(route('admin.maintenance.show', $ticket))
            ->assertOk()->assertJsonPath('messages.2.own', false);
        $this->postJson(route('admin.maintenance.reply', $ticket), [
            'items' => [['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('owner.txt', 'Owner attachment')]],
        ])->assertOk();
        $ticket->update(['status' => 'closed']);
        $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()->assertJsonPath('ticket.closed', true);
        $this->postJson(route('admin.maintenance.reply', $ticket), $this->batch())->assertForbidden();
        $this->assertSame(4, $ticket->messages()->count());
    }

    public function test_maintenance_isolates_owners_managers_staff_and_legacy_endpoints(): void
    {
        $first = $this->lease();
        $second = $this->lease();
        $otherOwner = $this->user('owner');
        $otherManager = $this->user('ownerAdmin');
        DB::table('properties')->where('id', $second->leasable_id)->update(['owner_id' => $otherOwner->id, 'created_by' => $otherManager->id]);
        $one = $this->postJson(route('tenants.customerService.store'), $this->batch(['lease_id' => $first->id, 'subject' => 'First private']))->assertCreated();
        $two = $this->postJson(route('tenants.customerService.store'), $this->batch(['lease_id' => $second->id, 'subject' => 'Second private']))->assertCreated();
        $ticket = Ticket::findOrFail($two->json('ticket.id'));
        $path = 'ticket-attachments/'.$ticket->id.'/'.Str::uuid().'.pdf';
        $message = $ticket->messages()->create(['sender_type' => 'tenant', 'message' => $path]);
        Storage::disk('local')->put($path, '%PDF-1.4 proof');
        foreach ([User::findOrFail($this->ownerId), User::findOrFail($this->managerId), $this->user('agentAdmin'), $this->user('ownerAdmin'), $this->user('owner'), $this->user('staff'), $this->user('admin')] as $unrelated) {
            $this->actingAs($unrelated);
            $list = $this->getJson(route('admin.maintenance.index'));
            // Owners never see service requests, even for their own places.
            if (in_array($unrelated->role, ['staff', 'owner'], true)) $list->assertForbidden();
            else { $list->assertOk(); $this->assertStringNotContainsString('Second private', $list->json('html')); }
            $this->getJson(route('admin.maintenance.show', $ticket))->assertForbidden();
            $this->postJson(route('admin.maintenance.reply', $ticket), $this->batch())->assertForbidden();
            foreach ([false, true] as $download) $this->get(route('admin.maintenance.attachment', [$ticket, $message, 'download' => $download]))->assertForbidden();
            $this->getJson(route('admin.customerService.show', $ticket))->assertForbidden();
            $this->patchJson(route('admin.customerService.update', $ticket), ['message' => 'Bypass'])->assertForbidden();
        }
        $this->actingAs($otherManager)->getJson(route('admin.maintenance.show', $ticket))->assertOk();
        $this->get(route('admin.maintenance.index'))->assertOk()->assertSee('Second private')->assertDontSee('First private');
        $this->postJson(route('admin.maintenance.reply', $ticket), $this->batch())->assertOk();
        $this->actingAs($otherOwner)->getJson(route('admin.maintenance.show', $ticket))->assertForbidden(); // the place's owner
        $this->actingAs($otherManager);
        $foreignMessage = Ticket::findOrFail($one->json('ticket.id'))->messages()->first();
        $this->get(route('admin.maintenance.attachment', [$ticket, $foreignMessage]))->assertNotFound();
        $this->actingAs($this->tenantUser)->getJson(route('admin.maintenance.index'))->assertForbidden();
    }

    public function test_legacy_ticket_requires_recorded_owner_relationship_and_authors_are_not_inferred_from_roles(): void
    {
        $ticket = $this->ticket();
        $ticket->update(['receive_id' => $this->ownerId]);
        $manager = User::findOrFail($this->managerId);
        $this->lease(); // A current lease alone must not authorize a legacy ticket.
        $this->actingAs($manager)->getJson(route('admin.maintenance.show', $ticket))->assertForbidden();
        DB::table('owners')->insert(['id' => (string) Str::ulid(), 'user_id' => $this->ownerId, 'agent_id' => $manager->id]);
        $this->getJson(route('admin.maintenance.show', $ticket))->assertOk();
        $this->postJson(route('admin.maintenance.reply', $ticket), $this->batch())->assertOk()->assertJsonPath('messages.0.own', true);
        $replacement = $this->user('agentAdmin');
        DB::table('owners')->where('user_id', $this->ownerId)->update(['agent_id' => $replacement->id]);
        $this->actingAs($replacement)->getJson(route('admin.maintenance.show', $ticket))->assertOk()->assertJsonPath('messages.0.own', false);
        DB::table('audit_logs')->where('auditable_id', $ticket->messages()->first()->id)->delete();
        $this->getJson(route('admin.maintenance.show', $ticket))->assertOk()
            ->assertJsonPath('messages.0.own', false)->assertJsonPath('messages.0.sender_label', 'Unverified sender');
        $this->assertNull($ticket->fresh()->lease_id);
        $this->actingAs($manager)->getJson(route('admin.maintenance.show', $ticket))->assertForbidden();
    }
    public function test_all_maintenance_roles_upload_to_ticket_manager_and_tenant_can_download(): void
    {
        // Owner logins don't use service requests, so only management roles upload.
        foreach (['agentAdmin', 'ownerAdmin'] as $role) {
            $manager = $role === 'ownerAdmin' ? $this->user('ownerAdmin') : User::findOrFail($this->managerId);
            $lease = $this->lease();
            DB::table('properties')->where('id', $lease->leasable_id)->update(['created_by' => $manager->id]);
            DB::table('tenants')->where('id', $this->tenantId)->update(['created_by' => $manager->id]);
            $this->actingAs($this->tenantUser);
            $created = $this->postJson(route('tenants.customerService.store'), [
                'subject' => 'Attachments '.$role, 'lease_id' => $lease->id,
                'attachments' => [UploadedFile::fake()->createWithContent('tenant.txt', 'Tenant proof')],
            ])->assertCreated();
            $ticket = Ticket::findOrFail($created->json('ticket.id'));
            $actor = $manager;
            $this->actingAs($actor);
            $this->get(route('admin.maintenance.attachment', [$ticket, $ticket->messages()->first()]))->assertOk();
            $image = imagecreatetruecolor(2000, 1000);
            ob_start(); imagepng($image); $png = ob_get_clean(); imagedestroy($image);
            $this->postJson(route('admin.maintenance.reply', $ticket), [
                'sender_type' => 'tenant', 'manager_id' => $actor->id, 'user_id' => $actor->id,
                'items' => [['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('photo.png', $png)]],
            ])->assertOk()->assertJsonPath('messages.1.sender_type', $role)->assertJsonPath('messages.1.own', true);
            $this->postJson(route('admin.maintenance.reply', $ticket), [
                'items' => [['type' => 'text', 'text' => 'With documents'],
                    ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('report.pdf', "%PDF-1.4\n%%EOF")],
                    ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('note.txt', 'Notes')]],
            ])->assertOk()->assertJsonCount(5, 'messages');
            $messages = $ticket->messages()->orderBy('id')->get();
            $this->assertSame($actor->id, $messages[1]->authorId());
            $this->assertSame([1920, 960], array_slice(getimagesize(Storage::disk('local')->path($messages[1]->message)), 0, 2));
            $this->actingAs($this->tenantUser)->getJson(route('tenants.customerService.show', $ticket))
                ->assertOk()->assertJsonPath('messages.1.own', false)->assertJsonPath('messages.3.extension', 'pdf');
            foreach ($messages as $message) {
                if (!app(TenantCustomerService::class)->attachmentPath($message)) continue;
                $this->assertStringStartsWith('uploads/user_'.$manager->id.'/tenants/tickets/', $message->message);
                $this->get(route('tenants.customerService.attachment', [$ticket, $message]))->assertOk();
                $this->get(route('tenants.customerService.attachment', [$ticket, $message, 'download' => 1]))->assertOk();
            }
            $this->assertSame($lease->id, $ticket->fresh()->lease_id);
            $this->assertSame($this->ownerId, $ticket->fresh()->receive_id);
        }
    }

    public function test_maintenance_attachment_limits_authorization_and_closed_tickets_leave_no_files(): void
    {
        $lease = $this->lease();
        $created = $this->postJson(route('tenants.customerService.store'), $this->batch())->assertCreated();
        $ticket = Ticket::findOrFail($created->json('ticket.id'));
        $url = route('admin.maintenance.reply', $ticket);
        $fileItem = fn ($file) => ['type' => 'file', 'file' => $file];
        $mp4 = pack('N', 24).'ftypisom'.pack('N', 0).'isommp42';
        $image = imagecreatetruecolor(1, 1);
        ob_start(); imagepng($image); $png = ob_get_clean(); imagedestroy($image);
        $this->actingAs(User::findOrFail($this->managerId));
        foreach ([
            [$fileItem(UploadedFile::fake()->createWithContent('large.png', $png)->size(2049))],
            [$fileItem(UploadedFile::fake()->createWithContent('large.mp4', $mp4)->size(51201))],
            [$fileItem(UploadedFile::fake()->createWithContent('large.txt', 'Text')->size(10241))],
            [$fileItem(UploadedFile::fake()->createWithContent('fake.png', 'Not an image'))],
            array_map(fn ($i) => $fileItem(UploadedFile::fake()->createWithContent($i.'.txt', 'Text')), range(1, 11)),
            array_map(fn ($i) => $fileItem(UploadedFile::fake()->createWithContent($i.'.mp4', $mp4)->size(20480)), range(1, 6)),
        ] as $items) $this->postJson($url, ['items' => $items])->assertUnprocessable();
        $payload = fn () => ['items' => [$fileItem(UploadedFile::fake()->createWithContent('proof.txt', 'Text'))]];
        $this->actingAs($this->user('agentAdmin'))->postJson($url, $payload())->assertForbidden();
        $this->actingAs($this->user('staff'))->postJson($url, $payload())->assertForbidden();
        $this->actingAs(User::findOrFail($this->managerId));
        foreach (config('customer_service.closed_statuses') as $status) {
            $ticket->update(['status' => $status]);
            $this->postJson($url, $payload())->assertForbidden();
        }
        $this->assertSame(1, $ticket->messages()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_maintenance_upload_and_message_failures_roll_back_entire_batch(): void
    {
        $this->lease();
        $created = $this->postJson(route('tenants.customerService.store'), $this->batch())->assertCreated();
        $ticket = Ticket::findOrFail($created->json('ticket.id'));
        $this->actingAs(User::findOrFail($this->managerId));
        $real = new \App\Services\FileService();
        $mock = \Mockery::mock(\App\Services\FileService::class);
        $calls = 0;
        $mock->shouldReceive('upload')->twice()->andReturnUsing(function ($file, $id, $category) use (&$calls, $real) {
            if (++$calls === 2) throw new \RuntimeException('Upload failed');
            return $real->upload($file, $id, $category);
        });
        $this->app->instance(\App\Services\FileService::class, $mock);
        $payload = fn () => ['items' => [
            ['type' => 'text', 'text' => 'Rolled back text'],
            ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('first.txt', 'First')],
            ['type' => 'file', 'file' => UploadedFile::fake()->createWithContent('second.txt', 'Second')],
        ]];
        $this->postJson(route('admin.maintenance.reply', $ticket), $payload())->assertStatus(500);
        $this->assertSame(1, $ticket->messages()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->app->instance(\App\Services\FileService::class, $real);
        TicketMsg::creating(function ($message) {
            if (str_starts_with($message->message, 'uploads/')) throw new \RuntimeException('Message save failed');
        });
        $this->postJson(route('admin.maintenance.reply', $ticket), $payload())->assertStatus(500);
        $this->assertSame(1, $ticket->messages()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame('pending', $ticket->fresh()->status);
    }
}
