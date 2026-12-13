@extends('layouts.app')

@section('title', 'تنظیمات شرکت — کابین')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <h1>تنظیمات شرکت</h1>
            <p class="page-header__description">
                شناسه‌های قانونی شرکت. تغییرات در گزارش رویدادها ثبت می‌شود.
            </p>
        </div>
    </div>

    @include('partials.errors')

    <div class="form-layout">
        <form method="POST" action="{{ route('settings.company.update') }}" class="card" novalidate>
            @csrf
            @method('PUT')

            <div class="card__body form">
                <fieldset class="form-section">
                    <legend class="form-section__title">هویت حقوقی</legend>

                    <div class="field">
                        <label class="field__label" for="name">نام شرکت <span class="required-mark" aria-hidden="true">*</span></label>
                        <input
                            id="name"
                            name="name"
                            class="input @error('name') is-invalid @enderror"
                            value="{{ old('name', $company->name) }}"
                            required
                            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                        >
                        @error('name')
                            <p class="field__error" id="name-error">
                                <x-icon name="alert" :size="14" />
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="national_id">شناسهٔ ملی شرکت <span class="required-mark" aria-hidden="true">*</span></label>
                            <input
                                id="national_id"
                                name="national_id"
                                class="input ltr @error('national_id') is-invalid @enderror"
                                value="{{ old('national_id', $company->national_id) }}"
                                required
                                @error('national_id') aria-invalid="true" aria-describedby="national_id-error" @enderror
                            >
                            @error('national_id')
                                <p class="field__error" id="national_id-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field__label" for="registration_no">شمارهٔ ثبت</label>
                            <input id="registration_no" name="registration_no" class="input ltr" value="{{ old('registration_no', $company->registration_no) }}">
                            @error('registration_no')
                                <p class="field__error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="insurance_no">شمارهٔ بیمهٔ شرکت</label>
                            <input id="insurance_no" name="insurance_no" class="input ltr" value="{{ old('insurance_no', $company->insurance_no) }}">
                            @error('insurance_no')
                                <p class="field__error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field__label" for="tax_no">شمارهٔ مالیاتی</label>
                            <input id="tax_no" name="tax_no" class="input ltr" value="{{ old('tax_no', $company->tax_no) }}">
                            @error('tax_no')
                                <p class="field__error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </fieldset>
            </div>

            <div class="card__footer">
                <div class="form-actions" style="padding: 0;">
                    <button type="submit" class="btn btn--primary">
                        <x-icon name="check" :size="18" />
                        ذخیرهٔ تغییرات
                    </button>
                </div>
            </div>
        </form>

        <aside class="form-aside">
            <section class="card" aria-labelledby="basis-title">
                <div class="card__header">
                    <h2 class="card__title" id="basis-title">
                        <x-icon name="shield" :size="18" />
                        مبناهای قانونی
                    </h2>
                </div>
                <div class="card__body">
                    <dl class="fact-grid" style="grid-template-columns: 1fr;">
                        <div class="fact">
                            <dt class="fact__label">مبنای مسکن</dt>
                            <dd class="fact__value">{{ $company->housing_basis ?? 'تأییدنشده' }}</dd>
                        </div>
                        <div class="fact">
                            <dt class="fact__label">مبنای کل بیمه</dt>
                            <dd class="fact__value">{{ $company->insurance_total_basis ?? 'تأییدنشده' }}</dd>
                        </div>
                        <div class="fact">
                            <dt class="fact__label">سیاست گردکردن</dt>
                            <dd class="fact__value">{{ $company->rounding_policy ?? 'تأییدنشده' }}</dd>
                        </div>
                    </dl>
                    <p class="field__hint" style="margin-block-start: var(--space-4);">
                        این مقادیر تا زمانی که منبع رسمی تأیید و توسط حسابدار بررسی نشود، خالی می‌مانند.
                        این نسخه هیچ مقدار پیش‌فرض قانونی ندارد.
                    </p>
                </div>
            </section>
        </aside>
    </div>
@endsection
