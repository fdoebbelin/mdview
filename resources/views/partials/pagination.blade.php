{{-- Minimal previous/next pagination (no Tailwind/Bootstrap needed). $paginator --}}
@if ($paginator->hasPages())
    <nav class="pagination" aria-label="{{ __('Pagination') }}">
        @if ($paginator->onFirstPage())
            <span class="muted">« {{ __('Previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">« {{ __('Previous') }}</a>
        @endif

        <span class="meta">{{ __('Page :page of :pages', ['page' => $paginator->currentPage(), 'pages' => $paginator->lastPage()]) }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Next') }} »</a>
        @else
            <span class="muted">{{ __('Next') }} »</span>
        @endif
    </nav>
@endif
