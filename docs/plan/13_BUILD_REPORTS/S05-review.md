# S05 review — Calendar, leave & attendance coupling, import integrity & totals

Date: 2026-12-23 · Reviewer: fresh read-only sub-agent reviewer · Base: `7c052ed` · Worktree: uncommitted S05 slice

## Verdict

**PASS** — findings: 0.

## Findings

| # | file:line | spec section | expected | actual | fix | status |
|---|---|---|---|---|---|---|
| — | — | — | No defects found | — | — | — |

## Acceptance checklist (§16) evidence

| §16 item | Result |
|---|---|
| `tests/Feature/AttendanceCalendarLeaveTest.php` exact 13 §12 names/order | **Verified** programmatically: 0 missing, 0 extra, 0 order mismatches, 0 skip markers (`markTestSkipped`/`markTestIncomplete`/`skip`/`@group`/`@depends` none); `RefreshDatabase`, `InteractsWithTenancy`; wiring assertion passes. |
| `tests/Feature/AttendanceImportIntegrityTest.php` exact 14 §12 names/order | **Verified** programmatically: 0 missing, 0 extra, 0 order mismatches, 0 skip markers; `RefreshDatabase`, `InteractsWithTenancy`, `Storage::fake('local')`; POST preview → POST commit wiring assertion passes. |
| New test files run | **Passed** (reviewer ran): 27 tests, 27 passed, 0 failed, 0 skipped, 604 assertions. |
| Legacy subset (`AttendanceTest`, `AttendanceAdministrationTest`, `AttendancePreviewTest`, `HolidayTest`, `LeaveTest`, `EndToEnd/CoreFlowTest`) | **Passed** (reviewer ran): 77 tests, 77 passed, 0 failed, 880 assertions. |
| Full suite `artisan test` | **Passed** (reviewer ran): 403 tests, 402 passed, 1 skipped, 0 failed, 4276 assertions, 600,768 ms; only skip marker in `tests/` is pre-existing `PayrollSchemaTest.php:256` (`test_duplicate_active_run_for_the_same_period_is_refused`); targeted `PayrollSchemaTest` rerun: 10 tests, 9 passed, 1 skipped, 45 assertions. Synthetic golden total checksum `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee` unchanged; G01–G20 PASS. |
| PHP lint | **Passed**: `php -l` on all 12 §14 PHP files + `TimeDemoSeeder` + 2 new tests + 3 updated tests → `No syntax errors detected` (PHP 8.4.29). |
| Pint on touched/new PHP + tests | **Passed** (reviewer ran): `vendor\bin\pint --test` over the 12 §14 PHP files + `TimeDemoSeeder` + 2 new tests + 3 updated tests (18 files) → `{"tool":"pint","result":"passed"}`. |
| Route snapshot vs baseline + verify | **Passed** (reviewer ran): snapshot `Wrote 82 routes`; byte-identical to `docs/refactor/baseline/routes.txt` (82 lines; spec §16 “81” is stale after S03/S04); `route-verify.php` → `All route actions resolve.`; temp file and `storage/tmp` cleaned. |
| CSS check | **Passed** (reviewer ran): `public/css/app.css is up to date.`; no CSS, view, controller, request, model, factory or route files changed. |
| Schedule + purge command | **Passed** (reviewer ran): `schedule:list` shows `0 * * * *` `attendance:purge-previews` (hourly, `withoutOverlapping()`); `attendance:purge-previews` on temp SQLite exited 0 and printed `۰ پیش‌نمایش منقضی حذف شد.`; test #7 asserts schedule, row/file cleanup, audit and idempotence. |
| Clean SQLite `migrate:fresh --seed` | **Passed** (reviewer ran on temp SQLite via env overrides): completed all migrations + seeders including `Demo\TimeDemoSeeder` and migration backfills, exit 0; temp DB file removed and confirmed absent. |
| Grep proof | `rg -n "30_?000_?000|9_?000_?000|phpoffice|PhpSpreadsheet"` across `app/Services/Time`, `app/Support/Audit/Map/attendance.php`, `routes/console.php`, migration → no matches (exit 1). |
| Controller thinness / wiring grep | `DB::` / `AuditLog::` absent from all three attendance controllers (`PeriodController`, `ImportPreviewController`, `DayController`); no controller/request/route edits. |
| Persian strings | All §6/§8 new messages present byte-exact (including `AttendanceDayCorrection` guard message); existing strings not reworded; no new UI copy. |

## §6 rules 1–21 verification

