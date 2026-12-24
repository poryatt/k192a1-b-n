@extends('layouts.app')

@section('title', 'آمادگی حقوق — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    @if ($period === null)
        <div class="page-header">
            <div class="page-header__text">
                <h1>آمادگی حقوق</h1>
                <p class="page-header__description">
                    دورهٔ ماهانه را انتخاب کنید تا مبناهای قانونی آن تأیید و پیش‌بررسی شود.
                </p>
            </div>
        </div>

        @if ($periods->isEmpty())
            <div class="empty-state">
                <span class="empty-state__icon"><x-icon name="shield" :size="22" /></span>
                <h2>هنوز دورهٔ کارکردی ساخته نشده است</h2>
                <p>برای شروع، ابتدا از صفحهٔ کارکرد و حضور یک دورهٔ ماهانه بسازید.</p>
                @if ($canViewAttendance)
                    <div class="empty-state__actions">
                        <a class="btn btn--primary" href="{{ route('attendance.periods.index') }}">رفتن به کارکرد و حضور</a>
                    </div>
                @endif
            </div>
        @else
            <div class="table-surface">
                <div class="table-toolbar">
                    <h2 class="table-toolbar__title">
                        <x-icon name="shield" :size="16" />
                        آمادگی حقوق دوره‌ها
                        <span class="count-pill"><x-fa-num :value="$periods->total()" /></span>
                    </h2>
                    <span class="card__meta">
                        صفحهٔ <x-fa-num :value="$periods->currentPage()" /> از <x-fa-num :value="$periods->lastPage()" />
                    </span>
                </div>

                <div class="table-wrap">
                    <table class="data-table" role="table">
                        <caption class="visually-hidden">فهرست دوره‌های آمادگی حقوق</caption>
                        <thead>
                            <tr role="row">
                                <th scope="col" role="columnheader">دوره</th>
                                <th scope="col" role="columnheader">بازهٔ تاریخ</th>
                                <th scope="col" role="columnheader">وضعیت تأیید مبنا</th>
                                <th scope="col" role="columnheader">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($periods as $rowPeriod)
                                @php
                                    $confirmed = $confirmations->has($rowPeriod->id);
                                @endphp
                                <tr role="row">
                                    <td role="cell">
                                        <span class="cell-label">دوره</span>
                                        <span class="cell-primary">
                                            <a class="cell-primary__title" href="{{ route('payroll.readiness.show', $rowPeriod) }}">
                                                {{ $rowPeriod->label() }}
                                            </a>
                                        </span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">بازهٔ تاریخ</span>
                                        <span>
                                            <x-fa-num :value="\App\Support\Jalali::date($rowPeriod->start_date)" />
                                            تا
                                            <x-fa-num :value="\App\Support\Jalali::date($rowPeriod->end_date)" />
                                        </span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">وضعیت تأیید مبنا</span>
                                        <span class="status status--{{ $confirmed ? 'success' : 'warning' }}">
                                            <span class="status__dot" aria-hidden="true"></span>
                                            {{ $confirmed ? 'تأییدشده' : 'تأییدنشده' }}
                                        </span>
                                    </td>
                                    <td role="cell" class="table-actions-cell">
                                        <span class="cell-label">عملیات</span>
                                        <span class="table-actions">
                                            <a class="text-link" href="{{ route('payroll.readiness.show', $rowPeriod) }}" aria-label="بررسی آمادگی {{ $rowPeriod->label() }}">
                                                بررسی آمادگی
                                            </a>
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    @include('partials.pagination', ['paginator' => $periods])
                </div>
            </div>
        @endif
    @else
        @php
            $basis = $confirmation?->basis_json ?? [];
            $pendingDecision = $basis['pending_notification_bonus'] ?? ($basis['pending_notification_bonus_decision'] ?? null);
            $pendingSource = $basis['pending_notification_bonus_source'] ?? null;
            $hasOptions = $options !== [];
        @endphp

        <nav class="breadcrumb" aria-label="مسیر صفحه">
            <a href="{{ route('payroll.readiness.index') }}">بازگشت به فهرست دوره‌ها</a>
            <x-icon name="chevron-left" :size="14" />
            <span aria-current="page">{{ $period->label() }}</span>
        </nav>

        <div class="page-header">
            <div class="page-header__text">
                <h1>آمادگی حقوق</h1>
                <p class="page-header__description">{{ $period->label() }}</p>
            </div>
        </div>

        <div class="stack">
            <div class="alert alert--info" role="note">
                <span class="alert__icon"><x-icon name="info" :size="18" /></span>
                <span class="alert__content">
                    <span class="alert__body">
                        هیچ مقدار قانونی در کد برنامه ثبت نشده است؛ همهٔ گزینه‌ها از بستهٔ قواعد مؤثر برای تاریخ شروع دوره خوانده می‌شوند.
                    </span>
                </span>
            </div>

            @if ($packError !== null)
                <div class="alert alert--danger" role="alert">
                    <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
                    <span class="alert__content">
                        <span class="alert__title">بستهٔ قواعد مؤثر در دسترس نیست</span>
                        <span class="alert__body">{{ $packError }}</span>
                    </span>
                </div>
            @endif

            <section class="card" aria-labelledby="basis-options-title">
                <div class="card__header">
                    <h2 class="card__title" id="basis-options-title">
                        <x-icon name="shield" :size="18" />
                        مبناهای قانونی دوره
                    </h2>
                </div>
                <div class="card__body">
                    @if ($hasOptions)
                        <h3 class="field__label">مبنای مسکن</h3>
                        <div class="stat-grid">
                            @foreach ($options['housing_basis'] as $option)
                                <div class="stat-card">
                                    <div class="stat-card__top">
                                        <span class="stat-card__label">{{ $option['label_fa'] }}</span>
                                    </div>
                                    <p class="card__meta">منبع: {{ $option['source_reference'] }}</p>
                                    <p class="card__meta">
                                        اثر ریالی:
                                        <x-fa-num :value="number_format((int) $option['rial_impact_rial'])" />
                                        ریال
                                    </p>
                                </div>
                            @endforeach
                        </div>

                        <h3 class="field__label">مبنای کل بیمه (list_total_basis)</h3>
                        <div class="stat-grid">
                            @foreach ($options['list_total_basis'] as $option)
                                <div class="stat-card">
                                    <div class="stat-card__top">
                                        <span class="stat-card__label">{{ $option['label_fa'] }}</span>
                                    </div>
                                    <p class="card__meta">منبع: {{ $option['source_reference'] }}</p>
                                    <p class="card__meta">
                                        اثر ریالی:
                                        <x-fa-num :value="number_format((int) $option['rial_impact_rial'])" />
                                        ریال
                                    </p>
                                </div>
                            @endforeach
                        </div>

                        <h3 class="field__label">سیاست گردکردن</h3>
                        <div class="stat-grid">
                            @foreach ($options['rounding_policy'] as $option)
                                <div class="stat-card">
                                    <div class="stat-card__top">
                                        <span class="stat-card__label">{{ $option['label_fa'] }}</span>
                                    </div>
                                    <p class="card__meta">منبع: {{ $option['source_reference'] }}</p>
                                    <p class="card__meta">
                                        اثر ریالی:
                                        <x-fa-num :value="number_format((int) $option['rial_impact_rial'])" />
                                        ریال
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            @if ($confirmation !== null)
                <section class="card" aria-labelledby="confirmation-title">
                    <div class="card__header">
                        <h2 class="card__title" id="confirmation-title">
                            <x-icon name="check" :size="18" />
                            تأیید ثبت‌شدهٔ مبناهای قانونی
                        </h2>
                        <span class="status status--success">
                            <span class="status__dot" aria-hidden="true"></span>
                            تأییدشده
                        </span>
                    </div>
                    <div class="card__body">
                        <ul class="status-list" role="list">
                            <li>
                                <span>
                                    <strong>اثر انگشت تأیید:</strong>
                                    <span class="ltr">{{ $confirmation->checksum }}</span>
                                </span>
                            </li>
                            <li>
                                <span>
                                    <strong>زمان تأیید:</strong>
                                    <x-fa-num :value="\App\Support\Jalali::dateTime($confirmation->confirmed_at)" />
                                </span>
                            </li>
                            <li>
                                <span>
                                    <strong>مبنای مسکن:</strong>
                                    {{ $basis['housing_basis'] ?? '—' }}
                                    @if (($basis['housing_custom_rial'] ?? null) !== null)
                                        (<x-fa-num :value="number_format((int) $basis['housing_custom_rial'])" /> ریال)
                                    @endif
                                </span>
                            </li>
                            <li>
                                <span>
                                    <strong>مبنای کل بیمه:</strong>
                                    {{ $basis['list_total_basis'] ?? '—' }}
                                </span>
                            </li>
                            <li>
                                <span>
                                    <strong>سیاست گردکردن:</strong>
                                    {{ $basis['rounding_policy'] ?? '—' }}
                                </span>
                            </li>
                            <li>
                                <span>
                                    <strong>پاداش اطلاعیهٔ معلق:</strong>
                                    {{ $pendingDecision === 'include' ? 'با منبع تأییدشده اعمال شود' : 'اعمال نشود' }}
                                    @if ($pendingDecision === 'include')
                                        — منبع: {{ $pendingSource }}
                                    @endif
                                </span>
                            </li>
                        </ul>
                    </div>
                </section>
            @endif

            @if ($canManage && $hasOptions)
                <section class="card" aria-labelledby="confirm-form-title">
                    <div class="card__header">
                        <h2 class="card__title" id="confirm-form-title">
                            <x-icon name="lock" :size="18" />
                            انتخاب و تأیید مبناهای قانونی
                        </h2>
                    </div>
                    <div class="card__body">
                        @include('partials.errors')

                        <form method="POST" action="{{ route('payroll.readiness.confirm', $period) }}" class="stack--sm">
                            @csrf

                            <fieldset class="field">
                                <legend class="field__label">مبنای مسکن</legend>
                                @foreach ($options['housing_basis'] as $option)
                                    <div class="checkbox-field">
                                        <input
                                            id="housing-basis-{{ $option['code'] }}"
                                            type="radio"
                                            name="housing_basis"
                                            value="{{ $option['code'] }}"
                                            class="checkbox"
                                            @checked(old('housing_basis') === $option['code'])
                                        >
                                        <label class="checkbox-field__label" for="housing-basis-{{ $option['code'] }}">
                                            {{ $option['label_fa'] }}
                                            <span class="card__meta">
                                                منبع: {{ $option['source_reference'] }}
                                                · اثر ریالی: <x-fa-num :value="number_format((int) $option['rial_impact_rial'])" /> ریال
                                            </span>
                                        </label>
                                    </div>
                                @endforeach
                            </fieldset>

                            <div class="field">
                                <label class="field__label" for="housing_custom_rial">مبلغ سفارشی مبنای مسکن (ریال)</label>
                                <input
                                    id="housing_custom_rial"
                                    name="housing_custom_rial"
                                    type="number"
                                    min="0"
                                    step="1"
                                    class="input ltr"
                                    value="{{ old('housing_custom_rial') }}"
                                    @error('housing_custom_rial') aria-invalid="true" aria-describedby="housing_custom_rial-error" @enderror
                                >
                                @error('housing_custom_rial')
                                    <p class="field__error" id="housing_custom_rial-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <fieldset class="field">
                                <legend class="field__label">مبنای کل بیمه (list_total_basis)</legend>
                                @foreach ($options['list_total_basis'] as $option)
                                    <div class="checkbox-field">
                                        <input
                                            id="list-total-basis-{{ $option['code'] }}"
                                            type="radio"
                                            name="list_total_basis"
                                            value="{{ $option['code'] }}"
                                            class="checkbox"
                                            @checked(old('list_total_basis') === $option['code'])
                                        >
                                        <label class="checkbox-field__label" for="list-total-basis-{{ $option['code'] }}">
                                            {{ $option['label_fa'] }}
                                            <span class="card__meta">
                                                منبع: {{ $option['source_reference'] }}
                                                · اثر ریالی: <x-fa-num :value="number_format((int) $option['rial_impact_rial'])" /> ریال
                                            </span>
                                        </label>
                                    </div>
                                @endforeach
                            </fieldset>

                            <fieldset class="field">
                                <legend class="field__label">سیاست گردکردن</legend>
                                @foreach ($options['rounding_policy'] as $option)
                                    <div class="checkbox-field">
                                        <input
                                            id="rounding-policy-{{ $option['code'] }}"
                                            type="radio"
                                            name="rounding_policy"
                                            value="{{ $option['code'] }}"
                                            class="checkbox"
                                            @checked(old('rounding_policy') === $option['code'])
                                        >
                                        <label class="checkbox-field__label" for="rounding-policy-{{ $option['code'] }}">
                                            {{ $option['label_fa'] }}
                                            <span class="card__meta">
                                                منبع: {{ $option['source_reference'] }}
                                                · اثر ریالی: <x-fa-num :value="number_format((int) $option['rial_impact_rial'])" /> ریال
                                            </span>
                                        </label>
                                    </div>
                                @endforeach
                            </fieldset>

                            <fieldset class="field">
                                <legend class="field__label">پاداش اطلاعیهٔ معلق</legend>
                                <div class="checkbox-field">
                                    <input
                                        id="pending-bonus-exclude"
                                        type="radio"
                                        name="pending_bonus_decision"
                                        value="exclude"
                                        class="checkbox"
                                        @checked(old('pending_bonus_decision') === 'exclude')
                                    >
                                    <label class="checkbox-field__label" for="pending-bonus-exclude">اعمال نشود</label>
                                </div>
                                <div class="checkbox-field">
                                    <input
                                        id="pending-bonus-include"
                                        type="radio"
                                        name="pending_bonus_decision"
                                        value="include"
                                        class="checkbox"
                                        @checked(old('pending_bonus_decision') === 'include')
                                    >
                                    <label class="checkbox-field__label" for="pending-bonus-include">با منبع تأییدشده اعمال شود</label>
                                </div>
                            </fieldset>

                            <div class="field">
                                <label class="field__label" for="pending_bonus_source">منبع تأییدشدهٔ پاداش اطلاعیهٔ معلق</label>
                                <input
                                    id="pending_bonus_source"
                                    name="pending_bonus_source"
                                    type="text"
                                    maxlength="200"
                                    class="input"
                                    value="{{ old('pending_bonus_source') }}"
                                    @error('pending_bonus_source') aria-invalid="true" aria-describedby="pending_bonus_source-error" @enderror
                                >
                                @error('pending_bonus_source')
                                    <p class="field__error" id="pending_bonus_source-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="field">
                                <label class="field__label" for="reason">دلیل یا یادداشت تأیید (اختیاری)</label>
                                <input
                                    id="reason"
                                    name="reason"
                                    type="text"
                                    maxlength="255"
                                    class="input"
                                    value="{{ old('reason') }}"
                                    @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror
                                >
                                @error('reason')
                                    <p class="field__error" id="reason-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <p class="field__hint">
                                تا زمانی که گزینه‌ها را صریحاً انتخاب نکنید، هیچ مبنای پیش‌فرضی ثبت نمی‌شود.
                            </p>

                            <button type="submit" class="btn btn--primary">
                                <x-icon name="check" :size="18" />
                                ثبت و تأیید مبناهای قانونی
                            </button>
                        </form>
                    </div>
                </section>
            @endif

            @if (! $canManage)
                <div class="alert alert--info" role="note">
                    <span class="alert__icon"><x-icon name="info" :size="18" /></span>
                    <span class="alert__content">
                        <span class="alert__body">برای تأیید مبناهای قانونی به دسترسی مدیریت حقوق نیاز دارید.</span>
                    </span>
                </div>
            @endif

            <section class="card" aria-labelledby="preflight-title">
                <div class="card__header">
                    <h2 class="card__title" id="preflight-title">
                        <x-icon name="shield" :size="18" />
                        پیش‌بررسی دوره
                    </h2>
                </div>
                <div class="card__body">
                    <p class="card__meta">
                        خطاهای مسدودکننده:
                        <x-fa-num :value="$issueCounts['error'] ?? 0" />
                        · هشدارها:
                        <x-fa-num :value="$issueCounts['warning'] ?? 0" />
                    </p>

                    @if ($issues === [])
                        <div class="alert alert--success" role="status">
                            <span class="alert__icon"><x-icon name="check" :size="18" /></span>
                            <span class="alert__content">
                                <span class="alert__body">هیچ خطا یا هشداری یافت نشد.</span>
                            </span>
                        </div>
                    @else
                        <h3 class="field__label">خطاهای مسدودکننده</h3>
                        @if (($issueCounts['error'] ?? 0) === 0)
                            <p class="card__meta">—</p>
                        @else
                            <ul class="status-list" role="list">
                                @foreach ($issues as $issue)
                                    @continue($issue['severity'] !== 'error')
                                    <li>
                                        <x-icon name="alert" :size="16" />
                                        <span>
                                            {{ $issue['message_fa'] }}
                                            <code class="ltr">{{ $issue['code'] }}</code>
                                            — منبع: {{ $issue['entity_label'] }} #{{ $issue['entity_id'] }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <h3 class="field__label">هشدارها (نیازمند تأیید پیش از خروجی)</h3>
                        @if (($issueCounts['warning'] ?? 0) === 0)
                            <p class="card__meta">—</p>
                        @else
                            <ul class="status-list" role="list">
                                @foreach ($issues as $issue)
                                    @continue($issue['severity'] !== 'warning')
                                    <li>
                                        <x-icon name="info" :size="16" />
                                        <span>
                                            {{ $issue['message_fa'] }}
                                            <code class="ltr">{{ $issue['code'] }}</code>
                                            — منبع: {{ $issue['entity_label'] }} #{{ $issue['entity_id'] }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @endif
                </div>
            </section>
        </div>
    @endif
@endsection
