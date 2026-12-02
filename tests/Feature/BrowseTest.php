<?php

namespace Tests\Feature;

use App\Enums\SourceType;
use App\Enums\Visibility;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\BuildsGitRepositories;
use Tests\TestCase;

class BrowseTest extends TestCase
{
    use BuildsGitRepositories, RefreshDatabase;

    private Repository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Repository::factory()->create([
            'name' => 'Notizen',
            'slug' => 'notes',
            'source_type' => SourceType::Local,
            'source' => $this->setUpGitRepository(),
        ]);
        $this->artisan('docs:sync', ['repository' => ['notes']])->assertSuccessful();
    }

    public function test_home_lists_public_repositories(): void
    {
        $this->get('/')->assertOk()->assertSee('Notizen');
    }

    public function test_directory_shows_entries_and_readme(): void
    {
        $this->get('/r/notes')
            ->assertOk()
            ->assertSee('Kurse/')
            ->assertSee('Startseite')                 // README rendered below the listing
            ->assertDontSee('skript.php')
            ->assertDontSee('.obsidian');
    }

    public function test_cached_document_with_date_property_renders_again(): void
    {
        // Production stores (database, file) serialize; the test array store does not.
        config(['cache.stores.array.serialize' => true]);
        Cache::forgetDriver('array');

        $this->get('/r/notes/README.md')->assertOk()->assertSee('2026-11-30');
        $this->get('/r/notes/README.md')->assertOk()->assertSee('2026-11-30');   // served from cache
        $this->get('/r/notes')->assertOk()->assertSee('2026-11-30');
    }

    public function test_document_is_rendered_with_resolved_wikilinks(): void
    {
        $this->get('/r/notes/README.md')
            ->assertOk()
            ->assertSee('href="'.url('/r/notes/Kurse/Linux/Podman%20Grundlagen.md').'"', false)
            ->assertSee('href="'.url('/r/notes/Kurse/Linux/Podman%20Grundlagen.md').'#volumes"', false)
            ->assertSee('wikilink-missing', false)
            ->assertSee('src="'.url('/raw/notes/bilder/logo.png').'"', false)
            ->assertSee('callout callout-tip', false);
    }

    public function test_table_of_contents_does_not_repeat_the_title(): void
    {
        // "# Podman Grundlagen" + a single "## Volumes": nothing left worth a TOC
        $this->get('/r/notes/Kurse/Linux/Podman%20Grundlagen.md')
            ->assertOk()
            ->assertSee('id="volumes"', false)
            ->assertDontSee('class="toc"', false)
            ->assertDontSee('href="#podman-grundlagen"', false);
    }

    public function test_raw_html_in_documents_is_escaped(): void
    {
        $this->get('/r/notes/Kurse/Linux/Podman%20Grundlagen.md')
            ->assertOk()
            ->assertDontSee("<script>alert('xss')</script>", false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_assets_are_served_with_safe_headers(): void
    {
        $this->get('/raw/notes/bilder/logo.png')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_path_traversal_and_hidden_files_are_not_found(): void
    {
        $this->get('/r/notes/..%2F..%2F..%2Fetc%2Fpasswd')->assertNotFound();
        $this->get('/raw/notes/../../.env')->assertNotFound();
        $this->get('/raw/notes/.obsidian/app.json')->assertNotFound();
        $this->get('/raw/notes/skript.php')->assertNotFound();
        $this->get('/r/notes/does-not-exist.md')->assertNotFound();
    }

    public function test_private_repository_requires_login(): void
    {
        $this->repository->update(['visibility' => Visibility::Private]);

        $this->get('/')->assertDontSee('Notizen');
        $this->get('/r/notes/README.md')->assertRedirect('/login');
        $this->get('/raw/notes/bilder/logo.png')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())
            ->get('/r/notes/README.md')
            ->assertOk();
    }

    public function test_header_search_is_scoped_only_inside_a_repository(): void
    {
        // The home page loops over repositories; the loop variable must not
        // scope the header search to the last repository in the list.
        Repository::factory()->create(['name' => 'Zweites Repo', 'slug' => 'zweites']);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('name="repository"', false)
            ->assertDontSee(__('Search in :name', ['name' => 'Zweites Repo']))
            ->assertDontSee(__('Search in :name', ['name' => 'Notizen']));

        $this->get('/r/notes')
            ->assertOk()
            ->assertSee('name="repository" value="notes"', false)
            ->assertSee(__('Search in :name', ['name' => 'Notizen']));
    }

    public function test_search_finds_documents_by_content(): void
    {
        $this->get('/search?q=Zwiebelkuchen')
            ->assertOk()
            ->assertSee('Notizen')
            ->assertSee('README.md');

        $this->get('/search?q=gibtsnirgends')->assertOk()->assertDontSee('README.md');
    }
}
