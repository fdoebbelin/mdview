{{-- $repository, $path --}}
<nav class="breadcrumbs" aria-label="{{ __('Breadcrumbs') }}">
    <a href="{{ route('home') }}">{{ config('app.name') }}</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('browse', $repository) }}">{{ $repository->name }}</a>
    @php($accumulated = '')
    @foreach (array_filter(explode('/', $path), 'strlen') as $segment)
        @php($accumulated = ltrim($accumulated.'/'.$segment, '/'))
        <span aria-hidden="true">/</span>
        @if ($loop->last)
            <span aria-current="page">{{ preg_replace('/\.(md|markdown)$/i', '', $segment) }}</span>
        @else
            <a href="{{ route('browse', [$repository, $accumulated]) }}">{{ $segment }}</a>
        @endif
    @endforeach
</nav>
