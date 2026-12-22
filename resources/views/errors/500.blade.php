@extends('layouts.guest')

@section('title', 'خطای سرور — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <x-error-page
        code="۵۰۰"
        icon="alert"
        title="خطای پیش‌بینی‌نشده رخ داد"
        description="درخواست شما انجام نشد. جزئیات فنی فقط در گزارش سرور ثبت می‌شود و در این صفحه نمایش داده نمی‌شود. لطفاً دوباره تلاش کنید؛ اگر خطا تکرار شد با پشتیبانی تماس بگیرید."
    >
        <p>هیچ دادهٔ مالی یا شخصی در این پیام نمایش داده نمی‌شود.</p>
        <p>کد خطا: E-500</p>
        <p>شناسهٔ پیگیری: {{ request()->attributes->get('correlation_id') ?? '—' }}</p>
        <p>این شناسه را هنگام تماس با پشتیبانی اعلام کنید.</p>
        <div class="empty-state__actions">
            @auth
                <a class="btn btn--primary" href="{{ route('dashboard') }}">بازگشت به داشبورد</a>
            @else
                <a class="btn btn--primary" href="{{ url('/') }}">بازگشت به صفحهٔ اصلی</a>
            @endauth
        </div>
    </x-error-page>
@endsection
