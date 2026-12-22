# 05 — Cross-Slice Contracts

Role: R2 review output (cross-slice contracts: every `Requires` matches a `Provides`; names unique). Sources: `03_SLICES/S00…S19` §13 + §7 signatures, `07_ID_ALLOCATION.md`, `04_DEPENDENCY_AND_WAVES.md`. No application code is written by this document.

## 1. Contract rules

- A slice may call or read only the symbols listed under its provider's **Provides** here; everything else is private to the owning slice. Builders receive only their slice spec plus the contract excerpts their `Requires` name.
- Signatures, class names, permission names, route names, audit actions and table names are fixed. A builder must not rename or extend a contract without returning to the plan.
- All writes stay inside services with `DB::transaction` and `AuditLog::record`; controllers stay thin; business rules and audit never move into controllers or Blade.
- Tenancy is company-scoped via `BelongsToCompany` (fail-closed, S01) and explicit `company_id` filters. A cross-company reference is 404/403, never a leak.
- No legal rates, thresholds, brackets, calendar/leave entitlement values, deadlines or penalties are invented by any provider; rule-pack values are synthetic fixture packs only and every consumer fails closed when an approved pack is absent.
- `Requires` entries also cite existing baseline code (models, policies, middleware). Those baseline dependencies are listed in each slice's §13 and are not re-declared as Provides here.
- Audit payloads are allowlisted fields only; PII (raw national ID, bank account, Sheba, encrypted blobs, document bytes, tokens) never enters audit before/after payloads, logs or flash messages.

### Permission grants seeded additively (07 §4, normative)

| Permission | Owner | Accountant | HR | Employee | Seeder slice |
|---|---:|---:|---:|---:|---|
| `rules.view` / `rules.manage` / `rules.approve` | yes / yes / yes | yes / yes / no | no | no | S06 (`Permissions/RulePermissionsSeeder.php`) |
| `payroll.view` / `payroll.manage` | yes / yes | yes / yes | no | no | S07 (`Permissions/PayrollReadinessPermissionsSeeder.php`) |
| `payroll.approve` | yes | no | no | no | S09 (`Permissions/PayrollRunPermissionsSeeder.php`) |
| `payslips.view` | yes | yes | no | no | S10 (`Permissions/PayslipPermissionsSeeder.php`) |
| `filings.view` / `filings.export` | yes / yes | yes / yes | no | no | S11 (`Permissions/FilingPermissionsSeeder.php`) |
| `deadlines.view` / `deadlines.manage` | yes / yes | yes / no | no | no | S12 (`Permissions/DeadlinePermissionsSeeder.php`) |
| `exports.run` | yes | no | no | no | S13 (`Permissions/ExportPermissionsSeeder.php`) |
| `leave.balances.manage` | yes | no | yes | no | S14 (`Permissions/LeaveBalancePermissionsSeeder.php`) |
| `accounting.view` / `accounting.manage` | yes / yes | yes / yes | no | no | S16 (`Permissions/AccountingPermissionsSeeder.php`) |
| `performance.view` / `performance.manage` | yes / yes | no | yes / yes | view only, granted by S18 when permission exists | S17 (`Permissions/PerformancePermissionsSeeder.php`) |
| `self.view` / `self.leave.request` | no | no | no | yes / yes | S18 (`Permissions/SelfServicePermissionsSeeder.php`) |
| `reports.view` | yes | yes | no | no | S19 (`Permissions/ReportPermissionsSeeder.php`) |

S00's `RolesAndPermissionsSeeder::run()` creates roles `owner`/`accountant`/`hr` and runs sorted `Permissions/*PermissionsSeeder.php` (numeric prefix stripped for class name, e.g. `00BasePermissionsSeeder.php` → `BasePermissionsSeeder`); each domain seeder is additive and idempotent (`Permission::findOrCreate` + `givePermissionTo`; no permission is removed from a role). S18 additionally creates role `employee` and grants `performance.view` only if S17 already seeded that permission.

---

## 2. Slice contracts

### S00 — Parallel-safety shared-file split (wave 0)

**Provides**
- `Database\Seeders\RolesAndPermissionsSeeder::run(): void` — ensures roles `owner`/`accountant`/`hr`, runs sorted `database/seeders/Permissions/*PermissionsSeeder.php`, keeps base grants including `audit.view` on owner+accountant.
- `Database\Seeders\Permissions\BasePermissionsSeeder::run(): void` — creates the existing base 20 permissions and role grants; only file in `database/seeders/**` that calls `syncPermissions`.
- `Database\Seeders\DemoDataSeeder::run(): void` — runs `[OrganizationDemoSeeder, EmployeeDemoSeeder, ContractDemoSeeder, TimeDemoSeeder]` in that order, then any remaining `Demo/*DemoSeeder.php` sorted.
- `Database\Seeders\Demo\OrganizationDemoSeeder::run(): void` — company `10101010101` «شرکت نمونهٔ آفتاب», branches `BR-001`/`BR-002`, departments «مالی و اداری»/«عملیات», positions `POS-001..003`, users `owner@kabin.test`/`hr@kabin.test`/`accountant@kabin.test` with roles, `system.seeded` audit (`firstOrCreate`); `EmployeeDemoSeeder`, `ContractDemoSeeder`, `TimeDemoSeeder` with deterministic synthetic rows from existing `DemoDataSeeder` blocks.
- `routes/web.php` — loads sorted `routes/public/*.php` outside `auth`/`active` (file applies its own middleware); preserves existing guest auth routes and sorted `routes/modules/*.php` inside `web,auth,active`; missing folder is not an error.
- `resources/views/layouts/app.blade.php` — includes `partials/shell/audit-bell` and sorted `partials/nav/*.blade.php` inside `<nav class="sidebar__nav">`, supplies `$shellUser`, `$shellCompany`, `$shellRole`, `$shellNotifications`, `$shellTodayCount`, `$shellAuditMap`, keeps `@stack('scripts')`; adds time/holidays nav links.
- `resources/views/dashboard.blade.php` — includes sorted `dashboard/sections/*.blade.php` with `$company`, `$employeeCounts`, `$branchCount`, `$departmentCount`, `$positionCount`.
- Handoffs after S00: `partials/shell/audit-bell.blade.php` → S01; `dashboard/sections/00-onboarding.blade.php` and `Demo/OrganizationDemoSeeder.php` → S02; `Demo/EmployeeDemoSeeder.php` → S03; `Demo/ContractDemoSeeder.php` → S04; `Demo/TimeDemoSeeder.php` → S05. S00 keeps `RolesAndPermissionsSeeder.php`, `Permissions/00BasePermissionsSeeder.php`, `DemoDataSeeder.php`, `routes/web.php`, `layouts/app.blade.php`, `dashboard.blade.php`.

**Requires:** none (wave 0 baseline only).

### S01 — Access, tenancy, audit & security hardening (wave 1)

**Provides**
- `App\Models\AuditLog::record(string $action, string $entityType, ?int $entityId = null, ?int $companyId = null, ?array $before = null, ?array $after = null, ?string $reason = null): self` — unchanged signature; persists request context (`actor_role`, `user_agent`, request id) and redacts sensitive keys recursively.
- `App\Models\AuditLog::redactPayload(mixed $payload): mixed` — recursive masking; `AuditLog::REDACTED = '***'`.
- `App\Http\Middleware\AssignRequestContext::handle(Request $request, Closure $next): Response` — correlation id in request attribute `correlation_id` and `X-Request-Id`, log context, session config hardening.
- `App\Http\Middleware\SecurityHeaders::handle(Request $request, Closure $next): Response` — companyless 403, owner idle timeout, uniform write quota (`60/min`) with 429 view, response security headers.
- Fail-closed `App\Models\Concerns\BelongsToCompany` scope and tenant-safe route binding; `App\Policies\CompanyPolicy::update(User $user, Company $company): bool` without separate `view`.
- `App\Services\Identity\UserService::deactivate(User $user): void` — safe for any caller; throws `ValidationException` key `user` for last active owner; existing `user.deactivated` payload unchanged.
- `app/Support/Audit/Map/base.php` sensitive list applied to all audit payloads; error view `resources/views/errors/500.blade.php` shows correlation id (`E-500`, «کد خطا: E-500», «شناسهٔ پیگیری: …»); `errors/429.blade.php`; audit action `audit.login_failed` payload `{email_sha256,reason}`.
- Migration `2026_12_20_010100_add_audit_context_columns.php` adding `audit_logs.actor_role`, `audit_logs.user_agent`.

**Requires (from S00):** `partials/shell/audit-bell.blade.php` extraction, layout shell variables `$shellUser`/`$shellNotifications`/`$shellTodayCount`/`$shellAuditMap`, `RolesAndPermissionsSeeder::run()` + `Permissions/00BasePermissionsSeeder` roles `owner/accountant/hr` and `audit.view` grant. **From existing:** `AuditMap::all(): array`, `User::getRoleNames()`, `User::can(string): bool`, session config, `errors/429.blade.php`, `EnsureUserIsActive::handle(Request, Closure): Response`.

### S02 — Organization setup completion & onboarding (wave 2)

**Provides**
- `App\Services\Organization\OrganizationService::__construct(private readonly UserService $users)`.
- `createBranch(int $companyId, array $data): Branch`, `updateBranch(int $companyId, Branch $branch, array $data): Branch`, `deleteBranch(int $companyId, Branch $branch): ?string`.
- `createDepartment(int $companyId, array $data): Department`, `updateDepartment(int $companyId, Department $department, array $data): Department`, `deleteDepartment(int $companyId, Department $department): ?string`.
- `createPosition(int $companyId, array $data): Position`, `updatePosition(int $companyId, Position $position, array $data): Position`, `deletePosition(int $companyId, Position $position): ?string`.
- `updateCompany(int $companyId, Company $company, array $data): Company` (transaction + lock; `AuthorizationException` when company mismatch; audit inside transaction).
- `onboardCompany(array $data): array{company:Company,branch:Branch,department:Department,owner:User}` (single transaction; uses `UserService::create`).
- DB constraints/invariants: RESTRICT FKs on `employees.branch_id/department_id/position_id` and `departments.branch_id/parent_id`; unique `(company_id,name,parent_key)`; department hierarchy/cycle validation; minimum-two-organization-unit invariant (branch+department total ≥2) enforced in services and DB where possible.
- Existing routes `organization.*`, `onboarding.*` completed/wired; `resources/views/home.blade.php` and `settings/users/create.blade.php` truthful copy.

