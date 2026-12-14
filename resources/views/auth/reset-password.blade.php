@extends('layouts.auth')

@section('title', 'تعیین رمز عبور تازه — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <a class="auth-back" href="{{ route('login') }}">
        <x-icon name="chevron-left" :size="16" />
        بازگشت به صفحهٔ ورود
    </a>

    <div class="auth-panel__head">
        <h1>تعیین رمز عبور تازه</h1>
        <p>رمز عبور تازه را انتخاب کنید. پس از ثبت، همهٔ نشست‌های فعال این حساب بسته می‌شود.</p>
    </div>

    @include('partials.errors', ['linkFields' => true])

    <form method="POST" action="{{ route('password.store') }}" class="auth-form" novalidate x-data="{ show: false }">
        @csrf
        <input type="hidden" name="token" value="{{ old('token', $token) }}">

        <div class="field">
            <label class="field__label" for="email">ایمیل</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email', $email) }}"
                class="input ltr @error('email') is-invalid @enderror"
                autocomplete="username"
                inputmode="email"
                required
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <p class="field__error" id="email-error">
                    <x-icon name="alert" :size="14" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="field">
            <label class="field__label" for="password">رمز عبور تازه</label>
            <input
                id="password"
                type="password"
                name="password"
                class="input ltr @error('password') is-invalid @enderror"
                autocomplete="new-password"
                required
                x-bind:type="show ? 'text' : 'password'"
                aria-describedby="password-hint @error('password') password-error @enderror"
                @error('password') aria-invalid="true" @enderror
            >
            <p class="field__hint" id="password-hint">حداقل ۱۲ نویسه، شامل حرف، رقم و نویسهٔ ویژه.</p>
            @error('password')
                <p class="field__error" id="password-error">
                    <x-icon name="alert" :size="14" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="field">
            <label class="field__label" for="password_confirmation">تکرار رمز عبور تازه</label>
            <input
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                class="input ltr"
                autocomplete="new-password"
                required
                x-bind:type="show ? 'text' : 'password'"
            >
        </div>

        <div class="form-check">
            <input type="checkbox" id="show-password" x-model="show">
            <label for="show-password">نمایش رمزهای عبور</label>
        </div>

        <button type="submit" class="btn btn--primary btn--block" data-busy-label="در حال ثبت…">
            <x-icon name="lock" :size="18" />
            ثبت رمز عبور تازه
        </button>
    </form>
@endsection
