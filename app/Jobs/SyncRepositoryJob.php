<?php

namespace App\Jobs;

use App\Enums\SyncTrigger;
use App\Models\Repository;
use App\Sync\RepositorySyncer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncRepositoryJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 1;

    public function __construct(
        public readonly int $repositoryId,
        public readonly SyncTrigger $trigger,
        public readonly bool $force = false,
    ) {}

    public function handle(RepositorySyncer $syncer): void
    {
        $repository = Repository::find($this->repositoryId);

        if ($repository !== null) {
            $syncer->sync($repository, $this->trigger, $this->force);
        }
    }

    /**
     * Dispatch according to mdview.sync_dispatch: right after the HTTP response
     * (no worker needed) or onto the queue.
     */
    public static function dispatchFor(Repository $repository, SyncTrigger $trigger, bool $force = false): void
    {
        $job = new self($repository->getKey(), $trigger, $force);

        if (config('mdview.sync_dispatch') === 'queue') {
            dispatch($job);
        } else {
            dispatch($job)->afterResponse();
        }
    }
}
