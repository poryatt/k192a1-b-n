@if ($shellUser?->can('payslips.view'))
    <div class="nav-group">
        <a class="nav-link" title="فیش‌های حقوق" href="{{ route('payslips.index') }}" @if (request()->routeIs('payslips.*')) aria-current="page" @endif>
            <span class="nav-link__indicator" aria-hidden="true"></span>
            <x-icon name="file" />
            <span class="nav-link__label">فیش‌های حقوق</span>
        </a>
    </div>
@endif
