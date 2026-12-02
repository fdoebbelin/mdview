{{-- $repository --}}
@if ($repository->last_sync_status)
    <span class="badge badge-{{ $repository->last_sync_status->value }}"
          title="{{ $repository->last_sync_message }}">{{ $repository->last_sync_status->label() }}</span>
@else
    <span class="badge">{{ __('never synced') }}</span>
@endif
