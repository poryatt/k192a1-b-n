# 06 — Ownership Map: file → owning slice, shared files, parallel-safety prerequisites

Role: R3 review output. Sources: `03_SLICES/S00…S19` §2/§13/§14, `07_ID_ALLOCATION.md` §1–§3, `05_CONTRACTS.md`, `04_DEPENDENCY_AND_WAVES.md`. This file is the **ownership authority** for BUILD: a builder writes only the paths its slice owns below. No application code is written by this document.

## 1. Rules

1. **One final owner per file.** Every application path in a slice §14 has exactly one final owner listed in §3 (234 unique paths; the four cross-slice handoff paths appear under their final owner only). A builder must not create or edit a path owned by another slice, a shared file in §4, or a path outside its slice §14.
2. **The ≤12 cap is on files a slice creates or modifies**: each slice §14 lists ≤12 application files (`07_ID_ALLOCATION.md` §1). Tests, ADRs and docs are excluded from the cap. Three S00-created demo seeders are handed off as **KEEP** ownership rows to S02/S03/S05 without being re-edited by them (`OrganizationDemoSeeder`, `EmployeeDemoSeeder`, `TimeDemoSeeder`); they count as 0 created/modified files for the receiving slice. S02, S03 and S05 therefore own 13 final rows while creating/modifying only their §14 12 files (see §2).
3. **Handoff edit rule.** `partials/shell/audit-bell.blade.php` (S00→S01), `dashboard/sections/00-onboarding.blade.php` (S00→S02), `Demo/ContractDemoSeeder.php` (S00→S04) and `partials/nav/payroll.blade.php` (S07→S09) are created by the earlier slice in its wave and later edited only by the designated final owner. Handoff KEEP files stay untouched.
4. **Wave order gates file creation.** S00 (wave 0) creates all globs/loaders before any other slice; each later slice creates/edits only its own paths after every provider slice in its `Requires` is merged (`04_DEPENDENCY_AND_WAVES.md` §5).
5. **Existing code not listed in a slice §14 is never modified** by that slice (including shared models, factories, policies, requests, views and tests not named in §12/§14).
6. **Shared files** in §4 (orchestrator-only, generated, protected) are never written by builders. Glob-loaded extension folders need no central file edit; a slice adds only its own uniquely named file.

## 2. Per-slice file counts (cap verification)

| Slice | Wave | §14 files created/modified (≤12) | Handoff-KEEP owned rows (0 edits) | Final owned rows in §3 | Handoff edit / note |
|---|---:|---:|---:|---:|---|
| S00 | 0 | 12 | 0 | 6 | Creates 12; hands off 6 (audit-bell → S01, 00-onboarding → S02, `DemoData` domain seeders → S02/S03/S04/S05); retains 6 |
| S01 | 1 | 12 | 0 | 12 | Final owner of `partials/shell/audit-bell.blade.php` (edit) |
| S02 | 2 | 12 | 1 (`Demo/OrganizationDemoSeeder.php`) | 13 | Final owner of `dashboard/sections/00-onboarding.blade.php` (edit); `OrganizationDemoSeeder` KEEP |
| S03 | 2 | 12 | 1 (`Demo/EmployeeDemoSeeder.php`) | 13 | `EmployeeDemoSeeder` KEEP (S00 split must be PII-safe/executable) |
| S04 | 2 | 12 | 0 | 12 | Final owner of `Demo/ContractDemoSeeder.php` (edit via services) |
| S05 | 3 | 12 | 1 (`Demo/TimeDemoSeeder.php`) | 13 | `TimeDemoSeeder` KEEP |
| S06 | 2 | 12 | 0 | 12 | — |
| S07 | 4 | 12 | 0 | 11 | Hands off `partials/nav/payroll.blade.php` to S09 |
| S08 | 5 | 12 | 0 | 12 | Owns `Map/payroll.php`; S09 reads labels only |
| S09 | 6 | 11 | 0 | 11 | Final owner of `partials/nav/payroll.blade.php` (edit) |
| S10 | 6 | 12 | 0 | 12 | — |
| S11 | 6 | 12 | 0 | 12 | — |
| S12 | 4 | 12 | 0 | 12 | — |
| S13 | 7 | 12 | 0 | 12 | Includes scripts `scripts/db-backup`, `scripts/db-restore-check` |
| S14 | 8 | 12 | 0 | 12 | — |
| S15 | 8 | 12 | 0 | 12 | — |
| S16 | 8 | 12 | 0 | 12 | — |
| S17 | 8 | 12 | 0 | 12 | — |
| S18 | 9 | 12 | 0 | 12 | — |
| S19 | 9 | 11 | 0 | 11 | — |
| **Total** | | **238 entries (234 unique)** | **3 KEEP** | **234 unique** | Four duplicated §14 entries resolve to one final owner each |

