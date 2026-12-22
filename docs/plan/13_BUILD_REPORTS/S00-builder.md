# S00 builder report — Parallel-safety shared-file split

Date: 2026-12-22 · branch: `feature-build` · base commit: `fe835b8`

## Files created/modified (all within S00 §14 ownership + S00 test)

Created:
1. `database/seeders/Permissions/00BasePermissionsSeeder.php` — `Database\Seeders\Permissions\BasePermissionsSeeder`, exact 20 base permissions and exact baseline 20/8/13 `syncPermissions` grants, cache clear before/after, no role creation.
2. `database/seeders/Demo/OrganizationDemoSeeder.php` — extracted company, branches, departments, positions, users, `system.seeded` audit; all `firstOrCreate` on natural keys; PII-free.
3. `database/seeders/Demo/EmployeeDemoSeeder.php` — extracted six employees; existing rows left untouched; new rows instantiate fillable fields, call `setNationalId($nationalId)`, save.
4. `database/seeders/Demo/ContractDemoSeeder.php` — extracted allowance types, six contracts, two contract allowances, one salary change; `firstOrCreateOnDate()` pre-checks date-cast natural keys with `whereDate()` to stay idempotent on SQLite.
5. `database/seeders/Demo/TimeDemoSeeder.php` — extracted pay period and attendance import (10 days × active employees via `AttendanceImportService::importContents` only when no batch exists).
6. `resources/views/partials/shell/audit-bell.blade.php` — verbatim 58-line `.notif` decomposition from HEAD layout (dedented comparison identical).
7. `resources/views/dashboard/sections/00-onboarding.blade.php` — verbatim onboarding `@php` + readiness card from HEAD dashboard (80 lines, dedented comparison identical).
8. `tests/Feature/ParallelSafetyTest.php` — all 8 S00 §12 test methods, exact names.

Modified:
9. `database/seeders/RolesAndPermissionsSeeder.php` — roles via `Role::findOrCreate($role, 'web')`, sorted `Permissions/*PermissionsSeeder.php` glob + `require_once` + `/^[0-9_]+/` prefix strip + `$this->call($class)`, cache clear before/after.
10. `database/seeders/DemoDataSeeder.php` — four ordered demo seeders via class imports/calls, then sorted remaining `Demo/*DemoSeeder.php` skipping those four by basename/realpath, `require_once` + stripped class name call; no model imports/data.
11. `routes/web.php` — sorted `routes/public/*.php` `require` loop added after existing groups and outside `guest`/`auth,active`; existing module glob unchanged.
12. `resources/views/layouts/app.blade.php` — extracted `.notif` block replaced by single `@include('partials.shell.audit-bell')` before theme toggle; added guarded «تعطیلات رسمی» and «هفتهٔ کاری» links after attendance; added sorted `partials/nav/*.blade.php` include before `</nav>`.
13. `resources/views/dashboard.blade.php` — onboarding block replaced by sorted section loader inside `<div class="dashboard-main dashboard-side">` before existing `.dashboard-side`; parent keeps `$activeEmployees` for the metric band.

No files outside S00 ownership were edited except integrator spec corrections recorded in `docs/plan/12_SPEC_CHANGES.md` (BUILD §3 principle 1) and this report.

## Tests written

All in `tests/Feature/ParallelSafetyTest.php` (`RefreshDatabase`, `InteractsWithTenancy`), exact S00 §12 names:
1. `test_base_roles_keep_exact_permission_grants_and_roles_seeder_is_idempotent`
2. `test_permission_seeders_load_sorted_and_grant_additively_without_sync_permissions`
3. `test_demo_data_seeder_runs_ordered_domain_seeders_then_remaining_sorted_files`
4. `test_demo_seeders_are_idempotent_and_employees_use_set_national_id_without_pii_mass_assignment`
5. `test_public_route_loader_runs_sorted_outside_auth_while_module_routes_stay_inside`
6. `test_layout_includes_sorted_nav_partials_guarded_by_shell_user`
7. `test_audit_bell_partial_is_extracted_and_renders_unchanged_for_authenticated_shell`
8. `test_dashboard_globs_sorted_sections_with_existing_variables_and_time_nav_links_are_wired` (wiring assertion)

All temp files use unique `990*`/`991*` names and are removed in `finally`; no temporary probe files remain on disk after the run.

## Verification output

- `C:\tools\php84\php.exe -l` on all 8 touched PHP files + test: `No syntax errors detected` for each.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on all touched PHP files + test: `{"tool":"pint","result":"passed"}`.
- `C:\tools\php84\php.exe artisan test tests/Feature/ParallelSafetyTest.php`: `passed`, 8 tests, 167 assertions, 0 failed/errors/skipped, 9,958 ms (final run after temp-file rename).
- Full suite (before the test-only temp rename; code unchanged): `279` tests, `277` passed, `1` failed (`Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only`, `tests/Feature/LeaveTest.php:506`, known S01 baseline failure), `1` skipped (known `PayrollSchemaTest` S08 skip), `2070` assertions, `133970` ms; synthetic golden checksum unchanged `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`. Full suite rerun required at integration after test rename.
- `C:\tools\php84\php.exe artisan assets:css --check` → `public/css/app.css is up to date.`
- `C:\tools\php84\php.exe scripts\refactor\route-snapshot.php <tmp>` → `Wrote 81 routes`; byte comparison with `docs/refactor/baseline/routes.txt` → identical (6010 bytes both).
- `C:\tools\php84\php.exe scripts\refactor\route-verify.php` → `All route actions resolve.`
- Seeding on temporary SQLite DB (never `.env` DB): `migrate:fresh --seed` succeeded with 1 company, 2 branches, 2 departments, 3 positions, 6 employees, 3 users, 2 allowance types, 6 contracts, 2 contract allowances, 1 salary change, 1 pay period, 1 attendance import batch, 1 `system.seeded` audit, 3 roles, 20 permissions, 41 role grants (owner 20, accountant 8, hr 13). Running `db:seed` twice and `db:seed --class='Database\Seeders\RolesAndPermissionsSeeder'` twice left all counts and grants identical (no duplicates).
- §16 greps confirmed: loader patterns match; `syncPermissions` only in `00BasePermissionsSeeder.php`; no `national_id_encrypted|national_id_hash|national_id_last4` in `database/seeders/Demo`; no `::query|::where|DB::` in extracted views; no temp probe files remain.
- `C:\tools\php84\php.exe scripts\ops\ops.php lint` → `ops lint: OK`.

## Deviations / spec changes

No feature deviation. Spec corrections (all logged in `docs/plan/12_SPEC_CHANGES.md`): hr base grant count 14→13; Spatie `Role::findByName($role, 'web')` instead of invalid `Role::findOrFail($role)`; prefix regex `/^[0-9_]+/` and loader-convention class naming for permission/demo seeders; date-cast `whereDate()` idempotency helper; parent `$activeEmployees` definition retained; test temp filenames plural/990-series; §16 grep pattern; onboarding line reference 13–25.

## Notes

- `composer dump-autoload` succeeds and emits a PSR-4 warning for `BasePermissionsSeeder` in `00BasePermissionsSeeder.php`; this is inherent to the mandated numeric-prefix file name and is handled by `require_once` in `RolesAndPermissionsSeeder` (documented in `12_SPEC_CHANGES.md`).
- No tests weakened, skipped, or deleted; baseline `LeaveTest.php:506` failure (S01) and `PayrollSchemaTest` skip (S08) remain untouched.
