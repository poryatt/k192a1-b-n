@extends('layouts.app')

@section('title', 'خروجی داده‌ها — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <h1>خروجی داده‌ها</h1>
            <p>خروجی CSV فقط توسط مالک شرکت و برای داده‌های همین شرکت تولید می‌شود؛ فایل‌ها ذخیره نمی‌شوند و اثر انگشت آن‌ها در هدر پاسخ درج می‌شود.</p>
        </div>
    </div>

    <div class="alert alert--warning" role="note">
        <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__body">سلول‌های متنی آغازشده با = + - @ با نقل‌قول ایمن می‌شوند و فقط داده‌های نقاب‌دار کارکنان صادر می‌شود.</span>
        </span>
    </div>

    @include('partials.errors')

    <section class="card">
        <div class="card__body">
            {{-- No busy-label button: a download never reloads the page, so it would stay locked. --}}
            <form method="POST" action="{{ route('exports.run') }}" class="stack--sm">
                @csrf

                <div class="form-grid form-grid--2">
                    <div class="field">
                        <label class="field__label" for="type">نوع خروجی</label>
                        <select id="type" name="type" class="select" required>
                            @foreach ($typeLabels as $value => $label)
                                <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label class="field__label" for="payroll_run_id">دورهٔ حقوق قفل‌شده (برای خروجی دورهٔ حقوق)</label>
                        <select id="payroll_run_id" name="payroll_run_id" class="select">
                            <option value="">—</option>
                            @foreach ($runs as $run)
                                <option value="{{ $run->id }}" @selected((string) old('payroll_run_id') === (string) $run->id)>
                                    دورهٔ حقوق {{ \App\Support\Jalali::toPersianDigits((string) $run->run_no) }} — {{ $run->payPeriod?->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <p>خروجی دورهٔ حقوق فقط از آخرین دورهٔ حقوق قفل‌شدهٔ جایگزین‌نشده ساخته می‌شود.</p>

                <button type="submit" class="btn btn--primary">دریافت خروجی CSV</button>
            </form>
        </div>
    </section>

    <section class="table-surface" aria-labelledby="recent-exports-title">
        <div class="table-toolbar">
            <h2 class="table-toolbar__title" id="recent-exports-title">
                <x-icon name="file" :size="16" />
                خروجی‌های اخیر
            </h2>
        </div>

        @if ($recent->isEmpty())
            <div class="empty-state empty-state--flush">
                <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
                <p>هنوز خروجی داده‌ای گرفته نشده است.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table" role="table">
                    <caption class="visually-hidden">خروجی‌های اخیر</caption>
                    <thead>
                        <tr role="row">
                            @foreach (['نوع', 'تعداد ردیف', 'اثر انگشت', 'زمان'] as $heading)
                                <th scope="col" role="columnheader">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $log)
                            <tr role="row">
                                <td role="cell"><span class="cell-label">نوع</span><span>{{ $typeLabels[$log->after_json['type'] ?? ''] ?? '—' }}</span></td>
                                <td role="cell"><span class="cell-label">تعداد ردیف</span><span><x-fa-num :value="$log->after_json['row_count'] ?? 0" /></span></td>
                                <td role="cell"><span class="cell-label">اثر انگشت</span><span class="ltr" title="{{ $log->after_json['checksum'] ?? '' }}">{{ substr((string) ($log->after_json['checksum'] ?? ''), 0, 12) }}</span></td>
                                <td role="cell">
                                    <span class="cell-label">زمان</span>
                                    <span><time datetime="{{ $log->created_at->toIso8601String() }}"><x-fa-num :value="\App\Support\Jalali::dateTime($log->created_at, $timezone)" /></time></span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