**Requires (from S00):** `dashboard/sections/00-onboarding.blade.php` extraction and dashboard variables, `Demo/OrganizationDemoSeeder` supplying ≥2 units, `routes/public/*.php` loader; **from S01:** `AuditLog::record(...)`, `SecurityHeaders::handle(...)`, fail-closed `BelongsToCompany`, `CompanyPolicy::update(User,Company): bool`. **From existing:** `UserService::create(int,array): User`, `Digits`, `AuditMap::all()`, `OnboardingRequest`, onboarding view/controller constructor.

### S03 — Employee file, dependents & documents hardening (wave 2)

**Provides**
- `App\Services\People\EmployeeService::create(int $companyId, array $data): Employee`, `update(Employee $employee, array $data): Employee`, `isActiveOn(Employee $employee, CarbonInterface $date): bool` — existing `employee.created/updated/status_changed` audit payloads (allowlisted, masked bank/Sheba suffixes).
- `App\Services\People\DependentService::create(Employee $employee, array $data): Dependent`, `update(Dependent $dependent, array $data): Dependent`, `delete(Dependent $dependent): void`.
- `App\Models\Dependent::hashNationalId(string $value): string`, `Dependent::MAX_PER_EMPLOYEE = 10`.
- `App\Services\People\DocumentService::store(Employee $employee, int $uploadedBy, array $data, UploadedFile $file): Document`, `download(Document $document): BinaryFileResponse` — encrypted-at-rest storage, path-prefix guard, `document.uploaded`/`document.downloaded` audits.
- DB unique indexes `(company_id,national_id_hash)` on dependents and `(company_id,bank_account_hash)`/`(company_id,sheba_hash)` on employees; existing route `employees.search` protected and tenant-scoped; `DocumentPolicy::create(User): bool` and `DependentPolicy::view(User,Dependent): bool` wired; `DocumentPolicy::delete` remains false.
- Read-only fields consumed by later slices: `Employee` `company_id,employee_no,first_name,last_name,status,hire_date,termination_date`, `full_name`, masked national id/bank/Sheba accessors; `EmployeeFactory` states remain valid.

**Requires (from S00):** `Demo/EmployeeDemoSeeder.php` executable PII-safe split, `routes/modules/*.php` loader, `AuditMap`/`BuildCss` globs. **From S01:** `AuditLog::record(...)` with context/redaction, fail-closed `BelongsToCompany`, `SecurityHeaders` companyless 403/write quota, `Map/base.php` sensitive list. **From existing:** `NationalId`, `Digits`, `Sheba`, hash helpers/scopes, `config('privacy.national_id_hash_key')`, `Crypt`, local disk, `Document` constants, policies, `InteractsWithTenancy`.

### S04 — Contracts, allowances & salary effective-dating (wave 2)

**Provides**
- `App\Services\People\CompensationResolver::resolve(Contract $contract, CarbonInterface|string|null $effectiveOn = null): array` returning `{contract_id:int, effective_on:'Y-m-d', base_salary_rial:int, allowances:list<{contract_allowance_id:int, allowance_type_id:int, code:string, name:string, calc_type:'fixed'|'percent', taxable:bool, insurable:bool, amount_rial:int|null, percent:string|null, effective_from:'Y-m-d', effective_to:'Y-m-d'|null, source:string}>}` (sorted allowances; approved-only effective dating; no legal values).
- `App\Models\Contract::baseSalaryOn(?CarbonInterface $date = null): int` (approved-only), `displayStatus(): string`; `App\Models\AllowanceType::isReferenced(): bool`.
- `App\Services\People\ContractService` unchanged public method names/signatures with hardened invariants: `create`, `update`, `addAllowance`, `updateAllowance`, `recordSalaryChange` (transactional; append-only history; audit `contract.*`, `contract_allowance.*`, `salary_change.*`).
- `App\Services\People\AllowanceTypeService::create(int $companyId, array $data): AllowanceType`, `update(AllowanceType $allowanceType, array $data): AllowanceType`.
- Models/columns `Contract`, `ContractAllowance`, `AllowanceType`, `SalaryChange`; `StoreContractAllowanceRequest` enforces `allowances.manage`.
- Read-only fields consumed later: `Contract` `contract_no,employee_id,type,start_date,end_date,base_salary_rial,status,signed_at`; `ContractAllowance`/`AllowanceType`/`SalaryChange` tables and factory `SalaryChangeFactory`.

**Requires (from S00):** `Demo/ContractDemoSeeder.php` handoff (moved from `DemoDataSeeder.php:124-224`) and its fixtures (company `10101010101`, `EMP-1001..EMP-1006`, owner `owner@kabin.test` with role `owner`). **From S01:** `SecurityHeaders::handle(...)` uniform write throttle, `AuditLog::record(...)`, fail-closed `BelongsToCompany`. **From existing:** `ContractService`/`AllowanceTypeService` methods, `Contract::baseSalaryOn`, `ContractAllowance::valueLabel(): string`, `Jalali::date/dateTime`, `User::can(string): bool`, `InteractsWithTenancy` helpers, view components.

### S05 — Calendar, leave & attendance coupling, import integrity & totals (wave 3)

**Provides**
- `App\Services\Time\WorkingDayCalculator`: existing `isWorkingDay(Company, CarbonInterface): bool`, `workingDaysBetween(Company, CarbonInterface, CarbonInterface): int`; new `calendar(Company $company): array`, `checksum(array $calendar): string`, `isWorkingDayIn(array $calendar, CarbonInterface $date): bool`, `workingDaysBetweenIn(array $calendar, CarbonInterface $from, CarbonInterface $to): int`; throws existing `WorkweekNotConfigured`, `InvalidWorkingDayRange`; strict 7-weekday `WorkweekNotConfigured` message preserved.
- `App\Services\Time\CalendarSnapshotService::__construct(WorkingDayCalculator)` with `snapshot(Company $company): array`, `assertNoLockedPayrollRun(PayPeriod $period): void`, `snapshotForPeriod(PayPeriod $period): array`, `ensurePeriodSnapshot(PayPeriod $period): array`, `workingDaysForPeriod(PayPeriod $period): ?int`, `expectedWorkingDates(array $snapshot, CarbonInterface $from, CarbonInterface $to): array`, `approvedLeaveDatesForPeriod(PayPeriod $period, int $employeeId, ?CarbonInterface $from = null, ?CarbonInterface $to = null, ?array $snapshot = null): array`, `approvedLeaveDates(int $companyId, int $employeeId, CarbonInterface $from, CarbonInterface $to): array` (raw working dates union).
- `App\Services\Time\AttendanceSummaryService::forPeriod(PayPeriod $period): array` — exact deterministic rule-18 shape: `period_id`, `calendar_status` (`configured|unconfigured`), `calendar_checksum` (?string), `synthetic_holidays` (int), `employees` (list sorted by employee_id with expected/worked/leave/incomplete/exceptions), `totals` (including `leave_working_days` and exception counts). Read-only; no exception for unconfigured calendar.
- `App\Services\Time\AttendancePreflight::evaluate(PayPeriod $period): array` — preserves `issues: list<array{severity,code,message}>`, existing counts and blocking/warning codes (`pending_punches`, `import_rows_rejected`, `incomplete_days`) plus documented new checks.
- `App\Services\Time\AttendanceImportService`: existing `importUploadedFile(PayPeriod, UploadedFile, ?User): AttendanceImportBatch`, `importContents(PayPeriod $period, string $contents, string $originalName, ?User $actor = null, array $provenance = []): AttendanceImportBatch`, `validateNormalizedRow(...)` — active-only dedupe, provenance columns, pending-unknown semantics, locked-period guard.
- `App\Services\Time\AttendancePreviewService`: existing `createPreview(PayPeriod, UploadedFile, User): AttendanceImportPreview`, `commitPreview(AttendanceImportPreview, mixed, User): AttendanceImportBatch`, `analyzePreview(AttendanceImportPreview): array`, `validateMapping(mixed, array $headers): array`; modified `deletePreview(AttendanceImportPreview $preview, ?User $actor = null, string $reason = 'expired'): void`; new `purgeExpired(?CarbonInterface $now = null): int`.
- `App\Services\Time\LeaveService` existing public signatures unchanged: `createType(Company,array): LeaveType`, `createEntry(Company,array): LeaveEntry`, `updateEntry(LeaveEntry,array): LeaveEntry`, `approve(LeaveEntry): LeaveEntry`, `reject(LeaveEntry): LeaveEntry`, `cancel(LeaveEntry,?string): LeaveEntry`; constructor gets `(WorkingDayCalculator, CalendarSnapshotService)`; audit payloads include `calendar_checksum`; no new leave/balance behavior here (S14 wraps).
- `App\Services\Time\PayPeriodService`: existing constructor + `create(int $companyId, array $data): PayPeriod`, `close(PayPeriod): PayPeriod`, `reopen(PayPeriod, string $reason): PayPeriod`; audits `attendance.period_created/closed/reopened` with added `working_days`, `calendar_checksum`.
- `App\Models\AttendanceDayCorrection` append-only model; `LeaveEntry.calendar_snapshot_json` + statuses/fields; `LeaveType` fields; schedule `attendance:purge-previews` hourly in `routes/console.php`; audit actions `attendance.day_rebuilt`, `attendance.import_preview_deleted`; migration `2026_12_20_050100_add_calendar_snapshots_and_import_provenance.php`.

**Requires (from S00):** `routes/console.php` loader, module/`AuditMap` globs, `Demo/TimeDemoSeeder` handoff run by `DemoDataSeeder`. **From S01:** `AuditLog::record(...)` with redaction/context, fail-closed `BelongsToCompany`, companyless gate. **From S03:** `EmployeeService::isActiveOn(Employee $employee, CarbonInterface $date): bool`. **From existing:** attendance/leave/workweek/holiday/pay-period schema/models, policies/routes/requests, `WorkweekNotConfigured::forCompany`, `Jalali`, local disk.

