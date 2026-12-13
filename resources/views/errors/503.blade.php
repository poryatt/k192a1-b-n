@extends('layouts.guest')

@section('title', 'سرویس در دسترس نیست — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <span class="env-pill" style="justify-self: start;">
                <span class="env-pill__dot" aria-hidden="true"></span>
                خطای ۵۰۳
            </span>
            <h1>سرویس موقتاً در دسترس نیست</h1>
            <p class="page-header__description">
                برای نگهداری یا کاهش بار، دسترسی موقتاً محدود شده است. داده‌های ذخیره‌شده حذف نمی‌شوند.
                لطفاً کمی بعد دوباره تلاش کنید.
            </p>
        </div>
    </div>

    <div class="empty-state">
        <span class="empty-state__icon"><x-icon name="clock" :size="22" /></span>
        <h2>کمی بعد دوباره سر بزنید</h2>
        <p>در حال به‌روزرسانی سرویس هستیم؛ داده‌ها در جای خود هستند.</p>
        <div class="empty-state__actions">
            <a class="btn btn--primary" href="{{ url('/') }}">بازگشت به صفحهٔ اصلی</a>
        </div>
    </div>
@endsection
