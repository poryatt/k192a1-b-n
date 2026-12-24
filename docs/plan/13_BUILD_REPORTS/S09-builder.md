# S09 builder report — Payroll workspace HTTP + UI

Date: 2026-12-24 · branch: `feature-build` · base commit: `5cbd62c` (S08 merged; S07 merged at `9f99ad4`)

## Files created/modified

Created/modified application files (exact §14 paths, 11 total):
1. `routes/modules/payroll.php` — 10 `payroll.*` routes: index, run show/store/calculate/review/approve/lock/void/supersede, and warning acknowledge; all 8 write routes declare inline `throttle:20,1` (no named limiter).
2. `app/Http/Controllers/Payroll/PayrollRunController.php` — thin controller injecting `PayrollRunService`, `PreflightService`, `BasisService`; company-scoped index/list, route-bound show with fail-closed read errors, create/transitions/warning ack delegating to S08/S07 services; maps `AuthorizationException` → 403, `ValidationException`/`InvalidPayrollTransition` → back with errors (422 JSON when `expectsJson`), exact flash messages.
3. `app/Http/Requests/Payroll/StorePayrollRunRequest.php` — `authorize()` via `PayrollRunPolicy@create`; company-scoped exists rules and exact Persian messages.
4. `app/Http/Requests/Payroll/TransitionPayrollRunRequest.php` — `expected_version`/`reason` rules, void-only trimmed-reason `after()` validation (≥3 chars, exact messages), exact Persian messages.
5. `app/Http/Requests/Payroll/PreflightAckRequest.php` — `authorize()` checks user, `acknowledgeWarning` policy ability, same-run issue binding; required trimmed reason `min:3|max:500` with exact messages.
6. `app/Policies/PayrollRunPolicy.php` — `viewAny/view/create/calculate/review/approve/lock/void/supersede/acknowledgeWarning`, all same-company, owner-only `payroll.approve` for approve/lock; delete/restore/forceDelete deny false.
7. `resources/views/payroll/index.blade.php` — Persian list/create screen: title/intro/create card + closed-period select only when manageable, empty/no-period states, run list with synthetic badge, checksum title, status badges, pagination.
8. `resources/views/payroll/show.blade.php` — Persian detail screen: header meta/checksum/synthetic badge, read-only alerts, preflight unresolved/resolved issues with ack form, state-gated action forms with hidden `expected_version`, items/totals/lines details, back/successor links, read-error alerts, `@include('partials.errors')`.
9. `resources/views/partials/nav/payroll.blade.php` — kept S07 readiness link verbatim; added active-state «دوره‌های حقوق» link to `payroll.index` under `payroll.view`.
10. `resources/css/209-payroll.css` — scoped `.payroll-*` styles, responsive/RTL/print-safe rules; no global overrides.
11. `database/seeders/Permissions/PayrollRunPermissionsSeeder.php` — additive, idempotent `payroll.approve` permission granted to owner role only with Spatie cache clears; never `syncPermissions`.

Tests / shared integration / generated assets / docs:
- `tests/Feature/PayrollWorkspaceTest.php` (new; `RefreshDatabase`, `InteractsWithTenancy`; 14 exact §12 methods).
- `tests/Feature/ParallelSafetyTest.php` — owner expected permissions include additive `payroll.approve`; total permissions 26 and owner grants 26 (accountant 12 incl. `12 + 1` probe, HR 13 unchanged); route baseline 102.
- `tests/Feature/PayrollLifecycleTest.php` — revokes the owner role's default `payroll.approve` grant before asserting an owner without the permission is denied; `grantPayrollApprove($owner)` restores the direct permission for existing approval assertions; `Role` import added.
- `tests/Feature/PayrollReadinessTest.php` — permission total expectation 25 → 26.
- `docs/refactor/baseline/routes.txt` — refreshed with exactly the 10 S09 routes (92 → 102).
- `public/css/app.css` — rebuilt via `php artisan assets:css` with `209-payroll.css` included (not hand-edited).
- `docs/plan/12_SPEC_CHANGES.md` — S09 build clarifications logged.
- `docs/plan/13_BUILD_REPORTS/S09-builder.md` — this report.
- `docs/STATE.md`, `docs/state/rules-payroll.md` — F11/F12/A6 advanced to `tested` with S09 evidence.
- `docs/ops/ROADMAP.md` — S09 status `specd` → `review`.

