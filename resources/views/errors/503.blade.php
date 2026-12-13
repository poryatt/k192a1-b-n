@extends('layouts.app')

@section('title', 'سرویس در دسترس نیست — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-head">
        <p class="eyebrow">خطای ۵۰۳</p>
        <h1>سرویس موقتاً در دسترس نیست</h1>
        <p class="lead">
            برای نگهداری یا کاهش بار، دسترسی موقتاً محدود شده است. داده‌های ذخیره‌شده حذف نمی‌شوند.
            لطفاً کمی بعد دوباره تلاش کنید.
        </p>
    </div>
    <p><a href="{{ url('/') }}">بازگشت به صفحهٔ اصلی</a></p>
@endsection
