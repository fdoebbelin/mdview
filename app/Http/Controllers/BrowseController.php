<?php

namespace App\Http\Controllers;

use App\Markdown\Contracts\LinkResolver;
use App\Markdown\DocumentService;
use App\Models\Repository;
use App\Support\SafePath;
use App\Sync\SnapshotStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BrowseController extends Controller
{
    public function __construct(
        private readonly SnapshotStore $store,
        private readonly DocumentService $documents,
    ) {}

    public function show(Repository $repository, ?string $path = null): View|RedirectResponse
    {
        Gate::authorize('view', $repository);

        if (! $repository->isSynced()) {
            return view('browse.not-synced', ['repository' => $repository, 'searchRepository' => $repository]);
        }

        $path = SafePath::normalize((string) $path);
        $type = $this->store->typeOf($repository, $path);

        return match ($type) {
            LinkResolver::DIRECTORY => $this->directory($repository, $path),
            LinkResolver::DOCUMENT => view('browse.document', [
                'repository' => $repository,
                'searchRepository' => $repository,
                'path' => $path,
                'document' => $this->documents->render($repository, $path),
            ]),
            LinkResolver::ASSET => redirect()->route('raw', ['repository' => $repository, 'path' => $path]),
            default => abort(404),
        };
    }

    private function directory(Repository $repository, string $path): View
    {
        $entries = $this->store->listDirectory($repository, $path);

        $readme = collect(config('mdview.index_files'))
            ->map(fn (string $name) => ltrim($path.'/'.$name, '/'))
            ->first(fn (string $candidate) => collect($entries)->contains('path', $candidate));

        return view('browse.directory', [
            'repository' => $repository,
            'searchRepository' => $repository,
            'path' => $path,
            'entries' => $entries,
            'readmePath' => $readme,
            'readme' => $readme ? $this->documents->render($repository, $readme) : null,
        ]);
    }
}
