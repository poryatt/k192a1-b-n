# S02 review — Organization setup completion & onboarding

Date: 2026-12-22 · Reviewer: fresh read-only reviewer · Base: `4543171` (S01 merged) · Worktree: uncommitted S02 slice

## Verdict

**PASS** — 0 findings.

Every line of spec §16 verified with command output; every §12 test method exists with the exact name and passes; wiring assertions pass; §14 ownership and §15 Must-NOT constraints respected; exact Persian strings/copy and audit labels match; routes are byte-identical (81).

## Findings

| # | file:line | spec section | expected | actual | fix |
|---|---|---|---|---|---|
| — | — | — | — | none | — |

## Acceptance checklist (§16) evidence

| §16 item | Result |
|---|---|
| `OrganizationCompletionTest.php` | **22 passed, 0 failed**, 337 assertions (`{"tool":"phpunit","result":"passed","tests":22,"passed":22,"assertions":337,...}`) |
| Related suite (OrganizationTest, OrganizationDeletionTest, CompanyOnboardingTest, DashboardAndAuditTest, ReadOnlyAccessTest, EndToEnd/CoreFlowTest) | **passed**, 28 tests, 28 passed, 279 assertions, 0 failures/skips |
| Full suite `artisan test` | **passed**, 326 tests, 325 passed, **1 skipped**, 0 failures, 2731 assertions; golden checksum `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee` unchanged. S01 baseline 304 + 22 = 326. Only `markTestSkipped` in `tests/` is pre-existing `PayrollSchemaTest.php:256` (SKIP-1); `--filter=PayrollSchemaTest` → 10 tests, 9 passed, 1 skipped. |
| Pint on touched files (8 app PHP files + 2 test files) | `{"tool":"pint","result":"passed"}` |
| `php -l` on all 10 touched/new PHP files | `No syntax errors detected` for each |
| `artisan assets:css --check` | `public/css/app.css is up to date.` |
| Route snapshot vs `docs/refactor/baseline/routes.txt` | `Wrote 81 routes`; `git diff --no-index --stat` exit 0 (empty diff); identical SHA-256 `C5848259D714731A949FF477726BB1FEDCBB1D904156F058FE79168ADA9F5D62`; 81 lines both |
| `scripts/refactor/route-verify.php` | `All route actions resolve.` |
| Grep proofs | `onboarding\.create` in `home.blade.php` → 1 match (`:20`); `مشاهدهٔ سازمان` in `settings/users/create.blade.php` → 2 matches (`:160` HR + `:161` unchanged accountant — see note 1); `گام بعدی — هنوز پیاده نشده است` in `resources/views/dashboard` → 0; `Branch::query()->create\|User::query()->create` in `OnboardingController` → 0; `واحد مرکزی` in `OrganizationService.php` → 1 (`:269`); `DB::\|AuditLog::` in both touched controllers → 0 |
| Manual/code inspection | Onboarding creates 2 units via service (HQ «دفتر مرکزی»/`HQ`, root «واحد مرکزی»), min-two enforced, Persian error bag `organization`, parent selectors/column present, HR guide + home/dashboard copy exact, company Persian digits normalized to Latin and audited atomically with rollback. |

## W4 reviewer checklist

