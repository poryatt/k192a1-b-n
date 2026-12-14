@extends('layouts.app')

@section('title', 'کارکرد و حضور — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    @php
        $canManage = auth()->user()->can('attendance.manage');
    @endphp

    <div class="page-header">
        <div class="page-header__text">
            <h1>کارکرد و حضور</h1>
            <p class="page-header__description">
                دوره‌های ماهانهٔ کارکرد، ورود فایل تردد و پیش‌بررسی داده‌ها پیش از محاسبه.
                این بخش فقط دادهٔ کارکرد را جمع‌آوری و بررسی می‌کند و هیچ محاسبهٔ حقوق یا بیمه‌ای انجام نمی‌دهد.
            </p>
        </div>
        <div class="page-header__actions">
            @can('viewAny', App\Models\PayPeriod::class)
                <a class="btn btn--secondary" href="{{ route('attendance.template') }}">
                    <x-icon name="file" :size="16" />
                    دریافت قالب CSV
                </a>
            @endcan
        </div>
    </div>

    <div class="alert alert--info" role="note">
        <span class="alert__icon"><x-icon name="info" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">داده‌های نمونه و غیرتولیدی</span>
            <span class="alert__body">
                فایل کارکرد باید ستون‌های employee_no، work_date، check_in و check_out داشته باشد.
                تاریخ‌ها شمسی و ساعت‌ها ۲۴ساعته‌اند. ردیف‌های دارای کارمند ناشناخته حذف نمی‌شوند و در صف اصلاح می‌مانند.
            </span>
        </span>
    </div>

    <div class="stack">
        @if ($canManage)
            <section class="card" aria-labelledby="period-create-title">
                <div class="card__header">
                    <h2 class="card__title" id="period-create-title">
                        <x-icon name="plus" :size="18" />
                        ایجاد دورهٔ ماهانه
                    </h2>
                </div>
                <div class="card__body">
                    @include('partials.errors')

                    <form method="POST" action="{{ route('attendance.periods.store') }}" class="form-grid form-grid--2">
                        @csrf
                        <div class="field">
                            <label class="field__label" for="year_jalali">سال شمسی</label>
                            <select
                                id="year_jalali"
                                name="year_jalali"
                                class="select"
                                @error('year_jalali') aria-invalid="true" aria-describedby="year_jalali-error" @enderror
                            >
                                @foreach (range(1404, 1408) as $year)
                                    <option value="{{ $year }}" @selected((int) old('year_jalali', 1405) === $year)>
                                        <x-fa-num :value="$year" />
                                    </option>
                                @endforeach
                            </select>
                            @error('year_jalali')
                                <p class="field__error" id="year_jalali-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="month_jalali">ماه شمسی</label>
                            <select
                                id="month_jalali"
                                name="month_jalali"
                                class="select"
                                @error('month_jalali') aria-invalid="true" aria-describedby="month_jalali-error" @enderror
                            >
                                @foreach (\App\Support\Jalali::MONTHS as $number => $name)
                                    <option value="{{ $number }}" @selected((int) old('month_jalali', 9) === $number)>
                                        {{ $name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('month_jalali')
                                <p class="field__error" id="month_jalali-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field form-grid__full">
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="check" :size="18" />
                                ایجاد دوره
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        @endif

        @if ($periods->isEmpty())
            <div class="empty-state">
                <span class="empty-state__icon"><x-icon name="clock" :size="22" /></span>
                <h2>هنوز دورهٔ کارکردی ساخته نشده است</h2>
                <p>برای شروع، یک ماه شمسی را به‌عنوان دورهٔ کارکرد بسازید تا بتوانید فایل تردد آن را وارد کنید.</p>
            </div>
        @else
            <div class="table-surface">
                <div class="table-toolbar">
                    <h2 class="table-toolbar__title">
                        <x-icon name="clock" :size="16" />
                        دوره‌های کارکرد
                        <span class="count-pill"><x-fa-num :value="$periods->total()" /></span>
                    </h2>
                    <span class="card__meta">
                        صفحهٔ <x-fa-num :value="$periods->currentPage()" /> از <x-fa-num :value="$periods->lastPage()" />
                    </span>
                </div>

                <div class="table-wrap">
                    <table class="data-table" role="table">
                        <caption class="visually-hidden">فهرست دوره‌های کارکرد شرکت</caption>
                        <thead>
                            <tr role="row">
                                <th scope="col" role="columnheader">دوره</th>
                                <th scope="col" role="columnheader">بازهٔ تاریخ</th>
                                <th scope="col" role="columnheader">فایل‌های واردشده</th>
                                <th scope="col" role="columnheader">وضعیت</th>
                                <th scope="col" role="columnheader">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($periods as $period)
                                <tr role="row">
                                    <td role="cell">
                                        <span class="cell-label">دوره</span>
                                        <span class="cell-primary">
                                            <a class="cell-primary__title" href="{{ route('attendance.periods.show', $period) }}">
                                                {{ $period->label() }}
                                            </a>
                                        </span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">بازهٔ تاریخ</span>
                                        <span>
                                            <x-fa-num :value="\App\Support\Jalali::date($period->start_date)" />
                                            تا
                                            <x-fa-num :value="\App\Support\Jalali::date($period->end_date)" />
                                        </span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">فایل‌های واردشده</span>
                                        <span class="num"><x-fa-num :value="$period->batches_count" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">وضعیت</span>
                                        <span class="status status--{{ $period->isOpen() ? 'success' : 'neutral' }}">
                                            <span class="status__dot" aria-hidden="true"></span>
                                            {{ $period->isOpen() ? 'باز' : 'بسته' }}
                                        </span>
                                    </td>
                                    <td role="cell" class="table-actions-cell">
                                        <span class="cell-label">عملیات</span>
                                        <span class="table-actions">
                                            <a class="text-link" href="{{ route('attendance.periods.show', $period) }}" aria-label="مشاهدهٔ دورهٔ {{ $period->label() }}">
                                                مشاهده و ورود فایل
                                            </a>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @include('partials.pagination', ['paginator' => $periods])
        @endif
    </div>
@endsection
