# Layout Verification Record

**Date:** 2026-12-13
**Scope:** layout, spacing, alignment, composition, responsive structure, and RTL mirroring of the authenticated and public shells.
**Verdict:** static verification **passed**; real-browser verification **passed** on 2026-12-14 (Chromium 158 + Playwright-core, §6). Two CSS specificity defects were found and fixed in that pass.

> This record is evidence for the layout pass only. It is **not** payroll, business-rule, or production-readiness evidence, and it does not move any of the G1–G6 gates.

---

## 1. Method

The host originally had no Chromium/Firefox/Playwright; the 2026-12-14 pass added Chromium 158 + Node 26 in the guest and used them for the browser checks in §6. The checks below remain the method for the static layer:

1. **Server-rendered HTML fetched over HTTP** through a real session (Apache + mod_php + MariaDB), then parsed with PHP's `DOMDocument`/`DOMXPath`.
2. **Static CSS assertions** (brace balance, token resolution, forbidden units, breakpoint inventory).
3. **Width arithmetic** at every breakpoint from the actual token values.
4. **A synthetic Blade render** for markup that the demo dataset cannot produce (audit change details).

Every visual claim that needs pixels is listed in §6 as unverified.

## 2. Commands and results

| Check | Command | Result |
|---|---|---|
| Feature tests | `php artisan test --compact` | **Passed — 31 tests, 116 assertions** |
| Style | `./vendor/bin/pint --test` | **Passed** |
| Repository gate | `sh scripts/verify` | **Passed — all local checks** |
| Dependency audit | (part of `scripts/verify`) | No advisories |
| View compilation | `php artisan view:clear` + HTTP fetch | All pages compiled |

## 3. HTTP surface

Authenticated with `owner@kabin.test`; guest pages fetched without a session.

| Path | Status |
|---|---|
| `/` | 200 |
| `/login` | 200 |
| `/dashboard` | 200 |
| `/employees` | 200 |
| `/employees/create` | 200 |
| `/employees/1` | 200 |
| `/employees/1/edit` | 200 |
| `/organization` | 200 |
| `/audit-logs` | 200 |
| `/settings/company` | 200 |
| `/dashboard` without a session | 302 → `/login` |

## 4. Rendered-DOM assertions

Run over all ten rendered pages.

| Assertion | Result |
|---|---|
| Mismatched / unclosed tags (`DOMDocument` structural errors) | **0** on every page |
| Duplicate `id` attributes | **0** on every page |
| Exactly one `h1` per page | **Yes** on every page (guest and authenticated) |
| Buttons without an accessible name (text, `aria-label` or `title`) | **0** |
| Visible inputs without an associated `<label for>` | **0** |
| `<img>` without `alt` | **0** (no `<img>` is used) |
| Inline `style` attributes other than the dynamic progress width | **0** |
| In-page `#fragment` links with no matching `id` (organization) | 11 targets, **0 missing** |
| Class names used in markup that resolve to neither `app.css` nor Bootstrap RTL | **0** |

### 4.1 Synthetic audit-detail render

The seeded audit rows contain no `before_json`/`after_json`, so the change-detail row never renders from demo data. It was rendered from a throwaway script (`/tmp/opencode/render_audit.php`) against an in-memory `AuditLog` — no database write:

- exactly **1** `tr.editor-row` and **2** `pre.json-view` produced;
- the close link targets `#audit-table-title`, which exists in the toolbar;
- JSON is emitted `dir="ltr"` with `white-space: pre-wrap` and `overflow-wrap: anywhere`.

## 5. CSS assertions

| Assertion | Result |
|---|---|
| Brace balance in `public/css/app.css` | `open=470 close=470 diff=0` |
| `var(--token)` references without a definition | **0** (64 used / 80 defined) |
| `100vw` usage | **0** |
| Physical `margin-left/right`, `padding-left/right`, `left:`, `right:` | **0** — logical properties only |
| Breakpoints | `1399, 1280, 1180, 1023, 760, 560, 480, 420, 360` px + `prefers-reduced-motion` + `print` |
| `overflow-x` strategy | `clip` on `html, body`; `auto` only on `.table-wrap` |
| `:focus-visible` | one global rule; `outline: 2px`, `offset: 2px` |

### 5.1 Breakpoint contract (implemented)

| Range | Behaviour |
|---|---|
| ≥ 1400 px | 4 stat columns; 2-column dashboard/profile/form layouts |
| 1181–1399 px | 2 stat columns; dashboard/profile/form stay 2-column |
| 1024–1180 px | 2 stat columns; dashboard/profile/form collapse to 1 column |
| 761–1023 px | Drawer navigation (44 px targets, overlay, scroll lock); tables stay tabular |
| 561–760 px | Tables stack into labelled records; first cell becomes the record heading; forms single-column |
| 421–560 px | Preview stats 2-up with the odd last item spanning both columns |
| 361–420 px | Home preview drops its decorative rail; alerts wrap |
| ≤ 360 px | Single-column stat grid |

### 5.2 Width arithmetic at the collapse points

Sidebar 268 px, content max 1280 px, page padding 32 px (20/16 px at ≤1023/≤760).

| Viewport | Frame width | Content width | Stat columns | Result |
|---|---|---|---|---|
| 1440 | 1172 | 1108 | 4 | ~265 px per card |
| 1280 | 1012 | 948 | 2 | ~466 px per card |
| 1024 | 1024 (drawer) | 960 | 2 | ~472 px per card |
| 760 | 760 | 728 | 2 | ~356 px per card |
| 390 | 390 | 358 | 2 | ~171 px per card; 131 px inner text width still fits a 14 px label + 18 px icon |
| 360 | 360 | 328 | 1 | full width |

