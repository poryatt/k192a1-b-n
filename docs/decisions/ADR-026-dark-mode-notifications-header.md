# ADR-026 — Dark mode, notification bell, enriched header cluster

- **Date:** 2026-12-15
- **Status:** Accepted (implemented) — owner request
- **Related:** ADR-020 (glass shell), ADR-021 (view transitions), ADR-024 (sidebar)

## Decision

1. **Dark mode** (`<html data-theme="dark">`, CSS v11 layer): a token swap
   on the existing design tokens (canvas/surface/ink/lines/action/status
   softs/glass/shadows) plus explicit overrides for the few hardcoded
   light washes (topbar, hero gradient, secondary buttons, icon buttons,
   inputs, table head, icon tiles). Sidebar rail was already dark and is
   shared. Toggle (moon/sun icons) sits in the app topbar and the public
   nav; choice persists in `localStorage` (`kabin-theme`), restored
   pre-paint (first visit follows `prefers-color-scheme`), and flips with
   a short 320ms color transition scoped by the temporary
   `html.theme-switch` class. Print forces light tokens under
   `[data-theme="dark"]` so dark-on-white output is impossible.
   `color-scheme: light dark` declared in all three layouts.
2. **Notification bell** (app topbar): panel lists the company's six most
   recent audit events (tenant-scoped query in the layout, same
   action labels/times as the dashboard activity feed — no fabricated
   notifications). The badge is a real count of today's events; the
   empty state honestly says «اعلان تازه‌ای نیست». Alpine toggle with
   outside-click/Escape close and `aria-expanded`; footer links to the
   full audit report when permitted.
3. **Header cluster polish:** workspace context gains a gradient icon
   tile; the date becomes a pill with a live Persian clock
   (`data-clock`, 30s refresh); page titles gain a gradient accent bar;
   context items become chips. All token-driven, so they theme
   automatically.

## Evidence

- Chromium on the local stack: light header (icon tile, date pill +
  clock «۱۹:۲۰», bell badge with today's real count «۵۳», moon icon);
  bell panel opens with 6 real events and closes on Escape; dark toggle
  flips `data-theme`, `aria-pressed`, label («حالت روشن») and stored
  preference, survives reload, and applies on the guest home too;
  dark screenshot shows readable deep-pine surfaces throughout.
  0 console errors.
- Targeted feature tests (RtlShell, DashboardAndAudit, Authentication)
  pass.
