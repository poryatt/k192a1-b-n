# ADR-021 — Snappy page switching: View Transitions + fast cascade

- **Date:** 2026-12-15
- **Status:** Accepted (implemented) — owner-directed follow-up to ADR-020
- **Related:** ADR-020 (floaty overhaul), [`DESIGN.md`](../../DESIGN.md) §7

## Context

ADR-020 added entrances but page-to-page switching (sidebar navigation,
treated by the owner as "tabs") still hard-cut, and inside each view only
top-level blocks animated — tables, lists and cards nested deeper appeared
statically. Entrances were also slow (500 ms + up to 330 ms of stagger).

## Decision

1. **Cross-document View Transitions** (`@view-transition { navigation: auto }`
   in the shared stylesheet, so all three layouts opt in): the sidebar and
   topbar carry `view-transition-name`s and stay pinned across navigations;
   the main column exits in 160 ms (ease-in) and enters in 240 ms (snap
   ease), transform/opacity only. Browsers without support get the previous
   instant navigation. `prefers-reduced-motion` sets `navigation: none`.
2. **Fast cascade everywhere in the incoming view:** entrances shrink to
   340 ms with 30 ms stagger steps (capped at 210 ms), extended to table
   rows, stepper/checklist/activity items, quick links, metrics, stat
   cards, principles, home cards, status lists and facts. The progress
   board's own rise (`pp-rise`) is retimed the same way (320 ms, delay
   capped at 6 steps) and its slide-in to 220 ms.
3. **Glass lit edge (glassmorphism skill):** the float shadows gain inset
   top highlights; hover on discrete cards deepens frost via
   background/border only (never animating blur radius);
   `prefers-reduced-transparency` and no-`backdrop-filter` fall back to
   solid white surfaces with no ambient layer.
4. **60fps hygiene:** button and progress shine sweeps now animate
   `transform` instead of `inset-inline-start` (layout per frame).
   Hover/press transitions standardise on 240 ms snap easing.

## Evidence

- Chromium on the local stack: computed `view-transition-name`s present
  (`kabin-sidebar`/`kabin-topbar`/`kabin-main`); polling
  `document.getAnimations()` during a dashboard → employees sidebar switch
  observed `kabin-vt-in` running; table rows report `kabin-rise 0.34s`;
  settled screenshots at 1440 px for employees and the progress board
  (including a filter-chip switch) show correct state; 0 console errors.
- `/login` → dashboard form navigation unaffected (auth pages carry no
  named main, so they cut instantly by design).

## Consequences / revisit

- VT snapshots flatten backdrop-filter during the 240 ms switch; acceptable
  at this duration. If the named chrome ever differs between layouts
  (e.g. a future compact sidebar), unmatched names degrade to a cut.
- Revisit if Safari/Firefox cross-document VT behaviour changes the
  fallback feel, or if a future SPA-like shell replaces MPA navigation.
