@extends('layouts.app')

@section('title', 'پیشرفت پروژه — کابین حقوق و بیمه ۱۴۰۵')

@push('head')
    @include('dashboard.partials.progress-styles')
@endpush

@section('content')
    @php
        $summary = $overview['summary'];
        $groups = $overview['groups'];
        $groupIcons = [
            'done' => 'check',
            'active' => 'clock',
            'todo' => 'file',
            'blocked' => 'lock',
        ];
        $groupHints = [
            'done' => 'پیاده‌سازی و آزمون در نمونهٔ غیرتولیدی',
            'active' => 'در بازبینی یا آمادهٔ شروع کار',
            'todo' => 'هنوز شروع نشده است',
            'blocked' => 'منتظر تصمیم مالک، دروازه یا زیرساخت',
        ];
    @endphp

    <div class="page-header page-header--glow">
        <x-ambient-glow />
        <div class="page-header__text">
            <h1>پیشرفت پروژه</h1>
            <p class="page-context">
                <span class="page-context__item">
                    <x-icon name="building" :size="14" />
                    {{ $company?->name ?? 'کابین' }}
                </span>
                <span class="page-context__item">
                    <x-icon name="calendar" :size="14" />
                    آخرین هم‌گام‌سازی: <x-fa-num :value="$overview['updated']" />
                </span>
                <span class="page-context__item">
                    <x-icon name="activity" :size="14" />
                    مبنای مخزن: <code class="ltr">{{ $overview['baseline'] }}</code>
                </span>
            </p>
            <p class="page-header__description">
                چه کارهایی انجام شده، چه کارهایی در حال انجام است و چه کارهایی هنوز انجام نشده است.
                این صفحه وضعیت نمونهٔ غیرتولیدی را نشان می‌دهد، نه آمادگی بهره‌برداری.
            </p>
        </div>
        <div class="page-header__actions">
            <a class="btn btn--secondary" href="{{ route('dashboard') }}">
                <x-icon name="dashboard" :size="18" />
                بازگشت به داشبورد
            </a>
        </div>
    </div>

    <div class="alert alert--warning" role="status">
        <span class="alert__icon"><x-icon name="alert" :size="18" /></span>
        <span class="alert__content">
            <span class="alert__title">این نسخه غیرتولیدی است و هیچ دروازه‌ای را عبور نداده است.</span>
            <span class="alert__body">
                وضعیت «انجام‌شده» فقط یعنی پیاده‌سازی و آزمون در نمونهٔ ساختگی؛ نه آمادگی تولید.
                دروازه‌های G1–G6 باز هستند و هیچ مقدار حقوق، بیمه یا مالیات تأییدشده‌ای بارگذاری نشده است.
            </span>
        </span>
    </div>

    <script type="application/json" id="pp-progress-index">@json($boardIndex)</script>

    <div class="pp-board"
        x-data="progressBoard(JSON.parse(document.getElementById('pp-progress-index').textContent))">

        {{-- Hero: overall state + phase guide --}}
        <div class="pp-hero">
            <section class="pp-panel pp-panel--hero" aria-labelledby="pp-summary-title">
                <div class="pp-donut-layout">
                    <div class="pp-donut" style="--pct: {{ $summary['done_percent'] }};" role="img"
                        aria-label="سهم کارهای انجام‌شده: {{ $summary['done_percent'] }} درصد">
                        <svg viewBox="0 0 176 176" aria-hidden="true">
                            <circle class="pp-donut__track" cx="88" cy="88" r="70" fill="none" stroke-width="14" />
                            <circle class="pp-donut__value" cx="88" cy="88" r="70" fill="none" stroke-width="14" />
                        </svg>
                        <div class="pp-donut__center">
                            <span class="pp-donut__num"><x-fa-num :value="$summary['done_percent']" /><small>٪</small></span>
                            <span class="pp-donut__label">سهم انجام‌شده</span>
                        </div>
                    </div>

                    <div class="pp-stats" aria-live="polite">
                        @foreach (['done', 'active', 'todo', 'blocked'] as $group)
                            <div class="pp-stat pp-stat--{{ $group }}">
                                <span class="pp-stat__num" x-text="fa(display.{{ $group }})">
                                    <x-fa-num :value="$summary[$group]" />
                                </span>
                                <span class="pp-stat__label">{{ $groups[$group] }}</span>
                                <span class="pp-stat__hint">{{ $groupHints[$group] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="progress-block" style="margin-top: var(--space-5);">
                    <div class="progress-block__head">
                        <h2 id="pp-summary-title" style="font-size: var(--text-label); margin: 0;">
                            خلاصهٔ <x-fa-num :value="$summary['done']" /> از <x-fa-num :value="$summary['total']" /> کار
                        </h2>
                        <span>مبنای مخزن: <code class="ltr">{{ $overview['baseline'] }}</code></span>
                    </div>
                    <div class="pp-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                        aria-valuenow="{{ $summary['done_percent'] }}"
                        aria-label="سهم کارهای انجام‌شده از فهرست این صفحه">
                        <div class="pp-bar__fill" style="--w: {{ $summary['done_percent'] }}%;"></div>
                    </div>
                    <p class="field__hint">
                        این درصد فقط شمارش کارهای همین فهرست است و معیار رسمی آمادگی تولید نیست.
                        کارهای «در حال انجام» شامل شاخه‌های W1 و W2 در بازبینی، اسکریپت‌های پشتیبان/بازیابی و کارهای آمادهٔ شروع‌اند.
                    </p>
                </div>
            </section>

            <section class="pp-panel pp-panel--guide" aria-labelledby="pp-guide-title">
                <h2 class="pp-guide-title" id="pp-guide-title">
                    <x-icon name="info" :size="18" />
                    راهنمای فازها و وضعیت‌ها
                </h2>
                <p class="pp-guide-lead">
                    هر فاز یک بخش از مسیر ساخت نمونه است. داخل هر فاز، کارها با شناسهٔ یکتا آمده‌اند و
                    با باز کردن هر کار، توضیح «چه کاری است»، «چرا مهم است» و زیرموارد آن را می‌بینید.
                </p>
                <ul class="pp-guide-list">
                    @foreach ($overview['phases'] as $phase)
                        @php
                            $phaseTone = match ($phase['status']) {
                                'progress' => 'active',
                                'done' => 'done',
                                'blocked' => 'blocked',
                                default => 'todo',
                            };
                        @endphp
                        <li class="pp-guide-row pp-guide-row--{{ $phaseTone }}">
                            <span class="pp-dot" aria-hidden="true"></span>
                            <span>
                                <strong>
                                    <span class="pp-ltr">{{ $phase['id'] }}</span> · {{ $phase['title'] }}
                                    <span class="pp-chip-status pp-chip-status--{{ $phaseTone }}"
                                        style="margin-inline-start: 6px;">{{ $phase['status_label'] }}</span>
                                </strong>
                                <span>{{ $phase['tagline'] }} — <x-fa-num :value="$phase['counts']['done']" /> انجام‌شده از <x-fa-num :value="$phase['task_total']" /> کار.</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        {{-- Sticky toolbar --}}
        <div class="pp-toolbar" aria-label="ابزارهای جستجو و پالایش">
            <div class="pp-toolbar__row">
                <nav class="pp-sections-nav" x-ref="sectionNav" aria-label="بخش‌های صفحه">
                    <span class="pp-sections-indicator" aria-hidden="true" x-ref="sectionIndicator"></span>
                    <a class="pp-section-link" href="#pp-phases" @click="goTo('phases', $event)"
                        :class="{ 'is-active': activeSection === 'phases' }">
                        <x-icon name="activity" :size="15" />
                        فازها و کارها
                    </a>
                    <a class="pp-section-link" href="#pp-features" @click="goTo('features', $event)"
                        :class="{ 'is-active': activeSection === 'features' }">
                        <x-icon name="check" :size="15" />
                        قابلیت‌های F01–F18
                    </a>
                    <a class="pp-section-link" href="#pp-gates" @click="goTo('gates', $event)"
                        :class="{ 'is-active': activeSection === 'gates' }">
                        <x-icon name="shield" :size="15" />
                        دروازه‌های G1–G6
                    </a>
                    <a class="pp-section-link" href="#pp-notes" @click="goTo('notes', $event)"
                        :class="{ 'is-active': activeSection === 'notes' }">
                        <x-icon name="info" :size="15" />
                        نکته‌های خواندن
                    </a>
                </nav>

                <div class="pp-toolbar__actions">
                    <button type="button" class="btn btn--secondary btn--sm" @click="expandVisibleTasks()">
                        بازکردن جزئیات
                    </button>
                    <button type="button" class="btn btn--secondary btn--sm" @click="collapseTasks()">
                        بستن جزئیات
                    </button>
                </div>
            </div>

            <div class="pp-toolbar__row">
                <div class="pp-search">
                    <x-icon name="search" :size="18" />
                    <label class="visually-hidden" for="pp-search-input">جستجو در کارها، زیرموارد و قابلیت‌ها</label>
                    <input id="pp-search-input" type="search" x-model="query" @input="$nextTick(() => revealMatches())"
                        @keydown.escape="query = ''; revealMatches()"
                        placeholder="جستجو در شناسه، عنوان، توضیح، زیرموارد… مثلاً PAY-04 یا F03"
                        autocomplete="off">
                </div>

                <div class="pp-chips" role="group" aria-label="پالایش بر اساس وضعیت">
                    <button type="button" class="pp-chip" @click="setFilter('all')" aria-pressed="true"
                        :aria-pressed="filter === 'all' ? 'true' : 'false'">
                        همه
                        <span class="pp-chip__count"><x-fa-num :value="$summary['total']" /></span>
                    </button>
                    @foreach (['done', 'active', 'todo', 'blocked'] as $group)
                        <button type="button" class="pp-chip" @click="setFilter('{{ $group }}')" aria-pressed="false"
                            :aria-pressed="filter === '{{ $group }}' ? 'true' : 'false'">
                            <x-icon :name="$groupIcons[$group]" :size="14" />
                            {{ $groups[$group] }}
                            <span class="pp-chip__count"><x-fa-num :value="$summary[$group]" /></span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="pp-toolbar__status" aria-live="polite">
                <span>
                    <span x-text="fa(visibleTaskCount())"><x-fa-num :value="$summary['total']" /></span> کار از
                    <x-fa-num :value="$summary['total']" /> و
                    <span x-text="fa(visibleFeatureCount())"><x-fa-num :value="count($overview['features'])" /></span>
                    قابلیت از <x-fa-num :value="count($overview['features'])" /> قابلیت نمایش داده می‌شود.
                </span>
                <button type="button" class="pp-section-link" @click="clearFilters()"
                    x-show="query || filter !== 'all'" x-cloak
                    x-transition:enter="motion-fade-enter"
                    x-transition:enter-start="motion-fade-enter-start"
                    x-transition:enter-end="motion-fade-enter-end"
                    x-transition:leave="motion-fade-leave"
                    x-transition:leave-start="motion-fade-leave-start"
                    x-transition:leave-end="motion-fade-leave-end">
                    پاک‌کردن جستجو و پالایش
                </button>
            </div>
        </div>

        {{-- Phases and tasks --}}
        <section class="pp-section" id="pp-phases" data-section="phases" tabindex="-1" aria-labelledby="pp-phases-title">
            <div class="pp-section-head">
                <span class="pp-section-head__eyebrow">
                    <x-icon name="activity" :size="16" />
                    فازها و کارها · W0 تا W5
                </span>
                <h2 id="pp-phases-title">هر فاز چه کاری انجام می‌دهد و هر کار شامل چه چیزهایی است؟</h2>
                <p>
                    ترتیب فازها مسیر واقعی ساخت است: ابتدا انسدادها و شواهد، سپس تکمیل نمونه، بعد مکانیزم ساختگی حقوق،
                    و در ادامه خروجی‌ها، سخت‌سازی و کارهای مشروط به دروازه‌ها. روی هر کار کلیک کنید تا توضیح و زیرمواردش باز شود.
                </p>
            </div>

            <div class="pp-timeline">
                @foreach ($overview['phases'] as $phase)
                    @php
                        $phaseTone = match ($phase['status']) {
                            'progress' => 'active',
                            'done' => 'done',
                            'blocked' => 'blocked',
                            default => 'todo',
                        };
                    @endphp
                    <details class="pp-phase" open data-phase-id="{{ $phase['id'] }}" data-status="{{ $phase['status'] }}"
                        style="--i: {{ $loop->index }};" x-show="phaseVisible('{{ $phase['id'] }}')"
                        x-transition:enter="motion-fade-enter"
                        x-transition:enter-start="motion-fade-enter-start"
                        x-transition:enter-end="motion-fade-enter-end"
                        x-transition:leave="motion-fade-leave"
                        x-transition:leave-start="motion-fade-leave-start"
                        x-transition:leave-end="motion-fade-leave-end">
                        <summary class="pp-phase__summary">
                            <span class="pp-phase__badge" aria-hidden="true">{{ $phase['id'] }}</span>
                            <span class="pp-phase__main">
                                <span class="pp-phase__title">{{ $phase['title'] }}</span>
                                <span class="pp-phase__tagline">{{ $phase['tagline'] }}</span>
                                <span class="pp-phase__summary-meta">
                                    <span class="pp-chip-status pp-chip-status--{{ $phaseTone }}">
                                        {{ $phase['status_label'] }}
                                    </span>
                                    <span class="pp-meta-pill"><x-fa-num :value="$phase['task_total']" /> کار</span>
                                    <span class="pp-meta-pill"><x-fa-num :value="$phase['counts']['done']" /> انجام‌شده</span>
                                    @if ($phase['counts']['active'] > 0)
                                        <span class="pp-meta-pill"><x-fa-num :value="$phase['counts']['active']" /> در حال انجام</span>
                                    @endif
                                    @if ($phase['counts']['blocked'] > 0)
                                        <span class="pp-meta-pill"><x-fa-num :value="$phase['counts']['blocked']" /> مسدود</span>
                                    @endif
                                </span>
                            </span>
                            <span class="pp-phase__side">
                                <span class="pp-phase__head-right">
                                    <span class="pp-chip-status pp-chip-status--{{ $phaseTone }}">
                                        <x-fa-num :value="$phase['done_percent']" />٪ انجام‌شده
                                    </span>
                                    <span class="pp-phase__chevron"><x-icon name="chevron-down" :size="18" /></span>
                                </span>
                                <span class="pp-bar pp-bar--sm" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                                    aria-valuenow="{{ $phase['done_percent'] }}"
                                    aria-label="پیشرفت {{ $phase['title'] }}">
                                    <span class="pp-bar__fill" style="--w: {{ $phase['done_percent'] }}%;"></span>
                                </span>
                            </span>
                        </summary>

                        <div class="pp-phase__body">
                            <p class="pp-phase__summary-text">{{ $phase['summary'] }}</p>

                            <div class="pp-phase__tasks">
                                @foreach ($phase['tasks'] as $task)
                                    <details class="pp-task" data-task-id="{{ $task['id'] }}"
                                        x-show="taskVisible('{{ $task['id'] }}')"
                                        x-transition:enter="motion-fade-enter"
                                        x-transition:enter-start="motion-fade-enter-start"
                                        x-transition:enter-end="motion-fade-enter-end"
                                        x-transition:leave="motion-fade-leave"
                                        x-transition:leave-start="motion-fade-leave-start"
                                        x-transition:leave-end="motion-fade-leave-end">
                                        <summary class="pp-task__toggle">
                                            <span class="pp-task__id">{{ $task['id'] }}</span>
                                            <span class="pp-task__title">{{ $task['title'] }}</span>
                                            <span class="pp-chip-status pp-chip-status--{{ $task['group'] }}">
                                                {{ $task['status_label'] }}
                                            </span>
                                            <span class="pp-task__chevron"><x-icon name="chevron-down" :size="16" /></span>
                                        </summary>

                                        <div class="pp-task__body">
                                            <div class="pp-explain-grid">
                                                <div class="pp-explain">
                                                    <div class="pp-explain__label">
                                                        <x-icon name="info" :size="14" />
                                                        این کار چیست؟
                                                    </div>
                                                    <p>{{ $task['what'] }}</p>
                                                </div>
                                                <div class="pp-explain">
                                                    <div class="pp-explain__label">
                                                        <x-icon name="shield" :size="14" />
                                                        چرا مهم است؟
                                                    </div>
                                                    <p>{{ $task['why'] }}</p>
                                                </div>
                                            </div>

                                            <div class="pp-task-meta">
                                                <span class="pp-meta-pill">
                                                    <x-icon name="user" :size="13" />
                                                    مالک: {{ $task['owner'] }}
                                                </span>
                                                <span class="pp-meta-pill">
                                                    <x-icon name="briefcase" :size="13" />
                                                    وابستگی: <span class="pp-ltr">{{ $task['depends'] }}</span>
                                                </span>
                                                <span class="pp-meta-pill">
                                                    <x-icon name="activity" :size="13" />
                                                    شاهد: {{ $task['evidence'] }}
                                                </span>
                                            </div>

                                            <div class="pp-subgroup">
                                                <div class="pp-subgroup__head">
                                                    <span class="pp-subgroup__title">
                                                        <x-icon name="check" :size="15" />
                                                        زیرموارد این کار
                                                    </span>
                                                    <span class="pp-subgroup__hint">
                                                        هر ردیف زیر یکی از اجزای همین کار است؛ وضعیت هر زیرمورد جداگانه نمایش داده می‌شود.
                                                    </span>
                                                </div>
                                                <ul class="pp-subitems">
                                                    @foreach ($task['subitems'] as $item)
                                                        <li class="pp-subitem pp-subitem--{{ $item['group'] }}">
                                                            <span class="pp-subitem__dot" aria-hidden="true"></span>
                                                            <span class="pp-subitem__text">
                                                                {{ $item['label'] }}
                                                                <span class="pp-subitem__state">{{ $item['state_label'] }}</span>
                                                            </span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        </div>
                                    </details>
                                @endforeach
                            </div>
                        </div>
                    </details>
                @endforeach
            </div>

            <div class="pp-empty" x-show="visibleTaskCount() === 0" x-cloak
                x-transition:enter="motion-fade-enter"
                x-transition:enter-start="motion-fade-enter-start"
                x-transition:enter-end="motion-fade-enter-end"
                x-transition:leave="motion-fade-leave"
                x-transition:leave-start="motion-fade-leave-start"
                x-transition:leave-end="motion-fade-leave-end">
                کاری با این جستجو یا پالایش پیدا نشد. عبارت دیگری را امتحان کنید یا پالایش را پاک کنید.
            </div>
        </section>

        {{-- Features F01–F18 --}}
        <section class="pp-section" id="pp-features" data-section="features" tabindex="-1" aria-labelledby="pp-features-title">
            <div class="pp-section-head">
                <span class="pp-section-head__eyebrow">
                    <x-icon name="check" :size="16" />
                    قابلیت‌های محصول · F01 تا F18
                </span>
                <h2 id="pp-features-title">هر قابلیت چه چیزی را پوشش می‌دهد و الان تا کجاست؟</h2>
                <p>
                    این کارت‌ها نیازمندی‌های محصول را به وضعیت واقعی نمونه وصل می‌کنند. «انجام‌شده» یعنی نمونهٔ
                    غیرتولیدی آزمون‌شده دارد؛ نه اینکه برای بهره‌برداری واقعی یا محاسبهٔ قانونی تأیید شده باشد.
                </p>
            </div>

            <div class="pp-features-grid">
                @foreach ($overview['features'] as $feature)
                    <article class="pp-feature pp-feature--{{ $feature['group'] }}" data-feature-id="{{ $feature['id'] }}"
                        style="--i: {{ $loop->index }};" x-show="featureVisible('{{ $feature['id'] }}')"
                        x-transition:enter="motion-fade-enter"
                        x-transition:enter-start="motion-fade-enter-start"
                        x-transition:enter-end="motion-fade-enter-end"
                        x-transition:leave="motion-fade-leave"
                        x-transition:leave-start="motion-fade-leave-start"
                        x-transition:leave-end="motion-fade-leave-end">
                        <span class="pp-feature__watermark" aria-hidden="true">{{ str_replace('F', '', $feature['id']) }}</span>
                        <div class="pp-feature__head">
                            <span class="pp-feature__id">{{ $feature['id'] }}</span>
                            <span class="pp-chip-status pp-chip-status--{{ $feature['group'] }}">
                                {{ $feature['status_label'] }}
                            </span>
                        </div>
                        <h3 class="pp-feature__title">{{ $feature['title'] }}</h3>
                        <p class="pp-feature__summary">{{ $feature['summary'] }}</p>

                        <div class="pp-subgroup">
                            <div class="pp-subgroup__head">
                                <span class="pp-subgroup__title">
                                    <x-icon name="check" :size="14" />
                                    زیرموارد قابلیت
                                </span>
                                <span class="pp-subgroup__hint">اجزای این قابلیت و وضعیت هرکدام:</span>
                            </div>
                            <ul class="pp-subitems">
                                @foreach ($feature['subitems'] as $item)
                                    <li class="pp-subitem pp-subitem--{{ $item['group'] }}">
                                        <span class="pp-subitem__dot" aria-hidden="true"></span>
                                        <span class="pp-subitem__text">
                                            {{ $item['label'] }}
                                            <span class="pp-subitem__state">{{ $item['state_label'] }}</span>
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="pp-feature__evidence">
                            <x-icon name="info" :size="14" />
                            <span>{{ $feature['evidence'] }}</span>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pp-empty" x-show="visibleFeatureCount() === 0" x-cloak
                x-transition:enter="motion-fade-enter"
                x-transition:enter-start="motion-fade-enter-start"
                x-transition:enter-end="motion-fade-enter-end"
                x-transition:leave="motion-fade-leave"
                x-transition:leave-start="motion-fade-leave-start"
                x-transition:leave-end="motion-fade-leave-end">
                قابلیتی با این جستجو یا پالایش پیدا نشد. پالایش را پاک کنید تا همهٔ F01–F18 دیده شوند.
            </div>
        </section>

        {{-- Gates G1–G6 --}}
        <section class="pp-section" id="pp-gates" data-section="gates" tabindex="-1" aria-labelledby="pp-gates-title">
            <div class="pp-section-head">
                <span class="pp-section-head__eyebrow">
                    <x-icon name="shield" :size="16" />
                    دروازه‌های اعتبارسنجی · G1 تا G6
                </span>
                <h2 id="pp-gates-title">برای عبور از نمونه به تولید، چه شاهدهایی لازم است؟</h2>
                <p>
                    هیچ‌کدام از این دروازه‌ها با کد یا آزمون ساختگی عبور نمی‌کند. هر دروازه به شاهد واقعی انسانی،
                    مشتری، حسابدار یا اجرای موازی نیاز دارد و تا ثبت آن شاهد، باز یا مسدود می‌ماند.
                </p>
            </div>

            <div class="pp-gates-grid">
                @foreach ($overview['gates'] as $gate)
                    <article class="pp-gate" data-status="{{ $gate['status'] }}" style="--i: {{ $loop->index }};">
                        <div class="pp-gate__head">
                            <span class="pp-gate__id">{{ $gate['id'] }}</span>
                            <span class="pp-chip-status pp-chip-status--{{ $gate['status'] === 'open' ? 'active' : 'blocked' }}">
                                {{ $gate['status_label'] }}
                            </span>
                        </div>
                        <h3 class="pp-gate__title">{{ $gate['title'] }}</h3>
                        <p class="pp-gate__row"><strong>شرط عبور:</strong> {{ $gate['requirement'] }}</p>
                        <p class="pp-gate__row"><strong>چرا مهم است:</strong> {{ $gate['why'] }}</p>
                        <span class="pp-gate__evidence">
                            <x-icon name="alert" :size="14" />
                            {{ $gate['evidence'] }}
                        </span>
                        <p class="pp-gate__row" style="margin: 0; font-size: var(--text-xs); color: var(--ink-muted);">
                            مسئول: {{ $gate['owner'] }}
                        </p>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Reading notes --}}
        <section class="pp-section" id="pp-notes" data-section="notes" tabindex="-1" aria-labelledby="pp-notes-title">
            <div class="pp-section-head">
                <span class="pp-section-head__eyebrow">
                    <x-icon name="info" :size="16" />
                    نکته‌های خواندن این صفحه
                </span>
                <h2 id="pp-notes-title">چه چیزی را از این وضعیت نباید نتیجه گرفت؟</h2>
            </div>
            <div class="pp-panel pp-notes">
                <ul>
                    <li>
                        <x-icon name="info" :size="16" />
                        <span>
                            «انجام‌شده» به‌معنای نمونهٔ غیرتولیدیِ آزمون‌شده است؛ هیچ بخشی آمادهٔ جایگزینی حسابدار یا
                            بهره‌برداری واقعی نیست.
                        </span>
                    </li>
                    <li>
                        <x-icon name="info" :size="16" />
                        <span>
                            شاخه‌های W2 فقط مکانیزم محاسبه با دادهٔ ساختگی‌اند و هیچ نرخ یا حکم قانونی ندارند؛ شاخه‌های
                            W1 و W2 تا ادغام و تأیید در «در حال انجام» می‌مانند.
                        </span>
                    </li>
                    <li>
                        <x-icon name="info" :size="16" />
                        <span>
                            W1-PEOPLE-01 هنوز بدون کامیت و در انتظار بازبینی مالک است؛ W1-CONTRACTS-02 و W1-IMPORT-03
                            نیز فقط روی شاخه‌های جدا در بازبینی‌اند و ادغام نشده‌اند.
                        </span>
                    </li>
                    <li>
                        <x-icon name="info" :size="16" />
                        <span>
                            اسکریپت‌های پشتیبان/بازیابی (W0-G-02) نوشته شده‌اند، اما نخستین تمرین بازیابی به‌دلیل
                            مغایرت شمارش <code class="ltr">audit_logs</code> (۱۳۹ در منبع مقابل ۱۲۹ در نسخهٔ بازیابی‌شده)
                            شکست خورد؛ تا رفع و اجرای مجدد، «انجام‌شده» نیست.
                        </span>
                    </li>
                    <li>
                        <x-icon name="info" :size="16" />
                        <span>
                            <strong><code class="ltr">E23</code>:</strong> بررسی وابستگی‌ها
                            (<code class="ltr">composer audit</code>) به‌دلیل ۲۷ هشدار امنیتی در ۶ بستهٔ Symfony هنوز
                            قرمز است و <code class="ltr">sh scripts/verify</code> در همین مرحله متوقف می‌شود؛
                            <code class="ltr">composer.lock</code> بدون تغییر مانده است.
                        </span>
                    </li>
                    <li>
                        <x-icon name="info" :size="16" />
                        <span>
                            نتایج آزمون روی SQLite و MariaDB 11.8.10 شاهد MySQL 8.4 نیستند؛ پاریتی MySQL 8.4 همچنان
                            مسدود است.
                        </span>
                    </li>
                    <li>
                        <x-icon name="info" :size="16" />
                        <span>
                            F03 در نمونه «انجام‌شده» است، اما پیش‌فرض‌ها و کاتالوگ مزایا همچنان منتظر تصمیم D-04 هستند و
                            هیچ مقدار قانونی حدس زده نمی‌شود.
                        </span>
                    </li>
                    <li>
                        <x-icon name="info" :size="16" />
                        <span>
                            فازهای W4 و W5 و بخشی از W3 تا تأمین زیرساخت، تصمیم‌های مالک و شاهدهای انسانی مسدود می‌مانند.
                            این صفحه جایگزین گزارش رسمی آمادگی نیست.
                        </span>
                    </li>
                </ul>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    @include('dashboard.partials.progress-scripts')
@endpush
