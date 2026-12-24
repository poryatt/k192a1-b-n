@extends('layouts.app')

@section('title', 'دوره‌های حقوق — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="payroll-shell">
        <div class="page-header payroll-header">
            <div class="page-header__text">
                <h1>دوره‌های حقوق</h1>
                <p class="page-header__description">
                    پیش‌نویس دورهٔ حقوق را برای یک دورهٔ کارکرد بسته‌شده ایجاد کنید؛ محاسبه، بازبینی، تأیید و قفل در صفحهٔ جزئیات انجام می‌شود.
                </p>
            </div>
        </div>

        @include('partials.errors')

        <section class="card" aria-labelledby="create-run-title">
            <div class="card__header">
                <h2 class="card__title" id="create-run-title">
                    <x-icon name="plus" :size="18" />
                    ایجاد دورهٔ حقوق
                </h2>
            </div>
            <div class="card__body">
                @if ($periods->isEmpty())
                    <p class="card__meta">دورهٔ کارکرد بسته‌شده‌ای برای ایجاد حقوق وجود ندارد.</p>
                    @if ($canAttendance)
                        <div class="empty-state__actions payroll-create-link">
                            <a class="btn btn--primary" href="{{ route('attendance.periods.index') }}">رفتن به کارکرد و حضور</a>
                        </div>
                    @endif
                @elseif ($canManage)
                    <form method="POST" action="{{ route('payroll.runs.store') }}" class="stack--sm">
                        @csrf
                        @method('POST')

                        <div class="field">
                            <label class="field__label" for="pay_period_id">دورهٔ کارکرد</label>
                            <select
                                id="pay_period_id"
                                name="pay_period_id"
                                class="select"
                                @error('pay_period_id') aria-invalid="true" aria-describedby="pay_period_id-error" @enderror
                            >
                                @foreach ($periods as $period)
                                    <option value="{{ $period->id }}" @selected((string) old('pay_period_id') === (string) $period->id)>
                                        {{ $period->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('pay_period_id')
                                <p class="field__error" id="pay_period_id-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn--primary">
                            <x-icon name="plus" :size="18" />
                            ایجاد پیش‌نویس حقوق
                        </button>
                    </form>
                @endif
            </div>
        </section>

        <section class="table-surface" aria-labelledby="runs-list-title">
            <div class="table-toolbar">
                <h2 class="table-toolbar__title" id="runs-list-title">
                    <x-icon name="file" :size="16" />
                    فهرست دوره‌های حقوق
                    <span class="count-pill"><x-fa-num :value="$runs->total()" /></span>
                </h2>
            </div>

            @if ($runs->isEmpty())
                <div class="empty-state empty-state--flush">
                    <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
                    <h2>هنوز دورهٔ حقوقی ایجاد نشده است</h2>
                    <p>برای شروع، نخستین پیش‌نویس دورهٔ حقوق را ایجاد کنید.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="data-table payroll-runs-table" role="table">
                        <caption class="visually-hidden">فهرست دوره‌های حقوق</caption>
                        <thead>
                            <tr role="row">
                                <th scope="col" role="columnheader">شمارهٔ اجرا</th>
                                <th scope="col" role="columnheader">دورهٔ کارکرد</th>
                                <th scope="col" role="columnheader">وضعیت</th>
                                <th scope="col" role="columnheader">نسخه</th>
                                <th scope="col" role="columnheader">اثر انگشت</th>
                                <th scope="col" role="columnheader">تعداد اقلام</th>
                                <th scope="col" role="columnheader">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($runs as $run)
                                @php
                                    $status = (string) $run->status;
                                    $checksum = $run->checksum;
                                @endphp
                                <tr role="row">
                                    <td role="cell">
                                        <span class="cell-label">شمارهٔ اجرا</span>
                                        <span class="cell-primary">
                                            <span class="cell-primary__title"><x-fa-num :value="$run->run_no" /></span>
                                            @if ($run->is_synthetic)
                                                <span class="badge">دادهٔ ساختگی — غیرتولیدی</span>
                                            @endif
                                        </span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">دورهٔ کارکرد</span>
                                        <span>{{ $run->payPeriod?->label() ?? '—' }}</span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">وضعیت</span>
                                        <span class="status status--{{ $statusClasses[$status] ?? 'neutral' }}">
                                            <span class="status__dot" aria-hidden="true"></span>
                                            {{ $statusLabels[$status] ?? $status }}
                                        </span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">نسخه</span>
                                        <span><x-fa-num :value="$run->version" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">اثر انگشت</span>
                                        @if ($checksum !== null && $checksum !== '')
                                            <span class="payroll-checksum ltr" title="{{ $checksum }}">
                                                {{ \Illuminate\Support\Str::limit($checksum, 12, '…') }}
                                            </span>
                                        @else
                                            <span>—</span>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">تعداد اقلام</span>
                                        <span><x-fa-num :value="$run->items->count()" /></span>
                                    </td>
                                    <td role="cell" class="table-actions-cell">
                                        <span class="cell-label">عملیات</span>
                                        <span class="table-actions">
                                            <a class="text-link" href="{{ route('payroll.runs.show', $run) }}">
                                                مشاهدهٔ جزئیات
                                            </a>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    @include('partials.pagination', ['paginator' => $runs])
                </div>
            @endif
        </section>
    </div>
@endsection
