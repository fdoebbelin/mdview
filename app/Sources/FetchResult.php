<?php

namespace App\Sources;

final readonly class FetchResult
{
    /**
     * @param  string  $archivePath  zip file with the repository content
     * @param  string  $commit  full commit id the archive was created from
     * @param  bool  $stripTopLevel  true if all entries sit below one top-level folder (GitHub zipballs)
     */
    public function __construct(
        public string $archivePath,
        public string $commit,
        public bool $stripTopLevel = false,
    ) {}
}
