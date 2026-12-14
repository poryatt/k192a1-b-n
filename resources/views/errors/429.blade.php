@extends('layouts.guest')

@section('title', 'درخواست‌های بیش از حد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <x-error-page
        code="۴۲۹"
        icon="clock"
        title="کمی صبر کنید"
        description="برای جلوگیری از بار زیاد و ورود ناخواستهٔ داده، تعداد درخواست‌های شما در یک دقیقه محدود شده است. هیچ داده‌ای از دست نرفته است."
    >
        <p>یک دقیقه صبر کنید و دوباره تلاش کنید. اگر این پیام تکرار شد، با مسئول سامانه هماهنگ کنید.</p>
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
