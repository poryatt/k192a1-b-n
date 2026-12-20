# Typography Foundation — Vazirmatn

**Status:** Implemented for the non-production prototype; awaiting owner review.  
**Scope:** Font loading and the type system only. No layout, business-logic, database or architecture change.

---

## 1. Font decision

| Field | Value |
|---|---|
| Family | **Vazirmatn** — the single UI family |
| Version | `33.003` (upstream tag `v33.003`, the current official release) |
| Upstream | https://github.com/rastikerdar/vazirmatn |
| Release | https://github.com/rastikerdar/vazirmatn/releases/tag/v33.003 |
| Local file | `public/fonts/vazirmatn/Vazirmatn-variable.woff2` |
| Format | WOFF2, variable weight axis `wght` 100–900 |
| Size | 111,152 bytes (108.5 KiB) |
| SHA-256 | `4e3fa217d38fdafc1fea4414ceb58ca5e662cf0ab5fa735a8c8c20e8b42cad92` |
| License | SIL Open Font License 1.1 — `public/fonts/vazirmatn/OFL.txt` |
| Authors | `public/fonts/vazirmatn/AUTHORS.txt` |

The downloaded file is the official `fonts/webfonts/Vazirmatn[wght].woff2` asset, renamed without
brackets so the URL needs no escaping. It is served only from this repository: no Google Fonts, no
CDN, no remote `@import`.

## 2. Files and loading

| File | Role |
|---|---|
| `public/fonts/vazirmatn/Vazirmatn-variable.woff2` | The only font binary |
| `public/fonts/vazirmatn/OFL.txt` | License, shipped with the font |
| `public/fonts/vazirmatn/AUTHORS.txt` | Upstream attribution |
| `public/fonts/vazirmatn/SOURCE.md` | Provenance, hash, update steps |
| `public/css/app.css` | Single `@font-face`; typography tokens and roles |
| `resources/views/layouts/{app,auth,guest}.blade.php` | `preload` + stylesheet order |

`@font-face` (the only one in the project):

```css
@font-face {
    font-family: "Vazirmatn";
    src: url("../fonts/vazirmatn/Vazirmatn-variable.woff2?v=33.003") format("woff2");
    font-weight: 100 900;
    font-style: normal;
    font-display: swap;
}
```

- One file covers every weight; no per-weight `@font-face` blocks and no duplicate declarations.
- `font-display: swap` keeps text visible during load; the fallback stack is
  `"Vazirmatn", "Tahoma", "Segoe UI", sans-serif`.
- Each layout preloads the same URL with `type="font/woff2"` and `crossorigin`.
- `?v=33.003` is the cache-buster; `public/.htaccess` adds
  `Cache-Control: public, max-age=31536000, immutable` for `*.woff2`.
- MIME type is served as `font/woff2` by Apache (`AddType` is already provided by the system
  `mime.types`; verified with `curl -I`).

## 3. Type system

All sizes are fixed rem tokens in `public/css/app.css`; there is no fluid/display scaling.

| Role | Token | Size | Weight | Line height |
|---|---|---|---|---|
| Page title `h1` | `--text-xl` | 1.75rem / 28px | 700 | 1.35 |
| Section title `h2` | `--text-lg` | 1.25rem / 20px | 600 | 1.35 |
| Card title `h3` | `--text-md` | 1.0625rem / 17px | 600 | 1.35 |
| Body | `--text-base` | 1rem / 16px | 400 | 1.7 |
| Form label | `--text-label` | 0.875rem / 14px | 600 | 1.6 |
| Input value | `--text-table` | 0.9375rem / 15px | 400 | 1.7 |
| Table header | `--text-sm` | 0.8125rem / 13px | 600 | 1.5 |
| Table content | `--text-table` | 0.9375rem / 15px | 400 | 1.7 |
| Helper / hint | `--text-sm` | 0.8125rem / 13px | 400 | 1.6 |
| Button | `--text-table` | 0.9375rem / 15px | 600 | 1.4 |
| Navigation | `--text-table` | 0.9375rem / 15px | 500 | 1.5 |
| Micro label / badge | `--text-xs` | 0.75rem / 12px | 600 | 1.5 |
| Stat value | `--text-2xl` | 2rem / 32px | 700 | 1.15 |

Weight tokens: `--weight-regular: 400`, `--weight-medium: 500`,
`--weight-semibold: 600`, `--weight-bold: 700`, `--weight-heavy: 800` (brand mark only).

