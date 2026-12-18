@extends('layouts.app')

@section('title', 'داشبورد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    @php
        $auditMap = require resource_path('views/partials/audit-map.php');
        $auditActions = $auditMap['actions'];
        $auditEntities = $auditMap['entities'];
        $auditFields = $auditMap['fields'];
        $auditSensitive = $auditMap['sensitive'];
    @endphp
    @php
        $activeEmployees = (int) $employeeCounts->get('active', 0);
        $steps = [
            ['title' => 'ساختار سازمانی', 'hint' => $branchCount.' شعبه · '.$departmentCount.' واحد · '.$positionCount.' عنوان شغلی', 'done' => $branchCount > 0, 'url' => route('organization.index')],
            ['title' => 'پروندهٔ کارمندان', 'hint' => $employeeCounts->sum().' پرونده ثبت شده', 'done' => $employeeCounts->isNotEmpty(), 'url' => route('employees.index')],
            ['title' => 'قرارداد و مزایای تاریخ‌دار', 'hint' => 'گام بعدی — هنوز پیاده نشده است', 'done' => false, 'url' => null],
            ['title' => 'بستهٔ قواعد تأییدشده', 'hint' => 'بدون تأیید حسابدار، هیچ محاسبه‌ای مجاز نیست', 'done' => false, 'url' => null],
            ['title' => 'دورهٔ حقوق و تأیید', 'hint' => 'پس از تکمیل قواعد', 'done' => false, 'url' => null],
        ];
        $doneSteps = collect($steps)->where('done', true)->count();
        $progress = (int) round($doneSteps / count($steps) * 100);
        $nextStep = collect($steps)->first(fn ($step) => ! $step['done']);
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
            <a class="btn btn--secondary" href="{{ route('dashboard.progress') }}">
                <x-icon name="activity" :size="18" />
                پیشرفت پروژه
            </a>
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
        <section class="card" aria-labelledby="readiness-title">
            <div class="card__header">
                <h2 class="card__title" id="readiness-title">
                    <x-icon name="check" :size="18" />
                    مسیر آماده‌سازی
                </h2>
                <span class="card__meta"><x-fa-num :value="$doneSteps" /> از <x-fa-num :value="count($steps)" /> گام</span>
            </div>
            <div class="card__body">
                <div class="progress-block progress-block--spaced">
                    <div class="progress-block__head">
                        <span>پیشرفت پایهٔ داده</span>
                        <span><x-fa-num :value="$progress" />٪</span>
                    </div>
                    <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                        aria-valuenow="{{ $progress }}" aria-label="پیشرفت آماده‌سازی پایه">
                        <div class="progress__bar" style="inline-size: {{ $progress }}%;"></div>
                    </div>
                </div>

                <ol class="stepper">
                    @foreach ($steps as $index => $step)
                        <li @class([
                            'stepper__item',
                            'is-done' => $step['done'],
                            'is-current' => ! $step['done'] && $index === $doneSteps,
                        ])>
                            <span class="stepper__mark" aria-hidden="true">
                                @if ($step['done'])
                                    <x-icon name="check" :size="14" />
                                @else
                                    <x-fa-num :value="$index + 1" />
                                @endif
                            </span>
                            <span class="stepper__body">
                                <span class="stepper__title">{{ $step['title'] }}</span>
                                <span class="stepper__hint">{{ $step['hint'] }}</span>
                            </span>
                            @if ($step['url'])
                                <a class="text-link stepper__action" href="{{ $step['url'] }}">
                                    مشاهده
                                    <x-icon name="chevron-left" :size="14" />
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ol>

                @if ($nextStep)
                    <div class="next-step">
                        <span class="next-step__icon" aria-hidden="true"><x-icon name="activity" :size="20" /></span>
                        <span class="next-step__text">
                            <span class="next-step__label">گام بعدی</span>
                            <span class="next-step__title">{{ $nextStep['title'] }}</span>
                            <span class="next-step__hint">{{ $nextStep['hint'] }}</span>
                        </span>
                        @if ($nextStep['url'])
                            <a class="btn btn--secondary btn--sm" href="{{ $nextStep['url'] }}">
                                مشاهده
                                <x-icon name="chevron-left" :size="14" />
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </section>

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
                    <a class="quick-link" href="{{ route('dashboard.progress') }}">
                        <x-icon name="activity" :size="18" />
                        <span>پیشرفت پروژه</span>
                        <x-icon name="chevron-left" :size="16" />
                    </a>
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