### S06 — Rule-pack registry hardening & approval admin (wave 2)

**Provides**
- `App\Models\RulePack`: `STATUSES`, `calculateChecksum(iterable $values): string`, `recalculateChecksum(): ?string`, `hasValidChecksum(): bool`, `assertChecksumValid(): void` (`ValidationException` key `checksum`), `isImmutable(): bool`, `scopeVisibleTo(Builder $query, int $companyId): Builder`; `checksum`/`approved_*` removed from `$fillable`.
- `App\Models\RuleValue`: `shapeErrors(array $attributes, string $prefix = ''): array`, `resolvedValue()`, `canonicalValue()`; `TYPES` includes `int`/`decimal`/`json` (and existing types); approved-pack mutation guard; draft checksum recalculation on save/delete.
- `App\Services\Rules\RulePackRegistry`:
  - `create(array $attributes, array $values = []): RulePack`
  - `update(RulePack $pack, array $attributes, ?array $values = null): RulePack`
  - `addValue(RulePack $pack, array $attributes): RuleValue`
  - `deleteDraft(RulePack $pack): void`
  - `approve(RulePack $pack, User $actor, ?string $approvalReference = null, ?CarbonInterface $approvedAt = null): RulePack` (owner only via `rules.approve`, segregation of duties, overlap/checksum checks, audit `rule_pack.approved`)
  - `activateSynthetic(RulePack $pack): RulePack` (local/testing only, synthetic sign-off `'دادهٔ ساختگی نمونه'` / `'synthetic-fixture'`, audit `rule_pack.approved` reason `synthetic_fixture`)
  - Audit actions `rule_pack.created|updated|deleted|approved`.
- `App\Services\Rules\RulePackResolver::forDate(?Company $company, CarbonInterface $date): RulePack` — approved effective company-over-global pack, values eager-loaded, checksum verified; throws existing `MissingRulePack`, `AmbiguousRulePack`, `SyntheticRulePackNotAllowed` and `ValidationException` (checksum/status). `value(RulePack $pack, string $key, ?Company $company = null): int|float|bool|string|array|null` — scope/status/synthetic/checksum checked; throws `AuthorizationException`, `MissingRuleValue`, `ValidationException`.
- `App\Policies\RulePackPolicy` abilities `viewAny/view/create/update/delete/approve(User[, RulePack]): bool`; routes `settings.rule-packs.*`; views `settings/rule-packs/{index,form}.blade.php`; `Database\Seeders\Permissions\RulePermissionsSeeder::run(): void` seeding `rules.view|rules.manage|rules.approve` to owner (all) and accountant (view/manage); migration-free existing schema (json value types handled in model/validation); ADR-033.

**Requires (from S00):** `RolesAndPermissionsSeeder::run()` glob-running `Permissions/RulePermissionsSeeder.php`, shared layout untouched. **From S01:** `AuditLog::record(...)`, `SecurityHeaders`/companyless gate. **From existing:** `User::can`, Spatie `Role`/`Permission`/`PermissionRegistrar`, `RuleValue::TYPES`, `PayrollCalculator` eager-values precondition, `Jalali::date`, view components, `InteractsWithTenancy`.

### S07 — Payroll basis confirmation & preflight (wave 4)

**Provides**
- `App\Services\Payroll\BasisService`:
  - `options(Company $company, PayPeriod $period): array` (grouped `housing_basis`, `list_total_basis`, `rounding_policy` sorted by code from resolved pack values; throws rule exceptions/`ValidationException` keys per spec)
  - `build(Company $company, PayPeriod $period): array` (`{rule_pack, options, snapshot, checksum}`; deterministic checksum)
  - `confirm(Company $company, PayPeriod $period, array $data, User $actor): PayrollBasisConfirmation` (requires `payroll.manage`; transaction; updates company basis columns; audits `payroll_basis.confirmed`, replacement also `payroll_basis.superseded`)
  - `current(Company $company, PayPeriod $period): ?PayrollBasisConfirmation` (latest confirmed row, explicit company/period filter).
- `App\Services\Payroll\PreflightService`:
  - `catalogue(): array` (12 codes `code => ['severity'=>string,'message_fa'=>string]`)
  - `check(Company $company, PayPeriod $period, ?PayrollRun $run = null): array` (read-only sorted issue arrays; never throws for missing/ambiguous pack)
  - `evaluate(PayrollRun $run): array` (`status=failed|warnings|passed`, `can_calculate`, `can_export`, `error_count`, `warning_count`, `unacknowledged_warning_count`, `issues`; persists issues; audit `payroll_preflight.evaluated`)
  - `acknowledgeWarning(PayrollPreflightIssue $issue, User $actor, string $reason): PayrollPreflightIssue` (same company + `payroll.manage`; audit `payroll_preflight.warning_acknowledged`)
  - `assertExportAllowed(PayrollRun $run): void` (throws `ValidationException` key `preflight` when unresolved blocking/warning issues).
- Models `PayrollBasisConfirmation`, `PayrollPreflightIssue` (`entityLabel(?string $label = null): string`, `entity_type/entity_id`, acknowledgment columns); migration `2026_12_20_070100_create_payroll_basis_confirmations_table.php` creates both tables/columns; routes `routes/modules/payroll_readiness.php` (`payroll.readiness.index|show|confirm`); controller `ReadinessController`; request `ConfirmBasisRequest`; view `resources/views/payroll/readiness.blade.php`; handoff nav partial `resources/views/partials/nav/payroll.blade.php`; permissions `Permissions/PayrollReadinessPermissionsSeeder.php` seeding `payroll.view`/`payroll.manage` owner+accountant; audit map `Map/payroll_readiness.php`.

**Requires (from S00):** permission/nav/module/audit-map globs. **From S01:** `AuditLog::record(...)` with context/redaction, companyless gate, `SecurityHeaders`. **From S04:** `Contract::baseSalaryOn(?CarbonInterface): int`, `Contract`/`ContractAllowance`/`AllowanceType`/`SalaryChange` models/columns (factories kept; `CompensationResolver` not called here). **From S05:** `AttendancePreflight::evaluate(PayPeriod): array` shape, `PayPeriod` statuses `open|closed`, `AttendanceDay` statuses `complete|incomplete`. **From S06:** `RulePackResolver::forDate(?Company, CarbonInterface): RulePack`, `RulePackResolver::value(RulePack, string, ?Company = null)`, 64-hex checksum, JSON value `basis.options`; no legal values seeded.

### S08 — Payroll calculation & run lifecycle services (wave 5)

**Provides**
- `App\Services\Payroll\PayrollInputAssembler::assemble(Company $company, PayPeriod $period, RulePack $pack, PayrollBasisConfirmation $basis): array` — deterministic inputs/snapshot for runs/tests; throws `ValidationException` (`basis`,`rule_pack`), rule exceptions, `AuthorizationException`.
- `App\Services\Payroll\PayrollCalculationService::calculate(PayrollRun $run, User $actor): PayrollRun` — atomic persisted itemized calculation; audits `payroll.run_calculated`; throws `AuthorizationException`, `InvalidPayrollTransition`, `ValidationException` (`run`,`preflight`,`basis`,`rule_pack`), rule/calculator exceptions.
- `App\Services\Payroll\PayrollRunService::__construct(PayrollCalculationService, PreflightService, BasisService, RulePackResolver)` with:
  - `create(Company $company, PayPeriod $period, User $actor, ?PayrollRun $supersedes = null): PayrollRun`
  - `calculate(PayrollRun $run, User $actor, ?int $expectedVersion = null): PayrollRun`
  - `review(PayrollRun $run, User $actor, ?int $expectedVersion = null): PayrollRun`
  - `approve(PayrollRun $run, User $actor, ?int $expectedVersion = null): PayrollRun`
  - `lock(PayrollRun $run, User $actor, ?int $expectedVersion = null): PayrollRun`
  - `void(PayrollRun $run, string $reason, User $actor, ?int $expectedVersion = null): PayrollRun`
  - `supersede(PayrollRun $lockedRun, User $actor): PayrollRun`
  - Statuses `draft|preflight_failed|calculated|reviewed|approved|locked|void`; invariants `run_no`, `version`, single active run key, checksum; audits `payroll.run_created|run_calculated|reviewed|approved|locked|voided|superseded` with allowlisted payloads.
- `App\Services\Payroll\Calculation\PayrollCalculator::calculate(PayrollCalculationInput $input, RulePack $pack): PayrollCalculationResult` — DB-free; direct compensation amounts and five categories; throws existing `MissingRuleValue`, `SyntheticRulePackNotAllowed`, `InvalidPayrollRuleValue`, `PayrollAmountOutOfRange`; support for `statutory`/`employer_statutory` lines and half-up scale-6 multiplication without early truncation.
- DTO updates: `PayrollLineRequest::__construct(string $ruleKey, string $category, string $quantity = '1', array $basis = [], int $sortOrder = 0, ?int $directAmountRial = null)`; `PayrollLineResult::__construct(string $ruleKey, string $category, int $amountRial, array $basis, ?int $ruleValueId, int $sortOrder)`; `PayrollCalculationResult::fromLines(int $employeeId, array $lines, int $packId = 0, array $basis = []): self` adds `statutoryRial`, `employerStatutoryRial`; `PayrollCalculationInput` signature unchanged.
- Models/contracts: `PayrollItemLine::CATEGORIES` adds `statutory`, `employer_statutory` alongside `earning|deduction|employer_cost`; `PayrollRun` statuses/immutability/`isImmutable()`, fields `run_no`, `version`, `checksum`, `is_synthetic`, `rule_pack_id`, `rule_pack_checksum`, `basis_confirmation_id`, `basis_checksum`, `pay_period_id`, `supersedes_run_id`, `superseded_by_run_id`, `active_key`; `PayrollItem` read model with `snapshot['totals']` (`gross_rial`, `deduction_rial`, `statutory_rial`, `net_rial`, `employer_cost_rial`) and `checksum`; `PayrollItemLine` fields `rule_key`, `category`, `amount_rial`, `basis`, `sort_order`.
- `App\Exceptions\Payroll\InvalidPayrollTransition::forStatus(string $from, string $to): self`; migration `2026_12_20_080100_widen_payroll_item_line_category.php`; `Map/payroll.php` audit labels; ADR-034.

