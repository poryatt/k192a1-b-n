# Tests — single home for test health and counts

## 1. Run

PHP gotcha: PATH `php` is 8.0.30 and fails `vendor/composer/platform_check.php` (requires >= 8.4.1). Use `C:\tools\php84\php.exe` (PHP 8.4.29) for every command.

```powershell
C:\tools\php84\php.exe artisan test
C:\tools\php84\php.exe vendor/bin/pint --test
C:\tools\php84\php.exe artisan assets:css --check
C:\tools\php84\php.exe scripts/refactor/route-verify.php
C:\tools\php84\php.exe scripts/refactor/route-snapshot.php <tmp>   # diff vs docs/refactor/baseline/routes.txt
C:\tools\php84\php.exe scripts/ops/ops.php lint
```

## 2. Latest run

Date: 2026-12-22 · commit: 52242c1 (S00 merged) · tests: 279 · assertions: 2070 · failures: 1 · skipped: 1 · duration: 142,648 ms · routes: 81 · pint: pass.

Wave 0 S00 passed with the same known failure/skip; synthetic golden checksum unchanged (`cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`).

## 3. Checkpoints

| ID | After | Commit | Tests | Assertions | Failures | Routes | Pint |
|---|---|---|---|---|---|---|---|
| A | Part 0 (main as found) | 6ba36c5 | 219 | 1592 | 1 | 83 | pass |
| B | Part 1 (after merges) | 4fb7e98 | 276 | 1901 | 1 | 83 | fail |
| C | Part 2 (docs diet) | 480557e | 276 | 1901 | 1 | 83 | fail |
| D | Part 3 (remove dev leftovers) | 29a55af | 269 | 1798 | 1 | 81 | fail |
| E | Part 4 (frontend structure) | be03c56 | 270 | 1799 | 1 | 81 | fail |
| F | Part 5 (routes & namespaces) | 8dc7fc8 | 270 | 1807 | 1 | 81 | fail |
| G | Part 6 (services & form requests) | b688466 | 270 | 1807 | 1 | 81 | fail |
| H | Part 7 (E2E smoke & truth docs) | 9f832e1 | 271 | 1903 | 1 | 81 | fail |
| I | Part 8 (cleanup complete) | 619f6f4 | 271 | 1903 | 1 | 81 | fail |
| OPS-0 | ops memory preflight 2026-12-20 | 8d36279 | 271 | 1903 | 1 | 81 | fail |
| OPS-1 | ops memory final gates 2026-12-20 | cabc6ac | 271 | 1903 | 1 | 81 | pass |
| W0-S00 | S00 merged (Wave 0) | 52242c1 | 279 | 2070 | 1 | 81 | pass |

## 4. Known failures and skips

**FAIL-1** · `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only`
- Symptom: `assertDontSee('ثبت درخواست مرخصی')` fails at `tests/Feature/LeaveTest.php:506`; the accountant page contains that string.
- Root cause: create-leave card is correctly hidden behind `@if ($canManage)` at `resources/views/leave/index.blade.php:59`; the header notification bell renders the
  latest 6 `AuditLog` rows for every user (`app/View/Composers/ShellComposer.php:19`, `resources/views/layouts/app.blade.php:260-266`) and shows the audit label
  `leave.entry_created` = «ثبت درخواست مرخصی» (`app/Support/Audit/Map/leave.php:6`).
- Fix owner: S01 / S14 (ledger L-019, L-102, L-157).
- Safe to ignore? No — security/behavior decision, do not fix in the ops task.

**SKIP-1** · `Tests\Feature\PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused`
- Symptom: marked skipped at `tests/Feature/PayrollSchemaTest.php:254` (`markTestSkipped`, line 256).
- Root cause: pending W2-PAY-05 `PayrollRunService`: one active run per company/period not enforced yet.
- Fix owner: S08 (W2-PAY-05).
- Safe to ignore? Yes for unrelated slices.

## 5. Coverage map

Counts from `grep -c "function test_"` per file (static, 2026-12-20; some tests use data providers so PHPUnit test totals can exceed method counts).

| Feature | test files (methods) | test count |
|---|---|---|
| F01 | OrganizationTest (7), OrganizationDeletionTest (7), CompanyOnboardingTest (5) | 19 |
| F02 | EmployeeTest (9), EmployeeValidationTest (9), DependentTest (10), DocumentTest (10), EmployeeBankTest (5), NationalIdHashKeyTest (5) | 48 |
| F03 | ContractTest (21) | 21 |
| F04 | AttendancePreviewTest (19) | 19 |
| F05 | AttendanceTest (13) | 13 |
| F06, F07 | AttendanceAdministrationTest (17) | 17 |
| F08 | RulePackTest (12) | 12 |
| F10, F12, A6 | PayrollSchemaTest (10) | 10 |
| F11, A6 | PayrollCalculationTest (16), Unit/Payroll/GoldenTest (3) | 19 |
| F16, A2 | UserManagementTest (10), ReadOnlyAccessTest (3) | 13 |
| F16, A1 | AuthenticationTest (8), PasswordResetTest (6) | 14 |
| F16, A3 | DashboardAndAuditTest (5) | 5 |
| A4 | HolidayTest (14) | 14 |
| A5 | LeaveTest (13) | 13 |
| cross-cutting | RtlShellTest (4), MotionShellTest (3), ExtensionPointsTest (4), SupportValidationTest (2), CssBuildTest (1), ParallelSafetyTest (8) | 22 |
| end-to-end | EndToEnd/CoreFlowTest (1) | 1 |

## 6. Features without tests

F09 (basis confirmation), F13 (payslip), F14 (insurance list), F15 (payroll tax), F17 (backup/restore, shell scripts only), F18 (deadlines/penalties).
