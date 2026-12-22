# S02 builder report — Organization setup completion & onboarding

Date: 2026-12-22 · branch: `feature-build` · base commit: `4543171` (S01 merged at `4543171`, S00 at `52242c1`)

Built directly by the integrator fallback (continuing the S01 fallback pattern while builder sub-agents were unavailable on the free provider tier).

## Files created/modified (all within S02 §14 ownership + allowed test edits/report)

Created application files:
1. `database/migrations/2026_12_20_020100_harden_organization_constraints.php` — converts FK deletes on `departments.branch_id/parent_id` and `employees.branch_id/department_id/position_id` to `restrictOnDelete`; adds virtual `departments.parent_key = coalesce(parent_id, 0)` and unique `departments_company_name_parent_key_unique (company_id, name, parent_key)`; `down()` restores `nullOnDelete` and drops the unique/column. Old migrations untouched.

Modified application files:
2. `app/Services/Organization/OrganizationService.php` — injects `UserService`; wraps all branch/department/position/company/onboarding writes in `DB::transaction` with `lockCompany()` row lock and in-transaction `AuditLog::record`; adds minimum-two-unit invariant for branch/department deletion (`unitCount()` branches+departments, positions excluded); parent company/self/descendant validation and root/sibling name uniqueness check under lock (`ValidationException` with §8 Persian messages); department audit payloads include `parent_id`; adds `updateCompany()` with company/companyId mismatch `AuthorizationException`, allowlisted before/after audit, transaction rollback on audit failure; adds `onboardCompany()` single transaction creating company, HQ branch «دفتر مرکزی»/`HQ`, root department «واحد مرکزی» (`branch_id=HQ.id,parent_id=null`), owner via `UserService::create(role=owner)`, owner `last_login_at`, and `company.onboarded` audit payload `{name,national_id,registration_no,owner_user_id,default_branch:{name,code},default_department:{name}}`.
3. `app/Http/Requests/Organization/StoreDepartmentRequest.php` — trims `name`; adds `parent_id` rules (`nullable|integer`, same-company `exists`), parent-scoped sibling/root `unique`, integer+exists `branch_id`, and exact §8 Persian messages.
4. `app/Http/Requests/Organization/UpdateDepartmentRequest.php` — same trim/rules/messages; unique ignores current department; `parent_id` adds `Rule::notIn([$department->id])`; sibling uniqueness uses the submitted parent (or existing parent when the field is absent).
5. `app/Http/Requests/Settings/UpdateCompanyRequest.php` — normalizes `name` trimmed, `national_id` via `Digits::compact`, optional numbers via `Digits::toLatin(trim(...))` or `null`; enforces `^\d{10,11}$` structural national ID, unique ignoring own company, nullable max lengths, and exact §8 Persian messages.
6. `app/Http/Controllers/Settings/CompanySettingsController.php` — injects `OrganizationService`; delegates update to `updateCompany($company->id, $company, $request->validated())`; keeps success flash «اطلاعات شرکت ذخیره شد.»; no `DB::`/`AuditLog::`.
7. `app/Http/Controllers/Auth/OnboardingController.php` — injects `OrganizationService`; replaces inline Company/Branch/User/AuditLog creation with `onboardCompany($request->validated())`; logs owner in and regenerates session after the service call; keeps existing dashboard redirect and flash «شرکت ایجاد شد و شما به‌عنوان مالک وارد شدید.».
8. `app/Support/Audit/Map/organization.php` — adds fields `name`, `national_id`, `insurance_no`, `default_department` only; actions/entities unchanged.
9. `resources/views/organization/index.blade.php` — department add/edit forms gain «واحد والد» select (`name="parent_id"`, blank option «بدون واحد والد», edit excludes current department, inline `.field__error`), table gains «واحد والد» column with parent name or «—», edit `colspan` 3→4; all existing labels/buttons/confirm strings unchanged.
10. `resources/views/home.blade.php` — adds `@guest` «ایجاد شرکت» link to `onboarding.create` inside `.home-hero__actions`; updates status intro to exact §10 text; moves F03 «قرارداد و مزایای تاریخ‌دار» and F04–F05 «حضور و مرخصی» from missing list to ready list with check icons; missing hint and non-production warning unchanged.
11. `resources/views/settings/users/create.blade.php` — replaces only the HR paragraph with the exact §10 «مشاهدهٔ سازمان …» copy.
12. `resources/views/dashboard/sections/00-onboarding.blade.php` — contract step keeps title and gains hint «قرارداد و مزایای تاریخ‌دار در نسخهٔ نمونه پیاده‌سازی شده است», `done => true`, `url => null`.

Allowed test files:
13. `tests/Feature/OrganizationCompletionTest.php` (new) — all 22 §12 test methods with exact names.
14. `tests/Feature/OrganizationDeletionTest.php` — adds `Branch::factory()->count(2)` setup rows in the two successful-delete tests so ≥2 units remain after delete; assertions/403/404/audit checks unchanged.

