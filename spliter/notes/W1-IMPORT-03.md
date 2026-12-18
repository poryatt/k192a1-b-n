# W1-IMPORT-03 — Attendance preview warnings and CSV-injection neutralization

- **Lane:** L1
- **Branch:** `lane/W1-IMPORT-03`
- **Commit:** `492afaa`
- **Status:** review
- **Started / finished:** 2026-12-15 / 2026-12-15

## Goal

Harden the existing CSV import preview (F04 follow-up after `W1-IMPORT-01`) so
a reviewer sees, before commit and without writing anything, (a) a warning when
the exact file hash was already imported by this company into a period,
(b) existing-punch duplicates that the commit will refuse, and (c) every
unmatched employee number across the whole file rather than only the sampled
50 rows. Also neutralize formula/CSV-injection prefixes in stored preview
headers and sample cells and render hostile markup escaped.

## What changed

- `app/Services/Time/AttendancePreviewService.php`
  - `createPreview()` now stores `headers_json` and `sample_rows_json` cells
    through `neutralizeFormula()`: values starting with `=`, `+`, `-` or `@`
    (after the existing CSV cell trimming) get a leading ASCII apostrophe.
    Parsing, mapping validation, row validation, `file_hash` and the raw
    stored CSV are unchanged; commit still rebuilds from the raw file.
  - New `analyzePreview(AttendanceImportPreview $preview): array` performs
    read-only checks on GET show and returns:
    - `duplicate_file_period`: label of the same-company period that already
      owns an `AttendanceImportBatch` with the same `file_hash` (other
      tenants' batches are ignored), or `null`;
    - `duplicate_rows`: data-row lines where either the source hash matches an
      existing `AttendancePunch` in this company (any status) or the semantic
      key `(employee_id, UTC punch_at, direction)` matches an existing accepted
      punch, mirroring `AttendanceImportService` overnight-shift and
      Persian/Latin-digit normalization rules; skipped when the row already
      has a preview error;
    - `unmatched_employees`: unique employee numbers from **all** rows in the
      stored CSV not found in this company's `Employee` records
      (case-insensitive after digit normalization).
  - All lookups use explicit `company_id` scoping with `withoutGlobalScopes()`;
    no rows, batches, punches, days, preview fields or audit records are
    written by `analyzePreview()`.
- `app/Http/Controllers/Attendance/ImportPreviewController.php`
  - `show()` calls `analyzePreview($preview)` and passes
    `duplicateFilePeriod`, `duplicateRows` and `unmatchedEmployees` to the
    view alongside the existing data. Existing authorization, expiry cleanup
    and 410 behavior are untouched.
- `resources/views/attendance/import/show.blade.php`
  - Adds a Persian warning alert for a duplicate company file naming the
    earlier period (`data-preview-warning="duplicate-file"`), a warning card
    for existing-punch duplicate rows with row numbers
    (`data-preview-check="existing-duplicates"`,
    `data-duplicate-row="<line>"`), and a warning card listing unmatched
    employee numbers (`data-preview-check="unmatched-employees"`,
    `data-unmatched-employee="<no>"`). All values continue to render through
    Blade escaping (`{{ }}`), including stored headers/cells/row messages.
- `tests/Feature/AttendancePreviewTest.php`
  - Four new tests cover: tenant-isolated duplicate-file warning; existing
    accepted punch warning with no writes; unmatched employee at row 53
    found via full-file scan beyond the 50-row sample with no writes; formula
    prefix neutralization and escaped `<script>` rendering.

No migration, route, policy, permission, model, factory, config or dependency
change.

## RED evidence

Command (after adding the four tests, before production edits):

```sh
php artisan test --compact tests/Feature/AttendancePreviewTest.php
```

Observed: 4 new tests failed for the intended missing behavior; the existing
15 preview tests remained green.

- `test_preview_warns_when_the_same_file_hash_was_already_imported_by_the_company`
  — `data-preview-warning="duplicate-file"` was not rendered for the
  same-company duplicate batch.
- `test_preview_warns_about_existing_accepted_punches_before_commit`
  — `ترددهای تکراری با ثبت‌های قبلی` / `data-duplicate-row="3"` was not
  rendered even though the uploaded row matched an existing accepted punch.
- `test_preview_lists_unmatched_employees_from_all_rows_without_saving_anything`
  — `کارمندهای شناسایی‌نشده` / `data-unmatched-employee="EMP-9999"` was not
  rendered because no full-file analysis existed.
- `test_preview_neutralizes_formula_and_csv_injection_payloads`
  — stored header was `=employee_no` instead of `'=employee_no` (and sample
  cells were stored raw).

## GREEN evidence

Commands:

```sh
php artisan test --compact tests/Feature/AttendancePreviewTest.php
php artisan test --compact
vendor/bin/pint --test
sh scripts/verify
```

Observed:

- `AttendancePreviewTest`: **19 tests / 223 assertions passed**.
- Full suite: **168 tests / 1,222 assertions passed** (SQLite `:memory:`).
- `vendor/bin/pint --test`: **passed** (after formatting
  `AttendancePreviewService.php`).
- `sh scripts/verify`: exited 1 at the final `composer audit` step — **27
  security advisories affecting 6 packages** (Symfony components etc.);
  environment/assets/typography/templates/helper checks, 168-test suite and
  Pint all passed before that step. `composer.json`/`composer.lock` were not
  changed in this task.

## Other checks

| Check | Command | Result |
|---|---|---|
| Style | `vendor/bin/pint --test` | pass |
| Full suite | `php artisan test --compact` | pass (168 / 1,222) |
| MariaDB | `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test` | not run |
| Browser | `node scripts/qa/smoke.mjs ...` | not run |
| Verify | `sh scripts/verify` | exit 1 only at `composer audit` (27 advisories / 6 packages) |

All tests ran on SQLite `:memory:`. No MySQL 8.4 or MariaDB parity claim is
made for this task.

## Authorization and tenancy

- Policy/permission added: none (reuses `AttendanceImportPreviewPolicy` and
  `attendance.view` / `attendance.manage` route checks).
- Cross-tenant test: duplicate-file test seeds another company's batch with the
  same hash, asserts no warning and no batch/punch writes; `analyzePreview()`
  scopes every query by the preview's `company_id`. Existing tenant-isolation
  tests in the file still pass.
- Unauthorized-role test: existing preview policy tests still pass; show
  requires `attendance.view` and commit remains `attendance.manage` only.

## Audit

- Keys added: none.
- Redaction checked: yes — no new logging; preview analysis reads only
  employee numbers, dates, times and batch metadata for the owning company.
  GET show remains read-only and writes no audit event.

## Docs deltas (for L5/L0)

- `docs/REQUIREMENTS.md` F04 → update the prototype status to reflect the
  merged CSV preview/mapping/commit flow plus this hardening: stored preview
  headers/cells neutralize formula prefixes; show warns about duplicate
  same-company file hash with period, existing accepted/source-hash punch
  duplicates, and unmatched employee numbers across the full file, read-only
  before commit. Keep XLSX/Excel support, actual exports and export-time
  neutralization open, plus the broader F05/F06 gaps.
- `docs/api/API_REFERENCE.md` → note on
  `GET /attendance/import/preview/{preview}` that the page displays read-only
  duplicate-file, duplicate-punch and unmatched-employee warnings (no schema
  or route change).
- `docs/UI_UX_GUIDELINES.md` → optional note: preview warning alert/cards use
  existing `alert--warning`/`status--warning` patterns with accessible heading
  IDs and row/employee markers.
- `docs/database/DATABASE_SCHEMA.md` → no schema change.
- ADR needed: no.

## Risks and limitations

- Neutralization only prefixes the stored preview display values
  (`headers_json`, `sample_rows_json`) when a trimmed value starts with
  `=`, `+`, `-` or `@`; the raw stored CSV stays byte-identical for commit,
  and Blade escaping still protects HTML output. No export path exists yet,
  so export-time neutralization remains open.
- Duplicate-punch warnings are advisory on show; commit remains authoritative
  and re-checks inside the import transaction. They mirror current importer
  rules (source hash in the company regardless of status, plus semantic
  accepted-punch match).
- Unmatched-employee analysis scans the full stored CSV on each show, bounded
  by the existing 2 MB / 5,000-row upload limits; it is read-only and does not
  persist warning state or audit entries.
- Preview expiry cleanup still happens on access; no scheduled purge job.

## Not done

- XLSX import (`W1-ENV-01` / `W1-IMPORT-02`) remains blocked.
- No export implementation or export-time formula neutralization.
- F05 imported-vs-manual distinction, leave-to-attendance/payroll coupling,
  and F06 payroll-lock / new-calculation-version behavior remain dependent on
  unmerged W2 payroll branches and open decisions.
- MariaDB full-suite rerun and updated browser smoke for the new warning
  sections were not run in this task.
- All G1–G6 validation gates remain open; this is a non-production prototype
  slice only.

## For the integrator

- Migration slot used: none.
- Shared production files touched: none (`spliter/STATUS.md` review row and
  this note only).
- Merge order notes: based on merged `9051e6b` (`W1-IMPORT-01`); independent
  of the W2 payroll branches. L0 should review, merge into `main`, and apply
  the docs deltas above.
