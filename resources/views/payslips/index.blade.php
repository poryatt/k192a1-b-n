@extends('layouts.app')

@section('title', 'فیش‌های حقوق — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="payslip-index">
        <div class="page-header">
            <div class="page-header__text">
                <h1>فیش‌های حقوق</h1>
                <p class="page-header__description">
                    فیش حقوقی از دوره‌های حقوق تأییدشده یا قفل‌شده تولید می‌شود و پس از تولید تغییرناپذیر است.
                </p>
            </div>
        </div>

        @include('partials.errors')

        <section class="table-surface" aria-labelledby="payslip-runs-title">
            <div class="table-toolbar">
                <h2 class="table-toolbar__title" id="payslip-runs-title">
                    <x-icon name="file" :size="16" />
                    دوره‌های حقوق قابل تولید فیش
                </h2>
            </div>

            @if ($runs->isEmpty())
                <div class="empty-state empty-state--flush">
                    <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
                    <p>دورهٔ حقوق تأییدشده یا قفل‌شده‌ای برای تولید فیش وجود ندارد.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="data-table payslip-table" role="table">
                        <caption class="visually-hidden">دوره‌های حقوق قابل تولید فیش</caption>
                        <thead>
                            <tr role="row">
                                <th scope="col" role="columnheader">شمارهٔ اجرا</th>
                                <th scope="col" role="columnheader">دورهٔ کارکرد</th>
                                <th scope="col" role="columnheader">وضعیت</th>
                                <th scope="col" role="columnheader">تعداد فیش‌ها</th>
                                <th scope="col" role="columnheader">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($runs as $run)
                                <tr role="row">
                                    <td role="cell">
                                        <span class="cell-label">شمارهٔ اجرا</span>
                                        <span><x-fa-num :value="$run->run_no" /></span>
                                        @if ($run->is_synthetic)
                                            <span class="badge payslip-badge-synthetic">دادهٔ ساختگی — غیرتولیدی</span>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">دورهٔ کارکرد</span>
                                        <span>{{ $run->payPeriod?->label() ?? '—' }}</span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">وضعیت</span>
                                        <span class="status status--success">
                                            <span class="status__dot" aria-hidden="true"></span>
                                            {{ $statusLabels[$run->status] ?? $run->status }}
                                        </span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">تعداد فیش‌ها</span>
                                        <span><x-fa-num :value="$counts[$run->id] ?? 0" /></span>
                                    </td>
                                    <td role="cell" class="table-actions-cell">
                                        <span class="cell-label">عملیات</span>
                                        <span class="table-actions">
                                            @if ($run->superseded_by_run_id === null)
                                                <form method="POST" action="{{ route('payslips.generate', $run) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn--primary">تولید فیش‌های حقوق</button>
                                                </form>
                                            @endif
                                            <a class="text-link" href="{{ route('payslips.index', ['run' => $run->id]) }}">مشاهدهٔ فیش‌ها</a>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if ($selected !== null)
            <section class="table-surface" aria-labelledby="payslip-selected-title">
                <div class="table-toolbar">
                    <h2 class="table-toolbar__title" id="payslip-selected-title">
                        فیش‌های دورهٔ حقوق <x-fa-num :value="$selected->run_no" />
                    </h2>
                    @if ($snapshots->isNotEmpty())
                        <a class="btn btn--primary" href="{{ route('payslips.batch', ['run' => $selected->id, 'page' => $page]) }}">چاپ گروهی (حداکثر ۲۵۰ در هر صفحه)</a>
                    @endif
                </div>

                <p class="payslip-meta">
                    <span>دورهٔ کارکرد: {{ $selected->payPeriod?->label() ?? '—' }}</span>
                    <span>وضعیت: {{ $statusLabels[$selected->status] ?? $selected->status }}</span>
                    <span>نسخه: <x-fa-num :value="$selected->version" /></span>
                </p>

                @if ($snapshots->isEmpty())
                    <div class="empty-state empty-state--flush">
                        <p>فیشی برای این دورهٔ حقوق تولید نشده است.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="data-table payslip-table" role="table">
                            <caption class="visually-hidden">فیش‌های دورهٔ حقوق</caption>
                            <thead>
                                <tr role="row">
                                    <th scope="col" role="columnheader">شمارهٔ کارمند</th>
                                    <th scope="col" role="columnheader">نام کارمند</th>
                                    <th scope="col" role="columnheader">جمع درآمد (ریال)</th>
                                    <th scope="col" role="columnheader">کسور (ریال)</th>
                                    <th scope="col" role="columnheader">قانونی (ریال)</th>
                                    <th scope="col" role="columnheader">خالص (ریال)</th>
                                    <th scope="col" role="columnheader">هزینهٔ کارفرما (ریال)</th>
                                    <th scope="col" role="columnheader">عملیات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($snapshots as $snapshot)
                                    <tr role="row">
                                        <td role="cell">
                                            <span class="cell-label">شمارهٔ کارمند</span>
                                            <span class="ltr">{{ data_get($snapshot->snapshot_json, 'employee_no', '—') }}</span>
                                        </td>
                                        <td role="cell">
                                            <span class="cell-label">نام کارمند</span>
                                            <span>{{ data_get($snapshot->snapshot_json, 'employee_name', '—') }}</span>
                                        </td>
                                        @foreach ([
                                            'gross_rial' => 'جمع درآمد (ریال)',
                                            'deduction_rial' => 'کسور (ریال)',
                                            'statutory_rial' => 'قانونی (ریال)',
                                            'net_rial' => 'خالص (ریال)',
                                            'employer_cost_rial' => 'هزینهٔ کارفرما (ریال)',
                                        ] as $key => $label)
                                            <td role="cell">
                                                <span class="cell-label">{{ $label }}</span>
                                                <span><x-fa-num :value="data_get($snapshot->snapshot_json, 'totals.'.$key, '—')" /></span>
                                            </td>
                                        @endforeach
                                        <td role="cell" class="table-actions-cell">
                                            <span class="cell-label">عملیات</span>
                                            <span class="table-actions">
                                                <a class="text-link" href="{{ route('payslips.print', $snapshot->id) }}">چاپ A4</a>
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($lastPage > 1)
                    <div class="table-footer">
                        @if ($page > 1)
                            <a class="text-link" href="{{ route('payslips.index', ['run' => $selected->id, 'page' => $page - 1]) }}">صفحهٔ قبل</a>
                        @endif
                        @if ($page < $lastPage)
                            <a class="text-link" href="{{ route('payslips.index', ['run' => $selected->id, 'page' => $page + 1]) }}">صفحهٔ بعد</a>
                        @endif
                    </div>
                @endif
            </section>
        @endif
    </div>
@endsection
