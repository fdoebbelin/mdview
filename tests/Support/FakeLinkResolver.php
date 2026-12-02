<?php

namespace Tests\Support;

use App\Markdown\Contracts\LinkResolver;
use App\Support\SafePath;

/**
 * In-memory LinkResolver for renderer unit tests.
 */
final class FakeLinkResolver implements LinkResolver
{
    /**
     * @param  list<string>  $files  relative paths of all files in the "repository"
     */
    public function __construct(
        private readonly array $files,
        private readonly string $currentDirectory = '',
    ) {}

    public function currentDirectory(): string
    {
        return $this->currentDirectory;
    }

    public function typeOf(string $path): ?string
    {
        if ($path === '') {
            return self::DIRECTORY;
        }
        if (in_array($path, $this->files, true)) {
            return in_array(SafePath::extension($path), ['md', 'markdown'], true) ? self::DOCUMENT : self::ASSET;
        }
        foreach ($this->files as $file) {
            if (str_starts_with($file, $path.'/')) {
                return self::DIRECTORY;
            }
        }

        return null;
    }

    public function find(string $target): ?string
    {
        $target = SafePath::normalize($target);
        $candidates = SafePath::extension($target) === '' ? [$target.'.md', $target] : [$target];

        foreach ($candidates as $candidate) {
            foreach ([SafePath::join($this->currentDirectory, $candidate), $candidate] as $path) {
                if (in_array($path, $this->files, true)) {
                    return $path;
                }
            }
            foreach ($this->files as $file) {
                if (strcasecmp(basename($file), basename($candidate)) === 0) {
                    return $file;
                }
            }
        }

        return null;
    }

    public function documentUrl(string $path, ?string $fragment = null): string
    {
        return '/r/test/'.str_replace('%2F', '/', rawurlencode($path)).($fragment ? '#'.$fragment : '');
    }

    public function assetUrl(string $path): string
    {
        return '/raw/test/'.str_replace('%2F', '/', rawurlencode($path));
    }
}