S00 §14 has 12 entries; its three KEEP demo seeders transfer to S02/S03/S05 ownership after S00 while remaining unmodified (S02/S03/S05 §2 mark them `KEEP (S00 handoff)`). Every slice creates/modifies ≤12 application files; no final owner is assigned to two slices.

## 3. Final owner by slice (exact paths)

Every path below is relative to the repository root. Origin slice = slice that creates the file in its wave; a different origin with a handoff note means the earlier slice creates it and the final owner edits it later (or owns it as KEEP).
### S00 — 6 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `database/seeders/DemoDataSeeder.php` | S00 | S00 |  |
| `database/seeders/Permissions/00BasePermissionsSeeder.php` | S00 | S00 |  |
| `database/seeders/RolesAndPermissionsSeeder.php` | S00 | S00 |  |
| `resources/views/dashboard.blade.php` | S00 | S00 |  |
| `resources/views/layouts/app.blade.php` | S00 | S00 |  |
| `routes/web.php` | S00 | S00 |  |

### S01 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/Auth/LoginController.php` | S01 | S01 |  |
| `app/Http/Middleware/AssignRequestContext.php` | S01 | S01 |  |
| `app/Http/Middleware/SecurityHeaders.php` | S01 | S01 |  |
| `app/Models/AuditLog.php` | S01 | S01 |  |
| `app/Models/Concerns/BelongsToCompany.php` | S01 | S01 |  |
| `app/Policies/CompanyPolicy.php` | S01 | S01 |  |
| `app/Services/Identity/UserService.php` | S01 | S01 |  |
| `app/Support/Audit/Map/base.php` | S01 | S01 |  |
| `bootstrap/app.php` | S01 | S01 |  |
| `database/migrations/2026_12_20_010100_add_audit_context_columns.php` | S01 | S01 |  |
| `resources/views/errors/500.blade.php` | S01 | S01 |  |
| `resources/views/partials/shell/audit-bell.blade.php` | S01 | S00 | handoff from S00: extracted S00, logic edited by S01 |

### S02 — 13 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/Auth/OnboardingController.php` | S02 | S02 |  |
| `app/Http/Controllers/Settings/CompanySettingsController.php` | S02 | S02 |  |
| `app/Http/Requests/Organization/StoreDepartmentRequest.php` | S02 | S02 |  |
| `app/Http/Requests/Organization/UpdateDepartmentRequest.php` | S02 | S02 |  |
| `app/Http/Requests/Settings/UpdateCompanyRequest.php` | S02 | S02 |  |
| `app/Services/Organization/OrganizationService.php` | S02 | S02 |  |
| `app/Support/Audit/Map/organization.php` | S02 | S02 |  |
| `database/migrations/2026_12_20_020100_harden_organization_constraints.php` | S02 | S02 |  |
| `database/seeders/Demo/OrganizationDemoSeeder.php` | S02 | S00 | handoff from S00: created S00, fixtures owned by S02 (S02 §14 does not re-edit) |
| `resources/views/dashboard/sections/00-onboarding.blade.php` | S02 | S00 | handoff from S00: extracted S00, onboarding card edited by S02 |
| `resources/views/home.blade.php` | S02 | S02 |  |
| `resources/views/organization/index.blade.php` | S02 | S02 |  |
| `resources/views/settings/users/create.blade.php` | S02 | S02 |  |

### S03 — 13 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/People/DocumentController.php` | S03 | S03 |  |
| `app/Http/Controllers/People/EmployeeController.php` | S03 | S03 |  |
| `app/Models/Dependent.php` | S03 | S03 |  |
| `app/Services/People/DependentService.php` | S03 | S03 |  |
| `app/Services/People/DocumentService.php` | S03 | S03 |  |
| `app/Services/People/EmployeeService.php` | S03 | S03 |  |
| `app/Support/Audit/Map/people.php` | S03 | S03 |  |
| `database/factories/EmployeeFactory.php` | S03 | S03 |  |
| `database/migrations/2026_12_20_030100_harden_dependents_and_documents.php` | S03 | S03 |  |
| `database/seeders/Demo/EmployeeDemoSeeder.php` | S03 | S00 | handoff from S00: created S00, fixtures owned by S03 (S03 §14 does not re-edit) |
| `resources/views/employees/index.blade.php` | S03 | S03 |  |
| `resources/views/employees/partials/dependents.blade.php` | S03 | S03 |  |
| `routes/modules/people.php` | S03 | S03 |  |

