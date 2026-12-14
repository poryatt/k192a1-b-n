# P2-04a Attendance Administration Evidence — SQLite, MariaDB non-parity, browser

- **Date:** 2026-12-14
- **Task:** P2-04a attendance administration hardening (F04/F05/F06/F07 partial) — close/reopen, batch void, accepted-day correction, overnight shifts, day pagination, write throttling
- **Result:** **Application slice verified on in-memory SQLite, on MariaDB 11.8.10, and in Chromium 158.** MySQL 8.4 is **not installed** and was **not run**. MariaDB is explicitly **non-parity** evidence and does not close P2-02b or any production-readiness claim.
- **Related:** ADR-018, ADR-017, [`P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md), [`../handoff/CURRENT_STATE.md`](../handoff/CURRENT_STATE.md)

---

## 1. Scope exercised

| Area | Covered |
|---|---|
| Period close | `POST /attendance/periods/{period}/close`; manage/company policy; open period only; preflight `can_proceed` guard inside a row-locked transaction; `attendance.period_closed` audit |
| Period reopen | `POST /attendance/periods/{period}/reopen`; manage/company policy; closed period only; mandatory 5–200 character reason; `attendance.period_reopened` audit |
| Closed-period enforcement | Import, pending-punch resolve, batch void and day correction refused while closed; viewing and preflight remain available |
| Batch void | `POST /attendance/batches/{batch}/void`; mandatory reason; open period; one-time only; `voided_at`/`voided_by`/`void_reason`; no delete; audit `attendance.batch_voided` |
| Void effects | Batch excluded from latest-active rejected blocker, pending queue/count, preflight batch count and derived-day rebuild; affected days rebuilt from remaining active batches; day deleted only when no active punches and no correction |
| Pending safety | Pending punches in a voided batch remain historical but cannot be resolved and do not block preflight |
| Accepted-day correction | `POST /attendance/periods/{period}/days/{day}/correct`; mandatory reason; open period; day must belong to period; append-only `attendance_day_corrections`; `attendance.days` points at latest correction; audit `attendance.day_corrected` |
| Correction durability | Corrected first-in/last-out survive later imports; imports update only punch count; corrected day survives batch void with punch count `0` |
| Overnight shifts | `check_out < check_in` stored as next local day's UTC instant with the shift's `work_date`; equal times rejected; overnight day aggregates as `complete` |
| Pagination | Attendance days paginated at 50 with stable total and query string; 60-day test covers page 1 (50) and page 2 (10) |
| Throttling | Per-user named limiters: import 10/min, resolve 30/min, admin writes 20/min; 429 Persian page; import, resolve and admin behaviours tested |
| Authorization/tenancy | Owner/HR manage; accountant read-only; cross-company close/reopen/void/correct routes return 404; policies compare `company_id` |
| UI | Management card, close/reopen forms, void disclosures/reasons, corrected-day badges/reasons, day correction disclosures, pagination and `(روز بعد)` marker for overnight out |

Not covered: payroll calculation, payroll lock/preflight, legal/tax/insurance rules, leave, holidays/workweek, overtime/night-pay, Excel import, export, bulk resolution, correction reversal, batch restore/supersede, MySQL 8.4.

## 2. Automated tests

`tests/Feature/AttendanceAdministrationTest.php` contains **17 tests / 176 assertions**:

1. close blocked by pending punches, succeeds after exclusion, audit written;
2. closed period blocks import and correction; reopen requires a reason; reopen audit written;
3. accountant cannot close/reopen/void/correct;
4. void requires a reason, hides punches/days, audits, refuses repeat and resolve-in-voided;
5. voiding the latest rejected batch clears its blocker and allows a clean import/close;
6. void refused after close;
7. day correction append-only, audited, repeated corrections keep history;
8. day correction survives a later import with updated punch count;
9. day correction validates equal times, reason length and closed period;
10. overnight import places the out punch on the next local day;
11. attendance days paginate with stable total (60 days → 50 + 10);
12. import route throttles after 10 requests/minute;
13. resolve route throttles after 30 requests/minute;
14. admin write routes throttle after 20 requests/minute;
15. voiding one batch rebuilds the day from another active batch;
16. corrected day survives voiding its source batch;
17. administration routes are tenant-scoped.

Existing `tests/Feature/AttendanceTest.php` (13 tests / 108 assertions) remained green, including the 250-row import, duplicate protection and accountant read-only view.

Full suite:

```sh
cd /home/project
php artisan test
# {"tool":"phpunit","result":"passed","tests":106,"passed":106,"assertions":674,"duration_ms":21719}
```

```sh
cd /home/project
DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test
# {"tool":"phpunit","result":"passed","tests":106,"passed":106,"assertions":674,"duration_ms":32894}
```

## 3. MariaDB schema observations (non-parity)

After the MariaDB test run, `kabin_payroll_test` contained **29 base tables** (28 before this slice + `attendance_day_corrections`).

Columns added to `attendance_import_batches`:

| Column | Type | Null |
|---|---|---|
| `voided_at` | `timestamp` | YES |
| `voided_by` | `bigint(20) unsigned` | YES |
| `void_reason` | `varchar(200)` | YES |

Indexes observed:

- `attendance_import_batches`:
  - `attendance_batches_period_voided_index (company_id, pay_period_id, voided_at)`
  - `attendance_import_batches_voided_by_foreign (voided_by)`
- `attendance_day_corrections`:
  - `PRIMARY (id)`
  - `attendance_corrections_employee_date_index (company_id, employee_id, work_date, created_at)`
  - foreign-key indexes on `employee_id` and `corrected_by?`
- `attendance_days`:
  - `attendance_days_attendance_day_correction_id_foreign (attendance_day_correction_id)`

This is MariaDB 11.8.10, **not** MySQL 8.4.

## 4. Static checks and verification script

```sh
cd /home/project
vendor/bin/pint --test
# {"tool":"pint","result":"passed"}

sh scripts/verify
# tests: 106 passed / 674 assertions
# pint: passed
# composer audit: No security vulnerability advisories found.
# verify: all local checks passed
```

## 5. Browser verification (Chromium 158)

Temporary CDP/Playwright-core harness against local Apache + MariaDB and the synthetic `1405/08` period (`/attendance/periods/1`).

HR role:

- open period at 390/768/1024/1440 px: management card, enabled close form (preflight ready), one batch void disclosure, 40 day-correction disclosures; `scrollWidth == clientWidth` and no overflowing elements at every width;
- close through the rendered form: HTTP 200, page shows `دورهٔ بسته`, reopen form present, import/void/day-correction controls absent;
- reopen with a reason through the rendered form: HTTP 200, page shows `دورهٔ باز`, close/import/void/correction controls restored;
- screenshots saved temporarily under `/tmp/opencode/attendance-admin-*.png` (not repository assets).

Accountant role:

- open period: no management card, close/reopen form, import form, void disclosure or day-correction form; template link remains;
- 0 console errors across the pass.

The local demo period was left **open** after verification. The temporary close/reopen produced normal append-only audit entries; no attendance values were voided or corrected in the local demo database.

Pagination with 60 rows is covered by the feature test rather than the 40-row demo period; the pagination component is the same shared partial used by other verified lists.

## 6. Explicit non-claims

- MariaDB 11.8.10 is **not** MySQL 8.4 parity; P2-02b remains blocked.
- No payroll calculation, legal/tax/insurance rule, leave/holiday/workweek/overtime logic, payroll run or payroll lock exists.
- Preflight validates attendance completeness only; it is not payroll preflight.
- Batch void is not deletion and does not allow re-uploading identical bytes/punches; a replacement export must differ.
- No production data is involved; all demo data remains synthetic.
- All G1–G6 validation gates remain open.
