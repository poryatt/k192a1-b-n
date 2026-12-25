@if ($shellUser?->can('exports.run'))
    <div class="nav-group">
        <a class="nav-link" title="خروجی داده‌ها" href="{{ route('exports.index') }}" @if (request()->routeIs('exports.*')) aria-current="page" @endif>
            <span class="nav-link__indicator" aria-hidden="true"></span>
            <x-icon name="file" />
            <span class="nav-link__label">خروجی داده‌ها</span>
        </a>
    </div>
@endif
