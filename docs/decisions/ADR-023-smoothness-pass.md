# ADR-023 — Smoothness pass: cheap layers, more composited motion

- **Date:** 2026-12-15
- **Status:** Accepted (implemented) — owner follow-up: "more smoother, more animation, still really janky"
- **Related:** ADR-020/021/022, [`DESIGN.md`](../../DESIGN.md) §7

## Diagnosis (measured, not guessed)

1. **Backdrop-filter everywhere over a moving backdrop.** ADR-020 put
   `backdrop-filter: blur()` on cards/tables/alerts/panels while the
   ambient orbs behind them continuously drift — the browser must
   re-blur the whole backdrop every frame for every glass element, and
   again whenever such an element transforms (hover lift, reveal,
   tilt). This is the primary jank source.
2. **Paint-triggering animations:** `box-shadow` in hover transitions,
   the status-dot pulse (box-shadow spread), and the stepper ring pulse
   (box-shadow) all repaint per frame.
3. **Layout reads per pointer event** in `motion.js` (spotlight/tilt/
   magnetic `getBoundingClientRect()` on every `pointermove`, interleaved
   with style writes).

## Decision (CSS v7 layer + `motion.js` pointer refactor)

- Backdrop blur survives only on the topbar/public-nav (and the transient
  drawer overlay): 1–2 layers instead of dozens. Cards keep translucent
  tinted backgrounds — over the already-soft radial-gradient orbs the
  result still reads as frosted glass, now composited instead of
  re-filtered. Verified: computed `backdrop-filter` is `none` on `.card`,
  `blur(18px) saturate(1.6)` on `.topbar`.
- `box-shadow` removed from all hover transitions (shadow is static per
  state; transform/background/border/color/opacity carry the motion).
- Status-dot pulse and stepper ring are now transform/opacity (expanding
  ring via `::after` scale+fade). Empty-state icon float removed
  (infinite animations kept only where cheap: orbs, brand, preview).
- Spotlight is a single pre-painted 480px radial layer moved by
  `transform: translate3d(calc(var(--mxpx) - 240px), …)` instead of
  repainting a positioned gradient per move.
- Pointer handling is batched: `pointermove` only records the latest
  event; all rect reads happen once per rAF frame before writes.
- **New motion, all composited:** scroll-progress strip under the topbar
  (`--scrollp` scaleX), smooth `<details>` accordions via
  `interpolate-size: allow-keywords` + `::details-content` block-size
  transition (progressive — unsupported browsers keep instant toggling),
  shared-element page-header morph (`view-transition-name:
  kabin-pagehead`), active-nav entrance, and link underline sweeps
  (scaleX) replacing text-decoration flashes.

## Skills audit

Adopted: ui-ux-pro-max (transform/opacity rule), 60fps-animation
(compositor-only, batched reads, just-in-time `will-change` — also
removed the permanent orb `will-change`), glassmorphism (limit glass
count, never over animated backdrops), page-transition-animation
(View Transitions), micro-interaction (asymmetric timing, press
feedback), accessible-animation (tiered reduced-motion gating).
Rejected with reasons: GSAP/Lottie (new runtime deps/CDN or payloads —
the stack is local Blade assets per ADR-005 and the no-CDN shell test;
native VT/WAAPI/IO cover the same ground), ASCII/SVG-draw effects (off
brand for a payroll control tool; SVG icons already animate via
transform micro-motion).

## Evidence

- Chromium on the local stack: card `backdrop-filter: none`, topbar blur
  retained, no `box-shadow` in button transitions, `kabin-pagehead`
  name present; hover: `--mxpx/--mypx` tracked the cursor and the
  spotlight `::before` transform matched cursor−240px exactly, tilt
  lerping; scroll: `--scrollp` 0.7914 with `scaleX` strip matrix;
  `<details>` `::details-content` block-size animated 1143px → 0px on
  close. 0 console errors.
- Targeted feature tests (RtlShell, DashboardProgress,
  DashboardAndAudit) pass.

## Revisit

- If a future page needs true frosted glass over imagery, scope the
  backdrop-filter to that single surface (static backdrop only).
- If `::details-content` support spreads, the accordion pattern can be
  extended to Alpine `x-show` panels via `transition-behavior:
  allow-discrete`.
