@extends('layouts.guest')

@section('title', 'دسترسی مجاز نیست — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <x-error-page
        code="۴۰۳"
        icon="lock"
        title="دسترسی به این بخش ندارید"
        description="این بخش به نقش یا مجوز دیگری نیاز دارد. اگر فکر می‌کنید باید دسترسی داشته باشید، از مدیر سامانه بخواهید مجوز لازم را ثبت کند."
    >
        <p>پنهان‌شدن یک منو به معنی مجاز بودن آن نیست؛ کنترل دسترسی در سرور انجام می‌شود.</p>
        <div class="empty-state__actions">
            @auth
                <a class="btn btn--primary" href="{{ route('dashboard') }}">بازگشت به داشبورد</a>
            @else
                <a class="btn btn--primary" href="{{ route('login') }}">ورود به کابین</a>
            @endauth
            <a class="btn btn--secondary" href="{{ url('/') }}">صفحهٔ اصلی</a>
        </div>
    </x-error-page>
@endsection
