<?php

namespace App\Sources;

use App\Models\Repository;
use App\Sources\Concerns\RunsGit;
use App\Sources\Contracts\Source;

/**
 * Any Git URL (https or ssh) – shallow clone of one branch.
 *
 * For private repositories use an SSH deploy key of the web server user, or
 * an https URL with token stored in the repository's access token field
 * (it is inserted as https://<token>@host/…).
 */
class RemoteGitSource implements Source
{
    use RunsGit;

    public function latestCommit(Repository $repository): ?string
    {
        $output = $this->git(['ls-remote', '--heads', $this->url($repository), 'refs/heads/'.$repository->branch]);

        if ($output === '') {
            throw new SourceException("Branch [{$repository->branch}] not found.");
        }

        return $this->assertCommit(strtok($output, "\t"));
    }

    public function fetch(Repository $repository, string $workDir): FetchResult
    {
        $cloneDir = $workDir.'/clone';

        $this->git([
            'clone', '--quiet', '--depth=1', '--single-branch', '--no-tags',
            '--branch', $repository->branch,
            $this->url($repository), $cloneDir,
        ]);

        $commit = $this->assertCommit($this->git(['rev-parse', 'HEAD'], $cloneDir));
        $archive = $workDir.'/archive.zip';
        $this->git(['archive', '--format=zip', '-o', $archive, $commit], $cloneDir);

        return new FetchResult($archive, $commit);
    }

    private function url(Repository $repository): string
    {
        $url = $repository->source;

        if ($repository->access_token && str_starts_with($url, 'https://')) {
            $url = 'https://'.rawurlencode($repository->access_token).'@'.substr($url, 8);
        }

        return $url;
    }
}
