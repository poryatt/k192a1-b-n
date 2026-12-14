@extends('layouts.auth')

@section('title', 'بازیابی رمز عبور — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <a class="auth-back" href="{{ route('login') }}">
        <x-icon name="chevron-left" :size="16" />
        بازگشت به صفحهٔ ورود
    </a>

    <div class="auth-panel__head">
        <h1>بازیابی رمز عبور</h1>
        <p>ایمیل حساب خود را وارد کنید تا پیوند تعیین رمز عبور تازه برای شما ارسال شود.</p>
    </div>

    @if (session('status'))
        <div class="alert alert--success" role="status">
            <span class="alert__icon"><x-icon name="check" :size="18" /></span>
            <span class="alert__content">
                <span class="alert__title">درخواست ثبت شد</span>
                <span class="alert__body">{{ session('status') }}</span>
            </span>
        </div>
    @endif

    @include('partials.errors', ['linkFields' => true])

    <form method="POST" action="{{ route('password.email') }}" class="auth-form" novalidate>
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
                aria-describedby="email-hint @error('email') email-error @enderror"
                @error('email') aria-invalid="true" @enderror
            >
            @error('email')
                <p class="field__error" id="email-error">
                    <x-icon name="alert" :size="14" />
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <button type="submit" class="btn btn--primary btn--block" data-busy-label="در حال ارسال…">
            <x-icon name="mail" :size="18" />
            ارسال پیوند بازیابی
        </button>
    </form>

    <p class="field__hint" id="email-hint">
        اگر ایمیل واردشده در سامانه ثبت شده باشد، پیوند بازیابی ارسال می‌شود؛ برای جلوگیری از افشای حساب‌ها، نتیجه برای همه یکسان نمایش داده می‌شود.
        پیوند ارسال‌شده فقط یک بار و تا ۶۰ دقیقه معتبر است.
    </p>
@endsection