**Requires (from S00):** unchanged module globs, `AuditMap` glob. **From S01:** `AuditLog::record(...)`, fail-closed `BelongsToCompany`. **From S04:** `CompensationResolver::resolve(Contract, CarbonInterface|string|null = null): array` (`base_salary_rial`, sorted `allowances`), `Contract` fields/statuses, `Employee` active columns. **From S05:** `AttendanceSummaryService::forPeriod(PayPeriod): array`, `CalendarSnapshotService::snapshotForPeriod(PayPeriod): array`, `AttendancePreflight::evaluate(PayPeriod): array`, `PayPeriod` statuses. **From S06:** `RulePackResolver::forDate(?Company, CarbonInterface): RulePack`, `RulePack`/`RuleValue` types + synthetic guard. **From S07:** `BasisService::current(Company, PayPeriod): ?PayrollBasisConfirmation`, `PreflightService::evaluate(PayrollRun): array`, `PreflightService::check(Company, PayPeriod, ?PayrollRun = null): array`, `PayrollRun` table/model, `PayrollPreflightIssue` table/model, permissions `payroll.view`/`payroll.manage`.

### S09 — Payroll workspace HTTP + UI (wave 6)

**Provides**
- Routes in `routes/modules/payroll.php`: `payroll.index` (`GET /payroll`), `payroll.runs.show` (`GET /payroll/runs/{run}`), `payroll.runs.store` (`POST /payroll/runs`), `payroll.runs.calculate` (`POST /payroll/runs/{run}/calculate`), `payroll.runs.review` (`POST .../review`), `payroll.runs.approve` (`POST .../approve`), `payroll.runs.lock` (`POST .../lock`), `payroll.runs.void` (`POST .../void`), `payroll.runs.supersede` (`POST .../supersede`), `payroll.warnings.acknowledge` (`POST /payroll/runs/{run}/warnings/{issue}/acknowledge`); writes throttled `throttle:20,1`.
- `App\Http\Controllers\Payroll\PayrollRunController`: `index`, `store`, `show`, `calculate`, `review`, `approve`, `lock`, `void`, `supersede`, `acknowledgeWarning` (thin; redirects/flash/errors mapped in §6/§8; no DB writes/audit).
- FormRequests `StorePayrollRunRequest`, `TransitionPayrollRunRequest`, `PreflightAckRequest` (`expected_version` contract matches `PayrollRun::$version`); `App\Policies\PayrollRunPolicy` abilities `viewAny/view/create/calculate/review/approve/lock/void/supersede/acknowledgeWarning(User[, PayrollRun]): bool` (same-company + permission; approve/lock owner-only via `payroll.approve`).
- Views `resources/views/payroll/index.blade.php`, `resources/views/payroll/show.blade.php`; CSS `resources/css/209-payroll.css`; final-owner nav partial `resources/views/partials/nav/payroll.blade.php` (handoff from S07); `Database\Seeders\Permissions\PayrollRunPermissionsSeeder.php` seeding `payroll.approve` to owner only.
- `PayrollRunPolicy`/routes expose S08 services and S07 readiness; audit actions emitted only by S08/S07 services; S09 adds no audit action and reads `Map/payroll.php` labels owned by S08.

**Requires (from S00):** permission/nav/module/audit-map globs. **From S01:** `AuditLog::record(...)` (via services), fail-closed `BelongsToCompany`/companyless gate, `SecurityHeaders` write throttle, error views. **From S07:** `payroll.readiness.*` routes/service, `PreflightService::{check,evaluate,acknowledgeWarning}`, `BasisService::current`, `PayrollPreflightIssue` fields/relations/`entityLabel`, handoff `resources/views/partials/nav/payroll.blade.php`, permissions `payroll.view`/`payroll.manage`. **From S08:** `PayrollRunService::{create,calculate,review,approve,lock,void,supersede}`, `PayrollRun`/`PayrollItem`/`PayrollItemLine` models/relations/status constants, `InvalidPayrollTransition`, `Map/payroll.php` labels. **From existing:** `PayPeriod::label()`/route binding, view components, Spatie `Permission::findOrCreate`/`Role::findByName`.

### S10 — Payslips: snapshots, A4 print & 250 batch (wave 6)

**Provides**
- `App\Services\Payroll\PayslipService::BATCH_PER_PAGE = 250` with:
  - `generate(Company $company, PayrollRun $run, User $actor): array` (immutable snapshots for approved/locked non-superseded run; audits `payslip.generated`)
  - `snapshotsForRun(PayrollRun $run): Collection` (company+run filtered, ordered `employee_id,id`)
  - `snapshotForEmployee(PayrollRun $run, int $employeeId): ?PayslipSnapshot` (read-only; provided for S18)
  - `buildSnapshot(PayrollRun $run, PayrollItem $item): array{snapshot:array,checksum:string}` (no writes)
  - `assertIntegrity(PayslipSnapshot $snapshot): void`
  - `batchPage(PayrollRun $run, int $page = 1): array{snapshots:Collection<int,PayslipSnapshot>,page:int,per_page:int,total:int,last_page:int}`
  - `printData(PayslipSnapshot $payslip, User $actor): array` (verifies integrity + same company; audits `payslip.printed` after `{payslip_id,run_id,checksum}`; returns print payload)
  - `batchData(PayrollRun $run, User $actor, int $page = 1): array` (clamps page, verifies every snapshot before output, emits `payslip.batch_printed` after `{run_id,page,per_page,count,total,first_payslip_id,last_payslip_id}`).
- `App\Models\PayslipSnapshot` (`BelongsToCompany`; `checksum` not fillable; `updating`/`deleting` throw `LogicException('رونوشت فیش حقوقی تغییرناپذیر است و قابل ویرایش یا حذف نیست.')`); table `payslip_snapshots` (`company_id,employee_id,payroll_run_id,snapshot_json,checksum,generated_at`); migration `2026_12_20_100100_create_payslip_snapshots_table.php`; frozen payload keys detailed in S10 §6 rule 4/§10.
- `App\Policies\PayslipPolicy`: `viewAny(User): bool`, `generate(User, PayrollRun): bool`, `print(User, PayslipSnapshot): bool`, `printBatch(User, PayrollRun): bool` (`payslips.view` + same company; no delete/update abilities).
- Routes in `routes/modules/payslips.php`: `payslips.index` (`GET /payslips`), `payslips.generate` (`POST /payslips/runs/{run}/generate`), `payslips.batch` (`GET /payslips/runs/{run}/print`), `payslips.print` (`GET /payslips/{payslip}/print`); controller `PayslipController::{index,generate,printBatch,printSingle}`; views `payslips/index.blade.php`, `payslips/print.blade.php`; CSS `210-payslips.css`; nav partial `partials/nav/payslips.blade.php`; permission seeder `PayslipPermissionsSeeder` (`payslips.view` owner+accountant); audit map `Map/payslips.php` actions `payslip.generated|printed|batch_printed`.

**Requires (from S00):** permission/nav/module/audit-map/build-css globs. **From S01:** fail-closed `BelongsToCompany`, `AuditLog::record(...)`, `SecurityHeaders` write throttle, group/error views. **From S08:** `PayrollRun` statuses `approved|locked` and frozen fields (`run_no,version,checksum,is_synthetic,rule_pack_id,rule_pack_checksum,basis_confirmation_id,basis_checksum,pay_period_id,company_id`), `PayrollItem` (`employee_id,contract_id,snapshot,checksum`), `PayrollItemLine` fields, `PayrollRun::isImmutable()`, relations. **From S03/S04/S05/S06/S07 (read-only):** employee identity fields, `PayPeriod::label()`/dates/company, rule-pack checksum via run, basis id/checksum via run, permissions `payroll.view`/`payroll.manage` (nav optional). **From existing:** view components, Spatie, `DB::transaction`, `lockForUpdate`, `AuditLog`, exceptions, `hash_equals`.

### S11 — Statutory filings: insurance list, tax monthly/annual reports & CSV export (wave 6)

**Provides**
- `App\Services\Filings\StatutoryFilingService`:
  - `generate(Company $company, PayrollRun $run, string $kind, int $yearJalali, ?int $monthJalali, User $actor, array $columnMap = []): StatutoryFiling`
  - `export(StatutoryFiling $filing, User $actor): array`
  - `latest(Company $company, PayrollRun $run, string $kind): ?StatutoryFiling`
  - `assertIntegrity(StatutoryFiling $filing): void`
  - `linesFor(StatutoryFiling $filing): Collection` (ordered `employee_id,month_jalali,rule_key,category`)
  - `errorsFor(StatutoryFiling $filing): Collection` (ordered `code,employee_id`)
  - Throws `AuthorizationException`, `ValidationException` keys `run|period|kind|filing|column_map`; audits `filing.generated`, `filing.exported`, `tax_filing.annual_reconciled`; transaction rollback on failure. Filings immutable, versioned; mapping label `MAPPING_LABEL = 'نگاشت قابل‌تنظیم — تأییدنشده'`.
- `App\Services\Filings\CsvExportWriter`:
  - `write(array $headers, array $rows): string` (UTF-8 BOM, CRLF, RFC escaping, formula neutralization via `neutralizeCell`)
  - `checksum(string $content): string` (`hash('sha256',$content)`)
  - `neutralizeCell(mixed $value): string`
  - `filename(string $base): string` (ASCII `[A-Za-z0-9._-]` only, `.csv`).
  - Stateless, no DB/audit; shared CSV contract (ADR-035) consumed by S13/S16.
