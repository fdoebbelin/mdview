<footer class="doc-footer meta">
    {{ $repository->name }} · {{ $repository->branch }}@<code>{{ $repository->shortCommit() }}</code>
    @if ($repository->synced_at)
        · {{ __('synced :time', ['time' => $repository->synced_at->diffForHumans()]) }}
    @endif
    @can('manage', App\Models\Repository::class)
        · <a href="{{ route('admin.repositories.show', $repository) }}">{{ __('Manage') }}</a>
    @endcan
</footer>
