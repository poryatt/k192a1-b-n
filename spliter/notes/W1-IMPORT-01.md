# W1-IMPORT-01 — CSV mapping, preview and commit

- **Lane:** L1
- **Branch:** `lane/W1-IMPORT-01`
- **Commit:** `bc17b16` (merged in `9051e6b`)
- **Status:** merged
- **Started / finished:** 2026-12-15 / 2026-12-15

## What changed

- Migration `2026_12_15_000730_create_attendance_import_previews_table.php`
  adds `attendance_import_previews`:
  - `company_id`, `pay_period_id`, `user_id` (FK restrict), `original_name`,
    `stored_path`, `file_hash`, `headers_json`, `mapping_json`,
    `sample_rows_json`, `row_errors_json`, `total_rows`, `error_count`,
    `expires_at`, timestamps;
  - indexes `(company_id, expires_at)` and `(company_id, pay_period_id)`.
- `App\Models\AttendanceImportPreview` uses `BelongsToCompany` (tenant scope),
  JSON/array and datetime casts, integer counts, relations to period and user,
  and `isExpired()`.
- `App\Services\Time\AttendancePreviewService`:
  - rejects foreign/closed periods in Persian (`pay_period_id`/`file`);
  - rejects files over 2 MB before parsing and parses only UTF-8 CSV (BOM
    stripped; header must have at least 4 non-empty unique names; more than
    5,000 data rows rejected with a Persian `file` error); never evaluates
    formulas;
  - suggests alias mapping (`کد کارمندی,تاریخ کارکرد,ساعت ورود,ساعت خروج` and
    common English aliases) to `employee_no`, `work_date`, `check_in`,
    `check_out`; unmatched headers map to `null`;
  - preview row validation flags invalid Jalali dates, dates outside the period,
    invalid times, equal check-in/check-out and duplicate punch rows with
    data-row line numbers (header is line 1); unknown employees are **not**
    preview errors because they become pending rows at commit;
  - stores the original upload on the private `local` disk at
    `import-previews/<random>.csv` (never `public`), stores at most 50 sample
    rows as `['cells' => [...]]`, sanitizes the display filename, creates the
    preview and append-only `attendance.import_previewed` audit in one
    transaction, and deletes the file if persistence fails;
  - commit validates a complete, unique, in-range mapping with Persian errors
    keyed on `mapping.<field>`, locks the preview and period, rebuilds a
    canonical CSV from the stored file, delegates to the existing
    `AttendanceImportService::importContents()` inside one transaction (so
    validation, duplicate protection, pending unknown employees, day rebuild
    and `attendance.imported` audit are reused), deletes the preview in the
    transaction and the stored file only after commit succeeds;
  - 24-hour expiry; expired previews and files are deleted on access.
- `ImportPreviewController` + `routes/modules/attendance.php`:
  - `GET /attendance/import` (`attendance.import.create`) — form lists only the
    current company's `open` periods; `attendance.manage` required;
  - `POST /attendance/import/preview` (`attendance.import.preview.store`) —
    validates period ownership and CSV extension/size/MIME, inline
    `throttle:10,1`;
  - `GET /attendance/import/preview/{preview}`
    (`attendance.import.preview.show`) — tenant scoped, viewable with
    `attendance.view` (accountant read-only), expired previews return 410 with
    `مهلت این پیش‌نمایش به پایان رسیده است.` and delete preview + file;
  - `POST /attendance/import/preview/{preview}/commit`
    (`attendance.import.preview.commit`) — `attendance.manage`, inline
    `throttle:10,1`, expired returns 410, closed period keeps preview and file,
    duplicate commit after deletion is 404, redirects to
    `attendance.periods.show` with status (and warning when pending/rejected).
  - Existing direct import route `attendance.periods.import` remains unchanged.
- `StoreAttendanceImportPreviewRequest` and
  `CommitAttendanceImportPreviewRequest` enforce server-side authorization,
  tenant-scoped period existence, size `max:2048`, CSV/TXT extension/MIME and
  Persian messages.
- `AttendanceImportPreviewPolicy` (auto-discovered): `attendance.view` for
  view/viewAny, `attendance.manage` for create/commit, company equality for
  persisted previews, no delete path.
- Persian RTL Blade views under `resources/views/attendance/import/`:
  - `create.blade.php`: open-period select, CSV file input, limits and errors;
  - `show.blade.php`: detected headers, mapping selects for all four fields,
    sample table (≤50 rows), counts with Persian digits, row errors (line
    numbers and Persian messages), commit button (`تأیید و ثبت کارکرد`) only
    when the viewer has `attendance.manage`;
  - `expired.blade.php`: 410 expiry state with Persian message and navigation.
