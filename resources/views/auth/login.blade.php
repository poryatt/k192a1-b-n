@extends('layouts.app')

@section('title', 'ورود — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="auth-wrap">
        <div class="card auth-card">
            <div class="page-head">
                <p class="eyebrow">نمونهٔ غیرتولیدی</p>
                <h1>ورود به کابین</h1>
                <p class="lead">با حساب کاربری سازمان خود وارد شوید. این نسخه فقط برای ارزیابی فنی است.</p>
            </div>

            @include('partials.errors')

            <form method="POST" action="{{ route('login.store') }}" class="form" novalidate>
                @csrf

                <div class="form-field">
                    <label for="email">ایمیل</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="ltr @error('email') is-invalid @enderror"
                        autocomplete="username"
                        required
                        autofocus
                        aria-describedby="@error('email') email-error @enderror"
                    >
                    @error('email')
                        <p class="field-error" id="email-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-field">
                    <label for="password">رمز عبور</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="ltr @error('password') is-invalid @enderror"
                        autocomplete="current-password"
                        required
                    >
                    @error('password')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="form-check">
                    <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                    <label for="remember">مرا به خاطر بسپار</label>
                </div>

                <button type="submit" class="btn btn--primary btn--block">ورود</button>
            </form>

            <p class="form-hint">
                بازیابی رمز عبور در این نمونه فعال نیست. حساب‌ها را مدیر سامانه می‌سازد.
            </p>
        </div>

        @if (app()->environment('local', 'testing'))
            <aside class="card auth-aside" aria-labelledby="demo-title">
                <h2 id="demo-title">حساب نمایشی</h2>
                <p>برای بررسی نمونه، از حساب ساختگی زیر استفاده کنید:</p>
                <dl class="fact-list">
                    <dt>ایمیل</dt>
                    <dd class="ltr">owner@kabin.test</dd>
                    <dt>رمز عبور</dt>
                    <dd class="ltr">Demo!1405</dd>
                </dl>
                <p class="form-hint">این حساب و داده‌هایش ساختگی‌اند و نباید در محیط واقعی استفاده شوند.</p>
            </aside>
        @endif
    </div>
@endsection
