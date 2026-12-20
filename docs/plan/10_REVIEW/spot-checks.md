# Wave 1 spot-checks (supervisor)

Step 2 requires verifying 5 random evidence claims per audit, logged here. If ≥2 of 5 are wrong, that auditor is re-dispatched once with the failures.

## A04 — Attendance import (`02_AUDIT/A04-attendance-import.md`)

All 5 randomly selected claims verified with `Get-Content`/`rg` line reads on 2026-12-19:

| # | Claim in audit | Verified evidence | Result |
|---|---|---|---|
| 1 | Preview stores original-byte SHA-256 (`AttendancePreviewService.php:147`) but commit hashes canonical CSV and passes it to importer (`:213-217`, `AttendanceImportService.php:69`) | `'file_hash' => hash('sha256', $contents)` at preview creation; `$canonical = $this->buildCanonicalCsv(...)`; `importContents($period, $canonical, ...)`; importer `$fileHash = hash('sha256', $contents)` | CONFIRMED |
| 2 | No console schedule exists (`routes/console.php:1-8`); `rg schedule` in app/bootstrap/routes/config finds nothing | `routes/console.php` only registers `inspire`; `rg -n "schedule" app bootstrap routes config` exit 1 with empty output | CONFIRMED |
| 3 | Preview validation returns no errors when any mapping is null (`AttendancePreviewService.php:751-753`) | `if (in_array(null, $mapping, true)) { return []; }` at lines 751-753 | CONFIRMED |
| 4 | Importer source-hash and semantic dedupe do not exclude voided batches (`AttendanceImportService.php:155-184`) | Existing-hash query on `AttendancePunch::withoutGlobalScopes()->where(company_id)->whereIn('source_hash', ...)` and semantic query filter only company/status accepted/employee/date — no batch-void filter | CONFIRMED |
| 5 | Preview duplicate-warning test seeds a batch manually with the original hash (`AttendancePreviewTest.php:584,606-614`) | Test creates `AttendanceImportBatch::withoutGlobalScopes()->create([... 'file_hash' => $fileHash ...])` in other tenant and this tenant; does not commit via preview and compare batch hash | CONFIRMED |

Verdict: **5/5 correct**; no re-dispatch needed.

## A05 — Attendance days/periods (`02_AUDIT/A05-attendance-days-periods.md`)

All 5 randomly selected claims verified on 2026-12-19:

| # | Claim in audit | Verified evidence | Result |
|---|---|---|---|
| 1 | `attendance_days` has unique `(employee_id, work_date)` (`2026_12_14_000500_create_time_tables.php:88`) | Migration shows `$table->unique(['employee_id', 'work_date']);` after status column | CONFIRMED |
| 2 | `resolve()` duplicate query includes `work_date` although DB unique is `(employee_id, punch_at, direction)` (`AttendanceImportService.php:340-354`; migration :70) | Query filters `employee_id`, `where('work_date', $punch->work_date->toDateString())`, `direction`, `punch_at`, accepted; migration unique on employee_id/punch_at/direction | CONFIRMED |
| 3 | Importer loads all company employees and never checks status/hire/termination dates (`AttendanceImportService.php:115-118`, `:732-752`) | `$employees = Employee::withoutGlobalScopes()->where('company_id', ...)->get(['id','employee_no'])`; `rg` status hits are punch/day statuses only, no `hire_date`/`termination_date` matches | CONFIRMED |
| 4 | `rebuildDay` writes/deletes days without `AuditLog::record` (`AttendanceImportService.php:574-641`) | Method deletes day/updates with no audit call; only 4 `AuditLog::record` lines in file (269, 385, 449, 555) outside rebuildDay | CONFIRMED |
| 5 | `AttendancePreflight` uses only latest active batch's rejected rows (`AttendancePreflight.php:39-41,89-96`) | `$latestBatch = (clone $activeBatches)->orderByDesc('id')->first()` and `$latestRejected` checked for `import_rows_rejected` | CONFIRMED |

Verdict: **5/5 correct**; no re-dispatch needed.

## A06 — Leave/calendar (`02_AUDIT/A06-leave-company-calendar.md`)

All 5 randomly selected claims verified on 2026-12-19:

