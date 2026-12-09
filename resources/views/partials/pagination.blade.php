@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pages">
        @if (! $paginator->onFirstPage()) <a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Prev</a> @endif
        @foreach (range(1, $paginator->lastPage()) as $page)
            @if ($page === $paginator->currentPage())
                <span class="is-current" aria-current="page">{{ $page }}</span>
            @else
                <a href="{{ $paginator->url($page) }}">{{ $page }}</a>
            @endif
        @endforeach
        @if ($paginator->hasMorePages()) <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next ›</a> @endif
    </nav>
@endif