Line-height tokens: `--leading-tight: 1.25`, `--leading-heading: 1.35`,
`--leading-body: 1.7`, `--leading-relaxed: 1.8`.

Rules applied:

- No literal `font-size` outside `html { font-size: 100% }` and relative `em` for inline `code`.
- No negative `letter-spacing` on Persian text; no letterspacing on body or labels.
- 12px is the smallest size used anywhere in the UI (previous 9–11px values were raised).
- Headings use `text-wrap: balance`; measures are capped at `--measure` / `--measure-narrow`.
- Bootstrap is aligned through `--bs-font-sans-serif`, `--bs-body-font-family`,
  `--bs-body-font-size`, `--bs-body-font-weight`, `--bs-body-line-height`, and an explicit
  family list for `.btn`, `.form-control`, `.form-select`, `.table`, `.dropdown-*`, `.modal`,
  `.toast`, `.tooltip`, `.popover`, `.nav`, `.alert`, `.badge` and `.pagination`.

## 4. Persian and numerical typography

- Persian glyphs, Persian punctuation (، ؛ ؟) and ZWNJ are covered by the font; the charset
  includes Arabic, Arabic Supplement, Arabic Presentation Forms-A/B and Latin.
- Mixed Persian/Latin strings: Latin identifiers and codes use `unicode-bidi: isolate` via
  `.ltr`, `code`, `kbd`, `samp` and `pre`; `.money` isolates the number from RTL context.
- Money, statistic values, dates and table numerics use tabular figures
  (`font-variant-numeric: tabular-nums; font-feature-settings: "tnum" 1`) so columns align.
- Persian digits are used in display copy; Latin digits remain in inputs, employee numbers,
  national-ID last four, contract numbers and export-oriented values.
- Amounts keep their `ریال` label on the same line with `white-space: nowrap`; no unit mixing.

## 5. Verification performed

| Check | Result |
|---|---|
| Official asset equals the vendored file | SHA-256 identical to the upstream `v33.003` asset |
| Container validation | `wOF2` signature; 111,152 bytes; `woff2_decompress` succeeds |
| Variable axis | `fvar`: `wght` min 100 / default 400 / max 900, 9 named instances |
| Glyph coverage | 1,333 glyphs; Latin, Arabic, Persian digits, punctuation |
| Fontconfig match | `Vazirmatn:weight=regular` and `bold` resolve to the local file |
| Raster rendering | `pango-view` renders headings, Persian text, Rial amounts and Latin codes with `fontconfig` restricted to the project font directory (visual inspection of the PNG output) |
| HTML preload | present in all three layouts with the versioned URL |
| HTTP | `GET /fonts/vazirmatn/Vazirmatn-variable.woff2` → `200`, `Content-Type: font/woff2`, 111,152 bytes |
| HTTP license | `GET /fonts/vazirmatn/OFL.txt` → `200 text/plain` |
| CSS | `GET /css/app.css` → `200`; exactly one `@font-face`; no remote URL, `@import` or CDN |
| Local checks | `php artisan test --compact` passed (counts live in `docs/ops/TESTS.md`); Pint; `sh scripts/verify` (now includes a typography section) |
| Automated regression | `tests/Feature/RtlShellTest.php` asserts the local preload path is present |

**Browser verification update (2026-12-14):** Chromium 158 rendered the application over HTTP at 390/768/1024/1440 px and 200 % zoom; the local Vazirmatn font loaded, console errors were zero, and the layout/F03/auth/user-admin pages showed no horizontal overflow. Earlier, before a browser was available, font rendering was verified by rasterising text with the same font binary through Fontconfig/Pango rather than through the application's DOM. Screenshot, console-error, and layout-clipping checks are now done for the listed pages; a formal keyboard, screen-reader, and measured-contrast pass remains open.

## 6. Updating the font

1. Download the official release `Vazirmatn[wght].woff2`, `OFL.txt` and `AUTHORS.txt`.
2. Confirm the SHA-256 and the `wght` range; keep the 111 KB-class variable build.
3. Replace the three files in `public/fonts/vazirmatn/`; update `SOURCE.md`.
4. Bump `?v=` in `public/css/app.css` and the three layout preload links.
5. Run `sh scripts/verify` and record the new hash.

Do not add Estedad, Yekan Bakh, IRANSans or a second family without owner approval.