- Models/tables `StatutoryFiling` (constants `KINDS`, `MAPPING_LABEL`), `StatutoryFilingLine`, `FilingError` all immutable/company-scoped; migration `2026_12_20_110100_create_statutory_filing_tables.php`; routes `filings.index|filings.store|filings.export` in `routes/modules/filings.php`; controller `StatutoryFilingController::{index,store,export}`; request `GenerateStatutoryFilingRequest`; view `resources/views/filings/index.blade.php`; seeder `FilingPermissionsSeeder` (`filings.view`, `filings.export` owner+accountant); audit map `Map/filings.php`.

**Requires (from S00):** permission/nav/module/audit-map globs. **From S01:** fail-closed tenancy, `AuditLog::record(...)`, `SecurityHeaders`, group/error views. **From S08:** locked `PayrollRun` frozen fields/status, `PayrollItem` totals/checksum, `PayrollItemLine` categories + rule-key prefixes `insurance.employee.`, `insurance.employer.`, `tax.`, immutable rows. **From S03/S04/S07 (read-only):** `Employee` identity fields (`employee_no,first_name,last_name,full_name,insurance_number,national_id_encrypted`/masked accessor), `PayPeriod` `year_jalali,month_jalali,label()`, readiness permissions untouched. **From existing:** `DB::transaction`, `lockForUpdate`, `UniqueConstraintViolationException`, exceptions, Spatie, view components.

### S12 — Statutory deadlines & permission-scoped notifications (wave 4)

**Provides**
- `App\Services\Deadlines\DeadlineService`:
  - `sync(Company $company, PayPeriod $period, User $actor): array`
  - `syncForCompany(Company $company, User $actor, ?PayPeriod $period = null): array`
  - `complete(DeadlineOccurrence $deadline, User $actor, ?string $note = null): DeadlineOccurrence`
  - `notifyDeadline(DeadlineOccurrence $deadline, User $actor): array`
  - `occurrencesFor(Company $company, User $actor): Collection`
  - `dashboardWidget(?User $user): array`
  - Audits `deadline.generated`, `deadline.completed`, `deadline.notified`; throws `AuthorizationException`, `ValidationException` keys `rule_pack|deadline|completion_note|pay_period_id`.
- `App\Services\Notifications\NotificationService`:
  - `notifyPermission(Company $company, string $permission, string $type, string $titleFa, string $bodyFa, string $dedupeKey, array $data = [], ?DeadlineOccurrence $deadline = null, bool $sendMail = true, ?User $actor = null): array`
  - `notificationsFor(User $user, int $limit = 20): Collection`
  - `unreadCount(User $user): int`
  - `markRead(Notification $notification, User $actor): Notification`
  - Throws `AuthorizationException`; no direct audit; mail sent best-effort via `Mail::raw` with per-recipient try/catch; permission-scoped recipients; dedupe key; company-scoped persisted rows.
- Models/tables `DeadlineOccurrence` (`KINDS=['insurance','tax']`, `STATUSES=['pending','completed']`, `PENALTY_NOTE='قواعد جریمه تأییدنشده — مبلغی محاسبه نمی‌شود.'`, `penalty_amount_rial` always null), `Notification`; migration `2026_12_20_120100_create_deadline_and_notification_tables.php`; routes `deadlines.index|deadlines.sync|deadlines.complete|notifications.read` in `routes/modules/deadlines.php`; controller `DeadlineController::{index,sync,complete,markRead}`; views `deadlines/index.blade.php`, `dashboard/sections/90-deadlines.blade.php`, `partials/nav/deadlines.blade.php`; seeder `DeadlinePermissionsSeeder` (`deadlines.view` owner+accountant, `deadlines.manage` owner); audit map `Map/deadlines.php`.

**Requires (from S00):** permission/nav/dashboard-section/module/audit-map globs. **From S01:** fail-closed tenancy, `AuditLog::record(...)`, `SecurityHeaders`, group/error views, shell `$shellUser`. **From S05:** `PayPeriod` `status='closed'`, `year_jalali`, `month_jalali`, `start_date`, `end_date`, `label()`; `Company` `timezone`, `name`. **From S06:** `RulePackResolver::forDate(?Company, CarbonInterface): RulePack`, `RulePackResolver::value(RulePack, string, ?Company = null)`, `RulePack` `id/checksum/status/values`, `RuleValue` fields (`key,value_type,value_int,value_decimal,value_text,unit`). **From existing:** `User` company/email/status, Spatie `HasRoles`/permission relation, `Mail`, `CarbonImmutable`, `ValidationException`, `AuthorizationException`, `Jalali::dateTime`, view components, Spatie role/permission APIs.

### S13 — Backup/restore, private files & authorized data exports (wave 7)

**Provides**
- `App\Services\Ops\BackupService`:
  - `guardUnencrypted(string $environment, bool $allowUnencrypted, ?string $keyPath = null): array` (fail-closed encryption/key custody gate; only explicit opt-in local non-production unflagged-unencrypted path; no invented crypto)
  - `buildManifest(string $privateRoot, array $dbDumpInfo, array $filesArchiveInfo, string $generatedAt, string $database): array`
  - `verifyManifest(array $manifest, string $backupDir, string $privateRoot): array`
  - `recordBackupSuccess(string $archiveBase, int $size, string $checksum): void` (audit `backup.completed`)
  - `recordBackupFailure(string $reasonCode, ?int $exitCode = null): void` (audit `backup.failed` + notification)
  - `recordRestoreVerified(string $archiveBase): void` (audit `backup.restore_verified`)
  - `recordRestoreFailed(string $archiveBase, int $exitCode): void` (audit `backup.restore_failed` + notification)
  - Throws `RuntimeException`, `InvalidArgumentException`; notification type `backup.failed`/`backup.restore_failed` sent via S12 `NotificationService::notifyPermission` with permission `exports.run`.
- `App\Services\Ops\DataExportService::TYPES = ['employees','contracts','runs']`; `export(Company $company, string $type, User $actor, ?PayrollRun $run = null): array`; `recentExports(Company $company, int $limit = 10): Collection`; uses `CsvExportWriter::{write,checksum,filename}`; audits `export.completed`; throws `AuthorizationException`, `ValidationException` keys `type|payroll_run_id`.
- Commands `RunBackupCommand` (`backup:run {db}`) and `VerifyBackupRestoreCommand` (`backup:verify-restore {dump} {--scratch=kabin_restore_check}`) using `Process`, returning `SUCCESS|FAILURE`; hardened scripts `scripts/db-backup`, `scripts/db-restore-check` with required checksum/manifest verification.
- Route `exports.index` (`GET /exports`), `exports.run` (`POST /exports/run`) in `routes/modules/exports.php`; controller `Ops\DataExportController::{index,export}`; view `resources/views/exports/index.blade.php`; nav `partials/nav/exports.blade.php`; seeder `ExportPermissionsSeeder` (`exports.run` owner only); audit map `Map/exports.php`.
- `backup.failed`/`backup.restore_failed` notifications target users with `exports.run`; audit payloads carry archive base names/checksums/counts only, never file contents or PII.

**Requires (from S00):** permission/nav/module/audit-map globs. **From S01:** `AuditLog::record(...)` (nullable `company_id`), fail-closed `BelongsToCompany`, `SecurityHeaders`, group/error views. **From S03/S04/S08 (read-only):** `Employee` masked fields, `Contract` columns, locked `PayrollRun`/`PayrollItem`/`PayrollItemLine` frozen fields and `PayPeriod::label()`. **From S11:** `CsvExportWriter::{write(array $headers, array $rows): string,checksum(string $content): string,filename(string $base): string}`. **From S12:** `NotificationService::notifyPermission(Company,string,string,string,string,string,array = [],?DeadlineOccurrence = null,bool = true,?User = null): array`, `Notification` model/table (`backup.failed`/`backup.restore_failed`). **From existing:** `Process`, `Mail` via S12, `Company` query, `DB::transaction`, `storage_path('backups')`, local disk root, `x-fa-num`, view components, Spatie.

### S14 — Leave workflow & balances (wave 8)

**Provides**
- `App\Services\Time\LeaveBalanceService::__construct(RulePackResolver)` with:
  - `balanceDaysX100(Company $company, Employee $employee, ?LeaveType $type = null): int`
  - `balancesForCompany(Company $company, User $actor): array`
  - `append(Company $company, Employee $employee, ?LeaveType $type, string $entryType, int $daysX100, string $dedupeKey, ?string $ruleKey, ?string $reason, ?LeaveEntry $leaveEntry, User $actor): LeaveBalanceEntry`
  - `accrueAnnual(Company $company, int $jalaliYear, User $actor): array` (synthetic rule pack only; fails closed when `leave.entitlement.annual_days` missing/unapproved/invalid; per-employee idempotent dedupe)
  - `adjust(Company $company, Employee $employee, ?LeaveType $type, int $daysX100, string $reason, User $actor): LeaveBalanceEntry`
  - `usageForApprovedEntry(LeaveEntry $entry, User $actor): LeaveBalanceEntry`
  - `reverseForCancelledEntry(LeaveEntry $entry, User $actor): ?LeaveBalanceEntry`
  - Throws `AuthorizationException`, `ValidationException` keys `reason|days|leave_type_id|rule_pack|status`; audit `leave.balance_appended` after `{employee_id,leave_type_id,entry_type,days_x100,rule_key,leave_entry_id}`.
- `App\Services\Time\LeaveWorkflowService::__construct(LeaveService, CalendarSnapshotService, WorkingDayCalculator, LeaveBalanceService)` with:
  - `createType(Company, array, User): LeaveType`
  - `toggleType(LeaveType, User, bool): LeaveType`
  - `createEntry(Company, array, User): LeaveEntry`
  - `createSelfEntry(Company $company, array $data, User $actor): LeaveEntry` (requires `self.leave.request` + linked employee; S18 consumes; fails closed until that permission is seeded)
  - `updateEntry(LeaveEntry, array, User): LeaveEntry`
  - `decide(LeaveEntry, string, User, ?string = null): LeaveEntry`
  - `cancel(LeaveEntry, User, ?string = null): LeaveEntry`
  - `overlappingWorkDateExists(Company, int, CarbonInterface, CarbonInterface, ?int = null): bool`
  - Throws `AuthorizationException`, `ValidationException` keys `leave_type_id|starts_on|ends_on|status|reason`; audits existing `leave.type_toggled`, `leave.entry_created|updated|approved|rejected|cancelled` with allowlisted fields.
