<?php

namespace App\Sync;

use App\Support\SafePath;
use RuntimeException;
use ZipArchive;

/**
 * Extracts the relevant files of a repository zip archive.
 *
 * Entries are copied one by one instead of ZipArchive::extractTo(), so that
 *  - only documents and whitelisted assets end up on disk,
 *  - hidden files/folders (.git, .obsidian, …) are skipped,
 *  - no path can escape the target directory (zip slip),
 *  - symlinks are never created,
 *  - size limits protect against zip bombs,
 *  - only the configured docs sub folder is kept (and becomes the root).
 */
class ArchiveExtractor
{
    public function __construct(private readonly SnapshotStore $store) {}

    /**
     * @return int number of extracted files
     */
    public function extract(string $zipFile, string $targetDir, string $docsPath = '', bool $stripTopLevel = false): int
    {
        $zip = new ZipArchive;
        if (($code = $zip->open($zipFile, ZipArchive::RDONLY)) !== true) {
            throw new RuntimeException("Cannot open archive (ZipArchive error $code).");
        }

        $docsPath = SafePath::normalize($docsPath);
        $maxFile = (int) config('mdview.max_file_bytes');
        $maxTotal = (int) config('mdview.max_extracted_bytes');
        $total = 0;
        $count = 0;

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false || str_ends_with($stat['name'], '/')) {
                    continue; // directories are created on demand
                }

                $path = SafePath::normalize($stat['name']);
                if ($stripTopLevel) {
                    $path = str_contains($path, '/') ? substr($path, strpos($path, '/') + 1) : '';
                }
                if ($docsPath !== '') {
                    if (! str_starts_with($path, $docsPath.'/')) {
                        continue;
                    }
                    $path = substr($path, strlen($docsPath) + 1);
                }

                if ($path === '' || SafePath::isHidden($path)
                    || (! $this->store->isDocument($path) && ! $this->store->isAsset($path))) {
                    continue;
                }

                if ($stat['size'] > $maxFile) {
                    continue; // silently skip huge files
                }
                $total += $stat['size'];
                if ($total > $maxTotal) {
                    throw new RuntimeException('Archive exceeds mdview.max_extracted_bytes.');
                }

                $this->copyEntry($zip, $i, $targetDir.DIRECTORY_SEPARATOR.$path, $maxFile);
                $count++;
            }
        } finally {
            $zip->close();
        }

        return $count;
    }

    private function copyEntry(ZipArchive $zip, int $index, string $target, int $maxBytes): void
    {
        if (! is_dir(dirname($target)) && ! mkdir(dirname($target), 0750, true) && ! is_dir(dirname($target))) {
            throw new RuntimeException('Cannot create directory for '.$target);
        }

        $in = $zip->getStream($zip->getNameIndex($index));
        $out = fopen($target, 'wb');
        if ($in === false || $out === false) {
            throw new RuntimeException('Cannot extract '.$zip->getNameIndex($index));
        }

        // The declared size may lie – enforce the limit while copying.
        $copied = stream_copy_to_stream($in, $out, $maxBytes + 1);
        fclose($in);
        fclose($out);

        if ($copied === false || $copied > $maxBytes) {
            @unlink($target);
        }
    }
}