| # | Claim in audit | Verified evidence | Result |
|---|---|---|---|
| 1 | `routes/modules/leave.php:8-10` has only `leave.types.store`; no edit/deactivate route | Full `routes/modules/leave.php` lists `leave.index`, `leave.types.store`, entries store/edit/update/approve/reject/cancel only | CONFIRMED |
| 2 | `LeaveService::createEntry` always sets `status => PENDING` (`:104`) and never reads `requires_approval`/`is_active` | `'status' => LeaveEntry::PENDING` in create payload; `rg` shows those flags only copied in `createType` and validated in `StoreLeaveTypeRequest.php:54-55` | CONFIRMED |
| 3 | Sidebar `layouts/app.blade.php:96-170` has no `/leave` or `/time/...` link | `rg -n "leave\.|time\.holidays|time\.workweek|/leave|/time/" resources/views/layouts/app.blade.php` exits 1 with empty output | CONFIRMED |
| 4 | `ShellComposer` loads latest 6 company audit rows and layout notification renders mapped label | `AuditLog::where('company_id', ...)->latest()->limit(6)->get()`; layout notification loop renders `<x-audit-action :label="$shellAuditMap['actions'][$shellLog->action] ?? null">` | CONFIRMED |
| 5 | Attendance services/preflight/PayPeriodService contain no `WorkingDayCalculator`/`Holiday`/`WorkweekDay`/`LeaveEntry`/`LeaveType` references | `rg` over the 4 files exits 1 with no matches | CONFIRMED |

Verdict: **5/5 correct**; no re-dispatch needed.

## A03 — Contracts/allowances/salary (`02_AUDIT/A03-contracts-allowances-salary.md`)

All 5 randomly selected claims verified on 2026-12-19:

| # | Claim in audit | Verified evidence | Result |
|---|---|---|---|
| 1 | Allowance write request authorizes via `can('update', $contract)` not `allowances.manage` | `StoreContractAllowanceRequest.php:17-20` returns `$contract instanceof Contract && $this->user()?->can('update', $contract)` | CONFIRMED |
| 2 | Partial allowance-type update resets omitted `taxable`/`insurable` to false and `source_note` to null | `AllowanceTypeService.php:34-39` uses `(bool) ($data['taxable'] ?? false)`, `(bool) ($data['insurable'] ?? false)`, `$data['source_note'] ?? null` | CONFIRMED |
| 3 | `Contract::baseSalaryOn()` ignores approver/approval timestamp | `Contract.php:82-96` filters/orders salary changes only by `effective_date`/`id`; no `approved_by`/`approved_at` condition | CONFIRMED |
| 4 | No `Contract`/`ContractAllowance`/`SalaryChange`/`AllowanceType` refs in payroll services/DTOs | `rg` over `app/Services/Payroll app/DTO/Payroll` exits 1 with empty output | CONFIRMED |
| 5 | Percent allows arbitrary numeric 0–100 while column is `decimal(5,2)` | `StoreContractAllowanceRequest.php:47` `'percent' => ['nullable', 'numeric', 'between:0,100']`; migration `...000300:19` `$table->decimal('percent', 5, 2)->nullable()` | CONFIRMED |

Verdict: **5/5 correct**; no re-dispatch needed.

## A02 — Employee file/PII (`02_AUDIT/A02-employee-file-pii.md`)

All 5 randomly selected claims verified on 2026-12-19:

| # | Claim in audit | Verified evidence | Result |
|---|---|---|---|
| 1 | Raw national-ID search uses GET `q`, re-renders `$term`, and hashes a 10-digit term in `scopeSearch` | `employees/index.blade.php` form `method="GET"`, `value="{{ $term }}"`; `EmployeeController::index` reads `$request->query('q')` + `withQueryString()`; `Employee::scopeSearch` adds `orWhere('national_id_hash', self::hashNationalId($term))` when `/^\d{10}$/` matches | CONFIRMED |
| 2 | Document download performs no audit and streams `$disk->path($document->path)` directly | `DocumentController::download` only checks pairing/authorize/exists then `response()->download($disk->path(...))`; no `AuditLog::record` in method | CONFIRMED |
| 3 | `DemoDataSeeder` passes non-fillable national-ID columns to `Employee::firstOrCreate`; no `unguarded` in `database/` | Seeder values include `national_id_encrypted/hash/last4`; `Employee::$fillable` omits them; `rg -n "unguarded" database` exits 1 with no matches | CONFIRMED |
| 4 | Employee write routes lack throttle while dependents/documents have `throttle:10,1` | `routes/modules/people.php:10-15` employee routes no middleware; `:27-44` dependents and document store carry `throttle:10,1` | CONFIRMED |
| 5 | Dependent hashes reuse `Employee::hashNationalId` and add form re-renders `old('national_id')` | `Dependent::setNationalId` sets `national_id_hash = Employee::hashNationalId($normalized)`; `resources/views/employees/partials/dependents.blade.php` input `value="{{ old('national_id') }}"` | CONFIRMED |

Verdict: **5/5 correct**; no re-dispatch needed.

## A01 — Organization/auth/RBAC/audit (`02_AUDIT/A01-organization-auth-rbac-audit.md`)

All 5 randomly selected claims verified on 2026-12-19:

