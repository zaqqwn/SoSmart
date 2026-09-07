{{--
    Page links for any paginated result.

    Expects: $paginator - what ->paginate() returned.

    Written by hand rather than using {{ $paginator->links() }}, because
    Laravel's built-in pagination views are marked up with Tailwind classes,
    and this project uses plain CSS. Same paginator object, our own markup.

    Every page number is listed. That is fine for a campus marketplace; a site
    with hundreds of pages would need a window around the current page.
--}}
@if ($paginator->hasPages())
<nav class="pagination" aria-label="Pagination">

    {{-- --- PREVIOUS --- --}}
    @if ($paginator->onFirstPage())
        <span class="page-link is-disabled">Previous</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" class="page-link" rel="prev">Previous</a>
    @endif

    {{-- --- NUMBERED PAGES --- --}}
    @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
        @if ($page == $paginator->currentPage())
            <span class="page-link is-current" aria-current="page">{{ $page }}</span>
        @else
            <a href="{{ $url }}" class="page-link">{{ $page }}</a>
        @endif
    @endforeach

    {{-- --- NEXT --- --}}
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" class="page-link" rel="next">Next</a>
    @else
        <span class="page-link is-disabled">Next</span>
    @endif

</nav>
@endif
