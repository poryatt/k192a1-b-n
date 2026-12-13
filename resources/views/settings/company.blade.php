@extends('layouts.app')

@section('title', 'تنظیمات شرکت — کابین')

@section('content')
    <div class="page-head">
        <p class="eyebrow">هویت حقوقی</p>
        <h1>تنظیمات شرکت</h1>
        <p class="lead">شناسه‌های قانونی شرکت. تغییرات در گزارش رویدادها ثبت می‌شود.</p>
    </div>

    @include('partials.errors')

    <form method="POST" action="{{ route('settings.company.update') }}" class="form card" novalidate>
        @csrf
        @method('PUT')

        <div class="form-field">
            <label for="name">نام شرکت <span aria-hidden="true">*</span></label>
            <input id="name" name="name" value="{{ old('name', $company->name) }}" required>
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="form-row">
            <div class="form-field">
                <label for="national_id">شناسهٔ ملی شرکت <span aria-hidden="true">*</span></label>
                <input id="national_id" name="national_id" class="ltr" value="{{ old('national_id', $company->national_id) }}" required>
                @error('national_id')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="registration_no">شمارهٔ ثبت</label>
                <input id="registration_no" name="registration_no" class="ltr" value="{{ old('registration_no', $company->registration_no) }}">
                @error('registration_no')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="form-row">
            <div class="form-field">
                <label for="insurance_no">شمارهٔ بیمهٔ شرکت</label>
                <input id="insurance_no" name="insurance_no" class="ltr" value="{{ old('insurance_no', $company->insurance_no) }}">
                @error('insurance_no')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-field">
                <label for="tax_no">شمارهٔ مالیاتی</label>
                <input id="tax_no" name="tax_no" class="ltr" value="{{ old('tax_no', $company->tax_no) }}">
                @error('tax_no')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="button-row">
            <button type="submit" class="btn btn--primary">ذخیرهٔ تغییرات</button>
        </div>
    </form>

    <section class="card" aria-labelledby="basis-title">
        <h2 id="basis-title">مبناهای قانونی</h2>
        <p class="muted">
            مبنای مسکن، مبنای کل بیمه و سیاست گردکردن تا زمانی که منبع رسمی تأیید و توسط حسابدار بررسی نشود،
            خالی می‌مانند. این نسخه هیچ مقدار پیش‌فرض قانونی ندارد.
        </p>
        <dl class="fact-list">
            <dt>مبنای مسکن</dt>
            <dd>{{ $company->housing_basis ?? 'تأییدنشده' }}</dd>
            <dt>مبنای کل بیمه</dt>
            <dd>{{ $company->insurance_total_basis ?? 'تأییدنشده' }}</dd>
            <dt>سیاست گردکردن</dt>
            <dd>{{ $company->rounding_policy ?? 'تأییدنشده' }}</dd>
        </dl>
    </section>
@endsection
