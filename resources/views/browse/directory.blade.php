@extends('layouts.app', ['title' => $path === '' ? $repository->name : basename($path)])

@section('content')
    @include('partials.breadcrumbs')

    @if ($path === '' && $repository->description)
        <p class="lead">{{ $repository->description }}</p>
    @endif

    @if (empty($entries))
        <p class="muted">{{ __('This folder is empty.') }}</p>
    @else
        <ul class="listing">
            @foreach ($entries as $entry)
                <li class="entry entry-{{ $entry['type'] }}">
                    @if ($entry['type'] === 'asset')
                        <a href="{{ route('raw', [$repository, $entry['path']]) }}">{{ $entry['name'] }}</a>
                    @else
                        <a href="{{ route('browse', [$repository, $entry['path']]) }}">
                            {{ $entry['type'] === 'document' ? preg_replace('/\.(md|markdown)$/i', '', $entry['name']) : $entry['name'].'/' }}
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($readme)
        <hr>
        <p class="meta"><a href="{{ route('browse', [$repository, $readmePath]) }}">{{ basename($readmePath) }}</a></p>
        @include('partials.document-body', ['document' => $readme])
    @endif

    @include('browse.footer')
@endsection
