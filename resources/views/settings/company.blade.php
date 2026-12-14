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

    @include('partials.errors', ['linkFields' => true])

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
                            <input
                                id="registration_no"
                                name="registration_no"
                                class="input ltr @error('registration_no') is-invalid @enderror"
                                value="{{ old('registration_no', $company->registration_no) }}"
                                @error('registration_no') aria-invalid="true" aria-describedby="registration_no-error" @enderror
                            >
                            @error('registration_no')
                                <p class="field__error" id="registration_no-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section">
                    <legend class="form-section__title">شناسه‌های بیمه و مالیات</legend>

                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label class="field__label" for="insurance_no">شمارهٔ بیمهٔ شرکت</label>
                            <input
                                id="insurance_no"
                                name="insurance_no"
                                class="input ltr @error('insurance_no') is-invalid @enderror"
                                value="{{ old('insurance_no', $company->insurance_no) }}"
                                @error('insurance_no') aria-invalid="true" aria-describedby="insurance_no-error" @enderror
                            >
                            @error('insurance_no')
                                <p class="field__error" id="insurance_no-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field__label" for="tax_no">شمارهٔ مالیاتی</label>
                            <input
                                id="tax_no"
                                name="tax_no"
                                class="input ltr @error('tax_no') is-invalid @enderror"
                                value="{{ old('tax_no', $company->tax_no) }}"
                                @error('tax_no') aria-invalid="true" aria-describedby="tax_no-error" @enderror
                            >
                            @error('tax_no')
                                <p class="field__error" id="tax_no-error">
                                    <x-icon name="alert" :size="14" />
                                    <span>{{ $message }}</span>
                                </p>
                            @enderror
                        </div>
                    </div>
                </fieldset>
            </div>

            <div class="card__footer">
                <div class="form-actions form-actions--flush">
                    <button type="submit" class="btn btn--primary" data-busy-label="در حال ذخیره…">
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
                    <dl class="fact-grid fact-grid--single">
                        <div class="fact">
                            <dt class="fact__label">مبنای مسکن</dt>
                            <dd class="fact__value">
                                @if ($company->housing_basis)
                                    <span class="ltr">{{ $company->housing_basis }}</span>
                                    <span class="status status--info"><span class="status__dot" aria-hidden="true"></span>مقدار ثبت‌شده</span>
                                @else
                                    <span class="status status--neutral"><span class="status__dot" aria-hidden="true"></span>تأییدنشده</span>
                                @endif
                            </dd>
                        </div>
                        <div class="fact">
                            <dt class="fact__label">مبنای کل بیمه</dt>
                            <dd class="fact__value">
                                @if ($company->insurance_total_basis)
                                    <span class="ltr">{{ $company->insurance_total_basis }}</span>
                                    <span class="status status--info"><span class="status__dot" aria-hidden="true"></span>مقدار ثبت‌شده</span>
                                @else
                                    <span class="status status--neutral"><span class="status__dot" aria-hidden="true"></span>تأییدنشده</span>
                                @endif
                            </dd>
                        </div>
                        <div class="fact">
                            <dt class="fact__label">سیاست گردکردن</dt>
                            <dd class="fact__value">
                                @if ($company->rounding_policy)
                                    <span>{{ $company->rounding_policy }}</span>
                                    <span class="status status--info"><span class="status__dot" aria-hidden="true"></span>مقدار ثبت‌شده</span>
                                @else
                                    <span class="status status--neutral"><span class="status__dot" aria-hidden="true"></span>تأییدنشده</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                    <p class="field__hint form-aside__note">
                        این مقادیر در این صفحه قابل ویرایش نیستند.
                        تا زمانی که منبع رسمی تأیید و توسط حسابدار بررسی نشود، خالی می‌مانند و هیچ مقدار پیش‌فرض قانونی وجود ندارد.
                    </p>
                </div>
            </section>
        </aside>
    </div>
@endsection
