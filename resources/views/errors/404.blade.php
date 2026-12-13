@extends('layouts.guest')

@section('title', 'صفحه پیدا نشد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <span class="env-pill" style="justify-self: start;">
                <span class="env-pill__dot" aria-hidden="true"></span>
                خطای ۴۰۴
            </span>
            <h1>این صفحه پیدا نشد</h1>
            <p class="page-header__description">
                نشانی ممکن است اشتباه باشد یا صفحه جابه‌جا شده باشد. هیچ دادهٔ مالی در این پیام نمایش داده نمی‌شود.
            </p>
        </div>
    </div>

    <div class="empty-state">
        <span class="empty-state__icon"><x-icon name="search" :size="22" /></span>
        <h2>مسیر موردنظر وجود ندارد</h2>
        <p>به داشبورد یا صفحهٔ اصلی برگردید و از منو ادامه دهید.</p>
        <div class="empty-state__actions">
            <a class="btn btn--primary" href="{{ url('/') }}">بازگشت به صفحهٔ اصلی</a>
            @auth
                <a class="btn btn--secondary" href="{{ route('dashboard') }}">داشبورد</a>
            @endauth
        </div>
    </div>
@endsection
