# S00 — Parallel-safety shared-file split (R3)

## 1. Goal (≤5 lines) and ledger IDs covered
Make the shared files safe for parallel slices before any feature slice: split base permissions/roles and synthetic demo seeders into additive per-domain files, extract the audit bell and dashboard onboarding into partials, add sorted glob loaders for nav/dashboard partials and `routes/public/*.php`, and add the missing time/holidays/workweek nav links. No feature logic, no new routes/tables/permissions/CSS/JS.
Ledger IDs covered: L-162 (sidebar navigation adds the missing holidays/workweek links and the nav partial loader). This split also enables the collective rows L-208/L-228 assigned to S01–S19; S00 does not claim their feature outcomes.

## 2. Status now: existing code to KEEP / MODIFY / DELETE (paths + reason)
| Path | Action | Evidence / reason |
|---|---|---|
| `database/seeders/RolesAndPermissionsSeeder.php` | MODIFY | Single hard-coded array creates 20 perms and calls `syncPermissions` for owner/accountant/hr; slices cannot add permissions without editing this shared file. |
| `database/seeders/Permissions/00BasePermissionsSeeder.php` | CREATE | No `Permissions/` folder; base grants move here (numeric prefix loads first; class `BasePermissionsSeeder`). |
| `database/seeders/DemoDataSeeder.php` | MODIFY | 263 lines mixing company/org/users, employees (lines 77–104), contracts/allowances (124–224), attendance import (226–258) and `system.seeded` audit (260–263); parallel slices would collide. |
| `database/seeders/Demo/{Organization,Employee,Contract,Time}DemoSeeder.php` | CREATE | Extract the existing demo rows unchanged into four per-domain seeders; no `Demo/` folder exists. |
| `routes/web.php` | MODIFY | Only `routes/modules/*.php` glob inside `auth,active` (lines 33–37); no loader for public/device routes outside auth. |
| `resources/views/layouts/app.blade.php` | MODIFY | Sidebar nav is hard-coded (lines 97–169) with no nav partial loader and no holidays/workweek links; audit bell markup inline (224–281); every slice would edit it. |
| `resources/views/partials/shell/audit-bell.blade.php` | CREATE | No `partials/shell/` folder; extracts the exact existing notif popover for S01 handoff. |
| `resources/views/dashboard.blade.php` | MODIFY | Hard-codes onboarding `@php` setup + readiness card (lines 13–25, 97–162) and has no section loader; S02/S12 would collide. |
| `resources/views/dashboard/sections/00-onboarding.blade.php` | CREATE | No `dashboard/sections/` folder; holds the extracted onboarding block (S02 handoff). |
| `database/seeders/DatabaseSeeder.php`, `app/Console/Commands/BuildCss.php`, `app/Support/Audit/AuditMap.php` | KEEP | `DatabaseSeeder` already calls `RolesAndPermissionsSeeder` then `DemoDataSeeder` (local/testing); `BuildCss` already globs `resources/css/*.css`; `AuditMap` already globs `Map/*.php`; no edit needed. |

## 3. Scope in / out (out = explicit)
In: base role creation + sorted permission-seeder loader + `00BasePermissionsSeeder.php`; `DemoDataSeeder` ordered dispatch + four extracted demo seeders (PII-safe employee creation via `setNationalId`); `routes/web.php` public route loader; layout audit-bell extraction, sorted nav partial loader and time nav links; dashboard onboarding extraction + sorted section loader; feature tests.
Out: any feature-slice controller/service/model/migration/route/view/permission; `DatabaseSeeder.php`; `BuildCss.php`/`AuditMap.php` edits; new CSS/JS/vendor file; CSS rebuild change; changing existing Persian strings, existing routes or seeded values; factories; archive/validation/audit files.