## Test methods written

`tests/Feature/PayrollWorkspaceTest.php` (14):
1. `test_owner_and_accountant_can_view_index_and_detail_while_hr_and_employee_are_forbidden`
2. `test_other_company_run_and_issue_return_not_found`
3. `test_index_renders_company_runs_create_form_and_persian_empty_state`
4. `test_store_creates_draft_and_validates_open_period_duplicate_active_and_foreign_period`
5. `test_full_http_workspace_flow_create_calculate_review_approve_lock_and_supersede` (wiring assertion)
6. `test_accountant_can_manage_until_review_but_cannot_approve_or_lock`
7. `test_preflight_failures_are_listed_and_block_calculation_with_persian_validation_errors`
8. `test_warning_acknowledgement_requires_reason_and_owner_or_accountant_permission`
9. `test_void_requires_reason_and_locked_or_approved_runs_are_read_only`
10. `test_supersede_locked_run_creates_linked_draft_and_keeps_old_checksum_visible`
11. `test_version_conflict_and_invalid_transition_return_safe_errors`
12. `test_views_render_expected_persian_labels_without_pii_or_inline_queries`
13. `test_nav_partial_and_css_file_are_wired`
14. `test_write_routes_are_throttled_and_csrf_forms_include_tokens`

## Verification output

- `C:\tools\php84\php.exe artisan test tests/Feature/PayrollWorkspaceTest.php`: **14 passed, 0 failed, 0 skipped, 616 assertions**.
- Regression selection `PayrollReadinessTest` + `PayrollLifecycleTest` + `PayrollCalculationPipelineTest` + `PayrollSchemaTest` + `ReadOnlyAccessTest`: **64 passed, 0 failed, 0 skipped, 1240 assertions**.
- Full suite `C:\tools\php84\php.exe artisan test`: **496 passed, 0 failed, 0 skipped, 6,624 assertions** (418,252 ms); G01–G20 PASS, synthetic golden total checksum `2e7ea6e1a7ce22b0f7e67cdad710194668fe74926eda1934304570756d848d35`.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on all 11 touched PHP paths + `PayrollWorkspaceTest.php` + the 3 shared updated test files: **passed**.
- Route snapshot `scripts/refactor/route-snapshot.php` to session temp path: **Wrote 102 routes**; baseline diff exactly the 10 §9 `payroll.*` routes; baseline refreshed to 102.
- `C:\tools\php84\php.exe scripts\refactor\route-verify.php`: `All route actions resolve.`
- `C:\tools\php84\php.exe artisan assets:css` rebuilt `public/css/app.css`; `assets:css --check`: `public/css/app.css is up to date.`
- §16 greps: `rg -n "::query|::where|DB::" resources/views/payroll` → no matches (exit 1); `rg -n "national_id|insurance_number|bank_account|sheba" resources/views/payroll` → no matches (exit 1); all 10 route names present in `routes/modules/payroll.php`.
- `git diff --check`: exit 0.

## Deviations / spec interpretations

Logged in `docs/plan/12_SPEC_CHANGES.md` (S09 build clarifications):
- Shared integration expectations advance for additive owner-only `payroll.approve` and 10 routes: permission totals 26, route baseline 102, `ParallelSafetyTest`/`PayrollReadinessTest` counts, and `PayrollLifecycleTest` revokes the owner role's default grant before its existing owner-without-permission denial assertion (then restores the direct grant).
- All transition forms render hidden `expected_version = $run->version` including supersede; S08 `supersede(PayrollRun, User)` has no expected-version parameter and is called with its existing signature; successful supersede redirects to the original locked run show with exact flash, successor link, and old checksum visible. Reviewed void form is gated by `payroll.manage` to avoid showing forbidden buttons to view-only users.
- All POST forms include `@csrf` and `@method('POST')` per §9 line 83 (forms already use `method="POST"`).
- Missing pack/basis/preflight reads fail closed to visible Persian read-error notices on the detail screen (no 500), without inventing legal values or PII.
- §7 line 58 names `PreflightService::check` in `show`; the detail read model instead loads the run's persisted `PayrollPreflightIssue` rows and `BasisService::current` (§6 rule 5/§10), leaving `PreflightService` for `acknowledgeWarning` only (clarification #5).
