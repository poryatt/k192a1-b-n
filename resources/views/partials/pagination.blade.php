@if ($paginator->hasPages())
    <nav class="pagination-bar" aria-label="صفحه‌بندی">
        <span class="pagination-bar__summary">
            صفحهٔ {{ $paginator->currentPage() }} از {{ $paginator->lastPage() }}
            — {{ $paginator->total() }} مورد
        </span>
        <span class="pagination-bar__links">
            @if ($paginator->onFirstPage())
                <span class="btn btn--secondary btn--sm is-disabled" aria-disabled="true">قبلی</span>
            @else
                <a class="btn btn--secondary btn--sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">قبلی</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="btn btn--secondary btn--sm" href="{{ $paginator->nextPageUrl() }}" rel="next">بعدی</a>
            @else
                <span class="btn btn--secondary btn--sm is-disabled" aria-disabled="true">بعدی</span>
            @endif
        </span>
    </nav>
@endif
