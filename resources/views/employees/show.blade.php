@extends('layouts.app')

@section('title', $employee->full_name.' — کابین')

@section('content')
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('employees.index') }}">کارمندان</a>
        <x-icon name="chevron-left" :size="14" />
        <span aria-current="page">{{ $employee->full_name }}</span>
    </nav>

    <div class="stack">
        <section class="card" aria-labelledby="profile-title">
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
                    <a class="text-link" href="{{ route('employees.index') }}">بازگشت به فهرست</a>
                    @can('update', $employee)
                        <a class="btn btn--secondary" href="{{ route('employees.edit', $employee) }}">
                            <x-icon name="settings" :size="16" />
                            ویرایش پرونده
                        </a>
                    @endcan
                </div>
            </div>
        </section>

        <section class="facts-surface" aria-label="اطلاعات پرونده">
            <div class="facts-group">
                <h2>هویت</h2>
                <dl class="fact-grid">
                    <div class="fact">
                        <dt class="fact__label">کد ملی</dt>
                        <dd class="fact__value">
                            <span class="ltr">{{ $employee->masked_national_id }}</span>
                            <span class="field__hint">(رمزنگاری‌شده)</span>
                        </dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">تاریخ تولد</dt>
                        <dd class="fact__value">
                            @if ($birthDateJalali)
                                <x-fa-num :value="$birthDateJalali" />
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">شمارهٔ بیمه</dt>
                        <dd class="fact__value"><span class="ltr">{{ $employee->insurance_number ?? '—' }}</span></dd>
                    </div>
                </dl>
            </div>

            <div class="facts-group">
                <h2>همکاری</h2>
                <dl class="fact-grid">
                    <div class="fact">
                        <dt class="fact__label">تاریخ استخدام</dt>
                        <dd class="fact__value">
                            @if ($hireDateJalali)
                                <x-fa-num :value="$hireDateJalali" />
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">پایان همکاری</dt>
                        <dd class="fact__value">
                            @if ($terminationDateJalali)
                                <x-fa-num :value="$terminationDateJalali" />
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="facts-group">
                <h2>سازمان</h2>
                <dl class="fact-grid">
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

            <div class="facts-group">
                <h2>بانکی</h2>
                <dl class="fact-grid">
                    <div class="fact">
                        <dt class="fact__label">نام بانک</dt>
                        <dd class="fact__value">{{ $employee->bank_name ?? '—' }}</dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">شماره حساب</dt>
                        <dd class="fact__value">
                            <span class="ltr">{{ $employee->masked_bank_account ?? '—' }}</span>
                            @if ($employee->masked_bank_account)
                                <span class="field__hint">(رمزنگاری‌شده)</span>
                            @endif
                        </dd>
                    </div>
                    <div class="fact">
                        <dt class="fact__label">شبا</dt>
                        <dd class="fact__value">
                            <span class="ltr">{{ $employee->masked_sheba ?? '—' }}</span>
                            @if ($employee->masked_sheba)
                                <span class="field__hint">(رمزنگاری‌شده)</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </section>

        @include('employees.partials.documents')

        @include('employees.partials.dependents')

        <div class="alert alert--info" role="note">
            <span class="alert__icon"><x-icon name="info" :size="18" /></span>
            <span class="alert__content">
                <span class="alert__title">این پرونده فقط اطلاعات پایه و قرارداد را نشان می‌دهد.</span>
                <span class="alert__body">
                    هیچ مبلغ حقوق محاسبه‌شده یا نرخ قانونی در این صفحه نمایش داده نمی‌شود. مبالغ قرارداد و مزایا باید از سند واقعی شرکت وارد شوند و تغییرات مزد با دلیل و تأییدکننده ثبت می‌شوند.
                </span>
            </span>
        </div>

        <section class="card" id="contracts" aria-labelledby="contracts-title">
            <div class="card__header">
                <h2 class="card__title" id="contracts-title">
                    <x-icon name="file" :size="18" />
                    قراردادها
                    <span class="count-pill"><x-fa-num :value="$employee->contracts->count()" /></span>
                </h2>
                @can('create', \App\Models\Contract::class)
                    <a class="btn btn--secondary btn--sm" href="{{ route('contracts.create', $employee) }}">
                        <x-icon name="plus" :size="16" />
                        افزودن قرارداد
                    </a>
                @endcan
            </div>

            <div class="card__body card__body--flush">
                @if ($employee->contracts->isEmpty())
                    <div class="empty-state empty-state--flush">
                        <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
                        <h3>قراردادی برای این کارمند ثبت نشده است</h3>
                        <p>برای ثبت مزد پایه، مزایا و تغییرات مزد، ابتدا قرارداد را با بازهٔ زمانی مشخص ثبت کنید.</p>
                        @can('create', \App\Models\Contract::class)
                            <div class="empty-state__actions">
                                <a class="btn btn--secondary" href="{{ route('contracts.create', $employee) }}">افزودن قرارداد</a>
                            </div>
                        @endcan
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="data-table" role="table">
                            <caption class="visually-hidden">قراردادهای کارمند</caption>
                            <thead>
                                <tr role="row">
                                    <th scope="col" role="columnheader">شماره</th>
                                    <th scope="col" role="columnheader">نوع</th>
                                    <th scope="col" role="columnheader">وضعیت</th>
                                    <th scope="col" role="columnheader">بازه</th>
                                    <th scope="col" role="columnheader">مزد جاری</th>
                                    <th scope="col" role="columnheader">عملیات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($employee->contracts as $contract)
                                    @php($contractStatus = $contract->displayStatus())
                                    <tr role="row">
                                        <td role="cell"><span class="cell-label">شماره</span><span class="ltr">{{ $contract->contract_no }}</span></td>
                                        <td role="cell"><span class="cell-label">نوع</span><span>{{ \App\Models\Contract::TYPE_LABELS[$contract->type] ?? $contract->type }}</span></td>
                                        <td role="cell">
                                            <span class="cell-label">وضعیت</span>
                                            <span class="status status--{{ in_array($contractStatus, ['current', 'active'], true) ? 'success' : 'neutral' }}">
                                                <span class="status__dot" aria-hidden="true"></span>
                                                {{ \App\Models\Contract::STATUS_LABELS[$contractStatus] ?? $contractStatus }}
                                            </span>
                                        </td>
                                        <td role="cell">
                                            <span class="cell-label">بازه</span>
                                            <span>
                                                <x-fa-num :value="\App\Support\Jalali::date($contract->start_date) ?? '—'" />
                                                @if ($contract->end_date)
                                                    تا <x-fa-num :value="\App\Support\Jalali::date($contract->end_date)" />
                                                @else
                                                    (بدون پایان)
                                                @endif
                                            </span>
                                        </td>
                                        <td role="cell">
                                            <span class="cell-label">مزد جاری</span>
                                            <span><x-fa-num :value="number_format($contract->baseSalaryOn())" /> ریال</span>
                                        </td>
                                        <td role="cell" class="table-actions-cell">
                                            <span class="cell-label">عملیات</span>
                                            <span class="table-actions">
                                                <a class="text-link" href="{{ route('contracts.show', $contract) }}">مشاهده</a>
                                                @can('update', $contract)
                                                    <a class="text-link text-link--quiet" href="{{ route('contracts.edit', $contract) }}">ویرایش</a>
                                                @endcan
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
