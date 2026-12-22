@extends('layouts.app')

@section('title', 'داشبورد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    @php
        $auditMap = \App\Support\Audit\AuditMap::all();
        $auditActions = $auditMap['actions'];
        $auditEntities = $auditMap['entities'];
        $auditFields = $auditMap['fields'];
        $auditSensitive = $auditMap['sensitive'];
        $activeEmployees = (int) $employeeCounts->get('active', 0);
    @endphp

    <div class="page-header page-header--glow">
        <x-ambient-glow />
        <div class="page-header__text">
            <h1>داشبورد</h1>
            <p class="page-context">
                <span class="page-context__item">
                    <x-icon name="building" :size="14" />
                    {{ $company->name }}
                </span>
                <span class="page-context__item">
                    <x-icon name="calendar" :size="14" />
                    دورهٔ حقوق: تعریف‌نشده
                </span>
            </p>
            <p class="page-header__description">
                وضعیت پایهٔ سازمان و افراد. محاسبهٔ حقوق در این نسخه وجود ندارد.
            </p>
        </div>
        <div class="page-header__actions">
            @if (auth()->user()->can('organization.view'))
                <a class="btn btn--secondary" href="{{ route('organization.index') }}">
                    <x-icon name="building" :size="18" />
                    سازمان
                </a>
            @endif
            @can('create', App\Models\Employee::class)
                <a class="btn btn--primary" href="{{ route('employees.create') }}">
                    <x-icon name="plus" :size="18" />
                    افزودن کارمند
                </a>
            @endcan
        </div>
    </div>

    <div class="metric-band" role="group" aria-label="شمارش پایهٔ سازمان">
        <div class="metric">
            <span class="metric__icon" aria-hidden="true"><x-icon name="users" :size="22" /></span>
            <span class="metric__body">
                <span class="metric__value"><x-fa-num :value="$activeEmployees" /></span>
                <span class="metric__label">کارمندان فعال</span>
                <span class="metric__meta">از <x-fa-num :value="$employeeCounts->sum()" /> پروندهٔ ثبت‌شده</span>
            </span>
        </div>
        <div class="metric">
            <span class="metric__icon" aria-hidden="true"><x-icon name="building" :size="22" /></span>
            <span class="metric__body">
                <span class="metric__value"><x-fa-num :value="$branchCount" /></span>
                <span class="metric__label">شعبه‌ها</span>
                <span class="metric__meta">شعبهٔ ثبت‌شده در این شرکت</span>
            </span>
        </div>
        <div class="metric">
            <span class="metric__icon" aria-hidden="true"><x-icon name="dashboard" :size="22" /></span>
            <span class="metric__body">
                <span class="metric__value"><x-fa-num :value="$departmentCount" /></span>
                <span class="metric__label">واحدهای سازمانی</span>
                <span class="metric__meta">واحد ثبت‌شده</span>
            </span>
        </div>
        <div class="metric">
            <span class="metric__icon" aria-hidden="true"><x-icon name="briefcase" :size="22" /></span>
            <span class="metric__body">
                <span class="metric__value"><x-fa-num :value="$positionCount" /></span>
                <span class="metric__label">عناوین شغلی</span>
                <span class="metric__meta">عنوان تعریف‌شده</span>
            </span>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="dashboard-main dashboard-side">
            @php $dashboardSections = glob(resource_path('views/dashboard/sections/*.blade.php')) ?: []; sort($dashboardSections, SORT_STRING); @endphp
            @foreach ($dashboardSections as $dashboardSection)
                @include('dashboard.sections.'.basename($dashboardSection, '.blade.php'))
            @endforeach
        </div>

        <div class="dashboard-side">
        <section class="card" aria-labelledby="shortcuts-title">
            <div class="card__header">
                <h2 class="card__title" id="shortcuts-title">
                    <x-icon name="dashboard" :size="18" />
                    دسترسی سریع
                </h2>
            </div>
            <div class="card__body">
                <div class="quick-links quick-links--tiles">
                    @can('viewAny', App\Models\Employee::class)
                        <a class="quick-link" href="{{ route('employees.index') }}">
                            <x-icon name="search" :size="18" />
                            <span>جست‌وجوی کارمندان</span>
                            <x-icon name="chevron-left" :size="16" />
                        </a>
                    @endcan
                    @if (auth()->user()->can('organization.view'))
                        <a class="quick-link" href="{{ route('organization.index') }}">
                            <x-icon name="building" :size="18" />
                            <span>مدیریت شعبه و واحد</span>
                            <x-icon name="chevron-left" :size="16" />
                        </a>
                    @endif
                    @if (auth()->user()->can('company.manage'))
                        <a class="quick-link" href="{{ route('settings.company.edit') }}">
                            <x-icon name="settings" :size="18" />
                            <span>شناسه‌های قانونی شرکت</span>
                            <x-icon name="chevron-left" :size="16" />
                        </a>
                    @endif
                </div>

                @if ($employeeCounts->isEmpty())
                    <div class="empty-state empty-state--inset">
                        <span class="empty-state__icon"><x-icon name="users" :size="22" /></span>
                        <h3>هنوز کارمندی ثبت نشده است</h3>
                        <p>ابتدا شعبه و واحد بسازید، سپس اولین پرونده را ثبت کنید.</p>
                        @can('create', App\Models\Employee::class)
                            <div class="empty-state__actions">
                                <a class="btn btn--secondary" href="{{ route('employees.create') }}">
                                    <x-icon name="plus" :size="16" />
                                    افزودن اولین کارمند
                                </a>
                            </div>
                        @endcan
                    </div>
                @endif
            </div>
        </section>

        <section class="card" aria-labelledby="activity-title">
        <div class="card__header">
            <h2 class="card__title" id="activity-title">
                <x-icon name="activity" :size="18" />
                آخرین رویدادهای حساس
            </h2>
            @if (auth()->user()->can('audit.view'))
                <a class="text-link" href="{{ route('audit.index') }}">
                    همهٔ رویدادها
                    <x-icon name="chevron-left" :size="14" />
                </a>
            @endif
        </div>
        @if ($recentAudit->isNotEmpty())
            <ul class="activity activity--inset">
                @foreach ($recentAudit as $log)
                    <li class="activity__item">
                        <span class="activity__dot" aria-hidden="true"></span>
                        <span class="activity__body">
                            <span class="activity__title">
                                <x-audit-action :action="$log->action" :label="$auditActions[$log->action] ?? null" />
                            </span>
                            <span class="activity__meta">
                                <time datetime="{{ $log->created_at->toIso8601String() }}">
                                    <x-fa-num :value="\App\Support\Jalali::dateTime($log->created_at)" />
                                </time>
                                · {{ $log->user_id === auth()->id() ? 'شما' : 'کاربر #'.($log->user_id ?? '—') }}
                            </span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="empty-state empty-state--flush">
                <span class="empty-state__icon"><x-icon name="activity" :size="22" /></span>
                <h3>رویدادی ثبت نشده است</h3>
                <p>با ایجاد یا ویرایش پرونده، رویدادها به‌صورت خودکار ثبت می‌شوند.</p>
            </div>
        @endif
        </section>
        </div>
    </div>
@endsection
