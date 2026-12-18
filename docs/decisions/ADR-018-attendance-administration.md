# ADR-018 — Attendance administration: close/reopen, batch void, accepted-day correction, overnight shifts and write throttling

- **Date:** 2026-12-14
- **Status:** Implemented for the non-production prototype (P2-04a slice; extends F04/F05/F06/F07); MySQL 8.4 acceptance run **blocked, not claimed**
- **Supersedes:** nothing
- **Extends:** ADR-004 (effective-dated rules and immutability), ADR-006 (security/tenancy/audit), ADR-007 (environment claims), ADR-016 (identity hardening), ADR-017 (attendance import, periods and preflight)
- **Related:** [`docs/REQUIREMENTS.md`](../REQUIREMENTS.md) F04–F07, [`docs/archive/plans/IMPLEMENTATION_PLAN.md`](../archive/plans/IMPLEMENTATION_PLAN.md) P2-04a, [`docs/validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md)

## 1. Context

P2-04 delivered Jalali attendance periods, CSV import, a pending-punch queue, derived attendance days and a completeness preflight. ADR-017 recorded six operational gaps that blocked realistic administration:

- `closed` existed in the schema but could not be set or reversed from the UI;
- a wrong import batch stayed active forever; only a later file could clear the latest-batch reject blocker;
- accepted days could not be corrected after a human checked the attendance sheet;
- overnight shifts were rejected;
- the period page capped days at 120 without pagination;
- import/resolve routes had no rate limiting.

This slice closes those gaps **without** adding payroll calculation, legal/insurance/tax values, leave, holidays or a payroll lock. All attendance data remains synthetic and non-production.

## 2. Decisions

### 2.1 Period close and reopen

- `POST /attendance/periods/{period}/close` requires `attendance.manage` and the period's company.
- Closing is refused unless the attendance preflight has `can_proceed = true`. The controller re-locks the period and evaluates preflight inside the transaction; imports and pending-punch resolution also lock the period row before writing, so a concurrent import or resolution cannot slip in between the preflight check and the status update.
- Closing writes `status = closed` and audits `attendance.period_closed` with before/after status. There is no delete path.
- `POST /attendance/periods/{period}/reopen` requires `attendance.manage`, the period's company, a **5–200 character reason**, and a currently closed period. It writes `status = open` and audits `attendance.period_reopened` with the reason.
- While closed, imports, pending-punch resolution, batch void and accepted-day correction are refused. Viewing, preflight, audit and pagination remain available.
- This is an **attendance-period lock**, not a payroll lock. Payroll-run locking remains future work (F06/P16).

### 2.2 Batch void (no delete, no rewrite)

- `POST /attendance/batches/{batch}/void` requires `attendance.manage`, the batch's company, an open period, a **5–200 character reason**, and a batch that is not already voided.
- A void sets `voided_at`, `voided_by` and `void_reason` on `attendance_import_batches`. The batch row, its punches, its row errors and its file hash remain stored.
- Voided batches are excluded from:
  - the latest-active-batch rejected-row blocker;
  - the pending-punch preflight count and the period's pending queue;
  - derived-day rebuilding;
  - preflight batch counts.
- Affected accepted days are rebuilt inside the same transaction. A day disappears when its only accepted punches came from the voided batch and it has no human correction.
- Pending punches inside a voided batch stay stored with `status = pending` as historical evidence, but resolving them is refused; they cannot influence preflight.
- Voiding audits `attendance.batch_voided` with the reason and original filename.
- **Limitation:** the existing unique constraints on file bytes and punch identity still apply. Re-uploading the exact voided file, or a punch with the same employee/UTC instant/direction, is still refused. A replacement export must differ; this avoids deleting or rewriting the historical evidence. A future supersede/restore workflow needs an explicit design.

### 2.3 Accepted-day correction

- `POST /attendance/periods/{period}/days/{day}/correct` requires `attendance.manage`, the day/period company, an open period and a day inside the period range.
- The request supplies `first_in`, `last_out` (24-hour `HH:MM`) and a **5–200 character reason**.
- Each correction inserts a new `attendance_day_corrections` row with company, employee, work date, UTC first-in/last-out instants, reason and actor. Earlier corrections are never updated or deleted.
- The derived `attendance_days` row points at the latest correction through `attendance_day_correction_id`; its displayed first-in/last-out and `complete` status come from that correction.
- Later imports and pending-punch resolutions still rebuild the day from accepted punches, but preserve the corrected times and update only `punch_count`. A corrected day therefore survives later imports and batch voiding.
- Correction audits `attendance.day_corrected` with before values, the correction id and after values, plus the reason.
- **Limitation:** only the first-in/last-out pair is correctable; individual punches, bulk correction and correction reversal are not implemented.

### 2.4 Overnight shifts

- CSV validation now treats `check_out < check_in` as a shift crossing local midnight. The out punch keeps the shift's local `work_date` but its canonical `punch_at` is on the next local day. `check_out == check_in` remains invalid.
- Source hashes include the actual punch date, so an overnight out punch is distinguishable from a same-time punch on the work date.
- Day completeness compares UTC instants, so an overnight day is `complete` when the out instant is after the in instant.
- Accepted-day correction uses the same rule: a smaller out time means next local day; equal times are rejected.
- No maximum shift length, break, overtime, night-pay or holiday rule is inferred.

### 2.5 Pagination and read model

- Attendance days are paginated at 50 per page with query-string preservation; the total count remains the period total.
- The period page shows the active pending queue, all batches (including voided ones with reason/actor), corrected-day badges/reasons and the paged day table.
- Batch and day actions are rendered only for `attendance.manage` users; the accountant remains read-only.

### 2.6 Date-bound comparisons

`work_date` is cast as a date but SQLite stores Eloquent date casts as `Y-m-d H:i:s`. Range queries that used a bare end date could silently exclude the final day in SQLite tests. Attendance range queries now use the period end's **end-of-day** timestamp, preserving correct results on SQLite while remaining valid for MariaDB/MySQL DATE columns.

### 2.7 Write throttling

Named per-user limiters are registered in `AppServiceProvider`:

| Limiter | Routes | Limit |
|---|---|---|
| `attendance-import` | CSV import | 10 requests/minute |
| `attendance-resolve` | pending-punch resolve | 30 requests/minute |
| `attendance-admin` | period create/close/reopen, batch void, day correction | 20 requests/minute |

Exceeding a limiter returns HTTP 429 and a Persian error page. Throttling supplements authorization and validation; it is not a substitute for either.

### 2.8 Authorization and audit summary

| Action | Ability | Audit action |
|---|---|---|
| Close period | `close` on `PayPeriod` | `attendance.period_closed` |
| Reopen period | `reopen` on `PayPeriod` | `attendance.period_reopened` |
| Void batch | `void` on `AttendanceImportBatch` | `attendance.batch_voided` |
| Correct day | `correct` on `AttendanceDay` | `attendance.day_corrected` |

All abilities require `attendance.manage` and an identical `company_id`. Policies are registered explicitly in `AppServiceProvider`; route model binding plus the tenant global scope yields 404 for cross-company identifiers. Audit rows remain append-only and include actor, reason and allowlisted before/after payloads.

## 3. Alternatives considered

| Alternative | Why rejected |
|---|---|
| Delete a wrong batch and its punches | Destroys evidence and contradicts the report's audit/immutability requirements. Void keeps the record and hides its effect. |
| Recompute/replace old punches in place | Same evidence problem; also risks changing approved history. A new batch with distinct data is traceable. |
| Allow period close with blocking preflight issues | Would let incomplete or ambiguous attendance feed a later calculation. The close action is a review gate, not a formality. |
| Auto-reopen on import attempts | Hidden state changes and missing reasons. Reopening is an explicit, reasoned action. |
| Store corrected times only in an audit JSON blob | Hard to query, easy to lose from the read model, and mixes audit payloads with operational data. A correction table is explicit and append-only. |
| Reject all overnight shifts | Rejects real night-shift attendance and leaves operators to falsify times. The next-day rule is explicit and tested. |
| Treat `check_out == check_in` as a zero-length overnight shift | Ambiguous and almost certainly a data-entry error; reject and require a real in/out pair. |
| Paginate with a hard cap or newest-only cap | Hides records and breaks reconciliation at 250 employees. Standard pagination keeps totals stable. |
| Throttle with generic `throttle:60,1` | Does not distinguish expensive CSV parsing from simple reads; named per-user limits communicate intent and are testable. |

## 4. Consequences

### Positive

- The attendance period now has a complete, audited close/reopen lifecycle with a preflight guard.
- Wrong imports can be neutralised without deleting history; affected derived days are rebuilt from remaining active batches.
- Accepted days can be corrected with append-only evidence, while later imports cannot silently overwrite the human decision.
- Overnight shifts work through import and correction with canonical UTC storage.
- Every day is reachable through pagination, and write endpoints have per-user limits and a Persian 429 page.
- Authorization, tenancy, audit and accountant read-only behaviour are covered by tests.

### Trade-offs and limitations

- Batch void does not permit re-uploading identical bytes/punches; the history remains reserved (see 2.2). This is safe but can require an export with a real difference.
- A corrected day can remain with `punch_count = 0` after its source batch is voided. This is deliberate: the human correction is independent evidence, but the UI must make the zero count visible.
- Preflight still blocks only on the **latest active** batch's rejected rows; earlier rejected batches remain historical and non-blocking (P12 remains open).
- No payroll lock, payroll preflight, leave, holidays, workweek, overtime, night-pay or legal rules exist.
- No bulk resolution, batch restore/supersede, day-correction reversal, Excel import or export exists.
- Throttling is per user; shared accounts reduce isolation. No monitoring/alerting is wired yet.
- MySQL 8.4 is still unavailable; MariaDB 11.8.10 results are explicitly non-parity.

## 5. Migration and operational impact

- New migration `2026_12_14_000600_create_attendance_administration_tables.php`:
  - adds `voided_at`, `voided_by?`, `void_reason?` and the `(company_id, pay_period_id, voided_at)` index to `attendance_import_batches`;
  - creates append-only `attendance_day_corrections`;
  - adds nullable `attendance_days.attendance_day_correction_id` with a `RESTRICT` foreign key.
- Existing attendance rows migrate unchanged (`voided_at = null`, `attendance_day_correction_id = null`).
- No new Composer package; no queue, cache or external service is required.
- Local demo database was migrated in place; the seeded `1405/08` period remains synthetic and was temporarily closed/reopened during browser verification (audited).

## 6. Evidence

- `tests/Feature/AttendanceAdministrationTest.php`: 17 feature tests / 176 assertions covering close guard, reopen reason, accountant denial, batch void effects, void after close, rejected-row blocker clearing, append-only day correction, correction surviving imports, overnight import, pagination, import/resolve/admin throttling, tenant isolation, cross-batch day rebuild and corrected-day survival after void.
- Existing `tests/Feature/AttendanceTest.php` remained green.
- Full suite: **106 tests / 674 assertions** on in-memory SQLite; the same suite passed on a separate MariaDB 11.8.10 test database (non-parity, not MySQL 8.4).
- `vendor/bin/pint --test` passed; `sh scripts/verify` passed (see evidence note for exact output).
- Chromium 158 browser check: open/closed/reopened HR states and accountant read-only state at 390/768/1024/1440 px; 0 horizontal overflow, 0 console errors; close and reopen performed through the rendered forms.
- Details: [`docs/validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md).

## 7. Revisit conditions

Revisit this ADR when:

- a payroll run/lock exists and period close must integrate with payroll approval (F06/P16);
- a real supersede/restore or correction-reversal workflow is required;
- individual punch correction, bulk resolution or export is implemented;
- leave/holidays/workweek/overtime/night-pay rules are approved by an accountant (G4);
- monitoring/alerting for throttling and import failures is added;
- MySQL 8.4 or a production-like target becomes available for parity evidence.
