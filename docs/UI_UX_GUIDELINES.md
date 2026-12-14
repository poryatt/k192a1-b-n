# UI/UX, RTL, and Accessibility Guidelines

**Status:** Proposed  
**Target:** WCAG 2.2 AA, Persian-first RTL, desktop/tablet/mobile  
**Design base:** Bootstrap 5.3 RTL + Vazirmatn + local design tokens

---

## 1. Users and context

The primary user is an accountant or HR/admin under month-end time pressure. They may have limited software confidence and will use the product for hours during payroll week. The owner/manager uses it briefly to review and approve. The interface must make calculations explainable and approval deliberate, not decorative or “dashboard-heavy”.

## 2. Experience principles

1. **Explain before asking for trust.** Every payroll line exposes base, quantity, rate, rule source, and rounding on demand.
2. **Separate blocking from warning.** A red block prevents progress; a warning is visible, reasoned, and acknowledged.
3. **One primary action per screen.** Financial/destructive actions are visually secondary and confirmed.
4. **Plain Persian first.** Explain payroll/insurance terms in context; avoid unexplained abbreviations.
5. **No hidden defaults for legal bases.** Show options, sources, and rial impact; record the choice.
6. **Status is never color alone.** Use text + icon + shape.
7. **Errors say what, where, and what next.** Field error + summary; focus moves to the summary or first invalid field.
8. **Fast paths for repetitive work.** Keyboard-friendly forms, sticky table headers, filters, and batch actions with confirmation.
9. **Print is a first-class output.** A4 payslips must be legible in black and white.
10. **Motion only for feedback.** Respect `prefers-reduced-motion`.

## 3. RTL and Persian

### 3.1 Document and layout

- `<html lang="fa" dir="rtl">`.
- Use CSS logical properties: `margin-inline-start`, `padding-inline`, `inset-inline`, `text-align: start/end`.
- Do not use left/right hacks or mirrored icons that change meaning.
- Bootstrap RTL build; test sidebar, breadcrumbs, tables, pagination, modals, and toasts.
- Keyboard order follows visual RTL order; test Tab/Shift+Tab.

### 3.2 Mixed-direction content

- Wrap Latin identifiers (national ID, bank account, insurance number, email, file names) in `<bdi>` or `dir="ltr"` where appropriate.
- Use `dir="auto"` for user-entered names that may mix scripts.
- Numeric fields use tabular numerals and LTR direction; labels remain RTL.
- Do not let a Latin string reorder surrounding Persian punctuation.

### 3.3 Text normalization

- Normalize Arabic Yeh (`ي`) to Persian Yeh (`ی`) and Arabic Kaf (`ك`) to Persian Kaf (`ک`) for display/search.
- Preserve ZWNJ (`نیم‌فاصله`) in names; trim leading/trailing whitespace.
- Store a normalized display/search form where needed; never silently alter the legal identity value without an audit trail.

### 3.4 Dates and numbers

- Present Jalali dates (`۱۴۰۵/۰۷/۰۱`) with a clear label; machine exports use Latin digits and ISO/Gregorian where required.
- Do not use a Gregorian `<input type="date">` as the primary Jalali input. Use explicit year/month/day controls or a validated Jalali text input with a picker.
- Amounts show `ریال` explicitly; if toman is shown, label it and never mix units in one column.
- Use thousands separators for display; parse both Persian and Latin digits on input; reject ambiguous values.

## 4. Design tokens

Define tokens in CSS custom properties and document them in `DESIGN.md`. The implemented set:

| Token group | Tokens |
|---|---|
| Color | `--canvas`, `--surface`, `--surface-sunken`, `--rail`, `--ink`, `--ink-soft`, `--ink-muted`, `--line`, `--action`, `--danger`, `--warning`, `--success`, `--info` |
| Typography family | `--font-sans: "Vazirmatn", ...`; `--font-mono` only for technical identifiers |
| Typography size | `--text-xs` 12, `--text-sm` 13, `--text-label` 14, `--text-table` 15, `--text-base` 16, `--text-md` 17, `--text-lg` 20, `--text-xl` 28, `--text-2xl` 32 (px) |
| Typography weight | `--weight-regular` 400, `--weight-medium` 500, `--weight-semibold` 600, `--weight-bold` 700, `--weight-heavy` 800 |
| Line height | `--leading-tight` 1.25, `--leading-heading` 1.35, `--leading-body` 1.7, `--leading-relaxed` 1.8 |
| Spacing | `--space-1`…`--space-16` = 4/8/12/16/20/24/32/40/48/64 px |
| Radius | `--radius-sm` 6, `--radius-md` 10, `--radius-lg` 14, `--radius-xl` 20, `--radius-pill` 999 (px) |
| Shadow | `--shadow-card` subtle; `--shadow-overlay` for the mobile drawer only |
| Focus | 2–3 px visible outline with offset, not removed |
| Motion | 150/200 ms; standard easing; reduced-motion fallback |

Bootstrap is bound to these tokens through `--bs-font-sans-serif`, `--bs-body-font-family`,
`--bs-body-font-size`, `--bs-body-font-weight` and `--bs-body-line-height`.

Typography rules (full record: [`TYPOGRAPHY.md`](TYPOGRAPHY.md)):

- Vazirmatn 33.003 variable, self-hosted at `public/fonts/vazirmatn/`, one `@font-face`,
  `font-display: swap`, preloaded in every layout. No CDN or Google Fonts.
- 12px is the minimum UI text size. No negative tracking on Persian text.
- Money, dates, statistics and table numerics use tabular figures; Latin identifiers stay Latin
  and isolated with `unicode-bidi: isolate`.
- No literal `font-size` outside `html { font-size: 100% }` and relative `em` for inline code.

