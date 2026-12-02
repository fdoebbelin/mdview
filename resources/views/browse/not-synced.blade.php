@extends('layouts.app', ['title' => $repository->name])

@section('content')
    <h1>{{ $repository->name }}</h1>
    <p class="muted">{{ __('This repository has not been synced yet.') }}</p>
    @if ($repository->last_sync_message)
        <p class="error">{{ $repository->last_sync_message }}</p>
    @endif
    @can('manage', App\Models\Repository::class)
        <p><a class="button" href="{{ route('admin.repositories.show', $repository) }}">{{ __('Manage') }}</a></p>
    @endcan
@endsection
