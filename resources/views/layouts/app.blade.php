<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'کابین حقوق و بیمه ۱۴۰۵')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preload" href="{{ asset('vendor/vazirmatn/Vazirmatn-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.rtl.min.css') }}?v=5.3.9">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#main-content">پرش به محتوای اصلی</a>

    <header class="app-header">
        <div class="container app-header__inner">
            <a class="brand" href="{{ url('/') }}">
                <span class="brand__mark" aria-hidden="true">ک</span>
                <span class="brand__text">کابین حقوق و بیمه ۱۴۰۵</span>
            </a>
            <span class="env-badge">
                <span class="env-badge__dot" aria-hidden="true"></span>
                محیط غیرتولیدی — Phase 0
            </span>
        </div>
    </header>

    <main id="main-content" class="container app-main" tabindex="-1">
        @yield('content')
    </main>

    <footer class="app-footer">
        <div class="container app-footer__inner">
            <span>اسکلت فنی Phase 0</span>
            <span class="ltr">Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }}</span>
            <span>بدون دادهٔ واقعی و بدون منطق حقوق</span>
        </div>
    </footer>

    <script src="{{ asset('vendor/alpinejs/alpine.min.js') }}?v=3.17.6" defer></script>
    @stack('scripts')
</body>
</html>
