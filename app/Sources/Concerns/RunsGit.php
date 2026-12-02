<?php

namespace App\Sources\Concerns;

use App\Sources\SourceException;
use Illuminate\Support\Facades\Process;

/**
 * Runs the git CLI without a shell (arguments are passed as array).
 */
trait RunsGit
{
    /**
     * @param  list<string>  $arguments
     */
    protected function git(array $arguments, ?string $cwd = null): string
    {
        $result = Process::path($cwd ?? sys_get_temp_dir())
            ->timeout((int) config('mdview.process_timeout'))
            ->env(['GIT_TERMINAL_PROMPT' => '0', 'LC_ALL' => 'C'])
            ->run([config('mdview.git_binary'), ...$arguments]);

        if ($result->failed()) {
            $error = trim($result->errorOutput()) ?: trim($result->output());
            $command = collect($arguments)->first(fn (string $arg) => ! str_starts_with($arg, '-'));
            throw new SourceException("git {$command} failed: ".$this->redact($error));
        }

        return trim($result->output());
    }

    /** Remove credentials from URLs before they end up in logs. */
    protected function redact(string $text): string
    {
        return preg_replace('~(https?://)[^/@\s]+@~', '$1***@', $text) ?? $text;
    }

    protected function assertCommit(string $commit): string
    {
        if (! preg_match('/^[0-9a-f]{40}([0-9a-f]{24})?$/', $commit)) {
            throw new SourceException("Unexpected commit id [$commit].");
        }

        return $commit;
    }
}