Contrast: normal text ≥4.5:1, large text ≥3:1, UI boundaries ≥3:1. Verify with a contrast tool, not by eye.

## 5. Layout and navigation

- RTL sidebar (collapsible on mobile) + top bar with company, current Jalali period, and user menu.
- Breadcrumbs and a clear page title.
- Dashboard: period status, upcoming deadlines, blocking preflight issues, recent runs. No decorative charts.
- Employee and payroll tables: server-side pagination, filters, row actions with accessible names. The header is not sticky (the topbar is); the header repeats inside each table section.
- Row editing is a full-width `:target` row inside the table; creation uses a collapsed add panel above the table.
- On narrow screens, tables become stacked cards with labels; horizontal scroll is a fallback, not the only option. The first cell of a stacked record becomes the record heading.
- Topbar, footer and main content share the same max-width and inline padding, so text edges align at every width.
- Skip link to main content; landmarks (`header`, `nav`, `main`, `footer`).

## 6. Forms

- Visible labels (not placeholder-only); required fields marked in text.
- Group related fields with `fieldset`/`legend` (employee identity, contract, insurance, tax).
- Help text next to the field, not hidden in a tooltip only.
- Validation on submit and on blur where safe; never lose entered data on error.
- Error summary at the top with links to fields; move focus to it.
- Disable submit only while a request is in flight; explain why if disabled.
- Destructive/financial actions require a confirmation dialog with the consequence and amount/period.
- Approval requires an explicit checkbox or confirmation step, not a single stray click.

## 7. States

Every screen must define:

| State | Requirement |
|---|---|
| First use | Explains what to do next; no blank dashboard |
| Empty | Says why it is empty and the next action |
| Loading | Progress indicator; skeleton for lists; no layout jump |
| Error | Persian message, correlation ID, retry path; no stack trace |
| Partial | Shows which rows failed and which succeeded; no silent partial save |
| Permission denied | Explains the boundary without leaking data; offers request-access path if applicable |
| Offline/session expired | Clear message; preserve unsaved work where possible |
| Success | Confirms what changed and what happens next (e.g. “run locked; exports available”) |
| Long content | Pagination/virtualization; no truncated financial values |
| Locked/immutable | Explains why editing is disabled and how to correct |

## 8. Accessibility — WCAG 2.2 AA protocol

### 8.1 Required checks

- Full keyboard navigation (Tab/Shift+Tab/Enter/Space/Escape) with visible focus.
- Screen-reader pass on login, employee form, attendance import, payroll review, approval, payslip print (NVDA or equivalent).
- 200% browser zoom without loss of content/function.
- 320 CSS px reflow without two-dimensional scrolling for content.
- Mixed Persian/English/account-number content reads correctly.
- National-ID and Jalali date validation errors are announced.
- A4 payslip print remains legible.
- Target size ≥24×24 CSS px (WCAG 2.2 AA).
- Contrast ≥4.5:1 normal text, ≥3:1 large text/UI.
- No keyboard trap; modals restore focus.
- `prefers-reduced-motion` respected.
- Status not conveyed by color alone.
- Accessible names for icon-only buttons.
- Table headers associated with cells; captions where useful.

### 8.2 Test evidence

Record browser, OS, screen reader, viewport, and result. Automated checks are supplementary, not proof. The report requires a pre-pilot manual accessibility pass.

## 9. Print (A4 payslips)

- A4 portrait; company header, period, employee identity (masked where appropriate), earnings, deductions, employer contributions, net, rule explanations, footer.
- Use `@media print`; hide navigation/actions; avoid page breaks inside an employee's totals.
- Batch print for 250 employees must not break layout; test with long names and large amounts.
- Black-and-white legibility; color is optional.
- No interactive controls in print output.
- Never print full national ID/bank account unless legally required; mask by default.

## 10. Motion

- Use motion for feedback: async progress, disclosure, focus transitions, success confirmation.
- Durations 120–240 ms; standard easing; no parallax, no animated tables, no motion that hides errors.
- Respect `prefers-reduced-motion: reduce`; provide instant state changes.
- No animation may block input or delay approval.

## 11. Content and microcopy

- Use plain Persian; explain terms such as «حق بیمه سهم کارفرما» in context.
- Buttons use verbs: «محاسبه حقوق»، «ثبت تأیید»، «دریافت فایل بیمه».
- Warnings state the consequence and the fix.
- Never promise “zero errors” or “guaranteed acceptance”.
- Never show raw exception text, SQL, file paths, or PII.
- Use consistent date/amount formats across screens and exports.

## 12. Screen inventory (MVP)

1. Login/logout/password reset.
2. Dashboard (period status, deadlines, preflight).
3. First-run company setup and rule-basis confirmation.
4. Company/branch/department/position settings.
5. Employee list and file (personal, contract, allowances, salary changes, documents, dependents).
6. Attendance import wizard (upload → map → preview → row errors → commit).
7. Attendance correction with reason.
8. Pay periods and holidays.
9. Payroll run workspace (preflight → calculate → review → approve → lock).
10. Payslip list and A4 print.
11. Insurance list/preflight/export.
12. Tax report.
13. Reports/reconciliation extracts.
14. Rule packs and change comparison.
15. Users/roles/permissions.
16. Audit log.
17. Notifications/deadline calendar.
18. Backup/restore operations (restricted).

## 13. UI definition of done

- RTL verified on the actual page, not only in CSS.
- Keyboard and screen-reader paths verified for the changed flow.
- All states defined and reachable.
- No color-only status.
- Error copy is Persian and actionable.
- Print affected? Verify A4.
- Contrast and target size checked.
- No PII in UI logs or error pages.
- Screenshots/evidence recorded in the task/handoff.
