@extends('layouts.guest')

@section('title', 'نشست منقضی شد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <span class="env-pill" style="justify-self: start;">
                <span class="env-pill__dot" aria-hidden="true"></span>
                خطای ۴۱۹
            </span>
            <h1>نشست شما منقضی شده است</h1>
            <p class="page-header__description">
                برای ادامه، صفحه را دوباره بارگذاری کنید و وارد شوید. اگر فرمی را نیمه‌کاره رها کرده‌اید،
                پس از ورود دوباره بررسی کنید که داده‌ها ذخیره شده‌اند یا نه.
            </p>
        </div>
    </div>

    <div class="empty-state">
        <span class="empty-state__icon"><x-icon name="clock" :size="22" /></span>
        <h2>برای امنیت، نشست بسته شد</h2>
        <p>ورود دوباره چند ثانیه بیشتر طول نمی‌کشد.</p>
        <div class="empty-state__actions">
            <a class="btn btn--primary" href="{{ route('login') }}">ورود دوباره</a>
            <a class="btn btn--secondary" href="{{ url('/') }}">صفحهٔ اصلی</a>
        </div>
    </div>
@endsection
