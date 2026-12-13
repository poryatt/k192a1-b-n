@extends('layouts.app')

@section('title', 'کابین حقوق و بیمه ۱۴۰۵ — اسکلت Phase 0')

@section('content')
    <div class="page-head">
        <p class="eyebrow">پایهٔ فنی، نه محصول</p>
        <h1>اسکلت فارسی و راست‌به‌چپ آماده است</h1>
        <p class="lead">
            این صفحه فقط اثبات می‌کند که محیط محلی، قالب Blade و دارایی‌های ظاهری بدون CDN بالا می‌آیند.
            هیچ محاسبهٔ حقوق، بیمه یا مالیات در این نسخه وجود ندارد.
        </p>
    </div>

    <div class="notice notice--warning" role="status">
        <strong>این نسخه غیرتولیدی است.</strong>
        نه دادهٔ واقعی کارمند دارد، نه بستهٔ قواعد ۱۴۰۵، و نه قابلیت صدور فیش یا لیست بیمه.
        دروازه‌های G1 تا G6 هنوز باز هستند.
    </div>

    <div class="grid">
        <section class="card" aria-labelledby="built-title">
            <h2 id="built-title">در این گام آماده شد</h2>
            <ul class="check-list">
                <li><span class="status status--ok">آماده</span> Laravel 13.46.0 روی PHP 8.4.28</li>
                <li><span class="status status--ok">آماده</span> قالب پایه با <code dir="ltr" class="ltr">lang="fa"</code> و <code dir="ltr" class="ltr">dir="rtl"</code></li>
                <li><span class="status status--ok">آماده</span> Bootstrap RTL 5.3.9، Vazirmatn 33.0.3، Alpine.js 3.17.6 و Chart.js 4.6.3 به‌صورت محلی</li>
                <li><span class="status status--ok">آماده</span> نشانگر فوکوس، لینک پرش به محتوا، زمین‌های صفحه و احترام به کاهش حرکت</li>
                <li><span class="status status--ok">آماده</span> آزمون دود، Pint و اسکریپت <code dir="ltr" class="ltr">scripts/verify</code></li>
            </ul>
        </section>

        <section class="card" aria-labelledby="not-built-title">
            <h2 id="not-built-title">عمداً ساخته نشد</h2>
            <ul class="plain-list">
                <li>هیچ فرمول، نرخ، سقف یا معافیت حقوقی</li>
                <li>هیچ جدول دامنه‌ای، مهاجرت یا دادهٔ نمونهٔ حقوقی</li>
                <li>هیچ ورود، نقش یا مجوز کاربری</li>
                <li>هیچ فیش، لیست بیمه، گزارش مالیات یا خروجی بانکی</li>
                <li>هیچ اتصال به پورتال دولتی یا دستگاه حضور و غیاب</li>
            </ul>
        </section>
    </div>

    <section class="card" aria-labelledby="env-title">
        <h2 id="env-title">وضعیت محیط</h2>
        <table class="status-table">
            <caption>وضعیت واقعی محیط محلی Phase 0؛ خالی به معنای «تأییدنشده» است، نه «آماده».</caption>
            <thead>
                <tr>
                    <th scope="col">مؤلفه</th>
                    <th scope="col">وضعیت</th>
                    <th scope="col">توضیح</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <th scope="row">PHP و Laravel</th>
                    <td><span class="status status--ok">تأییدشده</span></td>
                    <td>PHP 8.4.28 و Laravel 13.46.0 در کانتینر محلی</td>
                </tr>
                <tr>
                    <th scope="row">دارایی‌های ظاهری</th>
                    <td><span class="status status--ok">تأییدشده</span></td>
                    <td>همهٔ فایل‌ها زیر <code dir="ltr" class="ltr">public/vendor/</code> و بدون درخواست CDN</td>
                </tr>
                <tr>
                    <th scope="row">MySQL 8.4 و Apache</th>
                    <td><span class="status status--pending">تأییدنشده</span></td>
                    <td>در این کانتینر نصب نشده‌اند؛ پذیرش نهایی Phase 0 به VPS با MySQL 8.4 و Apache وابسته است</td>
                </tr>
                <tr>
                    <th scope="row">بستهٔ قواعد ۱۴۰۵</th>
                    <td><span class="status status--blocked">مسدود</span></td>
                    <td>هیچ مقدار حقوقی وارد یا تأیید نشده است</td>
                </tr>
                <tr>
                    <th scope="row">دروازه‌های G1 تا G6</th>
                    <td><span class="status status--blocked">باز</span></td>
                    <td>هیچ مصاحبه، پایلوت پرداختی یا تأیید حسابدار ثبت نشده است</td>
                </tr>
            </tbody>
        </table>
    </section>

    <details class="card developer-note">
        <summary>دستورهای بررسی محلی</summary>
        <pre dir="ltr" class="ltr"><code>php artisan test
vendor/bin/pint --test
composer audit
sh scripts/verify</code></pre>
        <p>نتیجهٔ آزمون‌ها روی SQLite محلی است و شاهد هم‌ارزی با MySQL 8.4 نیست.</p>
    </details>
@endsection
