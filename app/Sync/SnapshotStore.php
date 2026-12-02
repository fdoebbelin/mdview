<?php

namespace App\Sync;

use App\Markdown\Contracts\LinkResolver;
use App\Models\Repository;
use App\Support\SafePath;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Owns the snapshot directories:
 *
 *   <root>/<repository id>/<commit>/…   one directory per synced commit
 *   <root>/tmp/<random>/                 work and staging directories
 *
 * A new snapshot is extracted into a staging directory and then renamed into
 * place, so readers never see a half-written snapshot.
 */
class SnapshotStore
{
    public function __construct(private readonly Filesystem $files) {}

    public function root(): string
    {
        return rtrim(config('mdview.storage_path'), DIRECTORY_SEPARATOR);
    }

    public function repositoryRoot(Repository $repository): string
    {
        return $this->root().DIRECTORY_SEPARATOR.$repository->getKey();
    }

    /** Directory of the current (or given) commit, null if there is none. */
    public function path(Repository $repository, ?string $commit = null): ?string
    {
        $commit ??= $repository->current_commit;
        if ($commit === null) {
            return null;
        }

        $dir = $this->repositoryRoot($repository).DIRECTORY_SEPARATOR.$commit;

        return is_dir($dir) ? $dir : null;
    }

    public function exists(Repository $repository, ?string $commit): bool
    {
        return $commit !== null && $this->path($repository, $commit) !== null;
    }

    public function makeTempDirectory(string $prefix = 'work'): string
    {
        $dir = $this->root().DIRECTORY_SEPARATOR.'tmp'.DIRECTORY_SEPARATOR.$prefix.'-'.Str::random(12);
        $this->files->ensureDirectoryExists($dir, 0750);

        return $dir;
    }

    /**
     * Move a filled staging directory into place as snapshot of $commit.
     */
    public function promote(Repository $repository, string $stagingDir, string $commit): string
    {
        if (! preg_match('/^[0-9a-f]{7,64}$/i', $commit)) {
            throw new RuntimeException("Invalid commit id [$commit].");
        }

        $target = $this->repositoryRoot($repository).DIRECTORY_SEPARATOR.$commit;

        if (is_dir($target)) {
            // Same commit synced again (e.g. --force): replace atomically enough
            $old = $target.'.old-'.Str::random(6);
            rename($target, $old);
            $this->files->deleteDirectory($old);
        }

        $this->files->ensureDirectoryExists(dirname($target), 0750);
        if (! rename($stagingDir, $target)) {
            throw new RuntimeException("Could not move snapshot into place [$target].");
        }

        return $target;
    }

    /**
     * Delete all snapshots except the current one and the newest $keep - 1 others.
     */
    public function prune(Repository $repository, int $keep): void
    {
        $dirs = collect($this->files->directories($this->repositoryRoot($repository)))
            ->reject(fn (string $dir) => basename($dir) === $repository->current_commit)
            ->sortByDesc(fn (string $dir) => filemtime($dir))
            ->values();

        foreach ($dirs->slice(max(0, $keep - 1)) as $dir) {
            $this->files->deleteDirectory($dir);
        }
    }

    public function deleteAll(Repository $repository): void
    {
        $this->files->deleteDirectory($this->repositoryRoot($repository));
    }

    public function deleteDirectory(string $dir): void
    {
        $this->files->deleteDirectory($dir);
    }

    /**
     * Absolute path of a file or directory in the current snapshot – or null
     * if it does not exist, is hidden, or would escape the snapshot.
     */
    public function resolve(Repository $repository, string $relative): ?string
    {
        $root = $this->path($repository);

        return $root === null ? null : SafePath::resolve($root, $relative);
    }

    /** LinkResolver type constant of a relative path in the current snapshot. */
    public function typeOf(Repository $repository, string $relative): ?string
    {
        $absolute = $this->resolve($repository, $relative);

        return match (true) {
            $absolute === null => null,
            is_dir($absolute) => LinkResolver::DIRECTORY,
            $this->isDocument($absolute) => LinkResolver::DOCUMENT,
            $this->isAsset($absolute) => LinkResolver::ASSET,
            default => null,
        };
    }

    /**
     * Entries of a directory in the current snapshot: folders first, then
     * documents, then assets – each naturally sorted.
     *
     * @return list<array{name: string, path: string, type: string}>
     */
    public function listDirectory(Repository $repository, string $relative): array
    {
        $absolute = $this->resolve($repository, $relative);
        if ($absolute === null || ! is_dir($absolute)) {
            return [];
        }

        $relative = SafePath::normalize($relative);
        $entries = [];
        foreach (scandir($absolute) ?: [] as $name) {
            if ($name[0] === '.') {
                continue;
            }
            $path = ltrim($relative.'/'.$name, '/');
            $type = $this->typeOf($repository, $path);
            if ($type !== null) {
                $entries[] = ['name' => $name, 'path' => $path, 'type' => $type];
            }
        }

        $order = [LinkResolver::DIRECTORY => 0, LinkResolver::DOCUMENT => 1, LinkResolver::ASSET => 2];
        usort($entries, fn ($a, $b) => [$order[$a['type']], mb_strtolower($a['name'])] <=> [$order[$b['type']], mb_strtolower($b['name'])]);

        return $entries;
    }

    public function isDocument(string $path): bool
    {
        return in_array(SafePath::extension($path), config('mdview.document_extensions'), true);
    }

    public function isAsset(string $path): bool
    {
        return array_key_exists(SafePath::extension($path), config('mdview.asset_types'));
    }
}
