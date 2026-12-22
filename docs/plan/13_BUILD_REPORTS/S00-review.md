# S00 review — Parallel-safety shared-file split

Reviewer: fresh read-only reviewer (did not build S00) · Date: 2026-12-22
Verdict: **PASS** (0 findings)

## Findings

| file:line | spec section | expected | actual | fix |
|---|---|---|---|---|
| none | — | — | — | — |

## Reviewed spec corrections

All 9 entries in `docs/plan/12_SPEC_CHANGES.md` (dated 2026-12-22) were checked against `git diff docs/plan/03_SLICES/S00-parallel-safety.md` and the baseline code, and are valid corrections rather than builder scope creep:

1. `hr` base grant count 14 → 13: baseline 13 grants match `00BasePermissionsSeeder.php:37-44` and observed count 13.
2. Spatie `Role::findOrFail($role)` → `Role::findByName($role, 'web')`: matches Spatie API; used in `00BasePermissionsSeeder.php:70`, test helpers, and corrected domain-slice specs.
3. Permission loader prefix `/^[0-9]+_/` → `/^[0-9_]+/` and loader-convention class naming: matches `RolesAndPermissionsSeeder.php:24` and `00BasePermissionsSeeder.php:10`; `require_once` precedes `$this->call()`.
4. Demo loader class naming strips leading digits/underscores: matches `DemoDataSeeder.php:47`; required for `990OrderDemoSeeder.php` → `OrderDemoSeeder`.
5. `ContractDemoSeeder` `whereDate()` pre-check for date-cast natural keys on SQLite: matches `ContractDemoSeeder.php:24-42`; seeding twice kept all counts at 1/2/6/2/1.
6. `$activeEmployees` remains defined in `dashboard.blade.php:12` before the metric band; `00-onboarding.blade.php:2` also carries the extracted block verbatim.
7. Temp filenames normalized to `990*`/`991*` and plural `*PermissionsSeeder.php`: matches `ParallelSafetyTest.php` and no probes remain.
8. §16 audit-bell grep pattern supports dot/slash include form: exact grep output matched `@include('partials.shell.audit-bell')`.
9. Onboarding `@php` baseline line reference 13–25: matches `git show HEAD` diff; no code impact.

`docs/plan/06_OWNERSHIP_MAP.md` S00 rows and the 12-path §14 list were confirmed against `git status --porcelain`.

## Command evidence

### §16 item 1 — S00 test file

`C:\tools\php84\php.exe artisan test tests/Feature/ParallelSafetyTest.php`

```json
{"tool":"phpunit","result":"passed","tests":8,"passed":8,"assertions":167,"duration_ms":7368}
```

`--testdox` lists all 8 §12 names and `OK (8 tests, 167 assertions)`:

1. `test_base_roles_keep_exact_permission_grants_and_roles_seeder_is_idempotent`
2. `test_permission_seeders_load_sorted_and_grant_additively_without_sync_permissions`
3. `test_demo_data_seeder_runs_ordered_domain_seeders_then_remaining_sorted_files`
4. `test_demo_seeders_are_idempotent_and_employees_use_set_national_id_without_pii_mass_assignment`
5. `test_public_route_loader_runs_sorted_outside_auth_while_module_routes_stay_inside`
6. `test_layout_includes_sorted_nav_partials_guarded_by_shell_user`
7. `test_audit_bell_partial_is_extracted_and_renders_unchanged_for_authenticated_shell`
8. `test_dashboard_globs_sorted_sections_with_existing_variables_and_time_nav_links_are_wired` (wiring assertion, passed)

Temp probes: no `990*`/`991*` files remained under `database/seeders`, `routes`, `resources/views`, `storage/framework`, or `tests` after the runs.

### §16 item 2 — full suite and baseline

`C:\tools\php84\php.exe artisan test`

```json
{"tool":"phpunit","result":"failed","tests":279,"passed":277,"assertions":2070,"duration_ms":169845,"failed":1,"skipped":1}
```

- Only failure: `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` at `tests/Feature/LeaveTest.php:506` (known S01 baseline).
- Known skip remains: `PayrollSchemaTest` standalone run → `{"tool":"phpunit","result":"passed","tests":10,"passed":9,"assertions":45,"duration_ms":4729,"skipped":1}`; skip is `markTestSkipped('One active run per company/period is enforced by W2-PAY-05 PayrollRunService.')` at `tests/Feature/PayrollSchemaTest.php:254-259`.
- Synthetic golden total checksum unchanged: `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`.
- Baseline test files have no working-tree modifications.

### §16 item 3 — lint, style, CSS

- `C:\tools\php84\php.exe -l` on all 9 touched/new PHP files (`RolesAndPermissionsSeeder.php`, `Permissions/00BasePermissionsSeeder.php`, `DemoDataSeeder.php`, four `Demo/*DemoSeeder.php`, `routes/web.php`, `ParallelSafetyTest.php`): `No syntax errors detected` for each.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on those same 9 files: `{"tool":"pint","result":"passed"}`.
- `C:\tools\php84\php.exe artisan assets:css --check`: `public/css/app.css is up to date.`

