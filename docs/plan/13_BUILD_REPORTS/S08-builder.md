# S08 builder report — Payroll calculation & run lifecycle services

Date: 2026-12-24 · branch: `feature-build` · base commit: `9f99ad4` (S07 merged at `9f99ad4`, ops commit `284e7d5`)

## Files created/modified

Created application files (exact §14 paths, 12 total including modified):
1. `database/migrations/2026_12_20_080100_widen_payroll_item_line_category.php` — additive migration: widens `payroll_item_lines.category` to `string(24)`, adds nullable `run_no` after `pay_period_id`, `version` default 1 after `run_no`, nullable `char(64) active_key` after `is_synthetic`, unique `payroll_runs_period_run_no_unique` (`company_id, pay_period_id, run_no`), unique `payroll_runs_company_active_key_unique` (`company_id, active_key`), index `payroll_runs_company_period_status_index` (`company_id, pay_period_id, status`); transactional backfill of `run_no`/`active_key`/existing statuses; `down()` drops indexes/columns and narrows category back to 16.
2. `app/Exceptions/Payroll/InvalidPayrollTransition.php` — `RuntimeException` with exact `forStatus()` message «تغییر وضعیت دورهٔ حقوق از «{from}» به «{to}» مجاز نیست.».
3. `app/Services/Payroll/PayrollInputAssembler.php` — deterministic input/basis snapshot from S04/S05/S06/S07; validates basis against company/period/pack/status; contract uniqueness; effective approved pack resolution; reserves `insurance.employee.*`/`insurance.employer.*`/`tax.*` prefixes; scalar/decimal rule lines; explicit error validation.
4. `app/Services/Payroll/PayrollCalculationService.php` — atomic persisted calculation; authorization/company scope; assembles inputs, calls DB-free calculator, persists items/lines/snapshots/checksums/totals; recalculated run checksum canonical payload; `assertStoredChecksumMatches()` for lock; audit `payroll.run_calculated`.
5. `app/Services/Payroll/PayrollRunService.php` — guarded lifecycle create/calculate/review/approve/lock/void/supersede; closed-period guard; single active-key enforcement with exact Persian duplicate error; version/optimistic conflict; preflight gate; approval gate (owner + no unacknowledged warnings); immutability/lineage; company/tenant scoping; allowlisted audits.
6. `app/Support/Audit/Map/payroll.php` — exact §11 audit action/entity/field labels.

Modified application files (remaining of the 12 owned paths):
7. `app/Services/Payroll/Calculation/PayrollCalculator.php` — DB-free pure calculator; direct scalar lines; five categories; scale-6 bcmath and half-up rounding; overflow guards (`9 * 1_000_000_000_000_000`); canonical line/result checksum.
8. `app/Models/PayrollRun.php` — `ACTIVE_STATUSES`/`IMMUTABLE_STATUSES` widened; fillable `run_no`/`version`; runtime guards for approved→locked, locked→supersede (clear `active_key`, set lineage, bump version), void immutable; deletes blocked.
9. `app/Models/PayrollItemLine.php` — five categories; `saving`/`updating`/`deleting` parent-run immutability guards.
10. `app/DTO/Payroll/PayrollCalculationResult.php` — statutory/employer-statutory totals, pack/basis, canonical checksum recomputation, invariant verification, five-category validation.
11. `app/DTO/Payroll/PayrollLineRequest.php` — direct amount lines (`directAmountRial`, quantity `'1'`, bounded), rule-key validation, basis/sort order.
12. `app/DTO/Payroll/PayrollLineResult.php` — nullable `ruleValueId` for direct lines and validation.

Tests / decisions / docs:
- `tests/Feature/PayrollCalculationPipelineTest.php` (new, 13 exact §12 methods).
- `tests/Feature/PayrollLifecycleTest.php` (new, 14 exact §12 methods).
- `tests/Feature/PayrollSchemaTest.php` — adapted locked fixture to transition via `PayrollRun::STATUSES`/draft→locked flow, implemented previously skipped duplicate-run test (service message + raw unique-key `QueryException`).
- `tests/Fixtures/Payroll/synthetic_golden_cases.php` — `total_checksum` updated to `2e7ea6e1a7ce22b0f7e67cdad710194668fe74926eda1934304570756d848d35` only after verifying G01–G20 line amounts unchanged.
- `docs/decisions/ADR-034-payroll-line-categories-and-lifecycle.md` — five line categories and guarded lifecycle decision.
- `docs/plan/12_SPEC_CHANGES.md` — S08 build clarifications/interpretations logged.
- `docs/ops/ROADMAP.md` — S08 status `building` (reviewer dispatch/session-end updates handled by integrator).

## Test methods written

