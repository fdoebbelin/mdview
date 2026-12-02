<?php

namespace App\Markdown\Contracts;

/**
 * Everything the Markdown extension needs to know about the document's
 * surroundings. Keeps the rendering code free of Laravel, the database and
 * the file system – and therefore easy to test.
 *
 * All paths are relative to the snapshot root, normalized, without leading slash.
 */
interface LinkResolver
{
    public const DIRECTORY = 'directory';

    public const DOCUMENT = 'document';

    public const ASSET = 'asset';

    /** Directory of the document being rendered ("" = root). */
    public function currentDirectory(): string;

    /** One of the type constants, or null if the path does not exist. */
    public function typeOf(string $path): ?string;

    /**
     * Resolve an Obsidian-style link target ("Note", "Folder/Note",
     * "image.png") to a path – same rules as Obsidian: exact path relative to
     * the current folder or the root first, then the file name anywhere in
     * the repository (closest folder wins). Documents may omit ".md".
     */
    public function find(string $target): ?string;

    public function documentUrl(string $path, ?string $fragment = null): string;

    public function assetUrl(string $path): string;
}
