# S04 builder report — Contracts, allowances & salary effective-dating

Date: 2026-12-22 · branch: `feature-build` · base commit: `9309a57` (S03 merged at `9155248`)

Built directly by the integrator fallback: the builder sub-agent applied the 12 owned application paths, then stopped at the free usage limit; the integrator completed the new test suite, fixed one defect surfaced by the existing `ContractTest`, and ran the verification gates (same fallback pattern as S01–S03).

## Files created/modified (all within S04 §14 ownership + allowed test/report/evidence edits)

Created application file:
1. `app/Services/People/CompensationResolver.php` — non-final read-only effective-dated resolver; explicit company/contract filters with no auth global-scope reliance; returns §7 shape (`contract_id`, `effective_on`, `base_salary_rial`, `allowances`) with allowances bound by both value and type-version windows, sorted by type `code` then allowance id; `percent` as decimal string; defaults to today; throws `InvalidFormatException` for an invalid date string.

Modified application files:
2. `app/Services/People/ContractService.php` — date-order validation before lock/overlap/save (and `assertNoOverlap` no longer silently returns on reversed ranges); tenant keys ignored on create/update and base salary ignored on update; allowance source/range/mode/precision/overlap-by-code checks (fixed vs percent messages, ≤2 decimals never rounded, percent 0–100, unsigned integer amount ≤ 9,000,000,000,000), contract/allowance lock + company-scoped type lookup, normalized `allowance_type_id` persistence; salary approver same-company + `contracts.approve` check with `AuthorizationException`, trimmed reason ≥3, forward-only/duplicate/range/cancelled checks inside locked transaction, `approved_at` (`Y-m-d H:i:s`) added to audit after payload; obsolete public `baseSalaryOn()` wrapper removed (private `resolveBaseSalary()` retained).
3. `app/Services/People/AllowanceTypeService.php` — transactional create/update with same-company+code lock, caller `company_id` ignored, allowlisted scalar fields only, `calc_type` fixed/percent gate with formula rejection message, name/code/date-order checks, exact duplicate `(code,effective_from)` and inclusive same-code overlap check, taxable `source_note` requirement for fixed and percent, omitted flags/source preserved on update, referenced-type `taxable`/`insurable` freeze on changed field, `Y-m-d` scalar audit payloads (`allowance_type.created`/`.updated`) inside the transaction.
4. `app/Models/Contract.php` — `updating` guard rejects changing `company_id`/`employee_id` with `LogicException`; `baseSalaryOn()` counts only approved rows (`approved_by` and `approved_at` non-null, same company, including loaded relation); `displayStatus()` returns stored `ended` unchanged.
5. `app/Models/SalaryChange.php` — `creating` guard requires non-null `approved_by`/`approved_at`, non-blank reason, positive ids/old/new base, and non-null `effective_date`; `updating`/`deleting` always throw `LogicException`.
6. `app/Models/AllowanceType.php` — `updating` guard rejects direct changes to `code`, `calc_type`, `effective_from`, `effective_to`, `company_id` with `LogicException`; adds company-scoped `isReferenced(): bool`.
7. `app/Http/Controllers/People/ContractController.php` — `show(Contract, CompensationResolver)` injects resolver for `currentBase`, adds company + `allowances.manage` `$canManageAllowances` flag, keeps thin store/update methods.
8. `app/Http/Requests/People/StoreContractAllowanceRequest.php` — `authorize()` requires contract instance, user company equality, and `allowances.manage`; adds `decimal:0,2` to `percent` and exact §8 Persian messages for `percent.decimal`, `percent.numeric`, `amount_rial.integer`, `amount_rial.min`; existing prepare/window/mode checks retained.
9. `resources/views/contracts/show.blade.php` — cancelled-contract notice and hides add-allowance/inline panels, edit buttons/editors, and salary form while keeping both history tables; allowance controls use `$canManageAllowances`; allowance value uses `ContractAllowance::valueLabel()` through `<x-fa-num>`; existing labels/empty states unchanged.
10. `resources/views/settings/allowance-types.blade.php` — referenced types render flags disabled with no hidden `0` and the exact hint; unreferenced types render hidden `0` inputs before both checkboxes so unchecked flags submit `0`; existing labels/immutable hint unchanged.
11. `database/seeders/Demo/ContractDemoSeeder.php` — creates missing synthetic allowance types, contracts, allowances and salary change through `AllowanceTypeService`, `ContractService::create()`, `addAllowance()` and `recordSalaryChange($contract, $data, $owner)` with demo owner `owner@kabin.test`; reruns skip existing rows (no duplicate rows/audit); labels keep `دادهٔ ساختگی نمونه`, `(نمونه)` and the exact synthetic salary reason; no legal values.
12. `database/factories/SalaryChangeFactory.php` — default `approved_by` is `User::factory()` (real approver) with existing `approved_at` default.

