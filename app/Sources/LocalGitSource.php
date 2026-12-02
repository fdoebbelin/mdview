<?php

namespace App\Sources;

use App\Models\Repository;
use App\Sources\Concerns\RunsGit;
use App\Sources\Contracts\Source;

/**
 * Bare (or normal) repository on the same server.
 *
 * Typical use: your own bare repos on shared hosting, synced by a
 * post-receive hook that calls "php artisan docs:sync <slug> --trigger=hook".
 */
class LocalGitSource implements Source
{
    use RunsGit;

    public function latestCommit(Repository $repository): ?string
    {
        return $this->assertCommit($this->git([
            '--git-dir='.$this->gitDir($repository),
            'rev-parse', '--verify', $repository->branch.'^{commit}',
        ]));
    }

    public function fetch(Repository $repository, string $workDir): FetchResult
    {
        $commit = $this->latestCommit($repository);
        $archive = $workDir.'/archive.zip';

        $this->git([
            '--git-dir='.$this->gitDir($repository),
            'archive', '--format=zip', '-o', $archive, $commit,
        ]);

        return new FetchResult($archive, $commit);
    }

    private function gitDir(Repository $repository): string
    {
        $path = rtrim($repository->source, '/');

        if (is_dir($path.'/.git')) {
            return $path.'/.git';           // normal clone
        }
        if (is_file($path.'/HEAD') && is_dir($path.'/objects')) {
            return $path;                   // bare repository
        }

        throw new SourceException("No Git repository found at [$path].");
    }
}
