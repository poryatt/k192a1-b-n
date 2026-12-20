# Evidence — tenancy (Tenancy coverage)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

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
