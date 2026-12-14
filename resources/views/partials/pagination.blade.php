@if ($paginator->hasPages())
    <nav class="pagination-bar" aria-label="صفحه‌بندی">
        <span class="pagination-bar__summary">
            صفحهٔ <x-fa-num :value="$paginator->currentPage()" /> از <x-fa-num :value="$paginator->lastPage()" />
            — <x-fa-num :value="$paginator->total()" /> مورد
        </span>
        <span class="pagination-bar__links">
            @if ($paginator->onFirstPage())
                <span class="btn btn--secondary btn--sm is-disabled" aria-disabled="true">قبلی</span>
            @else
                <a class="btn btn--secondary btn--sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">قبلی</a>
            @endif

            <span class="pagination-current" aria-current="page"><x-fa-num :value="$paginator->currentPage()" /></span>

            @if ($paginator->hasMorePages())
                <a class="btn btn--secondary btn--sm" href="{{ $paginator->nextPageUrl() }}" rel="next">بعدی</a>
            @else
                <span class="btn btn--secondary btn--sm is-disabled" aria-disabled="true">بعدی</span>
            @endif
        </span>
    </nav>
@endif