### S04 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/People/ContractController.php` | S04 | S04 |  |
| `app/Http/Requests/People/StoreContractAllowanceRequest.php` | S04 | S04 |  |
| `app/Models/AllowanceType.php` | S04 | S04 |  |
| `app/Models/Contract.php` | S04 | S04 |  |
| `app/Models/SalaryChange.php` | S04 | S04 |  |
| `app/Services/People/AllowanceTypeService.php` | S04 | S04 |  |
| `app/Services/People/CompensationResolver.php` | S04 | S04 |  |
| `app/Services/People/ContractService.php` | S04 | S04 |  |
| `database/factories/SalaryChangeFactory.php` | S04 | S04 |  |
| `database/seeders/Demo/ContractDemoSeeder.php` | S04 | S00 | handoff from S00: split S00, contract/allowance demo edited by S04 |
| `resources/views/contracts/show.blade.php` | S04 | S04 |  |
| `resources/views/settings/allowance-types.blade.php` | S04 | S04 |  |

### S05 — 13 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Models/AttendanceDayCorrection.php` | S05 | S05 |  |
| `app/Services/Time/AttendanceImportService.php` | S05 | S05 |  |
| `app/Services/Time/AttendancePreflight.php` | S05 | S05 |  |
| `app/Services/Time/AttendancePreviewService.php` | S05 | S05 |  |
| `app/Services/Time/AttendanceSummaryService.php` | S05 | S05 |  |
| `app/Services/Time/CalendarSnapshotService.php` | S05 | S05 |  |
| `app/Services/Time/LeaveService.php` | S05 | S05 |  |
| `app/Services/Time/PayPeriodService.php` | S05 | S05 |  |
| `app/Services/Time/WorkingDayCalculator.php` | S05 | S05 |  |
| `app/Support/Audit/Map/attendance.php` | S05 | S05 |  |
| `database/migrations/2026_12_20_050100_add_calendar_snapshots_and_import_provenance.php` | S05 | S05 |  |
| `database/seeders/Demo/TimeDemoSeeder.php` | S05 | S00 | handoff from S00: created S00, fixtures owned by S05 (S05 §14 does not re-edit) |
| `routes/console.php` | S05 | S05 |  |

### S06 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/Settings/RulePackController.php` | S06 | S06 |  |
| `app/Http/Requests/Settings/StoreRulePackRequest.php` | S06 | S06 |  |
| `app/Models/RulePack.php` | S06 | S06 |  |
| `app/Models/RuleValue.php` | S06 | S06 |  |
| `app/Policies/RulePackPolicy.php` | S06 | S06 |  |
| `app/Services/Rules/RulePackRegistry.php` | S06 | S06 |  |
| `app/Services/Rules/RulePackResolver.php` | S06 | S06 |  |
| `database/seeders/Permissions/RulePermissionsSeeder.php` | S06 | S06 |  |
| `database/seeders/SyntheticRulePackSeeder.php` | S06 | S06 |  |
| `resources/views/settings/rule-packs/form.blade.php` | S06 | S06 |  |
| `resources/views/settings/rule-packs/index.blade.php` | S06 | S06 |  |
| `routes/modules/rules.php` | S06 | S06 |  |

### S07 — 11 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/Payroll/ReadinessController.php` | S07 | S07 |  |
| `app/Http/Requests/Payroll/ConfirmBasisRequest.php` | S07 | S07 |  |
| `app/Models/PayrollBasisConfirmation.php` | S07 | S07 |  |
| `app/Models/PayrollPreflightIssue.php` | S07 | S07 |  |
| `app/Services/Payroll/BasisService.php` | S07 | S07 |  |
| `app/Services/Payroll/PreflightService.php` | S07 | S07 |  |
| `app/Support/Audit/Map/payroll_readiness.php` | S07 | S07 |  |
| `database/migrations/2026_12_20_070100_create_payroll_basis_confirmations_table.php` | S07 | S07 |  |
| `database/seeders/Permissions/PayrollReadinessPermissionsSeeder.php` | S07 | S07 |  |
| `resources/views/payroll/readiness.blade.php` | S07 | S07 |  |
| `routes/modules/payroll_readiness.php` | S07 | S07 |  |

