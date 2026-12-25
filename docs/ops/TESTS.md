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

Date: 2026-12-25 · commit: eea3150 (S11 `8cfdfef` + S12 `1db9c74` merged on `a30c56c`, verified) · tests: 538 · assertions: 6978 · failures: 0 · skipped: 0 · duration: 424,854 ms · routes: 113 · pint: pass.

S14 (2026-12-25, uncommitted) is **not** covered by that run: `LeaveWorkflowBalanceTest` (14 tests) and the updated
counts (32 permissions, 116 routes) have never executed.

Wave 5 S08 added payroll calculation and run lifecycle services: DB-free `PayrollCalculator`/DTOs, `PayrollInputAssembler`,
atomic `PayrollCalculationService` persistence, `PayrollRunService` guarded lifecycle transitions with owner-only `payroll.approve`,
immutable run guards, audit map entries and additive line-category migration; 27 tests and the `PayrollSchemaTest` skip resolved.
Wave 6 S09 added the HTTP workspace: 10 `payroll.*` routes with inline write throttles, thin `PayrollRunController`,
3 FormRequests, `PayrollRunPolicy`, additive owner-only `payroll.approve` seeder, Persian index/show views, nav link and
`209-payroll.css`; 14 HTTP/UI tests, route baseline 102, no skipped tests; synthetic golden total checksum refreshed after
S08 arithmetic verification (`2e7ea6e1a7ce22b0f7e67cdad710194668fe74926eda1934304570756d848d35`).
S10 (`5471009`, merged from PR #6) adds the payslip surfaces: thin `PayslipController`, `PayslipPolicy`, 4 `payslips.*` routes
with inline throttles, Persian index/A4 print views, nav partial, scoped `210-payslips.css`, audit map, additive `payslips.view`
seeder (27 permissions), route baseline 106 and 14 `PayslipTest` tests (188 assertions); no tests skipped; Pint/CSS/route-verify pass.
S11 (`8cfdfef`) and S12 (`1db9c74`) merged on `a30c56c` and verified on PHP 8.4: filings HTTP/UI/permissions/ADR-035 plus rule-pack deadlines and
permission-scoped notifications; 28 slice tests (14 + 14) pass; route baseline 113, 31 permissions. Fixed stale expected counts in
`ParallelSafetyTest` and `PayrollReadinessTest` (`eea3150`); no test skipped or weakened.

S15 is **not** covered either: `AttendanceDeviceAdapterTest` (14 tests) has never executed, and its route-baseline line was
added by hand (117 routes expected).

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
| W1-S01 | S01 merged (Wave 1) | 4543171 | 304 | 2394 | 0 | 81 | pass |
| W2-S02 | S02 merged (Wave 2) | a889210 | 326 | 2731 | 0 | 81 | pass |
| W2-S03 | S03 merged (Wave 2) | 9155248 | 351 | 3301 | 0 | 82 | pass |
| W2-S04 | S04 merged (Wave 2) | b0ba80a | 376 | 3672 | 0 | 82 | pass |
| W3-S05 | S05 merged (Wave 3) | 1ca937a | 403 | 4276 | 0 | 82 | pass |
| W2-S06 | S06 merged (Wave 2) | 9cdee4d | 431 | 4835 | 0 | 89 | pass |
| W4-S07 | S07 merged (Wave 4) | 9f99ad4 | 455 | 5301 | 0 | 92 | pass |
| W5-S08 | S08 merged (Wave 5) | 5cbd62c | 482 | 6008 | 0 | 92 | pass |
| W6-S09 | S09 merged (Wave 6) | 81ef772 | 496 | 6624 | 0 | 102 | pass |
| W6-S10 | S10 merged (Wave 6) | 5471009 | 510 | 6812 | 0 | 106 | pass |
| W6-S11/S12 | S11 + S12 merged & verified (Wave 6) | eea3150 | 538 | 6978 | 0 | 113 | pass |

## 4. Known failures and skips

**FAIL-1** · `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only`
- Status: **resolved by S01** on 2026-12-22 — the bell/audit map no longer leaks to roles without `audit.view`, and the assertion is scoped to `<main>` per S01 §12; `LeaveTest` passes 13/13.

**SKIP-1** · `Tests\Feature\PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused`
- Status: **resolved by S08** on 2026-12-24 — the duplicate active run test is implemented (service message + raw unique-key `QueryException`) and passing; no skipped tests remain.

## 5. Coverage map

Counts from `grep -c "function test_"` per file (static, updated 2026-12-25 for S10; some tests use data providers so PHPUnit test totals can exceed method counts).

| Feature | test files (methods) | test count |
|---|---|---|
| F01 | OrganizationTest (7), OrganizationDeletionTest (7), CompanyOnboardingTest (5), OrganizationCompletionTest (22) | 41 |
| F02 | EmployeeTest (9), EmployeeValidationTest (9), DependentTest (10), DocumentTest (10), EmployeeBankTest (5), NationalIdHashKeyTest (5), EmployeeFileHardeningTest (25) | 73 |
| F03 | ContractTest (21), ContractCompensationTest (25) | 46 |
| F04 | AttendancePreviewTest (19), AttendanceImportIntegrityTest (14) | 33 |
| F05 | AttendanceTest (13) | 13 |
| F06, F07 | AttendanceAdministrationTest (17) | 17 |
| S05, A4, A5 | AttendanceCalendarLeaveTest (13) | 13 |
| F08 | RulePackTest (12), RulePackAdminTest (28) | 40 |
| F09, F10 | PayrollReadinessTest (24) | 24 |
| F10, F12, A6 | PayrollSchemaTest (10) | 10 |
| F11, F12, A6 | PayrollCalculationPipelineTest (13), PayrollLifecycleTest (14), PayrollWorkspaceTest (14) | 41 |
| F11, A6 | PayrollCalculationTest (16), Unit/Payroll/GoldenTest (3) | 19 |
| F13 | PayslipTest (14) | 14 |
| F14, F15 | InsuranceFilingTest (6), TaxFilingTest (8) | 14 |
| F18 | DeadlinesNotificationsTest (14) | 14 |
| F16, A2 | UserManagementTest (10), ReadOnlyAccessTest (3) | 13 |
| F16, A1 | AuthenticationTest (8), PasswordResetTest (6) | 14 |
| F16, A3 | DashboardAndAuditTest (5) | 5 |
| A4 | HolidayTest (14) | 14 |
| A5 | LeaveTest (13) | 13 |
| cross-cutting | RtlShellTest (4), MotionShellTest (3), ExtensionPointsTest (4), SupportValidationTest (2), CssBuildTest (1), ParallelSafetyTest (8) | 22 |
| S01 | SecurityAuditHardeningTest (25) | 25 |
| end-to-end | EndToEnd/CoreFlowTest (1) | 1 |

## 6. Features without tests

F17 (backup/restore, shell scripts only).
S11 and S12 test files ran green in the 538-test suite on 2026-12-25.
