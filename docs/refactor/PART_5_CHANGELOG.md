# Part 5 — Routes, Controller Namespaces, Request Folders Changelog

Date: 2026-12-19
Branch: `main` (owner override; no `cleanup` branch created or touched; nothing pushed)
Base: `d383a80` (Part 4 docs/checkpoint)
Code state: `8dc7fc8` (docs/checkpoint commit containing this file follows)

Scope: pure moves, namespace/import updates, and route-definition redistribution only. No route URI, name, HTTP method, middleware, throttle, controller method body, request validation rule, or Persian UI string was changed. No database changes, no new libraries, no new modules directory (`app/Modules/*`), and no edits to `.env`, `vendor/` sources, `storage/`, existing migrations, `composer.lock`, `docs/validation/**`, `public/vendor/**`, or `public/fonts/**`. Models and Policies stayed flat in `app/Models` and `app/Policies` per §2's explicit decision (Laravel policy auto-discovery and `ExtensionPointsTest`).

## Step commits

| Step | Commit | Message |
|---|---|---|
| 0 | `140615b` | `refactor(part5): route verify tool` |
| 1 | `c92970b` | `refactor(part5): move controllers` |
| 2 | `47da68f` | `refactor(part5): move requests` |
| 3 | `8dc7fc8` | `refactor(part5): redistribute routes` |
| 4 | — | Verification only (snapshot identity); no files changed, no commit |
| 5 | docs/checkpoint commit containing this file | `refactor(part5): docs and checkpoint` |

## Complete old → new path list

### New files

- `scripts/refactor/route-verify.php` — 34-line route action verifier (Step 0).
- `routes/modules/settings.php` — 10 settings routes moved from `routes/web.php` (Step 3).
- `routes/modules/audit.php` — 1 audit route moved from `routes/web.php` (Step 3).

### Controllers — 8 moves (Step 1)

| From | To | Namespace change | Import change |
|---|---|---|---|
| `app/Http/Controllers/Organization/EmployeeController.php` | `app/Http/Controllers/People/EmployeeController.php` | `App\Http\Controllers\Organization` → `App\Http\Controllers\People` | existing `use App\Http\Controllers\Controller;` retained |
| `app/Http/Controllers/Organization/DependentController.php` | `app/Http/Controllers/People/DependentController.php` | `App\Http\Controllers\Organization` → `App\Http\Controllers\People` | existing `use App\Http\Controllers\Controller;` retained |
| `app/Http/Controllers/Organization/DocumentController.php` | `app/Http/Controllers/People/DocumentController.php` | `App\Http\Controllers\Organization` → `App\Http\Controllers\People` | existing `use App\Http\Controllers\Controller;` retained |
| `app/Http/Controllers/Organization/ContractController.php` | `app/Http/Controllers/People/ContractController.php` | `App\Http\Controllers\Organization` → `App\Http\Controllers\People` | existing `use App\Http\Controllers\Controller;` retained |
| `app/Http/Controllers/Organization/SalaryChangeController.php` | `app/Http/Controllers/People/SalaryChangeController.php` | `App\Http\Controllers\Organization` → `App\Http\Controllers\People` | existing `use App\Http\Controllers\Controller;` retained |
| `app/Http/Controllers/AllowanceTypeController.php` | `app/Http/Controllers/Settings/AllowanceTypeController.php` | `App\Http\Controllers` → `App\Http\Controllers\Settings` | added `use App\Http\Controllers\Controller;` |
| `app/Http/Controllers/CompanySettingsController.php` | `app/Http/Controllers/Settings/CompanySettingsController.php` | `App\Http\Controllers` → `App\Http\Controllers\Settings` | added `use App\Http\Controllers\Controller;` |
| `app/Http/Controllers/AuditLogController.php` | `app/Http/Controllers/Audit/AuditLogController.php` | `App\Http\Controllers` → `App\Http\Controllers\Audit` | added `use App\Http\Controllers\Controller;` |

Stayed unchanged: root `Controller.php`, `DashboardController.php`; `Auth/` (Login, ForgotPassword, ResetPassword, Onboarding); `Attendance/` (Day, Import, ImportPreview, Period, Punch); `Leave/LeaveController`; `Time/` (Holiday, Workweek); `Organization/OrganizationController`; `Settings/UserController`.

