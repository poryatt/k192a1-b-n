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
| F11 | Payroll calculation | service | `App\Services\Payroll\Calculation\PayrollCalculator`; `tests/Feature/PayrollCalculationTest.php`, `tests/Unit/Payroll/GoldenTest.php`; no route/controller/view |

### F12

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F12 | Review, approval, lock | schema | `payroll_runs` migration; `App\Models\PayrollRun` enforces locked/void immutability; `PayrollSchemaTest.php`. `PayrollRunService` (status transitions) is absent. |

### F13

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F13 | Payslip | none | No payslip route, service, model, migration, view, or test found. |

### F14

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F14 | Insurance list | none | No insurance-list route, service, model, migration, view, or test. Only employee/company insurance identifiers and allowance flags exist. |

### F15

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F15 | Payroll tax | none | No tax calculation or report route, service, model, migration, view, or test. Only `taxable` flags on allowance types. |

### F18

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F18 | Deadlines and penalty visibility | none | No deadline/penalty route, service, model, migration, view, or test. Attendance preview expiry is unrelated. |

### A6

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A6 | Payroll mechanism (merged in Part 1, not wired) | service | `PayrollCalculator`, `PayrollRun`/`PayrollItem`/`PayrollItemLine`/`PayrollPreflightIssue`, payroll migrations; `GoldenTest.php`, `PayrollSchemaTest.php`; no route/controller/view |
