@extends('layouts.app')

@section('title', 'مرخصی‌ها — کابین حقوق و بیمه ۱۴۰۵')

@php
    $paidStatusLabels = [
        'paid' => 'با حقوق',
        'unpaid' => 'بدون حقوق',
        'unspecified' => 'نامشخص',
    ];
    $paidStatusTones = [
        'paid' => 'success',
        'unpaid' => 'neutral',
        'unspecified' => 'warning',
    ];
    $entryStatusLabels = [
        'pending' => 'در انتظار تأیید',
        'approved' => 'تأییدشده',
        'rejected' => 'ردشده',
        'cancelled' => 'لغوشده',
    ];
    $entryStatusTones = [
        'pending' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        'cancelled' => 'neutral',
    ];
    $hasFilters = $filters['employee_id'] !== null
        || $filters['status'] !== ''
        || $filters['from'] !== ''
        || $filters['to'] !== '';
@endphp

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <h1>مرخصی‌ها</h1>
            <p class="page-header__description">
                نوع مرخصی و درخواست‌های مرخصی همین شرکت. تعداد روزهای کاری هر درخواست از هفتهٔ کاری و تعطیلی‌های
                شرکت محاسبه می‌شود و هیچ قاعدهٔ قانونی دربارهٔ مرخصی با حقوق یا بدون حقوق در این نمونه اعمال نمی‌شود.
            </p>
        </div>
    </div>

    <div class="alert alert--info" role="note">
        <span class="alert__icon"><x-icon name="info" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">مرخصی هنوز روی کارکرد و حقوق اثر نمی‌گذارد</span>
            <span class="alert__body">
                این گام فقط ثبت و گردش تأیید درخواست‌های مرخصی است. اتصال مرخصی به کارکرد یا محاسبهٔ حقوق
                در گام‌های بعدی بررسی و مستند می‌شود.
            </span>
        </span>
    </div>

    @include('partials.errors')

    <div class="stack">
        @if ($canManage)
            <section class="card" aria-labelledby="leave-type-create-title">
                <div class="card__header">
                    <h2 class="card__title" id="leave-type-create-title">
                        <x-icon name="plus" :size="18" />
                        ثبت نوع مرخصی
                    </h2>
                </div>
                <div class="card__body">
                    <form method="POST" action="{{ route('leave.types.store') }}" class="form-grid form-grid--2">
                        @csrf
                        <div class="field">
                            <label class="field__label" for="name_fa">نام نوع مرخصی <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="name_fa"
                                name="name_fa"
                                class="input"
                                type="text"
                                maxlength="191"
                                value="{{ old('name_fa') }}"
                                required
                                @error('name_fa') aria-invalid="true" aria-describedby="name_fa-error" @enderror
                            >
                            @error('name_fa')
                                <p class="field__error" id="name_fa-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="code">کد نوع مرخصی <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="code"
                                name="code"
                                class="input ltr"
                                type="text"
                                maxlength="64"
                                dir="ltr"
                                placeholder="annual"
                                value="{{ old('code') }}"
                                required
                                @error('code') aria-invalid="true" aria-describedby="code-error" @enderror
                            >
                            @error('code')
                                <p class="field__error" id="code-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="paid_status">وضعیت حقوقی مرخصی</label>
                            <select
                                id="paid_status"
                                name="paid_status"
                                class="select"
                                @error('paid_status') aria-invalid="true" aria-describedby="paid_status-error" @enderror
                            >
                                @foreach ($paidStatusLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(old('paid_status', 'unspecified') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="field__hint">به‌صورت پیش‌فرض «نامشخص» است؛ تعیین با حقوق یا بدون حقوق تصمیم شرکت است.</p>
                            @error('paid_status')
                                <p class="field__error" id="paid_status-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <span class="field__label">تنظیمات</span>
                            <div class="checkbox-field">
                                <input
                                    id="requires_approval"
                                    name="requires_approval"
                                    type="checkbox"
                                    value="1"
                                    class="checkbox"
                                    @checked(old('requires_approval', true))
                                >
                                <label class="checkbox-field__label" for="requires_approval">نیاز به تأیید دارد</label>
                            </div>
                            <div class="checkbox-field">
                                <input
                                    id="is_active"
                                    name="is_active"
                                    type="checkbox"
                                    value="1"
                                    class="checkbox"
                                    @checked(old('is_active', true))
                                >
                                <label class="checkbox-field__label" for="is_active">فعال است</label>
                            </div>
                        </div>

                        <div class="form-grid__full">
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="check" :size="16" />
                                ثبت نوع مرخصی
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="card" aria-labelledby="leave-entry-create-title">
                <div class="card__header">
                    <h2 class="card__title" id="leave-entry-create-title">
                        <x-icon name="calendar" :size="18" />
                        ثبت درخواست مرخصی
                    </h2>
                </div>
                <div class="card__body">
                    @if ($employees->isEmpty() || $leaveTypes->isEmpty())
                        <div class="empty-state">
                            <span class="empty-state__icon"><x-icon name="alert" :size="22" /></span>
                            <h2>برای ثبت درخواست مرخصی ابتدا کارمند و نوع مرخصی لازم است</h2>
                            <p>حداقل یک کارمند و یک نوع مرخصی در همین شرکت ثبت کنید، سپس درخواست مرخصی را وارد نمایید.</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('leave.entries.store') }}" class="form-grid form-grid--2">
                            @csrf
                            <div class="field">
                                <label class="field__label" for="employee_id">کارمند <span class="required-mark" aria-hidden="true">*</span></label>
                                <select
                                    id="employee_id"
                                    name="employee_id"
                                    class="select"
                                    required
                                    @error('employee_id') aria-invalid="true" aria-describedby="employee_id-error" @enderror
                                >
                                    <option value="">انتخاب کنید</option>
                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}" @selected((string) old('employee_id') === (string) $employee->id)>{{ $employee->full_name }}</option>
                                    @endforeach
                                </select>
                                @error('employee_id')
                                    <p class="field__error" id="employee_id-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="field">
                                <label class="field__label" for="leave_type_id">نوع مرخصی <span class="required-mark" aria-hidden="true">*</span></label>
                                <select
                                    id="leave_type_id"
                                    name="leave_type_id"
                                    class="select"
                                    required
                                    @error('leave_type_id') aria-invalid="true" aria-describedby="leave_type_id-error" @enderror
                                >
                                    <option value="">انتخاب کنید</option>
                                    @foreach ($leaveTypes as $leaveType)
                                        <option value="{{ $leaveType->id }}" @selected((string) old('leave_type_id') === (string) $leaveType->id)>{{ $leaveType->name_fa }}</option>
                                    @endforeach
                                </select>
                                @error('leave_type_id')
                                    <p class="field__error" id="leave_type_id-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="field">
                                <label class="field__label" for="starts_on">تاریخ شروع (شمسی) <span class="required-mark" aria-hidden="true">*</span></label>
                                <input
                                    id="starts_on"
                                    name="starts_on"
                                    class="input ltr"
                                    type="text"
                                    inputmode="numeric"
                                    dir="ltr"
                                    placeholder="۱۴۰۴/۱۰/۱۵"
                                    value="{{ old('starts_on') }}"
                                    required
                                    @error('starts_on') aria-invalid="true" aria-describedby="starts_on-error" @enderror
                                >
                                @error('starts_on')
                                    <p class="field__error" id="starts_on-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="field">
                                <label class="field__label" for="ends_on">تاریخ پایان (شمسی) <span class="required-mark" aria-hidden="true">*</span></label>
                                <input
                                    id="ends_on"
                                    name="ends_on"
                                    class="input ltr"
                                    type="text"
                                    inputmode="numeric"
                                    dir="ltr"
                                    placeholder="۱۴۰۴/۱۰/۱۶"
                                    value="{{ old('ends_on') }}"
                                    required
                                    @error('ends_on') aria-invalid="true" aria-describedby="ends_on-error" @enderror
                                >
                                @error('ends_on')
                                    <p class="field__error" id="ends_on-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="field form-grid__full">
                                <label class="field__label" for="reason">توضیح (اختیاری)</label>
                                <textarea
                                    id="reason"
                                    name="reason"
                                    class="textarea"
                                    rows="2"
                                    maxlength="1000"
                                    @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror
                                >{{ old('reason') }}</textarea>
                                @error('reason')
                                    <p class="field__error" id="reason-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-grid__full">
                                <button type="submit" class="btn btn--primary">
                                    <x-icon name="check" :size="16" />
                                    ثبت درخواست مرخصی
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </section>
        @endif

        <section class="card" aria-labelledby="leave-types-title">
            <div class="card__header">
                <h2 class="card__title" id="leave-types-title">
                    <x-icon name="file" :size="18" />
                    انواع مرخصی
                    <span class="count-pill"><x-fa-num :value="$leaveTypes->count()" /></span>
                </h2>
                <span class="card__meta">وضعیت حقوقی مرخصی پیکربندی شرکت است و پیش‌فرض آن «نامشخص» است.</span>
            </div>

            @if ($leaveTypes->isEmpty())
                <div class="card__body">
                    <div class="empty-state">
                        <span class="empty-state__icon"><x-icon name="file" :size="22" /></span>
                        <h2>هنوز نوع مرخصی ثبت نشده است</h2>
                        <p>نوع مرخصی مانند مرخصی سالانه یا مرخصی بدون حقوق را با کد مشخص در همین شرکت تعریف کنید.</p>
                    </div>
                </div>
            @else
                <div class="table-wrap">
                    <table class="data-table" role="table">
                        <caption class="visually-hidden">انواع مرخصی این شرکت</caption>
                        <thead>
                            <tr>
                                <th scope="col">نام</th>
                                <th scope="col">کد</th>
                                <th scope="col">وضعیت حقوقی مرخصی</th>
                                <th scope="col">نیاز به تأیید</th>
                                <th scope="col">وضعیت</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($leaveTypes as $leaveType)
                                <tr>
                                    <td role="cell">{{ $leaveType->name_fa }}</td>
                                    <td role="cell"><span class="ltr">{{ $leaveType->code }}</span></td>
                                    <td role="cell">
                                        <span class="status status--{{ $paidStatusTones[$leaveType->paid_status] ?? 'neutral' }}">
                                            <span class="status__dot" aria-hidden="true"></span>
                                            {{ $paidStatusLabels[$leaveType->paid_status] ?? $leaveType->paid_status }}
                                        </span>
                                    </td>
                                    <td role="cell">{{ $leaveType->requires_approval ? 'بله' : 'خیر' }}</td>
                                    <td role="cell">
                                        <span class="status status--{{ $leaveType->is_active ? 'success' : 'neutral' }}">
                                            <span class="status__dot" aria-hidden="true"></span>
                                            {{ $leaveType->is_active ? 'فعال' : 'غیرفعال' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card" aria-labelledby="leave-entries-title">
            <div class="card__header">
                <h2 class="card__title" id="leave-entries-title">
                    <x-icon name="calendar" :size="18" />
                    درخواست‌های مرخصی
                    <span class="count-pill"><x-fa-num :value="$entries->total()" /></span>
                </h2>
            </div>

            <div class="card__body">
                <form method="GET" action="{{ route('leave.index') }}" class="filter-bar" role="search">
                    <div class="field">
                        <label class="field__label" for="filter-employee">کارمند</label>
                        <select id="filter-employee" name="employee_id" class="select">
                            <option value="">همه</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected((string) $filters['employee_id'] === (string) $employee->id)>{{ $employee->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="field__label" for="filter-status">وضعیت</label>
                        <select id="filter-status" name="status" class="select">
                            <option value="">همه</option>
                            @foreach ($entryStatusLabels as $value => $label)
                                <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="field__label" for="filter-from">از تاریخ (شمسی)</label>
                        <input
                            id="filter-from"
                            name="from"
                            class="input ltr"
                            type="text"
                            inputmode="numeric"
                            dir="ltr"
                            placeholder="۱۴۰۴/۱۰/۰۱"
                            value="{{ $filters['from'] }}"
                        >
                    </div>
                    <div class="field">
                        <label class="field__label" for="filter-to">تا تاریخ (شمسی)</label>
                        <input
                            id="filter-to"
                            name="to"
                            class="input ltr"
                            type="text"
                            inputmode="numeric"
                            dir="ltr"
                            placeholder="۱۴۰۴/۱۰/۳۰"
                            value="{{ $filters['to'] }}"
                        >
                    </div>
                    <button type="submit" class="btn btn--secondary">اعمال فیلتر</button>
                    @if ($hasFilters)
                        <a class="btn btn--ghost" href="{{ route('leave.index') }}">پاک کردن</a>
                    @endif
                </form>
            </div>

            @if ($entries->isEmpty())
                <div class="card__body">
                    <div class="empty-state">
                        <span class="empty-state__icon"><x-icon name="calendar" :size="22" /></span>
                        <h2>{{ $hasFilters ? 'درخواستی با این فیلترها یافت نشد' : 'هنوز درخواست مرخصی ثبت نشده است' }}</h2>
                        <p>پس از ثبت، هر درخواست در انتظار تأیید است تا مالک یا تأییدکنندهٔ مجاز دربارهٔ آن تصمیم بگیرد.</p>
                    </div>
                </div>
            @else
                <div class="table-wrap">
                    <table class="data-table" role="table">
                        <caption class="visually-hidden">درخواست‌های مرخصی این شرکت</caption>
                        <thead>
                            <tr>
                                <th scope="col">کارمند</th>
                                <th scope="col">نوع مرخصی</th>
                                <th scope="col">از تاریخ</th>
                                <th scope="col">تا تاریخ</th>
                                <th scope="col">روزهای کاری</th>
                                <th scope="col">وضعیت</th>
                                <th scope="col">توضیح</th>
                                <th scope="col">عملیات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($entries as $entry)
                                @php
                                    $isPending = $entry->status === 'pending';
                                    $canDecide = $isPending && $canApprove;
                                    $canEditEntry = $isPending && $canManage;
                                    $canCancelEntry = in_array($entry->status, ['pending', 'approved'], true) && $canManage;
                                    $hasActions = $canEditEntry || $canDecide || $canCancelEntry;
                                @endphp
                                <tr>
                                    <td role="cell">
                                        <span class="cell-label">کارمند</span>
                                        {{ $entry->employee?->full_name ?? '—' }}
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">نوع مرخصی</span>
                                        {{ $entry->leaveType?->name_fa ?? '—' }}
                                    </td>
                                    <td role="cell" class="num">
                                        <span class="cell-label">از تاریخ</span>
                                        <x-fa-num :value="\App\Support\Jalali::date($entry->starts_on)" />
                                    </td>
                                    <td role="cell" class="num">
                                        <span class="cell-label">تا تاریخ</span>
                                        <x-fa-num :value="\App\Support\Jalali::date($entry->ends_on)" />
                                    </td>
                                    <td role="cell" class="num">
                                        <span class="cell-label">روزهای کاری</span>
                                        <x-fa-num :value="$entry->working_days" />
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">وضعیت</span>
                                        <span class="status status--{{ $entryStatusTones[$entry->status] ?? 'neutral' }}">
                                            <span class="status__dot" aria-hidden="true"></span>
                                            {{ $entryStatusLabels[$entry->status] ?? $entry->status }}
                                        </span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">توضیح</span>
                                        {{ $entry->reason ?: '—' }}
                                    </td>
                                    <td role="cell" class="table-actions-cell">
                                        <span class="cell-label">عملیات</span>
                                        @if ($hasActions)
                                            <div class="table-actions">
                                                @if ($canEditEntry)
                                                    <a class="text-link" href="{{ route('leave.entries.edit', $entry) }}">ویرایش</a>
                                                @endif
                                                @if ($canDecide)
                                                    <form
                                                        method="POST"
                                                        action="{{ route('leave.entries.approve', $entry) }}"
                                                        @submit="if (!window.confirm(@js('درخواست مرخصی '.($entry->employee?->full_name ?? '').' تأیید شود؟'))) $event.preventDefault()"
                                                    >
                                                        @csrf
                                                        <button type="submit" class="btn btn--primary btn--sm">تأیید</button>
                                                    </form>
                                                    <form
                                                        method="POST"
                                                        action="{{ route('leave.entries.reject', $entry) }}"
                                                        @submit="if (!window.confirm(@js('درخواست مرخصی '.($entry->employee?->full_name ?? '').' رد شود؟'))) $event.preventDefault()"
                                                    >
                                                        @csrf
                                                        <button type="submit" class="btn btn--danger btn--sm">رد</button>
                                                    </form>
                                                @endif
                                                @if ($canCancelEntry)
                                                    <form
                                                        method="POST"
                                                        action="{{ route('leave.entries.cancel', $entry) }}"
                                                        @submit="if (!window.confirm(@js('درخواست مرخصی '.($entry->employee?->full_name ?? '').' لغو شود؟ این اقدام در سابقهٔ حسابرسی ثبت می‌شود.'))) $event.preventDefault()"
                                                    >
                                                        @csrf
                                                        <button type="submit" class="btn btn--secondary btn--sm">لغو</button>
                                                    </form>
                                                @endif
                                            </div>
                                        @else
                                            <span>—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @include('partials.pagination', ['paginator' => $entries])
            @endif
        </section>
    </div>
@endsection
