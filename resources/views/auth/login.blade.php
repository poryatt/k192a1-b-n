@extends('layouts.auth')

@section('title', 'ورود — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <a class="auth-back" href="{{ url('/') }}">
        <x-icon name="chevron-left" :size="16" />
        بازگشت به صفحهٔ اصلی
    </a>

    <div class="auth-panel__head">
        <h1>ورود به کابین</h1>
        <p>با حساب کاربری سازمان خود وارد شوید. این نسخه فقط برای ارزیابی فنی است.</p>
    </div>

    @include('partials.errors', ['linkFields' => true])

    @if (session('status'))
        <div class="alert alert--success" role="status">
            <span class="alert__icon"><x-icon name="check" :size="18" /></span>
            <span class="alert__content">
                <span class="alert__title">انجام شد</span>
                <span class="alert__body">{{ session('status') }}</span>
            </span>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="auth-form" novalidate x-data="{ show: false }">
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
                aria-describedby="@error('email') email-error @enderror"
                @error('email') aria-invalid="true" @enderror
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
            <div class="auth-password">
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="input ltr @error('password') is-invalid @enderror"
                    autocomplete="current-password"
                    required
                    x-bind:type="show ? 'text' : 'password'"
                    aria-describedby="@error('password') password-error @enderror"
                    @error('password') aria-invalid="true" @enderror
                >
                <button
                    type="button"
                    class="auth-password__toggle"
                    @click="show = !show"
                    :aria-pressed="show ? 'true' : 'false'"
                    aria-label="نمایش یا پنهان‌کردن رمز عبور"
                >
                    <x-icon name="eye" :size="18" x-show="!show"
                        x-transition:enter="motion-swap-enter"
                        x-transition:enter-start="motion-swap-enter-start"
                        x-transition:enter-end="motion-swap-enter-end"
                        x-transition:leave="motion-swap-leave"
                        x-transition:leave-start="motion-swap-leave-start"
                        x-transition:leave-end="motion-swap-leave-end" />
                    <x-icon name="eye-off" :size="18" x-show="show" x-cloak
                        x-transition:enter="motion-swap-enter"
                        x-transition:enter-start="motion-swap-enter-start"
                        x-transition:enter-end="motion-swap-enter-end"
                        x-transition:leave="motion-swap-leave"
                        x-transition:leave-start="motion-swap-leave-start"
                        x-transition:leave-end="motion-swap-leave-end" />
                </button>
            </div>
            @error('password')
                <p class="field__error" id="password-error">
                    <x-icon name="alert" :size="14" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="form-check">
            <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
            <label for="remember">مرا به خاطر بسپار</label>
        </div>

        <button type="submit" class="btn btn--primary btn--block" data-busy-label="در حال ورود…">
            <x-icon name="logout" :size="18" />
            ورود به کابین
        </button>
    </form>

    @if (app()->environment('local', 'testing'))
        <aside
            class="demo-card demo-card--compact"
            aria-labelledby="demo-title"
            x-data="{
                copied: '',
                copy(value) {
                    if (!navigator.clipboard) return;
                    navigator.clipboard.writeText(value).then(() => {
                        this.copied = value;
                        setTimeout(() => { this.copied = ''; }, 2000);
                    });
                }
            }"
        >
            <p class="demo-card__title" id="demo-title">
                <x-icon name="info" :size="16" />
                حساب نمایشی
            </p>
            <dl>
                <dt>ایمیل</dt>
                <dd>
                    <span class="ltr">owner@kabin.test</span>
                    <button type="button" class="copy-button" @click="copy('owner@kabin.test')" x-text="copied === 'owner@kabin.test' ? 'کپی شد' : 'کپی'">کپی</button>
                </dd>
                <dt>رمز عبور</dt>
                <dd>
                    <span class="ltr">Demo!1405</span>
                    <button type="button" class="copy-button" @click="copy('Demo!1405')" x-text="copied === 'Demo!1405' ? 'کپی شد' : 'کپی'">کپی</button>
                </dd>
            </dl>
            <p class="field__hint">این حساب و داده‌هایش ساختگی‌اند و نباید در محیط واقعی استفاده شوند.</p>
            <p class="visually-hidden" aria-live="polite" x-text="copied ? 'کپی شد' : ''"></p>
        </aside>
    @endif

    <p class="field__hint">
        <a class="text-link" href="{{ route('password.request') }}">رمز عبور را فراموش کرده‌اید؟ بازیابی رمز عبور</a>
    </p>
@endsection
