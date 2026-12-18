# ADR-024 — Collapsible icon-rail sidebar

- **Date:** 2026-12-15
- **Status:** Accepted (implemented) — owner request
- **Related:** ADR-014 (layout pass), ADR-020 (floating shell), ADR-021 (view transitions)

## Decision

A minimize toggle (`#sidebarToggle`, under the brand block) collapses the
desktop sidebar from 272px to an 88px icon rail:

- State is the `sidebar-collapsed` class on `<html>`; it swaps the single
  `--sidebar-width` token, so the rail width and the frame margin
  (`calc(var(--sidebar-width) + 32px)`) stay in sync and transition
  together (280ms snap ease, desktop only).
- Rail contents: brand mark only, centered 52px icon links (labels
  visually hidden but kept as accessible names; native `title`
  tooltips added to every nav link), group labels replaced by hairline
  dividers, workspace card hidden, user card stacked to avatar + logout.
- The toggle's chevron (`chevron-right`, new icon) rotates 180° when
  collapsed; `aria-expanded`/`aria-label` («جمع‌کردن»/«گسترش نوار
  کناری») track state.
- Preference persists in `localStorage` (`kabin-sidebar-collapsed`),
  restored by a pre-paint head script so reloads don't flash the wide
  rail. Stored value is device-local UI state only — no server round-trip.
- Mobile (≤1023px) is untouched: the toggle is hidden, the token is
  forced back to 272px, and the drawer keeps its full-width labels.

## Evidence

- Chromium local stack: 272px → 88px on toggle (frame margin 120px),
  link box 52px with accessible name intact («داشبورد»), `aria-expanded`
  false, label «گسترش», persistence verified across reload, re-expand
  restores 272px; at 900px the toggle is `display:none` and the drawer
  opens at 272px even with the collapsed preference stored.
  0 console errors.
- Targeted feature tests (RtlShell, DashboardAndAudit, Authentication)
  pass.

## Spring choreography (owner follow-up, same day)

The toggle animation was upgraded from a plain 280ms width/margin
transition to a spring system (still CSS-only, still interruptible):

- Rail width and frame margin share one overshoot curve
  (`cubic-bezier(0.3, 1.18, 0.4, 1)`, 480ms) so the surface settles as a
  unit with a slight physical overshoot (measured peak 95px vs the 88px
  target during collapse).
- Labels (brand copy, nav labels, group labels, workspace card, user
  meta, toggle label) no longer pop via `display:none`: they collapse via
  `max-inline/block-size` + opacity + transform, with asymmetric
  destination-state timing — fast ease-in exit on collapse, delayed
  spring entrance on expand.
- Nav icons cascade in on expand (380ms spring, 35ms staggers) and the
  toggle chevron rotates on a `cubic-bezier(0.34, 1.45, 0.64, 1)` spring.
- Rapid re-toggle mid-flight retargets cleanly (CSS transitions start
  from the current value); under `prefers-reduced-motion` all durations
  collapse to the global 0.01ms net and the toggle is instant
  (verified: width snaps to 88px, transition-duration `1e-05s`).

Layout-affecting properties (width/margin/max-size) are used only for
this one-shot toggle and the small label elements; everything else in
the system stays transform/opacity.
