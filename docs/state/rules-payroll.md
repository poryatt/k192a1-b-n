# Evidence — rules-payroll (F08–F15, F18, A6)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

### F08

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F08 | Versioned rule pack | tested | Routes `settings.rule-packs.*`; `App\Http\Controllers\Settings\RulePackController`, `App\Http\Requests\Settings\StoreRulePackRequest`, `App\Policies\RulePackPolicy`, `App\Services\Rules\RulePackRegistry`, `App\Services\Rules\RulePackResolver`; `App\Models\RulePack`, `App\Models\RuleValue`; `RulePermissionsSeeder`, `SyntheticRulePackSeeder`; `tests/Feature/RulePackTest.php`, `tests/Feature/RulePackAdminTest.php`; `2026_12_15_000710_create_rule_pack_tables.php`; checksum/SoD ADR-033 |

### F09

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F09 | Basis confirmation | tested | Routes `payroll.readiness.index/show/confirm`; `App\Http\Controllers\Payroll\ReadinessController`, `App\Http\Requests\Payroll\ConfirmBasisRequest`, `App\Services\Payroll\BasisService`; `App\Models\PayrollBasisConfirmation`; `PayrollReadinessPermissionsSeeder`; `resources/views/payroll/readiness.blade.php`, nav partial; `tests/Feature/PayrollReadinessTest.php`; `2026_12_20_070100_create_payroll_basis_confirmations_table.php` |

### F10

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F10 | Preflight | tested | `App\Services\Payroll\PreflightService`, `App\Models\PayrollPreflightIssue`; preview wired into `ReadinessController` + readiness view; `tests/Feature/PayrollReadinessTest.php`; `2026_12_20_070100_create_payroll_basis_confirmations_table.php`. Attendance close has a separate `AttendancePreflight` under F04/F05. |

### F11

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F11 | Payroll calculation | tested | `App\Services\Payroll\Calculation\PayrollCalculator` (DB-free, canonical checksums), `PayrollInputAssembler`, `PayrollCalculationService`, `App\DTO\Payroll\{PayrollCalculationResult,PayrollLineRequest,PayrollLineResult}`; HTTP/UI `payroll.runs.*` routes, `App\Http\Controllers\Payroll\PayrollRunController`, `StorePayrollRunRequest`/`TransitionPayrollRunRequest`/`PreflightAckRequest`, `PayrollRunPolicy`, `resources/views/payroll/{index,show}.blade.php`; `tests/Feature/PayrollCalculationPipelineTest.php`, `PayrollWorkspaceTest.php`, `PayrollCalculationTest.php`, `tests/Unit/Payroll/GoldenTest.php` |

### F12

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F12 | Review, approval, lock | tested | `App\Services\Payroll\PayrollRunService` (guarded create/calculate/review/approve/lock/void/supersede with owner-only `payroll.approve`), `InvalidPayrollTransition`, `App\Services\Payroll\PreflightService`; HTTP/UI routes `payroll.index`/`payroll.runs.*`/`payroll.warnings.acknowledge`, `PayrollRunController`, three payroll FormRequests, `PayrollRunPolicy`, `PayrollRunPermissionsSeeder`, `resources/views/payroll/{index,show}.blade.php`, nav partial, `resources/css/209-payroll.css`; `tests/Feature/PayrollLifecycleTest.php`, `PayrollWorkspaceTest.php`, `PayrollSchemaTest.php`; `2026_12_20_080100_widen_payroll_item_line_category.php` |

### F13

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F13 | Payslip | tested | Routes `payslips.*` (4) with inline throttles; `App\Http\Controllers\Payroll\PayslipController`, `App\Policies\PayslipPolicy`, `App\Services\Payroll\PayslipService` (generate/printData/batchData/snapshots/assertIntegrity, 250/page), immutable `App\Models\PayslipSnapshot`; `resources/views/payslips/{index,print}.blade.php`, `resources/views/partials/nav/payslips.blade.php`, `resources/css/210-payslips.css`, `App\Support\Audit\Map\payslips.php`, `PayslipPermissionsSeeder` (`payslips.view`); `tests/Feature/PayslipTest.php` (14); `2026_12_20_100100_create_payslip_snapshots_table.php`; S10 `5471009` |

### F14

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F14 | Insurance list | tested | `StatutoryFilingService`, `filings.*` routes, `filings/index` view, `InsuranceFilingTest` (6 methods, passing in full suite). Portal format unverified (ADR-035). S11 `8cfdfef`. |

### F15

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F15 | Payroll tax | tested | Monthly and annual reports from frozen `tax.*` lines; `TaxFilingTest` (8 methods, passing in full suite). No tax rates or brackets are implemented. S11 `8cfdfef`. |

### F18

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F18 | Deadlines and penalty visibility | tested | S12: routes `deadlines.*`, `notifications.read`; `DeadlineController`, `DeadlineService`, `NotificationService`; `DeadlineOccurrence`, `Notification`; `2026_12_20_120100_create_deadline_and_notification_tables.php`; `DeadlinePermissionsSeeder`; `tests/Feature/DeadlinesNotificationsTest.php` (14 methods, passing in full suite, `1db9c74`). Penalty calculation gated (`G-DEADLINES`). |

### A6

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A6 | Payroll mechanism (merged in Part 1, wired in S09) | tested | `PayrollCalculator`, `PayrollRun`/`PayrollItem`/`PayrollItemLine`/`PayrollPreflightIssue`, payroll migrations; HTTP workspace routes/controller/requests/policy/views + `PayrollRunPermissionsSeeder`; `GoldenTest.php`, `PayrollSchemaTest.php`, `PayrollWorkspaceTest.php` |
