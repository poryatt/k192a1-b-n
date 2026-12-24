@extends('layouts.app')

@section('title', 'جزئیات دورهٔ حقوق — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    @php
        $status = (string) $run->status;
        $periodLabel = $run->payPeriod?->label() ?? '—';
        $isReadOnly = in_array($status, \App\Models\PayrollRun::IMMUTABLE_STATUSES, true);
        $unresolvedErrors = $unresolvedIssues->where('severity', 'error')->values();
        $unresolvedWarnings = $unresolvedIssues->where('severity', 'warning')->values();
    @endphp

    <div class="payroll-shell">
        <nav class="breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('payroll.index') }}">بازگشت به فهرست دوره‌های حقوق</a>
            <x-icon name="chevron-left" :size="14" />
            <span aria-current="page">دورهٔ حقوق {{ $periodLabel }}</span>
        </nav>

        <div class="page-header payroll-header">
            <div class="page-header__text">
                <h1>دورهٔ حقوق {{ $periodLabel }}</h1>
                <p class="page-header__description">
                    شمارهٔ اجرا: <x-fa-num :value="$run->run_no" />
                    · نسخه: <x-fa-num :value="$run->version" />
                </p>
            </div>
        </div>

        @include('partials.errors')

        @foreach ($readErrors as $readError)
            <div class="alert alert--danger" role="alert">
                <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
                <span class="alert__content">
                    <span class="alert__title">خواندن اطلاعات دورهٔ حقوق با خطا روبه‌رو شد</span>
                    <span class="alert__body">{{ $readError }}</span>
                </span>
            </div>
        @endforeach

        @if (in_array($status, ['approved', 'locked'], true))
            <div class="alert alert--info payroll-readonly-alert" role="note">
                <span class="alert__icon"><x-icon name="lock" :size="18" /></span>
                <span class="alert__content">
                    <span class="alert__body">این دورهٔ حقوق تأیید و قفل‌شده است و فقط خواندنی است؛ برای اصلاح، نسخهٔ جایگزین ایجاد کنید.</span>
                </span>
            </div>
        @elseif ($status === 'void')
            <div class="alert alert--info payroll-readonly-alert" role="note">
                <span class="alert__icon"><x-icon name="lock" :size="18" /></span>
                <span class="alert__content">
                    <span class="alert__body">این دورهٔ حقوق باطل‌شده است و فقط خواندنی است.</span>
                </span>
            </div>
        @endif

        <section class="card payroll-header-card" aria-labelledby="run-meta-title">
            <div class="card__header">
                <h2 class="card__title" id="run-meta-title">
                    <x-icon name="file" :size="18" />
                    مشخصات دورهٔ حقوق
                </h2>
                @if ($run->is_synthetic)
                    <span class="badge">دادهٔ ساختگی — غیرتولیدی</span>
                @endif
            </div>
            <div class="card__body">
                <dl class="payroll-meta">
                    <div class="payroll-meta__item">
                        <dt class="payroll-meta__label">شمارهٔ اجرا</dt>
                        <dd class="payroll-meta__value"><x-fa-num :value="$run->run_no" /></dd>
                    </div>
                    <div class="payroll-meta__item">
                        <dt class="payroll-meta__label">نسخه</dt>
                        <dd class="payroll-meta__value"><x-fa-num :value="$run->version" /></dd>
                    </div>
                    <div class="payroll-meta__item">
                        <dt class="payroll-meta__label">وضعیت</dt>
                        <dd class="payroll-meta__value">
                            <span class="status status--{{ $statusClasses[$status] ?? 'neutral' }}">
                                <span class="status__dot" aria-hidden="true"></span>
                                {{ $statusLabels[$status] ?? $status }}
                            </span>
                        </dd>
                    </div>
                    <div class="payroll-meta__item">
                        <dt class="payroll-meta__label">بستهٔ قواعد</dt>
                        <dd class="payroll-meta__value">
                            @if ($pack !== null)
                                {{ $pack->title_fa }}
                                <span class="card__meta ltr">{{ $pack->code }}</span>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="payroll-meta__item payroll-meta__item--wide">
                        <dt class="payroll-meta__label">اثر انگشت</dt>
                        <dd class="payroll-meta__value">
                            @if ($run->checksum !== null && $run->checksum !== '')
                                <span class="payroll-checksum ltr" title="{{ $run->checksum }}">{{ $run->checksum }}</span>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="payroll-meta__item">
                        <dt class="payroll-meta__label">زمان ایجاد</dt>
                        <dd class="payroll-meta__value">
                            <x-fa-num :value="\App\Support\Jalali::dateTime($run->created_at)" />
                        </dd>
                    </div>
                    <div class="payroll-meta__item">
                        <dt class="payroll-meta__label">زمان محاسبه</dt>
                        <dd class="payroll-meta__value">
                            @if ($run->calculated_at !== null)
                                <x-fa-num :value="\App\Support\Jalali::dateTime($run->calculated_at)" />
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="payroll-meta__item">
                        <dt class="payroll-meta__label">زمان بازبینی</dt>
                        <dd class="payroll-meta__value">
                            @if ($run->reviewed_at !== null)
                                <x-fa-num :value="\App\Support\Jalali::dateTime($run->reviewed_at)" />
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="payroll-meta__item">
                        <dt class="payroll-meta__label">زمان تأیید</dt>
                        <dd class="payroll-meta__value">
                            @if ($run->approved_at !== null)
                                <x-fa-num :value="\App\Support\Jalali::dateTime($run->approved_at)" />
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="payroll-meta__item">
                        <dt class="payroll-meta__label">زمان قفل</dt>
                        <dd class="payroll-meta__value">
                            @if ($run->locked_at !== null)
                                <x-fa-num :value="\App\Support\Jalali::dateTime($run->locked_at)" />
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    @if ($basis !== null)
                        <div class="payroll-meta__item payroll-meta__item--wide">
                            <dt class="payroll-meta__label">تأیید مبناهای قانونی</dt>
                            <dd class="payroll-meta__value">
                                <span class="ltr">{{ $basis->checksum }}</span>
                                ·
                                <x-fa-num :value="\App\Support\Jalali::dateTime($basis->confirmed_at)" />
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>
        </section>

        <section class="card payroll-issues" aria-labelledby="preflight-title">
            <div class="card__header">
                <h2 class="card__title" id="preflight-title">
                    <x-icon name="shield" :size="18" />
                    پیش‌بررسی حقوق
                </h2>
            </div>
            <div class="card__body">
                @if ($unresolvedIssues->isEmpty() && $resolvedIssues->isEmpty())
                    <div class="alert alert--success" role="status">
                        <span class="alert__icon"><x-icon name="check" :size="18" /></span>
                        <span class="alert__content">
                            <span class="alert__body">هیچ خطا یا هشداری برای پیش‌بررسی ثبت نشده است.</span>
                        </span>
                    </div>
                @else
                    <h3 class="field__label">خطاهای مسدودکننده</h3>
                    @if ($unresolvedErrors->isEmpty())
                        <p class="card__meta">—</p>
                    @else
                        <ul class="status-list payroll-issue-list" role="list">
                            @foreach ($unresolvedErrors as $issue)
                                <li class="payroll-issue">
                                    <span class="status status--danger">
                                        <span class="status__dot" aria-hidden="true"></span>
                                        خطا
                                    </span>
                                    <div class="payroll-issue__body">
                                        <p>{{ $issue->message_fa }}</p>
                                        <p class="card__meta">
                                            منبع: {{ $issue->entity_label }}
                                            · <code class="ltr">{{ $issue->code }}</code>
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <h3 class="field__label">هشدارها</h3>
                    @if ($unresolvedWarnings->isEmpty())
                        <p class="card__meta">—</p>
                    @else
                        <ul class="status-list payroll-issue-list" role="list">
                            @foreach ($unresolvedWarnings as $issue)
                                <li class="payroll-issue">
                                    <span class="status status--warning">
                                        <span class="status__dot" aria-hidden="true"></span>
                                        هشدار
                                    </span>
                                    <div class="payroll-issue__body">
                                        <p>{{ $issue->message_fa }}</p>
                                        <p class="card__meta">
                                            منبع: {{ $issue->entity_label }}
                                            · <code class="ltr">{{ $issue->code }}</code>
                                        </p>

                                        @if ($canManage && $issue->acknowledged_at === null)
                                            <form
                                                method="POST"
                                                action="{{ route('payroll.warnings.acknowledge', [$run, $issue]) }}"
                                                class="payroll-ack-form"
                                            >
                                                @csrf
                                                @method('POST')
                                                <div class="field">
                                                    <label class="field__label" for="warning-reason-{{ $issue->id }}">دلیل تأیید هشدار</label>
                                                    <input
                                                        id="warning-reason-{{ $issue->id }}"
                                                        name="reason"
                                                        type="text"
                                                        maxlength="500"
                                                        class="input"
                                                        value="{{ old('reason') }}"
                                                        required
                                                        @error('reason') aria-invalid="true" aria-describedby="warning-reason-{{ $issue->id }}-error" @enderror
                                                    >
                                                    @error('reason')
                                                        <p class="field__error" id="warning-reason-{{ $issue->id }}-error">{{ $message }}</p>
                                                    @enderror
                                                </div>
                                                <button type="submit" class="btn btn--secondary btn--sm">
                                                    تأیید هشدار
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($resolvedIssues->isNotEmpty())
                        <h3 class="field__label">موارد رفع‌شده</h3>
                        <ul class="status-list payroll-issue-list" role="list">
                            @foreach ($resolvedIssues as $issue)
                                <li class="payroll-issue">
                                    <span class="status status--neutral">
                                        <span class="status__dot" aria-hidden="true"></span>
                                        {{ $issue->severity === 'error' ? 'خطا' : 'هشدار' }}
                                    </span>
                                    <div class="payroll-issue__body">
                                        <p>{{ $issue->message_fa }}</p>
                                        <p class="card__meta">
                                            منبع: {{ $issue->entity_label }}
                                            · <code class="ltr">{{ $issue->code }}</code>
                                        </p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </div>
        </section>

        <section class="card payroll-actions" aria-labelledby="actions-title">
            <div class="card__header">
                <h2 class="card__title" id="actions-title">
                    <x-icon name="settings" :size="18" />
                    عملیات دورهٔ حقوق
                </h2>
            </div>
            <div class="card__body">
                @php $hasActions = false; @endphp

                @if (in_array($status, ['draft', 'preflight_failed'], true))
                    @if ($canManage)
                        @php $hasActions = true; @endphp
                        <form method="POST" action="{{ route('payroll.runs.calculate', $run) }}" class="payroll-action-form">
                            @csrf
                            @method('POST')
                            <input type="hidden" name="expected_version" value="{{ $run->version }}">
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="activity" :size="18" />
                                محاسبهٔ حقوق
                            </button>
                        </form>
                    @endif
                @elseif ($status === 'calculated')
                    @if ($canManage)
                        @php $hasActions = true; @endphp
                        <form method="POST" action="{{ route('payroll.runs.review', $run) }}" class="payroll-action-form">
                            @csrf
                            @method('POST')
                            <input type="hidden" name="expected_version" value="{{ $run->version }}">
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="check" :size="18" />
                                بازبینی دورهٔ حقوق
                            </button>
                        </form>

                        <form method="POST" action="{{ route('payroll.runs.void', $run) }}" class="payroll-action-form payroll-action-form--danger">
                            @csrf
                            @method('POST')
                            <input type="hidden" name="expected_version" value="{{ $run->version }}">
                            <div class="field">
                                <label class="field__label" for="void-reason">دلیل ابطال</label>
                                <input
                                    id="void-reason"
                                    name="reason"
                                    type="text"
                                    maxlength="500"
                                    class="input"
                                    value="{{ old('reason') }}"
                                    required
                                    @error('reason') aria-invalid="true" aria-describedby="void-reason-error" @enderror
                                >
                                @error('reason')
                                    <p class="field__error" id="void-reason-error">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn--danger">ابطال دورهٔ حقوق</button>
                        </form>
                    @endif
                @elseif ($status === 'reviewed')
                    @if ($canApprove)
                        @php $hasActions = true; @endphp
                        <form method="POST" action="{{ route('payroll.runs.approve', $run) }}" class="payroll-action-form">
                            @csrf
                            @method('POST')
                            <input type="hidden" name="expected_version" value="{{ $run->version }}">
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="check" :size="18" />
                                تأیید نهایی
                            </button>
                        </form>
                    @endif

                    @if ($canManage)
                        @php $hasActions = true; @endphp
                        <form method="POST" action="{{ route('payroll.runs.void', $run) }}" class="payroll-action-form payroll-action-form--danger">
                            @csrf
                            @method('POST')
                            <input type="hidden" name="expected_version" value="{{ $run->version }}">
                            <div class="field">
                                <label class="field__label" for="void-reason">دلیل ابطال</label>
                                <input
                                    id="void-reason"
                                    name="reason"
                                    type="text"
                                    maxlength="500"
                                    class="input"
                                    value="{{ old('reason') }}"
                                    required
                                    @error('reason') aria-invalid="true" aria-describedby="void-reason-error" @enderror
                                >
                                @error('reason')
                                    <p class="field__error" id="void-reason-error">{{ $message }}</p>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn--danger">ابطال دورهٔ حقوق</button>
                        </form>
                    @endif
                @elseif ($status === 'approved')
                    @if ($canApprove)
                        @php $hasActions = true; @endphp
                        <form method="POST" action="{{ route('payroll.runs.lock', $run) }}" class="payroll-action-form">
                            @csrf
                            @method('POST')
                            <input type="hidden" name="expected_version" value="{{ $run->version }}">
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="lock" :size="18" />
                                قفل دورهٔ حقوق
                            </button>
                        </form>
                    @endif
                @elseif ($status === 'locked')
                    @if ($run->superseded_by_run_id !== null)
                        @php $hasActions = true; @endphp
                        @if ($run->supersededBy !== null)
                            <a class="text-link" href="{{ route('payroll.runs.show', $run->supersededBy) }}">
                                مشاهدهٔ نسخهٔ جایگزین
                            </a>
                        @endif
                    @elseif ($canSupersede)
                        @php $hasActions = true; @endphp
                        <form method="POST" action="{{ route('payroll.runs.supersede', $run) }}" class="payroll-action-form">
                            @csrf
                            @method('POST')
                            <input type="hidden" name="expected_version" value="{{ $run->version }}">
                            <p class="field__hint">
                                نسخهٔ جایگزین، پیش‌نویس جدیدی از همین دورهٔ کارکرد می‌سازد و دورهٔ قفل‌شده را تغییر نمی‌دهد.
                            </p>
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="plus" :size="18" />
                                ایجاد نسخهٔ جایگزین
                            </button>
                        </form>
                    @endif
                @endif

                @if (! $hasActions)
                    <p class="card__meta">—</p>
                @endif
            </div>
        </section>

        <section class="card payroll-items" aria-labelledby="items-title">
            <div class="card__header">
                <h2 class="card__title" id="items-title">
                    <x-icon name="users" :size="18" />
                    اقلام حقوق کارکنان
                </h2>
                <span class="count-pill"><x-fa-num :value="$items->count()" /></span>
            </div>
            <div class="card__body card__body--flush">
                @if ($items->isEmpty())
                    <div class="empty-state empty-state--flush">
                        <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
                        <p>هیچ قلم حقوقی برای این دوره محاسبه نشده است.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="data-table payroll-items-table" role="table">
                            <caption class="visually-hidden">اقلام حقوق کارکنان</caption>
                            <thead>
                                <tr role="row">
                                    <th scope="col" role="columnheader">شمارهٔ کارمند</th>
                                    <th scope="col" role="columnheader">شناسهٔ قرارداد</th>
                                    <th scope="col" role="columnheader">جمع درآمد (ریال)</th>
                                    <th scope="col" role="columnheader">کسور (ریال)</th>
                                    <th scope="col" role="columnheader">قانونی (ریال)</th>
                                    <th scope="col" role="columnheader">خالص (ریال)</th>
                                    <th scope="col" role="columnheader">هزینهٔ کارفرما (ریال)</th>
                                    <th scope="col" role="columnheader">اثر انگشت</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $item)
                                    @php
                                        $itemChecksum = $item->checksum;
                                        $itemStatutory = (int) data_get($item->snapshot, 'totals.statutory_rial', 0);
                                    @endphp
                                    <tr role="row">
                                        <td role="cell">
                                            <span class="cell-label">شمارهٔ کارمند</span>
                                            <span>{{ $item->employee?->employee_no ?? '—' }}</span>
                                        </td>
                                        <td role="cell">
                                            <span class="cell-label">شناسهٔ قرارداد</span>
                                            <span><x-fa-num :value="$item->contract_id" /></span>
                                        </td>
                                        <td role="cell" class="num">
                                            <span class="cell-label">جمع درآمد (ریال)</span>
                                            <span><x-fa-num :value="number_format((int) $item->gross_rial)" /></span>
                                        </td>
                                        <td role="cell" class="num">
                                            <span class="cell-label">کسور (ریال)</span>
                                            <span><x-fa-num :value="number_format((int) $item->deduction_rial)" /></span>
                                        </td>
                                        <td role="cell" class="num">
                                            <span class="cell-label">قانونی (ریال)</span>
                                            <span><x-fa-num :value="number_format($itemStatutory)" /></span>
                                        </td>
                                        <td role="cell" class="num">
                                            <span class="cell-label">خالص (ریال)</span>
                                            <span><x-fa-num :value="number_format((int) $item->net_rial)" /></span>
                                        </td>
                                        <td role="cell" class="num">
                                            <span class="cell-label">هزینهٔ کارفرما (ریال)</span>
                                            <span><x-fa-num :value="number_format((int) $item->employer_cost_rial)" /></span>
                                        </td>
                                        <td role="cell">
                                            <span class="cell-label">اثر انگشت</span>
                                            @if ($itemChecksum !== null && $itemChecksum !== '')
                                                <span class="payroll-checksum ltr" title="{{ $itemChecksum }}">
                                                    {{ \Illuminate\Support\Str::limit($itemChecksum, 12, '…') }}
                                                </span>
                                            @else
                                                <span>—</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr class="payroll-item-details-row" role="row">
                                        <td colspan="8" role="cell">
                                            <details class="payroll-item-details">
                                                <summary>ردیف‌های محاسبه</summary>
                                                @if ($item->lines->isEmpty())
                                                    <p class="card__meta">—</p>
                                                @else
                                                    <div class="table-wrap">
                                                        <table class="data-table payroll-lines-table" role="table">
                                                            <caption class="visually-hidden">ردیف‌های محاسبه</caption>
                                                            <thead>
                                                                <tr role="row">
                                                                    <th scope="col" role="columnheader">کلید قاعده</th>
                                                                    <th scope="col" role="columnheader">دسته</th>
                                                                    <th scope="col" role="columnheader">مبلغ (ریال)</th>
                                                                    <th scope="col" role="columnheader">ترتیب</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($item->lines as $line)
                                                                    <tr role="row">
                                                                        <td role="cell">
                                                                            <span class="cell-label">کلید قاعده</span>
                                                                            <code class="ltr">{{ $line->rule_key }}</code>
                                                                        </td>
                                                                        <td role="cell">
                                                                            <span class="cell-label">دسته</span>
                                                                            <span>{{ $categoryLabels[$line->category] ?? $line->category }}</span>
                                                                        </td>
                                                                        <td role="cell" class="num">
                                                                            <span class="cell-label">مبلغ (ریال)</span>
                                                                            <span><x-fa-num :value="number_format((int) $line->amount_rial)" /></span>
                                                                        </td>
                                                                        <td role="cell">
                                                                            <span class="cell-label">ترتیب</span>
                                                                            <span><x-fa-num :value="$line->sort_order" /></span>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @endif
                                            </details>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="payroll-totals-row" role="row">
                                    <th scope="row" colspan="2">جمع کل</th>
                                    <td class="num"><x-fa-num :value="number_format((int) $totals['gross_rial'])" /></td>
                                    <td class="num"><x-fa-num :value="number_format((int) $totals['deduction_rial'])" /></td>
                                    <td class="num"><x-fa-num :value="number_format((int) $totals['statutory_rial'])" /></td>
                                    <td class="num"><x-fa-num :value="number_format((int) $totals['net_rial'])" /></td>
                                    <td class="num"><x-fa-num :value="number_format((int) $totals['employer_cost_rial'])" /></td>
                                    <td>—</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