### S08 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/DTO/Payroll/PayrollCalculationResult.php` | S08 | S08 |  |
| `app/DTO/Payroll/PayrollLineRequest.php` | S08 | S08 |  |
| `app/DTO/Payroll/PayrollLineResult.php` | S08 | S08 |  |
| `app/Exceptions/Payroll/InvalidPayrollTransition.php` | S08 | S08 |  |
| `app/Models/PayrollItemLine.php` | S08 | S08 |  |
| `app/Models/PayrollRun.php` | S08 | S08 |  |
| `app/Services/Payroll/Calculation/PayrollCalculator.php` | S08 | S08 |  |
| `app/Services/Payroll/PayrollCalculationService.php` | S08 | S08 |  |
| `app/Services/Payroll/PayrollInputAssembler.php` | S08 | S08 |  |
| `app/Services/Payroll/PayrollRunService.php` | S08 | S08 |  |
| `app/Support/Audit/Map/payroll.php` | S08 | S08 | owned by S08; S09 reads labels only, never edits |
| `database/migrations/2026_12_20_080100_widen_payroll_item_line_category.php` | S08 | S08 |  |

### S09 — 11 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/Payroll/PayrollRunController.php` | S09 | S09 |  |
| `app/Http/Requests/Payroll/PreflightAckRequest.php` | S09 | S09 |  |
| `app/Http/Requests/Payroll/StorePayrollRunRequest.php` | S09 | S09 |  |
| `app/Http/Requests/Payroll/TransitionPayrollRunRequest.php` | S09 | S09 |  |
| `app/Policies/PayrollRunPolicy.php` | S09 | S09 |  |
| `database/seeders/Permissions/PayrollRunPermissionsSeeder.php` | S09 | S09 |  |
| `resources/css/209-payroll.css` | S09 | S09 |  |
| `resources/views/partials/nav/payroll.blade.php` | S09 | S07 | handoff from S07: created S07, final nav link edited by S09 |
| `resources/views/payroll/index.blade.php` | S09 | S09 |  |
| `resources/views/payroll/show.blade.php` | S09 | S09 |  |
| `routes/modules/payroll.php` | S09 | S09 |  |

### S10 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/Payroll/PayslipController.php` | S10 | S10 |  |
| `app/Models/PayslipSnapshot.php` | S10 | S10 |  |
| `app/Policies/PayslipPolicy.php` | S10 | S10 |  |
| `app/Services/Payroll/PayslipService.php` | S10 | S10 |  |
| `app/Support/Audit/Map/payslips.php` | S10 | S10 |  |
| `database/migrations/2026_12_20_100100_create_payslip_snapshots_table.php` | S10 | S10 |  |
| `database/seeders/Permissions/PayslipPermissionsSeeder.php` | S10 | S10 |  |
| `resources/css/210-payslips.css` | S10 | S10 |  |
| `resources/views/partials/nav/payslips.blade.php` | S10 | S10 |  |
| `resources/views/payslips/index.blade.php` | S10 | S10 |  |
| `resources/views/payslips/print.blade.php` | S10 | S10 |  |
| `routes/modules/payslips.php` | S10 | S10 |  |

### S11 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/Filings/StatutoryFilingController.php` | S11 | S11 |  |
| `app/Http/Requests/Filings/GenerateStatutoryFilingRequest.php` | S11 | S11 |  |
| `app/Models/FilingError.php` | S11 | S11 |  |
| `app/Models/StatutoryFiling.php` | S11 | S11 |  |
| `app/Models/StatutoryFilingLine.php` | S11 | S11 |  |
| `app/Services/Filings/CsvExportWriter.php` | S11 | S11 |  |
| `app/Services/Filings/StatutoryFilingService.php` | S11 | S11 |  |
| `app/Support/Audit/Map/filings.php` | S11 | S11 |  |
| `database/migrations/2026_12_20_110100_create_statutory_filing_tables.php` | S11 | S11 |  |
| `database/seeders/Permissions/FilingPermissionsSeeder.php` | S11 | S11 |  |
| `resources/views/filings/index.blade.php` | S11 | S11 |  |
| `routes/modules/filings.php` | S11 | S11 |  |

### S12 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/Deadlines/DeadlineController.php` | S12 | S12 |  |
| `app/Models/DeadlineOccurrence.php` | S12 | S12 |  |
| `app/Models/Notification.php` | S12 | S12 |  |
| `app/Services/Deadlines/DeadlineService.php` | S12 | S12 |  |
| `app/Services/Notifications/NotificationService.php` | S12 | S12 |  |
| `app/Support/Audit/Map/deadlines.php` | S12 | S12 |  |
| `database/migrations/2026_12_20_120100_create_deadline_and_notification_tables.php` | S12 | S12 |  |
| `database/seeders/Permissions/DeadlinePermissionsSeeder.php` | S12 | S12 |  |
| `resources/views/dashboard/sections/90-deadlines.blade.php` | S12 | S12 |  |
| `resources/views/deadlines/index.blade.php` | S12 | S12 |  |
| `resources/views/partials/nav/deadlines.blade.php` | S12 | S12 |  |
| `routes/modules/deadlines.php` | S12 | S12 |  |

