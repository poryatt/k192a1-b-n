# Project state

Date: 2026-12-19
Commit at writing: Part 7 on `main` (see `docs/refactor/BASELINE.md` Checkpoint H)
Numbers live in `docs/refactor/BASELINE.md`; test/route counts are deliberately not repeated here.

## Status vocabulary

- `none` — no implementation found.
- `schema` — migration and model only.
- `service` — logic exists, no HTTP.
- `http+ui` — routes, controllers, and views, no feature tests.
- `tested` — `http+ui` plus feature tests.

Every row below is derived from `routes/`, `app/`, `database/migrations/`, `resources/views/`, and `tests/` on the commit above.

## Features

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F01 | Organization setup | tested | Routes `organization.index`, `organization.branches.store`; `App\Http\Controllers\Organization\OrganizationController`, `App\Services\Organization\OrganizationService`; `App\Http\Requests\Organization\{Store,Update}{Branch,Department,Position}Request`; `tests/Feature/OrganizationTest.php`, `CompanyOnboardingTest.php` |
| F02 | Employee file | tested | Routes `employees.index`, `employees.store`, `documents.store`; `People\EmployeeController`, `People\DocumentController`, `People\DependentController`; `App\Services\People\EmployeeService`, `App\Services\People\DependentService`, `App\Services\People\DocumentService`; `EmployeeTest.php`, `EmployeeValidationTest.php`, `DependentTest.php`, `DocumentTest.php` |
| F03 | Contracts, allowances, salary changes | tested | Routes `contracts.store`, `contracts.allowances.store`, `contracts.salary-changes.store`, `settings.allowance-types.*`; `Settings\AllowanceTypeController`, `App\Services\People\ContractService`, `App\Services\People\AllowanceTypeService`; `App\Http\Requests\Settings\{Store,Update}AllowanceTypeRequest`; `tests/Feature/ContractTest.php` |
| F04 | Attendance import | tested | Routes `attendance.import.create`, `attendance.import.preview.store`, `attendance.periods.import`; `AttendanceImportService`, `AttendancePreviewService`; `AttendancePreviewTest.php` |
| F05 | Attendance records and exceptions | tested | Routes `attendance.periods.show`, `attendance.punches.resolve`, `attendance.batches.void`; `AttendanceDay`, `AttendancePunch`; `AttendanceTest.php`, `AttendanceAdministrationTest.php` |
| F06 | Attendance correction | tested | Route `attendance.days.correct`; `App\Http\Controllers\Attendance\DayController`; `AttendanceDayCorrection`; `AttendanceAdministrationTest.php` |
| F07 | Jalali pay period | tested | Routes `attendance.periods.store`, `.close`, `.reopen`; `Attendance\PeriodController`, `App\Models\PayPeriod`, `App\Services\Time\PayPeriodService`; `AttendanceAdministrationTest.php` |
| F08 | Versioned rule pack | service | `App\Services\Rules\RulePackRegistry`, `RulePackResolver`; `App\Models\RulePack`, `RuleValue`; `tests/Feature/RulePackTest.php`; `2026_12_15_000710_create_rule_pack_tables.php` |
| F09 | Basis confirmation | none | No route, service, model, migration, or test. Only a `basis` array on `App\DTO\Payroll\PayrollCalculationInput`; no confirmation workflow. |
| F10 | Preflight | schema | `payroll_preflight_issues` migration; `App\Models\PayrollPreflightIssue` (comment says checks belong to W2-PAY-03, absent); `tests/Feature/PayrollSchemaTest.php`. Attendance close has a separate `AttendancePreflight` under F04/F05. |
| F11 | Payroll calculation | service | `App\Services\Payroll\Calculation\PayrollCalculator`; `tests/Feature/PayrollCalculationTest.php`, `tests/Unit/Payroll/GoldenTest.php`; no route/controller/view |
| F12 | Review, approval, lock | schema | `payroll_runs` migration; `App\Models\PayrollRun` enforces locked/void immutability; `PayrollSchemaTest.php`. `PayrollRunService` (status transitions) is absent. |
| F13 | Payslip | none | No payslip route, service, model, migration, view, or test found. |
| F14 | Insurance list | none | No insurance-list route, service, model, migration, view, or test. Only employee/company insurance identifiers and allowance flags exist. |
| F15 | Payroll tax | none | No tax calculation or report route, service, model, migration, view, or test. Only `taxable` flags on allowance types. |
| F16 | Roles, permissions, audit | tested | Routes `settings.users.*`, `audit.index`; `Settings\UserController`, `Settings\CompanySettingsController`, `App\Services\Identity\UserService`; `App\Http\Requests\Settings\{StoreUserRequest,UpdateCompanyRequest}`; `UserPolicy` and other policies; `RolesAndPermissionsSeeder`; `UserManagementTest.php`, `ReadOnlyAccessTest.php`, `DashboardAndAuditTest.php` |
| F17 | Backup and restore | service | Operational scripts `scripts/db-backup`, `scripts/db-restore-check` (shell; no HTTP or feature test). |
| F18 | Deadlines and penalty visibility | none | No deadline/penalty route, service, model, migration, view, or test. Attendance preview expiry is unrelated. |