- Audit map `resources/views/partials/audit-map/attendance.php` adds
  `attendance.import_previewed` and `AttendanceImportPreview` labels only
  (sensitive-key list and loader untouched).

## RED evidence

Command:

```sh
php artisan test tests/Feature/AttendancePreviewTest.php --compact
```

Result (before migration, model, service, controller, requests and routes):
0 passed — feature failures/errors because `/attendance/import` routes were
missing (404) and `App\Models\AttendanceImportPreview` did not exist.

Additional duplicate-row validation added after initial GREEN was confirmed
separately:

```sh
php artisan test tests/Feature/AttendancePreviewTest.php --compact \
  --filter=test_preview_flags_duplicate_rows_but_not_unknown_employees
```

Result: failed — `Failed asserting that 0 is identical to 2.` (duplicate rows
were not counted as preview errors before implementing row-signature checks).

## GREEN evidence

Commands:

```sh
php artisan test tests/Feature/AttendancePreviewTest.php --compact
php artisan test --compact
vendor/bin/pint --test
sh scripts/verify
```

Results:

- `AttendancePreviewTest`: **15 tests / 175 assertions passed**.
- Full suite: **164 tests / 1,174 assertions passed** (SQLite `:memory:`).
- `vendor/bin/pint --test`: **passed**.
- `sh scripts/verify`: **passed** (164 tests / 1,174 assertions, Pint, Composer
  audit — no security advisories; Packagist TLS warning fell back to cache).

## Other checks

- MariaDB 11.8.10 (`kabin_payroll_test`, single-writer lock
  `storage/framework/locks/mariadb-test.lock` held and removed):
  - `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan migrate:fresh --seed --force`
    applied all 19 migrations including
    `2026_12_15_000730_create_attendance_import_previews_table`.
  - `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test --compact`
    **164 tests / 1,174 assertions passed**.
  - Engine reported by `SELECT VERSION()`: `11.8.10-MariaDB`. This is
    **non-parity with MySQL 8.4** and not MySQL 8.4 evidence.
- Browser (Chromium CDP smoke, dedicated `kabin_ui_check` MariaDB database,
  `php artisan serve` on port 8081, shared browser lock held by harness and
  removed):
  - `node scripts/qa/smoke.mjs --base=http://127.0.0.1:8081 --login=owner@kabin.test --password='Demo!1405' --path=/attendance/import --expect='پیش‌نمایش ورود کارکرد' --expect='فایل CSV کارکرد'`
  - Result: **SMOKE PASS**, exit 0, 5/5 assertions, 10,024 ms, run
    `20261215T070816Z-125944`, screenshot + summary under ignored
    `storage/qa/`. Only the upload form page was smoke-checked; upload, show
    and expired views are rendered and asserted in feature tests.

## Docs deltas

- `docs/database/DATABASE_SCHEMA.md`: add `attendance_import_previews` table
  columns, FKs, indexes and retention/expiry semantics.
- `docs/api/API_REFERENCE.md`: add `GET /attendance/import`,
  `POST /attendance/import/preview`,
  `GET /attendance/import/preview/{preview}`,
  `POST /attendance/import/preview/{preview}/commit`, inline `throttle:10,1`
  on POSTs, `attendance.view`/`attendance.manage` authorization and 410/404
  behavior.
- `docs/REQUIREMENTS.md` F04: CSV preview → mapping → transactional commit is
  implemented with the existing import service; XLSX remains out of scope
  pending W1-ENV-01 / W1-IMPORT-02.
- ADR needed: no — task-card flow and storage rules were followed; no legal,
  tax, insurance or labor value added.

## Risks / limitations

- XLSX import is not supported; it remains blocked on `W1-ENV-01` (owner
  approval of `ext-zip` + PhpSpreadsheet) and `W1-IMPORT-02`.
- Preview files are raw CSV on private local storage for up to 24 hours;
  cleanup happens on access (no scheduled purge job in this task).
- Preview duplicate-row detection is a row-signature check within the uploaded
  file (employee, date, time, direction), matching the direct importer's
  duplicate signature semantics; unknown employees are intentionally not
  preview errors.
- Browser smoke covers only the form page; interactive upload/commit and
  accountant read-only rendering are covered by feature tests, not E2E.
- All validation gates G1–G6 remain open; W1 is synthetic/configuration
  mechanism only and this note makes no production-readiness or G4 claim.

## Not done

- XLSX support (`W1-ENV-01` / `W1-IMPORT-02`).
- Scheduled background purge of expired previews/files (expiry is enforced and
  cleaned on show/commit).
- Multi-file/batch preview history UI (committed and expired previews are
  deleted per task card).
- Any payroll, insurance or tax calculation.
