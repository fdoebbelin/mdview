@extends('layouts.app', ['title' => $repository->name])

@section('content')
    <div class="title-row">
        <h1>{{ $repository->name }}</h1>
        <div class="actions">
            <a class="button secondary" href="{{ route('browse', $repository) }}">{{ __('Open') }}</a>
            <a class="button secondary" href="{{ route('admin.repositories.edit', $repository) }}">{{ __('Edit') }}</a>
            <form method="post" action="{{ route('admin.repositories.sync', $repository) }}">
                @csrf
                <button type="submit">{{ __('Sync now') }}</button>
            </form>
            <form method="post" action="{{ route('admin.repositories.sync', $repository) }}">
                @csrf <input type="hidden" name="force" value="1">
                <button type="submit" class="secondary" title="{{ __('Re-extract even if the commit did not change') }}">{{ __('Force') }}</button>
            </form>
        </div>
    </div>

    <dl class="facts">
        <dt>{{ __('Source') }}</dt><dd><code>{{ $repository->source_type->value }}</code> {{ $repository->source }}</dd>
        <dt>{{ __('Branch') }}</dt><dd>{{ $repository->branch }}{{ $repository->docs_path ? ' · /'.$repository->docs_path : '' }}</dd>
        <dt>{{ __('Visibility') }}</dt><dd>{{ $repository->visibility->label() }}</dd>
        <dt>{{ __('Current commit') }}</dt><dd><code>{{ $repository->current_commit ?? '–' }}</code></dd>
        <dt>{{ __('Status') }}</dt><dd>@include('partials.sync-status') {{ $repository->last_sync_message }}</dd>
    </dl>

    <h2>{{ __('Keeping it up to date') }}</h2>
    @if ($isWorkingTree)
        <p>{{ __('This is a working directory, not a bare repository, so a post-receive hook never runs here. Only committed changes are shown; sync after committing:') }}</p>
        <pre><code>php artisan docs:sync {{ $repository->slug }}</code></pre>
    @elseif ($repository->source_type === App\Enums\SourceType::Local)
        <p>{{ __('Install this post-receive hook in the bare repository (or run :command on the server):', ['command' => 'php artisan docs:hook '.$repository->slug.' --install']) }}</p>
        <pre><code>{{ $hookScript }}</code></pre>
    @endif
    @if ($repository->webhook_secret)
        <p>{{ __('Webhook URL (GitHub: content type application/json, the secret from the settings):') }}</p>
        <pre><code>{{ $webhookUrl }}</code></pre>
    @else
        <p class="muted">{{ __('Webhook disabled – set a webhook secret to enable it.') }}</p>
    @endif
    <p class="muted">{{ __('Additionally the scheduler re-syncs repositories that have not been synced for :minutes minutes.', ['minutes' => config('mdview.stale_after_minutes')]) }}</p>

    <h2>{{ __('Sync log') }}</h2>
    <table class="table">
        <thead>
        <tr><th>{{ __('Started') }}</th><th>{{ __('Trigger') }}</th><th>{{ __('Status') }}</th><th>{{ __('Commit') }}</th><th>{{ __('Documents') }}</th><th>{{ __('Duration') }}</th><th>{{ __('Message') }}</th></tr>
        </thead>
        <tbody>
        @forelse ($runs as $run)
            <tr>
                <td>{{ $run->started_at->format('Y-m-d H:i:s') }}</td>
                <td>{{ $run->trigger->value }}</td>
                <td><span class="badge badge-{{ $run->status->value }}">{{ $run->status->label() }}</span></td>
                <td><code>{{ $run->commit ? substr($run->commit, 0, 8) : '' }}</code></td>
                <td>{{ $run->document_count }}</td>
                <td>{{ $run->durationInSeconds() !== null ? $run->durationInSeconds().' s' : '' }}</td>
                <td class="message">{{ $run->message }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">{{ __('No sync yet.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
