@extends('layouts.guest')

@section('title', 'خطای سرور — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <span class="env-pill" style="justify-self: start;">
                <span class="env-pill__dot" aria-hidden="true"></span>
                خطای ۵۰۰
            </span>
            <h1>خطای پیش‌بینی‌نشده رخ داد</h1>
            <p class="page-header__description">
                درخواست شما انجام نشد. جزئیات فنی فقط در گزارش سرور ثبت می‌شود و در این صفحه نمایش داده نمی‌شود.
                لطفاً دوباره تلاش کنید؛ اگر خطا تکرار شد با پشتیبانی تماس بگیرید.
            </p>
        </div>
    </div>

    <div class="empty-state">
        <span class="empty-state__icon"><x-icon name="alert" :size="22" /></span>
        <h2>درخواست کامل نشد</h2>
        <p>هیچ دادهٔ مالی یا شخصی در این پیام نمایش داده نمی‌شود.</p>
        <div class="empty-state__actions">
            <a class="btn btn--primary" href="{{ url('/') }}">بازگشت به صفحهٔ اصلی</a>
        </div>
    </div>
@endsection