### §16 item 4 — seeding on temporary SQLite only (`.env` MySQL never touched)

Ran with `DB_CONNECTION=sqlite`, `DB_DATABASE=C:\Users\porya\AppData\Local\Temp\opencode\s00-review.sqlite`, `--database=sqlite`:
`migrate:fresh --seed`, then `db:seed` twice, then `db:seed --class='Database\Seeders\RolesAndPermissionsSeeder'` twice. All succeeded (exit 0 on final runs); final counts:

```json
{"companies":1,"branches":2,"departments":2,"positions":3,"employees":6,"users":3,"allowance_types":2,"contracts":6,"contract_allowances":2,"salary_changes":1,"pay_periods":1,"import_batches":1,"system_seeded_audits":1,"roles":3,"permissions":20,"grants_owner":20,"grants_accountant":8,"grants_hr":13,"total_grants":41}
```

No duplicate rows or grants after repeated seeding. Temporary SQLite/bootstrap files were removed.

### §16 item 5 — route snapshot / verify

- `C:\tools\php84\php.exe scripts\refactor\route-snapshot.php <temp>` → `Wrote 81 routes`.
- Byte comparison against `docs/refactor/baseline/routes.txt`: `baseline_bytes=6010 snapshot_bytes=6010`, `byte_identical=True`, `route_count=81` (none added; order preserved).
- `C:\tools\php84\php.exe scripts\refactor\route-verify.php` → `All route actions resolve.`

### §16 item 6 — required greps and scope checks

- Loader grep matched exactly the expected locations:
  - `resources/views/layouts/app.blade.php:182` nav partial glob
  - `resources/views/layouts/app.blade.php:240` `@include('partials.shell.audit-bell')`
  - `resources/views/dashboard.blade.php:86` dashboard section glob
  - `routes/web.php:40` `routes/public/*.php` glob
- `rg -n "syncPermissions" database/seeders` → only `database/seeders/Permissions/00BasePermissionsSeeder.php:71`.
- `rg -n "national_id_encrypted|national_id_hash|national_id_last4" database/seeders/Demo` → no matches (exit 1); same grep across all of `database/seeders` → no matches. `Employee` `$fillable` (`app/Models/Employee.php:21-35`) excludes PII columns; `EmployeeDemoSeeder.php:72-85` uses fillable fields + `setNationalId()`.
- `rg -n "::query|::where|DB::" resources/views/dashboard/sections resources/views/partials/shell/audit-bell.blade.php` → no matches (exit 1); same pattern across `dashboard.blade.php`/`layouts/app.blade.php` → no matches. `resources/views/partials/nav/` is absent, so `glob(...) ?: []` is exercised safely by all rendered tests.
- `rg -n "revoke|delete|syncPermissions|givePermissionTo" database/seeders/Permissions` → only `00BasePermissionsSeeder.php:71` `syncPermissions`; no `revoke`/`delete`.
- `resources/views/partials/shell/audit-bell.blade.php` and `dashboard/sections/00-onboarding.blade.php` are verbatim extractions (diff shows only dedent); audit-bell labels match spec; nav links at `layouts/app.blade.php:118-129` have exact labels `تعطیلات رسمی`/`هفتهٔ کاری`, icons `calendar`/`clock`, `title` equal to label, routeIs active states, and `$shellUser?->can('time.view')` guard.
- No new inline `<script>`, `<style>`, or `style=` added by the diff; the one `style="inline-size: {{ $progress }}%;"` in `00-onboarding.blade.php:31` is pre-existing markup moved verbatim from HEAD per §10.
- No CSS/JS/migration/model/factory/controller/service/permission/route files added or modified; `Map/base.php` still has `'system.seeded' => 'بارگذاری دادهٔ نمونه'`; `DatabaseSeeder.php`, `BuildCss.php`, `AuditMap.php`, `routes/modules/*.php` untouched.
- Ownership `git status --porcelain`: exactly the 12 §14 paths (7 seeders, `routes/web.php`, 2 layout/view files, 2 extracted partials) plus `tests/Feature/ParallelSafetyTest.php`, the integrator spec-correction docs/report, and no other application changes.
- `C:\tools\php84\php.exe scripts\ops\ops.php lint` → `ops lint: OK`.

### Manual checklist note

Interactive browser click-through was not performed in this read-only review. The automated shell/dashboard render assertions cover the bell popover strings, nav ordering/guards, time link hrefs/titles, onboarding-before-sections render order, and dashboard variables; `time.view` is present in all three base role grant sets (owner 20, accountant 8, hr 13), and `User` hashes `password` so seeded `Demo!1405` users remain active/role-assigned.