- Model/table `LeaveBalanceEntry` append-only (`updating`/`deleting` throw `LogicException`) and migration `2026_12_20_140100_create_leave_balance_entries_table.php` also adds `leave_entry_working_days` (`company_id,leave_entry_id,work_date`, relative-unique invariant). `LeaveEntry` statuses/fields incl. `calendar_snapshot_json`; `LeaveType` fields.
- Routes `leave.types.toggle`, `leave.balances.accrue`, `leave.balances.adjust` appended to existing `leave.*` in `routes/modules/leave.php`; controller `LeaveController` (existing methods routed through `LeaveWorkflowService`; new `toggleType`, `accrueBalances`, `adjustBalance`); requests `DecideLeaveEntryRequest`, `AdjustLeaveBalanceRequest`; view `resources/views/leave/index.blade.php`; nav `partials/nav/leave.blade.php`; seeder `LeaveBalancePermissionsSeeder` (`leave.balances.manage` owner+HR); audit map `Map/leave.php`; existing `LeaveService` is not edited.

**Requires (from S00):** permission/nav/module/audit-map globs. **From S01:** fail-closed tenancy, `AuditLog::record(...)`, `SecurityHeaders`, group/error views. **From S05:** `LeaveService` existing public methods (listed above), `WorkingDayCalculator::{calendar(Company): array, workingDaysBetweenIn(array, CarbonInterface, CarbonInterface): int}`, `CalendarSnapshotService::{snapshot(Company): array, assertNoLockedPayrollRun(PayPeriod): void, expectedWorkingDates(array, CarbonInterface, CarbonInterface): array}`, `LeaveEntry` statuses/fields incl. `calendar_snapshot_json`, `LeaveType` fields. **From S06:** `RulePackResolver::forDate(?Company, CarbonInterface): RulePack`, `RulePackResolver::value(RulePack, string, ?Company = null)`; `RulePack`/`RuleValue`; exceptions `MissingRulePack`, `MissingRuleValue`, `AmbiguousRulePack`, `SyntheticRulePackNotAllowed`. **From existing:** `Employee`, `PayPeriod`, `PayrollRun` locked status, `LeaveEntry`/`LeaveType` models, `Jalali`, view components, Spatie, `DB::transaction`, `lockForUpdate`, `UniqueConstraintViolationException`. **Forward compatibility (not a Requires edge):** baseline nullable `users.employee_id` column read via `$actor->getAttribute('employee_id')`; reserved permission name `self.leave.request` checked with `can()`; S18 later adds unique index `users_employee_id_unique` and seeds `self.leave.request`.

### S15 — Attendance device adapter & authenticated push endpoint (wave 8)

**Provides**
- `App\Services\Attendance\DeviceTokenService`:
  - `issue(Company $company, string $name, ?int $expiresInDays = null, ?User $actor = null): array` (returns plaintext token once + token model; stores only hash/prefix; throws `ValidationException` key `name`; audit `attendance_device.token_issued` after `{token_id,token_prefix,company_id,expires_at}`)
  - `verify(string $plainToken): ?AttendanceDeviceToken`
  - `revoke(AttendanceDeviceToken $token, ?User $actor = null): AttendanceDeviceToken` (audit `attendance_device.token_revoked` after `{token_id,token_prefix}`).
- `App\Services\Attendance\AttendanceDeviceAdapter` interface: `push(AttendanceDeviceToken $token, array $payload): AttendanceImportBatch`.
- `App\Services\Attendance\HttpPushAttendanceDeviceAdapter` (implements interface; injects `AttendanceImportService`): `push(AttendanceDeviceToken $token, array $payload): AttendanceImportBatch`; throws `ValidationException` keys `pay_period_id|rows`; audit `attendance_device.push_accepted` after allowlisted batch counters.
- `App\Http\Middleware\AuthenticateAttendanceDevice::handle(Request $request, Closure $next): Response` (Bearer token, no session, device company context, JSON 401 «توکن دستگاه معتبر نیست.»).
- Routes in `routes/public/device_api.php`: `POST /api/attendance/push` named `attendance.device.push`, middleware `api` + `AuthenticateAttendanceDevice` + `throttle:60,1`, JSON only; controller `Attendance\DevicePushController::push(DevicePushRequest $request): JsonResponse` (201 batch counters JSON, `Cache-Control: no-store`, audit `attendance_device.push_rejected` on failure); model/table `AttendanceDeviceToken` + migration `2026_12_20_150100_create_attendance_device_tokens_table.php`; factory `AttendanceDeviceTokenFactory` states `expired()`, `revoked()`; command `IssueAttendanceDeviceToken` (`attendance:device-token`); audit map `Map/attendance_devices.php`; ADR-030.

**Requires (from S00):** `routes/web.php` public loader `routes/public/*.php` outside `auth`/`active` (file owns middleware), `AuditMap` glob. **From S01:** `Company`/`Database` `status`, `AuditLog::record(...)`, `BelongsToCompany`, existing JSON error handling for `api/*`. **From S05:** `AttendanceImportService::importContents(PayPeriod, string, string, ?User = null, array = []): AttendanceImportBatch`; existing import messages/dedupe/pending behavior; `PayPeriod` `company_id/status`; `AttendanceImportBatch` counters `total_rows,accepted_rows,pending_rows,rejected_rows`. **From existing:** `User` nullable actor, `PayPeriod::withoutGlobalScopes()`, `DB::transaction`, `Route` facade, `Str`/`random_bytes`, `fputcsv`, throttle middleware, `ValidationException`/JSON responses.

### S16 — Accounting journal export & company account mapping (wave 8)

**Provides**
- `App\Services\Accounting\AccountingMappingService`: constants `KEYS` (six logical keys `earning`, `deduction`, `statutory`, `net`, `employer_statutory`, `employer_cost`, `employer_payable` per spec) and `SIDES`; `configuredFor(Company $company): Collection`; `missingKeys(Company $company): array`; `saveMapping(Company $company, array $data, User $actor): AccountingMapping` (requires `accounting.manage`, same company; throws `AuthorizationException`, `ValidationException` keys `mapping_key|account_code|account_name_fa`; audit `accounting_mapping.saved` after `{mapping_key,account_code,account_name_fa}`).
- `App\Services\Accounting\JournalExportService::__construct(AccountingMappingService, CsvExportWriter)` with `export(Company $company, PayrollRun $run, User $actor): array` (locked terminal `status='locked' && superseded_by_run_id===null` run only; requires complete mappings; balanced debit/credit; versioned immutable `AccountingJournalExport`; audit `accounting_journal.exported` with allowlisted fields; throws `AuthorizationException`, `ValidationException` keys `payroll_run_id|mapping`); `canExportRun(PayrollRun $run): bool`.
- Models/tables `AccountingMapping` (mutable config), `AccountingJournalExport` (immutable), migration `2026_12_20_160100_create_accounting_journal_tables.php`; routes `accounting.index` (`GET /accounting`), `accounting.mappings.store` (`POST /accounting/mappings`), `accounting.journal.export` (`POST /accounting/journal/export`) in `routes/modules/accounting.php`; controller `Accounting\AccountingController::{index,storeMapping,exportJournal}`; request `StoreAccountingMappingRequest`; view `resources/views/accounting/index.blade.php`; nav `partials/nav/accounting.blade.php`; seeder `AccountingPermissionsSeeder` (`accounting.view`/`accounting.manage` owner+accountant); audit map `Map/accounting.php`; generic `generic-v1` CSV contract (uses S11 `CsvExportWriter`).

**Requires (from S00):** permission/nav/module/audit-map globs. **From S01:** fail-closed tenancy/route binding, `AuditLog::record(...)`, `SecurityHeaders`, group/error views. **From S08:** `PayrollRun` frozen fields `company_id,pay_period_id,run_no,version,status` (`locked`), `superseded_by_run_id`, `checksum`; `PayrollItem` relation/run and `snapshot['totals']` keys `gross_rial,deduction_rial,statutory_rial,employer_cost_rial,net_rial`; `PayrollItemLine` `payroll_item_id,rule_key,category` (`earning|deduction|statutory|employer_statutory|employer_cost`), `amount_rial,sort_order`; `PayPeriod::label()`. **From S11:** `CsvExportWriter::{write(array $headers, array $rows): string,checksum(string $content): string,filename(string $base): string}`. **From S03/S05/S08 (read-only):** models for factories/tests; `Company`; `User` permission APIs; `DB::transaction`, `lockForUpdate`, exceptions, `Response`, `Jalali`, view components, Spatie.

### S17 — Lightweight performance review (wave 8)

**Provides**
- `App\Services\Performance\PerformanceReviewService`:
  - `createCycle(Company $company, array $data, User $actor): PerformanceCycle`
  - `activateCycle(PerformanceCycle $cycle, User $actor): PerformanceCycle`
  - `closeCycle(PerformanceCycle $cycle, User $actor): PerformanceCycle`
  - `assignManager(Employee $employee, ?Employee $manager, User $actor): Employee`
  - `createReview(PerformanceCycle $cycle, Employee $employee, string $type, ?User $reviewer, User $actor): PerformanceReview`
  - `updateReview(PerformanceReview $review, array $data, User $actor): PerformanceReview`
  - `submitReview(PerformanceReview $review, User $actor): PerformanceReview`
  - `publishReview(PerformanceReview $review, User $actor): PerformanceReview`
  - `reviewsForCycle(PerformanceCycle $cycle, User $actor): Collection`
  - `cyclesFor(Company $company, User $actor): Collection`
  - `canViewReview(PerformanceReview $review, User $actor): bool`
  - Throws `AuthorizationException`, `ValidationException` keys `title_fa|period_start_date|period_end_date|scale_json|criteria_json|status|manager_id|performance_cycle_id|employee_id|review_type|scores|overall_rating`; audits `performance_cycle.created|activated|closed`, `performance_manager.assigned`, `performance_review.created|updated|submitted|published`; company-defined rating scale/criteria only (no invented ratings or legal content; not linked to pay).
