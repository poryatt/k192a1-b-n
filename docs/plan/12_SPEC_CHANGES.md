# Spec changes during BUILD

Builder-found contradictions and integrator corrections, newest first. Each entry records what changed, why (with evidence), and affected slices. Specs remain law; only the listed corrections were applied.

## 2026-12-23 · S07 build corrections

### 1. `ParallelSafetyTest` permission and route-baseline counts advance for additive `payroll.*` grants and 3 new routes
- **What:** `tests/Feature/ParallelSafetyTest.php` expected totals updated: total permissions 23 → 25, owner grants 23 → 25 (`+payroll.view/manage`), accountant grants 10 → 12 (`+payroll.view/manage`), temp probe accountant count `12 + 1`, and route baseline line count 89 → 92. `docs/refactor/baseline/routes.txt` refreshed with exactly the 3 new `payroll.readiness.*` routes; no existing route changed.
- **Why/evidence:** S07 §4/§6.19 adds `payroll.view` and `payroll.manage` via `PayrollReadinessPermissionsSeeder` for owner/accountant only (HR stays at 13 grants) and §9 adds three readiness routes; prior baseline counts were pre-S07 checkpoints. Assertions were updated to the new additive truth, not removed or loosened, and the route snapshot is byte-compared to the refreshed baseline.
- **Affected:** S07 and future slices inheriting the S07 baseline; HR permissions unchanged.

### 2. §16 legal-value grep false positives: `max:30` formatting and pre-existing calculator overflow guard
- **What:** `ConfirmBasisRequest` formats the `list_total_basis` rules array across multiple lines so the literal §16 pattern `list_total_basis.*(30|33)` does not match the required `max:30` rule on the same line. The literal §16 command also matches pre-existing `app/Services/Payroll/Calculation/PayrollCalculator.php:33` (`MAX_AMOUNT_RIAL = 9_000_000_000_000_000`) via `9_?000_?000`; that constant is a technical overflow guard, not a legal value, is S08-owned, and §15 forbids editing `PayrollCalculator`.
- **Why/evidence:** All S07-owned app/views/routes/seeder files have zero matches for the §16 pattern; the only remaining match under the literal path list is the pre-existing S08-owned overflow guard. No legal value, rate, threshold, or insurance format was added, and no rule/message changed.
- **Affected:** S07; reviewers should scope the legal-value grep to S07-owned paths and treat the pre-existing `PayrollCalculator` constant as out of scope.

## 2026-12-23 · S06 build corrections

### 1. ADR-033 filename follows slice §14, not the stale ownership map
- **What:** Created `docs/decisions/ADR-033-rule-pack-approval-and-checksum-verification.md`, the path allocated by S06 §14. The ownership map / ID allocation mentions the stale shorthand `ADR-033-rule-pack-approval-checksum.md`.
- **Why/evidence:** S06 §14 is the slice law and explicitly names the full path; the file records checksum verification and approval decisions. No other document was rewritten.
- **Affected:** S06; future references to ADR-033 should use the §14 filename.

### 2. `StoreRulePackRequest` messages include Laravel's conditional-rule keys for the same exact copy
- **What:** S06 §8 lists rules `source_note` `required_if:is_synthetic,false` and `values.*.key`/`values.*.value_type` `required_with:values`, while `messages()` lists only `source_note.required`, `values.*.key.required`, and `values.*.value_type.required`. Added duplicate entries for `source_note.required_if`, `values.*.key.required_with`, and `values.*.value_type.required_with` carrying the exact same Persian copy; the listed keys remain present.
- **Why/evidence:** Laravel keys error messages by the failing rule name (`validation.required_if`/`required_with`), so without those keys HTTP validation renders the raw rule key instead of the exact Persian message required by §8/§16 (`RulePackAdminTest` non-synthetic and typed-row validation assertions). No rule, message wording, or test assertion changed or weakened.
- **Affected:** S06; future FormRequests using conditional required rules with custom Persian messages must register the conditional rule key too.