No breakpoint leaves a column below its content minimum: the narrowest real intrusion is the 390 px stat card, which keeps 131 px of inner width against a ~121 px label+icon requirement.

## 6. Browser verification (2026-12-14)

The guest now runs Chromium 158 + Node 26, so the deferred checks were executed with
`playwright-core` 1.57.0 driving `/usr/bin/chromium` headless against the real
`http://127.0.0.1:8080` stack (Apache + mod_php + MariaDB, seeded demo data).
Logged in as `owner@kabin.test`; the harness lives in `/tmp/opencode/browser/` and is
**not** a repository dependency.

### 6.1 Overflow gate (`scrollWidth − clientWidth` must be 0)

Measured on `/dashboard`, `/employees`, `/employees/1`, `/employees/1/edit`,
`/organization`, `/audit-logs`, `/settings/company`:

| Viewport | Result |
|---|---|
| 1440 px | **0** on all seven pages |
| 1024 px | **0** on all seven pages |
| 768 px | **0** on all seven pages |
| 390 px | **0** on all seven pages |
| 720 px (≈200 % zoom) | **0** |

At 390 px the only elements reported outside the viewport are two `<th>` in
`.data-table thead`, which the ≤760 px rule hides with `position:absolute; width:1px;
clip:rect(0 0 0 0)`. That is the intended visually-hidden technique; page
`scrollWidth` stays equal to `clientWidth`.

### 6.2 Drawer (≤1023 px)

| Check | Result |
|---|---|
| Closed drawer not visible / not in hit-testing | **Pass** (box at `x=390`, i.e. fully off-canvas in RTL) |
| Open: slides in from the right, overlay dims the frame | **Pass** (box `x=122`, 268 px wide) |
| `body.nav-open` scroll lock | **Pass** (`overflow: hidden`) |
| Main frame `inert` while open | **Pass** (`true`); removed on close |
| Focus lands on the close button | **Pass** (`aria-label="بستن منوی ناوبری"`) |
| `Escape` closes and returns focus to the menu button | **Pass** |
| Overlay click closes | **Pass** |
| Menu button / close button hidden at ≥1024 px | **Pass** (`display:none` at 1024 and 1440) |

### 6.3 `:target` row editors (organization, audit)

| Check | Result |
|---|---|
| «ویرایش» opens the full-width editor row | **Pass** — row, table and `.table-wrap` all 1106 px at 1440 px viewport; panel fills the row |
| URL carries `#edit-branch-1` and `location.hash` matches | **Pass** |
| «بستن» returns to the table (row no longer rendered) | **Pass** |
| Editor opens and causes no horizontal overflow at 390 px | **Pass** (overflow 0) |
| Editor row not hidden behind the sticky topbar after anchor jump | **Pass** — topbar bottom 65 px, editor top 80 px, no overlap at 390 px and 1440 px |

### 6.4 Print and zoom

| Check | Result |
|---|---|
| `.sidebar` and `.topbar` `display:none` under `print` | **Pass** |
| `.app-frame` margin-inline-start collapses to 0 under `print` | **Pass** |
| 200 % zoom equivalent (720 px CSS viewport) reflows without overflow | **Pass** |

### 6.5 Visual review of rendered screenshots

Reviewed at 1440 px and 390/768/1023 px: dashboard, employees list/table, employee
profile, employee form, organization (list + open editor), audit, settings, plus the
drawer open/closed. Desktop shows a docked RTL sidebar with no hamburger; 768 px keeps
a 2×2 stat grid with a visible hamburger; 390 px stacks the employee table into labelled
records with the first cell as the record heading. No clipping, overlap, or stray
decorative chrome observed.

### 6.6 Two defects found and fixed during this pass

Both were CSS specificity bugs that the static checks could not detect:

1. `.sidebar .sidebar__close { display: none }` (0,2,0) overrode the ≤1023 px
   `display: inline-grid`, so the drawer's close button never rendered.
2. `.icon-button { display: inline-grid }` came later and overrode `.menu-button`/
   `.sidebar__close { display: none }` at equal specificity, so the hamburger **and**
   close button showed at 1440 px.

Fixed by scoping both rules to their parents (`.sidebar .sidebar__close`,
`.topbar .menu-button`) in base and in the media query. Re-verified at 390/760/1023
(visible) and 1024/1440 (hidden).

### 6.7 Still not verified

- Keyboard tab-order audit as a formal sequence (spot checks only: drawer focus, Escape, close).
- Screen-reader announcement text of `:target` editors and status pills.
- Contrast measurements (tokens were chosen against WCAG 2.2 AA, not re-measured here).
- Longest real-world Persian values (fixtures are short demo names).
- Dark mode (not implemented; out of scope).
- Independent judge pass from the design skills (no separate reviewer model was used).

## 7. Re-running the browser checks

1. `sh scripts/dev-services restart`, log in as `owner@kabin.test` / `Demo!1405`.
2. From `/tmp/opencode/browser`, run `node verify.js` (overflow, drawer, `:target`,
   print, zoom) and `node focus.js` (drawer focus trace). Both exit non-zero on failure.
3. Screenshots are written to `/tmp/opencode/shots/`.