| # | Claim in audit | Verified evidence | Result |
|---|---|---|---|
| 1 | `BelongsToCompany` scope applies only when `company_id !== null`, and `OrganizationController::index` has no null-company guard | Trait lines 21-26 `if ($companyId !== null) { ...where company_id... }`; controller index authorizes `organization.view` then queries Branch/Department/Position with no `company === null` abort | CONFIRMED |
| 2 | Failed login vs suspended-user errors differ and failed logins are not audited | `LoginController::store` throws «ایمیل یا رمز عبور نادرست است.» on auth failure, and after `Auth::attempt` succeeds for inactive user logs out then throws «این حساب کاربری غیرفعال است...»; only `AuditLog::record('auth.login', ...)` after success | CONFIRMED |
| 3 | Argon2id not configured: no `config/hashing.php`; `.env.example` only has `BCRYPT_ROUNDS=12` | `Test-Path config/hashing.php` false; `rg` for `BCRYPT|ARGON|HASH_DRIVER` finds only `.env.example:22:BCRYPT_ROUNDS=12` | CONFIRMED |
| 4 | `request_id` is taken only from `X-Request-Id` header; no middleware sets it | `AuditLog.php:60` `'request_id' => $request?->header('X-Request-Id')`; `rg` across `app bootstrap routes config` matches only `AuditLog.php:23,60` | CONFIRMED |
| 5 | Onboarding creates Branch/User inline and records only `company.onboarded` (no `branch.created`/`user.created`) | `OnboardingController` calls `Branch::create`/`User::create` directly and only one `AuditLog::record` at line 57 with action `company.onboarded` | CONFIRMED |

Verdict: **5/5 correct**; no re-dispatch needed.

## A07 — Rule packs/resolver (`02_AUDIT/A07-rule-packs-resolver.md`)

All 5 randomly selected claims verified on 2026-12-19:

| # | Claim in audit | Verified evidence | Result |
|---|---|---|---|
| 1 | Resolver selects pack without eager-loading `values`; calculator throws `LogicException` unless `values` loaded | `RulePackResolver::select` ends `return $packs->first();` with no `with('values')`; `PayrollCalculator.php` `if (! $pack->relationLoaded('values')) { throw new LogicException(...) }` | CONFIRMED |
| 2 | Checksum covers only `[key, value_type, canonicalValue, unit]`; never verified by resolver/calculator; `checksum` fillable | `RulePack::computeChecksum` builds entries only from those four fields; `rg computeChecksum|recalculateChecksum app` shows only `RuleValue` events, `RulePackRegistry::create`, and unrelated `PayrollCalculationResult`; `RulePack::$fillable` includes `checksum` | CONFIRMED |
| 3 | No rule-pack HTTP routes/controllers/policies/permissions/views | `rg -n "RulePack|rule_pack" app/Http routes resources/views app/Policies database/seeders/RolesAndPermissionsSeeder.php` exits 1 with no matches | CONFIRMED |
| 4 | `RulePackRegistry::approve` requires pack already `approved`, writes only sign-off metadata, records no audit; `create` accepts caller status/is_synthetic | `approve()` throws unless `$pack->status === 'approved'`, then `forceFill` approval fields and save; no `AuditLog::record`; `create()` passes `$attributes` directly to `RulePack::create` | CONFIRMED |
| 5 | `tax_brackets`/`insurance_rates`/`rule_sources`/`RulePackSnapshot` absent; `SyntheticRulePackSeeder` not called by `DatabaseSeeder` | `rg` for the four names across app/database/routes/resources/tests exits 1; `DatabaseSeeder` calls only `RolesAndPermissionsSeeder` + `DemoDataSeeder`; seeder is referenced only by `RulePackTest` | CONFIRMED |

Verdict: **5/5 correct**; no re-dispatch needed.

## A10 — Cross-cutting (`02_AUDIT/A10-cross-cutting.md`)

All 5 randomly selected claims verified on 2026-12-19:

| # | Claim in audit | Verified evidence | Result |
|---|---|---|---|
| 1 | Chart.js v4.6.3 vendored (`public/vendor/chart.js/chart.umd.min.js`, 222,343 bytes) but never referenced | File header `* Chart.js v4.6.3`; `rg -n "Chart\b|chart\.umd" resources/views public/js` exits 1 with no matches | CONFIRMED |
| 2 | Dashboard step 3 (contracts/allowances) hard-coded `done => false` with stale hint | `resources/views/dashboard.blade.php` `$steps` entry has `'done' => false, 'url' => null` and hint `'گام بعدی — هنوز پیاده نشده است'` | CONFIRMED |
| 3 | All six error views exist and extend `layouts.guest`; 500 has no stable code/correlation ID | `Get-ChildItem resources/views/errors` lists 403/404/419/429/500/503; `rg extends` shows all `@extends('layouts.guest')`; `500.blade.php` contains only `x-error-page` with code/message and no ID output | CONFIRMED |
| 4 | Only middleware is `EnsureUserIsActive`; no security-headers/CSP middleware | `Get-ChildItem app/Http/Middleware -File` lists only `EnsureUserIsActive.php` | CONFIRMED |
| 5 | 18 factories omit `LeaveEntry`/`LeaveType`/`Holiday`/`WorkweekDay`/`AttendanceImportPreview`/`AttendanceDayCorrection`/`Document`/`Dependent` | Factory listing has 18 files (AllowanceType…UserFactory); none of the eight named factories exist | CONFIRMED |

