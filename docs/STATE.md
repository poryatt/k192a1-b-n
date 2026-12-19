# Project state

Date: 2026-12-18
Commit at writing: `6f3e8d2`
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
