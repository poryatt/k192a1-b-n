@extends('layouts.app')

@section('title', 'صفحه پیدا نشد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <div class="page-head">
        <p class="eyebrow">خطای ۴۰۴</p>
        <h1>این صفحه پیدا نشد</h1>
        <p class="lead">
            نشانی ممکن است اشتباه باشد یا صفحه جابه‌جا شده باشد. هیچ دادهٔ مالی در این پیام نمایش داده نمی‌شود.
        </p>
    </div>
    <p><a href="{{ url('/') }}">بازگشت به صفحهٔ اصلی</a></p>
@endsection
