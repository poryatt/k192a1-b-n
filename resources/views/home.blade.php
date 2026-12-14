@extends('layouts.guest')

@section('title', 'کابین حقوق و بیمه ۱۴۰۵ — نمونهٔ غیرتولیدی')

@section('content')
    <section class="home-hero" aria-labelledby="hero-title">
        <div class="home-hero__copy">
            <span class="env-pill env-pill--start">
                <span class="env-pill__dot" aria-hidden="true"></span>
                نمونهٔ فنی، نه محصول آمادهٔ بهره‌برداری
            </span>
            <h1 id="hero-title">حقوق را محاسبه نکن؛ قابل اثبات کن.</h1>
            <p class="home-hero__lead">
                کابین برای کسب‌وکارهای ۱۰ تا ۸۰ نفره ساخته می‌شود: پروندهٔ سازمان و کارمند،
                کنترل دسترسی، ردپای تغییرات و سپس محاسبهٔ تاریخ‌دار حقوق و بیمه.
                این نسخه فقط پایهٔ سازمان و افراد را نشان می‌دهد.
            </p>
            <div class="home-hero__actions">
                <a class="btn btn--primary" href="{{ route('login') }}">
                    ورود به کابین
                    <x-icon name="arrow-left" :size="18" />
                </a>
                <a class="btn btn--secondary" href="#status">وضعیت این نسخه</a>
            </div>
            <p class="home-hero__note">
                بدون محاسبهٔ حقوق · بدون مقدار قانونی · داده‌ها ساختگی
            </p>
        </div>

        <div class="preview" role="img" aria-label="پیش‌نمایش ساختگی داشبورد کابین: نوار کناری، سه شاخص و فهرست کارمندان نمونه">
            <div class="preview__bar">
                <span>پیش‌نمایش داشبورد — دادهٔ ساختگی</span>
                <span class="preview__dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="preview__body" aria-hidden="true">
                <div class="preview__rail">
                    <span class="is-active">داشبورد</span>
                    <span>کارمندان</span>
                    <span>سازمان</span>
                    <span>رویدادها</span>
                    <span>تنظیمات</span>
                </div>
                <div class="preview__content">
                    <span class="preview__title">داشبورد شرکت نمونه</span>
                    <div class="preview__stats">
                        <div class="preview__stat"><b>۶</b><span>کارمند فعال</span></div>
                        <div class="preview__stat"><b>۲</b><span>شعبه</span></div>
                        <div class="preview__stat"><b>۴</b><span>واحد سازمانی</span></div>
                    </div>
                    <div class="preview__table">
                        <div class="preview__row preview__row--head">
                            <span>کارمند</span>
                            <span>واحد</span>
                            <span>وضعیت</span>
                        </div>
                        <div class="preview__row">
                            <span class="preview__name"><span class="preview__avatar">ل</span> لیلا صادقی</span>
                            <span>مالی</span>
                            <span>فعال</span>
                        </div>
                        <div class="preview__row">
                            <span class="preview__name"><span class="preview__avatar">م</span> مهدی رضایی</span>
                            <span>فنی</span>
                            <span>فعال</span>
                        </div>
                        <div class="preview__row">
                            <span class="preview__name"><span class="preview__avatar">ن</span> نگار کریمی</span>
                            <span>منابع انسانی</span>
                            <span>معلق</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="alert alert--warning" role="status">
        <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">این نسخه غیرتولیدی است.</span>
            <span class="alert__body">
                هیچ محاسبهٔ حقوق، بیمه یا مالیات، هیچ بستهٔ قواعد ۱۴۰۵/۱۴۰۶ و هیچ خروجی رسمی در آن وجود ندارد.
                دروازه‌های G1 تا G6 هنوز باز هستند و داده‌ها ساختگی‌اند.
            </span>
        </span>
    </div>

    <section class="home-band" aria-labelledby="principles-title">
        <div class="home-band__head">
            <h2 id="principles-title">سه چیزی که کابین را متفاوت می‌کند</h2>
            <p>هدف، جایگزینی حسابدار نیست؛ دادن مدرک و کنترل به کسی است که نتیجه را تأیید می‌کند.</p>
        </div>

        <div class="principles-grid">
            <article class="principle">
                <span class="principle__index" aria-hidden="true">۱</span>
                <h3>قواعد تاریخ‌دار، بدون حدس</h3>
                <p>هر نرخ و آستانه با تاریخ اعتبار ذخیره می‌شود؛ محاسبه با قاعدهٔ همان دوره انجام می‌شود، نه آخرین رکورد.</p>
            </article>
            <article class="principle">
                <span class="principle__index" aria-hidden="true">۲</span>
                <h3>کنترل پیش از ارسال</h3>
                <p>خطای بازدارنده از هشدار قابل تأیید جدا می‌شود تا فایل بیمه و مالیات با چشم باز ارسال شود.</p>
            </article>
            <article class="principle">
                <span class="principle__index" aria-hidden="true">۳</span>
                <h3>اصلاح ردپادار</h3>
                <p>دورهٔ تأییدشده حذف یا بازنویسی نمی‌شود؛ هر اصلاح، نسخه و دلیل خودش را نگه می‌دارد.</p>
            </article>
        </div>
    </section>

    <section id="status" class="home-band" aria-labelledby="status-title">
        <div class="home-band__head">
            <h2 id="status-title">وضعیت واقعی این نسخه</h2>
            <p>
                تنها پایهٔ سازمان، پروندهٔ کارمند، نقش‌ها و گزارش رویدادها آماده است.
                محاسبهٔ حقوق تا تأیید بستهٔ قواعد و دروازه‌های اعتبارسنجی پیاده‌سازی نمی‌شود.
            </p>
        </div>

        <div class="status-columns">
            <div class="status-column status-column--ready">
                <p class="status-column__label">
                    <x-icon name="check" :size="18" />
                    آماده است
                </p>
                <ul class="status-verdict status-verdict--ready">
                    <li><x-icon name="check" :size="16" /> ورود، نشست و خروج امن</li>
                    <li><x-icon name="check" :size="16" /> نقش‌ها و مجوزهای سمت سرور</li>
                    <li><x-icon name="check" :size="16" /> شرکت، شعبه، واحد و عنوان شغلی</li>
                    <li><x-icon name="check" :size="16" /> پروندهٔ کارمند با کد ملی رمزنگاری‌شده</li>
                    <li><x-icon name="check" :size="16" /> گزارش فقط-افزودنی رویدادها</li>
                </ul>
                <div class="empty-state__actions">
                    <a class="btn btn--secondary btn--sm" href="{{ route('login') }}">ورود با حساب نمایشی</a>
                </div>
            </div>

            <div class="status-column status-column--missing">
                <p class="status-column__label">
                    <x-icon name="clock" :size="18" />
                    آماده نیست
                </p>
                <ul class="status-verdict status-verdict--missing">
                    <li><x-icon name="clock" :size="16" /> قرارداد و مزایای تاریخ‌دار <code class="ltr">F03</code></li>
                    <li><x-icon name="clock" :size="16" /> حضور و مرخصی <code class="ltr">F04–F05</code></li>
                    <li><x-icon name="clock" :size="16" /> بستهٔ قواعد و محاسبهٔ حقوق <code class="ltr">F06–F10</code></li>
                    <li><x-icon name="clock" :size="16" /> فیش، بیمه و مالیات <code class="ltr">F11–F14</code></li>
                    <li><x-icon name="clock" :size="16" /> خروجی رسمی و ارسال <code class="ltr">F15–F18</code></li>
                </ul>
                <p class="field__hint">
                    این موارد با داده و قاعدهٔ ساختگی نمایش داده نمی‌شوند.
                </p>
            </div>
        </div>
    </section>
@endsection