Route imports updated in Step 1:

- `routes/web.php`: 6 imports — `Organization\ContractController` → `People\ContractController`, `Organization\EmployeeController` → `People\EmployeeController`, `Organization\SalaryChangeController` → `People\SalaryChangeController`, root `AllowanceTypeController` → `Settings\AllowanceTypeController`, root `CompanySettingsController` → `Settings\CompanySettingsController`, root `AuditLogController` → `Audit\AuditLogController`.
- `routes/modules/people.php`: 2 imports — `Organization\DependentController` → `People\DependentController`, `Organization\DocumentController` → `People\DocumentController`.
- No test referenced any moved controller FQCN directly.

### Form Requests — 22 moves (Step 2)

Every moved file changed only its `namespace` line (`App\Http\Requests` → `App\Http\Requests\<Domain>`) and kept its class name and body unchanged (each rename diff is 2 lines: 1 insertion / 1 deletion). All moves were `git mv` renames.

| Domain | From | To |
|---|---|---|
| Attendance | `app/Http/Requests/CommitAttendanceImportPreviewRequest.php` | `app/Http/Requests/Attendance/CommitAttendanceImportPreviewRequest.php` |
| Attendance | `app/Http/Requests/CorrectAttendanceDayRequest.php` | `app/Http/Requests/Attendance/CorrectAttendanceDayRequest.php` |
| Attendance | `app/Http/Requests/ImportAttendanceRequest.php` | `app/Http/Requests/Attendance/ImportAttendanceRequest.php` |
| Attendance | `app/Http/Requests/ReopenPayPeriodRequest.php` | `app/Http/Requests/Attendance/ReopenPayPeriodRequest.php` |
| Attendance | `app/Http/Requests/ResolveAttendancePunchRequest.php` | `app/Http/Requests/Attendance/ResolveAttendancePunchRequest.php` |
| Attendance | `app/Http/Requests/StoreAttendanceImportPreviewRequest.php` | `app/Http/Requests/Attendance/StoreAttendanceImportPreviewRequest.php` |
| Attendance | `app/Http/Requests/StorePayPeriodRequest.php` | `app/Http/Requests/Attendance/StorePayPeriodRequest.php` |
| Attendance | `app/Http/Requests/VoidAttendanceBatchRequest.php` | `app/Http/Requests/Attendance/VoidAttendanceBatchRequest.php` |
| Leave | `app/Http/Requests/StoreLeaveEntryRequest.php` | `app/Http/Requests/Leave/StoreLeaveEntryRequest.php` |
| Leave | `app/Http/Requests/StoreLeaveTypeRequest.php` | `app/Http/Requests/Leave/StoreLeaveTypeRequest.php` |
| Leave | `app/Http/Requests/UpdateLeaveEntryRequest.php` | `app/Http/Requests/Leave/UpdateLeaveEntryRequest.php` |
| People | `app/Http/Requests/StoreContractAllowanceRequest.php` | `app/Http/Requests/People/StoreContractAllowanceRequest.php` |
| People | `app/Http/Requests/StoreContractRequest.php` | `app/Http/Requests/People/StoreContractRequest.php` |
| People | `app/Http/Requests/StoreDependentRequest.php` | `app/Http/Requests/People/StoreDependentRequest.php` |
| People | `app/Http/Requests/StoreDocumentRequest.php` | `app/Http/Requests/People/StoreDocumentRequest.php` |
| People | `app/Http/Requests/StoreEmployeeRequest.php` | `app/Http/Requests/People/StoreEmployeeRequest.php` |
| People | `app/Http/Requests/StoreSalaryChangeRequest.php` | `app/Http/Requests/People/StoreSalaryChangeRequest.php` |
| People | `app/Http/Requests/UpdateContractRequest.php` | `app/Http/Requests/People/UpdateContractRequest.php` |
| People | `app/Http/Requests/UpdateDependentRequest.php` | `app/Http/Requests/People/UpdateDependentRequest.php` |
| People | `app/Http/Requests/UpdateEmployeeRequest.php` | `app/Http/Requests/People/UpdateEmployeeRequest.php` |
| Time | `app/Http/Requests/StoreHolidayRequest.php` | `app/Http/Requests/Time/StoreHolidayRequest.php` |
| Time | `app/Http/Requests/UpdateWorkweekRequest.php` | `app/Http/Requests/Time/UpdateWorkweekRequest.php` |

