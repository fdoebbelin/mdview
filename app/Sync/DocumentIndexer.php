<?php

namespace App\Sync;

use App\Models\Document;
use App\Models\Repository;
use App\Support\FrontMatter;
use App\Support\SafePath;
use FilesystemIterator;
use Illuminate\Support\Facades\DB;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Rebuilds the documents table for one repository from a snapshot directory.
 */
class DocumentIndexer
{
    public function __construct(private readonly SnapshotStore $store) {}

    /**
     * @return int number of Markdown documents
     */
    public function reindex(Repository $repository, string $snapshotDir): int
    {
        $rows = [];
        $now = now();
        $root = realpath($snapshotDir);

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($files as $file) {
            if (! $file->isFile() || $file->isLink()) {
                continue;
            }

            $path = SafePath::normalize(substr($file->getPathname(), strlen($root) + 1));
            if (SafePath::isHidden($path)) {
                continue;
            }

            $row = [
                'repository_id' => $repository->getKey(),
                'path' => $path,
                'size' => $file->getSize(),
                'title' => null,
                'body' => null,
                'front_matter' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($this->store->isDocument($path)) {
                [$frontMatter, $body] = FrontMatter::split((string) file_get_contents($file->getPathname()));
                $row['kind'] = Document::KIND_DOCUMENT;
                $row['name'] = mb_strtolower(pathinfo($path, PATHINFO_FILENAME));
                $row['title'] = mb_substr(FrontMatter::title($frontMatter, $body) ?? pathinfo($path, PATHINFO_FILENAME), 0, 255);
                $row['body'] = $body;
                $row['front_matter'] = $frontMatter === [] ? null : json_encode($frontMatter, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            } elseif ($this->store->isAsset($path)) {
                $row['kind'] = Document::KIND_ASSET;
                $row['name'] = mb_strtolower(basename($path));
            } else {
                continue;
            }

            $rows[] = $row;
        }

        DB::transaction(function () use ($repository, $rows) {
            $repository->documents()->delete();
            foreach (array_chunk($rows, 200) as $chunk) {
                Document::insert($chunk);
            }
        });

        return count(array_filter($rows, fn ($row) => $row['kind'] === Document::KIND_DOCUMENT));
    }
}