### S13 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Console/Commands/RunBackupCommand.php` | S13 | S13 |  |
| `app/Console/Commands/VerifyBackupRestoreCommand.php` | S13 | S13 |  |
| `app/Http/Controllers/Ops/DataExportController.php` | S13 | S13 |  |
| `app/Services/Ops/BackupService.php` | S13 | S13 |  |
| `app/Services/Ops/DataExportService.php` | S13 | S13 |  |
| `app/Support/Audit/Map/exports.php` | S13 | S13 |  |
| `database/seeders/Permissions/ExportPermissionsSeeder.php` | S13 | S13 |  |
| `resources/views/exports/index.blade.php` | S13 | S13 |  |
| `resources/views/partials/nav/exports.blade.php` | S13 | S13 |  |
| `routes/modules/exports.php` | S13 | S13 |  |
| `scripts/db-backup` | S13 | S13 |  |
| `scripts/db-restore-check` | S13 | S13 |  |

### S14 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/Leave/LeaveController.php` | S14 | S14 |  |
| `app/Http/Requests/Leave/AdjustLeaveBalanceRequest.php` | S14 | S14 |  |
| `app/Http/Requests/Leave/DecideLeaveEntryRequest.php` | S14 | S14 |  |
| `app/Models/LeaveBalanceEntry.php` | S14 | S14 |  |
| `app/Services/Time/LeaveBalanceService.php` | S14 | S14 |  |
| `app/Services/Time/LeaveWorkflowService.php` | S14 | S14 |  |
| `app/Support/Audit/Map/leave.php` | S14 | S14 |  |
| `database/migrations/2026_12_20_140100_create_leave_balance_entries_table.php` | S14 | S14 |  |
| `database/seeders/Permissions/LeaveBalancePermissionsSeeder.php` | S14 | S14 |  |
| `resources/views/leave/index.blade.php` | S14 | S14 |  |
| `resources/views/partials/nav/leave.blade.php` | S14 | S14 |  |
| `routes/modules/leave.php` | S14 | S14 |  |

### S15 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Console/Commands/IssueAttendanceDeviceToken.php` | S15 | S15 |  |
| `app/Http/Controllers/Attendance/DevicePushController.php` | S15 | S15 |  |
| `app/Http/Middleware/AuthenticateAttendanceDevice.php` | S15 | S15 |  |
| `app/Http/Requests/Attendance/DevicePushRequest.php` | S15 | S15 |  |
| `app/Models/AttendanceDeviceToken.php` | S15 | S15 |  |
| `app/Services/Attendance/AttendanceDeviceAdapter.php` | S15 | S15 |  |
| `app/Services/Attendance/DeviceTokenService.php` | S15 | S15 |  |
| `app/Services/Attendance/HttpPushAttendanceDeviceAdapter.php` | S15 | S15 |  |
| `app/Support/Audit/Map/attendance_devices.php` | S15 | S15 |  |
| `database/factories/AttendanceDeviceTokenFactory.php` | S15 | S15 |  |
| `database/migrations/2026_12_20_150100_create_attendance_device_tokens_table.php` | S15 | S15 |  |
| `routes/public/device_api.php` | S15 | S15 |  |

### S16 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/Accounting/AccountingController.php` | S16 | S16 |  |
| `app/Http/Requests/Accounting/StoreAccountingMappingRequest.php` | S16 | S16 |  |
| `app/Models/AccountingJournalExport.php` | S16 | S16 |  |
| `app/Models/AccountingMapping.php` | S16 | S16 |  |
| `app/Services/Accounting/AccountingMappingService.php` | S16 | S16 |  |
| `app/Services/Accounting/JournalExportService.php` | S16 | S16 |  |
| `app/Support/Audit/Map/accounting.php` | S16 | S16 |  |
| `database/migrations/2026_12_20_160100_create_accounting_journal_tables.php` | S16 | S16 |  |
| `database/seeders/Permissions/AccountingPermissionsSeeder.php` | S16 | S16 |  |
| `resources/views/accounting/index.blade.php` | S16 | S16 |  |
| `resources/views/partials/nav/accounting.blade.php` | S16 | S16 |  |
| `routes/modules/accounting.php` | S16 | S16 |  |

