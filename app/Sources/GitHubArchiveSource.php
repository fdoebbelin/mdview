<?php

namespace App\Sources;

use App\Models\Repository;
use App\Sources\Contracts\Source;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * GitHub repository via REST API – works without git binary and without
 * proc_open(), so it also runs from a web request on restricted hosting.
 *
 * Source: "owner/repo" or "https://github.com/owner/repo".
 * Private repositories: fine-grained token with "Contents: read".
 */
class GitHubArchiveSource implements Source
{
    public function latestCommit(Repository $repository): ?string
    {
        [$owner, $repo] = $this->ownerAndRepo($repository);

        $response = $this->client($repository)
            ->accept('application/vnd.github.sha')
            ->get("/repos/{$owner}/{$repo}/commits/".rawurlencode($repository->branch));

        if ($response->status() === 404) {
            throw new SourceException("Repository or branch not found on GitHub ({$owner}/{$repo}@{$repository->branch}).");
        }
        $this->throwUnlessOk($response->toException());

        $sha = trim($response->body());
        if (! preg_match('/^[0-9a-f]{40}$/', $sha)) {
            throw new SourceException('Unexpected response from GitHub commits API.');
        }

        return $sha;
    }

    public function fetch(Repository $repository, string $workDir): FetchResult
    {
        [$owner, $repo] = $this->ownerAndRepo($repository);
        $commit = $this->latestCommit($repository);
        $archive = $workDir.'/archive.zip';

        $response = $this->client($repository)
            ->timeout((int) config('mdview.process_timeout'))
            ->sink($archive)
            ->get("/repos/{$owner}/{$repo}/zipball/{$commit}");
        $this->throwUnlessOk($response->toException());

        if (filesize($archive) > config('mdview.max_archive_bytes')) {
            throw new SourceException('Archive exceeds mdview.max_archive_bytes.');
        }

        return new FetchResult($archive, $commit, stripTopLevel: true);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function ownerAndRepo(Repository $repository): array
    {
        if (! preg_match('~^(?:https://github\.com/)?([\w.-]+)/([\w.-]+?)(?:\.git)?/?$~', trim($repository->source), $m)) {
            throw new SourceException('GitHub source must be "owner/repo" or "https://github.com/owner/repo".');
        }

        return [$m[1], $m[2]];
    }

    private function client(Repository $repository): PendingRequest
    {
        return Http::baseUrl(config('mdview.github.api_url'))
            ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28'])
            ->withUserAgent('mdview')
            ->when($repository->access_token, fn (PendingRequest $request, string $token) => $request->withToken($token))
            ->timeout(30)
            ->retry(2, 500, throw: false);
    }

    private function throwUnlessOk(?RequestException $exception): void
    {
        if ($exception !== null) {
            $status = $exception->response->status();
            throw new SourceException("GitHub API request failed (HTTP {$status}).".($status === 401 || $status === 403 ? ' Check the access token.' : ''));
        }
    }
}
