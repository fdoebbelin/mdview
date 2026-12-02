<?php

namespace Tests\Feature;

use App\Enums\SourceType;
use App\Jobs\SyncRepositoryJob;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\Concerns\BuildsGitRepositories;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use BuildsGitRepositories, RefreshDatabase;

    public function test_guests_are_sent_to_login_and_normal_users_are_forbidden(): void
    {
        $this->get('/admin/repositories')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin/repositories')->assertForbidden();
    }

    public function test_admin_pages_do_not_scope_the_header_search(): void
    {
        $admin = User::factory()->admin()->create();
        Repository::factory()->create(['slug' => 'eins']);

        $this->actingAs($admin)->get('/admin/repositories')
            ->assertOk()
            ->assertDontSee('name="repository"', false);
        $this->actingAs($admin)->get('/admin/repositories/create')
            ->assertOk()
            ->assertDontSee('<input type="hidden" name="repository"', false);
    }

    public function test_admin_can_create_a_repository_which_starts_a_sync(): void
    {
        Bus::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/repositories', [
            'name' => 'Handbuch',
            'source_type' => 'github',
            'source' => 'fdoebbelin/handbuch',
            'branch' => '',
            'docs_path' => '/docs/',
            'visibility' => 'public',
            'webhook_secret' => 's3cret',
        ])->assertRedirect('/admin/repositories/handbuch');

        $repository = Repository::firstWhere('slug', 'handbuch');
        $this->assertSame(SourceType::GitHub, $repository->source_type);
        $this->assertSame('main', $repository->branch);
        $this->assertSame('docs', $repository->docs_path);
        $this->assertSame('s3cret', $repository->webhook_secret);
        $this->assertNotSame('s3cret', $repository->getRawOriginal('webhook_secret')); // encrypted at rest

        Bus::assertDispatchedAfterResponse(SyncRepositoryJob::class);
    }

    public function test_secrets_are_kept_when_left_empty_and_removed_with_dash(): void
    {
        Bus::fake();
        $admin = User::factory()->admin()->create();
        $repository = Repository::factory()->withWebhookSecret('keep-me')->create(['access_token' => 'tok']);

        $data = [
            'name' => $repository->name, 'slug' => $repository->slug, 'source_type' => 'local',
            'source' => $repository->source, 'branch' => 'main', 'visibility' => 'public',
        ];

        $this->actingAs($admin)->put('/admin/repositories/'.$repository->slug, $data + ['webhook_secret' => '', 'access_token' => '-'])->assertRedirect();

        $repository->refresh();
        $this->assertSame('keep-me', $repository->webhook_secret);
        $this->assertNull($repository->access_token);
    }

    public function test_invalid_branch_names_are_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/repositories', [
                'name' => 'X', 'source_type' => 'git', 'source' => 'https://example.org/x.git',
                'branch' => '--upload-pack=evil', 'visibility' => 'public',
            ])
            ->assertSessionHasErrors('branch');
    }

    public function test_users_are_created_on_the_command_line(): void
    {
        $this->artisan('docs:user', ['email' => 'Fritz@Example.org', '--admin' => true, '--password' => 'a-long-password'])
            ->assertSuccessful();

        $user = User::firstWhere('email', 'fritz@example.org');
        $this->assertTrue($user->is_admin);

        $this->post('/login', ['email' => 'fritz@example.org', 'password' => 'a-long-password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_sync_hint_depends_on_bare_repository_or_working_directory(): void
    {
        $admin = User::factory()->admin()->create();
        $bare = $this->setUpGitRepository();

        $this->artisan('docs:add', ['name' => 'Bare', 'source' => $bare])
            ->expectsOutputToContain('docs:hook bare --install')
            ->assertSuccessful();
        $this->artisan('docs:add', ['name' => 'Work', 'source' => $this->workDir()])
            ->expectsOutputToContain('docs:sync work')
            ->doesntExpectOutputToContain('docs:hook')
            ->assertSuccessful();

        $this->actingAs($admin)->get('/admin/repositories/bare')
            ->assertOk()
            ->assertSee('#!/bin/sh', false)
            ->assertSee('docs:hook bare --install');
        $this->actingAs($admin)->get('/admin/repositories/work')
            ->assertOk()
            ->assertSee('php artisan docs:sync work')
            ->assertDontSee('#!/bin/sh', false)
            ->assertDontSee('docs:hook work');
    }

    public function test_docs_add_detects_the_source_type(): void
    {
        $this->artisan('docs:add', ['name' => 'Remote', 'source' => 'https://git.example.org/notes.git'])->assertSuccessful();
        $this->artisan('docs:add', ['name' => 'Hub', 'source' => 'owner/repo', '--public' => true])->assertSuccessful();

        $this->assertSame(SourceType::Git, Repository::firstWhere('slug', 'remote')->source_type);
        $this->assertSame(SourceType::GitHub, Repository::firstWhere('slug', 'hub')->source_type);
    }
}
