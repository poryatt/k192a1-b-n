@extends('layouts.guest')

@section('title', 'سرویس در دسترس نیست — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <x-error-page
        code="۵۰۳"
        icon="clock"
        title="سرویس موقتاً در دسترس نیست"
        description="برای نگهداری یا کاهش بار، دسترسی موقتاً محدود شده است. داده‌های ذخیره‌شده حذف نمی‌شوند. لطفاً کمی بعد دوباره تلاش کنید."
    >
        <p>در حال به‌روزرسانی سرویس هستیم؛ داده‌ها در جای خود هستند.</p>
        <div class="empty-state__actions">
            <a class="btn btn--primary" href="{{ url()->current() }}">تلاش دوباره</a>
            <a class="btn btn--secondary" href="{{ url('/') }}">صفحهٔ اصلی</a>
        </div>
    </x-error-page>
@endsection
