# ADR-005: Blade + Bootstrap RTL, No SPA or Build Tool

- **Status:** Proposed
- **Date:** 2026-12-13
- **Deciders:** Project owner (pending), engineering
- **Related:** `docs/UI_UX_GUIDELINES.md`, ADR-002

## Context

The product is a Persian-first, RTL, form-heavy back office for accountants and SME owners. It must be deployable on a simple XAMPP-like host or an on-prem server, potentially offline, by a small team. The report selects Blade + Bootstrap RTL 5.3.x, Vazirmatn, Alpine.js 3, and Chart.js 4, and excludes React/Vue.

## Decision

1. Server-rendered **Blade** templates; no SPA.
2. **Bootstrap 5.3 RTL** as layout/component base, customized via CSS custom properties (design tokens).
3. **Vazirmatn** self-hosted.
4. **Alpine.js 3** only for local interactions (modals, disclosure, dependent selects, import preview).
5. **Chart.js 4** only where a chart answers a real question; deferred loading.
6. Static vendor assets committed under `public/vendor/` with licenses; no runtime CDN.
7. No Vite/npm build requirement at runtime; project CSS/JS under `public/css` and `public/js`.
8. Browser print CSS for A4 payslips; no server PDF dependency.
9. `<html lang="fa" dir="rtl">`; logical CSS properties; Bootstrap RTL build.

## Rationale

- The UI is forms, tables, and review screens, not a highly interactive canvas app.
- Server rendering keeps authorization and data scoping simple.
- No build tool reduces deployment/tooling risk on Windows/XAMPP and on-prem servers.
- Local assets make offline/air-gapped deployment feasible.
- Bootstrap RTL is mature and familiar to PHP developers.
- Print CSS gives users a familiar A4 result without another dependency.

## Alternatives considered

| Alternative | Why not |
|---|---|
| React/Vue SPA + API | Extra build, auth, state, and API surface; no measured need |
| Livewire | Attractive, but adds a runtime model and is not in the report; can be reconsidered with evidence |
| Tailwind + custom components | More design control, but more build/tooling and no RTL component base |
| Server PDF (Dompdf) | Extra dependency; browser print is sufficient for MVP |
| CDN assets | Breaks offline/on-prem; supply-chain/privacy risk |

## Consequences

**Positive:** simple deployment; fewer moving parts; accessible server-rendered forms; offline-friendly; no JS build pipeline.

**Negative:** no tree-shaking/bundling; page reloads for navigation; complex interactions need careful Alpine code; asset cache-busting is manual.

**Mitigation:** keep JS small and scoped; defer Chart.js; cache-bust with file hashes/versions; measure performance before adding tooling.

## Revisit triggers

- Measured UX/performance requires a SPA or Livewire.
- A customer requires a mobile app (V2 self-service).
- Static asset size becomes a real bottleneck.
- Bootstrap RTL stops being maintained.

## References

- Report frontend/stack sections.
- `docs/UI_UX_GUIDELINES.md`.
