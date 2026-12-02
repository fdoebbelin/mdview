<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SourceType;
use App\Enums\SyncTrigger;
use App\Http\Controllers\Controller;
use App\Http\Requests\RepositoryRequest;
use App\Jobs\SyncRepositoryJob;
use App\Models\Repository;
use App\Sources\LocalGitSource;
use App\Support\HookScript;
use App\Sync\SnapshotStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RepositoryController extends Controller
{
    public function index(): View
    {
        return view('admin.repositories.index', [
            'repositories' => Repository::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.repositories.form', [
            'repository' => new Repository(['visibility' => 'private', 'branch' => 'main']),
            'suggestedSecret' => Str::random(40),
        ]);
    }

    public function store(RepositoryRequest $request): RedirectResponse
    {
        $repository = Repository::create($request->repositoryData());

        SyncRepositoryJob::dispatchFor($repository, SyncTrigger::Manual);

        return redirect()->route('admin.repositories.show', $repository)
            ->with('status', __('Repository created. The first sync has been started.'));
    }

    public function show(Repository $repository): View
    {
        return view('admin.repositories.show', [
            'repository' => $repository,
            'runs' => $repository->syncRuns()->limit(25)->get(),
            'hookScript' => HookScript::for($repository),
            'isWorkingTree' => $repository->source_type === SourceType::Local && LocalGitSource::isWorkingTree($repository->source),
            'webhookUrl' => route('webhook', $repository),
        ]);
    }

    public function edit(Repository $repository): View
    {
        return view('admin.repositories.form', [
            'repository' => $repository,
            'suggestedSecret' => Str::random(40),
        ]);
    }

    public function update(RepositoryRequest $request, Repository $repository): RedirectResponse
    {
        $repository->fill($request->repositoryData());
        $sourceChanged = $repository->isDirty(['source_type', 'source', 'branch', 'docs_path']);
        $repository->save();

        if ($sourceChanged) {
            SyncRepositoryJob::dispatchFor($repository, SyncTrigger::Manual, force: true);
        }

        return redirect()->route('admin.repositories.show', $repository)
            ->with('status', $sourceChanged ? __('Saved. The source changed, a new sync has been started.') : __('Saved.'));
    }

    public function destroy(Repository $repository, SnapshotStore $store): RedirectResponse
    {
        $store->deleteAll($repository);
        $repository->delete();

        return redirect()->route('admin.repositories.index')->with('status', __('Repository deleted.'));
    }

    public function sync(Request $request, Repository $repository): RedirectResponse
    {
        SyncRepositoryJob::dispatchFor($repository, SyncTrigger::Manual, force: $request->boolean('force'));

        return back()->with('status', __('Sync started. Reload the page in a moment to see the result.'));
    }
}