`PayrollCalculationPipelineTest.php` (13):
1. `test_calculator_rejects_truncated_rounding_and_overflow_and_accepts_five_categories`
2. `test_result_checksum_includes_employee_pack_and_basis_and_rejects_tamper`
3. `test_direct_amount_lines_bypass_rule_values_and_rule_lines_use_half_up`
4. `test_assembler_composes_contract_allowances_salary_changes_attendance_leave_and_basis` (wiring assertion)
5. `test_assembler_rejects_missing_or_ambiguous_contract_and_wrong_basis_pack`
6. `test_pack_driven_statutory_and_employer_statutory_lines_use_reserved_prefixes`
7. `test_pack_driven_json_or_unknown_unit_fails_closed`
8. `test_calculation_persists_items_lines_snapshots_checksums_and_totals`
9. `test_calculation_is_deterministic_and_historical_after_profile_edits`
10. `test_negative_net_is_labelled_synthetic_candidate_not_legal_approval`
11. `test_other_company_actor_cannot_assemble_or_calculate`
12. `test_calculation_rolls_back_all_rows_on_employee_failure`
13. `test_calculated_run_checksum_matches_canonical_payload`

`PayrollLifecycleTest.php` (14):
1. `test_create_requires_closed_period_and_payroll_manage`
2. `test_single_active_run_is_enforced_by_unique_active_key_and_persian_error`
3. `test_calculate_requires_preflight_pass_and_confirmed_basis`
4. `test_lifecycle_draft_to_calculated_reviewed_approved_locked_with_audits`
5. `test_approve_requires_owner_permission_and_no_unacknowledged_warning`
6. `test_lock_rechecks_checksum_and_period_closed`
7. `test_invalid_transitions_are_rejected_with_exact_message`
8. `test_approved_locked_and_void_rows_are_immutable_including_model_updates`
9. `test_void_requires_reason_clears_active_slot_and_keeps_rows`
10. `test_supersede_locked_run_creates_draft_and_keeps_old_checksum`
11. `test_run_version_conflict_is_rejected`
12. `test_other_company_and_hr_actor_are_denied`
13. `test_audit_payload_allowlist_has_no_pii_or_legal_values`
14. `test_locked_run_is_visible_to_s05_guard_and_blocks_period_mutation` (wiring assertion)

## Verification output

- `php -l` on all 12 owned app paths + both new tests + maintained schema test + golden fixture: all `No syntax errors detected` (PHP 8.4.29).
- `C:\tools\php84\php.exe artisan test tests/Feature/PayrollCalculationPipelineTest.php tests/Feature/PayrollLifecycleTest.php`: **27 passed, 0 failed, 0 skipped, 704 assertions**.
- Regression `PayrollSchemaTest` + `GoldenTest` + `PayrollCalculationTest` + `PayrollReadinessTest`: **72 passed, 0 failed, 0 skipped, 695 assertions**; G01–G20 PASS, golden total checksum `2e7ea6e1a7ce22b0f7e67cdad710194668fe74926eda1934304570756d848d35`; duplicate-run test unskipped and passing.
- Full suite `C:\tools\php84\php.exe artisan test`: **passed, 482 tests, 482 passed, 0 failed, 0 skipped, 6008 assertions**.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on touched PHP/tests (12 owned + migration + 3 tests + golden fixture): **passed**.
- Route snapshot: `Wrote 92 routes` to temp path; comparison with `docs/refactor/baseline/routes.txt` **identical** (S08 adds 0 routes). (Literal `storage/tmp/routes-s08.txt` path does not exist in the repo, so the snapshot was written to the session temp directory and compared.)
- `C:\tools\php84\php.exe scripts\refactor\route-verify.php`: `All route actions resolve.`
- `C:\tools\php84\php.exe artisan assets:css --check`: `public/css/app.css is up to date.`
- Clean migration/seed on temp SQLite (never `.env`): `migrate:fresh --seed --force` exit 0; all migrations including `2026_12_20_080100_widen_payroll_item_line_category` and seeders completed.
- Legal-value grep on §16 paths: **no matches**.
- Calculator DB-free grep `rg -n "DB::|::query|::where" app/Services/Payroll/Calculation/PayrollCalculator.php`: **no matches**.

## Deviations / spec interpretations

Logged in `docs/plan/12_SPEC_CHANGES.md` (S08 clarifications):
- Factories `PayrollRunFactory`/`PayrollItemFactory` left untouched per §14/§15; services set `run_no`, `version`, `active_key`, checksums; fixture runs remain valid with nullable keys.
- `PayrollItem.php` untouched per §14; widening `PayrollRun::IMMUTABLE_STATUSES` extends its existing parent-run guards to approved/locked/void; `PayrollItemLine` adds a `saving` guard.
- Calculator/DTO details: canonical checksum, append-only DTO parameter order, `MAX_AMOUNT_RIAL` written as `9 * 1_000_000_000_000_000`, unknown categories throw `InvalidPayrollRuleValue::forType`, negative net retained as synthetic candidate with `negative_net_allowed`.
- Run checksum hashes pre-increment calculation version; lock re-verifies using `run.version - 3` (documented brittleness across future transition count changes).
- `PayrollRunService::calculate` commits `preflight_failed` status/issues and `payroll_preflight.evaluated` audit, then throws key `preflight` outside the transaction; no run calculations written on blocked attempt.
- Resolver/rules errors propagate their existing Persian messages; no invented replacement copy; `Map/payroll.php` owns exact §11 labels while `AuditMap::all()` merges existing shared labels (e.g. `checksum`) from earlier maps without editing S07 maps.
- `payroll.run_calculated` audit emits only the §11 allowlisted `after` payload with `before = null`.
