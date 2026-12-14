# P2-04 Attendance Evidence — SQLite and MariaDB non-parity, MySQL 8.4 blocked

- **Date:** 2026-12-14
- **Task:** P2-04 attendance slice (F04/F05/F06/F07 partial) — Jalali periods, CSV import, correction queue, preflight
- **Result:** **Application slice verified on in-memory SQLite and on a separate MariaDB 11.8.10 test database.** MySQL 8.4 is **not installed** on this host and was **not run**; MariaDB is explicitly **non-parity** evidence and does not close the P2-02b MySQL 8.4 acceptance item or any production-readiness claim.
- **Related:** ADR-017, [`P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](P2-02B_DATABASE_EVIDENCE_2026-12-14.md), [`../handoff/CURRENT_STATE.md`](../handoff/CURRENT_STATE.md)

---

## 1. Scope exercised

| Area | Covered |
|---|---|
| Jalali periods | `Jalali::monthBounds()` month lengths (including Esfand in a leap year); unique `(company_id, year_jalali, month_jalali)`; Gregorian start/end stored; audit `attendance.period_created` |
| CSV import | Strict headers, UTF-8/BOM, 2 MB/5,000-row limits, Jalali dates, Persian/Latin digits, per-row errors, all-or-nothing row insert, 250-row acceptance case, template download |
| Duplicate protection | Exact file SHA-256 unique per company across periods; punch `source_hash` and semantic identity (`employee_id` + UTC instant + direction); corrected-row-after-pending-assignment test |
| Pending queue | Unknown employee rows stored as pending punches (not dropped), raw identifier retained; assign/exclude with mandatory reason; duplicate assignment blocked; audit `attendance.punch_resolved` |
| Daily aggregation | Derived `attendance_days`, `complete`/`incomplete`, first in/last out, rebuild on import/resolve, delete aggregate when no accepted punches remain |
| Time model | Local Gregorian `work_date` + canonical UTC `punch_at`; display converts to company timezone (`Asia/Tehran`) |
| Preflight | Blocking: latest-batch rejected rows, pending punches, no attendance; warnings: incomplete days, active employees without days; status/can_proceed/issues/counts |
| Authorization/tenancy | Owner/HR `attendance.view`+`attendance.manage`; accountant `attendance.view` only; cross-company IDs not reachable; no delete paths |
| UI | Persian RTL period list/create and period show with preflight, import form, correction queue, batches and daily table |

Not covered (explicitly out of this slice): payroll calculation, legal/tax/insurance rules, leave entries, holidays/workweek, period close UI, batch void/supersede, manual accepted-day correction, Excel/column mapping/preview, overnight shifts, MySQL 8.4.

## 2. Automated tests

`tests/Feature/AttendanceTest.php` contains **13 tests / 108 assertions**:

1. owner can create a Jalali period and duplicate periods are blocked;
2. month length is derived from the Jalali calendar including Esfand;
3. HR can import a clean CSV and daily attendance is aggregated;
4. import rejects bad rows and keeps unmatched rows in the correction queue;
5. re-uploading an identical file is rejected without a second batch;
6. pending punch can be assigned with a reason and the change is audited;
7. pending punch can be excluded with a reason;
8. a corrected row does not duplicate a punch already assigned from the queue;
9. accountant can read attendance but cannot write;
10. attendance periods and punches are tenant scoped;
11. preflight is ready for complete attendance and warns for incomplete days;
12. a 250-row file imports with row-level accounting;
13. template and invalid header are handled.

Full suite results:

```sh
cd /home/project
php artisan test
# {"tool":"phpunit","result":"passed","tests":89,"passed":89,"assertions":498,"duration_ms":24038}
```

```sh
cd /home/project
DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test
# {"tool":"phpunit","result":"passed","tests":89,"passed":89,"assertions":498,"duration_ms":31799}
```

Test database state after the MariaDB run (queried via `information_schema`):

- server: `11.8.10-MariaDB` (`Alpine Linux`), charset `utf8mb4`, collation `utf8mb4_unicode_ci`;
- **28 tables** in `kabin_payroll_test`;
- `attendance_punches` indexes observed:
  - `PRIMARY (id)`
  - `attendance_punches_company_id_source_hash_unique (company_id, source_hash)`
  - `attendance_punch_employee_time_direction_unique (employee_id, punch_at, direction)`
  - `attendance_punches_company_id_work_date_employee_id_index (company_id, work_date, employee_id)`
  - `attendance_punches_company_id_status_index (company_id, status)`
  - `attendance_punches_attendance_import_batch_id_foreign (attendance_import_batch_id)`
  - `attendance_punches_resolved_by_foreign (resolved_by)`
- `attendance_import_batches` uses the explicit index name `attendance_batches_period_created_index` to stay within the 64-character identifier limit.

## 3. Local demo database and seed

Local `kabin_payroll` (MariaDB 11.8.10) was migrated with the time migration and seeded:

```sh
php artisan migrate --force
php artisan db:seed --force
```

Seeded attendance state for the synthetic period `1405/08` (آبان ۱۴۰۵):

- 1 pay period, 40 attendance days, 80 punches, 1 import batch;
- 4 active demo employees × 10 days; suspended/terminated demo employees are excluded;
- a stored `punch_at` of local `08:00` on `2026-10-23` was verified as `04:30` UTC and `08:00` `Asia/Tehran` (the calendar date rolls back to `2026-10-22` in UTC, while `work_date` stays the local workday `2026-10-23`).

## 4. Static checks and verification script

```sh
cd /home/project
vendor/bin/pint --test   # passed
sh scripts/verify        # passed (tests, Pint, composer audit, assets, typography, templates, dev-service syntax)
```

## 5. Browser verification (Chromium 158)

Temporary Playwright-core harness against the local Apache + MariaDB stack:

- pages: `/attendance` (period index) and the synthetic period show page;
- widths: 390 / 768 / 1024 / 1440 px — `scrollWidth == clientWidth`, 0 overflowing elements, 0 console errors;
- HR view: create-period form, import form, pending correction queue, batches and daily table present;
- accountant view: no import form, no resolve forms, no period-create form; template download link remains visible;
- screenshots saved in the temporary `/tmp/opencode/attendance-*.png` harness (not repository assets).

## 6. Explicit non-claims

- MariaDB 11.8.10 is **not** MySQL 8.4 parity; the 89-test MariaDB run does **not** close the blocked P2-02b MySQL 8.4 acceptance item.
- No payroll calculation, legal/tax/insurance rule, leave/holiday logic, or production implementation exists.
- Preflight validates attendance completeness only, not legal or payroll correctness.
- No real personal, salary, or bank data is involved; all demo data is synthetic.
- All G1–G6 validation gates remain open.
