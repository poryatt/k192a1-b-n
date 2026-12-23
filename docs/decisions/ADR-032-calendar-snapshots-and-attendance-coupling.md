# ADR-032 — Calendar snapshots and attendance/leave coupling

- **Date:** 2026-12-23
- **Status:** Implemented for the non-production prototype
- **Supersedes:** nothing
- **Extends:** ADR-003 (database design), ADR-006 (security, tenancy, audit)
- **Related:** [`docs/plan/03_SLICES/S05-calendar-leave-attendance-coupling.md`](../plan/03_SLICES/S05-calendar-leave-attendance-coupling.md), [`docs/state/time-attendance.md`](../state/time-attendance.md)

## 1. Context

Attendance, leave, and payable-period working-day calculations previously read the live company workweek/holiday rows. A partial workweek silently defaulted missing weekdays to non-working, leave entries stored only a `working_days` count without the calendar that produced it, and imports accepted rows on non-working days, for inactive or out-of-employment-window employees, and on approved-leave dates. File deduplication used global unique hashes that also included voided batches, so voiding a batch permanently blocked re-importing its file; preview commits hashed the canonical CSV rather than the uploaded bytes; corrections were protected only by convention. There was no per-employee attendance/leave/totals read model and no cleanup of expired preview rows/files.

## 2. Decision

### 2.1 Strict company calendar and pure snapshot evaluation

`WorkingDayCalculator::calendar(Company)` requires all seven `WorkweekDay` rows (`0` = شنبه … `6` = جمعه) with at least one working day; otherwise the existing `WorkweekNotConfigured::forCompany` exception and message are thrown. Holidays are loaded for the company and returned in a versioned array (`version`, `workweek`, `holidays[{date,title_fa,is_synthetic,source_reference}]`). A canonical recursive key-sorted JSON SHA-256 checksum identifies the calendar content. Pure `isWorkingDayIn`/`workingDaysBetweenIn` evaluate only the supplied array, and the existing `isWorkingDay`/`workingDaysBetween` methods delegate to the company calendar with unchanged range limits and `InvalidWorkingDayRange` errors. No legal holiday or rate values are introduced; synthetic holidays remain visibly synthetic and all holidays are non-working.

`CalendarSnapshotService::snapshot(Company)` adds `company_id`, `captured_on`, `synthetic_only`, and `checksum` (computed from the calendar content only). `ensurePeriodSnapshot`/`snapshotForPeriod` reuse a stored valid snapshot and never rewrite it when the live calendar later changes; malformed or missing stored JSON is recomputed without backfilling historical rows. The service also exposes period working-day/expected-date/approved-leave-date queries and `assertNoLockedPayrollRun`, which refuses period mutations when a `payroll_runs` row for the period is `locked`.

### 2.2 Leave and period snapshots

`LeaveService::createEntry`/`updateEntry` resolve one snapshot and compute `working_days` from that same snapshot; the raw snapshot JSON is stored on `leave_entries.calendar_snapshot_json` via `forceFill`. Existing validations and messages are unchanged, and `auditPayload` adds `calendar_checksum`. `PayPeriodService::create` persists the period snapshot and `working_days` when the calendar is configured and still creates the period with both null when unconfigured (no exception); duplicate-period races are converted to the existing `month_jalali` validation message. Close/reopen behavior and audit payloads keep existing fields and add `working_days`/`calendar_checksum` where specified.

### 2.3 Hardened shared row validation, active-only dedupe, provenance

`AttendanceImportService::validateNormalizedRow` is the shared validator for direct import and preview row errors. After existing structural/date/time checks it rejects inactive or out-of-employment-window known employees, non-working dates in the period snapshot, and approved-leave dates, with the exact Persian messages in S05. Unknown `employee_no` rows remain pending punches after structural validation. Imports require a configured calendar; `WorkweekNotConfigured` becomes a `ValidationException` on `file`.

Active dedupe keys (`attendance_import_batches.active_dedupe_key`, `attendance_punches.active_source_key`, `attendance_punches.active_punch_key`) are set on active rows and cleared on void so voided history is preserved without blocking re-imports. Source-hash and semantic duplicate checks only consider active batches/punches and active accepted employee punches by `(employee_id, UTC punch_at, direction)` regardless of `work_date`. Provenance stores `file_hash` (canonical/uploaded bytes), `original_file_hash` (raw upload bytes), `mapping_json`, and `source_preview_id`; the existing migration backfills these columns for pre-existing rows without rewriting statuses/history. Resolve and import audit payloads keep existing fields and add provenance without raw rows, file bytes, or PII.

### 2.4 Preflight, summary, corrections, previews, and cleanup

`AttendancePreflight::evaluate` preserves its shape and existing counts/codes, adds `calendar_not_configured` (blocking first), aggregates rejected rows across all active batches, adds calendar/leave/corrected counts, and keeps warnings non-blocking. `AttendanceSummaryService::forPeriod` returns deterministic per-active-employee and totals arrays with no PII.

`AttendanceImportService::rebuildDay` derives `source` (`corrected` when a correction pointer exists, else `imported`) and audits every created/updated/deleted day as `attendance.day_rebuilt` with an allowlisted before/after payload. `AttendanceDayCorrection` registers model `updating`/`deleting` guards throwing `LogicException`; corrections remain append-only and audit `attendance.day_corrected`.

Previews validate rows through the shared validator using the stored mapping, analyze against active-only batches/punches with stored mapping, keep raw-byte `file_hash`, and commit through the importer with provenance in one transaction. Commit rechecks expiry inside the locked transaction; `deletePreview` audits `attendance.import_preview_deleted` and removes the stored file; `purgeExpired` deletes expired previews idempotently. `routes/console.php` registers inline `attendance:purge-previews` and schedules it hourly with `withoutOverlapping()`.

Audit labels for `attendance.day_rebuilt`, `attendance.import_preview_deleted`, `AttendanceDay`, and `AttendanceDayCorrection` are added to `app/Support/Audit/Map/attendance.php`; all existing labels remain verbatim.

## 3. Consequences

- Attendance and leave snapshots are reproducible after later workweek/holiday edits; old unsnapshotted rows remain valid and are not backfilled.
- Voiding a batch releases its dedupe keys while preserving its rows, hashes, and statuses for audit.
- Unconfigured calendars block imports/preflight close without breaking legacy period creation.
- Locked payroll runs fail closed for leave, import, preview commit, resolve, void, correction, and period reopen mutations.
- One additive migration keeps old migrations untouched; rollback restores old uniqueness constraints and may fail if duplicate voided rows exist, by design.
- No new routes, permissions, dependencies, XLSX support, legal values, or UI/controller changes are introduced; summary data is an API for later slices.

## 4. Alternatives considered

- Storing denormalized holiday arrays on every leave entry: rejected; storing the versioned calendar snapshot JSON keeps provenance without a second schema.
- Keeping global unique file hashes and deleting voided rows: rejected to preserve audit history; active-only keys solve re-import while retaining history.
- Throwing on unconfigured calendars during period creation: rejected; existing periods must remain creatable, with preflight blocking close/imports instead.
- Blocking corrected-day updates in controllers only: rejected; the model guard enforces append-only behavior everywhere.
