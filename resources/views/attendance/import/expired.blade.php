@extends('layouts.app')

@section('title', 'پیش‌نمایش منقضی — کابین حقوق و بیمه ۱۴۰۵')

@section('content')
    <nav class="breadcrumb" aria-label="مسیر صفحه">
        <a href="{{ route('attendance.periods.index') }}">کارکرد و حضور</a>
        <x-icon name="chevron-left" :size="14" />
        <span aria-current="page">پیش‌نمایش منقضی</span>
    </nav>

    <section class="card" aria-labelledby="preview-expired-title">
        <div class="card__body">
            <div class="empty-state">
                <span class="empty-state__icon"><x-icon name="clock" :size="22" /></span>
                <h1 id="preview-expired-title">پیش‌نمایش منقضی شد</h1>
                <p>{{ $message ?? 'مهلت این پیش‌نمایش به پایان رسیده است.' }}</p>
                <p class="card__meta">فایل ذخیره‌شده و پیش‌نمایش حذف شدند و هیچ داده‌ای وارد کارکرد نشد.</p>
                <div class="empty-state__actions">
                    <a class="btn btn--primary" href="{{ route('attendance.import.create') }}">ساخت پیش‌نمایش تازه</a>
                    <a class="btn btn--secondary" href="{{ route('attendance.periods.index') }}">بازگشت به دوره‌ها</a>
                </div>
            </div>
        </div>
    </section>
@endsection
