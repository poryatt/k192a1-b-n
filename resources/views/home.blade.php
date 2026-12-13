@extends('layouts.app')

@section('title', 'کابین حقوق و بیمه ۱۴۰۵ — نمونهٔ غیرتولیدی')

@section('content')
    <div class="page-head">
        <p class="eyebrow">نمونهٔ فنی، نه محصول آمادهٔ بهره‌برداری</p>
        <h1>حقوق را محاسبه نکن؛ قابل اثبات کن.</h1>
        <p class="lead">
            کابین برای SMEهای ۱۰ تا ۸۰ نفره ساخته می‌شود: پروندهٔ سازمان و کارمند، کنترل دسترسی،
            ردپای تغییرات و سپس محاسبهٔ تاریخ‌دار حقوق و بیمه. این نسخه فقط پایهٔ سازمان و افراد را نشان می‌دهد.
        </p>
    </div>

    <div class="notice notice--warning" role="status">
        <strong>این نسخه غیرتولیدی است.</strong>
        هیچ محاسبهٔ حقوق، بیمه یا مالیات، هیچ بستهٔ قواعد ۱۴۰۵/۱۴۰۶ و هیچ خروجی رسمی در آن وجود ندارد.
        دروازه‌های G1 تا G6 هنوز باز هستند و داده‌ها ساختگی‌اند.
    </div>

    <div class="grid">
        <section class="card" aria-labelledby="done-title">
            <h2 id="done-title">در این نمونه آماده است</h2>
            <ul class="check-list">
                <li><span class="status status--ok">آماده</span> ورود، نشست و خروج امن</li>
                <li><span class="status status--ok">آماده</span> نقش‌ها و مجوزهای سمت سرور</li>
                <li><span class="status status--ok">آماده</span> شرکت، شعبه، واحد سازمانی و عنوان شغلی</li>
                <li><span class="status status--ok">آماده</span> پروندهٔ کارمند با کد ملی رمزنگاری‌شده</li>
                <li><span class="status status--ok">آماده</span> گزارش رویدادهای حساس (Append-only)</li>
            </ul>
        </section>

        <section class="card" aria-labelledby="not-yet-title">
            <h2 id="not-yet-title">هنوز آماده نیست</h2>
            <ul class="plain-list">
                <li>قرارداد و مزایا (F03)</li>
                <li>حضور و مرخصی (F04–F05)</li>
                <li>بستهٔ قواعد و محاسبهٔ حقوق (F06–F10)</li>
                <li>فیش، بیمه، مالیات و خروجی‌ها (F11–F14)</li>
                <li>پشتیبان‌گیری و مهلت‌های قانونی (F17–F18)</li>
            </ul>
        </section>
    </div>

    <div class="card home-cta">
        <div>
            <h2>ورود به نمونه</h2>
            <p>با حساب نمایشی وارد شوید و پروندهٔ سازمان و کارمندان ساختگی را ببینید.</p>
        </div>
        <a class="btn btn--primary" href="{{ route('login') }}">ورود به کابین</a>
    </div>
@endsection
