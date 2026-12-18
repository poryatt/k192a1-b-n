@extends('layouts.app')

@section('title', 'پیش‌نمایش ورود کارکرد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    @php
        $period = $preview->period;
        $headers = $preview->headers_json ?? [];
        $sampleRows = $preview->sample_rows_json ?? [];
        $rowErrors = $preview->row_errors_json ?? [];
        $savedMapping = $preview->mapping_json ?? [];
        $sampleCount = count($sampleRows);
        $fieldOrder = ['employee_no', 'work_date', 'check_in', 'check_out'];
    @endphp

    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('attendance.periods.index') }}">کارکرد و حضور</a>
        <x-icon name="chevron-left" :size="14" />
        @if ($period !== null)
            <a href="{{ route('attendance.periods.show', $period) }}">{{ $period->label() }}</a>
            <x-icon name="chevron-left" :size="14" />
        @endif
        <span aria-current="page">پیش‌نمایش ورود کارکرد</span>
    </nav>

    <div class="page-header">
        <div class="page-header__text">
            <h1>پیش‌نمایش ورود کارکرد</h1>
            <p class="page-header__description">
                فایل «{{ $preview->original_name }}» برای دورهٔ
                {{ $period?->label() ?? 'نامشخص' }}
                بررسی شد. نقشهٔ ستون‌ها را کنترل کنید؛ با تأیید نهایی، داده‌ها از طریق همان سرویس ورود کارکرد ثبت
                می‌شوند. این پیش‌نمایش تا
                <x-fa-num :value="\App\Support\Jalali::date($preview->expires_at)" />
                معتبر است.
            </p>
        </div>
        <div class="page-header__actions">
            @if ($period !== null)
                <a class="btn btn--secondary" href="{{ route('attendance.periods.show', $period) }}">
                    <x-icon name="arrow-left" :size="16" />
                    بازگشت به دوره
                </a>
            @endif
        </div>
    </div>

    <div class="stack">
        @include('partials.errors')

        <div class="stat-grid" aria-label="شمارش ردیف‌های پیش‌نمایش">
            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__label">کل ردیف‌های داده</span>
                    <span class="stat-card__icon"><x-icon name="file" :size="18" /></span>
                </div>
                <div class="stat-card__value"><x-fa-num :value="$preview->total_rows" /></div>
            </div>
            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__label">ردیف‌های نمایش‌داده‌شده در نمونه</span>
                    <span class="stat-card__icon"><x-icon name="list" :size="18" /></span>
                </div>
                <div class="stat-card__value"><x-fa-num :value="$sampleCount" /></div>
            </div>
            <div class="stat-card">
                <div class="stat-card__top">
                    <span class="stat-card__label">ردیف‌های دارای خطا</span>
                    <span class="stat-card__icon"><x-icon name="alert" :size="18" /></span>
                </div>
                <div class="stat-card__value"><x-fa-num :value="$preview->error_count" /></div>
            </div>
        </div>

        @if ($duplicateFilePeriod !== null)
            <div
                class="alert alert--warning"
                role="status"
                data-preview-warning="duplicate-file"
                aria-labelledby="preview-duplicate-file-title"
            >
                <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
                <span class="alert__content">
                    <span class="alert__title" id="preview-duplicate-file-title">فایل تکراری</span>
                    <span class="alert__body">این فایل عیناً قبلاً در دورهٔ {{ $duplicateFilePeriod }} وارد شده است.</span>
                    <span class="alert__body">ثبت دوبارهٔ همین فایل توسط سرویس ورود رد می‌شود؛ برای ادامه فایل دیگری وارد کنید.</span>
                </span>
            </div>
        @endif

        @if ($duplicateRows !== [])
            <section class="card" aria-labelledby="preview-duplicate-punches-title" data-preview-check="existing-duplicates">
                <div class="card__header">
                    <h2 class="card__title" id="preview-duplicate-punches-title">
                        <x-icon name="alert" :size="18" />
                        ترددهای تکراری با ثبت‌های قبلی
                    </h2>
                    <span class="status status--warning">
                        <span class="status__dot" aria-hidden="true"></span>
                        <x-fa-num :value="count($duplicateRows)" /> ردیف
                    </span>
                </div>
                <div class="card__body">
                    <p class="card__meta">
                        این ردیف‌ها هنگام ثبت رد می‌شوند، چون تردد مشابهی از قبل برای همان کارمند در همان تاریخ و ساعت
                        ثبت شده است. پیش از تأیید، فایل را اصلاح کنید.
                    </p>
                    <ul class="status-list" role="list">
                        @foreach ($duplicateRows as $duplicate)
                            <li data-duplicate-row="{{ $duplicate['row'] }}">
                                <x-icon name="alert" :size="16" />
                                <span>
                                    <strong>ردیف <x-fa-num :value="$duplicate['row']" />:</strong>
                                    {{ $duplicate['message'] }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        @if ($unmatchedEmployees !== [])
            <section class="card" aria-labelledby="preview-unmatched-title" data-preview-check="unmatched-employees">
                <div class="card__header">
                    <h2 class="card__title" id="preview-unmatched-title">
                        <x-icon name="alert" :size="18" />
                        کارمندهای شناسایی‌نشده
                    </h2>
                    <span class="status status--warning">
                        <span class="status__dot" aria-hidden="true"></span>
                        <x-fa-num :value="count($unmatchedEmployees)" /> مورد
                    </span>
                </div>
                <div class="card__body">
                    <p class="card__meta">
                        این شماره‌های کارمندی در فهرست کارکنان این شرکت پیدا نشدند. ردیف‌های آن‌ها حذف نمی‌شوند؛ پس از
                        ثبت در صف اصلاح باقی می‌مانند تا برای هر مورد تصمیم بگیرید.
                    </p>
                    <ul class="status-list" role="list">
                        @foreach ($unmatchedEmployees as $employeeNo)
                            <li data-unmatched-employee="{{ $employeeNo }}">
                                <x-icon name="info" :size="16" />
                                <strong>{{ $employeeNo }}</strong>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        <section class="card" aria-labelledby="preview-headers-title">
            <div class="card__header">
                <h2 class="card__title" id="preview-headers-title">
                    <x-icon name="list" :size="18" />
                    سرستون‌های شناسایی‌شده
                </h2>
            </div>
            <div class="card__body">
                <div class="table-wrap">
                    <table class="data-table">
                        <caption class="visually-hidden">سرستون‌های فایل بارگذاری‌شده</caption>
                        <thead>
                            <tr>
                                <th scope="col">شمارهٔ ستون</th>
                                <th scope="col">نام سرستون</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($headers as $index => $header)
                                <tr>
                                    <td><x-fa-num :value="$index + 1" /></td>
                                    <td>{{ $header }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section class="card" aria-labelledby="preview-mapping-title">
            <div class="card__header">
                <h2 class="card__title" id="preview-mapping-title">
                    <x-icon name="settings" :size="18" />
                    نقشهٔ ستون‌ها
                </h2>
            </div>
            <div class="card__body">
                <p class="card__meta">
                    برای هر نقش یک ستون جداگانه انتخاب کنید. هر چهار نقش الزامی‌اند و یک ستون نمی‌تواند برای دو نقش
                    استفاده شود.
                </p>

                <form method="POST" action="{{ route('attendance.import.preview.commit', $preview) }}" class="stack--sm">
                    @csrf

                    <div class="form-grid form-grid--2">
                        @foreach ($fieldOrder as $field)
                            @php
                                $label = $fieldLabels[$field] ?? $field;
                                $selected = old("mapping.{$field}", $savedMapping[$field] ?? null);
                            @endphp
                            <div class="field">
                                <label class="field__label" for="mapping-{{ $field }}">{{ $label }}</label>
                                <select
                                    id="mapping-{{ $field }}"
                                    name="mapping[{{ $field }}]"
                                    class="select @error('mapping.'.$field) is-invalid @enderror"
                                    @error('mapping.'.$field) aria-invalid="true" aria-describedby="mapping-{{ $field }}-error" @enderror
                                >
                                    <option value="">انتخاب ستون</option>
                                    @foreach ($headers as $index => $header)
                                        <option value="{{ $index }}" @selected($selected !== null && (string) $selected === (string) $index)>
                                            ستون <x-fa-num :value="$index + 1" /> — {{ $header }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('mapping.'.$field)
                                    <p class="field__error" id="mapping-{{ $field }}-error">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    @if ($canCommit)
                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="check" :size="18" />
                                تأیید و ثبت کارکرد
                            </button>
                            @if ($period !== null)
                                <a class="btn btn--secondary" href="{{ route('attendance.periods.show', $period) }}">انصراف</a>
                            @endif
                        </div>
                    @else
                        <div class="alert alert--info" role="note">
                            <span class="alert__icon"><x-icon name="info" :size="18" /></span>
                            <span class="alert__content">
                                <span class="alert__title">فقط مشاهده</span>
                                <span class="alert__body">برای ثبت این پیش‌نمایش به مجوز مدیریت کارکرد نیاز است.</span>
                            </span>
                        </div>
                    @endif
                </form>
            </div>
        </section>

        <section class="card" aria-labelledby="preview-errors-title">
            <div class="card__header">
                <h2 class="card__title" id="preview-errors-title">
                    <x-icon name="alert" :size="18" />
                    خطاهای ردیفی
                </h2>
                <span class="status status--{{ $preview->error_count > 0 ? 'warning' : 'success' }}">
                    <span class="status__dot" aria-hidden="true"></span>
                    <x-fa-num :value="$preview->error_count" /> خطا
                </span>
            </div>
            <div class="card__body">
                @if ($rowErrors === [])
                    <div class="alert alert--success" role="status">
                        <span class="alert__icon"><x-icon name="check" :size="18" /></span>
                        <span class="alert__content">
                            <span class="alert__title">خطای ردیفی در پیش‌نمایش دیده نمی‌شود.</span>
                            <span class="alert__body">پیش از ثبت نهایی، نقشهٔ ستون‌ها و نمونهٔ ردیف‌ها را بررسی کنید.</span>
                        </span>
                    </div>
                @else
                    <ul class="status-list" role="list">
                        @foreach ($rowErrors as $error)
                            <li>
                                <x-icon name="alert" :size="16" />
                                <span>
                                    <strong>ردیف <x-fa-num :value="$error['row'] ?? '?'" />:</strong>
                                    {{ $error['message'] ?? '' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <section class="card" aria-labelledby="preview-sample-title">
            <div class="card__header">
                <h2 class="card__title" id="preview-sample-title">
                    <x-icon name="file" :size="18" />
                    نمونهٔ ردیف‌های فایل
                </h2>
                <span class="card__meta">
                    نمایش <x-fa-num :value="$sampleCount" /> ردیف از <x-fa-num :value="$preview->total_rows" />
                </span>
            </div>
            <div class="card__body">
                @if ($sampleRows === [])
                    <p class="card__meta">ردیف داده‌ای برای نمایش وجود ندارد.</p>
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <caption class="visually-hidden">نمونهٔ ردیف‌های فایل کارکرد</caption>
                            <thead>
                                <tr>
                                    <th scope="col">ردیف داده</th>
                                    @foreach ($headers as $index => $header)
                                        <th scope="col">{{ $header }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sampleRows as $sample)
                                    <tr>
                                        <td><x-fa-num :value="$loop->iteration + 1" /></td>
                                        @foreach ($headers as $index => $header)
                                            <td>{{ $sample['cells'][$index] ?? '' }}</td>
                                        @endforeach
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
