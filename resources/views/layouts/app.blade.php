<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) && $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/mdview.css') }}?v={{ filemtime(public_path('css/mdview.css')) }}">
    <script>
        try { const t = localStorage.getItem('mdview-theme'); if (t) document.documentElement.dataset.theme = t; } catch (e) {}
    </script>
    @stack('head')
</head>
<body>
<header class="site-header">
    <a class="brand" href="{{ route('home') }}">{{ config('app.name') }}</a>

    <form class="search" action="{{ route('search') }}" method="get" role="search">
        {{-- Scoped only where a controller passes $searchRepository explicitly; a generic
             $repository may be a leaked @foreach variable (e.g. on the home page). --}}
        @isset($searchRepository)
            <input type="hidden" name="repository" value="{{ $searchRepository->slug }}">
        @endisset
        <input type="search" name="q" value="{{ request('q') }}"
               placeholder="{{ isset($searchRepository) ? __('Search in :name', ['name' => $searchRepository->name]) : __('Search') }}"
               aria-label="{{ __('Search') }}">
    </form>

    <nav class="user-nav">
        <button type="button" class="theme-toggle" data-theme-toggle title="{{ __('Toggle dark mode') }}" aria-label="{{ __('Toggle dark mode') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/>
                <path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"/>
            </svg>
        </button>
        @auth
            @can('manage', App\Models\Repository::class)
                <a href="{{ route('admin.repositories.index') }}">{{ __('Admin') }}</a>
            @endcan
            <form action="{{ route('logout') }}" method="post">
                @csrf
                <button type="submit" class="link">{{ __('Log out') }}</button>
            </form>
        @else
            <a href="{{ route('login') }}">{{ __('Log in') }}</a>
        @endauth
    </nav>
</header>

<main class="@yield('main-class', 'page')">
    @if (session('status'))
        <div class="flash" role="status">{{ session('status') }}</div>
    @endif

    @yield('content')
</main>

<script src="{{ asset('js/mdview.js') }}?v={{ filemtime(public_path('js/mdview.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
