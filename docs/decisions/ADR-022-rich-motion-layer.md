# ADR-022 — Rich motion layer: scroll reveals + pointer physics

- **Date:** 2026-12-15
- **Status:** Accepted (implemented) — owner-directed follow-up to ADR-020/021 ("more motion and smoothness")
- **Related:** ADR-020, ADR-021, [`DESIGN.md`](../../DESIGN.md) §7, `public/js/motion.js`

## Context

After ADR-020 (floaty shell) and ADR-021 (snappy switching), the owner
asked for noticeably more motion and smoothness across the whole
interface, beyond page transitions: continuous life in the background,
scroll-driven entrances for below-the-fold content, and tactile pointer
feedback on cards and primary buttons.

## Decision

One JS file (`public/js/motion.js`, loaded `defer` in all three layouts)
plus a v6 CSS layer in `public/css/app.css`. Transform/opacity/custom
properties only; a single rAF loop that starts on pointer activity and
stops when everything settles.

1. **Scroll reveals:** cards, tables, bands, panels and progress sections
   rise/fade in via IntersectionObserver (560ms snap ease, ≤225ms sibling
   stagger). Gated by `html.js-motion`, added by a head inline script only
   when `prefers-reduced-motion` is off — no-JS and reduced-motion users
   see the fully static page. A 2.5s failsafe unhides anything the
   observer missed. The `reveal-target` class is removed after settling
   so hover transitions behave normally afterwards.
2. **Pointer physics (fine pointers only):** cursor spotlight (radial
   highlight via `--mx/--my`) on glass cards; lerped 3D tilt on
   metric/stat/principle/home cards; magnetic pull (≤5px) on primary
   buttons; ambient-orb parallax via lerped `--orb-x/--orb-y` consumed by
   the drift keyframes. `will-change` is applied just-in-time via
   `.is-tilting`/`.is-magnetic` and removed on reset.
3. **Data motion:** metric/stat counters count up (750ms ease-out,
   Persian digits preserved); progress bars grow with WAAPI `scaleX`
   from the inline-start edge.
4. **Chrome motion:** the floating topbar/public-nav compacts (60→52px)
   and deepens its shadow once the page scrolls (`html.is-scrolled`);
   nav/quick-link/card icons get hover micro-transforms.

Reduced-motion handling is tiered per the accessible-animation guidance:
Tier-1 motion (parallax, tilt, orbs, reveals) never instantiates under
`prefers-reduced-motion` — CSS keeps the global 0.01ms net, the JS layer
exits on load **and** unmounts itself if the OS setting changes
mid-session. Print forces revealed-state visibility.

## Evidence

- Chromium on the local stack: `js-motion` present; counters settle at
  the true values (۴/۲/۲/۳ on the dashboard); hovering a metric card
  produced a lerped `perspective/rotateX/rotateY` transform with
  `--mx/--my` tracking the cursor (79.9%/33% at the hover point);
  primary button took a magnetic translate; `--orb-x` animated;
  `is-scrolled` toggled and the topbar compacted; below-fold card
  revealed on scroll. Under emulated `prefers-reduced-motion: reduce`:
  no `js-motion`, zero reveal targets, content at opacity 1.
  0 console errors throughout.
- Feature tests: RtlShell + DashboardProgress + DashboardAndAudit +
  Authentication — 23 passed.

## Consequences / revisit

- Headless/software rendering understates lerp rates (tilt converges
  slowly there); on GPU hardware the same loop settles in ~200ms.
- If accountant testing (G1) finds pointer physics distracting during
  long month-end sessions, drop tilt/magnetic first (JS-only), keep
  reveals/parallax.
