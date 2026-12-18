# ADR-020 — Floaty UI/UX overhaul (glass shell, ambient motion)

- **Date:** 2026-12-15
- **Status:** Accepted (implemented) — owner-directed
- **Related:** ADR-005 (Blade + Bootstrap RTL), ADR-013 (typography), ADR-014 (layout pass), [`DESIGN.md`](../../DESIGN.md)

## 1. Context

The owner directed a full UI/UX and layout overhaul: a floaty interface with
animations, explicitly setting aside the earlier low-end-PC performance note.
This overrides two recorded design rules:

- `DESIGN.md` §4: flat hairline depth only, elevation declared once.
- `DESIGN.md` §7: 150–220 ms state-only motion, no page-load choreography,
  no decorative loops, no glass/gradients.

The `ui-ux-pro-max` skill was consulted (`--design-system` search). Its
glassmorphism direction matched the request; its dark palette and Fira type
recommendations were rejected to preserve the product identity (light theme,
pine/jade, Vazirmatn, Persian-first RTL) and the ADR-005 stack. No React,
Tailwind, shadcn or new dependency was introduced — the overhaul is one CSS
override layer (v4) at the end of `public/css/app.css` plus an ambient layer
in the three layouts, so every existing screen inherits it.

## 2. Decision

1. **Floating shell.** The sidebar is an inset (16 px), 26 px-radius gradient
   panel with a deep soft shadow; the topbar and public nav are sticky
   floating glass pills; the footer is a glass pill. Content width widens
   from 1280 px to 1360 px and the three shell edges stay aligned.
2. **Ambient canvas.** Three blurred-gradient orbs drift slowly behind all
   shells (`19–27s` alternate transforms, `pointer-events: none`). Cards,
   tables, filters and panels are translucent glass (`backdrop-filter`)
   with layered soft shadows instead of hairline-only borders.
3. **Page headers** become glass hero panels with a corner glow and a
   gradient base rule on every screen.
4. **Motion.** Staggered rise-in of the app/public main columns
   (`500ms`, `55ms` steps, spring cubic-bezier), continuous gentle float on
   the home preview, brand mark and empty-state icons, progress-bar shine
   sweep, pulsing status dots and current-step ring, spring drawer
   (`360ms`), pill buttons with coloured shadows, press physics and a shine
   sweep, nav-link slide, card hover lift on discrete cards only and input
   focus elevation.
5. **Safety rails kept.** The auth panel intentionally has **no** entrance
   animation — the login form is usable immediately. All animation remains
   disabled under `prefers-reduced-motion: reduce` (existing global
   kill-switch plus explicit v4 additions). Print strips glass/shadow/ambient.
   Logical properties only; no `100vw`; text contrast and non-colour status
   cues from `DESIGN.md` are unchanged.

## 3. Consequences

### Benefits

- Every screen gains the new shell without per-view rewrites.
- The product reads as a modern SaaS control cabin while keeping its
  Persian RTL identity, tokens and status language.

### Costs and trade-offs

- Backdrop blur over a continuously drifting background is GPU work; on
  weak hardware the ambient drift and glass refiltering can jank. Accepted
  explicitly by the owner (2026-12-15). Mitigations that cost no visuals:
  orbs use radial-gradient falloff without `filter: blur()`, and discrete
  cards (not form/table containers) carry the hover lift.
- Verify in a real browser at desktop and mobile widths after future
  shell changes; headless software rasterisation understates animation
  timing (transitions complete, but wall-clock is unreliable there).

### Migration impact

None on routes, controllers, policies, schema or business rules.
CSS + three layout snippets only.

## 4. Evidence

- `php artisan test` — full suite result recorded in the handoff update.
- Browser pass on the local Apache/MariaDB stack (Chromium, 1440/900/390 px):
  home, login, dashboard, employees — 0 px horizontal overflow, 0 console
  errors; floating sidebar/topbar geometry measured; drawer open/close and
  Escape verified with extended waits for the headless software rasteriser.
- CSS self-check: balanced braces, 0 `100vw`, 0 physical `left/right`
  properties in the v4 layer.

## 5. Revisit conditions

- Accountant/customer testing (G1–G6) finds the motion distracting in
  month-end work; then drop continuous loops first, keep the floating shell.
- A supported-device constraint reappears; then disable ambient drift and
  backdrop blur behind a media query before giving up the layout.
- Print output of payslips/tables regresses; print rules already strip the
  glass layer and must stay tested.