### S17 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/Performance/PerformanceReviewController.php` | S17 | S17 |  |
| `app/Http/Requests/Performance/PerformanceReviewRequest.php` | S17 | S17 |  |
| `app/Models/PerformanceCycle.php` | S17 | S17 |  |
| `app/Models/PerformanceReview.php` | S17 | S17 |  |
| `app/Services/Performance/PerformanceReviewService.php` | S17 | S17 |  |
| `app/Support/Audit/Map/performance.php` | S17 | S17 |  |
| `database/migrations/2026_12_20_170100_create_performance_review_tables.php` | S17 | S17 |  |
| `database/seeders/Permissions/PerformancePermissionsSeeder.php` | S17 | S17 |  |
| `resources/views/partials/nav/performance.blade.php` | S17 | S17 |  |
| `resources/views/performance/index.blade.php` | S17 | S17 |  |
| `resources/views/performance/show.blade.php` | S17 | S17 |  |
| `routes/modules/performance.php` | S17 | S17 |  |

### S18 — 12 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/Http/Controllers/SelfService/SelfServiceController.php` | S18 | S18 |  |
| `app/Http/Requests/SelfService/StoreSelfLeaveRequest.php` | S18 | S18 |  |
| `app/Services/SelfService/SelfServiceDataService.php` | S18 | S18 |  |
| `database/migrations/2026_12_20_180100_add_unique_employee_link_to_users.php` | S18 | S18 |  |
| `database/seeders/Permissions/SelfServicePermissionsSeeder.php` | S18 | S18 |  |
| `public/manifest.webmanifest` | S18 | S18 |  |
| `public/service-worker.js` | S18 | S18 |  |
| `resources/css/218-self-service.css` | S18 | S18 |  |
| `resources/views/layouts/self-service.blade.php` | S18 | S18 |  |
| `resources/views/self-service/home.blade.php` | S18 | S18 |  |
| `resources/views/self-service/payslips.blade.php` | S18 | S18 |  |
| `routes/modules/self_service.php` | S18 | S18 |  |

### S19 — 11 files

| File path | Final owner | Origin slice | Handoff / notes |
|---|---|---|---|
| `app/DTO/Reporting/ManagementSummary.php` | S19 | S19 |  |
| `app/Http/Controllers/Reporting/ManagementDashboardController.php` | S19 | S19 |  |
| `app/Http/Requests/Reporting/DashboardFilterRequest.php` | S19 | S19 |  |
| `app/Services/Reporting/ManagementDashboardService.php` | S19 | S19 |  |
| `app/Support/Audit/Map/reports.php` | S19 | S19 |  |
| `database/seeders/Permissions/ReportPermissionsSeeder.php` | S19 | S19 |  |
| `public/js/reports.js` | S19 | S19 |  |
| `resources/css/219-reports.css` | S19 | S19 |  |
| `resources/views/partials/nav/reports.blade.php` | S19 | S19 |  |
| `resources/views/reports/dashboard.blade.php` | S19 | S19 |  |
| `routes/modules/reports.php` | S19 | S19 |  |

## 4. Shared and non-slice files (never builder-owned)

