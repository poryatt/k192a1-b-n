@extends('layouts.guest')

@section('title', 'دسترسی مجاز نیست — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-header">
        <div class="page-header__text">
            <span class="env-pill" style="justify-self: start;">
                <span class="env-pill__dot" aria-hidden="true"></span>
                خطای دسترسی
            </span>
            <h1>اجازهٔ مشاهدهٔ این صفحه را ندارید</h1>
            <p class="page-header__description">
                این بخش به نقش یا مجوز دیگری نیاز دارد. اگر فکر می‌کنید باید دسترسی داشته باشید،
                از مدیر سامانه بخواهید مجوز لازم را ثبت کند.
            </p>
        </div>
    </div>

    <div class="empty-state">
        <span class="empty-state__icon"><x-icon name="lock" :size="22" /></span>
        <h2>دسترسی شما کافی نیست</h2>
        <p>پنهان‌شدن یک منو به معنی مجاز بودن آن نیست؛ کنترل دسترسی در سرور انجام می‌شود.</p>
        <div class="empty-state__actions">
            @auth
                <a class="btn btn--primary" href="{{ route('dashboard') }}">بازگشت به داشبورد</a>
            @else
                <a class="btn btn--primary" href="{{ route('login') }}">ورود به کابین</a>
            @endauth
            <a class="btn btn--secondary" href="{{ url('/') }}">صفحهٔ اصلی</a>
        </div>
    </div>
@endsection
