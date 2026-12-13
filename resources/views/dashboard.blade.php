@extends('layouts.app')

@section('title', 'داشبورد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    @php
        $activeEmployees = (int) $employeeCounts->get('active', 0);
        $steps = [
            ['title' => 'ساختار سازمانی', 'hint' => $branchCount.' شعبه · '.$departmentCount.' واحد · '.$positionCount.' عنوان شغلی', 'done' => $branchCount > 0, 'url' => route('organization.index')],
            ['title' => 'پروندهٔ کارمندان', 'hint' => $employeeCounts->sum().' پرونده ثبت شده', 'done' => $employeeCounts->isNotEmpty(), 'url' => route('employees.index')],
            ['title' => 'قرارداد و مزایای تاریخ‌دار', 'hint' => 'گام بعدی — هنوز پیاده نشده', 'done' => false, 'url' => null],
            ['title' => 'بستهٔ قواعد تأییدشده', 'hint' => 'بدون تأیید حسابدار، هیچ محاسبه‌ای مجاز نیست', 'done' => false, 'url' => null],
            ['title' => 'دورهٔ حقوق و تأیید', 'hint' => 'پس از تکمیل قواعد', 'done' => false, 'url' => null],
        ];
        $doneSteps = collect($steps)->where('done', true)->count();
        $progress = (int) round($doneSteps / count($steps) * 100);
    @endphp

    <div class="page-header">
        <div class="page-header__text">
            <h1>داشبورد {{ $company->name }}</h1>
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

    <div class="alert alert--warning" role="status">
        <span class="alert__icon"><x-icon name="clock" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">دورهٔ حقوق تعریف نشده است.</span>
            <span class="alert__body">
                تا وقتی بستهٔ قواعد تأییدشده و دورهٔ باز وجود نداشته باشد، هیچ محاسبه‌ای انجام نمی‌شود.
            </span>
        </span>
    </div>

    <div class="stat-grid">
        <a class="stat-card" href="{{ route('employees.index') }}">
            <span class="stat-card__top">
                <span class="stat-card__label">کارمندان فعال</span>
                <span class="stat-card__icon"><x-icon name="users" :size="18" /></span>
            </span>
            <span class="stat-card__value">{{ $activeEmployees }}</span>
            <span class="stat-card__meta">از {{ $employeeCounts->sum() }} پروندهٔ ثبت‌شده</span>
        </a>
        <div class="stat-card">
            <span class="stat-card__top">
                <span class="stat-card__label">شعبه‌ها</span>
                <span class="stat-card__icon"><x-icon name="building" :size="18" /></span>
            </span>
            <span class="stat-card__value">{{ $branchCount }}</span>
            <span class="stat-card__meta">شعبهٔ ثبت‌شده در این شرکت</span>
        </div>
        <div class="stat-card">
            <span class="stat-card__top">
                <span class="stat-card__label">واحدهای سازمانی</span>
                <span class="stat-card__icon"><x-icon name="briefcase" :size="18" /></span>
            </span>
            <span class="stat-card__value">{{ $departmentCount }}</span>
            <span class="stat-card__meta">واحد فعال</span>
        </div>
        <div class="stat-card">
            <span class="stat-card__top">
                <span class="stat-card__label">عناوین شغلی</span>
                <span class="stat-card__icon"><x-icon name="file" :size="18" /></span>
            </span>
            <span class="stat-card__value">{{ $positionCount }}</span>
            <span class="stat-card__meta">عنوان تعریف‌شده</span>
        </div>
    </div>

    <div class="dashboard-grid">
        <section class="card" aria-labelledby="readiness-title">
            <div class="card__header">
                <h2 class="card__title" id="readiness-title">
                    <x-icon name="check" :size="18" />
                    مسیر آماده‌سازی
                </h2>
                <span class="card__meta">{{ $doneSteps }} از {{ count($steps) }} گام</span>
            </div>
            <div class="card__body">
                <div class="progress-block" style="margin-block-end: var(--space-5);">
                    <div class="progress-block__head">
                        <span>پیشرفت پایهٔ داده</span>
                        <span>{{ $progress }}٪</span>
                    </div>
                    <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                        aria-valuenow="{{ $progress }}" aria-label="پیشرفت آماده‌سازی پایه">
                        <div class="progress__bar" style="inline-size: {{ $progress }}%;"></div>
                    </div>
                </div>

                <ul class="checklist">
                    @foreach ($steps as $index => $step)
                        <li @class(['checklist__item', 'is-done' => $step['done'], 'is-next' => ! $step['done'] && $index === $doneSteps])>
                            <span class="checklist__mark" aria-hidden="true">
                                @if ($step['done'])
                                    <x-icon name="check" :size="14" />
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </span>
                            <span class="checklist__body">
                                <span class="checklist__title">{{ $step['title'] }}</span>
                                <span class="checklist__hint">{{ $step['hint'] }}</span>
                            </span>
                            @if ($step['url'])
                                <a class="text-link checklist__action" href="{{ $step['url'] }}">
                                    مشاهده
                                    <x-icon name="chevron-left" :size="14" />
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="card" aria-labelledby="shortcuts-title">
            <div class="card__header">
                <h2 class="card__title" id="shortcuts-title">
                    <x-icon name="dashboard" :size="18" />
                    دسترسی سریع
                </h2>
            </div>
            <div class="card__body">
                <div class="quick-links">
                    @can('create', App\Models\Employee::class)
                        <a class="quick-link" href="{{ route('employees.create') }}">
                            <x-icon name="plus" :size="18" />
                            <span>ثبت پروندهٔ کارمند</span>
                            <x-icon name="chevron-left" :size="16" />
                        </a>
                    @endcan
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
                    <div class="empty-state" style="margin-block-start: var(--space-5); padding: var(--space-6) var(--space-4);">
                        <span class="empty-state__icon"><x-icon name="users" :size="22" /></span>
                        <h3>هنوز کارمندی ثبت نشده است</h3>
                        <p>ابتدا شعبه و واحد بسازید، سپس اولین پرونده را ثبت کنید.</p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    @if ($recentAudit->isNotEmpty())
        <section class="card" aria-labelledby="activity-title" style="margin-block-start: var(--space-6);">
            <div class="card__header">
                <h2 class="card__title" id="activity-title">
                    <x-icon name="activity" :size="18" />
                    آخرین رویدادهای حساس
                </h2>
                <a class="text-link" href="{{ route('audit.index') }}">
                    همهٔ رویدادها
                    <x-icon name="chevron-left" :size="14" />
                </a>
            </div>
            <ul class="activity" style="padding: var(--space-2) var(--space-6);">
                @foreach ($recentAudit as $log)
                    <li class="activity__item">
                        <span class="activity__dot" aria-hidden="true"></span>
                        <span class="activity__body">
                            <span class="activity__title ltr">{{ $log->action }}</span>
                            <span class="activity__meta">
                                {{ \App\Support\Jalali::dateTime($log->created_at) }}
                                · {{ $log->user_id === auth()->id() ? 'شما' : 'کاربر #'.$log->user_id }}
                            </span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
