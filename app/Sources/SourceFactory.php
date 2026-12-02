<?php

namespace App\Sources;

use App\Enums\SourceType;
use App\Models\Repository;
use App\Sources\Contracts\Source;
use Illuminate\Contracts\Container\Container;

/**
 * Maps a repository's source type to its Source implementation.
 * New source types: add an enum case and a match arm here.
 */
class SourceFactory
{
    public function __construct(private readonly Container $container) {}

    public function for(Repository $repository): Source
    {
        return $this->container->make(match ($repository->source_type) {
            SourceType::Local => LocalGitSource::class,
            SourceType::Git => RemoteGitSource::class,
            SourceType::GitHub => GitHubArchiveSource::class,
        });
    }
}