Allowed test file:
13. `tests/Feature/ContractCompensationTest.php` (new) — all 25 §12 test methods with exact names/order, `RefreshDatabase` + `InteractsWithTenancy`.

Integrator/shared edits at slice time:
14. `docs/state/contracts.md` — F03 evidence refreshed for resolver and new test file.
15. `docs/plan/13_BUILD_REPORTS/S04-builder.md` and `S04-review.md`.

No migration/schema/CHECK/exclusion, no route/route-name/throttle/permission/role edits, no formulas/legal values, no `ContractAllowance.php`/policies/`EmployeeController`/`employees/show`/`DemoDataSeeder.php`/layout edits, no FormRequest edits outside `StoreContractAllowanceRequest`, no CSS/Node/dependency, no audit map edits, no ADR rewrite, no payslip snapshots. No CSS file created.

## Defect fixed while completing tests

`ContractService::normalizedAllowanceData()` initially omitted `allowance_type_id`, causing `NOT NULL constraint failed: contract_allowances.allowance_type_id` on `addAllowance()` when exercising the existing HTTP allowance tests. Added `'allowance_type_id' => $type->id`; existing `tests/Feature/ContractTest.php` passes 21/21 unchanged.

## Tests written

`tests/Feature/ContractCompensationTest.php`, exact §12 names/order (0 missing, 0 extra, 0 skips):

1. `test_owner_can_update_contract_over_http_and_audit_before_after`
2. `test_contract_service_rejects_reversed_date_range_on_create_and_update`
3. `test_contract_service_update_ignores_tenant_keys_and_base_salary`
4. `test_overlapping_non_cancelled_contracts_are_blocked_while_adjacent_and_cancelled_are_allowed`
5. `test_allowance_writes_require_allowances_manage_and_hr_is_allowed_while_accountant_is_forbidden`
6. `test_allowance_service_rejects_mode_mismatch_missing_source_and_reversed_dates`
7. `test_allowance_percent_rejects_more_than_two_decimals_and_accepts_zero_and_hundred_boundaries`
8. `test_allowance_overlap_across_same_code_versions_is_blocked_on_one_contract`
9. `test_allowance_type_same_code_overlapping_windows_are_rejected_and_adjacent_windows_allowed`
10. `test_allowance_type_taxable_requires_source_note_for_fixed_and_percent`
11. `test_allowance_type_formula_is_rejected_and_partial_update_preserves_flags_and_source_note`
12. `test_referenced_allowance_type_flags_are_frozen_and_edit_form_disables_them`
13. `test_allowance_type_http_update_can_uncheck_flags_with_hidden_inputs`
14. `test_allowance_type_immutable_fields_cannot_be_changed_directly_at_model_layer`
15. `test_salary_change_service_requires_authorized_same_company_approver_and_reason`
16. `test_owner_can_record_salary_change_with_approved_at_audit_payload`
17. `test_salary_change_history_is_append_only_at_model_layer`
18. `test_unapproved_legacy_salary_change_is_ignored_by_base_salary_and_resolver`
19. `test_compensation_resolver_resolves_effective_salary_and_allowances_with_historical_stability`
20. `test_contract_display_status_respects_stored_ended_status`
21. `test_contract_show_hides_write_forms_for_cancelled_contract_and_keeps_history_visible`
22. `test_contract_show_renders_allowance_value_label_and_uses_compensation_resolver` (wiring: mocks `CompensationResolver::resolve()` once, returns base `777000000`, asserts Persian-formatted base on `contracts.show`)
23. `test_cross_tenant_contract_allowance_and_salary_change_writes_fail_closed`
24. `test_contract_and_allowance_type_policies_deny_deletion_for_every_role`
25. `test_contract_demo_seeder_routes_synthetic_rows_through_services_and_is_idempotent`