Verdict: **5/5 correct**; no re-dispatch needed.

## A08 — Payroll mechanism (`02_AUDIT/A08-payroll-mechanism.md`)

All 5 randomly selected claims verified on 2026-12-19:

| # | Claim in audit | Verified evidence | Result |
|---|---|---|---|
| 1 | `PayrollCalculationInput::$basis` is never read; calculator only copies `$request->basis` | `rg -n "basis" app/Services/Payroll app/DTO/Payroll` shows calculator line 63 `basis: $request->basis`; no `$input->basis` usage | CONFIRMED |
| 2 | `PayrollRunService` referenced in docblock/test but does not exist; payroll services dir has only `Calculation/PayrollCalculator.php` | `Get-ChildItem app/Services/Payroll -Recurse` returns one file; `rg PayrollRunService` matches only `PayrollRun.php:16` docblock and `PayrollSchemaTest.php:257` skipped-test message | CONFIRMED |
| 3 | Duplicate-active-run test is skipped; schema has only non-unique `(company_id, pay_period_id)` index | `PayrollSchemaTest::test_duplicate_active_run...` calls `markTestSkipped('One active run per company/period is enforced by W2-PAY-05 PayrollRunService.')`; migration creates `$table->index(['company_id','pay_period_id'], 'payroll_runs_company_period_index')` | CONFIRMED |
| 4 | `PayrollRun::IMMUTABLE_STATUSES` excludes `approved`; guards live only in `updating`/`deleting` events | Constant `['locked', 'void']`; `booted()` registers only `static::updating` and `static::deleting` closures | CONFIRMED |
| 5 | No payroll refs in routes/views/roles seeder/audit maps; result checksum hashes only canonical line tuples | `rg -i "payroll" routes resources/views database/seeders/RolesAndPermissionsSeeder.php app/Support/Audit` exits 1; `PayrollCalculationResult::computeChecksum` maps `$line->canonical()` and hashes sorted array only | CONFIRMED |

Verdict: **5/5 correct**; no re-dispatch needed.

## A09 — Outputs and operations (`02_AUDIT/A09-outputs-operations.md`)

All 5 randomly selected claims verified on 2026-12-19:

| # | Claim in audit | Verified evidence | Result |
|---|---|---|---|
| 1 | No `notifications` table/schema exists | `rg -n "Schema::create\('notifications'\|notifications" database/migrations app/Models routes` exits 1 with no matches | CONFIRMED |
| 2 | `scripts/db-backup` uses plain `gzip -c` (no encryption) with chmod-600 temp cnf; `db-restore-check` skips checksum when `.sha256` absent | `db-backup:35` `chmod 600 "$TMP_CNF"`, `:67` `--single-transaction --routines --triggers`, `:72` `gzip -c "$TMP_SQL" > "$OUT"`; `db-restore-check:38-42` prints `checksum: not present (skipped)` when `.sha256` missing | CONFIRMED |
| 3 | `PayrollItemLine::CATEGORIES` has no statutory/tax category; `PayrollItemFactory` writes `snapshot` as `[]` | `app/Models/PayrollItemLine.php:21` `CATEGORIES = ['earning', 'deduction', 'employer_cost']`; `database/factories/PayrollItemFactory.php:41` `'snapshot' => []` | CONFIRMED |
| 4 | Shell bell exposes latest company `AuditLog` rows to every authenticated user with a company, no `audit.view` gate | `ShellComposer.php:18-22` queries `AuditLog::where('company_id', ...)` into `shellNotifications`/`shellTodayCount` with no permission check | CONFIRMED |
| 5 | No payslip/export code, no `@page` CSS, no PDF/Excel dependency; attendance template CSV is raw hard-coded no-BOM/no-audit | `rg -n -i payslip app routes resources database tests` exits 1; `rg -n "@page" resources public/css` exits 1; `rg -n "dompdf\|maatwebsite\|phpoffice\|browsershot" composer.json` exits 1; `PeriodController.php:144-158` returns literal CSV string | CONFIRMED |

Verdict: **5/5 correct**; no re-dispatch needed.

**Total: 10 audits (A01–A10), 50/50 spot-checked claims confirmed, 0 re-dispatches.**
