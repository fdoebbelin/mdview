<?php

namespace App\Enums;

enum SourceType: string
{
    /** Bare repository on the same server, read with the git CLI. */
    case Local = 'local';

    /** Any remote Git URL, shallow-cloned with the git CLI. */
    case Git = 'git';

    /** GitHub repository, downloaded as zip via the REST API (no git CLI needed). */
    case GitHub = 'github';

    public function label(): string
    {
        return match ($this) {
            self::Local => __('Local bare repository'),
            self::Git => __('Remote Git URL'),
            self::GitHub => __('GitHub (API download)'),
        };
    }

    /** Whether this source type needs the git binary and proc_open(). */
    public function needsGitBinary(): bool
    {
        return $this !== self::GitHub;
    }

    /**
     * Guess the source type from user input.
     */
    public static function detect(string $source): self
    {
        if (is_dir($source)) {
            return self::Local;
        }

        if (preg_match('~^(https://github\.com/)?[\w.-]+/[\w.-]+?(\.git)?/?$~', $source)) {
            return self::GitHub;
        }

        return self::Git;
    }
}
