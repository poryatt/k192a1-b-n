@if ($shellUser?->can('leave.view'))
    <div class="nav-group">
        <a class="nav-link" title="مرخصی‌ها" href="{{ route('leave.index') }}" @if (request()->routeIs('leave.*')) aria-current="page" @endif>
            <span class="nav-link__indicator" aria-hidden="true"></span>
            <x-icon name="calendar" />
            <span class="nav-link__label">مرخصی‌ها</span>
        </a>
    </div>
@endif
