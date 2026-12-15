@extends('layouts.app')

@section('title', 'پیش‌نمایش ورود کارکرد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('attendance.periods.index') }}">کارکرد و حضور</a>
        <x-icon name="chevron-left" :size="14" />
        <span aria-current="page">پیش‌نمایش ورود کارکرد</span>
    </nav>

    <div class="page-header">
        <div class="page-header__text">
            <h1>پیش‌نمایش ورود کارکرد</h1>
            <p class="page-header__description">
                فایل CSV را بارگذاری کنید تا پیش از ثبت نهایی، ستون‌ها، نقشهٔ ستون‌ها، نمونهٔ ردیف‌ها و خطاهای ردیفی
                را بررسی کنید. هیچ داده‌ای تا تأیید نهایی وارد کارکرد نمی‌شود.
            </p>
        </div>
        <div class="page-header__actions">
            <a class="btn btn--secondary" href="{{ route('attendance.periods.index') }}">
                <x-icon name="arrow-left" :size="16" />
                بازگشت به فهرست دوره‌ها
            </a>
        </div>
    </div>

    <div class="stack">
        <div class="alert alert--info" role="note">
            <span class="alert__icon"><x-icon name="info" :size="18" /></span>
            <span class="alert__content">
                <span class="alert__title">محدودیت‌های فایل</span>
                <span class="alert__body">
                    فقط فایل CSV با کدگذاری UTF-8، حداکثر ۲ مگابایت و حداکثر ۵۰۰۰ ردیف داده پذیرفته می‌شود.
                    پیش‌نمایش تا ۲۴ ساعت معتبر است. ردیف‌های دارای کارمند ناشناخته در پیش‌نمایش خطا حساب نمی‌شوند و
                    هنگام ثبت در صف اصلاح می‌مانند.
                </span>
            </span>
        </div>

        <section class="card" aria-labelledby="import-upload-title">
            <div class="card__header">
                <h2 class="card__title" id="import-upload-title">
                    <x-icon name="file" :size="18" />
                    بارگذاری فایل کارکرد
                </h2>
            </div>
            <div class="card__body">
                @include('partials.errors')

                @if ($periods->isEmpty())
                    <div class="empty-state">
                        <span class="empty-state__icon"><x-icon name="clock" :size="22" /></span>
                        <h2>دورهٔ باز برای ورود کارکرد ندارید</h2>
                        <p>ابتدا یک دورهٔ کارکرد باز بسازید یا دورهٔ بسته را بازگشایی کنید.</p>
                    </div>
                @else
                    <form method="POST" action="{{ route('attendance.import.preview.store') }}" enctype="multipart/form-data" class="stack--sm">
                        @csrf

                        <div class="field">
                            <label class="field__label" for="pay_period_id">دورهٔ کارکرد <span class="required-mark" aria-hidden="true">*</span></label>
                            <select
                                id="pay_period_id"
                                name="pay_period_id"
                                class="select @error('pay_period_id') is-invalid @enderror"
                                required
                                @error('pay_period_id') aria-invalid="true" aria-describedby="pay_period_id-error" @enderror
                            >
                                <option value="" disabled @selected(old('pay_period_id') === null)>دورهٔ کارکرد را انتخاب کنید</option>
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

                        <div class="field">
                            <label class="field__label" for="file">فایل CSV کارکرد <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="file"
                                name="file"
                                type="file"
                                class="input @error('file') is-invalid @enderror"
                                accept=".csv,text/csv,text/plain"
                                required
                                @error('file') aria-invalid="true" aria-describedby="file-error" @enderror
                            >
                            <p class="field__hint">
                                سرستون‌ها می‌توانند نام‌های رایج فارسی یا انگلیسی مانند کد کارمندی، تاریخ کارکرد، ساعت ورود
                                و ساعت خروج باشند. در صفحهٔ بعد می‌توانید نقشهٔ ستون‌ها را دستی اصلاح کنید.
                            </p>
                            @error('file')
                                <p class="field__error" id="file-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="file" :size="18" />
                                ساخت پیش‌نمایش
                            </button>
                            <a class="btn btn--secondary" href="{{ route('attendance.periods.index') }}">انصراف</a>
                        </div>
                    </form>
                @endif
            </div>
        </section>
    </div>
@endsection
