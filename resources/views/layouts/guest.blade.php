<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'کابین حقوق و بیمه ۱۴۰۵')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preload" href="{{ asset('fonts/vazirmatn/Vazirmatn-variable.woff2?v=33.003') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.rtl.min.css') }}?v=5.3.9">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script>window.matchMedia&&!window.matchMedia("(prefers-reduced-motion: reduce)").matches&&document.documentElement.classList.add("js-motion");</script>
    <script>try{var t=localStorage.getItem("kabin-theme");if(t==="dark"||(!t&&window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches))document.documentElement.dataset.theme="dark";}catch(e){}</script>
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#main-content">پرش به محتوای اصلی</a>

    <div class="ambient" aria-hidden="true">
        <span class="ambient__orb ambient__orb--jade"></span>
        <span class="ambient__orb ambient__orb--amber"></span>
        <span class="ambient__orb ambient__orb--teal"></span>
        <span class="ambient__bubble ambient__bubble--1"></span>
        <span class="ambient__bubble ambient__bubble--2"></span>
        <span class="ambient__bubble ambient__bubble--3"></span>
        <span class="ambient__bubble ambient__bubble--4"></span>
        <span class="ambient__bubble ambient__bubble--5"></span>
    </div>

    <div class="public-shell">
        <header class="public-nav">
            <div class="public-nav__inner">
                <a class="public-brand" href="{{ url('/') }}">
                    <span class="brand-mark" aria-hidden="true">ک</span>
                    <span>کابین حقوق و بیمه ۱۴۰۵</span>
                </a>
                <div class="public-nav__actions">
                    <button type="button" id="themeToggle" class="icon-button" aria-pressed="false" aria-label="حالت تاریک" title="حالت تاریک">
                        <x-icon name="moon" :size="19" class="theme-icon-moon" />
                        <x-icon name="sun" :size="19" class="theme-icon-sun" />
                    </button>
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
                <span>بدون محاسبهٔ حقوق، بیمه یا مالیات.</span>
                <span>داده‌ها ساختگی‌اند · دروازه‌های G1–G6 باز است</span>
            </div>
        </footer>
    </div>

    <script src="{{ asset('vendor/alpinejs/alpine.min.js') }}?v=3.17.6" defer></script>
    <script src="{{ asset('js/motion.js') }}?v={{ filemtime(public_path('js/motion.js')) }}" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var themeToggle = document.getElementById('themeToggle');
            if (themeToggle) {
                var syncThemeToggle = function () {
                    var dark = document.documentElement.dataset.theme === 'dark';
                    themeToggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
                    var label = dark ? 'حالت روشن' : 'حالت تاریک';
                    themeToggle.setAttribute('aria-label', label);
                    themeToggle.title = label;
                };
                syncThemeToggle();
                themeToggle.addEventListener('click', function () {
                    document.documentElement.classList.add('theme-switch');
                    if (document.documentElement.dataset.theme === 'dark') {
                        delete document.documentElement.dataset.theme;
                    } else {
                        document.documentElement.dataset.theme = 'dark';
                    }
                    try {
                        localStorage.setItem('kabin-theme', document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light');
                    } catch (e) {}
                    syncThemeToggle();
                    window.setTimeout(function () {
                        document.documentElement.classList.remove('theme-switch');
                    }, 380);
                });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
