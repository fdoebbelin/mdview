<?php

namespace App\Sync;

use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Models\Repository;
use App\Models\SyncRun;
use App\Sources\SourceException;
use App\Sources\SourceFactory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Brings the snapshot of one repository up to date:
 *
 *   latest commit? → unchanged: done
 *   fetch zip → extract & filter into staging → promote →
 *   reindex + switch current_commit (one transaction) → prune old snapshots
 *
 * Every attempt is logged as SyncRun. Concurrent syncs of the same
 * repository are prevented with a cache lock.
 */
class RepositorySyncer
{
    public function __construct(
        private readonly SourceFactory $sources,
        private readonly SnapshotStore $store,
        private readonly ArchiveExtractor $extractor,
        private readonly DocumentIndexer $indexer,
    ) {}

    public function sync(Repository $repository, SyncTrigger $trigger = SyncTrigger::Cli, bool $force = false): SyncRun
    {
        /** @var SyncRun $run */
        $run = $repository->syncRuns()->create([
            'trigger' => $trigger,
            'status' => SyncStatus::Running,
            'started_at' => now(),
        ]);

        $lock = Cache::lock('mdview:sync:'.$repository->getKey(), 900);
        if (! $lock->get()) {
            return $run->finish(SyncStatus::Skipped, 'Another sync of this repository is running.');
        }

        $workDir = null;
        $stagingDir = null;

        try {
            $source = $this->sources->for($repository);
            $latest = $source->latestCommit($repository);

            if (! $force && $latest !== null && $latest === $repository->current_commit
                && $this->store->exists($repository, $latest)) {
                $repository->forceFill(['synced_at' => now(), 'last_sync_status' => SyncStatus::Unchanged, 'last_sync_message' => null])->save();

                return $run->finish(SyncStatus::Unchanged, null, ['commit' => $latest]);
            }

            $workDir = $this->store->makeTempDirectory('work');
            $result = $source->fetch($repository, $workDir);

            $stagingDir = $this->store->makeTempDirectory('staging');
            $this->extractor->extract($result->archivePath, $stagingDir, $repository->docs_path, $result->stripTopLevel);
            $snapshotDir = $this->store->promote($repository, $stagingDir, $result->commit);
            $stagingDir = null;

            $documents = DB::transaction(function () use ($repository, $snapshotDir, $result) {
                $count = $this->indexer->reindex($repository, $snapshotDir);
                $repository->forceFill([
                    'current_commit' => $result->commit,
                    'synced_at' => now(),
                    'last_sync_status' => SyncStatus::Success,
                    'last_sync_message' => null,
                ])->save();

                return $count;
            });

            $this->store->prune($repository, (int) config('mdview.keep_snapshots'));

            return $run->finish(SyncStatus::Success, null, [
                'commit' => $result->commit,
                'document_count' => $documents,
            ]);
        } catch (Throwable $e) {
            if (! $e instanceof SourceException) {
                report($e);
            }

            $repository->forceFill([
                'last_sync_status' => SyncStatus::Failed,
                'last_sync_message' => mb_substr($e->getMessage(), 0, 1000),
            ])->save();

            return $run->finish(SyncStatus::Failed, $e->getMessage());
        } finally {
            foreach (array_filter([$workDir, $stagingDir]) as $dir) {
                $this->store->deleteDirectory($dir);
            }
            $lock->release();
        }
    }
}
