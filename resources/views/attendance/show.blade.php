@extends('layouts.app')

@section('title', 'کارکرد '.$period->label().' — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    @php
        $preflightTone = match ($preflight['status']) {
            'ready' => 'success',
            'warning' => 'warning',
            default => 'danger',
        };
        $preflightLabel = match ($preflight['status']) {
            'ready' => 'آماده برای گام بعد',
            'warning' => 'هشدار — نیازمند بررسی',
            default => 'مسدود',
        };
        $directionLabels = ['in' => 'ورود', 'out' => 'خروج'];
        $activeForm = old('_form');
    @endphp

    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('attendance.periods.index') }}">کارکرد و حضور</a>
        <x-icon name="chevron-left" :size="14" />
        <span aria-current="page">{{ $period->label() }}</span>
    </nav>

    <div class="stack">
        <section class="card" aria-labelledby="period-heading">
            <div class="profile-head">
                <div class="profile-head__text">
                    <h1 class="profile-head__name" id="period-heading">کارکرد {{ $period->label() }}</h1>
                    <div class="profile-head__meta">
                        <span class="status status--{{ $period->isOpen() ? 'success' : 'neutral' }}">
                            <span class="status__dot" aria-hidden="true"></span>
                            {{ $period->isOpen() ? 'دورهٔ باز' : 'دورهٔ بسته' }}
                        </span>
                        <span>
                            <x-fa-num :value="\App\Support\Jalali::date($period->start_date)" />
                            تا
                            <x-fa-num :value="\App\Support\Jalali::date($period->end_date)" />
                        </span>
                        <span>دادهٔ ساختگی · بدون محاسبهٔ حقوق</span>
                    </div>
                </div>
                <div class="profile-head__actions">
                    <a class="btn btn--secondary" href="{{ route('attendance.template') }}">
                        <x-icon name="file" :size="16" />
                        قالب CSV
                    </a>
                </div>
            </div>
        </section>

        {{-- Preflight --}}
        <section class="card" aria-labelledby="preflight-title">
            <div class="card__header">
                <h2 class="card__title" id="preflight-title">
                    <x-icon name="shield" :size="18" />
                    وضعیت پیش‌بررسی
                </h2>
                <span class="status status--{{ $preflightTone }}">
                    <span class="status__dot" aria-hidden="true"></span>
                    {{ $preflightLabel }}
                </span>
            </div>
            <div class="card__body">
                <p class="card__meta">
                    پیش‌بررسی فقط کامل بودن داده‌های کارکرد را می‌سنجد. نتیجهٔ «آماده» به معنی تأیید حقوق یا رعایت قوانین نیست.
                </p>

                <div class="stat-grid">
                    <div class="stat-card">
                        <div class="stat-card__top">
                            <span class="stat-card__label">روزهای کارکرد ثبت‌شده</span>
                            <span class="stat-card__icon"><x-icon name="calendar" :size="18" /></span>
                        </div>
                        <div class="stat-card__value"><x-fa-num :value="$preflight['counts']['attendance_days']" /></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card__top">
                            <span class="stat-card__label">تردد در صف اصلاح</span>
                            <span class="stat-card__icon"><x-icon name="alert" :size="18" /></span>
                        </div>
                        <div class="stat-card__value"><x-fa-num :value="$preflight['counts']['pending_punches']" /></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card__top">
                            <span class="stat-card__label">روزهای ناقص</span>
                            <span class="stat-card__icon"><x-icon name="clock" :size="18" /></span>
                        </div>
                        <div class="stat-card__value"><x-fa-num :value="$preflight['counts']['incomplete_days']" /></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-card__top">
                            <span class="stat-card__label">کارمندان فعال بدون روز کارکرد</span>
                            <span class="stat-card__icon"><x-icon name="users" :size="18" /></span>
                        </div>
                        <div class="stat-card__value"><x-fa-num :value="$preflight['counts']['employees_without_days']" /></div>
                    </div>
                </div>

                @if ($preflight['issues'] === [])
                    <div class="alert alert--success" role="status">
                        <span class="alert__icon"><x-icon name="check" :size="18" /></span>
                        <span class="alert__content">
                            <span class="alert__title">مشکلی در داده‌های کارکرد دیده نمی‌شود.</span>
                            <span class="alert__body">همهٔ روزهای ثبت‌شدهٔ این دوره ورود و خروج کامل دارند.</span>
                        </span>
                    </div>
                @else
                    <ul class="status-list" role="list">
                        @foreach ($preflight['issues'] as $issue)
                            <li>
                                <x-icon :name="$issue['severity'] === 'blocking' ? 'alert' : 'info'" :size="16" />
                                <span>
                                    <strong>{{ $issue['severity'] === 'blocking' ? 'بازدارنده:' : 'هشدار:' }}</strong>
                                    {{ $issue['message'] }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        @error('period')
            <div class="alert alert--danger" role="alert">
                <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
                <span class="alert__content">
                    <span class="alert__title">عملیات دوره انجام نشد</span>
                    <span class="alert__body">{{ $message }}</span>
                </span>
            </div>
        @enderror

        {{-- Period administration --}}
        @if ($canManage)
            <section class="card" aria-labelledby="period-admin-title">
                <div class="card__header">
                    <h2 class="card__title" id="period-admin-title">
                        <x-icon name="lock" :size="18" />
                        مدیریت دوره
                    </h2>
                </div>
                <div class="card__body">
                    @if ($period->isOpen())
                        <p class="card__meta">
                            بستن دوره، ورود فایل تازه، ابطال فایل و اصلاح روزهای کارکرد را متوقف می‌کند.
                            بستن فقط وقتی ممکن است که پیش‌بررسی هیچ مورد بازدارنده‌ای نداشته باشد.
                        </p>
                        <form
                            method="POST"
                            action="{{ route('attendance.periods.close', $period) }}"
                            x-data
                            @submit="if (!window.confirm(@js('دورهٔ '.$period->label().' بسته شود؟ پس از بستن، ورود فایل و اصلاح کارکرد تا بازگشایی مجاز نیست.'))) $event.preventDefault()"
                        >
                            @csrf
                            <button
                                type="submit"
                                class="btn btn--primary"
                                @disabled(! $preflight['can_proceed'])
                                @if (! $preflight['can_proceed']) aria-describedby="close-blocked-hint" @endif
                            >
                                <x-icon name="lock" :size="18" />
                                بستن دوره
                            </button>
                            @if (! $preflight['can_proceed'])
                                <p class="field__hint" id="close-blocked-hint">
                                    برای بستن دوره ابتدا موارد بازدارندهٔ پیش‌بررسی را برطرف کنید.
                                </p>
                            @endif
                        </form>
                    @else
                        <p class="card__meta">
                            این دوره بسته است و داده‌های آن در برابر تغییر محافظت می‌شود.
                            اگر اصلاح کارکرد لازم است، دوره را با دلیل ثبت‌شده بازگشایی کنید.
                        </p>
                        <details class="json-disclosure" @if (old('_form') === 'period.reopen') open @endif>
                            <summary>بازگشایی دوره</summary>
                            <form method="POST" action="{{ route('attendance.periods.reopen', $period) }}" class="stack--sm">
                                @csrf
                                <input type="hidden" name="_form" value="period.reopen">
                                <div class="field">
                                    <label class="field__label" for="reopen-reason">دلیل بازگشایی</label>
                                    <textarea
                                        id="reopen-reason"
                                        name="reason"
                                        class="input"
                                        rows="2"
                                        minlength="5"
                                        maxlength="200"
                                        required
                                        @if (old('_form') === 'period.reopen') aria-describedby="reopen-reason-error" @endif
                                    >{{ old('_form') === 'period.reopen' ? old('reason') : '' }}</textarea>
                                    @if (old('_form') === 'period.reopen')
                                        @error('reason')
                                            <p class="field__error" id="reopen-reason-error">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </div>
                                <button type="submit" class="btn btn--primary">بازگشایی با ثبت دلیل</button>
                            </form>
                        </details>
                    @endif
                </div>
            </section>
        @endif

        {{-- Import --}}
        @if ($canManage && $period->isOpen())
            <section class="card" aria-labelledby="import-title">
                <div class="card__header">
                    <h2 class="card__title" id="import-title">
                        <x-icon name="file" :size="18" />
                        ورود فایل تردد
                    </h2>
                </div>
                <div class="card__body">
                    @include('partials.errors')

                    <form method="POST" action="{{ route('attendance.periods.import', $period) }}" enctype="multipart/form-data" class="stack--sm">
                        @csrf
                        <div class="field">
                            <label class="field__label" for="file">فایل CSV کارکرد</label>
                            <input
                                id="file"
                                name="file"
                                type="file"
                                class="input"
                                accept=".csv,text/csv,text/plain"
                                required
                                @error('file') aria-invalid="true" aria-describedby="file-error" @enderror
                            >
                            <p class="field__hint">
                                ستون‌های موردنیاز: employee_no، work_date، check_in، check_out.
                                تاریخ شمسی مانند ۱۴۰۵/۰۹/۰۱ و ساعت ۲۴ساعته مانند 08:00 و 17:00.
                                اگر ساعت خروج کمتر از ساعت ورود باشد، خروج در روز بعد ثبت می‌شود.
                                حداکثر حجم ۲ مگابایت. ورود دوبارهٔ عین همان فایل مسدود می‌شود.
                            </p>
                            @error('file')
                                <p class="field__error" id="file-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="check" :size="18" />
                                بررسی و ثبت فایل
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        @elseif ($canManage && ! $period->isOpen())
            <div class="alert alert--info" role="note">
                <span class="alert__icon"><x-icon name="info" :size="18" /></span>
                <span class="alert__content">
                    <span class="alert__title">این دوره بسته است.</span>
                    <span class="alert__body">ورود فایل تازه و اصلاح تردد در دورهٔ بسته مجاز نیست.</span>
                </span>
            </div>
        @endif

        {{-- Pending correction queue --}}
        <section class="card" id="pending" aria-labelledby="pending-title">
            <div class="card__header">
                <h2 class="card__title" id="pending-title">
                    <x-icon name="alert" :size="18" />
                    صف اصلاح
                    <span class="count-pill"><x-fa-num :value="$pendingPunches->count()" /></span>
                </h2>
            </div>

            @if ($pendingPunches->isEmpty())
                <div class="card__body">
                    <p class="card__meta">ردیف بدون کارمند شناسایی‌شده‌ای در این دوره وجود ندارد.</p>
                </div>
            @else
                <div class="card__body">
                    <p class="card__meta">
                        این ردیف‌ها با شمارهٔ کارمندی ناشناخته وارد شده‌اند و تا زمان تصمیم شما در پیش‌بررسی بازدارنده می‌مانند.
                        برای هر ردیف یا کارمند درست را انتخاب کنید یا آن را با دلیل از کارکرد این دوره خارج کنید.
                    </p>
                </div>
                <div class="table-wrap">
                    <table class="data-table" role="table">
                        <caption class="visually-hidden">ترددهای در صف اصلاح</caption>
                        <thead>
                            <tr role="row">
                                <th scope="col" role="columnheader">شمارهٔ خام کارمندی</th>
                                <th scope="col" role="columnheader">تاریخ</th>
                                <th scope="col" role="columnheader">ساعت</th>
                                <th scope="col" role="columnheader">جهت</th>
                                <th scope="col" role="columnheader">ردیف فایل</th>
                                <th scope="col" role="columnheader">اصلاح</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingPunches as $punch)
                                <tr role="row">
                                    <td role="cell">
                                        <span class="cell-label">شمارهٔ خام کارمندی</span>
                                        <span class="ltr">{{ $punch->employee_no_raw }}</span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">تاریخ</span>
                                        <span><x-fa-num :value="\App\Support\Jalali::date($punch->work_date)" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">ساعت</span>
                                        <span class="ltr"><x-fa-num :value="\App\Support\Jalali::time($punch->punch_at, $companyTimezone) ?? '—'" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">جهت</span>
                                        <span>{{ $directionLabels[$punch->direction] ?? $punch->direction }}</span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">ردیف فایل</span>
                                        <span class="num"><x-fa-num :value="$punch->row_number" /></span>
                                    </td>
                                    <td role="cell" class="table-actions-cell">
                                        <span class="cell-label">اصلاح</span>
                                        @if ($canManage && $period->isOpen())
                                            <details class="json-disclosure">
                                                <summary>ثبت تصمیم</summary>
                                                <form method="POST" action="{{ route('attendance.punches.resolve', $punch) }}" class="stack--sm">
                                                    @csrf
                                                    <input type="hidden" name="_form" value="punch.resolve.{{ $punch->id }}">
                                                    <div class="field">
                                                        <label class="field__label" for="action-{{ $punch->id }}">اقدام</label>
                                                        <select id="action-{{ $punch->id }}" name="action" class="select" required>
                                                            <option value="assign" @selected(old('_form') === 'punch.resolve.'.$punch->id && old('action') === 'assign')>نسبت دادن به کارمند</option>
                                                            <option value="exclude" @selected(old('_form') === 'punch.resolve.'.$punch->id && old('action') === 'exclude')>خارج کردن از کارکرد</option>
                                                        </select>
                                                    </div>
                                                    <div class="field">
                                                        <label class="field__label" for="employee-{{ $punch->id }}">کارمند</label>
                                                        <select id="employee-{{ $punch->id }}" name="employee_id" class="select">
                                                            <option value="">انتخاب کنید</option>
                                                            @foreach ($employees as $employee)
                                                                <option value="{{ $employee->id }}" @selected(old('_form') === 'punch.resolve.'.$punch->id && (int) old('employee_id') === $employee->id)>
                                                                    {{ $employee->full_name }} — {{ $employee->employee_no }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="field">
                                                        <label class="field__label" for="reason-{{ $punch->id }}">دلیل اصلاح</label>
                                                        <textarea
                                                            id="reason-{{ $punch->id }}"
                                                            name="reason"
                                                            class="input"
                                                            rows="2"
                                                            minlength="5"
                                                            maxlength="200"
                                                            required
                                                            @if (old('_form') === 'punch.resolve.'.$punch->id) aria-describedby="reason-{{ $punch->id }}-error" @endif
                                                        >{{ old('_form') === 'punch.resolve.'.$punch->id ? old('reason') : '' }}</textarea>
                                                        @if (old('_form') === 'punch.resolve.'.$punch->id)
                                                            @error('reason')
                                                                <p class="field__error" id="reason-{{ $punch->id }}-error">{{ $message }}</p>
                                                            @enderror
                                                            @error('employee_id')
                                                                <p class="field__error">{{ $message }}</p>
                                                            @enderror
                                                        @endif
                                                    </div>
                                                    <button type="submit" class="btn btn--primary btn--sm">ثبت تصمیم</button>
                                                </form>
                                            </details>
                                        @else
                                            <span class="card__meta">فقط مشاهده</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Import batches --}}
        <section class="card" aria-labelledby="batches-title">
            <div class="card__header">
                <h2 class="card__title" id="batches-title">
                    <x-icon name="activity" :size="18" />
                    فایل‌های واردشده
                    <span class="count-pill"><x-fa-num :value="$batches->count()" /></span>
                </h2>
            </div>

            @if ($batches->isEmpty())
                <div class="card__body">
                    <p class="card__meta">هنوز فایلی برای این دوره وارد نشده است.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="data-table" role="table">
                        <caption class="visually-hidden">فایل‌های تردد واردشده در این دوره</caption>
                        <thead>
                            <tr role="row">
                                <th scope="col" role="columnheader">فایل</th>
                                <th scope="col" role="columnheader">زمان ورود</th>
                                <th scope="col" role="columnheader">کل ردیف‌ها</th>
                                <th scope="col" role="columnheader">پذیرفته</th>
                                <th scope="col" role="columnheader">در صف اصلاح</th>
                                <th scope="col" role="columnheader">رد شده</th>
                                <th scope="col" role="columnheader">وضعیت</th>
                                <th scope="col" role="columnheader">خطاهای ردیف</th>
                                <th scope="col" role="columnheader">اقدام</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($batches as $batch)
                                <tr role="row">
                                    <td role="cell">
                                        <span class="cell-label">فایل</span>
                                        <span class="cell-primary">
                                            <span class="cell-primary__title">{{ $batch->original_name }}</span>
                                            <span class="cell-primary__meta">{{ $batch->importer?->name ?? 'نامشخص' }}</span>
                                        </span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">زمان ورود</span>
                                        <span><x-fa-num :value="\App\Support\Jalali::dateTime($batch->created_at, $companyTimezone)" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">کل ردیف‌ها</span>
                                        <span class="num"><x-fa-num :value="$batch->total_rows" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">پذیرفته</span>
                                        <span class="num"><x-fa-num :value="$batch->accepted_rows" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">در صف اصلاح</span>
                                        <span class="num"><x-fa-num :value="$batch->pending_rows" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">رد شده</span>
                                        <span class="num"><x-fa-num :value="$batch->rejected_rows" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">وضعیت</span>
                                        @if ($batch->isVoided())
                                            <span class="status status--danger">
                                                <span class="status__dot" aria-hidden="true"></span>
                                                باطل‌شده
                                            </span>
                                            <span class="card__meta">
                                                دلیل: {{ $batch->void_reason }}
                                                @if ($batch->voider)
                                                    — {{ $batch->voider->name }}
                                                @endif
                                                @if ($batch->voided_at)
                                                    — <x-fa-num :value="\App\Support\Jalali::dateTime($batch->voided_at, $companyTimezone)" />
                                                @endif
                                            </span>
                                        @else
                                            <span class="status status--success">
                                                <span class="status__dot" aria-hidden="true"></span>
                                                فعال
                                            </span>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">خطاهای ردیف</span>
                                        @if (empty($batch->errors_json))
                                            <span class="card__meta">خطایی ثبت نشده</span>
                                        @else
                                            <details class="json-disclosure">
                                                <summary>مشاهدهٔ {{ \App\Support\Jalali::toPersianDigits((string) count($batch->errors_json)) }} خطا</summary>
                                                <ul class="status-list" role="list">
                                                    @foreach ($batch->errors_json as $error)
                                                        <li>
                                                            <x-icon name="alert" :size="16" />
                                                            <span>
                                                                <strong>ردیف <x-fa-num :value="$error['row']" />:</strong>
                                                                {{ $error['message'] }}
                                                                @if (! empty($error['employee_no']))
                                                                    <span class="ltr">({{ $error['employee_no'] }})</span>
                                                                @endif
                                                            </span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                    </td>
                                    <td role="cell" class="table-actions-cell">
                                        <span class="cell-label">اقدام</span>
                                        @if ($canManage && $period->isOpen() && ! $batch->isVoided())
                                            <details class="json-disclosure" @if (old('_form') === 'batch.void.'.$batch->id) open @endif>
                                                <summary>ابطال فایل</summary>
                                                <form
                                                    method="POST"
                                                    action="{{ route('attendance.batches.void', $batch) }}"
                                                    class="stack--sm"
                                                    x-data
                                                    @submit="if (!window.confirm(@js('فایل «'.$batch->original_name.'» باطل شود؟ ترددهای آن از کارکرد کنار گذاشته می‌شود اما سابقه و دلیل حفظ می‌ماند.'))) $event.preventDefault()"
                                                >
                                                    @csrf
                                                    <input type="hidden" name="_form" value="batch.void.{{ $batch->id }}">
                                                    <div class="field">
                                                        <label class="field__label" for="void-reason-{{ $batch->id }}">دلیل ابطال</label>
                                                        <textarea
                                                            id="void-reason-{{ $batch->id }}"
                                                            name="reason"
                                                            class="input"
                                                            rows="2"
                                                            minlength="5"
                                                            maxlength="200"
                                                            required
                                                            @if (old('_form') === 'batch.void.'.$batch->id) aria-describedby="void-reason-{{ $batch->id }}-error" @endif
                                                        >{{ old('_form') === 'batch.void.'.$batch->id ? old('reason') : '' }}</textarea>
                                                        @if (old('_form') === 'batch.void.'.$batch->id)
                                                            @error('reason')
                                                                <p class="field__error" id="void-reason-{{ $batch->id }}-error">{{ $message }}</p>
                                                            @enderror
                                                        @endif
                                                    </div>
                                                    <button type="submit" class="btn btn--danger btn--sm">ابطال با ثبت دلیل</button>
                                                </form>
                                            </details>
                                        @else
                                            <span class="card__meta">فقط مشاهده</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Daily attendance --}}
        <section class="card" aria-labelledby="days-title">
            <div class="card__header">
                <h2 class="card__title" id="days-title">
                    <x-icon name="calendar" :size="18" />
                    روزهای کارکرد ثبت‌شده
                    <span class="count-pill"><x-fa-num :value="$dayTotal" /></span>
                </h2>
            </div>

            @if ($attendanceDays->isEmpty())
                <div class="card__body">
                    <p class="card__meta">هنوز روز کارکردی از فایل‌های پذیرفته‌شده ساخته نشده است.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="data-table" role="table">
                        <caption class="visually-hidden">خلاصهٔ روزهای کارکرد کارمندان</caption>
                        <thead>
                            <tr role="row">
                                <th scope="col" role="columnheader">کارمند</th>
                                <th scope="col" role="columnheader">شمارهٔ کارمندی</th>
                                <th scope="col" role="columnheader">تاریخ</th>
                                <th scope="col" role="columnheader">ورود</th>
                                <th scope="col" role="columnheader">خروج</th>
                                <th scope="col" role="columnheader">تعداد تردد</th>
                                <th scope="col" role="columnheader">وضعیت</th>
                                <th scope="col" role="columnheader">اصلاح</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attendanceDays as $day)
                                <tr role="row">
                                    <td role="cell">
                                        <span class="cell-label">کارمند</span>
                                        <span class="cell-primary">
                                            <a class="cell-primary__title" href="{{ route('employees.show', $day->employee) }}">
                                                {{ $day->employee->full_name }}
                                            </a>
                                        </span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">شمارهٔ کارمندی</span>
                                        <span class="ltr">{{ $day->employee->employee_no }}</span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">تاریخ</span>
                                        <span><x-fa-num :value="\App\Support\Jalali::date($day->work_date)" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">ورود</span>
                                        <span class="ltr"><x-fa-num :value="\App\Support\Jalali::time($day->first_in_at, $companyTimezone) ?? '—'" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">خروج</span>
                                        <span class="ltr"><x-fa-num :value="\App\Support\Jalali::time($day->last_out_at, $companyTimezone) ?? '—'" /></span>
                                        @if ($day->last_out_at && $day->last_out_at->setTimezone($companyTimezone)->toDateString() !== $day->work_date->toDateString())
                                            <span class="card__meta">روز بعد</span>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">تعداد تردد</span>
                                        <span class="num"><x-fa-num :value="$day->punch_count" /></span>
                                    </td>
                                    <td role="cell">
                                        <span class="cell-label">وضعیت</span>
                                        <span class="status status--{{ $day->status === 'complete' ? 'success' : 'warning' }}">
                                            <span class="status__dot" aria-hidden="true"></span>
                                            {{ $day->status === 'complete' ? 'کامل' : 'ناقص' }}
                                        </span>
                                        @if ($day->isCorrected() && $day->correction)
                                            <span class="status status--info">
                                                <span class="status__dot" aria-hidden="true"></span>
                                                اصلاح‌شده
                                            </span>
                                            <span class="card__meta">
                                                {{ $day->correction->reason }}
                                                @if ($day->correction->corrector)
                                                    — {{ $day->correction->corrector->name }}
                                                @endif
                                            </span>
                                        @endif
                                    </td>
                                    <td role="cell" class="table-actions-cell">
                                        <span class="cell-label">اصلاح</span>
                                        @if ($canManage && $period->isOpen())
                                            <details class="json-disclosure" @if (old('_form') === 'day.correct.'.$day->id) open @endif>
                                                <summary>اصلاح ساعت‌های روز</summary>
                                                <form method="POST" action="{{ route('attendance.days.correct', [$period, $day]) }}" class="stack--sm">
                                                    @csrf
                                                    <input type="hidden" name="_form" value="day.correct.{{ $day->id }}">
                                                    @php
                                                        $formActive = old('_form') === 'day.correct.'.$day->id;
                                                        $firstInValue = $formActive
                                                            ? old('first_in')
                                                            : $day->first_in_at?->setTimezone($companyTimezone)->format('H:i');
                                                        $lastOutValue = $formActive
                                                            ? old('last_out')
                                                            : $day->last_out_at?->setTimezone($companyTimezone)->format('H:i');
                                                    @endphp
                                                    <div class="field">
                                                        <label class="field__label" for="first-in-{{ $day->id }}">ساعت ورود</label>
                                                        <input
                                                            id="first-in-{{ $day->id }}"
                                                            name="first_in"
                                                            type="time"
                                                            class="input ltr"
                                                            value="{{ $firstInValue }}"
                                                            required
                                                            @if ($formActive) aria-describedby="first-in-{{ $day->id }}-error" @endif
                                                        >
                                                        @if ($formActive)
                                                            @error('first_in')
                                                                <p class="field__error" id="first-in-{{ $day->id }}-error">{{ $message }}</p>
                                                            @enderror
                                                        @endif
                                                    </div>
                                                    <div class="field">
                                                        <label class="field__label" for="last-out-{{ $day->id }}">ساعت خروج</label>
                                                        <input
                                                            id="last-out-{{ $day->id }}"
                                                            name="last_out"
                                                            type="time"
                                                            class="input ltr"
                                                            value="{{ $lastOutValue }}"
                                                            required
                                                            @if ($formActive) aria-describedby="last-out-{{ $day->id }}-error" @endif
                                                        >
                                                        <p class="field__hint">اگر خروج بعد از نیمه‌شب باشد، ساعتی کمتر از ورود وارد کنید.</p>
                                                        @if ($formActive)
                                                            @error('last_out')
                                                                <p class="field__error" id="last-out-{{ $day->id }}-error">{{ $message }}</p>
                                                            @enderror
                                                        @endif
                                                    </div>
                                                    <div class="field">
                                                        <label class="field__label" for="day-reason-{{ $day->id }}">دلیل اصلاح</label>
                                                        <textarea
                                                            id="day-reason-{{ $day->id }}"
                                                            name="reason"
                                                            class="input"
                                                            rows="2"
                                                            minlength="5"
                                                            maxlength="200"
                                                            required
                                                            @if ($formActive) aria-describedby="day-reason-{{ $day->id }}-error" @endif
                                                        >{{ $formActive ? old('reason') : '' }}</textarea>
                                                        @if ($formActive)
                                                            @error('reason')
                                                                <p class="field__error" id="day-reason-{{ $day->id }}-error">{{ $message }}</p>
                                                            @enderror
                                                        @endif
                                                    </div>
                                                    <button type="submit" class="btn btn--primary btn--sm">ثبت اصلاح روز</button>
                                                </form>
                                            </details>
                                        @else
                                            <span class="card__meta">فقط مشاهده</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @include('partials.pagination', ['paginator' => $attendanceDays])
    </div>
@endsection
