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
    <script>try{if(localStorage.getItem("kabin-sidebar-collapsed")==="1")document.documentElement.classList.add("sidebar-collapsed");}catch(e){}</script>
    <script>try{var t=localStorage.getItem("kabin-theme");if(t==="dark"||(!t&&window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches))document.documentElement.dataset.theme="dark";}catch(e){}</script>
    <script>
        /* ADR-029 F3: mark the document when a cross-document View Transition
         * owns the page entrance (pagereveal + e.viewTransition), so the CSS
         * fallback cascade and JS reveal/counter motion stay out of its way. */
        (function () {
            window.__kabinPageReveal = { happened: false, viewTransition: null };
            window.addEventListener("pagereveal", function (e) {
                window.__kabinPageReveal.happened = true;
                if (e.viewTransition) {
                    window.__kabinPageReveal.viewTransition = e.viewTransition;
                    document.documentElement.classList.add("vt-active");
                }
            });
        })();
    </script>
    <style>[x-cloak]{display:none!important}</style>
    @stack('head')
</head>
<body
    x-data="{
        navOpen: false,
        openNav() {
            this.navOpen = true;
            this.$nextTick(() => this.$refs.navClose?.focus());
        },
        closeNav() {
            this.navOpen = false;
            this.$nextTick(() => this.$refs.navToggle?.focus());
        }
    }"
    :class="{ 'nav-open': navOpen }"
    @keydown.escape.window="if (navOpen) closeNav()"