- **§12 tests**: exact 22 method names matched programmatically against spec (`spec tests: 22, code tests: 22`); all pass. Wiring assertions `test_onboarding_creates_two_organization_units_and_emits_service_audit_events` (DB rows, 4 audit events, owner login/last_login_at) and `test_home_links_guests_to_onboarding_and_authenticated_users_are_redirected` (home HTML contains `route('onboarding.create')` + «ایجاد شرکت») pass.
- **Ownership (§14/§15)**: changed files = 12 §14 application paths + `tests/Feature/OrganizationCompletionTest.php` (new) + `tests/Feature/OrganizationDeletionTest.php` (+2 setup `Branch::factory()->count(2)` lines only; assertions unchanged) + `docs/plan/13_BUILD_REPORTS/S02-builder.md`. No new routes/permissions/roles/dependencies/CSS; old migrations, `OrganizationController.php`, `OnboardingRequest.php`, `Department.php`, `Company.php`, `CompanyPolicy.php`, `settings/company.blade.php`, `onboarding.blade.php`, `routes/*`, seeders untouched.
- **Persian strings/audit payloads**: §8 FormRequest/Service messages, §10 exact copy (home intro/ready/missing, HR paragraph, dashboard hint), §11 audit labels (`name`, `national_id`, `insurance_no`, `default_department`) verified exact against spec; existing labels/actions/entities unchanged. Audit payload keys match §7 for all 11 actions; `AuditMap` has labels for every emitted field (including `user.created` in `users.php` and `tax_no` already in `organization.php`).
- **Authorize/policy**: `StoreDepartmentRequest`/`UpdateDepartmentRequest` `authorize()` = `$this->user()?->can('organization.manage') ?? false`; `UpdateCompanyRequest::authorize()` unchanged (user + company + `$user->can('update', $company)`) matching `CompanyPolicy::update`; `CompanySettingsController@edit` uses `authorize('update', $company)`; OrganizationController delete guards unchanged.
- **Controllers thin**: 0 `DB::`/`AuditLog::` in `OnboardingController` and `CompanySettingsController`; login/session regenerate after service transaction; no inline creation queries on onboarding.
- **Routes §9**: snapshot byte-identical to baseline, 81 routes; onboarding middleware `web,auth,active,guest` with `throttle:5,1` on POST; organization/settings rows match §9.
- **No inline JS/CSS added**: added-line grep for `<script`, `<style`, `style=`, event handlers in `resources/views` diff → 0 matches. Existing `<script>` (`organization/index.blade.php:9`) and `style` (`00-onboarding.blade.php:31`) are pre-existing/untouched.
- **DB/invariants**: migration adds RESTRICT FKs (`departments.branch_id/parent_id`, `employees.branch_id/department_id/position_id`), virtual `parent_key = coalesce(parent_id,0)` + unique `departments_company_name_parent_key_unique`, correct down(); tests prove FK restriction (incl. parent/branch referenced by department) and root/sibling DB unique. Min-two counts branches+departments, excludes positions, refuses delete at ≤2, allows delete when 2 remain; guards preserved; audit inside transaction; rollback on audit failure; parent same-company/self/descendant rules enforced in request + service; name uniqueness enforced in request + service under lock + DB.
- **No tests weakened/skipped/deleted**: only `PayrollSchemaTest` pre-existing skip remains.

## Accepted spec interpretations / reviewer notes

1. **§16 grep count vs §10 copy**: §16 says `rg "مشاهدهٔ سازمان" resources/views/settings/users/create.blade.php` → 1 match, but it yields 2 because the unchanged accountant paragraph also contains «مشاهدهٔ سازمان» (required unchanged by §10). The HR paragraph is exact; accepted spec grep-count inconsistency.
2. **§4 no-role visibility vs `@guest`**: §4's table lists the guest onboarding link as visible to no-role, while its enforcement column and §10 mandate Blade `@guest`. Implementation and tests follow §10 (`@guest` hides it for any authenticated user); accepted.
3. **`UpdateDepartmentRequest` partial payloads**: when `parent_id` is absent, the sibling/root `unique` rule falls back to the department's existing `parent_id`; submitted values use the literal §8 rule, and the service also checks uniqueness under lock. Accepted interpretation (builder note).
4. **Service parent errors**: besides the §8 descendant message, the service reuses the exact §8 FormRequest messages for self-parent and foreign/missing parent (`parent_id` validation errors). No new strings; accepted.
5. **`UpdateCompanyRequest` optional fields**: `prepareForValidation()` merges `registration_no`/`insurance_no`/`tax_no` as `null` when absent/blank, exactly as §8 states; with normal full form submissions this is the intended blank-to-null normalization, and `updateCompany()` still allowlists only the five validated keys. Accepted.
6. **`docs/ops/ROADMAP.md`**: working tree contains the S02 status cell update (`specd` → `review`), an orchestrator/ops state edit per BUILD_MASTER_PROMPT §1.5/W1/W4, not a slice code deliverable. No other stray paths; no temp files left in repo.
7. **Pint file count**: §16 text says "7" but lists 8 paths; all 8 were checked plus both tests and pass.
