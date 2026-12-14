<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'ورود — کابین حقوق و بیمه ۱۴۰۵')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preload" href="{{ asset('fonts/vazirmatn/Vazirmatn-variable.woff2?v=33.003') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.rtl.min.css') }}?v=5.3.9">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#main-content">پرش به فرم ورود</a>

    <div class="auth-shell">
        <main id="main-content" class="auth-panel" tabindex="-1">
            <a class="auth-panel__brand" href="{{ url('/') }}">
                <span class="brand-mark" aria-hidden="true">ک</span>
                <span>کابین حقوق و بیمه ۱۴۰۵</span>
            </a>
            @yield('content')
        </main>

        <aside class="auth-visual" aria-label="دربارهٔ کابین">
            <a class="auth-visual__brand" href="{{ url('/') }}">
                <span class="brand-mark" aria-hidden="true">ک</span>
                <span>کابین حقوق و بیمه ۱۴۰۵</span>
            </a>

            <div class="auth-visual__body">
                <h2>حقوق را محاسبه نکن؛ قابل اثبات کن.</h2>
                <p>
                    کابین برای کنترل و اثبات حقوق و بیمه در کسب‌وکارهای کوچک ساخته می‌شود:
                    قواعد تاریخ‌دار، کنترل پیش از ارسال، اصلاح ردپادار و خروجی فارسی.
                </p>
                <ul class="auth-points">
                    <li>
                        <x-icon name="shield" :size="18" />
                        <span>جداسازی دادهٔ هر شرکت و کنترل دسترسی سمت سرور</span>
                    </li>
                    <li>
                        <x-icon name="activity" :size="18" />
                        <span>ثبت فقط-افزودنی رویدادهای حساس روی پرونده‌ها</span>
                    </li>
                    <li>
                        <x-icon name="lock" :size="18" />
                        <span>رمزنگاری کد ملی و نمایش پوشیده</span>
                    </li>
                </ul>
            </div>

            <p class="auth-visual__foot">
                نمونهٔ غیرتولیدی · هیچ محاسبهٔ حقوق یا مقدار قانونی در این نسخه وجود ندارد.
            </p>
        </aside>
    </div>

    <script src="{{ asset('vendor/alpinejs/alpine.min.js') }}?v=3.17.6" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var invalid = document.querySelector('[aria-invalid="true"]');
            if (invalid) {
                invalid.focus({ preventScroll: true });
                if (invalid.scrollIntoView) {
                    invalid.scrollIntoView({ block: 'center', behavior: 'instant' });
                }
            }

            document.addEventListener('submit', function (event) {
                var button = event.target.querySelector('[data-busy-label]');
                if (!button || button.dataset.busy === '1') return;
                button.dataset.busy = '1';
                button.setAttribute('aria-busy', 'true');
                button.style.pointerEvents = 'none';
                button.style.minInlineSize = button.offsetWidth + 'px';
                button.textContent = button.dataset.busyLabel;
                button.insertAdjacentHTML('afterbegin', '<span class="spinner" aria-hidden="true"></span>');
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
