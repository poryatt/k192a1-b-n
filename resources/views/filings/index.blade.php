@extends('layouts.app')

@section('title', 'گزارش‌های قانونی — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <h1>گزارش‌های قانونی (بیمه و مالیات)</h1>
        </div>
    </div>

    <div class="alert alert--warning" role="note">
        <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">نگاشت قابل‌تنظیم — تأییدنشده</span>
            <span class="alert__body">این خروجی‌ها قالب عمومی CSV هستند و تأیید سامانهٔ مقصد یا پذیرش پرتال را تضمین نمی‌کنند.</span>
        </span>
    </div>

    @include('partials.errors')

    <section class="card" aria-labelledby="filing-generate-title">
        <div class="card__header">
            <h2 class="card__title" id="filing-generate-title">
                <x-icon name="plus" :size="18" />
                تولید گزارش حقوقی
            </h2>
        </div>
        <div class="card__body">
            @if ($runs->isEmpty())
                <p>دورهٔ حقوق قفل‌شده‌ای برای تولید گزارش وجود ندارد.</p>
            @else
                <form method="POST" action="{{ route('filings.store') }}" class="stack--sm">
                    @csrf

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="payroll_run_id">دورهٔ حقوق قفل‌شده</label>
                            <select id="payroll_run_id" name="payroll_run_id" class="select" required>
                                @foreach ($runs as $run)
                                    <option value="{{ $run->id }}" @selected((string) old('payroll_run_id') === (string) $run->id)>
                                        دورهٔ حقوق {{ \App\Support\Jalali::toPersianDigits((string) $run->run_no) }} — {{ $run->payPeriod?->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label class="field__label" for="kind">نوع گزارش</label>
                            <select id="kind" name="kind" class="select" required>
                                @foreach ($kindLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(old('kind') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label class="field__label" for="year_jalali">سال گزارش</label>
                            <input id="year_jalali" name="year_jalali" type="number" class="input" min="1300" max="1500" value="{{ old('year_jalali') }}" required>
                        </div>

                        <div class="field">
                            <label class="field__label" for="month_jalali">ماه گزارش (برای گزارش سالانه خالی بگذارید)</label>
                            <input id="month_jalali" name="month_jalali" type="number" class="input" min="1" max="12" value="{{ old('month_jalali') }}">
                        </div>

                        @foreach ($columnKeys as $key)
                            <div class="field">
                                <label class="field__label" for="column_map_{{ $key }}">
                                    عنوان ستون <span class="ltr">{{ $key }}</span>
                                </label>
                                <input id="column_map_{{ $key }}" name="column_map[{{ $key }}]" type="text" class="input ltr" maxlength="64" placeholder="{{ $key }}" value="{{ old('column_map.'.$key) }}">
                            </div>
                        @endforeach
                    </div>

                    <button type="submit" class="btn btn--primary">تولید گزارش</button>
                </form>
            @endif
        </div>
    </section>

    <section class="table-surface" aria-labelledby="filing-list-title">
        <div class="table-toolbar">
            <h2 class="table-toolbar__title" id="filing-list-title">
                <x-icon name="file" :size="16" />
                گزارش‌های تولیدشده
            </h2>
        </div>

        @if ($filings->isEmpty())
            <div class="empty-state empty-state--flush">
                <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
                <p>هنوز گزارش حقوقی تولید نشده است.</p>
            </div>
        @else
            <div class="table-wrap">
                <table class="data-table" role="table">
                    <caption class="visually-hidden">گزارش‌های تولیدشده</caption>
                    <thead>
                        <tr role="row">
                            @foreach (['شناسه', 'نوع', 'سال', 'ماه', 'دورهٔ حقوق', 'نسخه', 'جمع (ریال)', 'تعداد خطوط', 'تعداد کارکنان', 'خطاها', 'اثر انگشت', 'عملیات'] as $heading)
                                <th scope="col" role="columnheader">{{ $heading }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($filings as $filing)
                            <tr role="row">
                                <td role="cell"><span class="cell-label">شناسه</span><span><x-fa-num :value="$filing->id" /></span></td>
                                <td role="cell">
                                    <span class="cell-label">نوع</span>
                                    <span>{{ $kindLabels[$filing->kind] ?? $filing->kind }}</span>
                                    <span class="badge">{{ $filing->mapping_label }}</span>
                                    @if ($filing->kind === 'tax_annual')
                                        <span>گزارش سالانه از جمع گزارش‌های مالیات ماهانه ساخته می‌شود و جمع آن‌ها را بازتولید می‌کند.</span>
                                    @endif
                                </td>
                                <td role="cell"><span class="cell-label">سال</span><span><x-fa-num :value="$filing->year_jalali" /></span></td>
                                <td role="cell"><span class="cell-label">ماه</span><span><x-fa-num :value="$filing->month_jalali ?? '—'" /></span></td>
                                <td role="cell">
                                    <span class="cell-label">دورهٔ حقوق</span>
                                    <span><x-fa-num :value="$filing->payrollRun?->run_no ?? '—'" /> — {{ $filing->payrollRun?->payPeriod?->label() ?? '—' }}</span>
                                </td>
                                <td role="cell"><span class="cell-label">نسخه</span><span><x-fa-num :value="$filing->version" /></span></td>
                                <td role="cell"><span class="cell-label">جمع (ریال)</span><span><x-fa-num :value="$filing->total_rial" /></span></td>
                                <td role="cell"><span class="cell-label">تعداد خطوط</span><span><x-fa-num :value="$filing->line_count" /></span></td>
                                <td role="cell"><span class="cell-label">تعداد کارکنان</span><span><x-fa-num :value="$filing->employee_count" /></span></td>
                                <td role="cell"><span class="cell-label">خطاها</span><span><x-fa-num :value="$filing->error_count" /></span></td>
                                <td role="cell"><span class="cell-label">اثر انگشت</span><span class="ltr" title="{{ $filing->snapshot_checksum }}">{{ substr((string) $filing->snapshot_checksum, 0, 12) }}</span></td>
                                <td role="cell" class="table-actions-cell">
                                    <span class="cell-label">عملیات</span>
                                    @if ($filing->error_count === 0)
                                        @if ($canExport)
                                            <a class="text-link" href="{{ route('filings.export', $filing->id) }}">خروجی CSV</a>
                                        @endif
                                    @else
                                        <span>ابتدا خطاهای هویتی را رفع کنید.</span>
                                        <ul>
                                            @foreach ($filing->errors as $error)
                                                <li><span class="ltr">{{ $error->code }}</span> — {{ $error->message_fa }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.pagination', ['paginator' => $filings])
        @endif
    </section>
@endsection
