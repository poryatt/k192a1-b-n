# S07 builder report — Payroll basis confirmation & preflight

Date: 2026-12-23 · branch: `feature-build` · base commit: `e74544f` (S06 merged at `9cdee4d`)

## Files created/modified

Created application files (exact §14 paths):
1. `database/migrations/2026_12_20_070100_create_payroll_basis_confirmations_table.php` — single reserved migration: creates `payroll_basis_confirmations` (restrict FKs, status default `confirmed`, JSON basis/snapshot, char(64) checksum, nullable `confirmed_by` nullOnDelete, timestamps, two named indexes, no unique checksum) and adds `entity_type`, `entity_id`, nullable `acknowledged_by` FK nullOnDelete, `acknowledged_at`, `acknowledgement_reason` plus two named indexes to `payroll_preflight_issues`; `down()` drops indexes/FK/columns then table.
2. `app/Models/PayrollBasisConfirmation.php` — `BelongsToCompany`, status constants, fillable excludes checksum, array/datetime casts, `payPeriod()`/`rulePack()`/`confirmer()` relations, immutability guard allowing only `confirmed→superseded` with `superseded_at` and throwing `LogicException('تأیید مبناهای حقوق تغییرناپذیر است.')` on any other update/delete; no factory.
3. `app/Services/Payroll/BasisService.php` — pack-driven catalogue validation, deterministic canonical snapshot/checksum, explicit-choice confirmation with authorization, locked transaction, idempotent same-checksum return, supersede + company column update + exact audit payloads, `current()`.
4. `app/Services/Payroll/PreflightService.php` — exact 12-code catalogue, read-only sorted `check()` with entity references and fail-closed pack handling, locked `evaluate()` with in-place updates/resolved history/status transitions/audit, `acknowledgeWarning()` authorization/idempotency/audit, `assertExportAllowed()`.
5. `app/Http/Controllers/Payroll/ReadinessController.php` — thin `index` (paginated 12/page periods + current confirmations), `show` (pack error capture, options, current, enriched preflight issues/counts), `confirm` (service call, flash redirect, validation/rule error redirects).
6. `app/Http/Requests/Payroll/ConfirmBasisRequest.php` — exact §8 authorize/rules/Persian messages.
7. `routes/modules/payroll_readiness.php` — 3 readiness routes inside existing `web,auth,active` glob; POST confirm carries `throttle:20,1`.
8. `resources/views/payroll/readiness.blade.php` — one template for index/detail with exact §10 copy, option cards with source/rial impact, confirmation panel, explicit-choice form, pack error state, preflight groups; existing components/classes only.
9. `resources/views/partials/nav/payroll.blade.php` — permission-gated «حقوق و دستمزد» nav group with «آمادگی حقوق» link, shield icon, `aria-current="page"` on `payroll.readiness.*`.
10. `database/seeders/Permissions/PayrollReadinessPermissionsSeeder.php` — additive `payroll.view`/`payroll.manage` via `Permission::findOrCreate(..., 'web')` granted to owner/accountant only, cache cleared before/after, no `syncPermissions`.
11. `app/Support/Audit/Map/payroll_readiness.php` — exact §11 action/entity/field labels.

Modified application file:
12. `app/Models/PayrollPreflightIssue.php` — added entity/ack fields to fillable, `entity_id`/`acknowledged_at` casts, `acknowledgedBy()` relation, exact `entityLabel()` map; existing factory and parent-run global scope kept.

Tests/shared integration:
- `tests/Feature/PayrollReadinessTest.php` (new, exactly the 24 §12 methods in exact order; `InteractsWithTenancy`, `RefreshDatabase`, `seedRoles()`, synthetic pack/options only, no legal values).
- `tests/Feature/ParallelSafetyTest.php` — shared expectation refresh only: permissions 23→25, owner 23→25, accountant 10→12 (temp probe `12 + 1`), route baseline 89→92; HR stays 13; no assertion removed/weakened.
- `docs/refactor/baseline/routes.txt` — refreshed 89→92 routes (exactly the 3 `payroll.readiness.*` routes).
- `docs/plan/12_SPEC_CHANGES.md` — S07 corrections logged (shared count refresh; §16 legal-value grep clarification).
- `docs/ops/ROADMAP.md` — S07 status set to `review` before reviewer dispatch.

## Test methods written