>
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

    @php
        $shellUser = auth()->user();
        $shellCompany = $shellUser?->company;
        $shellRole = \App\Models\User::ROLE_LABELS[$shellUser?->getRoleNames()->first()] ?? 'کاربر';
        $initial = $shellUser ? mb_substr($shellUser->name, 0, 1) : 'ک';
        $shellNotifications = $shellCompany
            ? \App\Models\AuditLog::where('company_id', $shellCompany->id)->latest()->limit(6)->get()
            : collect();
        $shellTodayCount = $shellCompany
            ? \App\Models\AuditLog::where('company_id', $shellCompany->id)->where('created_at', '>=', now()->startOfDay())->count()
            : 0;
        $shellAuditMap = require resource_path('views/partials/audit-map.php');
    @endphp

    <div class="app-shell">
        <div
            class="sidebar-overlay"
            x-show="navOpen"
            x-cloak
            x-transition:enter="motion-fade-enter"
            x-transition:enter-start="motion-fade-enter-start"
            x-transition:enter-end="motion-fade-enter-end"
            x-transition:leave="motion-fade-leave"
            x-transition:leave-start="motion-fade-leave-start"
            x-transition:leave-end="motion-fade-leave-end"
            @click="closeNav()"
            aria-hidden="true"
        ></div>

        <aside id="sidebar" class="sidebar" :class="{ 'is-open': navOpen }" aria-label="نوار کناری">
            <div class="sidebar__head">
                <a class="sidebar__brand" href="{{ route('dashboard') }}">
                    <span class="brand-mark" aria-hidden="true">ک</span>
                    <span class="brand-copy">
                        <span class="brand-copy__name">کابین حقوق و بیمه</span>
                        <span class="brand-copy__sub">۱۴۰۵</span>
                    </span>
                </a>
                <button
                    type="button"
                    class="icon-button sidebar__close"
                    x-ref="navClose"
                    @click="closeNav()"
                    aria-label="بستن منوی ناوبری"
                >
                    <x-icon name="close" :size="18" />
                </button>
            </div>

            <button
                type="button"
                id="sidebarToggle"
                class="sidebar-toggle"
                aria-expanded="true"
                aria-controls="sidebar"
                aria-label="جمع‌کردن نوار کناری"
                title="جمع‌کردن نوار کناری"
            >
                <x-icon name="chevron-right" :size="18" />
                <span class="sidebar-toggle__label">جمع‌کردن</span>
            </button>

            <nav class="sidebar__nav" aria-label="ناوبری اصلی">
                <div class="nav-group">
                    <span class="nav-group__label">کار روزانه</span>
                    <a class="nav-link" title="داشبورد" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                        <span class="nav-link__indicator" aria-hidden="true"></span>
                        <x-icon name="dashboard" />
                        <span class="nav-link__label">داشبورد</span>
                    </a>
                    <a class="nav-link" title="پیشرفت پروژه" href="{{ route('dashboard.progress') }}" @if (request()->routeIs('dashboard.progress')) aria-current="page" @endif>
                        <span class="nav-link__indicator" aria-hidden="true"></span>
                        <x-icon name="activity" />
                        <span class="nav-link__label">پیشرفت پروژه</span>
                    </a>
                    <a class="nav-link" title="تست حرکت" href="{{ route('motion-test') }}" @if (request()->routeIs('motion-test')) aria-current="page" @endif>
                        <span class="nav-link__indicator" aria-hidden="true"></span>
                        <x-icon name="eye" />
                        <span class="nav-link__label">تست حرکت</span>
                    </a>
                    @can('viewAny', App\Models\Employee::class)
                        <a class="nav-link" title="کارمندان" href="{{ route('employees.index') }}" @if (request()->routeIs('employees.*')) aria-current="page" @endif>
                            <span class="nav-link__indicator" aria-hidden="true"></span>
                            <x-icon name="users" />
                            <span class="nav-link__label">کارمندان</span>
                        </a>
                    @endcan
                    @can('viewAny', App\Models\PayPeriod::class)
                        <a class="nav-link" title="کارکرد و حضور" href="{{ route('attendance.periods.index') }}" @if (request()->routeIs('attendance.*')) aria-current="page" @endif>
                            <span class="nav-link__indicator" aria-hidden="true"></span>
                            <x-icon name="clock" />
                            <span class="nav-link__label">کارکرد و حضور</span>
                        </a>
                    @endcan
                </div>

                @if ($shellUser?->can('organization.view'))
                    <div class="nav-group">
                        <span class="nav-group__label">سازمان</span>
                        <a class="nav-link" title="ساختار سازمانی" href="{{ route('organization.index') }}" @if (request()->routeIs('organization.*')) aria-current="page" @endif>
                            <span class="nav-link__indicator" aria-hidden="true"></span>
                            <x-icon name="building" />
                            <span class="nav-link__label">ساختار سازمانی</span>
                        </a>
                    </div>
                @endif

                @if ($shellUser?->can('contracts.view') || $shellUser?->can('allowances.view'))
                    <div class="nav-group">
                        <span class="nav-group__label">حقوق و مزایا</span>
                        @if ($shellUser?->can('allowances.view'))
                            <a class="nav-link" title="انواع مزایا" href="{{ route('settings.allowance-types.index') }}" @if (request()->routeIs('settings.allowance-types.*')) aria-current="page" @endif>
                                <span class="nav-link__indicator" aria-hidden="true"></span>
                                <x-icon name="file" />
                                <span class="nav-link__label">انواع مزایا</span>
                            </a>
                        @endif
                    </div>
                @endif

                @if ($shellUser?->can('audit.view') || $shellUser?->can('company.manage') || $shellUser?->can('users.view'))
                    <div class="nav-group">
                        <span class="nav-group__label">کنترل و شفافیت</span>
                        @if ($shellUser?->can('audit.view'))
                            <a class="nav-link" title="گزارش رویدادها" href="{{ route('audit.index') }}" @if (request()->routeIs('audit.*')) aria-current="page" @endif>
                                <span class="nav-link__indicator" aria-hidden="true"></span>
                                <x-icon name="activity" />
                                <span class="nav-link__label">گزارش رویدادها</span>
                            </a>
                        @endif
                        @if ($shellUser?->can('users.view'))
                            <a class="nav-link" title="کاربران" href="{{ route('settings.users.index') }}" @if (request()->routeIs('settings.users.*')) aria-current="page" @endif>
                                <span class="nav-link__indicator" aria-hidden="true"></span>
                                <x-icon name="users" />
                                <span class="nav-link__label">کاربران</span>
                            </a>
                        @endif
                        @if ($shellUser?->can('company.manage'))
                            <a class="nav-link" title="تنظیمات شرکت" href="{{ route('settings.company.edit') }}" @if (request()->routeIs('settings.company.*')) aria-current="page" @endif>
                                <span class="nav-link__indicator" aria-hidden="true"></span>
                                <x-icon name="settings" />
                                <span class="nav-link__label">تنظیمات شرکت</span>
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

        <div class="app-frame" :inert="navOpen">
            <header class="topbar">
                <div class="topbar__inner">
                    <div class="topbar__start">
                        <button
                            type="button"
                            class="icon-button menu-button"
                            x-ref="navToggle"
                            @click="openNav()"
                            :aria-expanded="navOpen ? 'true' : 'false'"
                            aria-controls="sidebar"
                            aria-label="منوی ناوبری"
                            :aria-label="navOpen ? 'بستن منوی ناوبری' : 'باز کردن منوی ناوبری'"
                        >
                            <x-icon name="menu" />
                        </button>
                        <div class="topbar__context">
                            <span class="topbar__icon" aria-hidden="true"><x-icon name="building" :size="17" /></span>
                            <span class="topbar__text">
                                <span class="topbar__label">فضای کاری</span>
                                <span class="topbar__value">{{ $shellCompany?->name ?? 'کابین' }}</span>
                            </span>
                        </div>
                    </div>

                    <div class="topbar__actions">
                        <div class="notif" x-data="{ open: false }" @keydown.escape.window="open = false">
                            <button
                                type="button"
                                class="icon-button notif__btn"
                                @click="open = !open"
                                :aria-expanded="open ? 'true' : 'false'"
                                aria-haspopup="true"
                                aria-label="اعلان‌ها"
                                title="اعلان‌ها"
                            >
                                <x-icon name="bell" :size="19" />
                                @if ($shellTodayCount > 0)
                                    <span class="notif__badge"><x-fa-num :value="$shellTodayCount" /></span>
                                @endif
                            </button>
                            <div
                                class="notif__panel"
                                x-show="open"
                                x-cloak
                                x-transition:enter="motion-pop-enter"
                                x-transition:enter-start="motion-pop-enter-start"
                                x-transition:enter-end="motion-pop-enter-end"
                                x-transition:leave="motion-pop-leave"
                                x-transition:leave-start="motion-pop-leave-start"
                                x-transition:leave-end="motion-pop-leave-end"
                                @click.outside="open = false"
                                role="region"
                                aria-label="آخرین رویدادها"
                            >
                                <div class="notif__head">
                                    <x-icon name="bell" :size="17" />
                                    <span>آخرین رویدادها</span>
                                    @if ($shellTodayCount > 0)
                                        <span class="count-pill"><x-fa-num :value="$shellTodayCount" /> امروز</span>
                                    @endif
                                </div>
                                @if ($shellNotifications->isNotEmpty())
                                    <ul class="notif__list">
                                        @foreach ($shellNotifications as $shellLog)
                                            <li class="notif__item">
                                                <span class="notif__dot" aria-hidden="true"></span>
                                                <span class="notif__body">
                                                    <span class="notif__title"><x-audit-action :action="$shellLog->action" :label="$shellAuditMap['actions'][$shellLog->action] ?? null" /></span>
                                                    <span class="notif__meta"><time datetime="{{ $shellLog->created_at->toIso8601String() }}"><x-fa-num :value="\App\Support\Jalali::dateTime($shellLog->created_at)" /></time> · {{ $shellLog->user_id === auth()->id() ? 'شما' : 'کاربر' }}</span>
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="notif__empty">اعلان تازه‌ای نیست.</p>
                                @endif
                                @if ($shellUser?->can('audit.view'))
                                    <div class="notif__foot">
                                        <a class="text-link" href="{{ route('audit.index') }}">همهٔ رویدادها<x-icon name="chevron-left" :size="14" /></a>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <button type="button" id="themeToggle" class="icon-button" aria-pressed="false" aria-label="حالت تاریک" title="حالت تاریک">
                            <x-icon name="moon" :size="19" class="theme-icon-moon" />
                            <x-icon name="sun" :size="19" class="theme-icon-sun" />
                        </button>

                        <span class="topbar__date">
                            <x-icon name="calendar" :size="16" />
                            <span>@yield('today', \App\Support\Jalali::date(now()))</span>
                            <span class="topbar__sep" aria-hidden="true">·</span>
                            <span class="topbar__time" data-clock></span>
                        </span>
                    </div>
                </div>
            </header>

            <main id="main-content" class="app-main" tabindex="-1">
                @if (session('status'))
                    <div
                        class="alert alert--success"
                        role="status"
                        x-data="{ shown: true }"
                        x-show="shown"
                        x-transition:enter="motion-fade-enter"
                        x-transition:enter-start="motion-fade-enter-start"
                        x-transition:enter-end="motion-fade-enter-end"
                        x-transition:leave="motion-fade-leave"
                        x-transition:leave-start="motion-fade-leave-start"
                        x-transition:leave-end="motion-fade-leave-end"
                    >
                        <span class="alert__icon"><x-icon name="check" :size="18" /></span>
                        <span class="alert__content">
                            <span class="alert__title">انجام شد</span>
                            <span class="alert__body">{{ session('status') }}</span>
                        </span>
                        <button type="button" class="icon-button alert__dismiss" @click="shown = false" aria-label="بستن پیام">
                            <x-icon name="close" :size="16" />
                        </button>
                    </div>
                @endif

                @if (session('warning'))
                    <div
                        class="alert alert--warning"
                        role="alert"
                        x-data="{ shown: true }"
                        x-show="shown"
                        x-transition:enter="motion-fade-enter"
                        x-transition:enter-start="motion-fade-enter-start"
                        x-transition:enter-end="motion-fade-enter-end"
                        x-transition:leave="motion-fade-leave"
                        x-transition:leave-start="motion-fade-leave-start"
                        x-transition:leave-end="motion-fade-leave-end"
                    >
                        <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
                        <span class="alert__content">
                            <span class="alert__title">نیازمند بررسی</span>
                            <span class="alert__body">{{ session('warning') }}</span>
                        </span>
                        <button type="button" class="icon-button alert__dismiss" @click="shown = false" aria-label="بستن پیام">
                            <x-icon name="close" :size="16" />
                        </button>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="app-footer">
                <div class="app-footer__inner">
                    <span>بدون منطق حقوق و بیمه؛ داده‌ها ساختگی هستند.</span>
                    <span class="ltr">Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }}</span>
                </div>
            </footer>
        </div>
    </div>

    {{-- ADR-029 F4: only under OS reduced motion, explain why nothing moves. --}}
    <div
        class="alert alert--info motion-notice"
        data-motion-notice
        role="status"
        aria-live="polite"
        x-data="{
            reduced: window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)').matches : false,
            dismissed: (() => { try { return sessionStorage.getItem('kabin-motion-notice-dismissed') === '1'; } catch (e) { return false; } })(),
            dismissNotice() {
                this.dismissed = true;
                try { sessionStorage.setItem('kabin-motion-notice-dismissed', '1'); } catch (e) {}
            }
        }"
        x-show="reduced && !dismissed"
        x-cloak
        x-transition:enter="motion-pop-enter"
        x-transition:enter-start="motion-pop-enter-start"
        x-transition:enter-end="motion-pop-enter-end"
        x-transition:leave="motion-pop-leave"
        x-transition:leave-start="motion-pop-leave-start"
        x-transition:leave-end="motion-pop-leave-end"
    >
        <span class="alert__icon" aria-hidden="true"><x-icon name="alert" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__body">کاهش حرکت در سیستم‌عامل شما فعال است؛ بنابراین انیمیشن‌های برنامه غیرفعال شده‌اند.</span>
        </span>
        <button type="button" class="btn btn--secondary btn--sm motion-notice__dismiss" @click="dismissNotice()">متوجه شدم</button>
    </div>

    <script src="{{ asset('vendor/alpinejs/alpine.min.js') }}?v=3.17.6" defer></script>
    <script src="{{ asset('js/motion.js') }}?v={{ filemtime(public_path('js/motion.js')) }}" defer></script>
    <script>
        window.inlineEditor = function (add, edit) {
            return {
                add: add,
                edit: edit,
                focusFirst: function (panel) {
                    if (!panel) return;
                    var tries = 0;
                    var attempt = function () {
                        var field = panel.querySelector('input:not([type=hidden]), select, textarea');
                        if (field) {
                            field.focus();
                            if (document.activeElement === field) return;
                        }
                        if (tries++ < 6) requestAnimationFrame(attempt);
                    };
                    requestAnimationFrame(attempt);
                },
                openAdd: function () {
                    this.add = true;
                    this.$nextTick(() => this.focusFirst(this.$refs.addPanel));
                },
                closeAdd: function () {
                    this.add = false;
                    this.$nextTick(() => {
                        if (this.$refs.addTrigger) this.$refs.addTrigger.focus();
                    });
                },
                toggleEdit: function (id) {
                    this.edit = this.edit === id ? null : id;
                    if (this.edit === id) {
                        this.$nextTick(() => this.focusFirst(this.$refs['editor-' + id]));
                    }
                },
                closeEdit: function (id) {
                    this.edit = null;
                    this.$nextTick(() => {
                        var trigger = this.$refs['trigger-' + id];
                        if (trigger) trigger.focus();
                    });
                }
            };
        };

        document.addEventListener('DOMContentLoaded', function () {
            var sidebarToggle = document.getElementById('sidebarToggle');
            if (sidebarToggle) {
                var syncSidebarToggle = function () {
                    var collapsed = document.documentElement.classList.contains('sidebar-collapsed');
                    sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                    var label = collapsed ? 'گسترش نوار کناری' : 'جمع‌کردن نوار کناری';
                    sidebarToggle.setAttribute('aria-label', label);
                    sidebarToggle.title = label;
                    var text = sidebarToggle.querySelector('.sidebar-toggle__label');
                    if (text) text.textContent = collapsed ? 'گسترش' : 'جمع‌کردن';
                };
                syncSidebarToggle();
                sidebarToggle.addEventListener('click', function () {
                    var collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                    try {
                        localStorage.setItem('kabin-sidebar-collapsed', collapsed ? '1' : '0');
                    } catch (e) {}
                    syncSidebarToggle();
                });
            }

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

            var clockEl = document.querySelector('[data-clock]');
            if (clockEl) {
                var tickClock = function () {
                    clockEl.textContent = new Date().toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
                };
                tickClock();
                window.setInterval(tickClock, 30000);
            }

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
