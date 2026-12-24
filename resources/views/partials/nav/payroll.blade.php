@if ($shellUser?->can('payroll.view'))
    <div class="nav-group">
        <span class="nav-group__label">حقوق و دستمزد</span>
        <a class="nav-link" title="آمادگی حقوق" href="{{ route('payroll.readiness.index') }}" @if (request()->routeIs('payroll.readiness.*')) aria-current="page" @endif>
            <span class="nav-link__indicator" aria-hidden="true"></span>
            <x-icon name="shield" />
            <span class="nav-link__label">آمادگی حقوق</span>
        </a>
        <a class="nav-link" title="دوره‌های حقوق" href="{{ route('payroll.index') }}" @if (request()->routeIs('payroll.index', 'payroll.runs.*')) aria-current="page" @endif>
            <span class="nav-link__indicator" aria-hidden="true"></span>
            <x-icon name="file" />
            <span class="nav-link__label">دوره‌های حقوق</span>
        </a>
    </div>
@endif
