# S05 builder report — Calendar, leave & attendance coupling, import integrity & totals

Date: 2026-12-23 · branch: `feature-build` · base commit: `7c052ed` (S04 merged at `b0ba80a`)

## Files created/modified

Created application files:
1. `database/migrations/2026_12_20_050100_add_calendar_snapshots_and_import_provenance.php` — single additive migration: period/leave calendar snapshot columns, batch provenance/indexes (`original_file_hash`, `mapping_json`, `source_preview_id`, `active_dedupe_key`), punch active keys/indexes, `attendance_days.source`; backfills active keys/hashes and corrected-day source; drops old global unique indexes; reversible `down()`.
2. `app/Services/Time/CalendarSnapshotService.php` — deterministic immutable snapshots, period persistence/read (`ensurePeriodSnapshot`, `snapshotForPeriod`, `workingDaysForPeriod`), expected working/approved-leave date helpers, locked-payroll guard; explicit company filters and `withoutGlobalScopes()`.
3. `app/Services/Time/AttendanceSummaryService.php` — deterministic per-employee/period attendance/leave/coverage/pending totals without PII; unconfigured-calendar mode returns raw counts and zeroed calendar fields without throwing.

Modified application files:
4. `app/Services/Time/WorkingDayCalculator.php` — strict 7-weekday calendar loading with existing `WorkweekNotConfigured`, fortnight holiday list, canonical checksum, pure snapshot evaluation; existing methods delegate unchanged signatures/limits.
5. `app/Services/Time/LeaveService.php` — create/update snapshot calendar + `working_days` from same snapshot (raw JSON via `forceFill`, model untouched), `calendar_checksum` in audit, locked-payroll guard on mutating actions.
6. `app/Services/Time/AttendancePreflight.php` — all-active-batch rejected rows, calendar/leave/status/termination counts and blocking vs warning codes; preserves return shape/count keys and existing Persian messages/codes, plus new `calendar_not_configured`/`import_rows_rejected` behavior.
7. `app/Services/Time/AttendanceImportService.php` — shared row validation adds inactive/out-of-window, non-working-day and approved-leave checks; active-only dedupe/semantic checks in locked transaction; provenance fields/hashes and `active_source_key`/`active_punch_key`; void clears active keys and rebuilds days; resolve enforces active/calendar/leave/duplicate rules; day rebuild audit `attendance.day_rebuilt`; leftover pending rows stay pending.
8. `app/Services/Time/AttendancePreviewService.php` — raw-byte hash + canonical commit hash provenance, stored-mapping-aware analysis/row errors, active-batch-only duplicate checks, expiry recheck inside locked commit transaction, audited `deletePreview` (expired/manual reasons) and `purgeExpired`, locked-payroll guard.
9. `app/Services/Time/PayPeriodService.php` — duplicate-period `UniqueConstraintViolationException` mapped to exact `month_jalali` validation message; period snapshot/working-days stored (null when unconfigured); audits add `working_days`/`calendar_checksum`; close/reopen guards and locked-run reopen refusal preserved.
10. `routes/console.php` — inline `attendance:purge-previews` command printing Persian count; hourly `withoutOverlapping()` schedule; existing `inspire` unchanged.
11. `app/Models/AttendanceDayCorrection.php` — append-only `updating`/`deleting` guards throwing exact `LogicException` message.
12. `app/Support/Audit/Map/attendance.php` — adds `attendance.day_rebuilt` and `attendance.import_preview_deleted` labels plus `AttendanceDay`/`AttendanceDayCorrection` entities; existing labels/entities verbatim.

Spec-corrected handoff edit (13th file, documented in `docs/plan/12_SPEC_CHANGES.md`):
13. `database/seeders/Demo/TimeDemoSeeder.php` — seeds seven synthetic all-working `WorkweekDay` rows for the demo company before importing its made-up attendance rows, so the §6 rule 7 fail-closed calendar requirement and §16 clean `migrate:fresh --seed` both hold; labels/comments keep synthetic-demo status, no legal rule, no extra audit, idempotent.

Docs/evidence:
- `docs/decisions/ADR-032-calendar-snapshots-and-attendance-coupling.md` (new ADR).
- `docs/plan/12_SPEC_CHANGES.md` — S05 correction entry for the demo seeder workweek contradiction.
- `docs/state/time-attendance.md`, `docs/state/leave-calendar.md` — S05 evidence updates.
- `docs/ops/ROADMAP.md` — status marked `review` before dispatch and `merged` with commit SHA in session end after PASS.

Tests (allowed):
- `tests/Feature/AttendanceCalendarLeaveTest.php` (new, 13 methods) and `tests/Feature/AttendanceImportIntegrityTest.php` (new, 14 methods): all §12 names/order, `RefreshDatabase` + `InteractsWithTenancy`, storage fakes; includes both wiring assertions and no skip markers.
- Fixture maintenance: `tests/Feature/AttendanceTest.php`, `AttendanceAdministrationTest.php`, `AttendancePreviewTest.php` configure an all-7-working-day calendar and explicit active keys/hashes on manual fixture rows; no assertions weakened/skipped/deleted.

## Test methods written

