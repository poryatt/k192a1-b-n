@extends('layouts.auth')

@section('title', 'ورود — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="auth-panel__head">
        <h1>ورود به کابین</h1>
        <p>با حساب کاربری سازمان خود وارد شوید. این نسخه فقط برای ارزیابی فنی است.</p>
    </div>

    @include('partials.errors')

    <form method="POST" action="{{ route('login.store') }}" class="auth-form" novalidate>
        @csrf

        <div class="field">
            <label class="field__label" for="email">ایمیل</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                class="input ltr @error('email') is-invalid @enderror"
                autocomplete="username"
                inputmode="email"
                required
                autofocus
                aria-describedby="@error('email') email-error @enderror"
            >
            @error('email')
                <p class="field__error" id="email-error">
                    <x-icon name="alert" :size="14" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="field">
            <label class="field__label" for="password">رمز عبور</label>
            <input
                id="password"
                type="password"
                name="password"
                class="input ltr @error('password') is-invalid @enderror"
                autocomplete="current-password"
                required
            >
            @error('password')
                <p class="field__error">
                    <x-icon name="alert" :size="14" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="form-check">
            <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
            <label for="remember">مرا به خاطر بسپار</label>
        </div>

        <button type="submit" class="btn btn--primary btn--block">
            <x-icon name="logout" :size="18" />
            ورود به کابین
        </button>
    </form>

    @if (app()->environment('local', 'testing'))
        <aside class="demo-card" aria-labelledby="demo-title">
            <p class="demo-card__title" id="demo-title">
                <x-icon name="info" :size="16" />
                حساب نمایشی
            </p>
            <dl>
                <dt>ایمیل</dt>
                <dd class="ltr">owner@kabin.test</dd>
                <dt>رمز عبور</dt>
                <dd class="ltr">Demo!1405</dd>
            </dl>
            <p class="field__hint">این حساب و داده‌هایش ساختگی‌اند و نباید در محیط واقعی استفاده شوند.</p>
        </aside>
    @endif

    <p class="field__hint">
        بازیابی رمز عبور در این نمونه فعال نیست. حساب‌ها را مدیر سامانه می‌سازد.
    </p>

    <a class="auth-back" href="{{ url('/') }}">
        <x-icon name="chevron-left" :size="16" />
        بازگشت به صفحهٔ اصلی
    </a>
@endsection