## Additional product areas

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A1 | Authentication | tested | Routes `login`, `login.store`, `logout`, `password.*`; `Auth\LoginController`, `ForgotPasswordController`, `ResetPasswordController`; `AuthenticationTest.php`, `PasswordResetTest.php` |
| A2 | User admin | tested | Routes `settings.users.index/store/activate/deactivate`; `Settings\UserController`, `App\Services\Identity\UserService`, `App\Http\Requests\Settings\StoreUserRequest`, `UserPolicy`; `UserManagementTest.php` |
| A3 | Audit log | tested | Route `audit.index`; `Audit\AuditLogController`, `App\Models\AuditLog`; `DashboardAndAuditTest.php` |
| A4 | Company calendar | tested | Routes `time.holidays.*`, `time.workweek.*`; `HolidayController`, `WorkweekController`, `App\Services\Time\HolidayService`, `App\Services\Time\WorkweekService`, `App\Services\Time\WorkingDayCalculator`; `HolidayTest.php` |
| A5 | Leave | tested | Routes `leave.index`, `leave.entries.*`, `leave.types.store`; `LeaveController`, `App\Http\Requests\Leave\CancelLeaveEntryRequest`, `LeaveService`, `LeaveEntryPolicy`; `LeaveTest.php` (one known failure, line 506) |
| A6 | Payroll mechanism (merged in Part 1, not wired) | service | `PayrollCalculator`, `PayrollRun`/`PayrollItem`/`PayrollItemLine`/`PayrollPreflightIssue`, payroll migrations; `GoldenTest.php`, `PayrollSchemaTest.php`; no route/controller/view |

## Removed in cleanup

- Part 3 removed the hard-coded project-progress dashboard (`dashboard.progress`; `App\Support\PrototypeProgress*`, `DashboardProgressController`, route module, views, test) and the `/motion-test` lab page (route, view, frames, test) because they were development leftovers duplicating this status and lab assets; restore any removed path with `git checkout pre-cleanup -- <path>`.

## Conventions

- Edit `resources/css/*`, never `public/css/app.css` by hand; `public/css/app.css` is built from the ordered `resources/css/*.css` sources with `php artisan assets:css` (`php artisan assets:css --check` verifies it is current).

## Connection Matrix

Derived from code on `main` (Part 7, 2026-12-19) by grepping class references across `app/`, `routes/`, and `resources/` and reading the cited methods. Verdicts are `yes`, `partial`, or `no`.