- Models/tables `PerformanceCycle`, `PerformanceReview` (`company_id`, review statuses `draft|submitted|published`, visibility rules manager/owner vs own after publish), nullable `employees.manager_id` FK on `employees.id`; migration `2026_12_20_170100_create_performance_review_tables.php`; routes `performance.index|performance.show|performance.cycles.store|performance.cycles.activate|performance.cycles.close|performance.reviews.store|performance.reviews.update|performance.reviews.submit|performance.reviews.publish|performance.managers.assign` in `routes/modules/performance.php`; controller `Performance\PerformanceReviewController`; request `PerformanceReviewRequest`; views `performance/index.blade.php`, `performance/show.blade.php`; nav `partials/nav/performance.blade.php`; seeder `PerformancePermissionsSeeder` (`performance.view`/`performance.manage` owner+HR); audit map `Map/performance.php`.
- Read-only contract for S18: models and `canViewReview`/status visibility; S18 grants `performance.view` to `employee` role only when this permission exists.

**Requires (from S00):** permission/nav/module/audit-map globs. **From S01:** fail-closed tenancy/route binding, `AuditLog::record(...)`, `SecurityHeaders`, group/error views. **From S02/S03:** `Employee` model/factory fields `company_id,employee_no,first_name,last_name,status`, `full_name` accessor, `BelongsToCompany`; `Company` model; `User` `company_id,status='active'`, Spatie `HasRoles`/permission APIs. **From existing:** `DB::transaction`, `UniqueConstraintViolationException`, `ValidationException`, `AuthorizationException`, `Rule::exists`, `CarbonImmutable`, `Jalali::dateTime`, `x-fa-num`, view components, Spatie role/permission APIs.

### S18 — Employee self-service PWA (wave 9)

**Provides**
- Migration `2026_12_20_180100_add_unique_employee_link_to_users.php` adding unique index `users_employee_id_unique` on existing nullable `users.employee_id`; role `employee` created in `SelfServicePermissionsSeeder`; permissions `self.view`, `self.leave.request` granted to employee only; grants `performance.view` to employee when that permission exists (S17 tolerant, including permission-absent path).
- `App\Services\SelfService\SelfServiceDataService`:
  - `context(User $user): array`
  - `homeData(User $user): array` (own employee summary, last 10 own leave entries, active leave types, balances, recent attendance, own published reviews if available)
  - `payslipsFor(User $user): Collection` (own snapshots only from approved/locked non-superseded runs)
  - `payslipFor(User $user, int $snapshotId): PayslipSnapshot` (own snapshot only; integrity-verified; `ModelNotFoundException`/`AuthorizationException` fail closed)
  - `requestLeave(User $user, array $data): LeaveEntry` (delegates `LeaveWorkflowService::createSelfEntry`)
  - Throws `AuthorizationException`, `ValidationException`, `ModelNotFoundException`; emits no audit itself (S14 emits `leave.entry_created`).
- `App\Http\Controllers\SelfService\SelfServiceController`: `home(Request): View`, `payslips(Request): View`, `showPayslip(Request, int $payslip): View`, `storeLeave(StoreSelfLeaveRequest): RedirectResponse`; routes in `routes/modules/self_service.php`: `self.home` (`GET /me`), `self.payslips` (`GET /me/payslips`), `self.payslips.show` (`GET /me/payslips/{payslip}`), `self.leave.store` (`POST /me/leave`), all inside `web,auth,active`, own-record scoped.
- Layout `resources/views/layouts/self-service.blade.php`; views `self-service/home.blade.php`, `self-service/payslips.blade.php`; request `StoreSelfLeaveRequest` (validates `self.leave.request`, canonical dates, active own-company type); static shell PWA `public/manifest.webmanifest`, `public/service-worker.js` (static shell cache only; no payslip/PII cache; no push handlers); CSS `resources/css/218-self-service.css`; no admin nav edits.
- Self-service read contract for future push: `/me/*` own-record only; `self.view`/`self.leave.request` permissions; employee role linked 1:1 to an `Employee` via `users.employee_id`.

**Requires (from S00):** permission/module globs. **From S01:** fail-closed tenancy, `SecurityHeaders`, group/error views, `User` `company_id`/`status`/`email`, Spatie `HasRoles`. **From S02/S03:** `Employee` fields/accessor, `EmployeeFactory`, active employee semantics, `Company` timezone. **From S05:** `PayPeriod::label()`, `AttendanceDay` fields, `LeaveEntry`/`LeaveType` fields/statuses. **From S10:** `PayslipSnapshot` fields, `PayslipService::assertIntegrity(PayslipSnapshot): void`, frozen payload keys, `PayrollRun` status/`superseded_by_run_id`/`run_no`/`version`. **From S14:** `LeaveWorkflowService::createSelfEntry(Company $company, array $data, User $actor): LeaveEntry`, `LeaveBalanceService::balanceDaysX100(Company, Employee, ?LeaveType): int`, ledger table. **From S17 (tolerant):** `performance.view` permission when present, `PerformanceReview`/`PerformanceCycle` models for visibility; seeder must tolerate S17 absent when run standalone. **From existing:** `NormalizesCanonicalDates`, `Rule::exists`, exceptions, `Jalali::dateTime`, view components, Spatie, `PermissionRegistrar::forgetCachedPermissions`, `DB::transaction`, Eloquent queries.

### S19 — Management dashboard & reporting (wave 9)

**Provides**
- `App\Services\Reporting\ManagementDashboardService::__construct(AttendanceSummaryService)` with `forActor(User $actor, ?int $payPeriodId = null): ManagementSummary`; throws `AuthorizationException` (requires `reports.view`, same-company actor) and `ValidationException` key `pay_period_id`; read-only, emits no audit; tenant-scoped deterministic aggregates computed in services (no queries in Blade).
- `App\DTO\Reporting\ManagementSummary` (final readonly): `bool $hasPeriod`, `?int $payPeriodId`, `?string $periodLabel`, `array $periodOptions`, `array $headcount`, `array $attendance`, `array $leaveUsage`, `array $payroll`, `array $deadlines`, `array $preflight`, `array $recentRuns`, `array $charts`; `toArray(): array` returns those 12 keys; chart data `{labels,values}`; no legal values/invented rates; payroll only approved/locked non-superseded runs, refund/void excluded; leave only approved entries and S14 ledger/working-day rows; preflight unresolved issues from S07.
- Route `reports.dashboard` (`GET /reports/dashboard`) in `routes/modules/reports.php` inside `web,auth,active`; controller `Reporting\ManagementDashboardController::show(DashboardFilterRequest $request): View`; `DashboardFilterRequest` validates optional `pay_period_id` scoped to actor company and authorizes `reports.view`; view `resources/views/reports/dashboard.blade.php` (visible numeric cards/tables + embedded JSON `#reports-data`; no inline queries); local `public/js/reports.js` (vanilla IIFE using existing vendored `public/vendor/chart.js/chart.umd.min.js`, `Intl.NumberFormat('fa-IR')`, CSS custom-property palette, RTL/reduced-motion safe, graceful no-Chart fallback); CSS `resources/css/219-reports.css`; nav `partials/nav/reports.blade.php`; seeder `ReportPermissionsSeeder` (`reports.view` owner+accountant); audit map `Map/reports.php` (read-only: no new audit action; labels unchanged where present).

**Requires (from S00):** permission/nav/module/audit-map/build-css globs; layout `@stack('scripts')`; `public/vendor/chart.js/chart.umd.min.js`. **From S01:** fail-closed tenancy/companyless gate, `web,auth,active`, error views. **From S02/S03:** `Company` (`id,name,timezone`), `Employee` fields `company_id,status`, factories/seeders. **From S05:** `AttendanceSummaryService::forPeriod(PayPeriod $period): array` exact shape, `PayPeriod::label()`, `start_date,end_date,company_id,year_jalali,month_jalali`. **From S07:** `payroll_preflight_issues` columns `severity,resolved_at,acknowledged_at` and parent `payroll_runs`. **From S08/S10:** `PayrollRun` fields `id,company_id,pay_period_id,run_no,version,status,is_synthetic,checksum,superseded_by_run_id,created_at`; `PayrollItem` fields `payroll_run_id,gross_rial,deduction_rial,net_rial,employer_cost_rial,snapshot` (`snapshot['totals']['statutory_rial']`); statuses `approved|locked|void` semantics. **From S12:** `DeadlineOccurrence` fields `company_id,pay_period_id,kind,label_fa,due_date,status`. **From S14:** `leave_entry_working_days` (`company_id,leave_entry_id,work_date`), `LeaveEntry`/`LeaveType` fields `company_id,leave_type_id,status,name_fa`. **From existing:** `x-fa-num`, `x-icon`, view components, `Jalali::date`, Spatie, `DB` builders/Eloquent, exceptions, `Rule::exists`, `Intl.NumberFormat`, `window.matchMedia`.

---

## 3. Requires → Provides trace (R2 verification matrix)

Every `Requires` provider named in a slice's §13 maps to the provider section above. Baseline "existing" entries are not provider slices and are excluded.

