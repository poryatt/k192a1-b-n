<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'کابین حقوق و بیمه ۱۴۰۵')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preload" href="{{ asset('fonts/vazirmatn/Vazirmatn-variable.woff2?v=33.003') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.rtl.min.css') }}?v=5.3.9">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#main-content">پرش به محتوای اصلی</a>

    <div class="public-shell">
        <header class="public-nav">
            <div class="public-nav__inner">
                <a class="public-brand" href="{{ url('/') }}">
                    <span class="brand-mark" aria-hidden="true">ک</span>
                    <span>کابین حقوق و بیمه ۱۴۰۵</span>
                </a>
                <div class="public-nav__actions">
                    <span class="env-pill">
                        <span class="env-pill__dot" aria-hidden="true"></span>
                        نمونهٔ غیرتولیدی
                    </span>
                    @auth
                        <a class="btn btn--secondary btn--sm" href="{{ route('dashboard') }}">داشبورد</a>
                    @else
                        <a class="btn btn--primary btn--sm" href="{{ route('login') }}">ورود به کابین</a>
                    @endauth
                </div>
            </div>
        </header>

        <main id="main-content" class="public-main" tabindex="-1">
            @yield('content')
        </main>

        <footer class="public-footer">
            <div class="public-footer__inner">
                <span>نمونهٔ فنی غیرتولیدی — بدون محاسبهٔ حقوق، بیمه یا مالیات.</span>
                <span>داده‌ها ساختگی‌اند · دروازه‌های G1–G6 باز است</span>
            </div>
        </footer>
    </div>

    <script src="{{ asset('vendor/alpinejs/alpine.min.js') }}?v=3.17.6" defer></script>
    @stack('scripts')
</body>
</html>