`AttendanceCalendarLeaveTest.php` (13):
1. `test_calculator_requires_all_seven_weekdays_and_one_working_day`
2. `test_calendar_snapshot_is_deterministic_and_immutable_after_calendar_edits`
3. `test_period_creation_stores_snapshot_and_working_days_or_null_when_unconfigured`
4. `test_leave_entry_stores_snapshot_and_working_days_from_same_snapshot`
5. `test_import_rejects_non_working_days_inactive_and_out_of_employment_dates`
6. `test_import_rejects_approved_leave_date_and_unknown_employee_stays_pending`
7. `test_resolve_assign_enforces_active_employee_working_day_and_leave`
8. `test_preflight_aggregates_all_active_rejected_rows_and_counts_calendar_leave`
9. `test_preflight_leave_exemption_excludes_fully_covered_zero_day_employee`
10. `test_preflight_excludes_terminated_and_suspended_and_reports_unconfigured_calendar`
11. `test_attendance_summary_returns_deterministic_per_employee_totals_without_pii`
12. `test_correction_is_append_only_and_corrected_day_source_and_period_race_are_audited`
13. `test_locked_payroll_run_blocks_leave_import_preview_commit_and_period_reopen`

`AttendanceImportIntegrityTest.php` (14):
1. `test_preview_commit_preserves_original_hash_canonical_hash_mapping_and_preview_provenance`
2. `test_reupload_of_committed_preview_file_warns_and_direct_duplicate_is_rejected`
3. `test_same_original_bytes_with_different_mapping_are_blocked_as_duplicate_file`
4. `test_different_original_files_with_same_canonical_rows_report_row_duplicates_not_file_duplicate`
5. `test_voided_batch_releases_dedupe_keys_and_allows_identical_reimport_with_rebuild_audit`
6. `test_preview_commit_rechecks_expiry_inside_transaction_and_writes_nothing`
7. `test_expired_preview_purge_command_deletes_rows_files_and_audits_and_is_scheduled`
8. `test_preview_show_and_delete_audit_cleanup_and_remove_storage_file`
9. `test_preview_analysis_respects_stored_mapping_for_unmatched_and_duplicate_rows`
10. `test_preview_and_import_share_validation_messages_for_invalid_dates_times_and_duplicates`
11. `test_semantic_duplicate_uses_utc_punch_instant_across_overnight_dates`
12. `test_voided_batch_punches_are_ignored_by_preview_analysis_and_resolve_duplicate_checks`
13. `test_resolve_unique_violation_is_reported_as_duplicate_error`
14. `test_import_provenance_audit_is_pii_and_content_safe`

## Verification output

- `php -l` on all 12 application files + corrected demo seeder + 2 new tests + 3 updated tests: all `No syntax errors detected` (PHP 8.4.29).
- `C:\tools\php84\php.exe artisan test tests/Feature/AttendanceCalendarLeaveTest.php tests/Feature/AttendanceImportIntegrityTest.php`: passed, 27 tests, 604 assertions, 0 failed, 0 skipped.
- Legacy subset `AttendanceTest`, `AttendanceAdministrationTest`, `AttendancePreviewTest`, `HolidayTest`, `LeaveTest`, `EndToEnd/CoreFlowTest`: passed, 77 tests, 880 assertions, 0 failed.
- Full suite `C:\tools\php84\php.exe artisan test`: passed, 403 tests, 402 passed, 1 skipped, 4276 assertions, 176,341 ms, 0 failures; only pre-existing `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` (S08) skip remains; synthetic golden total checksum unchanged (`cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`).
- `C:\tools\php84\php.exe vendor\bin\pint --test` on the 12 application files + corrected demo seeder + 2 new tests + 3 updated tests: passed.
- `C:\tools\php84\php.exe scripts\refactor\route-snapshot.php storage/tmp/routes-s05.txt`: `Wrote 82 routes`; diff against `docs/refactor/baseline/routes.txt` is empty (0 lines); temp cleaned.
- `C:\tools\php84\php.exe scripts\refactor\route-verify.php`: `All route actions resolve.`
- `C:\tools\php84\php.exe artisan assets:css --check`: `public/css/app.css is up to date.`
- `C:\tools\php84\php.exe artisan schedule:list`: `0 * * * * php artisan attendance:purge-previews`; `C:\tools\php84\php.exe artisan attendance:purge-previews`: printed `۰ پیش‌نمایش منقضی حذف شد.`
- Clean SQLite `C:\tools\php84\php.exe artisan migrate:fresh --seed` (temp `DB_CONNECTION=sqlite`, `DB_DATABASE=<temp file>`): exit 0; `Demo\TimeDemoSeeder` and all seeders DONE; backfill migration ran without errors.
- Grep `rg -n "30_?000_?000|9_?000_?000|phpoffice|PhpSpreadsheet" app/Services/Time app/Support/Audit/Map/attendance.php routes/console.php database/migrations/2026_12_20_050100_add_calendar_snapshots_and_import_provenance.php`: no matches (`exit 1`).

## Deviations / spec interpretations

- **Spec correction (not a silent deviation, logged in `docs/plan/12_SPEC_CHANGES.md`):** S05 §2/§14/§15 keep `database/seeders/Demo/TimeDemoSeeder.php` (S05-owned S00 handoff) and cap application files at 12, while §16 requires clean `migrate:fresh --seed` and a green full suite; §6 rule 7 requires fail-closed import without a configured calendar (enforced by the new `AttendanceCalendarLeaveTest` unconfigured-calendar import assertion). Legacy demo seeding had no workweek, so `TimeDemoSeeder` failed with `WorkweekNotConfigured` and broke 3 demo-seeder/full-suite tests. Resolution: the seeder now writes seven synthetic all-working demo weekdays before importing; rule 7 is unchanged, no legal value added, no existing test weakened.
- **Route count note:** §9/§16 baseline "81 routes" is stale after S03/S04; the committed baseline has 82 routes and the S05 snapshot is byte-for-byte identical (no new HTTP routes).
- **Baseline test counts:** §16 baseline counts are historical; actual full-suite totals are recorded in `docs/ops/TESTS.md`.
- No other deviations; no routes/controllers/requests/views/CSS/models/factories/policies/other migrations changed; no new dependency, XLSX or legal values.
