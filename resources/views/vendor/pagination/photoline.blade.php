@if ($paginator->hasPages())
    <nav class="pl-pagination" role="navigation" aria-label="Pagination Navigation">
        <div class="pl-pagination-info">
            @if ($paginator instanceof \Illuminate\Pagination\LengthAwarePaginator)
                Showing <strong>{{ $paginator->firstItem() }}</strong> to <strong>{{ $paginator->lastItem() }}</strong> of <strong>{{ $paginator->total() }}</strong> results
            @endif
        </div>

        <ul class="pl-pagination-list">
            @if ($paginator->onFirstPage())
                <li class="pl-page-item is-disabled" aria-disabled="true" aria-label="Previous">
                    <span class="pl-page-link" aria-hidden="true">&lsaquo; Prev</span>
                </li>
            @else
                <li class="pl-page-item">
                    <a class="pl-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous">&lsaquo; Prev</a>
                </li>
            @endif

            @if (isset($elements))
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="pl-page-item is-disabled" aria-disabled="true">
                            <span class="pl-page-link">{{ $element }}</span>
                        </li>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li class="pl-page-item is-active" aria-current="page">
                                    <span class="pl-page-link">{{ $page }}</span>
                                </li>
                            @else
                                <li class="pl-page-item">
                                    <a class="pl-page-link" href="{{ $url }}">{{ $page }}</a>
                                </li>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endif

            @if ($paginator->hasMorePages())
                <li class="pl-page-item">
                    <a class="pl-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next">Next &rsaquo;</a>
                </li>
            @else
                <li class="pl-page-item is-disabled" aria-disabled="true" aria-label="Next">
                    <span class="pl-page-link" aria-hidden="true">Next &rsaquo;</span>
                </li>
            @endif
        </ul>
    </nav>
@endif
