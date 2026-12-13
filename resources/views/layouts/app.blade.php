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
        <div class="container app-header__top">
            <a class="brand" href="{{ auth()->check() ? route('dashboard') : url('/') }}">
                <span class="brand__mark" aria-hidden="true">ک</span>
                <span class="brand__text">کابین حقوق و بیمه ۱۴۰۵</span>
            </a>

            <div class="app-header__meta">
                <span class="env-badge">
                    <span class="env-badge__dot" aria-hidden="true"></span>
                    نمونهٔ غیرتولیدی
                </span>

                @auth
                    <div class="user-menu">
                        <span class="user-menu__name">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn--quiet btn--sm">خروج</button>
                        </form>
                    </div>
                @endauth
            </div>
        </div>

        @auth
            <nav class="app-nav" aria-label="ناوبری اصلی">
                <div class="container app-nav__inner">
                    <a href="{{ route('dashboard') }}" @class(['app-nav__link', 'is-active' => request()->routeIs('dashboard')])>داشبورد</a>

                    @can('viewAny', App\Models\Employee::class)
                        <a href="{{ route('employees.index') }}" @class(['app-nav__link', 'is-active' => request()->routeIs('employees.*')])>کارمندان</a>
                    @endcan

                    @if (auth()->user()->can('organization.view'))
                        <a href="{{ route('organization.index') }}" @class(['app-nav__link', 'is-active' => request()->routeIs('organization.*')])>سازمان</a>
                    @endif

                    @if (auth()->user()->can('audit.view'))
                        <a href="{{ route('audit.index') }}" @class(['app-nav__link', 'is-active' => request()->routeIs('audit.*')])>گزارش رویدادها</a>
                    @endif

                    @if (auth()->user()->can('company.manage'))
                        <a href="{{ route('settings.company.edit') }}" @class(['app-nav__link', 'is-active' => request()->routeIs('settings.*')])>تنظیمات شرکت</a>
                    @endif
                </div>
            </nav>
        @endauth
    </header>

    <main id="main-content" class="container app-main" tabindex="-1">
        @if (session('status'))
            <div class="notice notice--success" role="status">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="app-footer">
        <div class="container app-footer__inner">
            <span>نمونهٔ غیرتولیدی — بدون منطق حقوق و بیمه</span>
            <span class="ltr">Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }}</span>
            <span>داده‌ها ساختگی هستند</span>
        </div>
    </footer>

    <script src="{{ asset('vendor/alpinejs/alpine.min.js') }}?v=3.17.6" defer></script>
    @stack('scripts')
</body>
</html>