| Consumer | Provider slice | Matched Provides section | Proof anchor in this file |
|---|---|---|---|
| S01 | S00 | S00 Provides (loaders, layout shell vars, seeder) | `### S00` bullets 1, 5, 7 |
| S02 | S00 | S00 Provides (layout/dashboard vars, onboarding handoff, org seeder) | `### S00` bullets 4, 6, 7 |
| S02 | S01 | S01 Provides (`AuditLog::record`, `SecurityHeaders`, `BelongsToCompany`, `CompanyPolicy::update`) | `### S01` bullets 1, 4, 5 |
| S03 | S00 | S00 Provides (employee demo split, module/AuditMap globs) | `### S00` bullets 3, 5 |
| S03 | S01 | S01 Provides (`AuditLog::record`, fail-closed tenancy, `SecurityHeaders`, sensitive list) | `### S01` bullets 1, 4, 5, 7 |
| S04 | S00 | S00 Provides (`ContractDemoSeeder` handoff/fixtures) | `### S00` bullets 4, 7 |
| S04 | S01 | S01 Provides (`SecurityHeaders`, `AuditLog::record`, `BelongsToCompany`) | `### S01` bullets 1, 4 |
| S05 | S00 | S00 Provides (`routes/console` untouched, globs, `TimeDemoSeeder` handoff) | `### S00` bullets 3, 5, 7 |
| S05 | S01 | S01 Provides (`AuditLog::record`, companyless gate) | `### S01` bullets 1, 4 |
| S05 | S03 | S03 Provides (`EmployeeService::isActiveOn`) | `### S03` bullet 1 |
| S06 | S00 | S00 Provides (`RolesAndPermissionsSeeder::run` glob, layout untouched) | `### S00` bullets 1, 5 |
| S06 | S01 | S01 Provides (`AuditLog::record`, `SecurityHeaders`, fail-closed tenancy) | `### S01` bullets 1, 4 |
| S07 | S00 | S00 Provides (permission/nav globs, module glob) | `### S00` bullets 1, 5 |
| S07 | S01 | S01 Provides (`AuditLog::record`, companyless gate, `SecurityHeaders`) | `### S01` bullets 1, 4 |
| S07 | S04 | S04 Provides (`Contract::baseSalaryOn`, contract/allowance/salary models) | `### S04` bullets 2, 5 |
| S07 | S05 | S05 Provides (`AttendancePreflight::evaluate`, `PayPeriod`/`AttendanceDay` statuses) | `### S05` bullets 4, 9 |
| S07 | S06 | S06 Provides (`RulePackResolver::forDate/value`, checksum, `basis.options`) | `### S06` bullets 3 |
| S08 | S00 | S00 Provides (module/AuditMap globs) | `### S00` bullet 5 |
| S08 | S01 | S01 Provides (`AuditLog::record`, fail-closed `BelongsToCompany`) | `### S01` bullets 1, 4 |
| S08 | S04 | S04 Provides (`CompensationResolver::resolve`, contract fields) | `### S04` bullet 1 |
| S08 | S05 | S05 Provides (`AttendanceSummaryService::forPeriod`, `CalendarSnapshotService::snapshotForPeriod`, `AttendancePreflight::evaluate`) | `### S05` bullets 2, 3, 4 |
| S08 | S06 | S06 Provides (`RulePackResolver::forDate/value`, RulePack/RuleValue) | `### S06` bullets 1, 2, 3 |
| S08 | S07 | S07 Provides (`BasisService::current`, `PreflightService::evaluate/check`, `PayrollRun`, `PayrollPreflightIssue`) | `### S07` bullets 1, 2, 3 |
| S09 | S00 | S00 Provides (permission/nav/module/audit-map globs) | `### S00` bullets 1, 5 |
| S09 | S01 | S01 Provides (`AuditLog::record`, tenancy, `SecurityHeaders`, error views) | `### S01` bullets 1, 4 |
| S09 | S07 | S07 Provides (readiness routes, `PreflightService`, `BasisService::current`, nav partial handoff) | `### S07` bullet 3 |
| S09 | S08 | S08 Provides (`PayrollRunService`, models, `InvalidPayrollTransition`, `Map/payroll.php`) | `### S08` bullets 2, 3, 6 |
| S10 | S00 | S00 Provides (globs, view components) | `### S00` bullet 5 |
| S10 | S01 | S01 Provides (`BelongsToCompany`, `AuditLog`, `SecurityHeaders`, error views) | `### S01` bullets 1, 4 |
| S10 | S03–S07 | read-only models/permissions listed in S10 Requires | `### S03`/`### S04`/`### S05`/`### S06`/`### S07` |
| S10 | S08 | S08 Provides (frozen `PayrollRun`/`PayrollItem`/`PayrollItemLine`, `isImmutable()`) | `### S08` bullets 5, 7 |
| S11 | S00 | S00 Provides (globs, view components) | `### S00` bullet 5 |
| S11 | S01 | S01 Provides (tenancy, `AuditLog`, `SecurityHeaders`, error views) | `### S01` bullets 1, 4 |
| S11 | S03–S04, S07 | read-only employee/period/permission models | `### S03`/`### S04`/`### S07` |
| S11 | S08 | S08 Provides (locked frozen run/items/lines, categories, rule-key prefixes) | `### S08` bullet 7 |
| S12 | S00 | S00 Provides (permission/nav/section/module globs) | `### S00` bullets 1, 5, 6 |
| S12 | S01 | S01 Provides (tenancy, `AuditLog`, `SecurityHeaders`, shell vars) | `### S01` bullets 1, 4, 5 |
| S12 | S05 | S05 Provides (`PayPeriod` fields/status, `Company` timezone) | `### S05` bullet 9 |
| S12 | S06 | S06 Provides (`RulePackResolver::forDate/value`, `RulePack`/`RuleValue`) | `### S06` bullets 1–3 |
| S13 | S00 | S00 Provides (permission/nav/module/audit-map globs) | `### S00` bullets 1, 5 |
| S13 | S01 | S01 Provides (`AuditLog` nullable company, tenancy, `SecurityHeaders`) | `### S01` bullets 1, 4 |
| S13 | S03/S04/S08 | read-only masked employee/contract/frozen run models | `### S03`/`### S04`/`### S08` |
| S13 | S11 | S11 Provides (`CsvExportWriter::{write,checksum,filename}`) | `### S11` bullet 2 |
| S13 | S12 | S12 Provides (`NotificationService::notifyPermission`, `Notification` model/table) | `### S12` bullet 2, 3 |
| S14 | S00 | S00 Provides (permission/nav/module/audit-map globs) | `### S00` bullet 5 |
| S14 | S01 | S01 Provides (tenancy, `AuditLog`, `SecurityHeaders`) | `### S01` bullets 1, 4 |
| S14 | S05 | S05 Provides (`LeaveService`, `WorkingDayCalculator`, `CalendarSnapshotService`, `LeaveEntry`/`LeaveType`) | `### S05` bullets 1, 2, 8, 9 |
| S14 | S06 | S06 Provides (`RulePackResolver::forDate/value`) | `### S06` bullet 3 |
| S15 | S00 | S00 Provides (`routes/public/*.php` loader, `AuditMap` glob) | `### S00` bullet 5 |
| S15 | S01 | S01 Provides (`AuditLog`, tenancy, JSON error handling) | `### S01` bullets 1, 4 |
| S15 | S05 | S05 Provides (`AttendanceImportService::importContents`, batch counters) | `### S05` bullet 5 |
| S16 | S00 | S00 Provides (permission/nav/module/audit-map globs) | `### S00` bullet 5 |
| S16 | S01 | S01 Provides (tenancy, `AuditLog`, `SecurityHeaders`) | `### S01` bullets 1, 4 |
| S16 | S03/S05 | read-only fixture models | `### S03`/`### S05` |
| S16 | S08 | S08 Provides (locked terminal run, frozen totals/lines, `PayPeriod::label()`) | `### S08` bullets 5, 7 |
| S16 | S11 | S11 Provides (`CsvExportWriter::{write,checksum,filename}`) | `### S11` bullet 2 |
| S17 | S00 | S00 Provides (permission/nav/module/audit-map globs) | `### S00` bullet 5 |
| S17 | S01 | S01 Provides (tenancy, `AuditLog`, `SecurityHeaders`) | `### S01` bullets 1, 4 |
| S17 | S02/S03 | S02/S03 Provides (`Company`, `Employee` model/factory/fields/`full_name`) | `### S02` bullet 7; `### S03` bullet 6 |
| S18 | S00 | S00 Provides (permission/module globs) | `### S00` bullets 1, 5 |
| S18 | S01 | S01 Provides (tenancy, `SecurityHeaders`, `User`/Spatie) | `### S01` bullets 4, 5 |
| S18 | S02/S03 | read-only `Company`/`Employee` models/factory | `### S02`/`### S03` |
| S18 | S05 | S05 Provides (`PayPeriod::label()`, attendance/leave fields) | `### S05` bullets 8, 9 |
| S18 | S10 | S10 Provides (`PayslipSnapshot`, `assertIntegrity`, frozen payload keys, `PayrollRun` status) | `### S10` bullets 2, 3 |
| S18 | S14 | S14 Provides (`LeaveWorkflowService::createSelfEntry`, `LeaveBalanceService::balanceDaysX100`, ledger table) | `### S14` bullets 1, 2, 3 |
| S18 | S17 (tolerant) | S17 Provides (`performance.view` permission if present, review models) | `### S17` bullets 2, 3 |
| S19 | S00 | S00 Provides (globs, `@stack('scripts')`, vendored Chart.js) | `### S00` bullets 5, 6 |
| S19 | S01 | S01 Provides (tenancy, group, error views) | `### S01` bullets 4, 5 |
| S19 | S02/S03 | read-only `Company`/`Employee` fields | `### S02`/`### S03` |
| S19 | S05 | S05 Provides (`AttendanceSummaryService::forPeriod`, `PayPeriod::label()`) | `### S05` bullets 3, 9 |
| S19 | S07 | S07 Provides (`payroll_preflight_issues` columns, `payroll_runs`) | `### S07` bullet 3 |
| S19 | S08/S10 | S08 Provides (frozen `PayrollRun`/`PayrollItem` fields/statuses) | `### S08` bullets 5, 7; S10 inherits |
| S19 | S12 | S12 Provides (`DeadlineOccurrence` fields) | `### S12` bullet 3 |
| S19 | S14 | S14 Provides (`leave_entry_working_days`, `LeaveEntry`/`LeaveType` fields) | `### S14` bullet 3 |

**Result:** all provider slices named in spec §13 appear above with the required symbols. No consumer requires a symbol absent from its provider's Provides; no provider exports a symbol owned by another slice. S14's S18 permission-name note is a forward compatibility note (not a Requires edge) and matches S18's Provides (`self.leave.request` + `users_employee_id_unique`) when S18 is eventually built.
