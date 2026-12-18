# ADR-025 — Dashboard layout fill: balanced columns, icon metrics, tiles

- **Date:** 2026-12-15
- **Status:** Accepted (implemented) — owner request ("dashboard tabs … wastes space … make it more understandable and more personality")
- **Related:** ADR-020 (floaty shell), ADR-021 (cascade), `DESIGN.md` §3

## Problems in the previous dashboard layout

- Metric cards were tall text-only blocks with large empty lower halves.
- The readiness card (tall stepper) and the shortcuts card (short list)
  sat side by side with `align-items: start`, leaving a deep void under
  shortcuts; the activity feed was a separate full-width section below,
  so the left column ended halfway down the page.
- Quick links were long-sentence rows that read as a settings list,
  not actions.

## Decision

- **Balanced columns (≥1180px):** the grid stretches to equal height.
  The right-hand column (`.dashboard-side`) now stacks shortcuts +
  activity card, matching the readiness card's height exactly
  (measured 966px = 966px at 1440px). Below 1180px everything stacks
  in one column as before.
- **Readiness card:** the stepper returns to natural row rhythm (the
  brief `space-between` stretch looked sparse) and gains a gradient
  rail behind its marks plus a "next step" callout pinned to the card
  foot (`margin-block-start: auto`) showing the first incomplete step
  with its hint and link — the empty space now carries guidance.
- **Metric cards:** horizontal layout with gradient icon tiles
  (users/building/dashboard/briefcase), value-first hierarchy, compact
  height (~115px vs ~170px before). Under 560px the meta line hides
  and tiles shrink so labels never wrap into three lines.
- **Quick links → tiles:** 2×2 icon tiles with shortened labels
  («پیشرفت پروژه» etc.), one column under 560px.
- **Hero personality:** subtle dot-grid texture layered over the
  existing glass gradient on `.page-header`.

## Evidence

- Chromium at 1440/1024/390px: 0px horizontal overflow, 0 console
  errors; geometry measured (side column total == readiness height);
  screenshots confirm filled columns, tiles, rail, and compact metrics.
- DashboardAndAudit + DashboardProgress + RtlShell tests pass (the
  asserted «کارمندان فعال» label is unchanged).
