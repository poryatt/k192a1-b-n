@extends('layouts.guest')

@section('title', 'صفحه پیدا نشد — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <x-error-page
        code="۴۰۴"
        icon="search"
        title="این صفحه پیدا نشد"
        description="نشانی ممکن است اشتباه باشد یا صفحه جابه‌جا شده باشد. هیچ دادهٔ مالی در این پیام نمایش داده نمی‌شود."
    >
        <p>به داشبورد یا صفحهٔ اصلی برگردید و از منو ادامه دهید.</p>
        <div class="empty-state__actions">
            <a class="btn btn--primary" href="{{ url('/') }}">بازگشت به صفحهٔ اصلی</a>
            @auth
                <a class="btn btn--secondary" href="{{ route('dashboard') }}">داشبورد</a>
            @endauth
        </div>
    </x-error-page>
@endsection
