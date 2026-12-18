@extends('layouts.app')

@section('title', 'تست حرکت — کابین حقوق و بیمه ۱۴۰۵')

@push('head')
    <style>
        /* Scoped to this page only: one circle travelling from left to right. */
        .motion-demo {
            position: relative;
            overflow: hidden;
            min-block-size: 220px;
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-lg);
            background: var(--glass);
            box-shadow: var(--shadow-float);
        }

        .motion-demo__circle {
            position: absolute;
            inset-block-start: 50%;
            left: 24px;
            inline-size: 64px;
            block-size: 64px;
            margin-block-start: -32px;
            border-radius: 50%;
            background: radial-gradient(circle at 32% 28%, #99f6e4, #14b8a6 55%, #0d6f78);
            box-shadow: 0 14px 28px -12px rgba(13, 111, 120, 0.65), inset 0 1px 0 rgba(255, 255, 255, 0.55);
            transform: translate3d(0, 0, 0);
            will-change: transform;
        }

        .motion-demo__live {
            display: flex;
            flex-wrap: wrap;
            gap: 6px 16px;
            margin-block: var(--space-3) 0;
            color: var(--ink-muted);
            font-size: 0.9rem;
        }

        .motion-demo__live strong {
            color: var(--ink);
            font-weight: 600;
        }

        .motion-demo__notice {
            display: none;
            margin-block-start: var(--space-4);
        }

        .motion-proof {
            margin-block-start: var(--space-5);
        }

        .motion-proof__hint {
            margin: 0 0 var(--space-3);
            color: var(--ink-muted);
        }

        .motion-proof__frames {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: var(--space-3);
        }

        .motion-proof__frame {
            margin: 0;
            overflow: hidden;
            border: 1px solid var(--glass-border);
            border-radius: var(--radius-md);
            background: var(--surface);
        }

        .motion-proof__frame img {
            display: block;
            inline-size: 100%;
            block-size: auto;
        }

        .motion-proof__frame figcaption {
            padding: 8px 12px;
            border-block-start: 1px solid var(--glass-border);
            color: var(--ink-muted);
            font-size: 0.85rem;
            text-align: center;
        }

        @media (max-width: 640px) {
            .motion-proof__frames {
                grid-template-columns: 1fr;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .motion-demo__notice {
                display: block;
            }
        }
    </style>
@endpush

@section('content')
    <section class="motion-demo" data-motion-demo aria-label="دایرهٔ متحرک از چپ به راست">
        <span class="motion-demo__circle" aria-hidden="true"></span>
    </section>

    <p class="motion-demo__live" data-motion-live>
        <span>وضعیت زنده: <strong data-motion-state>در حال حرکت</strong></span>
        <span aria-hidden="true">·</span>
        <span>موقعیت: <span data-motion-position>۰ پیکسل</span></span>
    </p>

    <p class="motion-demo__notice alert alert--warning" role="status">
        <span class="alert__content">
            <span class="alert__title">کاهش حرکت در مرورگر فعال است.</span>
            <span class="alert__body">برای دیدن حرکت دایره، در ویندوز گزینهٔ Animation effects را روشن کنید.</span>
        </span>
    </p>

    <section class="card motion-proof" data-motion-proof aria-labelledby="motion-proof-title">
        <div class="card__header">
            <h2 class="card__title" id="motion-proof-title">تصاویر ثبت‌شده از حرکت توپ</h2>
        </div>
        <div class="card__body">
            <p class="motion-proof__hint">
                چهار اسکرین‌شات واقعی از همین صفحه در لحظه‌های مختلف؛ توپ از چپ به راست جابه‌جا شده است.
            </p>
            <div class="motion-proof__frames" dir="ltr">
                <figure class="motion-proof__frame">
                    <img src="{{ asset('images/motion-test/frame-1.png') }}" alt="توپ نزدیک سمت چپ کارت" width="1072" height="220">
                    <figcaption>۰٫۲ ثانیه — ۸۱ پیکسل از چپ</figcaption>
                </figure>
                <figure class="motion-proof__frame">
                    <img src="{{ asset('images/motion-test/frame-2.png') }}" alt="توپ در میانهٔ سمت چپ کارت" width="1072" height="220">
                    <figcaption>۱٫۳ ثانیه — ۳۶۰ پیکسل از چپ</figcaption>
                </figure>
                <figure class="motion-proof__frame">
                    <img src="{{ asset('images/motion-test/frame-3.png') }}" alt="توپ در میانهٔ سمت راست کارت" width="1072" height="220">
                    <figcaption>۲٫۳ ثانیه — ۶۳۸ پیکسل از چپ</figcaption>
                </figure>
                <figure class="motion-proof__frame">
                    <img src="{{ asset('images/motion-test/frame-4.png') }}" alt="توپ نزدیک سمت راست کارت" width="1072" height="220">
                    <figcaption>۳٫۴ ثانیه — ۹۲۶ پیکسل از چپ</figcaption>
                </figure>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            var track = document.querySelector('[data-motion-demo]');
            var ball = track ? track.querySelector('.motion-demo__circle') : null;
            if (!track || !ball) return;

            var stateEl = document.querySelector('[data-motion-state]');
            var positionEl = document.querySelector('[data-motion-position]');
            var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            var durationMs = 3600;
            var marginPx = 24;
            var ballPx = 64;
            var travelPx = 0;
            var startTime = null;
            var frameId = null;
            var lastPositionPaint = 0;

            function faDigits(value) {
                return String(value).replace(/[0-9]/g, function (digit) {
                    return '۰۱۲۳۴۵۶۷۸۹'[digit];
                });
            }

            function setState(text) {
                if (stateEl) stateEl.textContent = text;
            }

            function paintPosition(x) {
                if (!positionEl) return;
                positionEl.textContent = faDigits(Math.round(x)) + ' پیکسل';
            }

            function measure() {
                travelPx = Math.max(0, track.clientWidth - (marginPx * 2) - ballPx);
            }

            function stop() {
                if (frameId !== null) {
                    window.cancelAnimationFrame(frameId);
                    frameId = null;
                }
                startTime = null;
                ball.style.transform = 'translate3d(0, 0, 0)';
                setState('متوقف — کاهش حرکت در مرورگر فعال است');
                paintPosition(0);
            }

            function tick(now) {
                if (startTime === null) startTime = now;
                var progress = ((now - startTime) % durationMs) / durationMs;
                var x = travelPx * progress;
                ball.style.transform = 'translate3d(' + x.toFixed(2) + 'px, 0, 0)';
                if (now - lastPositionPaint > 120) {
                    lastPositionPaint = now;
                    paintPosition(x);
                }
                frameId = window.requestAnimationFrame(tick);
            }

            function start() {
                stop();
                measure();
                setState('در حال حرکت');
                frameId = window.requestAnimationFrame(tick);
            }

            if (reducedMotion.matches) {
                stop();
            } else {
                start();
            }

            if (reducedMotion.addEventListener) {
                reducedMotion.addEventListener('change', function (event) {
                    if (event.matches) {
                        stop();
                    } else {
                        start();
                    }
                });
            }

            window.addEventListener('resize', function () {
                if (!reducedMotion.matches) measure();
            });
        })();
    </script>
@endpush
