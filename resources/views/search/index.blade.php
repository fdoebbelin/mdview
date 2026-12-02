@extends('layouts.app', ['title' => __('Search')])

@section('content')
    <h1>{{ __('Search') }}</h1>

    <form class="search-form" action="{{ route('search') }}" method="get">
        <input type="search" name="q" value="{{ $term }}" minlength="2" required autofocus aria-label="{{ __('Search term') }}">
        <select name="repository" aria-label="{{ __('Repository') }}">
            <option value="">{{ __('All repositories') }}</option>
            @foreach ($repositories as $option)
                <option value="{{ $option->slug }}" @selected(request('repository') === $option->slug)>{{ $option->name }}</option>
            @endforeach
        </select>
        <button type="submit">{{ __('Search') }}</button>
    </form>

    @if ($results !== null)
        <p class="meta">{{ trans_choice(':count hit|:count hits', $results->total()) }}</p>
        <ol class="results">
            @foreach ($results as $hit)
                <li>
                    <a href="{{ route('browse', [$hit->repository, $hit->path]) }}">{{ $hit->title }}</a>
                    <span class="meta">{{ $hit->repository->name }} · {{ $hit->path }}</span>
                    @if ($hit->excerpt)
                        <p>{{ $hit->excerpt }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
        {{ $results->links('partials.pagination') }}
    @endif
@endsection
