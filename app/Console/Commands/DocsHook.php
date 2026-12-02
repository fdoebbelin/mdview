<?php

namespace App\Console\Commands;

use App\Enums\SourceType;
use App\Models\Repository;
use App\Support\HookScript;
use Illuminate\Console\Command;

class DocsHook extends Command
{
    protected $signature = 'docs:hook
        {repository : Slug of a repository with source type "local"}
        {--install : Write the hook into the bare repository (hooks/post-receive)}
        {--php= : PHP CLI binary to use in the hook (default: the current one)}';

    protected $description = 'Print or install the post-receive hook that syncs mdview after every push';

    public function handle(): int
    {
        $repository = Repository::where('slug', $this->argument('repository'))->first();
        if ($repository === null) {
            $this->error('Unknown repository.');

            return self::FAILURE;
        }

        $script = HookScript::for($repository, $this->option('php') ?: null);

        if (! $this->option('install')) {
            $this->line($script);

            return self::SUCCESS;
        }

        if ($repository->source_type !== SourceType::Local) {
            $this->error('--install only works for repositories of type "local".');

            return self::FAILURE;
        }

        $base = rtrim($repository->source, '/');
        $hooksDir = is_dir($base.'/.git') ? $base.'/.git/hooks' : $base.'/hooks';
        if (! is_dir($hooksDir) && ! mkdir($hooksDir, 0755, true)) {
            $this->error("Cannot create $hooksDir.");

            return self::FAILURE;
        }

        $target = $hooksDir.'/post-receive';
        if (file_exists($target) && ! str_contains((string) file_get_contents($target), 'mdview post-receive hook')
            && ! $this->confirm("$target exists and was not written by mdview. Overwrite?")) {
            return self::FAILURE;
        }

        file_put_contents($target, $script);
        chmod($target, 0755);
        $this->info("Hook installed: $target");

        return self::SUCCESS;
    }
}
