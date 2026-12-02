@extends('layouts.app', ['title' => $document->title ?? basename($path)])

@section('main-class', 'page page-document')

@section('content')
    @include('partials.breadcrumbs')

    <div class="document-layout">
        <div class="document-main">
            @include('partials.document-body', ['document' => $document])
        </div>

        @if (count($document->toc) > 1)
            <aside class="toc" aria-label="{{ __('Contents') }}">
                <h2>{{ __('Contents') }}</h2>
                <ul>
                    @foreach ($document->toc as $heading)
                        <li class="toc-level-{{ $heading['level'] }}"><a href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a></li>
                    @endforeach
                </ul>
            </aside>
        @endif
    </div>

    @include('browse.footer')
@endsection
