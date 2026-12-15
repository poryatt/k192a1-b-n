@extends('layouts.auth')

@section('title', 'ایجاد شرکت — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <a class="auth-back" href="{{ url('/') }}">
        <x-icon name="chevron-left" :size="16" />
        بازگشت به صفحهٔ اصلی
    </a>

    <div class="auth-panel__head">
        <h1>ایجاد شرکت</h1>
        <p>
            شرکت، شعبهٔ پیش‌فرض و حساب مالک را در یک مرحله ثبت کنید. این نسخه فقط برای ارزیابی فنی است و
            هیچ قاعدهٔ قانونی یا حقوقی را به‌صورت پیش‌فرض بارگذاری نمی‌کند.
        </p>
    </div>

    @include('partials.errors')

    <form method="POST" action="{{ route('onboarding.store') }}" class="auth-form">
        @csrf

        <div class="field">
            <label class="field__label" for="company_name">نام شرکت <span class="required-mark" aria-hidden="true">*</span></label>
            <input
                id="company_name"
                name="company_name"
                value="{{ old('company_name') }}"
                class="input @error('company_name') is-invalid @enderror"
                autocomplete="organization"
                required
            >
            @error('company_name')
                <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
            @enderror
        </div>

        <div class="form-grid form-grid--2">
            <div class="field">
                <label class="field__label" for="national_id">شناسهٔ ملی شرکت <span class="required-mark" aria-hidden="true">*</span></label>
                <input
                    id="national_id"
                    name="national_id"
                    value="{{ old('national_id') }}"
                    class="input ltr @error('national_id') is-invalid @enderror"
                    inputmode="numeric"
                    required
                >
                @error('national_id')
                    <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                @enderror
            </div>

            <div class="field">
                <label class="field__label" for="registration_no">شمارهٔ ثبت شرکت <span class="required-mark" aria-hidden="true">*</span></label>
                <input
                    id="registration_no"
                    name="registration_no"
                    value="{{ old('registration_no') }}"
                    class="input ltr @error('registration_no') is-invalid @enderror"
                    required
                >
                @error('registration_no')
                    <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                @enderror
            </div>
        </div>

        <div class="field">
            <label class="field__label" for="name">نام مالک <span class="required-mark" aria-hidden="true">*</span></label>
            <input
                id="name"
                name="name"
                value="{{ old('name') }}"
                class="input @error('name') is-invalid @enderror"
                autocomplete="name"
                required
            >
            @error('name')
                <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
            @enderror
        </div>

        <div class="field">
            <label class="field__label" for="email">ایمیل مالک <span class="required-mark" aria-hidden="true">*</span></label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                class="input ltr @error('email') is-invalid @enderror"
                autocomplete="email"
                inputmode="email"
                required
            >
            @error('email')
                <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
            @enderror
        </div>

        <div class="form-grid form-grid--2">
            <div class="field">
                <label class="field__label" for="password">رمز عبور <span class="required-mark" aria-hidden="true">*</span></label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="input ltr @error('password') is-invalid @enderror"
                    autocomplete="new-password"
                    required
                >
                <p class="field__hint">حداقل ۱۲ نویسه شامل حرف، رقم و نویسهٔ ویژه.</p>
                @error('password')
                    <p class="field__error"><x-icon name="alert" :size="14" /><span>{{ $message }}</span></p>
                @enderror
            </div>

            <div class="field">
                <label class="field__label" for="password_confirmation">تکرار رمز عبور <span class="required-mark" aria-hidden="true">*</span></label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    class="input ltr"
                    autocomplete="new-password"
                    required
                >
            </div>
        </div>

        <button type="submit" class="btn btn--primary btn--block" data-busy-label="در حال ایجاد شرکت…">
            ایجاد شرکت و ورود
        </button>
    </form>

    <p class="field__hint">
        قبلاً حساب دارید؟
        <a class="text-link" href="{{ route('login') }}">ورود به کابین</a>
    </p>
@endsection
