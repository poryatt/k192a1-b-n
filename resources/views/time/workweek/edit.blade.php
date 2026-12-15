@extends('layouts.app')

@section('title', 'تنظیم هفتهٔ کاری — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <h1>تنظیم هفتهٔ کاری</h1>
            <p class="page-header__description">
                روزهای کاری همین شرکت را مشخص کنید. این تنظیم، پیکربندی شرکت است و هیچ نرخ، سقف یا قاعدهٔ قانونی را تعیین نمی‌کند.
                روزهای انتخاب‌نشده جزو تعطیلی‌های هفتگی محسوب می‌شوند.
            </p>
        </div>
        <div class="page-header__actions">
            <a class="btn btn--secondary" href="{{ route('time.holidays.index') }}">
                <x-icon name="calendar" :size="16" />
                بازگشت به تعطیلی‌ها
            </a>
        </div>
    </div>

    <div class="alert alert--info" role="note">
        <span class="alert__icon"><x-icon name="info" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">مبنا: هفتهٔ ایرانی</span>
            <span class="alert__body">
                شماره‌گذاری روزها ثابت است: ۰ = شنبه تا ۶ = جمعه. تعطیلی‌های ثبت‌شده در صفحهٔ تعطیلی‌ها بر این تنظیم اولویت دارند.
            </span>
        </span>
    </div>

    @include('partials.errors')

    <section class="card" aria-labelledby="workweek-title">
        <div class="card__header">
            <h2 class="card__title" id="workweek-title">
                <x-icon name="calendar" :size="18" />
                روزهای کاری هفته
            </h2>
        </div>
        <div class="card__body">
            @if (! $configured)
                <p class="validation-note">
                    هنوز هفتهٔ کاری این شرکت ذخیره نشده است. تا زمان ذخیره، محاسبهٔ روزهای کاری با خطا متوقف می‌شود.
                </p>
            @endif

            <form method="POST" action="{{ route('time.workweek.update') }}">
                @csrf
                @method('PUT')

                <fieldset class="field" @disabled(! $canManage)>
                    <legend class="field__label">روزهای کاری را انتخاب کنید</legend>

                    <div class="form-grid form-grid--3">
                        @foreach ($days as $day)
                            @php
                                $oldWorking = old('working');
                                $isChecked = $oldWorking === null
                                    ? $day['is_working']
                                    : in_array((string) $day['weekday'], array_map('strval', (array) $oldWorking), true);
                            @endphp
                            <div class="checkbox-field">
                                <input
                                    id="weekday-{{ $day['weekday'] }}"
                                    name="working[]"
                                    type="checkbox"
                                    value="{{ $day['weekday'] }}"
                                    class="checkbox"
                                    @checked($isChecked)
                                    @error('working.'.$day['weekday']) aria-invalid="true" aria-describedby="weekday-{{ $day['weekday'] }}-error" @enderror
                                >
                                <label class="checkbox-field__label" for="weekday-{{ $day['weekday'] }}">
                                    {{ $day['label'] }}
                                    <span class="checkbox-field__hint">
                                        <x-fa-num :value="$day['weekday']" />
                                    </span>
                                </label>
                                @error('working.'.$day['weekday'])
                                    <p class="field__error" id="weekday-{{ $day['weekday'] }}-error">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    @error('working')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </fieldset>

                @if ($canManage)
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary">
                            <x-icon name="check" :size="16" />
                            ذخیرهٔ هفتهٔ کاری
                        </button>
                    </div>
                @else
                    <p class="validation-note">برای تغییر هفتهٔ کاری به مجوز «مدیریت زمان» نیاز دارید.</p>
                @endif
            </form>
        </div>
    </section>
@endsection