Stayed unchanged: `app/Http/Requests/Concerns/NormalizesCanonicalDates.php` and the four `app/Http/Requests/Auth/*Request.php` files.

Request notes:

- `StoreLeaveEntryRequest` and `UpdateLeaveEntryRequest` already imported `App\Http\Requests\Concerns\NormalizesCanonicalDates` by full FQCN, so the trait reference still resolves after the namespace change; no fix was needed.
- `UpdateContractRequest extends StoreContractRequest`, `UpdateDependentRequest extends StoreDependentRequest`, and `UpdateEmployeeRequest extends StoreEmployeeRequest` are same-folder relative class references in `App\Http\Requests\People`; no imports were needed.
- 13 controllers had request `use` imports updated: `Attendance\DayController` (1), `Attendance\ImportController` (2), `Attendance\ImportPreviewController` (2), `Attendance\PeriodController` (2), `Attendance\PunchController` (1), `Leave\LeaveController` (3; its `Concerns\NormalizesCanonicalDates` import stayed), `People\ContractController` (3), `People\DependentController` (2), `People\DocumentController` (1), `People\EmployeeController` (2), `People\SalaryChangeController` (1), `Time\HolidayController` (1), `Time\WorkweekController` (1) — 22 imports total.
- No test referenced any moved request FQCN directly.

### Route files — before/after (Step 3)

Counts are route definitions in each file (including `Route::view('/')`); framework-provided routes are listed separately below.

| File | Before | After |
|---|---:|---:|
| `routes/web.php` | 41 | 9 |
| `routes/modules/attendance.php` | 14 | 14 (unchanged) |
| `routes/modules/audit.php` (new) | — | 1 |
| `routes/modules/leave.php` | 8 | 8 (unchanged) |
| `routes/modules/onboarding.php` | 2 | 2 (unchanged) |
| `routes/modules/organization.php` | 3 | 10 |
| `routes/modules/people.php` | 5 | 19 |
| `routes/modules/settings.php` (new) | — | 10 |
| `routes/modules/time.php` | 5 | 5 (unchanged) |
| **Application route definitions** | **78** | **78** |
| Framework routes (`storage/{path}` GET + PUT Closure, `up` health) | 3 | 3 |
| **`route:list` / snapshot total** | **81** | **81** |

Route redistribution details:

- `routes/web.php` after: `Route::view('/', 'home')->name('home')`; guest group with 6 auth routes (`login`, `login.store`, `password.request`, `password.email`, `password.reset`, `password.store`); `auth`+`active` group with `logout` POST and `dashboard` GET plus the explicit sorted module loader:
  ```php
  $files = glob(base_path('routes/modules/*.php')) ?: [];
  sort($files);
  foreach ($files as $f) {
      require $f;
  }
  ```
  Loader remains inside the `Route::middleware(['auth', 'active'])->group(...)` closure. Imports were trimmed to the three Auth controllers, `DashboardController`, and `Route`. Sorted module load order: `attendance`, `audit`, `leave`, `onboarding`, `organization`, `people`, `settings`, `time`.
- `routes/modules/organization.php`: added 7 `/organization/*` definitions moved verbatim from `routes/web.php` lines 40–46 (index, branches store/update, departments store/update, positions store/update) ahead of the 3 existing destroy routes (branches, departments, positions); 3 + 7 = 10. Relative order of the original registrations is preserved.
- `routes/modules/people.php`: added 14 definitions moved verbatim from `routes/web.php` lines 48–63 (6 employee routes, 2 employee-contract create/store routes, 6 contract routes including allowances and salary-changes) ahead of the 5 existing dependents/documents routes; 5 + 14 = 19. `/employees/create` remains registered before `/employees/{employee}`.
- `routes/modules/settings.php` (new): 10 definitions moved verbatim from `routes/web.php` lines 70–81 — allowance-types index/store/update (3), company edit/update (2), users index/create/store/deactivate/activate (5).
- `routes/modules/audit.php` (new): 1 definition moved verbatim from `routes/web.php` line 83 — GET `/audit-logs`, name `audit.index`.
- Moved route definitions kept identical URIs, names, HTTP methods, middleware, and throttle; only the 4-space indentation from inside the `web.php` group was removed when placed at module top level.