| Rule | Verification |
|---|---|
| 1 | `WorkingDayCalculator` requires all 7 `WorkweekDay` rows and ≥1 working day, throws existing `WorkweekNotConfigured`; sorted holidays; canonical checksum (recursive key sort, unescaped Unicode/slashes); pure `isWorkingDayIn`/`workingDaysBetweenIn`; existing methods keep signatures/limits. |
| 2 | `CalendarSnapshotService::snapshot` adds `company_id`, `captured_on`, `synthetic_only` (vacuous true), checksum excluding `captured_on`, `synthetic_holidays`; all holidays non-working; no official source invented. |
| 3 | Period create stores snapshot + `working_days` or both null on unconfigured; `ensurePeriodSnapshot` validates/recomputes malformed/missing; `snapshotForPeriod` read-only; `workingDaysForPeriod` returns stored/computed/null; calendar edits do not rewrite stored snapshots. |
| 4 | Leave create/update capture one snapshot, compute `working_days` from it, persist raw JSON via `forceFill`, preserve validations/messages, add `calendar_checksum` to audit; null legacy rows untouched; only approved entries exempt. |
| 5 | Preflight preserves exact return keys/order, severity/code/message shape and existing codes; adds `calendar_not_configured`, all-active-batch `import_rows_rejected` with Persian-digit total, counts additions; warnings remain non-blocking, `can_proceed = !hasBlocking`. |
| 6 | Active scope (`active`, hire ≤ end, termination null or ≥ start); per-date eligibility via `EmployeeService::isActiveOn`; zero-day leave exemption only when every expected working date covered; all existing + new count keys; unconfigured counts zero with raw counts populated and no throw. |
| 7 | Shared `validateNormalizedRow` preserves existing messages/order and adds inactive/out-of-window, non-working-day and approved-leave errors in deterministic order; unknown employee remains pending; unconfigured calendar converts to `ValidationException` key `file` and writes nothing. |
| 8 | Direct import and preview commit hashes/provenance match (`original_file_hash`, canonical `file_hash`, `mapping_json`, `source_preview_id`, `active_dedupe_key`); duplicate precheck locked against active batches; unique race remapped to existing period-label message; audit contains hash/provenance only, no rows/PII. |
| 9 | Punches store `active_source_key`; accepted employee punches store computed `active_punch_key`; pending/excluded null; void clears batch/punch active keys inside transaction, preserves history, rebuilds days, audits `original_file_hash`; all dedupe/resolve/preflight/preview queries filter active batches; identical re-import succeeds. |
| 10 | Duplicate checks compare active accepted punches only by `(employee_id, UTC punch_at, direction)` independent of `work_date`; exact import/preview and resolve messages retained/used; resolve unique violation mapped to `employee_id` error. |
| 11 | Resolve preserves existing guards and keys; assign enforces same-company active/employed date, working day and no approved leave with exact new messages; sets accepted/excluded punch keys correctly; existing audit preserved. |
| 12 | Day unique `(employee_id, work_date)` rules/source rules preserved (`source='corrected'` iff correction pointer); orphan deletion only without active accepted punches/correction; `attendance.day_rebuilt` allowlist payloads for create/update/delete; `correctDay` keeps validations/audit and appends new correction rows. |
| 13 | `AttendanceDayCorrection::booted()` throws exact `LogicException` on update/delete; mass insert/read unaffected; test asserts both paths. |
| 14 | Preview creation preserves contract/aliases/limits/storage/neutralization; raw-byte hash; mapped-field validation without blanket early return; `analyzePreview` uses stored mapping only, active-only duplicates, exact 3-key return shape, read-only. |
| 15 | Commit locks preview then period in one transaction, validates actor company/mapping, rejects null or `<= now()` expiry inside lock with exact message and zero writes; provenance passed to importer; preview row deleted in tx, file deleted after commit; replay 404; `deletePreview` audits exact after fields/reason; `purgeExpired` calls it per expired preview, returns count, idempotent, preserves non-expired rows/files; one-arg calls compatible. |
| 16 | Inline `attendance:purge-previews` command in `routes/console.php` prints Persian count; hourly `withoutOverlapping()` schedule; `inspire` untouched; no command class file. |
| 17 | Period duplicate race caught and mapped to `month_jalali` existing message without partial audit; configured snapshot/working days/audit checksum; close/reopen statuses/messages/audit preserved; close blocks on blocking issues but not warnings; reopen reason/audit and locked-run refusal preserved. |
| 18 | `AttendanceSummaryService::forPeriod` exact shape/keys, employees sorted by id, expected window clipped to employment, attendance/complete/incomplete/corrected counts, approved-leave-covered dates, covered/uncovered, pending, totals including unassigned pending + active rejected rows; unconfigured mode zeroes calendar fields but keeps DB counts; no PII. |
| 19 | `expectedWorkingDates` sorted list within 366-day limit via pure snapshot logic; `approvedLeaveDates`/`approvedLeaveDatesForPeriod` return distinct sorted working dates from approved same-company leaves, clipped; all queries use `withoutGlobalScopes()` + explicit `company_id`. |
| 20 | Multi-row operations (import, resolve, void, correct, preview commit/delete, leave create/update, period create/close) run in `DB::transaction` with audit inside; validation rolls back writes; audit payloads/messages contain no raw row/file/PII; no hard-coded legal rates/thresholds/holiday sources; grep proof clean; existing Persian strings untouched. |
| 21 | `assertNoLockedPayrollRun` checks same-company/period `PayrollRun` status `locked` and throws exact `ValidationException` `period` message; called at start of all specified mutators inside transactions; read-only preflight/summary/snapshot paths do not throw. |

## §7–§13 verification

