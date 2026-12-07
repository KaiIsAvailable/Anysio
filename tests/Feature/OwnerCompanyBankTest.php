<?php

namespace Tests\Feature;

use App\Http\Controllers\OwnersController;
use App\Models\{Owners, User};
use App\Services\BankAccountService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\{Request, UploadedFile};
use Illuminate\Support\Facades\{Blade, DB, Schema, Storage};
use Tests\TestCase;

class OwnerCompanyBankTest extends TestCase
{
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $definitions = [
            'users' => ['name', 'email', 'password', 'role', 'email_verified_at', 'account_permissions', 'status'],
            'owners' => ['user_id', 'agent_id', 'company_name', 'ic_number', 'phone', 'phone_contact_name', 'phone_relationship', 'gender', 'address', 'postcode', 'city', 'state'],
            'tenants' => [],
            'companies' => ['name', 'ssm_new_number', 'ssm_old_number', 'address', 'phone', 'email', 'logo_path', 'ssm_cert_path'],
            'company_user' => ['company_id', 'user_id'],
            'properties' => ['owner_id', 'name'],
            'units' => ['owner_id', 'property_id', 'unit_no'],
            'rooms' => ['unit_id', 'room_no'],
            'bank_details' => ['bank_name', 'bank_code', 'account_holder_name', 'account_number'],
            'bank_user' => ['bank_detail_id', 'user_id'],
            'user_management' => ['user_id', 'deleted_at'],
            'audit_logs' => ['user_id', 'event', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'ip_address', 'user_agent'],
            // The owner page shows the owner's wallet and unpaid owner invoices.
            'wallets' => ['user_id', 'balance'],
            'invoices' => ['context', 'user_id', 'status', 'amount_balance', 'deleted_at'],
        ];
        foreach ($definitions as $table => $fields) {
            Schema::create($table, function (Blueprint $schema) use ($fields, $table) {
                $schema->string('id')->primary();
                foreach ($fields as $field) $schema->text($field)->nullable();
                if ($table === 'bank_user') $schema->boolean('is_default')->default(true);
                if ($table === 'users') $schema->unique('email');
                $schema->timestamps();
            });
        }
        foreach ([
            '2026_01_03_143342_create_emergency_contacts_table.php',
            '2026_01_16_093904_add_name_to_emergency_contacts_table.php',
            '2026_08_26_151341_add_owner_id_to_emergency_contacts_table.php',
            '2026_12_03_000002_allow_owner_phone_numbers_in_emergency_contacts.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        Storage::fake('local');
        Storage::fake('public');
        $this->manager = User::create([
            'name' => 'Manager', 'email' => 'manager@example.test', 'password' => 'secret',
            'role' => 'ownerAdmin', 'email_verified_at' => now(),
        ]);
        $this->grants(['owner.tab', 'owner.create', 'owner.edit', 'owner.show', 'owner.delete']);
        $this->actingAs($this->manager);
    }

    private function grants(array $abilities): void
    {
        $this->manager->forceFill(['account_permissions' => $abilities])->save();
    }

    private function data(array $extra = []): array
    {
        return array_replace([
            'name' => 'Owner', 'email' => 'owner@example.test',
            'phone' => '0123456789', 'ic_number' => '900101145678', 'gender' => 'Male',
        ], $extra);
    }

    private function bank(): array
    {
        return ['bank_name' => 'Example Bank', 'account_holder_name' => 'Owner', 'account_number' => '0012345678'];
    }

    private function createOwner(array $extra = []): Owners
    {
        $this->post(route('admin.owners.store'), $this->data($extra))
            ->assertSessionHasNoErrors()->assertSessionHas('success')->assertRedirect(route('admin.owners.index'));
        return Owners::firstOrFail();
    }

    public function test_owner_can_be_created_without_company_or_bank(): void
    {
        $owner = $this->createOwner();
        $this->assertSame($this->manager->id, $owner->agent_id);
        $this->assertNull($owner->company_name);
        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('bank_details', 0);
    }

    public function test_owner_can_add_and_remove_phone_numbers_without_changing_tenant_contacts(): void
    {
        $owner = $this->createOwner(['additional_phones' => ['0190000001', '', '0190000002']]);
        $this->assertDatabaseCount('emergency_contacts', 2);
        $this->assertDatabaseHas('emergency_contacts', [
            'owner_id' => $owner->id,
            'tenant_id' => null,
            'name' => null,
            'relationship' => null,
            'phone' => '0190000001',
        ]);

        $tenantId = (string) \Illuminate\Support\Str::ulid();
        DB::table('tenants')->insert(['id' => $tenantId]);
        DB::table('emergency_contacts')->insert([
            'id' => (string) \Illuminate\Support\Str::ulid(),
            'tenant_id' => $tenantId,
            'owner_id' => $owner->id,
            'name' => 'Tenant contact',
            'relationship' => 'Sibling',
            'phone' => '0190000001',
        ]);

        $unchanged = $owner->additionalPhoneNumbers()->where('phone', '0190000002')->firstOrFail();
        $this->put(route('admin.owners.update', $owner), $this->data([
            'additional_phones' => ['0190000002', '0190000003'],
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertModelExists($unchanged);
        $this->assertSame(['0190000002', '0190000003'], $owner->additionalPhoneNumbers()->orderBy('phone')->pluck('phone')->all());
        $this->assertSame('0123456789', $owner->fresh()->phone);

        $this->put(route('admin.owners.update', $owner), $this->data())
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $owner->additionalPhoneNumbers()->count());
        $this->put(route('admin.owners.update', $owner), $this->data(['additional_phones_present' => '1']))
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(0, $owner->additionalPhoneNumbers()->count());
        $this->assertDatabaseHas('emergency_contacts', ['tenant_id' => $tenantId, 'name' => 'Tenant contact', 'relationship' => 'Sibling']);
    }

    public function test_additional_owner_phones_allow_sharing_across_owners_and_reject_invalid_entries(): void
    {
        $this->createOwner(['additional_phones' => ['0190000001']]);
        $this->post(route('admin.owners.store'), $this->data([
            'email' => 'second@example.test', 'ic_number' => '900101145679',
            'additional_phones' => ['0123456789', '0190000001', '0190000001', 'bad-phone'],
        ]))->assertSessionHasErrors(['additional_phones.0', 'additional_phones.1', 'additional_phones.2', 'additional_phones.3']);
        $this->post(route('admin.owners.store'), $this->data([
            'email' => 'second@example.test', 'ic_number' => '900101145679',
            'additional_phones' => ['0190000001'],
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(2, DB::table('emergency_contacts')->where('phone', '0190000001')->count());
    }

    public function test_owner_phone_contacts_accept_optional_name_and_relationship(): void
    {
        $owner = $this->createOwner([
            'additional_phones' => ['0190000001', '0190000002'],
            'additional_phone_details' => [['name' => 'Jamie', 'relationship' => 'Spouse']],
        ]);
        DB::table('owners')->where('id', $owner->id)->update([
            'phone_contact_name' => 'Archived contact', 'phone_relationship' => 'Sibling',
        ]);
        $this->assertDatabaseHas('emergency_contacts', ['owner_id' => $owner->id, 'phone' => '0190000001', 'name' => 'Jamie', 'relationship' => 'Spouse']);
        $this->assertDatabaseHas('emergency_contacts', ['owner_id' => $owner->id, 'phone' => '0190000002', 'name' => null, 'relationship' => null]);

        $this->put(route('admin.owners.update', $owner), $this->data([
            'phone_contact_name' => '', 'phone_relationship' => '',
            'additional_phones' => ['0190000001', '0190000002'],
            'additional_phone_details' => [['name' => '', 'relationship' => 'Friend']],
        ]))->assertSessionHasNoErrors();
        $this->assertSame('Archived contact', $owner->fresh()->phone_contact_name);
        $this->assertSame('Sibling', $owner->fresh()->phone_relationship);
        $this->assertDatabaseHas('emergency_contacts', ['owner_id' => $owner->id, 'phone' => '0190000001', 'name' => null, 'relationship' => 'Friend']);

        $this->put(route('admin.owners.update', $owner), $this->data([
            'additional_phones' => [''],
            'additional_phone_details' => [['name' => 'Jamie']],
        ]))->assertSessionHasErrors('additional_phones.0');
    }

    public function test_company_only_and_bank_only_are_optional_independently(): void
    {
        $owner = $this->createOwner(['company_name' => 'Owner Company']);
        $this->assertSame('Owner Company', $owner->user->companies->first()->name);
        $this->assertDatabaseCount('bank_details', 0);
        $this->post(route('admin.owners.store'), $this->data($this->bank() + ['email' => 'second@example.test', 'ic_number' => '900101145679', 'phone' => '0123456780']))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('companies', 1);
        $this->assertDatabaseCount('bank_details', 1);
    }

    public function test_company_bank_and_certificate_are_linked_to_owner_and_account_is_encrypted(): void
    {
        $owner = $this->createOwner($this->bank() + [
            'company_name' => 'Owner Company', 'ssm_new_number' => '2026001234',
            'ssm_cert_path' => UploadedFile::fake()->create('ssm.pdf', 10, 'application/pdf'),
        ]);
        $company = $owner->user->companies->first();
        $this->assertStringContainsString('/owners/ssm_certs/', $company->ssm_cert_path);
        Storage::disk('local')->assertExists($company->ssm_cert_path);
        $bank = app(BankAccountService::class)->getDefaultForUser($owner->user);
        $this->assertSame('0012345678', $bank->account_number);
        $this->assertNotSame('0012345678', DB::table('bank_details')->value('account_number'));
        $this->assertSame($owner->user_id, DB::table('company_user')->value('user_id'));
        $this->assertSame($owner->user_id, DB::table('bank_user')->value('user_id'));
    }

    public function test_partial_company_or_bank_details_are_rejected_before_writing(): void
    {
        $this->post(route('admin.owners.store'), $this->data(['company_email' => 'office@example.test']))
            ->assertSessionHasErrors('company_name');
        $this->post(route('admin.owners.store'), $this->data(['bank_name' => 'Bank']))
            ->assertSessionHasErrors(['account_holder_name', 'account_number']);
        $this->post(route('admin.owners.store'), $this->data(array_replace($this->bank(), ['account_number' => 'ABC123'])))
            ->assertSessionHasErrors('account_number');
        $this->assertDatabaseCount('owners', 0);
    }

    public function test_edit_preserves_number_and_files_and_updates_linked_company_without_duplicates(): void
    {
        $owner = $this->createOwner($this->bank() + [
            'company_name' => 'Owner Company', 'ssm_new_number' => '2026001234',
            'ssm_cert_path' => UploadedFile::fake()->create('ssm.pdf', 10, 'application/pdf'),
        ]);
        $path = $owner->user->companies->first()->ssm_cert_path;
        $this->put(route('admin.owners.update', $owner), $this->data([
            'company_name' => 'Updated Company', 'ssm_new_number' => '2026001234',
            'bank_name' => 'Updated Bank', 'account_holder_name' => 'Updated Holder', 'account_number' => '',
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');
        $user = $owner->fresh()->user;
        $this->assertSame('Updated Company', $user->companies->first()->name);
        $this->assertSame($path, $user->companies->first()->ssm_cert_path);
        Storage::disk('local')->assertExists($path);
        $this->assertSame('0012345678', app(BankAccountService::class)->getDefaultForUser($user)->account_number);
        $this->assertDatabaseCount('companies', 1);
        $this->assertDatabaseCount('bank_details', 1);
        $this->put(route('admin.owners.update', $owner), $this->data(['name' => 'Updated Owner']))
            ->assertSessionHas('success');
        $this->assertSame('Updated Company', $owner->fresh()->user->companies->first()->name);
    }

    public function test_staff_can_mark_the_owner_email_as_verified(): void
    {
        $owner = $this->createOwner();
        $this->assertNull($owner->user->email_verified_at);
        $this->get(route('admin.owners.edit', $owner))->assertOk()
            ->assertSee('Mark email address as verified')->assertSee('Unverified');

        $this->put(route('admin.owners.update', $owner), $this->data(['is_email_verified' => '1']))->assertSessionHas('success');
        $verifiedAt = $owner->fresh()->user->email_verified_at;
        $this->assertNotNull($verifiedAt);

        // Saving again keeps the original time; leaving the field out keeps the status.
        $this->travel(1)->hours();
        $this->put(route('admin.owners.update', $owner), $this->data(['is_email_verified' => '1']))->assertSessionHas('success');
        $this->assertEquals($verifiedAt, $owner->fresh()->user->email_verified_at);
        $this->put(route('admin.owners.update', $owner), $this->data())->assertSessionHas('success');
        $this->assertEquals($verifiedAt, $owner->fresh()->user->email_verified_at);

        // A new email is unverified unless the box is ticked.
        $this->put(route('admin.owners.update', $owner), $this->data(['email' => 'new@example.test']))->assertSessionHas('success');
        $this->assertNull($owner->fresh()->user->email_verified_at);
        $this->put(route('admin.owners.update', $owner), $this->data(['email' => 'newer@example.test', 'is_email_verified' => '1']))->assertSessionHas('success');
        $this->assertNotNull($owner->fresh()->user->email_verified_at);

        $this->put(route('admin.owners.update', $owner), $this->data(['email' => 'newer@example.test', 'is_email_verified' => '0']))->assertSessionHas('success');
        $this->assertNull($owner->fresh()->user->email_verified_at);
        $this->put(route('admin.owners.update', $owner), $this->data(['email' => 'newer@example.test', 'is_email_verified' => 'maybe']))
            ->assertSessionHasErrors('is_email_verified');
    }

    public function test_create_and_edit_permissions_include_optional_bank_access(): void
    {
        $this->grants(['owner.create']);
        $owner = $this->createOwner($this->bank());
        $view = (new OwnersController())->create();
        $html = view('adminSide.owners.partials.company-bank-fields', $view->getData())->render();
        $this->assertStringContainsString('name="account_number"', $html);

        $this->grants(['owner.edit']);
        $this->put(route('admin.owners.update', $owner), $this->data(array_replace($this->bank(), ['account_number' => '009999'])))
            ->assertSessionHas('success');
        $this->assertSame('009999', app(BankAccountService::class)->getDefaultForUser($owner->fresh()->user)->account_number);
        $view = (new OwnersController())->edit($owner->fresh());
        $this->assertNotNull($view->getData()['bankDetail']);
        $html = view('adminSide.owners.partials.company-bank-fields', $view->getData())->render();
        $this->assertStringContainsString('name="account_number"', $html);

        $this->grants(['owner.show']);
        $this->put(route('admin.owners.update', $owner), $this->data(array_replace($this->bank(), ['account_number' => '7777'])))
            ->assertSessionHas('error', 'You have no permission.');
        $this->assertSame('009999', app(BankAccountService::class)->getDefaultForUser($owner->fresh()->user)->account_number);
    }

    public function test_foreign_owner_cannot_be_edited_or_updated_and_permission_denials_flash(): void
    {
        $owner = $this->createOwner();
        $owner->update(['agent_id' => 'other-account']);
        $this->assertSame('errors.403', (new OwnersController())->edit($owner)->name());
        $this->put(route('admin.owners.update', $owner), $this->data(['name' => 'Intruder']))
            ->assertSessionHas('error', 'You have no permission.');
        $this->assertSame('Owner', $owner->fresh()->user->name);
        $this->grants([]);
        $this->post(route('admin.owners.store'), $this->data(['email' => 'denied@example.test']))
            ->assertSessionHas('error', 'You have no permission.');
        $this->assertDatabaseCount('owners', 1);
    }

    public function test_failure_rolls_back_all_records_and_removes_uploaded_files(): void
    {
        $this->mock(BankAccountService::class, function ($mock) {
            $mock->shouldReceive('saveForUser')->once()->andThrow(new \RuntimeException('Private failure details'));
        });
        $this->post(route('admin.owners.store'), $this->data($this->bank() + [
            'company_name' => 'Owner Company',
            'ssm_cert_path' => UploadedFile::fake()->create('ssm.pdf', 10, 'application/pdf'),
        ]))->assertSessionHas('error', 'Unable to create owner. Please try again.');
        $this->assertDatabaseCount('owners', 0);
        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('company_user', 0);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_create_edit_fields_render_and_saved_number_is_only_masked(): void
    {
        $owner = $this->createOwner($this->bank() + ['company_name' => 'Owner Company']);
        $controller = new OwnersController();
        foreach ([$controller->create(), $controller->edit($owner)] as $view) {
            $source = str_replace(['<x-app-layout>', '</x-app-layout>'], '', file_get_contents($view->getPath()));
            $html = Blade::render($source, $view->getData());
            $this->assertStringContainsString('Company Information', $html);
            $this->assertStringContainsString('Bank Account', $html);
            $this->assertSame(1, substr_count($html, 'name="company_name"'));
            $this->assertStringContainsString('multipart/form-data', $html);
            $this->assertStringNotContainsString('value="0012345678"', $html);
            foreach (['ic_number', 'phone', 'gender'] as $field) {
                $this->assertDoesNotMatchRegularExpression('/<input\b(?=[^>]*\bname="'.preg_quote($field, '/').'")(?=[^>]*\srequired(?:\s|=|\/?>))[^>]*>/s', $html);
            }
            $this->assertStringContainsString('Not provided', $html);
        }
    }

    public function test_certificate_access_is_scoped_to_the_owners_account(): void
    {
        $owner = $this->createOwner([
            'company_name' => 'Owner Company',
            'ssm_cert_path' => UploadedFile::fake()->create('ssm.pdf', 10, 'application/pdf'),
        ]);
        $controller = new OwnersController();
        $this->assertSame(200, $controller->companyCertificate($owner)->getStatusCode());
        $owner->update(['agent_id' => 'other-account']);
        $this->assertSame('errors.403', $controller->companyCertificate($owner)->name());
    }

    public function test_update_failure_preserves_original_user_company_bank_and_certificate(): void
    {
        $owner = $this->createOwner($this->bank() + [
            'company_name' => 'Original Company',
            'ssm_cert_path' => UploadedFile::fake()->create('original.pdf', 10, 'application/pdf'),
        ]);
        $originalPath = $owner->user->companies->first()->ssm_cert_path;
        $this->partialMock(BankAccountService::class, function ($mock) {
            $mock->shouldReceive('saveForUser')->once()->andThrow(new \RuntimeException('Bank write failed'));
        });
        $this->put(route('admin.owners.update', $owner), $this->data($this->bank() + [
            'name' => 'Changed Owner', 'company_name' => 'Changed Company',
            'ssm_cert_path' => UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf'),
        ]))->assertSessionHas('error', 'Unable to update owner. Please try again.');
        $user = $owner->fresh()->user;
        $this->assertSame('Owner', $user->name);
        $this->assertSame('Original Company', $user->companies->first()->name);
        $this->assertSame($originalPath, $user->companies->first()->ssm_cert_path);
        $this->assertSame([$originalPath], Storage::disk('local')->allFiles());
        $this->assertSame('0012345678', app(BankAccountService::class)->getDefaultForUser($user)->account_number);
    }

    public function test_invalid_uploads_and_duplicate_ssm_are_rejected(): void
    {
        $this->createOwner(['company_name' => 'Existing Company', 'ssm_new_number' => '2026001234']);
        $this->post(route('admin.owners.store'), $this->data([
            'email' => 'second@example.test', 'company_name' => 'Another Company', 'ssm_new_number' => '2026001234',
        ]))->assertSessionHasErrors('ssm_new_number');
        $this->post(route('admin.owners.store'), $this->data([
            'email' => 'second@example.test', 'company_name' => 'Another Company',
            'ssm_cert_path' => UploadedFile::fake()->create('bad.txt', 10, 'text/plain'),
            'company_logo' => UploadedFile::fake()->create('big.png', 2049, 'image/png'),
        ]))->assertSessionHasErrors(['ssm_cert_path', 'company_logo']);
        $this->assertDatabaseCount('owners', 1);
    }

    public function test_show_displays_contact_details_company_and_masked_bank_details_for_show_permission(): void
    {
        $owner = $this->createOwner($this->bank() + [
            'additional_phones' => ['0190000001'],
            'additional_phone_details' => [['name' => 'Alex', 'relationship' => 'Sibling']],
            'company_name' => 'Owner Company', 'company_address' => 'Company Street',
            'company_phone' => '0312345678', 'company_email' => 'office@example.test',
            'ssm_old_number' => 'OLD123', 'ssm_new_number' => '2026001234',
            'ssm_cert_path' => UploadedFile::fake()->create('ssm.pdf', 10, 'application/pdf'),
        ]);
        $this->grants(['owner.show']);
        $view = (new OwnersController())->show($owner);
        $source = str_replace(['<x-app-layout>', '</x-app-layout>'], '', file_get_contents($view->getPath()));
        $html = Blade::render($source, $view->getData());
        foreach (['0190000001', 'Alex · Sibling', 'Company Details', 'Owner Company', 'Company Street', '0312345678', 'office@example.test', 'OLD123', '2026001234', 'Bank Details', 'Example Bank', '******5678', 'Preview SSM Certificate'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('0012345678', $html);
        $this->assertSame(200, (new OwnersController())->companyCertificate($owner)->getStatusCode());
        $owner->update(['agent_id' => 'another-account']);
        $this->assertSame('errors.403', (new OwnersController())->show($owner)->name());
        $this->assertSame('errors.403', (new OwnersController())->companyCertificate($owner)->name());
    }

    public function test_show_omits_optional_company_and_bank_sections_when_missing(): void
    {
        $owner = $this->createOwner();
        $view = (new OwnersController())->show($owner);
        $source = str_replace(['<x-app-layout>', '</x-app-layout>'], '', file_get_contents($view->getPath()));
        $html = Blade::render($source, $view->getData());
        $this->assertStringNotContainsString('Company Details', $html);
        $this->assertStringNotContainsString('Bank Details', $html);
        $this->assertStringContainsString('Owner Details', $html);
    }

    public function test_company_search_and_sort_use_company_table(): void
    {
        $owner = $this->createOwner(['company_name' => 'Linked Company']);
        $view = (new OwnersController())->index(Request::create('/admin/owners', 'GET', ['search' => 'Linked', 'sort' => 'c_asc']));
        $this->assertSame([$owner->id], $view->getData()['owners']->pluck('id')->all());
    }
    public function test_ic_must_be_unique_per_account_but_owners_can_share_phone_numbers(): void
    {
        $first = $this->createOwner();
        $this->post(route('admin.owners.store'), $this->data(['email' => 'second@example.test', 'phone' => '0123456780']))
            ->assertSessionHasErrors('ic_number');
        $this->put(route('admin.owners.update', $first), $this->data(['name' => 'Updated']))
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->post(route('admin.owners.store'), $this->data([
            'email' => 'second@example.test', 'ic_number' => '900101145679',
        ]))->assertSessionHasNoErrors()->assertSessionHas('success');
        $second = Owners::where('user_id', User::where('email', 'second@example.test')->value('id'))->firstOrFail();
        $this->assertSame($first->phone, $second->phone);
        $this->put(route('admin.owners.update', $second), $this->data(['email' => 'second@example.test', 'ic_number' => $second->ic_number]))
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->put(route('admin.owners.update', $second), $this->data(['email' => 'second@example.test']))
            ->assertSessionHasErrors('ic_number');
    }

    public function test_other_management_account_can_create_and_edit_the_same_ic_and_phone(): void
    {
        $this->createOwner();
        $other = User::create(['name' => 'Manager B', 'email' => 'manager-b@example.test', 'password' => 'secret', 'role' => 'ownerAdmin', 'email_verified_at' => now()]);
        $other->forceFill(['account_permissions' => ['owner.create', 'owner.edit']])->save();
        $this->actingAs($other)->post(route('admin.owners.store'), $this->data(['email' => 'owner-b@example.test']))
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $owner = Owners::where('agent_id', $other->id)->firstOrFail();
        $this->put(route('admin.owners.update', $owner), $this->data(['email' => 'owner-b@example.test']))
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertDatabaseCount('owners', 2);
    }

    public function test_super_admin_edit_uses_the_owners_account_and_inactive_duplicates_are_not_exempt(): void
    {
        $first = $this->createOwner();
        $first->user->update(['status' => 'inactive']);
        $this->post(route('admin.owners.store'), $this->data(['email' => 'second@example.test']))
            ->assertSessionHasErrors('ic_number');
        $other = User::create(['name' => 'Manager B', 'email' => 'manager-b@example.test', 'password' => 'secret', 'role' => 'ownerAdmin']);
        $secondUser = User::create(['name' => 'Other Owner', 'email' => 'owner-b@example.test', 'password' => 'secret', 'role' => 'owner']);
        $second = Owners::create(['user_id' => $secondUser->id, 'agent_id' => $other->id, 'ic_number' => $first->ic_number, 'phone' => $first->phone, 'gender' => 'Male']);
        $this->manager->update(['role' => 'admin']);
        $this->put(route('admin.owners.update', $second), $this->data(['email' => 'owner-b@example.test']))
            ->assertSessionHasNoErrors()->assertSessionHas('success');
    }
    public function test_owner_identity_is_optional_and_existing_values_can_be_cleared(): void
    {
        $data = $this->data(['ic_number' => '', 'phone' => '', 'gender' => '']);
        $this->post(route('admin.owners.store'), $data)->assertSessionHasNoErrors()->assertSessionHas('success');
        $owner = Owners::firstOrFail();
        $this->assertNull($owner->ic_number);
        $this->assertNull($owner->phone);
        $this->assertNull($owner->gender);
        $this->post(route('admin.owners.store'), array_replace($data, ['email' => 'another@example.test']))
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->put(route('admin.owners.update', $owner), $this->data())->assertSessionHas('success');
        $this->put(route('admin.owners.update', $owner), $data)->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertNull($owner->fresh()->phone);
        $this->assertNull($owner->fresh()->ic_number);
        $this->assertNull($owner->fresh()->gender);
        $this->post(route('admin.owners.store'), $this->data(['email' => 'invalid@example.test', 'gender' => 'Unknown']))
            ->assertSessionHasErrors('gender');
    }

    public function test_nullable_identity_migration_preserves_existing_values(): void
    {
        $owner = $this->createOwner();
        Schema::table('owners', function (Blueprint $table) {
            foreach (['ic_number', 'phone', 'gender'] as $column) $table->string($column)->nullable(false)->change();
        });
        (require database_path('migrations/2026_12_03_000001_make_owner_identity_fields_nullable.php'))->up();
        $columns = collect(Schema::getColumns('owners'))->keyBy('name');
        foreach (['ic_number', 'phone', 'gender'] as $column) $this->assertTrue($columns[$column]['nullable']);
        $owner->refresh();
        $this->assertSame('900101145678', $owner->ic_number);
        $this->assertSame('0123456789', $owner->phone);
        $this->assertSame('Male', $owner->gender);
    }

    public function test_create_and_edit_accept_identity_fields_omitted_entirely(): void
    {
        $this->post(route('admin.owners.store'), ['name' => 'Name Only Owner', 'random_email' => '1'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $owner = Owners::firstOrFail();
        foreach (['ic_number', 'phone', 'gender'] as $field) $this->assertNull($owner->{$field});
        $this->put(route('admin.owners.update', $owner), ['name' => 'Edited Name Only Owner', 'email' => $owner->user->email])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame('Edited Name Only Owner', $owner->fresh()->user->name);
        foreach (['ic_number', 'phone', 'gender'] as $field) $this->assertNull($owner->fresh()->{$field});
    }

}