### Tests — strengthening only (Step 3)

`tests/Feature/ExtensionPointsTest.php`:

- Added 8 assertions to the existing `test_attendance_routes_are_loaded_from_a_route_module` (test count unchanged at 270; assertions 1,799 → 1,807):
  - `assertFileExists(base_path('routes/modules/people.php'))` + `assertContains('employees.index', $names, ...)`
  - `assertFileExists(base_path('routes/modules/organization.php'))` + `assertContains('organization.index', $names, ...)`
  - `assertFileExists(base_path('routes/modules/settings.php'))` + `assertContains('settings.users.index', $names, ...)`
  - `assertFileExists(base_path('routes/modules/audit.php'))` + `assertContains('audit.index', $names, ...)`
- The pre-existing attendance module assertions were left intact. No assertion was removed, weakened, or skipped.

### Docs updated (Step 5)

- `AGENTS.md`: added the `route-verify.php` command; Structure map now shows the controller domain folders, new `app/Http/Requests/` folder layout, `scripts/refactor/route-verify.php`, and the route rule (`routes/web.php` auth shell only; feature routes only in `routes/modules/<domain>.php` with the 8 module names).
- `docs/STATE.md`: replaced moved controller class names in the Evidence column (`People\EmployeeController`, `People\DocumentController` for F02; `Audit\AuditLogController` for A3). Header fields left untouched.
- `docs/refactor/BASELINE.md`: appended checkpoint row `F` and Checkpoint F narrative.
- `docs/refactor/PART_5_CHANGELOG.md`: this file.

## Verification

### Step-by-step results

| Step | Checks run | Result |
|---|---|---|
| 0 (`140615b`) | `php scripts/refactor/route-verify.php` on the current tree; `php artisan test`; Pint on `scripts/refactor/route-verify.php` | `All route actions resolve.` (exit 0); 270 tests / 268 passed / 1 failed / 1 skipped / 1,799 assertions; Pint passed |
| 1 (`c92970b`) | `composer dump-autoload`; route-verify; old-FQCN grep over `app routes tests`; Pint on routes + moved controllers; `php artisan test` | `Generated optimized autoload files containing 7354 classes`; `All route actions resolve.`; old controller namespace refs 0; Pint passed; 270 / 268 passed / 1 failed / 1 skipped / 1,799 assertions (75,727 ms) |
| 2 (`47da68f`) | Diff review (renames + namespace/use only); route-verify; flat request FQCN grep; Pint on `app/Http/Controllers`, `app/Http/Requests`, `routes`; `php artisan test` | 35 files changed, 44 insertions / 44 deletions (22 request renames + 13 controller import updates); non-namespace/use lines: none in requests/controllers; old flat request refs 0; `All route actions resolve.`; Pint passed; 270 / 268 passed / 1 failed / 1 skipped / 1,799 assertions (92,154 ms) |
| 3 (`8dc7fc8`) | route-verify; route count; snapshot diff; `route:cache` then `route:clear`; `web.php` route grep; Pint on routes + `ExtensionPointsTest`; `php artisan test` | `All route actions resolve.`; 81 routes; snapshot 0 diff lines; `INFO Routes cached successfully.` (exit 0) then `INFO Routes cache cleared successfully.` (exit 0); `web.php` only home, login/forgot/reset routes, logout, dashboard; Pint passed; 270 / 268 passed / 1 failed / 1 skipped / **1,807 assertions** (84,612 ms) |
| 4 (no commit) | `php scripts/refactor/route-snapshot.php C:\Users\porya\AppData\Local\Temp\part5-routes-step4.txt`; compare vs `docs/refactor/baseline/routes.txt` | `Wrote 81 routes to ...` (exit 0); diff **0 lines**; no files changed |
| 5 (docs commit) | `git diff --check`; route-verify; final snapshot compare; `route:list` count; acceptance greps; diff stats; Pint touched + whole repo; `php artisan test` | `DIFF_CHECK_EXIT=0`; `All route actions resolve.`; 81 routes / diff 0 lines; acceptance greps clean; touched Pint passed; whole-repo Pint exit 1 only on pre-existing `scripts/refactor/route-snapshot.php`; 270 / 268 passed / 1 failed / 1 skipped / 1,807 assertions (83,633 ms) |

