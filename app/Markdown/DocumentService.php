<?php

namespace App\Markdown;

use App\Models\Repository;
use App\Sync\SnapshotStore;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Renders documents of synced repositories, with caching.
 *
 * The cache key contains the commit, so a new sync invalidates everything
 * of that repository automatically; old entries simply expire.
 */
class DocumentService
{
    public function __construct(
        private readonly SnapshotStore $store,
        private readonly MarkdownRenderer $renderer,
    ) {}

    public function render(Repository $repository, string $path): RenderedDocument
    {
        $absolute = $this->store->resolve($repository, $path);
        if ($absolute === null || ! is_file($absolute) || ! $this->store->isDocument($absolute)) {
            throw new RuntimeException("Document [$path] not found.");
        }

        $key = sprintf('mdview:render:v2:%d:%s:%s', $repository->getKey(), $repository->current_commit, sha1($path));

        $data = Cache::remember($key, now()->addDays(7), function () use ($repository, $path, $absolute) {
            $resolver = new RepositoryLinkResolver($repository, $path, $this->store);

            return $this->renderer->render((string) file_get_contents($absolute), $resolver)->toArray();
        });

        return RenderedDocument::fromArray($data);
    }
}
