<?php

namespace App\Providers;

use App\Markdown\MarkdownRenderer;
use App\Sync\SnapshotStore;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SnapshotStore::class);
        $this->app->singleton(MarkdownRenderer::class);
    }

    public function boot(): void
    {
        //
    }
}
