/*
 * Kabin motion layer (ADR-022/023): scroll reveals, counters, scroll
 * progress/compaction, and pointer physics (spotlight, tilt, magnetic
 * buttons, orb parallax) driven by ONE rAF loop. Pointer reads are
 * batched into the frame (all reads, then all writes); perpetual
 * backdrop-filter layers are avoided in CSS so frames stay composited.
 * Exits immediately under prefers-reduced-motion and reacts live to
 * OS changes. No-JS/no-motion = fully static UI.
 */
(function () {
    'use strict';

    var mq = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (mq.matches) return;

    var doc = document.documentElement;
    var finePointer = window.matchMedia('(pointer: fine)').matches;
    var revealInfo = window.__kabinPageReveal || null;

    /* ADR-029 F3: while a cross-document View Transition owns the page
     * entrance, skip above-fold reveal targets and hold counter count-up
     * until viewTransition.finished. Non-VT loads use the old cascade. */
    var vtActive = !!(revealInfo && revealInfo.viewTransition) || doc.classList.contains('vt-active');
    var counterGate = 'pending'; /* pending | open | vt */
    var queuedCounters = [];

    /* --- Scroll reveals -------------------------------------------------- */
    var revealSel = '.card, .table-surface, .filter-bar, .metric-band, .stat-grid, ' +
        '.empty-state, .home-band, .preview, .status-column, .facts-surface, ' +
        '.profile-head, .pp-phase, .pp-feature, .pp-gate';
    var targets = Array.prototype.slice.call(document.querySelectorAll(revealSel));
    var io = null;

    function inInitialViewport(el) {
        var r = el.getBoundingClientRect();
        var h = window.innerHeight || doc.clientHeight || 0;
        return r.width > 0 && r.height > 0 && r.bottom > 0 && r.top < h;
    }

    function inview(el) {
        if (!el.classList.contains('is-inview')) el.classList.add('is-inview');
        window.setTimeout(function () { el.classList.remove('reveal-target'); }, 950);
    }

    function skipInitialReveals() {
        targets.forEach(function (el) {
            if (!el.classList.contains('reveal-target')) return;
            if (!inInitialViewport(el)) return;
            el.classList.add('is-inview');
            el.classList.remove('reveal-target');
            if (io) io.unobserve(el);
        });
    }

    targets.forEach(function (el) {
        if (vtActive && inInitialViewport(el)) {
            el.classList.add('is-inview');
            return;
        }
        el.classList.add('reveal-target');
    });

    if ('IntersectionObserver' in window) {
        io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                var el = entry.target;
                var idx = el.parentElement
                    ? Array.prototype.indexOf.call(el.parentElement.children, el)
                    : 0;
                el.style.setProperty('--reveal-delay', (Math.min(idx, 5) * 45) + 'ms');
                inview(el);
                io.unobserve(el);
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -6% 0px' });
        targets.forEach(function (el) {
            if (el.classList.contains('reveal-target')) io.observe(el);
        });
    } else {
        targets.forEach(inview);
    }
    window.setTimeout(function () { targets.forEach(inview); }, 2500);

    /* --- Animated counters (metric/stat values) -------------------------- */
    var FA = '۰۱۲۳۴۵۶۷۸۹';
    var AR = '٠١٢٣٤٥٦٧٨٩';
    function toFa(n) {
        return String(Math.round(n)).replace(/\d/g, function (d) { return FA[Number(d)]; });
    }
    function parseNum(text) {
        var latin = text.replace(/[۰-۹]/g, function (d) { return FA.indexOf(d); })
            .replace(/[٠-٩]/g, function (d) { return AR.indexOf(d); })
            .replace(/[^0-9.]/g, '');
        var end = parseFloat(latin);
        return isFinite(end) ? end : null;
    }
    function countUp(el) {
        var end = parseNum(el.textContent || '');
        if (end === null || el.dataset.counted) return;
        el.dataset.counted = '1';
        var dur = 750;
        var t0 = null;
        function step(t) {
            if (t0 === null) t0 = t;
            var p = Math.min(1, (t - t0) / dur);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = toFa(end * eased);
            if (p < 1) window.requestAnimationFrame(step);
            else el.textContent = toFa(end);
        }
        window.requestAnimationFrame(step);
    }
    var counters = document.querySelectorAll('.metric__value, .stat-card__value');
    if ('IntersectionObserver' in window && counters.length) {
        var cio = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    requestCountUp(entry.target);
                    cio.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });
        counters.forEach(function (el) { cio.observe(el); });
    }

    /* ADR-029 F3: counter gate + pagereveal hook. */
    function openCounters() {
        if (counterGate === 'open') return;
        counterGate = 'open';
        queuedCounters.splice(0).forEach(countUp);
    }

    function waitForViewTransition(vt) {
        counterGate = 'vt';
        var open = function () { openCounters(); };
        if (vt && vt.finished && typeof vt.finished.then === 'function') {
            vt.finished.then(open, open);
        } else {
            window.setTimeout(open, 400);
        }
    }

    function requestCountUp(el) {
        if (counterGate === 'open') countUp(el);
        else queuedCounters.push(el);
    }

    window.addEventListener('pagereveal', function (e) {
        if (e.viewTransition) {
            vtActive = true;
            doc.classList.add('vt-active');
            skipInitialReveals();
            waitForViewTransition(e.viewTransition);
        } else if (counterGate === 'pending') {
            openCounters();
        }
    });

    if (revealInfo && revealInfo.viewTransition) {
        waitForViewTransition(revealInfo.viewTransition);
    } else if (revealInfo && revealInfo.happened) {
        openCounters();
    }

    /* --- Progress bars grow in ------------------------------------------- */
    document.querySelectorAll('.progress__bar').forEach(function (el) {
        if (el.animate) {
            el.animate(
                [{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }],
                { duration: 850, delay: 200, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'backwards' }
            );
        }
    });

    /* --- Scroll: topbar compaction + scroll-progress strip --------------- */
    var topbarEl = document.querySelector('.topbar');
    var scrollTick = false;
    function onScroll() {
        if (scrollTick) return;
        scrollTick = true;
        window.requestAnimationFrame(function () {
            var max = doc.scrollHeight - window.innerHeight;
            var p = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
            doc.classList.toggle('is-scrolled', window.scrollY > 10);
            if (topbarEl) topbarEl.style.setProperty('--scrollp', p.toFixed(4));
            scrollTick = false;
        });
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    /* --- Pointer physics: batched reads + exponential smoothing -------
     * Every driven value (spotlight, tilt, magnetic, orb parallax) chases
     * its target with a critically-damped exponential trail (tau in ms),
     * so motion glides and settles instead of snapping to the cursor. */
    var rafId = null;
    var lastT = 0;
    var orbEl = document.querySelector('.ambient');
    var orbX = 0, orbY = 0, tOrbX = 0, tOrbY = 0;
    var tiltEl = null, tiltRX = 0, tiltRY = 0, tiltTY = 0, tTiltRX = 0, tTiltRY = 0;
    var magEl = null, magX = 0, magY = 0, tMagX = 0, tMagY = 0;
    var spotEl = null, spotX = 0, spotY = 0, tSpotX = 0, tSpotY = 0;
    var pending = null; /* {x, y, target} from the latest pointermove */

    function ease(dt, tau) { return 1 - Math.exp(-dt / tau); }
    function resetTilt() {
        if (!tiltEl) return;
        tiltEl.classList.remove('is-tilting');
        tiltEl.style.transform = '';
        tiltEl = null;
        tTiltRX = tTiltRY = 0;
    }
    function resetMagnetic() {
        if (!magEl) return;
        magEl.classList.remove('is-magnetic');
        magEl.style.transform = '';
        magEl = null;
        tMagX = tMagY = 0;
    }
    function stopLoop() {
        if (rafId !== null) window.cancelAnimationFrame(rafId);
        rafId = null;
    }

    /* All layout reads happen here, once per frame, before any writes. */
    function processPointer() {
        if (!pending) return;
        var e = pending;
        pending = null;
        var w = window.innerWidth || 1;
        var h = window.innerHeight || 1;
        tOrbX = (e.x / w - 0.5) * 36;
        tOrbY = (e.y / h - 0.5) * 24;

        var target = e.target;
        if (!target || !target.closest) {
            resetTilt();
            resetMagnetic();
            spotEl = null;
            return;
        }

        /* Reads first: spotlight + tilt + magnetic rects. */
        var spot = target.closest('.card, .table-surface, .metric, .stat-card, .principle, .home-card, .status-column');
        var tilt = target.closest('.stat-card, .home-card, .principle, .metric');
        var mag = target.closest('.btn--primary');
        var spotRect = spot ? spot.getBoundingClientRect() : null;
        var tiltRect = tilt ? tilt.getBoundingClientRect() : null;
        var magRect = mag ? mag.getBoundingClientRect() : null;

        /* Spotlight target only; the loop lerps the actual glow position. */
        if (spot !== spotEl) {
            spotEl = spot;
            if (spotEl && spotRect && spotRect.width > 0) {
                spotX = spotRect.width / 2;
                spotY = spotRect.height / 2;
            }
        }
        if (spotEl && spotRect && spotRect.width > 0) {
            /* Physical offsets: the ::before layer is anchored to the physical
             * left/top edge in CSS, so the glow matches the cursor in RTL too. */
            tSpotX = e.x - spotRect.left;
            tSpotY = e.y - spotRect.top;
        }

        if (tilt !== tiltEl) {
            resetTilt();
            if (tilt) {
                tiltEl = tilt;
                tiltRX = tTiltRX = 0;
                tiltRY = tTiltRY = 0;
                tiltEl.classList.add('is-tilting');
            }
        }
        if (tiltEl && tiltRect && tiltRect.width > 0 && tiltRect.height > 0) {
            tTiltRY = (((e.x - tiltRect.left) / tiltRect.width) - 0.5) * 5;
            tTiltRX = (0.5 - ((e.y - tiltRect.top) / tiltRect.height)) * 5;
        }

        if (mag !== magEl) {
            resetMagnetic();
            if (mag && !mag.disabled && mag.getAttribute('aria-busy') !== 'true') {
                magEl = mag;
                magX = tMagX = 0;
                magY = 0;
                magEl.classList.add('is-magnetic');
            }
        }
        if (magEl && magRect) {
            var dx = e.x - (magRect.left + magRect.width / 2);
            var dy = e.y - (magRect.top + magRect.height / 2);
            tMagX = Math.max(-5, Math.min(5, dx * 0.12));
            tMagY = Math.max(-4, Math.min(4, dy * 0.12)) - 2;
        }
    }

    function loop(now) {
        var dt = lastT ? Math.min(100, now - lastT) : 16;
        lastT = now;
        processPointer();

        orbX += (tOrbX - orbX) * ease(dt, 600);
        orbY += (tOrbY - orbY) * ease(dt, 600);
        if (orbEl) {
            orbEl.style.setProperty('--orb-x', orbX.toFixed(1) + 'px');
            orbEl.style.setProperty('--orb-y', orbY.toFixed(1) + 'px');
        }
        var active = pending !== null ||
            Math.abs(tOrbX - orbX) > 0.05 || Math.abs(tOrbY - orbY) > 0.05;

        if (spotEl) {
            var sf = ease(dt, 180);
            spotX += (tSpotX - spotX) * sf;
            spotY += (tSpotY - spotY) * sf;
            spotEl.style.setProperty('--mxpx', spotX.toFixed(1) + 'px');
            spotEl.style.setProperty('--mypx', spotY.toFixed(1) + 'px');
            if (Math.abs(tSpotX - spotX) > 0.4 || Math.abs(tSpotY - spotY) > 0.4) active = true;
        }

        if (tiltEl) {
            var tf = ease(dt, 130);
            tiltRX += (tTiltRX - tiltRX) * tf;
            tiltRY += (tTiltRY - tiltRY) * tf;
            tiltTY += (-4 - tiltTY) * ease(dt, 160);
            tiltEl.style.transform = 'perspective(720px) rotateX(' + tiltRX.toFixed(2) +
                'deg) rotateY(' + tiltRY.toFixed(2) + 'deg) translateY(' + tiltTY.toFixed(2) + 'px)';
            active = true;
        }

        if (magEl) {
            var mf = ease(dt, 170);
            magX += (tMagX - magX) * mf;
            magY += (tMagY - magY) * mf;
            magEl.style.transform = 'translate(' + magX.toFixed(1) + 'px,' + magY.toFixed(1) + 'px)';
            active = true;
        }

        rafId = active ? window.requestAnimationFrame(loop) : null;
        if (!active) lastT = 0;
    }
    function ensureLoop() {
        if (rafId === null) {
            lastT = 0;
            rafId = window.requestAnimationFrame(loop);
        }
    }

    if (finePointer) {
        window.addEventListener('pointermove', function (e) {
            pending = { x: e.clientX, y: e.clientY, target: e.target };
            ensureLoop();
        }, { passive: true });
        window.addEventListener('blur', function () {
            resetTilt();
            resetMagnetic();
            spotEl = null;
            tOrbX = tOrbY = 0;
            ensureLoop();
        });
    }

    /* React live if the user turns reduced motion on mid-session. */
    if (mq.addEventListener) {
        mq.addEventListener('change', function (e) {
            if (!e.matches) return;
            doc.classList.remove('js-motion');
            targets.forEach(inview);
            resetTilt();
            resetMagnetic();
            stopLoop();
        });
    }
})();
