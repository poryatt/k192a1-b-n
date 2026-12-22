# Spec changes during BUILD

Builder-found contradictions and integrator corrections, newest first. Each entry records what changed, why (with evidence), and affected slices. Specs remain law; only the listed corrections were applied.

## 2026-12-22 · S00 build corrections

### 1. Base `hr` grant count: 14 → 13
- **What:** `S00-parallel-safety.md` §4 table, §6.1, and §12 test 1 said `hr` has 14 existing base permissions.
- **Why/evidence:** baseline `database/seeders/RolesAndPermissionsSeeder.php` grants `hr` exactly 13 permissions: `organization.view`, `employees.view`, `employees.manage`, `contracts.view`, `contracts.manage`, `allowances.view`, `allowances.manage`, `attendance.view`, `attendance.manage`, `time.view`, `time.manage`, `leave.view`, `leave.manage`. S00 must keep existing grants unchanged; no 14th permission exists. The extracted seeder and test assert 20 owner / 8 accountant / 13 hr.
- **Affected:** S00.

### 2. Spatie role lookup: `Role::findOrFail($role)` → `Role::findByName($role, 'web')`
- **What:** Replaced every `Role::findOrFail(...)` reference for Spatie roles with `Role::findByName(..., 'web')` across slice specs, contracts, and ID allocation.
- **Why/evidence:** `Spatie\Permission\Models\Role::findOrFail($name)` calls Eloquent `find()` on the numeric primary key; passing a role name such as `accountant` throws `No query results for model [Spatie\Permission\Models\Role] accountant`. `Role::findByName($role, 'web')` resolves names for the `web` guard. Affected documents corrected: `05_CONTRACTS.md`, `07_ID_ALLOCATION.md`, and slices `S00`, `S06`, `S09`, `S10`, `S12`, `S14`, `S16`, `S17`, `S19`.
- **Affected:** S00, S06, S09, S10, S12, S14, S16, S17, S19 (all domain permission seeders must use `Role::findByName($role, 'web')->givePermissionTo(...)`).

### 3. Permission loader prefix regex and class naming
- **What:** `S00-parallel-safety.md` §5 changed the prefix regex from `/^[0-9]+_/` to `/^[0-9_]+/`; §5 and §6.2 now define class naming as the basename with leading digits/underscores removed and no longer require prefixed files to be PSR-4 autoloadable. `07_ID_ALLOCATION.md` §3.1 wording aligned.
- **Why/evidence:** actual files `00BasePermissionsSeeder.php` and `990TempPermissionsSeeder.php` have no underscore after their leading digits, so `/^[0-9]+_/` would yield invalid class names `_BasePermissionsSeeder` / `_TempPermissionsSeeder`. Numeric-prefixed files also cannot be PSR-4-mapped to stripped class names; `RolesAndPermissionsSeeder` therefore `require_once`s each file before calling the class. `composer dump-autoload` warns that `BasePermissionsSeeder` in `00BasePermissionsSeeder.php` does not comply with PSR-4; the warning is expected under the mandated prefixed-file contract and does not affect the loader. Domain permission seeders without a numeric prefix (e.g. `RulePermissionsSeeder.php`) still resolve directly by their matching class name.
- **Affected:** S00; all slices adding `Permissions/*PermissionsSeeder.php` files.

### 4. Demo loader class naming for prefixed files
- **What:** `S00-parallel-safety.md` §5 `DemoDataSeeder::run()` now derives the class name by stripping leading digits/underscores from the basename, matching the permission loader.
- **Why/evidence:** `S00-parallel-safety.md` §12 test 3 requires a temporary `Demo/990OrderDemoSeeder.php` declaring `OrderDemoSeeder`; the original §5 wording (`<basename without .php>`) would look for class `990OrderDemoSeeder`, which is not a valid class name. The same convention is needed for future numbered demo seeder files.
- **Affected:** S00, S02–S05 handoff demo seeders.

### 5. Date-cast natural keys in `ContractDemoSeeder` on SQLite
- **What:** `S00-parallel-safety.md` §5 `ContractDemoSeeder` now notes that date-cast natural keys compare by `whereDate()` before `firstOrCreate` to remain idempotent on SQLite datetime storage.
- **Why/evidence:** double-seeding on SQLite duplicated `allowance_types`, `contract_allowances`, and `salary_changes` rows because the date-cast columns are stored with a time component and did not match the plain `YYYY-MM-DD` `firstOrCreate` attributes. The helper keeps the original create values and still uses `firstOrCreate` for creation.
- **Affected:** S00 and handoff `S04` (`ContractDemoSeeder`).

### 6. `$activeEmployees` stays defined in `dashboard.blade.php`
- **What:** `S00-parallel-safety.md` §10 explicitly states that `$activeEmployees` remains defined in `dashboard.blade.php` before the metric band, while `00-onboarding.blade.php` also carries the original extracted `@php` block verbatim.
- **Why/evidence:** the existing metric card «کارمندان فعال» uses `$activeEmployees` before the sorted dashboard-section loader; moving the only definition into the partial would make the metric band fail. The partial stays verbatim for S02 handoff.
- **Affected:** S00, S02/S12 dashboard section owners.

### 7. Test temp filenames normalized
- **What:** `S00-parallel-safety.md` §12 test 2 temp file corrected from singular `990TempPermissionSeeder.php` to plural `990TempPermissionsSeeder.php` (class `TempPermissionsSeeder`) so it matches the `*PermissionsSeeder.php` glob. Test 8 temp names normalized from `900ProbeA`/`901ProbeB` to `990ProbeA`/`991ProbeB`; §12 preamble and §16 now refer to temporary `990*`/`991*` probe files.
- **Why/evidence:** the singular filename would never be loaded by `glob(.../*PermissionsSeeder.php)`; the original 900 names conflicted with the section's own `990*` temp-file convention. All temp files are still created in `try/finally` and removed.
- **Affected:** S00.

### 8. Acceptance grep pattern for audit-bell include
- **What:** `S00-parallel-safety.md` §16 grep pattern `partials/shell/audit-bell` changed to `partials[./]shell[./]audit-bell`.
- **Why/evidence:** the actual Blade include is `@include('partials.shell.audit-bell')` (dots as view separators), so the slash-only pattern did not match the include while matching the file path. The new pattern matches both dot and slash forms.
- **Affected:** S00.

### 9. Baseline line reference for dashboard onboarding `@php`
- **What:** `S00-parallel-safety.md` §2 line reference for the onboarding `@php` setup corrected from `10–25` to `13–25`.
- **Why/evidence:** `git show HEAD:resources/views/dashboard.blade.php` has the onboarding `@php` block at lines 13–25 (the earlier lines are the `@extends`/`@section`/`$auditMap` setup that stays in the parent view).
- **Affected:** S00.