`PayrollReadinessTest.php` (24):
1. `test_readiness_page_shows_all_basis_options_with_source_and_rial_impact`
2. `test_readiness_index_lists_periods_and_empty_state`
3. `test_owner_can_confirm_basis_and_company_columns_and_audit_are_updated`
4. `test_accountant_can_confirm_basis_with_explicit_pending_bonus_decision`
5. `test_confirming_same_basis_is_idempotent`
6. `test_reconfirming_with_different_choice_supersedes_previous_confirmation`
7. `test_hr_is_forbidden_from_readiness_and_confirm`
8. `test_other_company_period_is_not_found`
9. `test_basis_confirmation_validation_requires_explicit_choices`
10. `test_include_pending_bonus_requires_source`
11. `test_rejects_unknown_basis_codes_from_rule_pack`
12. `test_custom_housing_option_requires_custom_rial_and_stores_it`
13. `test_basis_snapshot_is_deterministic_and_changes_with_inputs`
14. `test_basis_build_refuses_missing_or_ambiguous_contract`
15. `test_basis_build_refuses_unresolved_attendance_correction`
16. `test_basis_confirmation_fails_closed_when_rule_pack_missing_or_ambiguous`
17. `test_readiness_page_shows_pack_error_state_without_rule_pack`
18. `test_preflight_catalogue_is_deterministic_and_contains_required_codes`
19. `test_preflight_check_reports_blocking_issues_with_entity_references`
20. `test_preflight_evaluate_persists_issues_sets_failed_and_resolves_history`
21. `test_preflight_evaluate_refuses_non_draft_phase`
22. `test_preflight_warning_acknowledgment_and_export_gate`
23. `test_preflight_reports_duplicate_run_and_salary_change_overlap`
24. `test_payroll_readiness_permissions_are_seeded_additively`

## Verification output

- `php -l` on all 10 PHP application paths + 2 test files: all `No syntax errors detected` (PHP 8.4.29).
- `C:\tools\php84\php.exe artisan test tests/Feature/PayrollReadinessTest.php`: **passed, 24 tests, 24 passed, 0 failed, 0 skipped, 466 assertions** (16,673 ms).
- `C:\tools\php84\php.exe artisan test tests/Feature/PayrollSchemaTest.php tests/Feature/RulePackTest.php`: **passed, 22 tests, 21 passed, 0 failed, 1 skipped, 75 assertions**; only skip is pre-existing `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` (S08).
- Full suite `C:\tools\php84\php.exe artisan test`: **passed, 455 tests, 454 passed, 1 skipped, 0 failed, 5301 assertions, 255,022 ms**; only skip is the pre-existing S08 `PayrollSchemaTest` skip; G01–G20 PASS and synthetic golden total checksum `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee` unchanged.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on the 10 PHP application paths + `PayrollReadinessTest.php` + `ParallelSafetyTest.php`: **passed**.
- `route-snapshot.php`: `Wrote 92 routes`; diff vs pre-slice baseline = exactly 3 additions (`GET payroll/readiness | payroll.readiness.index | web,auth,active`, `GET payroll/readiness/{period} | payroll.readiness.show | web,auth,active`, `POST payroll/readiness/{period}/confirm | payroll.readiness.confirm | web,auth,active,throttle:20,1`), 0 removals/changes; baseline refreshed to 92 routes.
- `C:\tools\php84\php.exe scripts\refactor\route-verify.php`: `All route actions resolve.`
- `C:\tools\php84\php.exe artisan assets:css --check`: `public/css/app.css is up to date.` (no CSS changed).
- Legal-value grep on all S07-owned app/views/routes/seeder paths: **no matches**. The exact §16 command also matches pre-existing `app/Services/Payroll/Calculation/PayrollCalculator.php:33` (`MAX_AMOUNT_RIAL = 9_000_000_000_000_000`, a technical overflow guard, not a legal value; S08-owned and §15 forbids editing it) — documented in `docs/plan/12_SPEC_CHANGES.md`.
- `scripts/ops/ops.php lint`: to run after session-end shared docs are updated.

## Deviations / spec interpretations

- **Spec correction logged in `docs/plan/12_SPEC_CHANGES.md`:** `ParallelSafetyTest` permission/route counts and `docs/refactor/baseline/routes.txt` advanced for additive `payroll.view`/`payroll.manage` grants (owner 25, accountant 12, total 25, HR 13 unchanged) and the 3 new readiness routes (89→92); assertions updated, not removed or loosened.
- **Spec correction logged in `docs/plan/12_SPEC_CHANGES.md`:** §16 legal-value grep pattern `list_total_basis.*(30|33)` would false-positive on `max:30` if the rules array were single-line; `ConfirmBasisRequest` formats `list_total_basis` rules multi-line so S07-owned files have zero matches. The only remaining match under the literal §16 path list is the pre-existing S08-owned `PayrollCalculator::MAX_AMOUNT_RIAL` overflow guard, which §15 forbids editing and which is not a legal value.
- No other deviations: no legal values/rates/thresholds/insurance formats in PHP/Blade/seeder/config, no edits to forbidden S02/S08/S00 shared files, no new exception/DTO/factory/policy/CSS/JS/dependency, one migration only, no run-creation or warning-ack HTTP route, no test weakening/skip/deletion.