| # | Pair | Verdict | Evidence | Consequence |
|---|---|---|---|---|
| 1 | Leave ↔ company calendar | yes | `app/Services/Time/LeaveService.php:LeaveService::createEntry` and `::updateEntry` → `calculateWorkingDays` → `app/Services/Time/WorkingDayCalculator.php:WorkingDayCalculator::workingDaysBetween` (reads `WorkweekDay` and `Holiday`) | Leave counts only company working days and rejects zero-working-day ranges, but stores `working_days` as a write-time snapshot; later holiday/workweek changes do not recalculate existing entries. |
| 2 | Attendance totals/days ↔ company calendar | no | `no reference found` for `WorkingDayCalculator`, `Holiday`, or `WorkweekDay` in `app/Services/Time/Attendance*.php`, attendance controllers, and attendance requests; `AttendanceImportService::validateRow` checks period bounds only and `AttendancePreflight::evaluate` counts batches, punches, days, and employees only | Attendance accepts and counts punches/days on holidays and weekly off-days identically to working days; preflight has no expected-working-day check. |
| 3 | Attendance ↔ Leave | no | `no reference found` for `LeaveEntry`/`LeaveType` in `app/Services/Time/Attendance*` and for `AttendanceDay`/`AttendancePunch`/`AttendanceImportBatch` in `LeaveService`; `LeaveService` docblock states the coupling is deferred and `AttendancePreflight::evaluate` ignores leave rows | Approved leave does not create or alter attendance days and does not exempt employees from `employees_without_days`/`no_attendance` preflight findings; punches on approved leave dates are accepted. |
| 4 | Pay period ↔ attendance preflight ↔ close | yes (attendance scope) | `app/Services/Time/PayPeriodService.php:PayPeriodService::close` injects and calls `AttendancePreflight::evaluate`, refuses when `can_proceed` is false, and `AttendanceImportService::{importContents,resolve,voidBatch,correctDay}` plus `AttendancePreviewService::createPreview` guard closed periods | Close is a real transactional attendance-completeness gate that freezes attendance writes, but it neither creates/locks a payroll run nor checks contracts or rule packs (`PayrollRunService` is absent). |
| 5 | Contracts/allowances/salary changes ↔ `PayrollCalculator` | no | `no reference found` for `Contract`, `ContractAllowance`, `SalaryChange`, or `AllowanceType` in `app/Services/Payroll/`; `app/Services/Payroll/Calculation/PayrollCalculator.php:PayrollCalculator::calculate` reads only `PayrollCalculationInput` quantities and `RulePack`/`RuleValue` | Base salary, allowances (including `taxable`/`insurable` flags), and effective salary changes never affect calculated amounts; `payroll_items.contract_id` and `snapshot` remain unfilled schema slots. |
| 6 | Rule packs (`RulePackResolver`) ↔ `PayrollCalculator` | partial | `PayrollCalculator::calculate` consumes a `RulePack` and looks up `RuleValue` keys (`amountFor`), and enforces synthetic-pack rules; `RulePackResolver::forDate`/`value` has `no reference found` in `app/` outside tests, `forDate` does not eager-load `values` required by the calculator, and no service composes them | The calculator is genuinely rule-pack-driven in tests only; effective-dated pack selection, ambiguity rejection, and value lookup have no runtime effect until a payroll pipeline composes resolver → calculator. |
| 7 | Rule packs ↔ HTTP admin | no | `no reference found` for `RulePack` in `routes/modules/*.php`, `app/Http/Controllers`, `app/Http/Requests`, `app/Policies`, or `RolesAndPermissionsSeeder` permissions; only `RulePackRegistry`/`RulePackResolver` services and the unregistered `SyntheticRulePackSeeder` exist | Packs can only be created or approved programmatically; there is no HTTP admin/approval flow or permission gate, and `RulePackRegistry::approve` records no audit entry. |
| 8 | Payroll models/calculator ↔ HTTP, policies, permissions, views | no | `no reference found` for `PayrollRun`, `PayrollItem`, `PayrollItemLine`, `PayrollPreflightIssue`, or `PayrollCalculator` in payroll routes/controllers/requests/policies/permissions/views; `PayrollRunService` named in `app/Models/PayrollRun.php` docblock does not exist | Payroll is schema plus a unit-tested calculation library only; no user can create, run, approve, or lock a run, and immutability guards protect rows that no HTTP path writes. |
| 9 | Audit ↔ writes | partial | 48 `AuditLog::record(` call sites in `app/`: Auth controllers 5, Settings `CompanySettingsController` 1, `Services/Identity` 3, `Services/Organization` 9, `Services/People` 14, `Services/Time` 16; `Services/Rules`, `Services/Payroll`, and other controllers 0 | Business writes in organization, people, time, leave, and identity are broadly audited, but rule-pack create/approve, preview deletion/commit cleanup, onboarding's aggregate branch/user writes, and derived attendance-day rebuilds are not separately audited. |

## Tenancy coverage

Inventory of every Eloquent model whose table has a `company_id` column (from `database/migrations` and `app/Models`, Part 7, 2026-12-19). `BelongsToCompany` refers to `App\Models\Concerns\BelongsToCompany`, whose global `company` scope filters by `Auth::user()?->company_id` and auto-fills `company_id` on create only when an authenticated user has a company.

