@extends('layouts.app')

@section('title', $employee->full_name.' — کابین')

@section('content')
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('employees.index') }}">کارمندان</a>
        <x-icon name="chevron-left" :size="14" />
        <span aria-current="page">{{ $employee->full_name }}</span>
    </nav>

    <section class="card" aria-labelledby="profile-title" style="margin-block-end: var(--space-6);">
        <div class="profile-head">
            <span class="profile-head__avatar" aria-hidden="true">{{ mb_substr($employee->full_name, 0, 1) }}</span>
            <div class="profile-head__text">
                <h1 class="profile-head__name" id="profile-title">{{ $employee->full_name }}</h1>
                <div class="profile-head__meta">
                    <x-status-badge :status="$employee->status" />
                    <span>شمارهٔ کارمندی: <span class="ltr">{{ $employee->employee_no }}</span></span>
                    <span>{{ $employee->department?->name ?? 'بدون واحد' }}</span>
                </div>
            </div>
            <div class="profile-head__actions">
                @can('update', $employee)
                    <a class="btn btn--secondary" href="{{ route('employees.edit', $employee) }}">
                        <x-icon name="settings" :size="16" />
                        ویرایش پرونده
                    </a>
                @endcan
            </div>
        </div>
    </section>

    <div class="dashboard-grid">
        <section class="card" aria-labelledby="identity-title">
            <div class="card__header">
                <h2 class="card__title" id="identity-title">
                    <x-icon name="user" :size="18" />
                    هویت
                </h2>
            </div>
            <div class="card__body">
                <dl class="fact-grid">
                    <div class="fact">
                        <dt class="fact__label">کد ملی</dt>
                        <dd class="fact__value ltr">
                            {{ $employee->masked_national_id }}
                            <span class="field__hint">(رمزنگاری‌شده)</span>
                        </dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">تاریخ تولد</dt>
                        <dd class="fact__value">{{ $birthDateJalali ?? '—' }}</dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">شمارهٔ بیمه</dt>
                        <dd class="fact__value ltr">{{ $employee->insurance_number ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section class="card" aria-labelledby="work-title">
            <div class="card__header">
                <h2 class="card__title" id="work-title">
                    <x-icon name="briefcase" :size="18" />
                    همکاری
                </h2>
            </div>
            <div class="card__body">
                <dl class="fact-grid">
                    <div class="fact">
                        <dt class="fact__label">تاریخ استخدام</dt>
                        <dd class="fact__value">{{ $hireDateJalali ?? '—' }}</dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">پایان همکاری</dt>
                        <dd class="fact__value">{{ $terminationDateJalali ?? '—' }}</dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">شعبه</dt>
                        <dd class="fact__value">{{ $employee->branch?->name ?? '—' }}</dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">واحد سازمانی</dt>
                        <dd class="fact__value">{{ $employee->department?->name ?? '—' }}</dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">عنوان شغلی</dt>
                        <dd class="fact__value">{{ $employee->position?->title ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </section>
    </div>

    <div class="alert alert--info" role="note" style="margin-block-start: var(--space-6);">
        <span class="alert__icon"><x-icon name="info" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">قرارداد و حقوق ثبت نشده است.</span>
            <span class="alert__body">
                این پرونده فقط اطلاعات پایه دارد. مبالغ قرارداد، مزایا و محاسبهٔ حقوق در گام بعدی و پس از تأیید قواعد اضافه می‌شود.
            </span>
        </span>
    </div>
@endsection