- **§7 signatures / exceptions / audits**: `WorkingDayCalculator`, `CalendarSnapshotService`, `AttendanceSummaryService`, `LeaveService`, `AttendancePreflight`, `AttendanceImportService` (`provenance` optional array), `AttendancePreviewService` (`deletePreview` optional actor/reason, new `purgeExpired`), `PayPeriodService` signatures match; audit actions `attendance.day_rebuilt`/`attendance.import_preview_deleted` and payload allowlists match; all specified exceptions/messages present.
- **§8 FormRequests**: none added/modified (`git status` shows no request/controller files); all new service-level messages verified byte-exact.
- **§9 routes / console**: no HTTP route/name/middleware/throttle edits; snapshot byte-identical 82-route baseline; console command inline and scheduled.
- **§10 views/UI**: no Blade/CSS/JS changes; existing views remain compatible (`analyzePreview` shape and preflight `issues` shape preserved); new summary/snapshot APIs exposed for later slices.
- **§11 audit map**: `attendance.php` keeps all 8 existing action labels and 4 entity labels verbatim; adds `attendance.day_rebuilt` «بازسازی روز کارکرد», `attendance.import_preview_deleted` «حذف پیش‌نمایش ورود کارکرد», entities `AttendanceDay` «روز کارکرد» and `AttendanceDayCorrection` «اصلاح روز کارکرد»; no other map edited.
- **§12 tests / fixture maintenance**: new tests exact names/order (13 + 14), both wiring assertions verified, no skips/weakening; fixture edits in the three legacy attendance tests only add calendar-neutral 7-day working week setup and explicit active keys/hashes on manually seeded batch/punch fixtures; `HolidayTest`/`LeaveTest`/`CoreFlowTest` unchanged.
- **§13 integration**: provides/requires signatures and contracts align (S03 `EmployeeService::isActiveOn`, S01 `AuditLog::record`, S00 console loader, existing models/schema); controllers remain thin.

## §14 ownership / §15 Must-NOT

- **Ownership clean**: exactly the 12 §14 application paths (1 migration, 8 services, `routes/console.php`, `AttendanceDayCorrection`, audit map) plus the documented 13th `database/seeders/Demo/TimeDemoSeeder.php` spec-corrected handoff; allowed tests/docs evidence (`AttendanceCalendarLeaveTest`, `AttendanceImportIntegrityTest`, 3 updated legacy attendance tests, ADR-032, `12_SPEC_CHANGES.md`, `docs/state/*`, `ROADMAP.md`, builder report). No stray files outside the slice; no CSS/touched layout/controllers/requests/views/models/factories/policies/other routes/other migrations.
- **Must-NOT clean**: no legal rates/holiday source or XLSX dependency (grep proof); no second migration or old-migration edits; no model/factory seeder edits beyond documented seeder handoff; no reworded Persian existing strings; voided history and corrections preserved; fail-closed calendar and active-employee enforcement intact; no PII/raw rows/file bytes in audits/snapshots/summaries; no tests weakened/skipped/deleted; manually seeded fixtures have active keys/hashes.

## Edge cases / manual smoke

Covered by tests and code verification: partial/empty workweek throws exact message; unconfigured calendar period/leave/preflight/summary paths; edit-after-snapshot determinism; inactive/future-hire/terminated/suspended employee filters; approved vs pending/rejected/cancelled leave exemptions; unknown employee pending punches; voided-batch punch invisibility across preview/analysis/resolve/dedupe; overnight UTC semantic duplicates; preview expiry recheck inside locked transaction with rollback proof; expired purge command + schedule + idempotence; preview show/delete audit and storage cleanup; append-only correction `LogicException`; locked payroll run blocking leave/import/preview/reopen while read-only APIs still work; clean SQLite migration/seed backfills; PII suppression in summaries/audits.

## Notes

- **TimeDemoSeeder spec correction is justified**: `docs/plan/12_SPEC_CHANGES.md` records the S05 correction (seeder is the S05-owned S00 handoff; old demo seed had no workweek and now fails closed under §6 rule 7, breaking clean `migrate:fresh --seed` and existing demo-seeder tests). The diff only seeds seven synthetic all-working `WorkweekDay` rows for the demo company via `updateOrCreate`, with synthetic comment/labels; it adds no legal rule, no audit, no rule-pack value, and leaves fail-closed behavior unchanged. Clean seed and full suite pass.
- Spec §9/§16 “81 routes” is stale after S03/S04; committed baseline is 82 routes and S05 adds none, so the snapshot matches byte-for-byte.
- `AttendancePreviewService::purgeExpired()` selects rows with `expires_at IS NULL` in addition to `<= cutoff`; the column is defined non-nullable in the existing migration, so the null branch is inert in practice, and it matches `isExpired()`/`commitPreview` treating null expiry as expired. Not a finding.
- `S05-builder.md` says `ROADMAP.md` status was kept `building`; the actual worktree sets S05 to `review` (expected before integrator merge), with docs/evidence updated consistently.
- Full-suite totals (403 / 402 passed / 1 pre-existing skip / 4276 assertions) match the builder report; independent rerun took ~600 s in this environment.
