<?php

namespace App\Markdown;

use App\Markdown\Contracts\LinkResolver;
use App\Models\Document;
use App\Models\Repository;
use App\Support\SafePath;
use App\Sync\SnapshotStore;

/**
 * LinkResolver for one document of a synced repository: existence checks
 * against the snapshot, name lookups against the documents index.
 */
final class RepositoryLinkResolver implements LinkResolver
{
    private readonly string $currentDirectory;

    public function __construct(
        private readonly Repository $repository,
        string $documentPath,
        private readonly SnapshotStore $store,
    ) {
        $this->currentDirectory = SafePath::dirname($documentPath);
    }

    public function currentDirectory(): string
    {
        return $this->currentDirectory;
    }

    public function typeOf(string $path): ?string
    {
        return $this->store->typeOf($this->repository, $path);
    }

    public function find(string $target): ?string
    {
        $target = SafePath::normalize($target);
        if ($target === '') {
            return null;
        }

        $extension = SafePath::extension($target);
        $isKnownType = $this->store->isDocument($target) || $this->store->isAsset($target);
        $candidates = $isKnownType ? [$target] : [$target.'.md', $target];

        foreach ($candidates as $candidate) {
            // 1. exact path relative to the current folder, 2. from the root
            foreach ([SafePath::join($this->currentDirectory, $candidate), $candidate] as $path) {
                if (in_array($this->typeOf($path), [LinkResolver::DOCUMENT, LinkResolver::ASSET], true)) {
                    return $path;
                }
            }

            // 3. by file name anywhere (Obsidian "shortest path" links)
            if ($match = $this->findByName($candidate)) {
                return $match;
            }
        }

        return null;
    }

    private function findByName(string $candidate): ?string
    {
        $isDocument = $this->store->isDocument($candidate);
        $name = mb_strtolower($isDocument ? pathinfo($candidate, PATHINFO_FILENAME) : basename($candidate));
        $suffix = str_contains($candidate, '/') ? mb_strtolower($candidate) : null;

        $paths = Document::query()
            ->where('repository_id', $this->repository->getKey())
            ->where('kind', $isDocument ? Document::KIND_DOCUMENT : Document::KIND_ASSET)
            ->where('name', $name)
            ->pluck('path')
            ->filter(fn (string $path) => $suffix === null || str_ends_with(mb_strtolower('/'.$path), '/'.$suffix));

        if ($paths->isEmpty()) {
            return null;
        }

        // Closest to the current folder first, then shortest path, then alphabetical
        return $paths->sortBy(fn (string $path) => [
            str_starts_with($path, $this->currentDirectory === '' ? '' : $this->currentDirectory.'/') ? 0 : 1,
            substr_count($path, '/'),
            $path,
        ])->first();
    }

    public function documentUrl(string $path, ?string $fragment = null): string
    {
        return route('browse', ['repository' => $this->repository, 'path' => $path === '' ? null : $path])
            .($fragment ? '#'.$fragment : '');
    }

    public function assetUrl(string $path): string
    {
        return route('raw', ['repository' => $this->repository, 'path' => $path]);
    }
}