| Path / pattern | Handling | Reason |
|---|---|---|
| `docs/STATE.md`, `docs/state/*.md`, `CHANGELOG.md`, `docs/refactor/baseline/routes.txt` | Orchestrator only | Updated after merges; never parallel-edited |
| `docs/ops/NOW.md`, `docs/ops/LOG.md`, `docs/ops/TESTS.md`, `docs/ops/ROADMAP.md`, `AGENTS.md` | Orchestrator / session-end protocol only | Ops state and session rules |
| `docs/plan/**` | Read-only for builders; defects reported to orchestrator | Plan is frozen after `GO` |
| `docs/SCOPE.md`, `docs/ARCHITECTURE.md`, final docs reconciliation | Orchestrator (BUILD final docs) | Protected docs updates |
| `public/css/app.css` | Generated by `php artisan assets:css` (orchestrator/build) | Never hand-edited; `resources/css/*.css` slices own only their own CSS files |
| `resources/css/*.css` | Glob-built by `BuildCss`; each slice owns only its own file from §3 | No central CSS edit |
| `app/Support/Audit/Map/*.php` | Glob-loaded by `AuditMap::all()`; each slice owns only its own file from §3 | No central registry edit; S08 owns `payroll.php`, S09 reads labels only |
| `routes/modules/*.php` | Glob-loaded inside `web,auth,active` by S00 `routes/web.php`; each slice owns only its own file from §3 | No edit to `routes/web.php` after S00 |
| `routes/public/*.php` | Glob-loaded outside auth by S00 `routes/web.php`; S15 owns `device_api.php` | Public endpoint exception ADR-030 only |
| `database/seeders/Permissions/*PermissionsSeeder.php` | Sorted glob-run by S00 `RolesAndPermissionsSeeder` (numeric prefix stripped class naming); each slice owns only its own seeder from §3 | Additive grants only; `00BasePermissionsSeeder.php` alone uses `syncPermissions` |
| `database/seeders/Demo/*DemoSeeder.php` | Four domain seeders run in fixed order by S00 `DemoDataSeeder`, remaining sorted; ownership per §3/§5 | No shared demo seeder edits |
| `resources/views/partials/nav/*.blade.php` | Sorted glob in S00 `layouts/app.blade.php`; each slice owns only its own partial | No layout edits after S00 |
| `resources/views/dashboard/sections/*.blade.php` | Sorted glob in S00 `dashboard.blade.php`; S02 owns `00-onboarding`, S12 owns `90-deadlines` | No dashboard edits after S00 |
| `resources/views/layouts/app.blade.php`, `resources/views/dashboard.blade.php`, `routes/web.php`, `database/seeders/RolesAndPermissionsSeeder.php`, `database/seeders/DemoDataSeeder.php` | S00 only (see §3) | Frozen after wave 0 |
| `database/seeders/DatabaseSeeder.php`, `app/Console/Commands/BuildCss.php`, `app/Support/Audit/AuditMap.php`, `config/*.php`, `database/factories/*` not listed in §3 | Protected / unchanged in plan slices | Existing behavior sufficient; no slice §14 lists them |
| Existing migrations before `2026_12_20_*`, `.env`, `vendor/**`, `storage/**`, `composer.json`, `composer.lock`, `package.json`, `public/vendor/**` | Protected / read-only | Hard rules; no new dependency/Node/Vite |
| `docs/archive/**`, `docs/validation/**`, `.opencode/**`, `*.html` | Never read; never written | Plan/BUILD do-not-read rules |
| Tests (`tests/**`) | Per slice §12, matrix in `08_TEST_STRATEGY.md`; excluded from 12-file cap | Test files are created/edited only by the owning slice; existing tests are never weakened/skipped/deleted |

### Docs/ADR deliverables owned by slices (excluded from the 12-file cap)

| Path | Owner slice | Note |
|---|---|---|
| `docs/decisions/ADR-030-attendance-device-push-endpoint.md` | S15 | Narrow exception to ADR-009 (public device push endpoint only) |
| `docs/decisions/ADR-031-audit-context-tenancy-and-visibility.md` | S01 | Audit context, fail-closed tenancy, audit visibility |
| `docs/decisions/ADR-032-calendar-snapshots-and-attendance-coupling.md` | S05 | Effective-dated calendar snapshots and leave↔attendance↔calendar coupling |
| `docs/decisions/ADR-033-rule-pack-approval-checksum.md` | S06 | Rule-pack approval workflow and checksum verification at resolution |
| `docs/decisions/ADR-034-payroll-line-categories-lifecycle.md` | S08 | Payroll line categories, rule-key namespaces, lifecycle/versioning, rounding-policy gate |
| `docs/decisions/ADR-035-statutory-filing-storage-configurable-mapping-csv.md` | S11 | Filing storage, checksum, configurable mapping metadata, generic CSV contract |

Test-file ownership: `08_TEST_STRATEGY.md` lists every new/edited test file and its owning slice. Editing a test listed as a maintenance edit by a slice is permitted only inside that slice §12 scope; no two slices edit the same test file.

## 5. Handoffs, duplicates and collision resolution (R3)

Four §14 paths appear in two slice lists because S00 (or S07) creates a file that a later slice must edit. Resolution (R3):

| Path | Appears in | Final owner | Resolution |
|---|---|---|---|
| `resources/views/partials/shell/audit-bell.blade.php` | S00 §14, S01 §14 | S01 | S00 extracts verbatim in wave 0; S01 edits only the visibility guard after S00 merges. S00 never edits it again. |
| `resources/views/dashboard/sections/00-onboarding.blade.php` | S00 §14, S02 §14 | S02 | S00 extracts verbatim; S02 edits the onboarding copy after S00/S01 merge. |
| `database/seeders/Demo/ContractDemoSeeder.php` | S00 §14, S04 §14 | S04 | S00 creates executable split; S04 routes fixture creation through services in wave 2. |
| `resources/views/partials/nav/payroll.blade.php` | S07 §14, S09 §14 | S09 | S07 creates readiness nav link (wave 4); S09 appends the workspace link (wave 6) keeping S07 markup unchanged. |
| `database/seeders/Demo/OrganizationDemoSeeder.php` | S00 §14 (handoff in S00 §13; S02 §2 KEEP) | S02 | Ownership transfers to S02 after S00; S02 does not edit the file. |
| `database/seeders/Demo/EmployeeDemoSeeder.php` | S00 §14 (handoff in S00 §13; S03 §2 KEEP) | S03 | Ownership transfers to S03 after S00; S03 does not edit the file. |
| `database/seeders/Demo/TimeDemoSeeder.php` | S00 §14 (handoff in S00 §13; S05 §2 KEEP) | S05 | Ownership transfers to S05 after S00; S05 does not edit the file. |
| `app/Support/Audit/Map/payroll.php` | S08 §14 only | S08 | S09 §14 explicitly omits the map; S09 reads labels and emits no audit (S08 services emit `payroll.*`). S09 must not edit it. |

