@if ($shellUser?->can('payroll.view'))
    <div class="nav-group">
        <span class="nav-group__label">حقوق و دستمزد</span>
        <a class="nav-link" title="آمادگی حقوق" href="{{ route('payroll.readiness.index') }}" @if (request()->routeIs('payroll.readiness.*')) aria-current="page" @endif>
            <span class="nav-link__indicator" aria-hidden="true"></span>
            <x-icon name="shield" />
            <span class="nav-link__label">آمادگی حقوق</span>
        </a>
    </div>
@endif