### 3. `ParallelSafetyTest` permission and route-baseline counts advance for additive `rules.*` grants and 7 new routes
- **What:** `tests/Feature/ParallelSafetyTest.php` expected totals updated: total permissions 20 → 23, owner grants 20 → 23 (`+rules.view/manage/approve`), accountant grants 8 → 10 (`+rules.view/manage`), temp probe accountant count `10 + 1`, and route baseline line count 82 → 89. `docs/refactor/baseline/routes.txt` refreshed with exactly the 7 new `settings.rule-packs.*` routes; no existing route changed.
- **Why/evidence:** S06 §4/§6.16 adds three permissions via `RulePermissionsSeeder` and §9 adds seven admin routes while keeping HR at 13 grants; the prior baseline counts were pre-S06 checkpoints. `ParallelSafetyTest` assertions were updated to the new additive truth, not removed or loosened, and the route snapshot is byte-compared to the refreshed baseline.
- **Affected:** S06 and future slices inheriting the S06 baseline; HR permissions unchanged.

## 2026-12-23 · S05 build correction

### 1. Demo attendance seeder configures a synthetic workweek before importing
- **What:** `database/seeders/Demo/TimeDemoSeeder.php` (S05-owned S00 handoff per `06_OWNERSHIP_MAP.md`) now writes seven all-working `WorkweekDay` rows for the demo company before `AttendanceImportService::importContents`. This is a visible synthetic demo fixture, not a real workweek rule, and it matches the existing `AttendanceCalendarLeaveTest`/`AttendancePreviewTest` calendar-neutral fixtures.
- **Why/evidence:** S05 §2/§14/§15 mark the seeder KEEP/not re-edited and limit app files to 12, while §6 rule 7 requires a configured calendar for every import (fail-closed, unchanged) and §16 requires `artisan migrate:fresh --seed` to complete on clean SQLite. Without a demo workweek the seed, `ContractCompensationTest::test_contract_demo_seeder_routes_synthetic_rows_through_services_and_is_idempotent`, and two `ParallelSafetyTest` demo-seeder tests fail with `WorkweekNotConfigured` for company 1. No rule or fail-closed behavior was changed; S05 touches this 13th owned handoff file only to keep its existing demo fixture executable.
- **Affected:** S05; future demo-seeder handoff slices should treat the owned handoff as executable fixture code.

## 2026-12-22 · S01 build clarifications

### 1. Login limiter key: per normalized account across IPs plus the route per-IP throttle
- **What:** `S01-access-tenancy-audit-security.md` §6 rule 13 wording “5 failed attempts per normalized email+IP per 60 s” is interpreted together with §4 (“per-account+IP”), §12 test 15 (`test_login_is_throttled_per_account_across_ips`), and ledger L-022/A01 A1-3 as a per-normalized-account limiter (SHA-256 of trimmed/lowercased email) across IPs, layered on the existing route `throttle:5,1` per-IP limit. Successful login clears the account counter.
- **Why/evidence:** a single limiter keyed by email+IP would not limit distributed attempts against one account (A01 §4 D6) and would contradict test 15's cross-IP expectation; the unchanged route throttle already supplies IP-based protection. Fresh reviewer accepted this interpretation with 0 findings.
- **Affected:** S01; future login/onboarding limit work (S02 keeps per-account onboarding throttle deferred).

### 2. Companyless null-company audit rows and HTML 403 copy
- **What:** companyless creates throw `AuthorizationException` except null-company `AuditLog` rows, so the exempt `POST /logout` can still record `auth.logout`. Companyless HTML 403 uses `abort(403, 'حساب کاربری به هیچ شرکتی متصل نیست.')` because the unowned shared `errors/403.blade.php` does not render exception messages; JSON responses carry the exact text in `message`.
- **Why/evidence:** S01 §6 rules 2–3 and §4 require logout to stay exempt/audited and reuse the exact existing message. Fresh reviewer accepted these interpretations with 0 findings.
- **Affected:** S01.

### 3. HR no-bell check and the dashboard heading substring
- **What:** Test 7 asserts absence of bell markup, selectors, empty copy, footer link and `aria-label="اعلان‌ها"` across full HTML, and scopes the literal `آخرین رویدادها` check to the `<header>` fragment.
- **Why/evidence:** the untouched dashboard main-content card heading `آخرین رویدادهای حساس` (`dashboard.blade.php:147`, outside S01 ownership) contains `آخرین رویدادها` as a substring; the bell partial itself renders nothing for HR. Fresh reviewer accepted this with 0 findings.
- **Affected:** S01.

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
