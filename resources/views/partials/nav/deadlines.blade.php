@if ($shellUser?->can('deadlines.view'))
    <div class="nav-group">
        <a class="nav-link" title="مهلت‌های قانونی" href="{{ route('deadlines.index') }}" @if (request()->routeIs('deadlines.*', 'notifications.*')) aria-current="page" @endif>
            <span class="nav-link__indicator" aria-hidden="true"></span>
            <x-icon name="calendar" />
            <span class="nav-link__label">مهلت‌های قانونی</span>
        </a>
    </div>
@endif
