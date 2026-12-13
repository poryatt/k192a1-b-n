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
    <style>[x-cloak]{display:none!important}</style>
    @stack('head')
</head>
<body>
    <a class="skip-link" href="#main-content">پرش به محتوای اصلی</a>

    @php
        $shellUser = auth()->user();
        $shellCompany = $shellUser?->company;
        $roleLabels = [
            'owner' => 'مالک کسب‌وکار',
            'hr' => 'منابع انسانی',
            'accountant' => 'حسابدار',
        ];
        $shellRole = $roleLabels[$shellUser?->getRoleNames()->first()] ?? 'کاربر';
        $initial = $shellUser ? mb_substr($shellUser->name, 0, 1) : 'ک';
    @endphp

    <div class="app-shell" x-data="{ navOpen: false }" @keydown.escape.window="navOpen = false">
        <div class="sidebar-overlay" x-show="navOpen" x-cloak @click="navOpen = false" aria-hidden="true"></div>

        <aside id="sidebar" class="sidebar" :class="{ 'is-open': navOpen }" aria-label="نوار کناری">
            <a class="sidebar__brand" href="{{ route('dashboard') }}">
                <span class="brand-mark" aria-hidden="true">ک</span>
                <span class="brand-copy">
                    <span class="brand-copy__name">کابین حقوق و بیمه</span>
                    <span class="brand-copy__sub">۱۴۰۵ · نمونهٔ غیرتولیدی</span>
                </span>
            </a>

            <nav class="sidebar__nav" aria-label="ناوبری اصلی">
                <div class="nav-group">
                    <span class="nav-group__label">کار روزانه</span>
                    <a class="nav-link" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                        <x-icon name="dashboard" />
                        <span>داشبورد</span>
                    </a>
                    @can('viewAny', App\Models\Employee::class)
                        <a class="nav-link" href="{{ route('employees.index') }}" @if (request()->routeIs('employees.*')) aria-current="page" @endif>
                            <x-icon name="users" />
                            <span>کارمندان</span>
                        </a>
                    @endcan
                </div>

                @if ($shellUser?->can('organization.view'))
                    <div class="nav-group">
                        <span class="nav-group__label">سازمان</span>
                        <a class="nav-link" href="{{ route('organization.index') }}" @if (request()->routeIs('organization.*')) aria-current="page" @endif>
                            <x-icon name="building" />
                            <span>ساختار سازمانی</span>
                        </a>
                    </div>
                @endif

                @if ($shellUser?->can('audit.view') || $shellUser?->can('company.manage'))
                    <div class="nav-group">
                        <span class="nav-group__label">کنترل و شفافیت</span>
                        @if ($shellUser?->can('audit.view'))
                            <a class="nav-link" href="{{ route('audit.index') }}" @if (request()->routeIs('audit.*')) aria-current="page" @endif>
                                <x-icon name="activity" />
                                <span>گزارش رویدادها</span>
                            </a>
                        @endif
                        @if ($shellUser?->can('company.manage'))
                            <a class="nav-link" href="{{ route('settings.company.edit') }}" @if (request()->routeIs('settings.*')) aria-current="page" @endif>
                                <x-icon name="settings" />
                                <span>تنظیمات شرکت</span>
                            </a>
                        @endif
                    </div>
                @endif
            </nav>

            <div class="sidebar__footer">
                <div class="workspace-card">
                    <span class="workspace-card__label">فضای کاری</span>
                    <span class="workspace-card__name">{{ $shellCompany?->name ?? 'بدون شرکت' }}</span>
                    <span class="workspace-card__meta">
                        <x-icon name="shield" :size="12" />
                        دادهٔ ساختگی · بدون محاسبهٔ حقوق
                    </span>
                </div>

                <div class="user-card">
                    <span class="avatar" aria-hidden="true">{{ $initial }}</span>
                    <span class="user-card__meta">
                        <span class="user-card__name">{{ $shellUser?->name }}</span>
                        <span class="user-card__role">{{ $shellRole }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="icon-button" aria-label="خروج از حساب" title="خروج از حساب">
                            <x-icon name="logout" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="app-frame">
            <header class="topbar">
                <div class="topbar__start">
                    <button
                        type="button"
                        class="icon-button menu-button"
                        @click="navOpen = ! navOpen"
                        :aria-expanded="navOpen ? 'true' : 'false'"
                        aria-controls="sidebar"
                        :aria-label="navOpen ? 'بستن منوی ناوبری' : 'باز کردن منوی ناوبری'"
                    >
                        <x-icon name="menu" />
                    </button>
                    <div class="topbar__context">
                        <span class="topbar__label">فضای کاری</span>
                        <span class="topbar__value">{{ $shellCompany?->name ?? 'کابین' }}</span>
                    </div>
                </div>

                <div class="topbar__actions">
                    <span class="topbar__date">
                        <x-icon name="calendar" :size="16" />
                        <span>@yield('today', \App\Support\Jalali::date(now()))</span>
                    </span>
                    <span class="env-pill">
                        <span class="env-pill__dot" aria-hidden="true"></span>
                        نمونهٔ غیرتولیدی
                    </span>
                </div>
            </header>

            <main id="main-content" class="app-main" tabindex="-1">
                @if (session('status'))
                    <div class="alert alert--success" role="status">
                        <span class="alert__icon"><x-icon name="check" :size="18" /></span>
                        <span class="alert__content">
                            <span class="alert__title">انجام شد</span>
                            <span class="alert__body">{{ session('status') }}</span>
                        </span>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="app-footer">
                <div class="app-footer__inner">
                    <span>نمونهٔ غیرتولیدی — بدون منطق حقوق و بیمه؛ داده‌ها ساختگی هستند.</span>
                    <span class="ltr">Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }}</span>
                </div>
            </footer>
        </div>
    </div>

    <script src="{{ asset('vendor/alpinejs/alpine.min.js') }}?v=3.17.6" defer></script>
    @stack('scripts')
</body>
</html>
