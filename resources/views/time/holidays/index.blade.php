@extends('layouts.app')

@section('title', 'تعطیلی‌ها و هفتهٔ کاری — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <h1>تعطیلی‌ها و هفتهٔ کاری</h1>
            <p class="page-header__description">
                تقویم کاری همین شرکت برای محاسبهٔ روزهای کاری. تعطیلی‌های این صفحه دادهٔ پیکربندی شرکت‌اند
                و به‌صورت پیش‌فرض «ساختگی» علامت می‌خورند؛ هیچ تعطیلی رسمی یا قاعدهٔ قانونی در این نمونه بارگذاری نشده است.
            </p>
        </div>
        <div class="page-header__actions">
            <a class="btn btn--secondary" href="{{ route('time.workweek.edit') }}">
                <x-icon name="settings" :size="16" />
                تنظیم هفتهٔ کاری
            </a>
        </div>
    </div>

    <div class="alert alert--info" role="note">
        <span class="alert__icon"><x-icon name="info" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">این تقویم جایگزین تقویم رسمی نیست</span>
            <span class="alert__body">
                تعطیلی رسمی، تعطیلی بین‌المللی و هر مبنای قانونی دیگر باید بعداً از منبع معتبر و تأییدشده وارد شود.
                تا آن زمان هر رکورد با نشان «ساختگی» نمایش داده می‌شود.
            </span>
        </span>
    </div>

    <div class="stack">
        @if ($canManage)
            <section class="card" aria-labelledby="holiday-create-title">
                <div class="card__header">
                    <h2 class="card__title" id="holiday-create-title">
                        <x-icon name="plus" :size="18" />
                        ثبت تعطیلی شرکت
                    </h2>
                </div>
                <div class="card__body">
                    @include('partials.errors')

                    <form method="POST" action="{{ route('time.holidays.store') }}" class="form-grid form-grid--2">
                        @csrf
                        <div class="field">
                            <label class="field__label" for="holiday_date">تاریخ تعطیلی (شمسی)</label>
                            <input
                                id="holiday_date"
                                name="holiday_date"
                                class="input"
                                type="text"
                                inputmode="numeric"
                                dir="ltr"
                                placeholder="۱۴۰۵/۰۱/۰۱"
                                value="{{ old('holiday_date') }}"
                                required
                                @error('holiday_date') aria-invalid="true" aria-describedby="holiday_date-error" @enderror
                            >
                            @error('holiday_date')
                                <p class="field__error" id="holiday_date-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field__label" for="title_fa">عنوان تعطیلی</label>
                            <input
                                id="title_fa"
                                name="title_fa"
                                class="input"
                                type="text"
                                maxlength="191"
                                value="{{ old('title_fa') }}"
                                required
                                @error('title_fa') aria-invalid="true" aria-describedby="title_fa-error" @enderror
                            >
                            @error('title_fa')
                                <p class="field__error" id="title_fa-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field form-grid__full">
                            <label class="field__label" for="source_reference">منبع یا یادداشت (اختیاری)</label>
                            <input
                                id="source_reference"
                                name="source_reference"
                                class="input"
                                type="text"
                                maxlength="191"
                                value="{{ old('source_reference') }}"
                                @error('source_reference') aria-invalid="true" aria-describedby="source_reference-error" @enderror
                            >
                            @error('source_reference')
                                <p class="field__error" id="source_reference-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-grid__full">
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="check" :size="16" />
                                ثبت تعطیلی
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        @endif

        <section class="card" aria-labelledby="holiday-list-title">
            <div class="card__header">
                <h2 class="card__title" id="holiday-list-title">
                    <x-icon name="calendar" :size="18" />
                    فهرست تعطیلی‌های شرکت
                    <span class="count-pill"><x-fa-num :value="$holidays->total()" /></span>
                </h2>
            </div>

            @if ($holidays->isEmpty())
                <div class="card__body">
                    <div class="empty-state">
                        <span class="empty-state__icon"><x-icon name="calendar" :size="22" /></span>
                        <h2>هنوز تعطیلی ثبت نشده است</h2>
                        <p>
                            با ثبت تعطیلی، روزهای کاری محاسبه‌شده کنار گذاشته می‌شوند. اگر هفتهٔ کاری هنوز تنظیم نشده،
                            ابتدا «تنظیم هفتهٔ کاری» را کامل کنید.
                        </p>
                        @if ($canManage)
                            <div class="empty-state__actions">
                                <a class="btn btn--secondary" href="{{ route('time.workweek.edit') }}">
                                    تنظیم هفتهٔ کاری
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <div class="table-wrap">
                    <table class="data-table" role="table">
                        <caption class="sr-only">تعطیلی‌های ثبت‌شدهٔ این شرکت</caption>
                        <thead>
                            <tr>
                                <th scope="col">تاریخ شمسی</th>
                                <th scope="col">عنوان</th>
                                <th scope="col">وضعیت داده</th>
                                <th scope="col">منبع یا یادداشت</th>
                                @if ($canManage)
                                    <th scope="col">عملیات</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($holidays as $holiday)
                                <tr>
                                    <td role="cell" class="num">
                                        <x-fa-num :value="\App\Support\Jalali::date($holiday->holiday_date)" />
                                    </td>
                                    <td role="cell">{{ $holiday->title_fa }}</td>
                                    <td role="cell">
                                        @if ($holiday->is_synthetic)
                                            <span class="status status--warning">
                                                <span class="status__dot" aria-hidden="true"></span>
                                                ساختگی
                                            </span>
                                        @else
                                            <span class="status status--neutral">
                                                <span class="status__dot" aria-hidden="true"></span>
                                                ثبت‌شده
                                            </span>
                                        @endif
                                    </td>
                                    <td role="cell">{{ $holiday->source_reference ?? '—' }}</td>
                                    @if ($canManage)
                                        <td role="cell" class="table-actions-cell">
                                            <form
                                                method="POST"
                                                action="{{ route('time.holidays.destroy', $holiday) }}"
                                                @submit="if (!window.confirm(@js('تعطیلی «'.$holiday->title_fa.'» حذف شود؟ این اقدام در سابقهٔ حسابرسی ثبت می‌شود.'))) $event.preventDefault()"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--danger btn--sm">
                                                    حذف
                                                </button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @include('partials.pagination', ['paginator' => $holidays])
            @endif
        </section>
    </div>
@endsection
