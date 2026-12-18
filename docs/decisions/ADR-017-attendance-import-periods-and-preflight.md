# ADR-017 — Attendance CSV import, Jalali periods, correction queue and preflight

- **Date:** 2026-12-14
- **Status:** Implemented for the non-production prototype (P2-04 slice; F04/F05/F06/F07 partial); MySQL 8.4 acceptance run **blocked, not claimed**. **Later extended by ADR-018 (P2-04a)**, which added period close/reopen, batch void, accepted-day correction, overnight shifts, day pagination and write throttling; the gaps listed below reflect the P2-04 state at the time.
- **Supersedes:** nothing
- **Extends:** ADR-004 (effective-dated rules and immutability), ADR-006 (security/tenancy/audit), ADR-012 (prototype slice), ADR-015 (effective-dated pay), ADR-016 (identity hardening)
- **Related:** [`docs/REQUIREMENTS.md`](../REQUIREMENTS.md) F04–F07, [`docs/archive/plans/IMPLEMENTATION_PLAN.md`](../archive/plans/IMPLEMENTATION_PLAN.md) P2-04, [`docs/validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md), ADR-018

## 1. Context

The approved non-production prototype needed a Time slice before any rule-pack or calculation work:

- create a Jalali pay period with the correct Gregorian boundaries (F07);
- import a small daily attendance CSV with row-level errors, duplicate-file protection and no silently stored bad rows (F04);
- aggregate accepted punches into attendance days and keep unmatched punches visible in a correction queue (F05);
- resolve pending punches with a mandatory reason and append-only audit (F06);
- show a read-only attendance preflight that blocks on data problems before any future calculation (P2-04).

Hard constraints from the report and repository rules:

- Money is integer Rial; no payroll or legal value exists in this slice.
- Dates are stored in canonical Gregorian form; Jalali is used for labels and input.
- Every operational query and route is company-scoped; audit payloads are allowlisted.
- Approved payroll/statutory data must be immutable; the prototype has no payroll runs yet.
- Demo data must remain synthetic and clearly labelled.
- MySQL 8.4 is not available on the local Alpine VM; MariaDB 11.8.10 results are explicitly non-parity.

## 2. Decisions

### 2.1 Jalali period creation and boundaries

- A pay period is unique per `(company_id, year_jalali, month_jalali)` and stores both Jalali labels and Gregorian `start_date`/`end_date`.
- `Jalali::monthBounds()` derives the month length from Verta; no 29/30/31-day or leap-year rule is hard-coded. The controller stores the derived boundaries inside the create transaction and audits `attendance.period_created`.
- The period status column supports `open`/`closed`, and imports/resolutions check `isOpen()`. **There is no period-close UI in this slice.**
- Period creation is restricted to users with `attendance.manage` (`owner`, `hr`); viewing is `attendance.view` (`owner`, `hr`, `accountant`).

### 2.2 Strict CSV contract

- Accepted columns are exactly `employee_no,work_date,check_in,check_out` (order-independent header lookup, duplicate header names rejected, missing required columns rejected). UTF-8 only; BOM tolerated.
- Limits: 2 MB and 5,000 data rows per file. Files are parsed in memory from the uploaded file; raw bytes are **not** stored.
- `work_date` must be a valid Jalali date (`YYYY/MM/DD`, Persian or Latin digits accepted); Gregorian input is rejected. The date must lie inside the period's Gregorian range.
- Times are `HH:MM` (24-hour, Persian/Latin digits accepted). `check_out` may be blank (incomplete day), but if present it must be after `check_in`. Overnight shifts crossing midnight are therefore not representable in this slice.
- A malformed row is never stored; its line number, `employee_no` (when present) and Persian message go into `attendance_batches.errors_json`. Row processing is all-or-nothing per row: if either punch duplicates an existing punch, neither is stored.
- A row with a valid structure but an unknown `employee_no` is stored as **pending** punches (one per in/out punch), not dropped. The raw identifier is retained for the correction queue.
- Duplicate uploads: the SHA-256 of the exact uploaded bytes is unique per company across all periods. Re-uploading identical bytes is rejected before creating a batch. Separately, punch identity is checked against existing `source_hash` values and against an accepted punch's semantic identity (`employee_id` + UTC instant + direction); this catches a corrected row that matches a pending punch previously assigned to an employee.
- Passwords/credentials are never present in attendance files; no legal or payroll computation is performed during import.

### 2.3 Punch time model

- `work_date` remains the company-local Gregorian workday and is authoritative for attendance day grouping and period range checks.
- `punch_at` is stored as a canonical **UTC** datetime, derived from the company's `timezone` (default `Asia/Tehran`) and the local wall-clock input time. Display converts back to the company timezone before formatting.
- This follows the report's storage rule (canonical dates/timestamps, Jalali presentation) and avoids ambiguous local datetimes in storage.
- Uniqueness: `UNIQUE(company_id, source_hash)` on raw punch hashes and `UNIQUE(employee_id, punch_at, direction)` for accepted punches.

### 2.4 Derived attendance days

- `attendance_days` is a derived aggregate per `(employee_id, work_date)`, rebuilt transactionally for every affected day after an import or a pending-punch resolution.
- `first_in_at` is the first accepted `in` punch; `last_out_at` is the last accepted `out` punch. A day is `complete` only when both exist and the last out is after the first in; otherwise it is `incomplete`.
- If no accepted punches remain for a day, the aggregate row is deleted (the punches and audit history remain).
- No worked/overtime/night/leave minutes are computed; those require an approved rule/calendar layer and are explicitly out of scope.

### 2.5 Correction queue and audit

- Pending punches can be **assigned** to an active or existing same-company employee or **excluded**. Both actions require a non-empty reason, are refused after the period is closed, and reject re-resolving an already-resolved row.
- Resolving to an employee performs a duplicate check for the same employee/instant/direction, then rebuilds the affected day(s).
- `attendance.punch_resolved` stores before/after status and employee, the reason and the actor. `attendance.imported` stores batch counters and filename. Both use the existing append-only allowlisted audit log.
- There is no delete route/policy for pay periods, import batches, or punches.
- Known limitation: a batch cannot be voided or superseded; a later corrected file imports as a new batch while the failed batch stays visible and audited.

### 2.6 Preflight semantics (attendance completeness only)

`AttendancePreflight::evaluate()` is read-only and returns `status` (`blocked`/`warning`/`ready`), `can_proceed`, issues with stable codes, and counts.

- **Blocking** (`can_proceed = false`):
  - `import_rows_rejected`: the **latest** batch for the period has rejected rows;
  - `pending_punches`: any pending punch in the period date range for the company;
  - `no_attendance`: no attendance day exists in the period range.
- **Warning**:
  - `incomplete_days`: any day lacks a complete in/out pair;
  - `employees_without_days`: active employees hired on/before period end have no attendance day.
- Historical rejected batches remain in the audit trail but do not block once a later batch supersedes them; this is a deliberate prototype trade-off and is listed as a known limitation.
- Preflight explicitly does **not** validate legal/payroll correctness, holidays, working days, leave, overtime, or rules. The UI labels it as attendance completeness only.

### 2.7 Authorization matrix

- `owner`: `attendance.view` + `attendance.manage` (view, create period, import, resolve, template).
- `hr`: `attendance.view` + `attendance.manage`.
- `accountant`: `attendance.view` only (read-only index/show; no create/import/resolve forms).
- Policies additionally compare `user->company_id` with the record's company; cross-tenant records are not reachable.
- The CSV template download requires `viewAny` (attendance view).

### 2.8 Synthetic demo data

- `DemoDataSeeder` seeds one synthetic `1405/08` period, 40 attendance days and 80 punches for four active demo employees through the real import service (no bypass of parsing/aggregation/audit). Suspended/terminated demo employees are not included. The batch is labelled synthetic.

## 3. Alternatives considered

| Alternative | Why rejected |
|---|---|
| Implement Excel/XLSX mapping with PhpSpreadsheet now | CSV-only covers the prototype and tests; Excel column mapping/preview remains F04 scope for later. PhpSpreadsheet is already a planned dependency but not needed yet. |
| Device/direct integration | V2 (F20); out of MVP and would bypass the review/correction path. |
| Store `punch_at` as local wall-clock naive datetime | Contradicts the report's UTC storage convention; makes multi-timezone/company data ambiguous. UTC storage with timezone-aware conversion is safer and tested. |
| Auto-create employees on unknown `employee_no` | Would silently invent master data and bypass F02 identity/duplicate rules. Pending queue keeps the row visible for a human decision. |
| Delete malformed or unmatched rows | Loses evidence and makes duplicates/omissions impossible to audit. Errors are summarized; unmatched rows are stored pending. |
| Allow re-uploading identical files and rely on row dedupe | Confusing UX and duplicate batches; file-byte hash rejection is explicit and simpler. Row-level semantic dedupe still covers corrected files. |
| Block preflight on rejected rows from **all** historical batches | Would require a batch-void/supersede workflow that does not exist yet; latest-batch semantics lets a corrected file clear the blocker while preserving history. |
| Compute worked minutes/overtime/leave now | Requires approved calendar/rule decisions (G4) and would create a false sense of payroll correctness; deferred. |
| Hard-code 30/31-day month lengths | Leap years and calendar edge cases belong to the tested calendar library (`Verta`). |

## 4. Consequences

### Positive

- End-to-end attendance flow from Jalali period creation to CSV import, pending resolution, day aggregation, audit and preflight.
- Bad rows are rejected with line-level Persian errors; unmatched rows are preserved for human correction.
- File and punch duplicate protection is deterministic; canonical UTC storage plus local workday grouping is reproducible.
- Tenant scoping, policies and append-only audit are covered by tests; accountant remains read-only.
- Synthetic demo data exercises the same code path as real imports, and the 250-row acceptance case is tested.

### Trade-offs and limitations

- **No period close UI**: `closed` status is enforced if set, but no screen/action changes status.
- **No batch void/supersede**: failed batches stay in the audit trail; only the latest batch's rejected rows block preflight.
- **No leave entries** (F05 partial): `leave_types`/`leave_entries` remain design-only; basic leave flows into payroll later.
- **No holidays/working-day calendar** (F07 partial): period length is correct, but official holidays, workweek and working-day counts are not modeled.
- **No manual correction of accepted days**: only pending punches can be resolved; there is no edit/correct endpoint for an accepted punch or day yet.
- **No overnight shifts**: `check_out <= check_in` is rejected.
- **No bulk resolution or batch-level actions**: pending punches are resolved one at a time.
- **Display cap**: the period show page displays at most 120 attendance days (ordered newest first); no day pagination yet.
- **No Excel/column mapping/preview**: F04's Excel/preview/formula-injection acceptance items remain future work; the import is CSV-only, stores no raw file, and shows no preview/export, so there is currently no preview/export formula-injection surface to escape.
- **Preflight is not payroll preflight**: it never validates legal rules, insurance/tax, leave, or calculation; it cannot gate a payroll run yet because no payroll run exists.
- **No payroll-lock integration**: F06's “blocked after payroll run locked” cannot be exercised until payroll runs exist; period `open` status is checked instead.
- **Prototype-only**: no MySQL 8.4 evidence, no production data, no legal values; G1–G6 remain open.

## 5. Migration and operational impact

- Migration `2026_12_14_000500_create_time_tables.php` adds four tables: `pay_periods`, `attendance_import_batches`, `attendance_punches`, `attendance_days`. Existing tables are unchanged.
- The MariaDB index name `attendance_batches_period_created_index` is explicit because generated index names exceeded MySQL/MariaDB's 64-character identifier limit in this schema.
- Permissions `attendance.view`/`attendance.manage` are added by `RolesAndPermissionsSeeder`; running the seeder updates role grants idempotently.
- No new Composer package was added; `Verta` was already installed for F03/date helpers.
- Seeded local demo data uses only synthetic employees/times; the local database must not be treated as production data.

## 6. Evidence

- `tests/Feature/AttendanceTest.php`: 13 feature tests covering period creation/uniqueness, Esfand/leap month length, clean import + aggregation, bad rows + pending queue, duplicate file hash, assign/exclude resolution with audit, corrected-row dedupe after pending assignment, accountant read-only access, tenant isolation, preflight states, 250-row import accounting, template/invalid headers.
- Full suite: **89 tests / 498 assertions** on in-memory SQLite; the same suite passed on a separate MariaDB 11.8.10 test database (28 tables), explicitly **non-parity, not MySQL 8.4**.
- Pint passed; `sh scripts/verify` passed; local `kabin_payroll` migrated and seeded (one period, 40 days, 80 punches, one batch).
- Chromium 158 browser verification on `/attendance` and period show at 390/768/1024/1440 px: 0 horizontal overflow, 0 console errors; accountant read-only UI confirmed (no import/resolve/create forms, template link present).
- Details: [`docs/validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md).

## 7. Revisit conditions

Revisit this ADR when:

- payroll runs/locks exist (F06 lock enforcement and correction versioning);
- a period-close or batch-void/supersede workflow is designed;
- leave entries/holidays/workweek are implemented (F05/F07);
- Excel import with column mapping/preview is implemented (F04), including formula-injection neutralization;
- an authorized rules package exists and preflight expands to payroll preflight;
- MySQL 8.4 becomes available for parity verification.
