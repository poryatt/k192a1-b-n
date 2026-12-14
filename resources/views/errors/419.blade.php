@extends('layouts.guest')

@section('title', 'نشست منقضی شد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <x-error-page
        code="۴۱۹"
        icon="clock"
        title="نشست شما منقضی شده است"
        description="برای ادامه، صفحه را دوباره بارگذاری کنید و وارد شوید. اگر فرمی را نیمه‌کاره رها کرده‌اید، پس از ورود دوباره بررسی کنید که داده‌ها ذخیره شده‌اند یا نه."
    >
        <p>ورود دوباره چند ثانیه بیشتر طول نمی‌کشد.</p>
        <div class="empty-state__actions">
            <a class="btn btn--primary" href="{{ route('login') }}">ورود دوباره</a>
            <a class="btn btn--secondary" href="{{ url('/') }}">صفحهٔ اصلی</a>
        </div>
    </x-error-page>
@endsection
