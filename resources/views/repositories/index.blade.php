@extends('layouts.app')

@section('content')
    <h1>{{ __('Documentation') }}</h1>

    @if ($repositories->isEmpty())
        <p class="muted">
            {{ __('No repositories yet.') }}
            @guest
                {{ __('Private repositories are only listed after logging in.') }}
            @endguest
        </p>
    @else
        <ul class="cards">
            @foreach ($repositories as $repository)
                <li class="card">
                    <h2><a href="{{ route('browse', $repository) }}">{{ $repository->name }}</a></h2>
                    @if ($repository->description)
                        <p>{{ $repository->description }}</p>
                    @endif
                    <p class="meta">
                        @unless ($repository->isPublic())
                            <span class="badge">🔒 {{ __('private') }}</span>
                        @endunless
                        {{ trans_choice(':count document|:count documents', $repository->documents_count) }}
                        @if ($repository->synced_at)
                            · {{ __('synced :time', ['time' => $repository->synced_at->diffForHumans()]) }}
                        @endif
                    </p>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
