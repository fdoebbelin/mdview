<?php

namespace App\Console\Commands;

use App\Enums\SourceType;
use App\Enums\Visibility;
use App\Models\Repository;
use App\Sources\LocalGitSource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class DocsAdd extends Command
{
    protected $signature = 'docs:add
        {name : Display name}
        {source : Bare repo path, Git URL, or GitHub owner/repo}
        {--type= : local, git or github (detected if omitted)}
        {--slug= : URL slug (default: from the name)}
        {--branch=main : Branch to show}
        {--path= : Only show this sub folder of the repository}
        {--public : Readable without login}
        {--token= : Access token for private GitHub/https repositories}
        {--webhook-secret= : Enable the webhook with this secret}
        {--sync : Sync right away}';

    protected $description = 'Register a repository';

    public function handle(): int
    {
        $type = $this->option('type')
            ? SourceType::tryFrom($this->option('type'))
            : SourceType::detect($this->argument('source'));

        if ($type === null) {
            $this->error('Unknown --type. Use local, git or github.');

            return self::INVALID;
        }

        $source = $type === SourceType::Local ? (realpath($this->argument('source')) ?: $this->argument('source')) : $this->argument('source');

        $data = [
            'name' => $this->argument('name'),
            'slug' => $this->option('slug') ?: Str::slug($this->argument('name')),
            'source_type' => $type,
            'source' => $source,
            'branch' => $this->option('branch'),
            'docs_path' => trim((string) $this->option('path'), '/'),
            'visibility' => $this->option('public') ? Visibility::Public : Visibility::Private,
            'access_token' => $this->option('token'),
            'webhook_secret' => $this->option('webhook-secret'),
        ];

        $validator = Validator::make($data, [
            'slug' => ['required', 'alpha_dash', 'unique:repositories,slug'],
            'branch' => ['required', 'regex:~^[\w./-]+$~', 'not_regex:~(^-|\.\.)~'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $repository = Repository::create($data);
        $this->info("Added [{$repository->slug}] ({$type->value}: {$source}).");

        if ($type === SourceType::Local && LocalGitSource::isWorkingTree($source)) {
            $this->line("Working directory: only committed changes are shown. Sync after committing with:  php artisan docs:sync {$repository->slug}");
        } elseif ($type === SourceType::Local) {
            $this->line("Install the post-receive hook with:  php artisan docs:hook {$repository->slug} --install");
        }

        if ($this->option('sync')) {
            return $this->call('docs:sync', ['repository' => [$repository->slug]]);
        }

        return self::SUCCESS;
    }
}