## Verification output

- `php -l` on all 10 touched/new application PHP files + new test file: all `No syntax errors detected`.
- `C:\tools\php84\php.exe artisan test tests/Feature/ContractCompensationTest.php`: passed, 25 tests, 25 passed, 0 failed, 0 skipped, 370 assertions, 18,535 ms.
- `C:\tools\php84\php.exe artisan test tests/Feature/ContractTest.php` (unchanged): passed, 21 tests, 21 passed, 0 failed, 105 assertions, 15,930 ms.
- Full suite `C:\tools\php84\php.exe artisan test`: passed, 376 tests, 375 passed, 1 skipped, 0 failures, 3672 assertions; only the pre-existing `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` (S08) skip remains; synthetic golden total checksum `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee` unchanged.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on the 10 touched application PHP files + new test file: passed (`{"tool":"pint","result":"passed"}`).
- `C:\tools\php84\php.exe scripts\refactor\route-snapshot.php storage/tmp/routes-s04.txt`: `Wrote 82 routes`; diff against `docs/refactor/baseline/routes.txt` is empty (no route changes).
- `C:\tools\php84\php.exe scripts\refactor\route-verify.php`: `All route actions resolve.`
- `C:\tools\php84\php.exe artisan assets:css --check`: `public/css/app.css is up to date.`
- Grep proofs: `rg -n "function baseSalaryOn" app` → only `app/Models/Contract.php:89`; `rg -n "CompensationResolver" app/Http/Controllers/People/ContractController.php` → use import + `show()` signature (wiring); `rg -n "baseSalaryOn\(" app/Services` → only `ContractService::resolveBaseSalary()` -> model call and resolver base call; no `DB::`/`AuditLog::` in `ContractController`; no `<script>`/`<style>` added to the two touched views.

## Deviations / spec interpretations

- No spec changes and no `SPEC-DEFECT`; no deviations from §6/§7/§8/§10/§14 behavior.
- **Route count note**: spec §16 still says `81 routes`; the committed baseline was refreshed to 82 by S03 (`employees.search` + declared throttles). S04 adds no routes, so the snapshot matches the current 82-route baseline byte-for-byte.
- **Baseline totals note**: spec §16's "baseline 271/1903" is historical; the actual S04 base is 351 tests / 3301 assertions from S03. Full-suite totals after S04 are recorded in `docs/ops/TESTS.md`.
- **Model grep line**: `Contract::baseSalaryOn()` is at line 89 (spec §16 cites 79) because S04 adds the `booted()` tenant-key guard above it; it remains the only `function baseSalaryOn` in `app/`.
- **Test data fix**: test #5's first allowance window was narrowed to end `2024-07-31` so the owner's second window starting `2024-08-01` is adjacent rather than overlapping the open-ended same-type window; the overlap rejection itself is asserted by tests #8/#9.
- **Resolver date input**: `resolve()` accepts a `CarbonInterface`/string/null as specified; invalid date strings throw `Carbon\Exceptions\InvalidFormatException` (verified in test #19).

## Notes

- Owner gates unchanged (safe defaults; synthetic values only, labelled `دادهٔ ساختگی نمونه`).
- No new action names or audit map edits; existing seven `contracts.php` labels cover `approved_at`.
- No temp artifacts left in the working tree (`storage/tmp` cleaned before commit).
