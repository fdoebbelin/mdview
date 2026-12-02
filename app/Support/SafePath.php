<?php

namespace App\Support;

/**
 * Path helpers for everything that maps user input (URLs, links, archive
 * entries) to files below a snapshot root. Keep all path handling here so the
 * security-relevant rules live in exactly one place.
 */
final class SafePath
{
    /**
     * Normalize a relative path: unify separators, drop empty and "." segments,
     * resolve ".." without ever leaving the root. The result has no leading or
     * trailing slash; the root itself is "".
     */
    public static function normalize(string $path): string
    {
        $segments = [];

        foreach (explode('/', str_replace(['\\', "\0"], ['/', ''], $path)) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        return implode('/', $segments);
    }

    /**
     * Join a base directory and a relative link target, then normalize.
     */
    public static function join(string $baseDir, string $relative): string
    {
        return self::normalize($baseDir.'/'.$relative);
    }

    /**
     * Whether any segment is hidden (".git", ".obsidian", ".env", …).
     */
    public static function isHidden(string $path): bool
    {
        foreach (explode('/', self::normalize($path)) as $segment) {
            if ($segment !== '' && $segment[0] === '.') {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve a relative path below $root to an absolute path.
     *
     * Returns null if the target does not exist, is hidden, or – after
     * resolving symlinks – lies outside of $root.
     */
    public static function resolve(string $root, string $relative): ?string
    {
        $root = realpath($root);
        if ($root === false) {
            return null;
        }

        $relative = self::normalize($relative);
        if (self::isHidden($relative)) {
            return null;
        }

        $absolute = realpath($root.($relative === '' ? '' : DIRECTORY_SEPARATOR.$relative));
        if ($absolute === false) {
            return null;
        }

        if ($absolute !== $root && ! str_starts_with($absolute, $root.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $absolute;
    }

    public static function extension(string $path): string
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }

    public static function dirname(string $path): string
    {
        $dir = dirname(self::normalize($path));

        return $dir === '.' ? '' : $dir;
    }
}