No routes, route names, permissions, roles, CSS, configs, seeders, old migrations, `OrganizationController`, `OnboardingRequest`, `routes/modules/onboarding.php`, `Department.php`, or `Company.php` were edited. No new dependency, legal rate, checksum, or view files.

## Tests written

`tests/Feature/OrganizationCompletionTest.php` (`RefreshDatabase`, `InteractsWithTenancy`), exact §12 names:
1. `test_onboarding_creates_two_organization_units_and_emits_service_audit_events` (wiring: DB rows, HQ branch, root department, owner login/last_login_at, four audit events)
2. `test_home_links_guests_to_onboarding_and_authenticated_users_are_redirected` (wiring: home HTML has `route('onboarding.create')` and «ایجاد شرکت», authenticated hides link and redirects GET/POST)
3. `test_onboarding_validation_and_guest_throttle_contract_remain_intact`
4. `test_minimum_two_units_blocks_deleting_last_branch_or_department`
5. `test_minimum_two_units_allows_delete_when_two_units_remain_after`
6. `test_minimum_two_units_counts_branches_and_departments_but_not_positions`
7. `test_department_parent_must_belong_to_same_company`
8. `test_department_can_be_created_and_reparented_within_company`
9. `test_department_parent_cannot_be_self_or_descendant`
10. `test_department_name_uniqueness_per_parent_including_roots` (request + service + direct DB unique)
11. `test_same_department_name_allowed_under_different_parents`
12. `test_database_restricts_deleting_organization_entity_referenced_by_employee`
13. `test_company_identity_update_normalizes_digits_and_rejects_invalid_national_id`
14. `test_company_identity_update_rejects_duplicate_identifiers_with_persian_messages`
15. `test_company_identity_update_is_audited_with_allowlisted_before_after`
16. `test_company_identity_update_rolls_back_when_audit_write_fails`
17. `test_non_owner_roles_cannot_update_company_identity`
18. `test_other_company_department_and_position_updates_return_not_found`
19. `test_hr_and_accountant_cannot_manage_or_delete_organization_entities`
20. `test_organization_index_exposes_department_parent_selector_and_column`
21. `test_hr_role_guide_and_home_status_copy_are_consistent`
22. `test_dashboard_contracts_step_copy_marks_shipped_prototype`

## Verification output

- `C:\tools\php84\php.exe -l` on all 8 touched/new application PHP files plus 2 test files: `No syntax errors detected` for each.
- `C:\tools\php84\php.exe artisan test tests/Feature/OrganizationCompletionTest.php`: passed, 22 tests, 337 assertions.
- `C:\tools\php84\php.exe artisan test tests/Feature/OrganizationTest.php tests/Feature/OrganizationDeletionTest.php tests/Feature/CompanyOnboardingTest.php tests/Feature/DashboardAndAuditTest.php tests/Feature/ReadOnlyAccessTest.php tests/Feature/EndToEnd/CoreFlowTest.php`: passed, 28 tests, 279 assertions.
- Full suite: 326 tests, 325 passed, 1 skipped (pre-existing `PayrollSchemaTest` S08 skip), 0 failures, 2731 assertions; golden checksum `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee` unchanged.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on all 8 touched/new application PHP files and both test files: passed (`{"tool":"pint","result":"passed"}`).
- `C:\tools\php84\php.exe artisan assets:css --check`: `public/css/app.css is up to date.`
- Route snapshot temp compare vs `docs/refactor/baseline/routes.txt`: 81 routes, 6010 bytes each, byte-identical.
- `C:\tools\php84\php.exe scripts\refactor\route-verify.php`: `All route actions resolve.`
- Grep proofs: `onboarding.create` in `home.blade.php` 1 match; `مشاهدهٔ سازمان` in `settings/users/create.blade.php` 2 matches (HR line + existing accountant line; HR replacement exact); `گام بعدی — هنوز پیاده نشده است` in `resources/views/dashboard` 0 matches; inline `Branch::query()->create|User::query()->create` in `OnboardingController` 0 matches; `واحد مرکزی` in `OrganizationService.php` 1 match; `DB::|AuditLog::` in both touched controllers 0 matches.

## Deviations / spec interpretations

- None requiring a spec change. `UpdateDepartmentRequest` falls back to the existing parent for its sibling-uniqueness rule when `parent_id` is absent from a partial update payload; submitted values always use the literal §8 rule.
- Existing partial company-update callers (e.g. `DashboardAndAuditTest` sending only `name` + `national_id`) continue to pass: `UpdateCompanyRequest::prepareForValidation()` normalizes the optional nullable fields as §8 requires and `OrganizationService::updateCompany()` audit payloads include only the validated keys present in `$data` (unvalidated `timezone`/`status` are never applied or audited).
- No tests weakened, skipped, or deleted; `PayrollSchemaTest` skip untouched.

## Notes

- Route snapshot temp path was outside the repo (`C:\Users\porya\AppData\Local\Temp\opencode\routes-s02.txt`); no untracked temp files left in the working tree.
