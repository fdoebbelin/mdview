<?php

namespace App\Sources\Contracts;

use App\Models\Repository;
use App\Sources\FetchResult;

/**
 * Where the files of a repository come from.
 *
 * Every source delivers a zip archive of one commit; extraction, filtering
 * and indexing are the same for all sources (see RepositorySyncer).
 */
interface Source
{
    /**
     * Commit id of the configured branch – cheap check used to skip
     * unchanged repositories. Null if the source cannot tell without fetching.
     */
    public function latestCommit(Repository $repository): ?string;

    /**
     * Download/export the branch as zip archive into $workDir.
     */
    public function fetch(Repository $repository, string $workDir): FetchResult;
}
