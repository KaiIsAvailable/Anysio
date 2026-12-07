<?php

namespace Tests\Feature;

use App\Models\{HandbookChapter, HandbookChapterRevision, User};
use App\Services\HandbookService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema, Storage, URL};
use Tests\TestCase;

class HandbookTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        Schema::create('users', function (Blueprint $table) {
            $table->string('id')->primary(); $table->string('name')->nullable(); $table->string('email')->nullable();
            $table->string('password')->nullable(); $table->string('role'); $table->text('account_permissions')->nullable();
            $table->timestamp('email_verified_at')->nullable(); $table->rememberToken(); $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->string('id')->primary(); $table->string('user_id')->nullable(); $table->string('event');
            $table->string('auditable_type'); $table->string('auditable_id')->nullable(); $table->longText('old_values')->nullable();
            $table->longText('new_values')->nullable(); $table->string('ip_address')->nullable(); $table->text('user_agent')->nullable();
            $table->timestamps();
        });
        // The owner portal gate looks for an owner profile.
        Schema::create('owners', function (Blueprint $table) {
            $table->string('id')->primary(); $table->string('user_id')->nullable(); $table->timestamps();
        });
        (require database_path('migrations/2026_12_05_000001_create_handbook_tables.php'))->up();

        foreach (['admin' => 'admin', 'manager' => 'ownerAdmin', 'tenant' => 'tenant', 'owner' => 'owner'] as $id => $role) {
            DB::table('users')->insert(['id' => $id, 'name' => ucfirst($id), 'role' => $role, 'email_verified_at' => now()]);
        }
        HandbookService::flush();
    }

    private function chapter(array $values = []): HandbookChapter
    {
        return HandbookChapter::create($values + [
            'book' => 'staff', 'slug' => 'record-a-payment', 'title' => 'Record a payment', 'area' => 'Billing',
            'sort_order' => 200, 'summary' => 'Record money a tenant paid.', 'status' => 'published',
            'body' => "Intro text.\n\n## Find the invoice\n\nOpen **Billing → Invoices**.\n\n## Enter the payment\n\nClick **Record Payment** and enter the cheque number.",
            'sections' => [['heading' => 'find-the-invoice', 'routes' => ['admin.invoices.index']]],
            'routes' => [],
        ]);
    }

    private function as(string $id): static
    {
        return $this->actingAs(User::findOrFail($id));
    }

    private function payload(array $values = []): array
    {
        return $values + [
            'book' => 'staff', 'slug' => 'void-an-invoice', 'title' => 'Void an invoice', 'area' => 'Billing',
            'sort_order' => 210, 'summary' => '', 'body' => "## Void it\n\nClick **Void**.",
            'sections' => [['heading' => 'void-it', 'routes' => 'admin.invoices.index']],
            'routes' => '', 'action' => 'publish',
        ];
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/handbook')->assertRedirect(route('login'));
    }

    public function test_each_portal_reads_only_its_own_book(): void
    {
        $this->chapter();
        $this->chapter(['book' => 'tenant', 'slug' => 'pay-rent', 'title' => 'Pay your rent', 'sections' => [['heading' => 'find-the-invoice', 'routes' => ['tenants.invoices.index']]]]);
        $this->chapter(['book' => 'owner', 'slug' => 'owner-bills', 'title' => 'Your bills', 'sections' => [['heading' => 'find-the-invoice', 'routes' => ['owner-portal.invoices']]]]);
        DB::table('users')->insert(['id' => 'agent-owner', 'name' => 'Agent', 'role' => 'ownerAdmin', 'email_verified_at' => now()]);
        DB::table('owners')->insert([['id' => 'o1', 'user_id' => 'owner'], ['id' => 'o2', 'user_id' => 'agent-owner']]);

        $sees = fn (string $id) => array_column($this->as($id)->getJson('/handbook/search?q=payment')->assertOk()->json('hits'), 'book');
        $this->assertSame(['tenant'], array_values(array_unique($sees('tenant'))));
        $this->assertSame(['owner'], array_values(array_unique($sees('owner'))));
        $this->assertSame(['staff'], array_values(array_unique($sees('manager'))));
        $this->assertSame(['staff', 'owner'], array_values(array_unique($sees('agent-owner'))));
        $this->assertSame(['staff', 'tenant', 'owner'], array_values(array_unique($sees('admin'))));

        // Another side's book answers as if it does not exist.
        $this->as('tenant')->getJson('/handbook/panel/staff/record-a-payment')->assertNotFound();
        $this->as('tenant')->getJson('/handbook/panel/owner/owner-bills')->assertNotFound();
        $this->as('tenant')->get('/handbook/staff')->assertNotFound();
        $this->as('owner')->get('/handbook/staff/record-a-payment')->assertNotFound();
        $this->as('owner')->getJson('/handbook/panel/tenant/pay-rent')->assertNotFound();
        $this->as('manager')->getJson('/handbook/panel/owner/owner-bills')->assertNotFound();
        $this->as('agent-owner')->getJson('/handbook/panel/owner/owner-bills')->assertOk();

        // The index opens the reader's own book first.
        $this->as('tenant')->get('/handbook')->assertRedirect(route('handbook.show', ['tenant', 'pay-rent']));
        $this->as('owner')->get('/handbook')->assertRedirect(route('handbook.show', ['owner', 'owner-bills']));

        // Help only looks in the reader's books.
        $this->as('tenant')->getJson('/handbook/help?route=tenants.invoices.index')->assertJson(['book' => 'tenant', 'slug' => 'pay-rent']);
        $this->as('tenant')->getJson('/handbook/help?route=admin.invoices.index')->assertJson(['book' => null]);
        $this->as('owner')->getJson('/handbook/help?route=owner-portal.invoices')->assertJson(['book' => 'owner', 'slug' => 'owner-bills']);
    }

    public function test_portal_reader_page_shows_only_its_own_book(): void
    {
        $this->chapter(['book' => 'tenant', 'slug' => 'pay-rent', 'title' => 'Pay your rent', 'sections' => []]);
        $this->chapter();
        // Render inside a bare layout: the full app layout needs the whole schema.
        $layout = sys_get_temp_dir().'/handbook-layout-'.getmypid();
        @mkdir($layout.'/layouts', 0777, true);
        file_put_contents($layout.'/layouts/app.blade.php', '{{ $header ?? \'\' }} {{ $slot }}');
        \Illuminate\Support\Facades\View::getFinder()->prependLocation($layout);

        $this->as('tenant')->get('/handbook/tenant/pay-rent')->assertOk()
            ->assertSee('Pay your rent')->assertDontSee('Record a payment')->assertDontSee('Staff Manual');
    }

    public function test_index_redirects_to_the_first_published_chapter(): void
    {
        $this->chapter(['slug' => 'later', 'title' => 'Later', 'sort_order' => 900]);
        $this->chapter(['slug' => 'draft-first', 'title' => 'Draft', 'sort_order' => 1, 'status' => 'draft']);
        $this->chapter();

        $this->as('manager')->get('/handbook')->assertRedirect(route('handbook.show', ['staff', 'record-a-payment']));
    }

    public function test_search_covers_titles_headings_and_body_of_published_chapters_only(): void
    {
        $this->chapter();
        $this->chapter(['book' => 'management', 'slug' => 'overview-invoices', 'title' => 'Invoices overview', 'body' => "## Payments\n\nA cheque payment lowers the balance."]);
        $this->chapter(['slug' => 'secret-draft', 'title' => 'Cheque draft', 'status' => 'draft']);

        $hits = $this->as('manager')->getJson('/handbook/search?q=cheque')->assertOk()->json('hits');

        $this->assertSame(['record-a-payment', 'overview-invoices'], array_column($hits, 'slug'));
        $this->assertSame('enter-the-payment', $hits[0]['section_id']);
        $this->assertStringContainsString('cheque number', $hits[0]['snippet']);
        $this->assertStringEndsWith('/handbook/staff/record-a-payment#enter-the-payment', $hits[0]['url']);

        // Every word must appear; title hits rank first.
        $this->assertSame([], $this->getJson('/handbook/search?q=cheque+refund')->json('hits'));
        $this->assertSame('overview-invoices', $this->getJson('/handbook/search?q=invoices+overview')->json('hits.0.slug'));
    }

    public function test_panel_returns_rendered_chapter_and_hides_drafts(): void
    {
        $this->chapter();
        $this->chapter(['slug' => 'secret-draft', 'status' => 'draft']);

        $this->as('manager')->getJson('/handbook/panel/staff/record-a-payment')->assertOk()
            ->assertJsonPath('book_label', 'Staff Manual')
            ->assertJsonPath('headings.0.id', 'find-the-invoice')
            ->assertJsonFragment(['title' => 'Record a payment']);
        $this->getJson('/handbook/panel/staff/secret-draft')->assertNotFound();
        $this->getJson('/handbook/panel/unknown/record-a-payment')->assertNotFound();
    }

    public function test_cached_links_follow_the_site_address_of_each_request(): void
    {
        Storage::fake(HandbookService::DISK);
        $chapter = $this->chapter(['body' => "## Find the invoice\n\n![The list](list.png)"]);
        Storage::disk(HandbookService::DISK)->put(app(HandbookService::class)->imagePath($chapter->id, 'list.png'), 'png');

        // A console run builds the cache from APP_URL; a browser in a sub-folder must not get those links.
        URL::forceRootUrl('http://localhost');
        $this->assertStringContainsString('src="http://localhost/handbook/images/', app(HandbookService::class)->catalogue()->first()['html']);

        URL::forceRootUrl('http://localhost/app/public');
        $html = app(HandbookService::class)->catalogue()->first()['html'];
        $this->assertStringContainsString("src=\"http://localhost/app/public/handbook/images/{$chapter->id}/list.png\"", $html);
        // Each picture links to its full-size file so readers can enlarge it.
        $this->assertStringContainsString("<a data-handbook-zoom=\"\" aria-label=\"Enlarge picture: The list\" href=\"http://localhost/app/public/handbook/images/{$chapter->id}/list.png\"><img", $html);
    }

    public function test_help_resolves_section_then_overview_then_search(): void
    {
        $this->chapter();
        $this->chapter(['book' => 'management', 'slug' => 'overview-invoices', 'title' => 'Invoices overview', 'sections' => [], 'routes' => ['admin.invoices.*']]);
        $this->as('manager');

        $this->getJson('/handbook/help?route=admin.invoices.index')->assertJson([
            'book' => 'staff', 'slug' => 'record-a-payment', 'section_id' => 'find-the-invoice', 'overview' => false,
        ]);
        $this->getJson('/handbook/help?route=admin.invoices.show')->assertJson([
            'book' => 'management', 'slug' => 'overview-invoices', 'section_id' => null, 'overview' => true,
        ]);
        $this->getJson('/handbook/help?route=admin.fee-types.index')->assertJson([
            'book' => null, 'query' => 'fee types', 'overview' => false,
        ]);
    }

    public function test_rendering_strips_raw_html_and_unsafe_links(): void
    {
        $rendered = app(HandbookService::class)->render("## Pay <script>alert(1)</script>now\n\n<b>bold</b> [x](javascript:alert(1)) [y](handbook:staff/record-a-payment#enter-the-payment)");

        $this->assertStringNotContainsString('<script', $rendered['html']);
        $this->assertStringNotContainsString('<b>', $rendered['html']);
        $this->assertStringNotContainsString('javascript:', $rendered['html']);
        // Stripped tags leave no trace in ids; the text between them stays visible as plain text.
        $this->assertSame('pay-alert1now', $rendered['headings'][0]['id']);
        $this->assertStringContainsString(route('handbook.show', ['staff', 'record-a-payment']).'#enter-the-payment', $rendered['html']);
    }

    public function test_only_super_admin_can_use_the_editor(): void
    {
        $chapter = $this->chapter();
        $this->as('manager')->postJson(route('admin.handbook-chapters.store'), $this->payload())->assertForbidden();
        $this->as('manager')->deleteJson(route('admin.handbook-chapters.destroy', $chapter))->assertForbidden();
        $this->assertSame(1, HandbookChapter::count());
    }

    public function test_save_is_refused_when_content_would_break_the_reader(): void
    {
        $this->chapter();

        $this->as('admin')->postJson(route('admin.handbook-chapters.store'), $this->payload([
            'slug' => 'Bad Slug',
            'body' => "## Void it\n\nSee [missing](handbook:staff/no-such-chapter) and ![shot](list.png).",
            'sections' => [['heading' => 'no-such-heading', 'routes' => 'admin.no-such-page']],
            'routes' => 'admin.nothing.*',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['slug']);

        $response = $this->postJson(route('admin.handbook-chapters.store'), $this->payload([
            'body' => "## Void it\n\nSee [missing](handbook:staff/no-such-chapter) and ![shot](list.png).",
            'sections' => [['heading' => 'no-such-heading', 'routes' => 'admin.no-such-page']],
            'routes' => 'admin.nothing.*',
        ]))->assertUnprocessable();

        $response->assertJsonValidationErrors(['sections.0.heading', 'sections.0.routes', 'routes', 'body']);
        $this->assertStringContainsString('no-such-chapter', implode(' ', $response->json('errors.body')));
        $this->postJson(route('admin.handbook-chapters.store'), $this->payload(['slug' => 'record-a-payment']))
            ->assertUnprocessable()->assertJsonValidationErrors(['slug']);
        $this->assertSame(1, HandbookChapter::count());
    }

    public function test_publish_draft_edit_delete_and_restore(): void
    {
        $this->as('admin')->post(route('admin.handbook-chapters.store'), $this->payload(['action' => 'draft']))->assertRedirect();
        $chapter = HandbookChapter::where('slug', 'void-an-invoice')->firstOrFail();
        $this->assertSame('draft', $chapter->status);
        $this->assertSame([['heading' => 'void-it', 'routes' => ['admin.invoices.index']]], $chapter->sections);
        $this->assertSame([], $this->getJson('/handbook/search?q=void')->json('hits'));

        $this->put(route('admin.handbook-chapters.update', $chapter), $this->payload(['title' => 'Void a wrong invoice']))->assertRedirect();
        $this->assertSame('Void a wrong invoice', $this->getJson('/handbook/search?q=void')->json('hits.0.title'));
        $this->assertNotNull($chapter->fresh()->published_at);
        $this->assertSame(2, HandbookChapterRevision::count());

        $this->delete(route('admin.handbook-chapters.destroy', $chapter))->assertRedirect();
        $this->assertSoftDeleted($chapter);
        $this->assertSame([], $this->getJson('/handbook/search?q=void')->json('hits'));

        $this->patch(route('admin.handbook-chapters.restore', $chapter->id))->assertRedirect();
        $this->assertCount(1, $this->getJson('/handbook/search?q=void')->json('hits'));
    }

    public function test_restoring_a_version_brings_back_its_text_and_keeps_the_status(): void
    {
        $this->as('admin')->post(route('admin.handbook-chapters.store'), $this->payload());
        $chapter = HandbookChapter::firstOrFail();
        $first = $chapter->revisions()->firstOrFail();
        $this->put(route('admin.handbook-chapters.update', $chapter), $this->payload(['title' => 'Changed', 'action' => 'draft']));

        $this->post(route('admin.handbook-chapters.revisions.restore', [$chapter, $first]))->assertRedirect(route('admin.handbook-chapters.edit', $chapter));

        $chapter->refresh();
        $this->assertSame('Void an invoice', $chapter->title);
        $this->assertSame('draft', $chapter->status);
        $this->assertSame(3, $chapter->revisions()->count());
    }

    public function test_starter_chapters_seed_as_valid_drafts(): void
    {
        Storage::fake(HandbookService::DISK);
        $this->seed(\Database\Seeders\HandbookSeeder::class);
        $this->seed(\Database\Seeders\HandbookSeeder::class); // re-running adds nothing

        $chapters = HandbookChapter::all();
        $starters = collect(require database_path('seeders/handbook/chapters.php'));
        $this->assertCount($starters->count(), $chapters);
        foreach ($starters as $starter) {
            // Draft unless the entry is marked published.
            $chapter = $chapters->first(fn ($c) => $c->key() === $starter['book'].'/'.$starter['slug']);
            $this->assertSame($starter['status'] ?? 'draft', $chapter->status, $chapter->key());
            $this->assertSame($chapter->isPublished(), $chapter->published_at !== null, $chapter->key());
        }

        // A renamed route, heading or chapter link fails here before it reaches readers.
        $handbook = app(HandbookService::class);
        foreach ($chapters as $chapter) {
            $this->assertSame([], $handbook->contentErrors($chapter->snapshot(), $chapter), $chapter->key());
            // Every screenshot the chapter shows is copied in with it.
            $missing = array_diff($handbook->render($chapter->body, $chapter)['images'], $handbook->images($chapter));
            $this->assertSame([], array_values($missing), $chapter->key());
        }
        $this->assertNotEmpty($handbook->images(HandbookChapter::where('slug', 'record-a-payment')->first()));
    }

    public function test_chapter_markdown_files_round_trip_and_reject_bad_front_matter(): void
    {
        $chapter = \Database\Seeders\HandbookChapterFile::parse("---\r\nbook: staff\r\nslug: void-an-invoice\r\ntitle: Void an invoice\r\narea: Invoices\r\nsort_order: 320\r\nstatus: published\r\nsummary: Cancel a wrong invoice: it stays on record.\r\nroutes: admin.invoices.*\r\nsections:\r\n  - void-it: admin.invoices.index, admin.invoices.index#modal:void\r\n---\r\n\r\n## Void it\r\n\r\nClick **Void**.\r\n");

        $this->assertSame(320, $chapter['sort_order']);
        $this->assertSame('Cancel a wrong invoice: it stays on record.', $chapter['summary']);
        $this->assertSame(['admin.invoices.*'], $chapter['routes']);
        $this->assertSame([['heading' => 'void-it', 'routes' => ['admin.invoices.index', 'admin.invoices.index#modal:void']]], $chapter['sections']);
        $this->assertSame("## Void it\n\nClick **Void**.", $chapter['body']);
        $this->assertSame($chapter, \Database\Seeders\HandbookChapterFile::parse(\Database\Seeders\HandbookChapterFile::render($chapter)));

        $this->expectException(\InvalidArgumentException::class);
        \Database\Seeders\HandbookChapterFile::parse("---\nbook: staff\nslug: x\n---\nBody");
    }

    public function test_reseeding_updates_unedited_chapters_as_drafts_and_keeps_edited_ones(): void
    {
        Storage::fake(HandbookService::DISK);
        $this->seed(\Database\Seeders\HandbookSeeder::class);
        $seeded = HandbookChapter::where('slug', 'record-a-payment')->firstOrFail();
        $edited = HandbookChapter::where('slug', 'create-a-lease')->firstOrFail();
        $seeded->update(['status' => 'published']); // publishing alone is not an edit
        $edited->update(['title' => 'Typed in the editor']);
        HandbookChapterRevision::create(['handbook_chapter_id' => $edited->id, 'data' => $edited->snapshot(), 'user_id' => 'admin']);

        // The next seed sees new text for both chapters.
        $chapters = collect(require database_path('seeders/handbook/chapters.php'))
            ->map(fn ($c) => in_array($c['slug'], ['record-a-payment', 'create-a-lease'], true) ? ['title' => $c['title'].' (new)'] + \Illuminate\Support\Arr::except($c, 'status') : $c); // new text with no status: a draft
        $seeder = new class($chapters->all()) extends \Database\Seeders\HandbookSeeder {
            public function __construct(private array $chapters) {}
            protected function chapters(): array { return $this->chapters; }
            protected function resetsChapters(): bool { return false; }
        };
        $seeder->run();

        $seeded->refresh();
        $this->assertSame('Record a payment (new)', $seeded->title);
        $this->assertSame('draft', $seeded->status);
        $this->assertSame('Typed in the editor', $edited->fresh()->title);
        $this->assertSame(1, HandbookChapter::where('slug', 'renew-a-lease')->firstOrFail()->revisions()->count()); // unchanged text: no new version
    }

    public function test_reset_seeding_starts_every_chapter_again_from_the_file(): void
    {
        Storage::fake(HandbookService::DISK);
        $this->seed(\Database\Seeders\HandbookSeeder::class);
        $edited = HandbookChapter::where('slug', 'create-a-lease')->firstOrFail();
        $edited->update(['title' => 'Typed in the editor', 'status' => 'published']);
        HandbookChapter::where('slug', 'renew-a-lease')->firstOrFail()->delete();
        $oldImages = Storage::disk(HandbookService::DISK)->directories('handbook');

        $this->seed(\Database\Seeders\HandbookSeeder::class);

        $chapters = HandbookChapter::withTrashed()->get();
        $this->assertCount(count(require database_path('seeders/handbook/chapters.php')), $chapters);
        $this->assertTrue($chapters->every(fn ($c) => !$c->trashed() && $c->revisions()->count() === 1));
        $this->assertSame('Create a lease', $chapters->firstWhere('slug', 'create-a-lease')->title);
        $this->assertEmpty(array_intersect($oldImages, Storage::disk(HandbookService::DISK)->directories('handbook')));
    }

    public function test_preview_uses_the_server_renderer(): void
    {
        $this->as('admin')->postJson(route('admin.handbook-chapters.preview'), ['body' => "## Step one\n\n<script>x</script>Hi"])
            ->assertOk()->assertJsonPath('headings.0.id', 'step-one')
            ->assertJson(fn ($json) => $json->where('html', fn ($html) => !str_contains($html, '<script'))->etc());
    }
}
