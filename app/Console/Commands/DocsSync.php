<?php

namespace App\Console\Commands;

use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Models\Repository;
use App\Sync\RepositorySyncer;
use Illuminate\Console\Command;

class DocsSync extends Command
{
    protected $signature = 'docs:sync
        {repository?* : Slug(s) of the repositories to sync}
        {--all : Sync all repositories}
        {--stale : Only repositories not synced within mdview.stale_after_minutes}
        {--force : Re-extract even if the commit did not change}
        {--trigger=cli : Logged trigger (cli, hook, schedule)}';

    protected $description = 'Sync repositories: fetch the current commit, extract documents, rebuild the index';

    public function handle(RepositorySyncer $syncer): int
    {
        $slugs = $this->argument('repository');
        if ($slugs === [] && ! $this->option('all') && ! $this->option('stale')) {
            $this->error('Name at least one repository, or use --all / --stale.');

            return self::INVALID;
        }

        $trigger = SyncTrigger::tryFrom((string) $this->option('trigger')) ?? SyncTrigger::Cli;

        $query = Repository::query()->orderBy('name');
        if ($slugs !== []) {
            $query->whereIn('slug', $slugs);
        }
        if ($this->option('stale')) {
            $query->stale((int) config('mdview.stale_after_minutes'));
        }

        $repositories = $query->get();
        if ($slugs !== [] && $repositories->count() !== count($slugs)) {
            $missing = array_diff($slugs, $repositories->pluck('slug')->all());
            $this->error('Unknown repository: '.implode(', ', $missing));

            return self::FAILURE;
        }

        $failed = false;
        foreach ($repositories as $repository) {
            $run = $syncer->sync($repository, $trigger, (bool) $this->option('force'));

            $line = sprintf('%-30s %-9s %s', $repository->slug, $run->status->value,
                $run->status === SyncStatus::Failed
                    ? $run->message
                    : trim(substr((string) $run->commit, 0, 8).' '.($run->document_count !== null ? "({$run->document_count} documents)" : '')));

            match ($run->status) {
                SyncStatus::Failed => $this->error($line),
                SyncStatus::Skipped => $this->warn($line),
                default => $this->line($line),
            };

            $failed = $failed || $run->status === SyncStatus::Failed;
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