| Model | Table | `company_id` | Uses `BelongsToCompany` | Notes / evidence |
|---|---|---|---|---|
| `AllowanceType` | `allowance_types` | non-null | yes | `app/Models/AllowanceType.php` |
| `AttendanceDay` | `attendance_days` | non-null | yes | `app/Models/AttendanceDay.php` |
| `AttendanceDayCorrection` | `attendance_day_corrections` | non-null | yes | `app/Models/AttendanceDayCorrection.php` |
| `AttendanceImportBatch` | `attendance_import_batches` | non-null | yes | `app/Models/AttendanceImportBatch.php` |
| `AttendanceImportPreview` | `attendance_import_previews` | non-null | yes | `app/Models/AttendanceImportPreview.php` |
| `AttendancePunch` | `attendance_punches` | non-null | yes | `app/Models/AttendancePunch.php` |
| `Branch` | `branches` | non-null | yes | `app/Models/Branch.php` |
| `Contract` | `contracts` | non-null | yes | `app/Models/Contract.php` |
| `ContractAllowance` | `contract_allowances` | non-null | yes | `app/Models/ContractAllowance.php` |
| `Department` | `departments` | non-null | yes | `app/Models/Department.php` |
| `Dependent` | `dependents` | non-null | yes | `app/Models/Dependent.php` |
| `Document` | `documents` | non-null | yes | `app/Models/Document.php` |
| `Employee` | `employees` | non-null | yes | `app/Models/Employee.php` |
| `Holiday` | `holidays` | non-null | yes | `app/Models/Holiday.php` |
| `LeaveEntry` | `leave_entries` | non-null | yes | `app/Models/LeaveEntry.php` |
| `LeaveType` | `leave_types` | non-null | yes | `app/Models/LeaveType.php` |
| `PayPeriod` | `pay_periods` | non-null | yes | `app/Models/PayPeriod.php` |
| `PayrollRun` | `payroll_runs` | non-null | yes | `app/Models/PayrollRun.php` |
| `Position` | `positions` | non-null | yes | `app/Models/Position.php` |
| `SalaryChange` | `salary_changes` | non-null | yes | `app/Models/SalaryChange.php` |
| `WorkweekDay` | `workweek_days` | non-null | yes | `app/Models/WorkweekDay.php` |
| **`AuditLog`** | `audit_logs` | nullable | **no — finding** | `app/Models/AuditLog.php`; reads filtered explicitly in `AuditLogController::index` and `ShellComposer`; writes set `company_id` in `AuditLog::record` |
| **`RulePack`** | `rule_packs` | nullable | **no — finding (intentional)** | `app/Models/RulePack.php`; global packs (`company_id = null`) must stay resolvable; `RulePackResolver` and `RulePackRegistry` filter explicitly |
| **`User`** | `users` | nullable | **no — finding** | `app/Models/User.php`; listing/owner-count filtered explicitly in `UserController`, target access checked in `UserPolicy`, login/reset lookups are global |

Related child/root tables without the `company_id` trait question:

- `PayrollItem`, `PayrollItemLine`, and `PayrollPreflightIssue` have no `company_id` column; each has its own `company` global scope via the parent `payroll_runs.company_id` (`app/Models/PayrollItem.php`, `PayrollItemLine.php`, `PayrollPreflightIssue.php`).
- `RuleValue` has no `company_id` column and no global scope; it is parent-owned through `rule_packs.company_id` and currently read via a resolved `RulePack` (`app/Models/RuleValue.php`).
- `Company` is the root tenant (no scope needed); Spatie RBAC tables are global (`teams` disabled); sessions/cache/jobs tables are infrastructure.

## Known open gaps

1. Payroll run lifecycle service is absent (`PayrollRunService`, W2-PAY-05): no draft → preflight → calculated → reviewed → approved → locked transitions.
2. One active payroll run per company/period is not enforced; `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` is skipped pending W2-PAY-05.
3. Payroll preflight checks are absent (W2-PAY-03); only the `payroll_preflight_issues` table and model exist.
4. Payroll is synthetic-only and unwired to HTTP/UI; no routes, controllers, or views.
5. Basis confirmation (F09) has no implementation, so the calculation basis cannot yet be reviewed and approved.
6. Payslip (F13), insurance list (F14), tax report (F15), and deadline/penalty visibility (F18) have no implementation.
7. Rule-pack values are synthetic and no 1405/1406 legal rates are verified; the calculator's rounding mode is an unapproved synthetic candidate pending W2-PAY-09.
8. Leave has a known failing feature test at `tests/Feature/LeaveTest.php:506`; balances/entitlements and payroll coupling are absent.
9. Attendance, leave, and holidays are not yet coupled to payroll totals.
10. Backup/restore exists only as shell scripts and is not exercised by an automated restore drill in the test suite.
11. Tenancy findings (Part 7, not changed): `App\Models\AuditLog` (`app/Models/AuditLog.php`), `App\Models\RulePack` (`app/Models/RulePack.php`, intentional for global packs), and `App\Models\User` (`app/Models/User.php`) have a `company_id` column but do not use `BelongsToCompany`; they rely on explicit company filtering. `App\Models\RuleValue` (`app/Models/RuleValue.php`) has no tenant global scope and relies on access through a resolved `RulePack`.
12. Rule packs have no HTTP admin/approval flow, route, controller, or permission (Connection Matrix rows 7); `RulePackRegistry::create`/`approve` and `RulePackResolver` are service-only and `RulePackRegistry` writes no audit entries.
13. The connection gaps recorded in the Connection Matrix remain open: attendance ignores the company calendar and leave; contracts, allowances, and salary changes do not feed `PayrollCalculator`; `RulePackResolver` is not composed with `PayrollCalculator`; payroll models/calculator have no HTTP, policies, permissions, or views.