## 4. Actors and permissions (existing names only; no new permission)
| Action | owner | accountant | hr | guest | Enforcement |
|---|---:|---:|---:|---:|---|
| Base permissions after `RolesAndPermissionsSeeder` | 20 existing | 8 existing | 13 existing | — | `00BasePermissionsSeeder` `syncPermissions` (only file allowed to sync) |
| Domain permission seeder `Permission::findOrCreate` + `Role::findByName(..., 'web')->givePermissionTo(...)` | per domain seeder | per domain seeder | per domain seeder | — | additive only; never removes base grants |
| Sidebar «تعطیلات رسمی» / «هفتهٔ کاری» links | allowed | allowed | allowed | not rendered | `@if ($shellUser?->can('time.view'))` inside layout; routes keep their own policies |
| Nav partials `partials/nav/*.blade.php` | rendered when included partial's guard allows | same | same | no layout | each partial guards with `$shellUser?->can(...)` |

## 5. Database: no migration/table/model/factory added
No schema change. Seeder contracts (exact existing values stay unchanged):
- `RolesAndPermissionsSeeder::run()`: clear Spatie cache; `Role::findOrCreate($role, 'web')` for `owner`, `accountant`, `hr`; sorted `glob(database_path('seeders/Permissions/*PermissionsSeeder.php'))` (`sort($files, SORT_STRING)`), for each `require_once $file`; class = `Database\Seeders\Permissions\` + basename without `.php` with leading digits/underscores removed (`/^[0-9_]+/` → `''`); call via `$this->call($class)`; clear cache after.
- `00BasePermissionsSeeder.php` declares `Database\Seeders\Permissions\BasePermissionsSeeder`: creates the exact existing 20 permissions (`organization.view|manage`, `employees.view|manage`, `contracts.view|manage|approve`, `allowances.view|manage`, `attendance.view|manage`, `time.view|manage`, `leave.view|manage|approve`, `company.manage`, `audit.view`, `users.view|manage`) via `Permission::findOrCreate($name, 'web')`; `syncPermissions` exactly: owner all 20, accountant `[organization.view, employees.view, contracts.view, allowances.view, attendance.view, time.view, leave.view, audit.view]`, hr `[organization.view, employees.view, employees.manage, contracts.view, contracts.manage, allowances.view, allowances.manage, attendance.view, attendance.manage, time.view, time.manage, leave.view, leave.manage]`; cache clear before/after; idempotent; does not create roles.
- Other `Permissions/*PermissionsSeeder.php` files use class names matching the loader convention (basename with leading digits/underscores removed, e.g. `RulePermissionsSeeder.php` → `RulePermissionsSeeder`, `990TempPermissionsSeeder.php` → `TempPermissionsSeeder`), `Permission::findOrCreate(..., 'web')`, `Role::findByName($role, 'web')->givePermissionTo(...)` only, cache clear before/after; never `syncPermissions`/`revoke`/`delete`.
- `DemoDataSeeder::run()`: call in explicit order `[Database\Seeders\Demo\OrganizationDemoSeeder::class, EmployeeDemoSeeder::class, ContractDemoSeeder::class, TimeDemoSeeder::class]`, then sorted `glob(database_path('seeders/Demo/*DemoSeeder.php'))` skipping those four by realpath/filename, `require_once` each, call `Database\Seeders\Demo\<basename without .php with leading digits/underscores removed>` via `$this->call($class)`. No model imports or data left in `DemoDataSeeder`.
- `OrganizationDemoSeeder`: company `10101010101` «شرکت نمونهٔ آفتاب» (`registration_no` 12345, `insurance_no` 99887766, `tax_no` 44556677, status active); branches `BR-001` «دفتر مرکزی», `BR-002` «کارگاه نمونه»; departments «مالی و اداری» (head office) and «عملیات» (factory); positions `POS-001` «حسابدار», `POS-002` «کارشناس اداری», `POS-003` «اپراتور تولید»; users `owner@kabin.test`, `hr@kabin.test`, `accountant@kabin.test` (company, names, password `Demo!1405`, active, roles owner/hr/accountant via `syncRoles`); `AuditLog` `firstOrCreate` `system.seeded` for `Company` with `reason` «دادهٔ ساختگی نمونه». All `firstOrCreate` on existing natural keys.
- `EmployeeDemoSeeder`: six employees `EMP-1001`..`EMP-1006` with existing names, departments/positions/branches, insurance number `'20'.substr($nationalId,-6)`, `hire_date` `2023-04-01`, statuses active/active/active/suspended/active/terminated; national ids from `NationalId::withCheckDigit` for `001234567`..`001234572`. Look up by `company_id`+`employee_no`; when absent instantiate fillable fields only, call `$employee->setNationalId($nationalId)`, save; when present leave untouched (idempotent, never pass non-fillable PII to `firstOrCreate`/`fill`).
- `ContractDemoSeeder`: allowance types `SYN-HOUSING`/`SYN-HARDSHIP` (existing names, types fixed/percent, taxable/insurable false, effective_from `2023-01-01`, source notes unchanged); six contracts `CT-1405-001`..`006` linked by employee lookup with existing types/base salaries/statuses/signed_at; two `ContractAllowance` rows on `EMP-1001` contract (housing 20,000,000 rial; hardship 5 percent; effective_from `2024-01-01`; existing sources); `SalaryChange` on main contract effective `2025-01-01` old 150,000,000 new 180,000,000, reason «افزایش دوره‌ای نمونه (ساختگی)», `approved_by` seeded owner id, `approved_at` `now()` on create only. All `firstOrCreate` natural keys; date-cast keys compare by `whereDate()` before `firstOrCreate` to stay idempotent on SQLite datetime storage.
- `TimeDemoSeeder`: `PayPeriod` 1405/08 (`start_date`/`end_date` from `Jalali::monthBounds(1405, 8)`, status open) `firstOrCreate`; if no `AttendanceImportBatch` for that period, import existing generated CSV rows (10 days × active employees, `1405/08/01..10`, 08:00–17:00) via `AttendanceImportService::importContents($period, $contents, 'demo-attendance-1405-08.csv', $owner)` where `$owner` is `owner@kabin.test` of that company.

## 6. Rules (numbered, each testable; legal values only via rule packs)
1. `RolesAndPermissionsSeeder` leaves exactly the 3 base roles and the exact 20/8/13 base permission grants after any number of runs (no duplicates, no removed grants); rerunning after a domain seeder preserves that domain's extra grants.
2. Permission seeder loading order is strictly sorted filename order (`00BasePermissionsSeeder.php` first by numeric prefix); class naming strips the leading digits/underscores prefix; any domain file matching `*PermissionsSeeder.php` with class name matching the loader convention is loaded and executed without editing `RolesAndPermissionsSeeder`; `syncPermissions` exists only in `00BasePermissionsSeeder.php`.
3. `DemoDataSeeder` executes the four named domain seeders before any other `Demo/*DemoSeeder.php` file regardless of alphabetical filename order, then remaining files sorted; running `DemoDataSeeder` twice leaves row counts unchanged.
4. Demo employee seeding uses `setNationalId($nationalId)` for all six employees; encrypted/hash/last4 attributes are never passed through `firstOrCreate`/mass assignment; decrypting `national_id_encrypted` yields the check-digit national id, `national_id_hash` equals `Employee::hashNationalId($nationalId)`, last4 matches; reruns do not rewrite ciphertext or duplicate rows; all demo values stay synthetic (no legal rate/deadline).
5. `routes/web.php` behaviors: `home`, guest auth routes and the `auth,active` group (logout, dashboard, sorted `routes/modules/*.php` glob) stay unchanged and keep their middleware; `routes/public/*.php` files are required sorted outside `auth`/`active` (file's own middleware applies; guest can reach a route that adds none); missing folder yields no error; S00 itself adds zero routes.
6. Layout keeps every existing Persian label/markup unchanged; the notif popover markup lives only in `partials/shell/audit-bell.blade.php` included once inside topbar actions before theme toggle using inherited `$shellNotifications`, `$shellTodayCount`, `$shellAuditMap`, `$shellUser`; existing auth.labels/`audit.view` footer logic unchanged.
7. Layout nav adds «تعطیلات رسمی» (`route('time.holidays.index')`, icon `calendar`, active `request()->routeIs('time.holidays.*')`) and «هفتهٔ کاری» (`route('time.workweek.edit')`, icon `clock`, active `request()->routeIs('time.workweek.*')`) inside the existing «کار روزانه» group after attendance, each guarded `@if ($shellUser?->can('time.view'))` with `title` equal to label, `nav-link__indicator`, label span; then includes every sorted `partials/nav/*.blade.php` inside `<nav class="sidebar__nav">` with existing shell variables in scope.
8. Dashboard keeps existing metrics/side cards/labels and includes every sorted `dashboard/sections/*.blade.php` (via sorted `glob` + `basename` include) inside `dashboard-grid` in a main-column stack wrapper (`dashboard-main dashboard-side`, reusing existing stack/gap class) before the existing `.dashboard-side`, with `$company`, `$employeeCounts`, `$branchCount`, `$departmentCount`, `$positionCount`, `$recentAudit`, `$today` in scope; onboarding code lives only in `00-onboarding.blade.php`; no queries added in views.
9. Existing route snapshot remains identical (81 routes, same order/names/methods/URIs); existing baseline tests (`DashboardAndAuditTest`, `ExtensionPointsTest`, `RtlShellTest`, `CssBuildTest`) pass without edits; known baseline red `LeaveTest` (S01) and skip `PayrollSchemaTest` (S08) untouched.
10. No temp/demo seeder or partial file may remain on disk after tests; every test creating temp files removes them in `finally`.

## 7. Service API: class, method signatures, exceptions, audit actions emitted (payload fields)
No service or controller class. Seeder entry points: `Database\Seeders\RolesAndPermissionsSeeder::run(): void`; `Database\Seeders\Permissions\BasePermissionsSeeder::run(): void`; `Database\Seeders\DemoDataSeeder::run(): void`; `Database\Seeders\Demo\{OrganizationDemoSeeder,EmployeeDemoSeeder,ContractDemoSeeder,TimeDemoSeeder}::run(): void`. Audit emitted: only the existing `AuditLog::firstOrCreate` `system.seeded` (entity `App\Models\Company`, existing reason string) in `OrganizationDemoSeeder`; no new action. Exceptions: none intentionally thrown beyond existing model validation/DB errors.

## 8. FormRequests: rules + exact Persian messages; authorize()
None — S00 adds no HTTP endpoint or FormRequest.

## 9. Routes: method, URI, name, middleware, throttle, controller@method
No new route. `routes/web.php` adds after the existing groups, outside both `guest` and `auth,active`:
```php
$public = glob(base_path('routes/public/*.php')) ?: [];
sort($public, SORT_STRING);
foreach ($public as $file) {
    require $file;
}
```
Existing `routes/modules/*.php` sorted glob stays inside `Route::middleware(['auth', 'active'])`. Each public file owns its middleware (e.g., S15 `routes/public/device_api.php` applies `api` + device-auth middleware); S00 adds no route name, throttle or alias.

## 10. Views and UI: files, components reused, exact Persian labels/buttons/messages, empty/error states
- `resources/views/partials/shell/audit-bell.blade.php`: exact current lines 224–281 `.notif` Alpine block (button label/title «اعلان‌ها», badge, panel region label «آخرین رویدادها», head «آخرین رویدادها», count pill «امروز», list `$shellNotifications`, action label `$shellAuditMap['actions'][...]`, empty «اعلان تازه‌ای نیست.», footer «همهٔ رویدادها» when `$shellUser?->can('audit.view')`); no logic change. Layout replaces the block with `@include('partials.shell.audit-bell')` in the same position inside `.topbar__actions` before the theme toggle.
- `resources/views/layouts/app.blade.php`: existing nav groups «کار روزانه»، «سازمان»، «حقوق و مزایا»، «کنترل و شفافیت» and all links/icons/labels unchanged. Add in «کار روزانه» after «کارکرد و حضور»: `@if ($shellUser?->can('time.view'))` link title/label «تعطیلات رسمی» href `route('time.holidays.index')` icon `calendar` active `time.holidays.*`; link title/label «هفتهٔ کاری» href `route('time.workweek.edit')` icon `clock` active `time.workweek.*`; same `nav-link`/`nav-link__indicator`/`nav-link__label` markup and `@if (request()->routeIs(...)) aria-current="page" @endif`. Before `</nav>` add sorted glob:
```blade
@php $navPartials = glob(resource_path('views/partials/nav/*.blade.php')) ?: []; sort($navPartials, SORT_STRING); @endphp
@foreach ($navPartials as $navPartial)
    @include('partials.nav.'.basename($navPartial, '.blade.php'))
@endforeach
```
No other layout region edited; footer workspace card/labels unchanged.
- `resources/views/dashboard/sections/00-onboarding.blade.php`: move the existing onboarding `@php` (`$activeEmployees`, `$steps`, `$doneSteps`, `$progress`, `$nextStep`) and readiness card `<section class="card" aria-labelledby="readiness-title">` verbatim (labels «مسیر آماده‌سازی»، «از ... گام»، «پیشرفت پایهٔ داده»، «پیشرفت آماده‌سازی پایه»، «گام بعدی»، «مشاهده» and step titles/hints unchanged). Uses inherited `$employeeCounts`, `$branchCount`, `$departmentCount`, `$positionCount` only; no DB/model calls. `$activeEmployees` remains defined in `dashboard.blade.php` before the metric band so the existing metric card stays unchanged.
- `resources/views/dashboard.blade.php`: keep title «داشبورد — کابین حقوق و بیمه ۱۴۰۵», `$auditMap` setup, page header, metric band, quick links, empty employee state, recent activity list unchanged. Inside `<div class="dashboard-grid">` add before existing `.dashboard-side`:
```blade
<div class="dashboard-main dashboard-side">
    @php $dashboardSections = glob(resource_path('views/dashboard/sections/*.blade.php')) ?: []; sort($dashboardSections, SORT_STRING); @endphp
    @foreach ($dashboardSections as $dashboardSection)
        @include('dashboard.sections.'.basename($dashboardSection, '.blade.php'))
    @endforeach
</div>
```
Existing `<div class="dashboard-side">` (shortcuts + activity) stays unchanged as second grid child. No inline CSS/JS added.
- No new CSS/JS; existing `.dashboard-side` supplies stack gap for the main wrapper; no empty/error state added beyond existing.

## 11. Audit labels (Persian) for app/Support/Audit/Map/<domain>.php
No map file created or edited; `Map/base.php` retains `system.seeded => 'بارگذاری دادهٔ نمونه'` and its sensitive list; moved audit row uses that same action/entity/reason.

## 12. Tests: file names and the list of test method names (success, validation, 403, other-company, rule edge cases) + one wiring assertion ("proof it is connected")
`tests/Feature/ParallelSafetyTest.php` (new; `RefreshDatabase`, `InteractsWithTenancy`; temp files created in `try/finally` with unique `990*`/`991*` names and unlinked; 8 methods):
1 `test_base_roles_keep_exact_permission_grants_and_roles_seeder_is_idempotent` (fresh + rerun twice: 3 roles; owner 20, accountant 8, hr 13 exact names; no extra permission).
2 `test_permission_seeders_load_sorted_and_grant_additively_without_sync_permissions` (temp `Permissions/990TempPermissionsSeeder.php` (`TempPermissionsSeeder`) grants a temp permission to accountant; run `RolesAndPermissionsSeeder`; accountant keeps 8 base + temp, hr/owner unchanged, temp file removed in `finally`; assert `syncPermissions` only in `00BasePermissionsSeeder.php` source).
3 `test_demo_data_seeder_runs_ordered_domain_seeders_then_remaining_sorted_files` (temp `Demo/990OrderDemoSeeder.php` asserts company + 6 employees + 6 contracts + pay period exist before throwing/writing marker; `DemoDataSeeder` succeeds; temp removed).
4 `test_demo_seeders_are_idempotent_and_employees_use_set_national_id_without_pii_mass_assignment` (run twice: counts 1 company/2 branches/2 departments/3 positions/6 employees/3 users/2 allowance types/6 contracts/2 contract allowances/1 salary change/1 period/1 import batch/1 `system.seeded`; each employee decrypts to `NationalId::withCheckDigit(seed)`, hash equals `Employee::hashNationalId`, last4 suffix; rerun identical ciphertext; synthetic source notes contain no legal values).
5 `test_public_route_loader_runs_sorted_outside_auth_while_module_routes_stay_inside` (temp `routes/public/990PublicProbe.php` defines `/_s00/public-probe` without middleware; refresh app; guest 200; route middleware lacks `auth`/`active`; `dashboard` still has `auth`/`active`; cleanup + refresh app).
6 `test_layout_includes_sorted_nav_partials_guarded_by_shell_user` (temp `partials/nav/990NavA/991NavB` markers; owner sees both in order inside `sidebar__nav`; hr/limited role without the temp guard permission sees neither; cleanup).
7 `test_audit_bell_partial_is_extracted_and_renders_unchanged_for_authenticated_shell` (layout source includes partial once, bell markup exists only in partial; owner dashboard shows «اعلان‌ها»، «آخرین رویدادها»، «اعلان تازه‌ای نیست.»).
8 `test_dashboard_globs_sorted_sections_with_existing_variables_and_time_nav_links_are_wired` (**wiring assertion**: temp `dashboard/sections/990ProbeA/991ProbeB` print company name/employee counts markers; owner dashboard keeps onboarding readiness markup and metric «کارمندان فعال», markers appear sorted after onboarding with variables in scope; nav shows «تعطیلات رسمی» href `/time/holidays` and «هفتهٔ کاری» href `/time/workweek` for owner; source guard `time.view` present; route snapshot unchanged; all S00 paths exercised).
Existing tests untouched: `DashboardAndAuditTest`, `ExtensionPointsTest`, `RtlShellTest`, `CssBuildTest`, `LeaveTest`, `PayrollSchemaTest`.

## 13. Integration: Provides (signatures others may call) / Requires (from which slice, exact signatures)
Provides:
- `RolesAndPermissionsSeeder::run()` creates roles `owner`/`accountant`/`hr` and runs sorted `Permissions/*PermissionsSeeder.php` (numeric prefix stripped class naming; `00BasePermissionsSeeder.php` → `BasePermissionsSeeder`); domain seeders add permissions additively.
- `DemoDataSeeder::run()` runs `[OrganizationDemoSeeder, EmployeeDemoSeeder, ContractDemoSeeder, TimeDemoSeeder]` then sorted remaining `Demo/*DemoSeeder.php`; `OrganizationDemoSeeder`/`EmployeeDemoSeeder`/`ContractDemoSeeder`/`TimeDemoSeeder` with rows in §5.
- `routes/web.php` loads sorted `routes/public/*.php` outside `auth`/`active`; preserves sorted `routes/modules/*.php` inside `web,auth,active`.
- `layouts/app.blade.php` includes `partials/shell/audit-bell` and sorted `partials/nav/*.blade.php` inside `<nav class="sidebar__nav">` with `$shellUser`, `$shellCompany`, `$shellRole`, `$shellNotifications`, `$shellTodayCount`, `$shellAuditMap`; adds time nav links.
- `dashboard.blade.php` includes sorted `dashboard/sections/*.blade.php` with dashboard variables; `dashboard/sections/00-onboarding.blade.php` extracted.
Handoff ownership after S00: `partials/shell/audit-bell.blade.php` → S01; `dashboard/sections/00-onboarding.blade.php` and `Demo/OrganizationDemoSeeder.php` → S02; `Demo/EmployeeDemoSeeder.php` → S03; `Demo/ContractDemoSeeder.php` → S04; `Demo/TimeDemoSeeder.php` → S05. S00 retains ownership of `RolesAndPermissionsSeeder.php`, `Permissions/00BasePermissionsSeeder.php`, `DemoDataSeeder.php`, `routes/web.php`, `layouts/app.blade.php`, `dashboard.blade.php`.
Requires: none (wave 0, first slice); baseline repo only (`DatabaseSeeder` already calls these seeders; `AuditMap`/`BuildCss` already glob).

## 14. Files created/modified (exact paths, ≤12 excluding tests) — must match 06_OWNERSHIP_MAP
1 `database/seeders/RolesAndPermissionsSeeder.php` · 2 `database/seeders/Permissions/00BasePermissionsSeeder.php` · 3 `database/seeders/DemoDataSeeder.php` · 4 `database/seeders/Demo/OrganizationDemoSeeder.php` · 5 `database/seeders/Demo/EmployeeDemoSeeder.php` · 6 `database/seeders/Demo/ContractDemoSeeder.php` · 7 `database/seeders/Demo/TimeDemoSeeder.php` · 8 `routes/web.php` · 9 `resources/views/layouts/app.blade.php` · 10 `resources/views/partials/shell/audit-bell.blade.php` · 11 `resources/views/dashboard.blade.php` · 12 `resources/views/dashboard/sections/00-onboarding.blade.php`.
All 12 are in 07 §2 S00 pool. Not counted (tests): `tests/Feature/ParallelSafetyTest.php` (new). Pool omissions: `database/seeders/DatabaseSeeder.php` (already calls the two seeders), `app/Console/Commands/BuildCss.php` and `app/Support/Audit/AuditMap.php` (already glob). No CSS/JS/ADR/migration added.

## 15. Must NOT do (table)
| Do not | Why |
|---|---|
| Add feature logic, permissions other than base 20, routes, controllers, services, models, migrations, factories or CSS/JS | S00 scope is shared-file safety only; cap and wave contract |
| Put domain seeder grants through `syncPermissions`/`revoke` or edit base role grants in slices | Additive permission contract; only `00BasePermissionsSeeder.php` syncs |
| Pass `national_id_encrypted`/`national_id_hash`/`national_id_last4` to `firstOrCreate`/mass assignment or rewrite existing ciphertext on rerun | `Employee` hides/fillable excludes PII; idempotency |
| Change demo company/user/contract/attendance values, Persian strings, route names/order or existing layout markup/labels | Existing tests/UI strings and baseline snapshot must stay intact |
| Edit `DatabaseSeeder.php`, `BuildCss.php`, `AuditMap.php`, `routes/modules/*.php`, existing partials or any feature slice file | Not in S00 pool/ownership |
| Leave temp probe seeders/routes/partials after tests or weaken/skip existing tests | Hard rules; temp cleanup required |

## 16. Acceptance checklist (commands + expected results)
- `C:\tools\php84\php.exe artisan test tests/Feature/ParallelSafetyTest.php` → 8 passed, 0 failed, 0 skipped; no temporary `990*`/`991*` probe files remain.
- `C:\tools\php84\php.exe artisan test` → baseline 271: only known `LeaveTest` failure (S01) and `PayrollSchemaTest` skip (S08) remain; all other baseline tests plus ParallelSafetyTest pass.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on touched PHP files → clean.
- `C:\tools\php84\php.exe artisan migrate:fresh --seed` → succeeds; running `C:\tools\php84\php.exe artisan db:seed` twice and `db:seed --class=Database\\Seeders\\RolesAndPermissionsSeeder` twice leaves identical role/permission counts and demo row counts (no duplicate).
- `C:\tools\php84\php.exe scripts\refactor\route-snapshot.php storage/tmp/routes-s00.txt` → byte-identical route set to `docs/refactor/baseline/routes.txt` (81 routes, none added); `C:\tools\php84\php.exe scripts\refactor\route-verify.php` → `All route actions resolve.`.
- `rg -n "partials[./]shell[./]audit-bell|partials/nav/\*\.blade\.php|dashboard/sections/\*\.blade\.php|routes/public/\*\.php" resources/views/layouts/app.blade.php resources/views/dashboard.blade.php routes/web.php` → matches the exact loaders; `rg -n "syncPermissions" database/seeders` → only `database/seeders/Permissions/00BasePermissionsSeeder.php`; `rg -n "national_id_encrypted|national_id_hash|national_id_last4" database/seeders/Demo` → no matches; `rg -n "::query|::where|DB::" resources/views/dashboard/sections resources/views/partials/nav resources/views/partials/shell/audit-bell.blade.php` → no matches.
- Manual: owner/accountant/hr login sees «تعطیلات رسمی» and «هفتهٔ کاری» in sidebar; bell popover works unchanged; dashboard shows onboarding readiness card then side cards unchanged; owner/HR demo login works with seeded synthetic data; adding a new file under `partials/nav/`, `dashboard/sections/`, `routes/public/` or `Permissions/` requires no shared-file edit.