Other collision checks:
- `07_ID_ALLOCATION.md` §2 contains optional paths not chosen by any §14 (for example `config/hashing.php`, `OrganizationController.php`, `UserController.php`, `Company.php`, `Department.php`, `ContractFactory`, `PayslipSnapshotFactory`, `PurgeExpiredDocuments.php`, optional CSS files). They stay unowned and unmodified; no slice may create them outside its §14.
- No slice edits `layouts/app.blade.php`, `dashboard.blade.php`, `routes/web.php`, `RolesAndPermissionsSeeder.php`, `DemoDataSeeder.php`, `DatabaseSeeder.php`, `AuditMap.php`, `BuildCss.php` after S00; all extension points are per-file globs created by S00 or already present.
- `S01` owns `app/Support/Audit/Map/base.php`; no other slice edits it. `S03` owns `Map/people.php`; `S04` owns no map file (uses existing `contract.`/`contract_allowance.`/`salary_change.`/`allowance_type.` prefixes in existing maps/services).
- `S08` owns `app/Models/PayrollRun.php`, `PayrollItem.php` (existing) and `PayrollItemLine.php`; `S10` owns `PayslipSnapshot.php`; `S07` owns `PayrollBasisConfirmation.php` and `PayrollPreflightIssue.php`. No shared payroll model has two owners.
- Factory ownership: `EmployeeFactory` S03; `SalaryChangeFactory` S04; `AttendanceDeviceTokenFactory` S15. Other factories referenced by tests are existing and not edited.

## 6. Parallel-safety prerequisites delivered by S00 (wave 0)

1. `RolesAndPermissionsSeeder::run()` creates roles `owner`/`accountant`/`hr` and glob-runs sorted `database/seeders/Permissions/*PermissionsSeeder.php` (numeric prefix stripped class naming; `00BasePermissionsSeeder.php` → `BasePermissionsSeeder`); only `00BasePermissionsSeeder.php` calls `syncPermissions`; domain seeders are additive and idempotent.
2. `DemoDataSeeder::run()` runs `[OrganizationDemoSeeder, EmployeeDemoSeeder, ContractDemoSeeder, TimeDemoSeeder]` in order, then sorted remaining `Demo/*DemoSeeder.php`; the split is executable and PII-safe (no non-fillable PII writes; employees use `setNationalId`).
3. `routes/web.php` keeps the sorted `routes/modules/*.php` glob inside `web,auth,active` and adds a sorted `routes/public/*.php` loader outside auth (each public file applies its own middleware).
4. `layouts/app.blade.php` includes `partials/shell/audit-bell.blade.php` and every sorted `partials/nav/*.blade.php` inside the sidebar; `dashboard.blade.php` includes every sorted `dashboard/sections/*.blade.php`; existing labels/routes remain unchanged and time/holidays/workweek nav links are added.
5. `AuditMap` and `BuildCss` already glob `Map/*.php` and `resources/css/*.css`; slices add only their own files. Build orchestrator rebuilds `public/css/app.css` with `php artisan assets:css` after CSS-bearing slices merge.
6. Tests `tests/Feature/ParallelSafetyTest.php` (8 methods) prove every loader, the ordered seeders, idempotent seeding and unchanged route snapshot, cleaning up all `990*` temporary probes.

## 7. Mechanical ownership verification (performed at Step 8)

- Extracted all `03_SLICES/S00…S19` §14 in-backtick paths: 238 entries (excluding tests/docs), **234 unique**; 4 duplicate entries are the handoff rows above; resolved to one final owner each.
- Final owner counts match §2: S00 6, S01 12, S02 13, S03 13, S04 12, S05 13, S06 12, S07 11, S08 12, S09 11, S10 12, S11 12, S12 12, S13 12, S14 12, S15 12, S16 12, S17 12, S18 12, S19 11 = 234.
- Cap: every slice §14 ≤ 12 files (S09 and S19 = 11; all others 12); the three handoff-KEEP rows add no created/modified files.
- No path in §3 appears under two final owners; no slice edits a shared/protected file in §4.