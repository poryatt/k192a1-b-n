# ADR-013: Vazirmatn Typography Foundation

- **Status:** Accepted for the prototype; owner review pending
- **Date:** 2026-12-13
- **Deciders:** Project owner (typography directive), engineering
- **Related:** ADR-002, ADR-005, ADR-010, ADR-012, `DESIGN.md`, `docs/TYPOGRAPHY.md`

## Context

The prototype's screens were built on Bootstrap RTL with Vazirmatn loaded from a vendored copy under
`public/vendor/`, but typography was never a first-class system. Measurements were mixed: literal
`font-size` values from 9px to 32px, several weights written as raw numbers, a negative letter
spacing on Persian headings, and Bootstrap's own typography variables left at their defaults. That
made hierarchy inconsistent between the shell, tables, forms and auth pages, and it risked two font
families competing once Bootstrap components were used.

The owner directed that typography be fixed and verified before any further UI or feature work, with
Vazirmatn as the single family, locally hosted, and no remote font loading.

## Decision

1. **One family, one file.** Use the official Vazirmatn `v33.003` variable WOFF2 (`wght` 100–900)
   as the only font binary (`public/fonts/vazirmatn/`, 111,152 bytes, SIL OFL 1.1). Remove the
   duplicate vendored copy under `public/vendor/`.
2. **Local delivery only.** A single `@font-face` in `public/css/app.css`, `font-display: swap`,
   `font-weight: 100 900`, versioned URL `?v=33.003`, preload in the `app`, `auth` and `guest`
   layouts, and an immutable cache header for `*.woff2`. No Google Fonts, CDN or `@import`.
3. **Tokenised scale.** Sizes map to `--text-xs/sm/label/table/base/md/lg/xl/2xl`; weights map to
   `--weight-regular/medium/semibold/bold/heavy`; line heights to `--leading-*`. No literal
   `font-size` remains except `html { font-size: 100% }` and relative `em` for inline code.
4. **Bootstrap alignment.** `--bs-font-sans-serif`, `--bs-body-font-family`, size, weight and
   line-height are bound to the same tokens, and Bootstrap components receive the family explicitly.
5. **Persian-first numeric rules.** Tabular figures for money, dates, statistics and table numerics;
   Latin digits retained for inputs, identifiers and codes; `unicode-bidi: isolate` for mixed
   content; no negative tracking on Persian text; 12px minimum UI size.
6. **Verification is part of the change.** The font is checked by hash, WOFF2 signature, `fvar` axis,
   glyph coverage, Fontconfig match and Pango rasterisation; HTTP delivery is checked for MIME type
   and cache header; `scripts/verify` gains a typography section and the RTL shell test asserts the
   local preload path.

## Alternatives considered

| Alternative | Why not chosen |
|---|---|
| Keep the vendored copy under `public/vendor/vazirmatn/` | Mixed "vendor" and product assets; the owner asked for `public/fonts/` and a documented source |
| Load static Regular/Medium/SemiBold/Bold WOFF2 files | Four requests and ~4× bytes for the same coverage; the variable file is smaller than the sum and supports all weights |
| Google Fonts or a CDN | Explicitly excluded: offline/on-prem deployment, privacy, and no remote dependency |
| Estedad or Yekan Bakh | Not approved; adding a second family would weaken consistency |
| Fluid `clamp()` display type | The product is an operate-mode back office; stable sizes are easier to scan and print |
| Bootstrap defaults with a `font-family` override only | Leaves conflicting sizes and weights across components |

## Consequences

**Positive:** one consistent Persian family across shell, forms, tables, auth and errors; fewer
bytes and one request; deterministic fallback and caching; typography is now testable and documented;
the type scale is small enough to apply to future F03+ screens without new decisions.

**Negative / risks:** 111 KB is still a render-blocking font on a slow link (mitigated by preload,
`swap` and immutable caching); the variable font requires a browser with WOFF2 support (all target
browsers have it); a single local file must be replaced deliberately when upstream changes.

**Unverified:** no real browser session was possible on this VM (no engine, ~75 MB free on tmpfs),
so console, fallback-font and clipping checks are open. Verification used Fontconfig/Pango
rasterisation and HTTP checks instead. This is recorded as a gap, not as a pass.

## Revisit conditions

- When a browser-capable environment exists, repeat the visual checks on desktop/tablet/mobile and
  close the browser gap in `docs/TYPOGRAPHY.md`.
- If Persian text requires additional glyph coverage (e.g. a new symbol set), confirm it exists in
  the variable build before adding a fallback family.
- If the owner approves a second family for display use, record a new ADR and keep Vazirmatn for UI
  and data.
- Revisit the 12px floor only with an accessibility review; do not reintroduce 9–11px labels.