### Snapshot-identity result (Step 4 and final)

- `php scripts/refactor/route-snapshot.php C:\Users\porya\AppData\Local\Temp\part5-routes-step4.txt` → `Wrote 81 routes to C:\Users\porya\AppData\Local\Temp\part5-routes-step4.txt` (exit 0).
- Comparison against `docs/refactor/baseline/routes.txt` (81 lines): **0 diff lines** (empty diff, identical).
- Re-confirmed at docs checkpoint: `C:\Users\porya\AppData\Local\Temp\part5-routes-final.txt` → 81 routes, 0 diff lines.

### route-verify output

`php scripts/refactor/route-verify.php`:

```
All route actions resolve.
```

(exit 0 at Step 0 on the pre-move tree, after each step, and at the final checkpoint)

### Final verification results

| Check | Result |
|---|---|
| `php scripts/refactor/route-verify.php` | `All route actions resolve.` — exit 0 |
| Route snapshot vs `docs/refactor/baseline/routes.txt` | 81 routes; 0 diff lines |
| `php artisan route:list --json` count | 81 (78 application definitions + 3 framework routes: `storage/{path}` GET/PUT Closure and `up` health check) |
| `php artisan route:cache` / `route:clear` | `INFO Routes cached successfully.` / `INFO Routes cache cleared successfully.` — both exit 0 |
| `routes/web.php` Route definitions | Only `/` (`Route::view`), guest auth (login, forgot-password, reset-password), `logout`, `dashboard` (plus the explicit module loader) |
| `app/Http/Controllers/` tree | Root `Controller.php`, `DashboardController.php` + 8 folders: `Attendance` (5), `Audit` (1), `Auth` (4), `Leave` (1), `Organization` (1), `People` (5), `Settings` (3), `Time` (2) |
| `app/Http/Requests/` tree | Folders only: `Attendance` (8), `Auth` (4), `Concerns` (1), `Leave` (3), `People` (9), `Time` (2); no root PHP files |
| Old controller FQCN grep (`app routes tests`) | 0 hits (exit 1) |
| Old flat request FQCN grep (`app routes tests`) | 0 hits (exit 1) |
| `docs/STATE.md` old controller-name grep | 0 hits (exit 1) |
| `git diff -M --stat d383a80..HEAD -- app/Http routes` | 43 files changed, 114 insertions(+), 104 deletions(-); dominated by renames; controller/request body changes limited to `namespace`/`use` lines; route changes are verbatim moves |
| `git diff -M --stat pre-cleanup..HEAD -- app/Http routes` | 46 files changed, 118 insertions(+), 145 deletions(-); renames dominate (includes earlier parts' changes since `pre-cleanup`) |
| `vendor/bin/pint --test` on touched PHP files | `{"tool":"pint","result":"passed"}` — exit 0 |
| `vendor/bin/pint --test` whole repo | exit 1 only on pre-existing `scripts\refactor\route-snapshot.php` (`blank_line_after_opening_tag`); no new finding |
| `git diff --check` | exit 0 |
| `php artisan test` (final) | **270 tests / 268 passed / 1 failure / 1 skipped / 1,807 assertions** (83,633 ms) |
| Known failure | `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` (`tests/Feature/LeaveTest.php:506`) — pre-existing baseline failure, unchanged by Part 5 |
| Known skip | `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` (W2-PAY-05) — pre-existing |

## Deviations

1. **Branch:** All Part 5 commits were made directly on `main` per the owner's earlier instruction, not on a `cleanup` branch. Nothing was pushed and no remote branches were touched (same deviation as Parts 1–4).
2. **Step 4 commit:** Step 4 is verification-only (snapshot identity) and changes no files; unlike Steps 0–3 it does not ask for a commit, so no empty commit was created. Its check was run at code state `8dc7fc8` and re-confirmed at the final checkpoint.
3. **Acceptance "0 failures":** Acceptance asks for test count and assertion count equal to Checkpoint E plus only the strengthening assertions in `ExtensionPointsTest`, with 0 failures. Actual: **270 tests** (same as E; test count unchanged), **1,807 assertions** (E 1,799 + exactly the 8 strengthening assertions added to the existing route-module test method), but **1 pre-existing failure** (`LeaveTest.php:506`) and **1 pre-existing skip** (`PayrollSchemaTest`) remain. No Part 5 regression occurred and no test was weakened, skipped, or deleted; fixing `LeaveTest` is outside Part 5's behavior-neutral move scope.
4. **Framework Closure routes vs `route:cache`:** `route:list` contains 2 framework `storage/{path}` Closure routes (`storage.local`, `storage.local.upload`) and the `up` health route; these 3 framework routes are part of the pre-existing 81-route baseline. No application route uses a Closure action, and `php artisan route:cache` succeeded anyway (then `route:clear` succeeded).
5. **Autoloader regeneration:** `composer dump-autoload` was run after Step 1 as instructed in §3 Step 1 (`Generated optimized autoload files containing 7354 classes`). Step 2 did not re-run it; the new request namespaces resolve via Composer's PSR-4 `App\` mapping, proven by route-verify, `route:cache`, and the full test suite passing after Step 2 and later steps. `composer.json`/`composer.lock` were not changed.
6. **Root `CHANGELOG.md`:** Not read or edited (never-read rule in §0.1; same as Parts 0–4).
7. **Step 5 test target:** The final docs commit is docs-only; the final test run is recorded against code state `8dc7fc8` with the Step 5 docs edits present in the working tree.

## Observed, not changed

- **Controller method bodies** were not edited at all (only `namespace` lines, Controller `use` lines for root-moved controllers, and request import lines). Fat controllers and inline `->validate()` calls remain for Part 6, as planned in §4.
- **Models and Policies** remained flat in `app/Models` and `app/Policies` per §2's explicit decision; `ExtensionPointsTest` policy auto-discovery assertions still pass.
- **`routes/modules/onboarding.php`, `attendance.php`, `leave.php`, `time.php`** were not modified (their route counts stayed 14, 8, 2, 5 respectively and their `withoutMiddleware`/throttle definitions are untouched).
- **Route registration order** now follows the deterministic sorted module loader (`attendance`, `audit`, `leave`, `onboarding`, `organization`, `people`, `settings`, `time`) with the former `web.php` feature definitions registered from their domain modules; the 81-route snapshot remains identical and `/employees/create` still precedes `/employees/{employee}`.
- **Pre-existing Pint finding** in `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`) remains; not fixed here.
- **Pre-existing baseline failures/skip** (`tests/Feature/LeaveTest.php:506`; skipped `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused`) remain unchanged.
- **`docs/STATE.md` header** (`Date: 2026-12-18`, `Commit at writing: 6f3e8d2`) was left unchanged; only the Evidence-column controller class names were replaced as instructed.
- **`docs/refactor/BASELINE.md`** earlier environment/history text and Size snapshot were left unchanged; only checkpoint row F and the Checkpoint F narrative were appended.
- **No database, migration, view, CSS, JS, or `docs/validation/**` changes** were made in this part.

## Open issues

- `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` still fails at `tests/Feature/LeaveTest.php:506` (pre-existing baseline failure), so a literal "0 failures" suite is not yet achieved.
- `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` remains skipped pending W2-PAY-05.
- Whole-repo `vendor/bin/pint --test` still exits 1 only on `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`).
- Controllers still contain fat methods and inline `->validate()` calls; Part 6 owns those changes.
- Framework `storage/{path}` Closure routes and `up` health route remain in the route list/snapshot (pre-existing framework defaults).
- The optimized Composer classmap from Step 1 may retain stale entries for the former flat request class names until the next full `composer dump-autoload`; new namespaced classes resolve via PSR-4 and all checks pass.
