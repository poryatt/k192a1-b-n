# ADR-014 — Layout, spacing, and responsive structure pass

- **Date:** 2026-12-13
- **Status:** Accepted (implemented)
- **Supersedes:** nothing
- **Related:** ADR-005 (Blade + Bootstrap RTL), ADR-013 (typography foundation), [`DESIGN.md`](../../DESIGN.md), [`docs/testing/LAYOUT_VERIFICATION.md`](../testing/LAYOUT_VERIFICATION.md)

## 1. Context

The authenticated shell and its screens had been built screen-by-screen. Each screen worked on its own, but the shared layout contract had never been written down or enforced. A layout audit of the running application found structural problems that no single screen could fix locally:

- **Shell.** The off-canvas drawer kept its overlay shadow while closed, so a dark band bled onto the content edge at tablet widths. The topbar/footer content edges did not line up with `.app-main` because only some of the three used the same max-width + padding pair. `dvh` was missing on the auth screen, so mobile browser chrome pushed the panel.
- **Organization and audit.** Edit forms were rendered inside a table cell, which squeezed a four-field form into one column and produced a horizontal scroll inside the row. Audit change details used a nested `<details>` inside a cell, with the same squeeze.
- **Rhythm.** Vertical spacing between `page-header → alert → stats → grid → section` was carried by ad-hoc inline `style="margin-block-end: ..."` on nine views. Section gaps drifted between 16 px and 32 px on neighbouring pages.
- **Density.** The four-column stat grid survived down to ~1180 px, where each card fell below a comfortable measure.
- **Tables on mobile.** `td.ltr` set `direction: ltr` on table cells, which flipped the label/value order of the stacked record on small screens.
- **Auth.** The login panel let its children run to ~40 rem on wide screens, producing an over-long input row.

Typography was already frozen by ADR-013 and is unchanged here.

## 2. Requirements and constraints

- Preserve the stack, routes, controllers, policies, migrations, and business rules. Layout only.
- Keep the product fully RTL; every new rule must use logical properties and must mirror under `dir="rtl"`.
- Keep Vazirmatn as the only family and leave the type scale untouched.
- Remove inline layout styles rather than add more.
- No decorative additions, no new component library, no icon set change.
- Do not weaken accessibility: 44 px targets, visible focus, labelled controls, one `h1`, no keyboard trap.

## 3. Alternatives considered

| Option | Why rejected |
|---|---|
| Leave per-screen spacing and fix each page in isolation | The drift comes from the shared contract; page-local fixes re-diverge at the next screen. |
| Introduce a utility-class system (Tailwind or hand-rolled) | New conceptual layer, new build/asset surface, and a rewrite of every view for a problem that ~40 shared rules solve. |
| Keep row editors in the table cell and only widen the column | Still bounded by the widest sibling column; a four-field form cannot fit, and it re-introduces horizontal scroll inside the table. |
| Use a modal for edit forms | Breaks `:target`-addressable edits, adds focus-trap code, and conflicts with "no modal for routine edits" in `DESIGN.md` §5. |
| Reduce the four stat columns at 1280 px instead of 1399 px | Measured worst case at 1181 px kept a ~190 px card; 1399 px keeps ≥ 250 px with the current label lengths. |

## 4. Decision

1. **One shell contract.** `.topbar__inner`, `.app-footer__inner`, and `.app-main` share the same `max-width: var(--content-width)` + `padding-inline` pair, so their text edges align at every width.
2. **Drawer semantics.** The sidebar is `translateX(100%)` + `visibility: hidden` + `pointer-events: none` when closed and only gains `--shadow-overlay` when `.is-open`. Body scroll is locked at ≤1023 px while open; the content frame is `inert`.
3. **Full-width `:target` editors.** Row editors and audit change details move out of the cell into a second `<tr class="editor-row">` with a full-width `colspan` cell. Closed by default; opened by the existing «ویرایش» / «نمایش تغییر» anchor; closed by a «بستن» link back to the table title. No JavaScript.
4. **Add panels above the table.** Creation forms live in a `<details class="add-panel">` between the card header and the table, instead of a permanent form block or a second card.
5. **Shared rhythm.** `--space-6` (24 px) between blocks, `--space-8` between page sections, and named modifiers (`.dashboard-section`, `.progress-block--spaced`, `.empty-state--inset`, `.form-actions--flush`, `.form-aside__note`, `.home-status__actions`, `.env-pill--start`) replace inline margins. One inline style remains: the dynamic `inline-size` of `.progress__bar`.
6. **Responsive contract.** Breakpoints at 1399 / 1280 / 1180 / 1023 / 760 / 560 / 480 / 420 / 360 px with the behaviour in ADR §5.1 of the verification record.
7. **Stacked records.** At ≤760 px each `td` renders as a labelled row; the first cell becomes a block heading with its label above it, so the record name is not squeezed against the action buttons. `.ltr` stays on inline spans only.
8. **No fixed `vw` and no physical direction properties.** `html, body { overflow-x: clip }` (not `hidden`) so the sticky topbar keeps working.

## 5. Consequences

### Benefits

- One place to reason about alignment; a new screen inherits the contract.
- Editors get the full content width; long Persian values and JSON no longer force horizontal scroll inside a cell.
- Mobile tables read as records instead of squeezed two-column grids.
- Nine views lose their inline layout styles.
- Drawer no longer bleeds a shadow onto the page when closed.

### Costs and trade-offs

- `:target` editors appear in the URL hash (`#edit-branch-3`); a reload re-opens the editor. Accepted: it makes the state shareable and needs no JS.
- The stacked table at ≤760 px drops the tabular column model; users lose side-by-side comparison on phones. Accepted for a 10–250 employee product where phone use is read-mostly.
- The 1399 px stat breakpoint means 4-up stats appear only on ≥1400 px screens, which is conservative for 1280–1399 px laptops. Deliberate: avoids a 190 px card.
- `overflow-x: clip` on `html, body` hides accidental overflow instead of exposing it; the browser overflow gate in the verification record is the compensating control.

### Migration impact

None on data, schema, routes, or authorization. CSS and Blade only.

## 6. Evidence

- `php artisan test --compact` — 31 tests / 116 assertions, passed.
- `./vendor/bin/pint --test` — passed.
- `sh scripts/verify` — all local checks passed.
- Rendered-DOM checks on ten pages: 0 structural errors, 0 duplicate ids, 0 nameless buttons, 0 unlabelled visible inputs, 0 unresolved classes.
- CSS checks: 470/470 braces, 0 unresolved `var()` tokens, 0 `100vw`, 0 physical `left/right` properties.
- Full method and widths: [`docs/testing/LAYOUT_VERIFICATION.md`](../testing/LAYOUT_VERIFICATION.md).
- **Browser pass (2026-12-14):** Chromium 158 + `playwright-core` on the real Apache/MariaDB stack — 0 horizontal overflow on 7 pages at 390/768/1024/1440 px and at 200 % zoom; drawer open/close/Escape/overlay/`inert`/focus return; full-width `:target` editor rows; print hides shell chrome; 0 console errors. Two CSS specificity defects were found and fixed: the drawer close button never rendered, and the hamburger plus close button showed at ≥1024 px.

## 7. Revisit conditions

- A browser pass finds clipping at 320–390 px or a broken `:target` reopen.
- Real Persian values (long branch addresses, long employee names) overflow their stacked record.
- A second organizational unit per employee or a second branch makes the 5-column organization table unusable at 1024–1180 px.
- The product adopts a component library or a build step, which would replace the hand-written contract.
- `:target` editing proves unsafe for financially significant records once payroll editing exists.
