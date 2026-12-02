<?php

namespace Tests\Feature;

use App\Enums\SourceType;
use App\Enums\SyncStatus;
use App\Models\Document;
use App\Models\Repository;
use App\Sync\SnapshotStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\BuildsGitRepositories;
use Tests\TestCase;

class LocalSyncTest extends TestCase
{
    use BuildsGitRepositories, RefreshDatabase;

    private Repository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = Repository::factory()->create([
            'slug' => 'notes',
            'source_type' => SourceType::Local,
            'source' => $this->setUpGitRepository(),
        ]);
    }

    public function test_first_sync_extracts_documents_and_builds_the_index(): void
    {
        $this->artisan('docs:sync', ['repository' => ['notes']])->assertSuccessful();

        $this->repository->refresh();
        $this->assertSame(SyncStatus::Success, $this->repository->last_sync_status);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $this->repository->current_commit);

        $paths = Document::orderBy('path')->pluck('path')->all();
        $this->assertSame(['Kurse/Linux/Podman Grundlagen.md', 'Kurse/Linux/index.md', 'README.md', 'bilder/logo.png'], $paths);

        $readme = Document::firstWhere('path', 'README.md');
        $this->assertSame('Notizen', $readme->title);           // from front matter
        $this->assertSame(['title' => 'Notizen', 'tags' => ['fixture'], 'created' => '2026-11-30'], $readme->front_matter);

        $snapshot = app(SnapshotStore::class)->path($this->repository);
        $this->assertFileDoesNotExist($snapshot.'/skript.php');   // not a document or asset
        $this->assertDirectoryDoesNotExist($snapshot.'/.obsidian'); // hidden
    }

    public function test_second_sync_without_changes_is_a_no_op(): void
    {
        $this->artisan('docs:sync', ['repository' => ['notes']])->assertSuccessful();
        $this->artisan('docs:sync', ['repository' => ['notes']])->assertSuccessful();

        $this->assertSame(
            [SyncStatus::Unchanged, SyncStatus::Success],
            $this->repository->syncRuns()->get()->pluck('status')->all(),
        );
    }

    public function test_pushed_changes_and_deletions_are_picked_up_and_old_snapshots_pruned(): void
    {
        $this->artisan('docs:sync', ['repository' => ['notes']]);
        $first = $this->repository->refresh()->current_commit;

        File::delete($this->workDir().'/Kurse/Linux/index.md');
        File::put($this->workDir().'/Neu.md', "# Neu\n");
        $this->commitAndPush('change');
        $this->artisan('docs:sync', ['repository' => ['notes']])->assertSuccessful();

        $this->repository->refresh();
        $this->assertNotSame($first, $this->repository->current_commit);
        $this->assertDatabaseHas('documents', ['path' => 'Neu.md']);
        $this->assertDatabaseMissing('documents', ['path' => 'Kurse/Linux/index.md']);

        // keep_snapshots = 2: current + one previous
        File::put($this->workDir().'/Neu.md', "# Neu 2\n");
        $this->commitAndPush('change 2');
        $this->artisan('docs:sync', ['repository' => ['notes']]);
        $this->assertCount(2, File::directories(app(SnapshotStore::class)->repositoryRoot($this->repository)));
    }

    public function test_docs_path_limits_the_snapshot_to_a_sub_folder(): void
    {
        $this->repository->update(['docs_path' => 'Kurse']);

        $this->artisan('docs:sync', ['repository' => ['notes']])->assertSuccessful();

        $this->assertSame(['Linux/Podman Grundlagen.md', 'Linux/index.md'], Document::orderBy('path')->pluck('path')->all());
    }

    public function test_unknown_branch_fails_with_a_readable_message(): void
    {
        $this->repository->update(['branch' => 'does-not-exist']);

        $this->artisan('docs:sync', ['repository' => ['notes']])->assertFailed();

        $this->repository->refresh();
        $this->assertSame(SyncStatus::Failed, $this->repository->last_sync_status);
        $this->assertStringContainsString('git rev-parse failed', $this->repository->last_sync_message);
        $this->assertNull($this->repository->current_commit);
    }

    public function test_hook_command_installs_a_working_post_receive_hook(): void
    {
        $this->artisan('docs:hook', ['repository' => 'notes', '--install' => true])->assertSuccessful();

        $hook = $this->repository->source.'/hooks/post-receive';
        $this->assertFileExists($hook);
        $this->assertTrue(is_executable($hook));
        $this->assertStringContainsString('docs:sync notes --trigger=hook', File::get($hook));
    }
}
