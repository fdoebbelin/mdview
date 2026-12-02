@extends('layouts.app', ['title' => __('Repositories')])

@section('content')
    <div class="title-row">
        <h1>{{ __('Repositories') }}</h1>
        <a class="button" href="{{ route('admin.repositories.create') }}">{{ __('Add repository') }}</a>
    </div>

    <table class="table">
        <thead>
        <tr>
            <th>{{ __('Name') }}</th>
            <th>{{ __('Source') }}</th>
            <th>{{ __('Visibility') }}</th>
            <th>{{ __('Last sync') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($repositories as $repository)
            <tr>
                <td><a href="{{ route('admin.repositories.show', $repository) }}">{{ $repository->name }}</a></td>
                <td><code>{{ $repository->source_type->value }}</code> {{ Str::limit($repository->source, 50) }} <span class="meta">@ {{ $repository->branch }}</span></td>
                <td>{{ $repository->visibility->label() }}</td>
                <td>
                    @include('partials.sync-status')
                    <span class="meta">{{ $repository->synced_at?->diffForHumans() }}</span>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">{{ __('No repositories yet.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
