# Current State

**Last updated:** 2026-12-17  
**Session type:** Non-production Phase 2 prototype — W0 evidence and W1 mechanism wave (250-employee performance baseline, Chromium CDP smoke harness, leave entries and CSV import preview/commit merged; W2 payroll-mechanism branches in review; rule-pack admin next)

**Overall status:** Phase 0 local scaffold plus a working **non-production** organization/employee/contract/time slice (F01/F02/F03/F04/F05/F06/F07/F08/F16 partial), identity hardening, guest onboarding with a default branch and owner user, encrypted employee bank/Sheba details, dependents, private authorized document storage, a documented Persian design/typography system, a browser-verified layout contract, effective-dated rule packs with synthetic seeds, a company holiday/workweek calendar with a working-day service, a repeatable 250-employee synthetic performance fixture with a recorded pre-optimization performance baseline, a committed zero-dependency Chromium CDP smoke harness, company leave types/entries with working-day counts and approval flow, and attendance CSV mapping/preview with transactional commit; **MySQL 8.4, PHP-FPM, TLS parity and the fresh-machine rehearsal are not done**; all gates open; **no payroll logic**

---

## 1. Product goal and approved scope

**Product:** «کابین حقوق و بیمه ۱۴۰۵» — a Persian-first, RTL payroll/insurance proof-and-control layer for Iranian SMEs.

**Initial ICP:** 10–80 employees; one company, one main branch, at most two organizational units; technical ceiling 250.

**MVP:** F01–F18 (organization, people, contracts/allowances, attendance import/correction, basic leave entries, Jalali periods, rule packs, basis confirmation, preflight, calculation, review/approve/lock, payslips, insurance list, tax, RBAC/audit, backup, deadlines).

**V2 (deferred):** F19–F24 (self-service PWA, device adapter, accounting journal, leave workflow, performance review, management dashboard).

**Not approved:** generic HRM/ATS, production payroll before gates, 1406 values, statutory auto-submission, React/Vue/microservices/Redis/Docker.

## 2. Validation gates

All gates are **open**. No interviews, paid pilots, parallel runs, accountant approvals, support test, or pricing validation have been completed.

> **2026-12-13:** Phase 1 instruments were drafted (interview kit, consent, P01–P25 coding rubric, rule-source register, pilot/LOI template, accountant review pack/form). These are tools, not evidence. No gate moved. Phase 0 code does not change gate status.

| Gate | Status |
|---|---|
| G1 Pain | Open |
| G2 Paid pilots | Open |
| G3 Parallel accuracy | Open |
| G4 Accountant approval | Open |
| G5 Support | Open |
| G6 Pricing | Open |

Full plan: [`../validation/VALIDATION_PLAN.md`](../validation/VALIDATION_PLAN.md).

## 3. Architecture and stack

- Modular monolith: `Shared`, `Identity`, `Organization`, `People`, `Time`, `Payroll`, `Rules`, `Statutory`, `Reporting`, `Notifications`, `Integrations`, `Operations`.
- Target: PHP 8.4.x, Laravel 13.x, MySQL 8.4 LTS, Apache 2.4, Blade + Bootstrap RTL 5.3.9, Vazirmatn 33.003, Alpine 3.17.6, Chart.js 4.6.3, Verta 9.3, PhpSpreadsheet 5.12.0, spatie/laravel-permission 8.6.1, database queue, browser print CSS, PHPUnit 12.5.x, Pint.
- Local Phase 0 reality: PHP 8.4.28, Laravel 13.46.0, Composer 2.11.4; **MariaDB 11.8.10 runs locally** on `127.0.0.1:3306` (owner-directed; tests default to in-memory SQLite and additionally passed on a separate MariaDB `kabin_payroll_test` database, non-parity); Apache 2.4.72 + mod_php on `127.0.0.1:8080`. **MySQL 8.4, PHP-FPM, and TLS remain unprovisioned.** Node/Vite are **not** used.
- Installed for the prototype slice: `spatie/laravel-permission` 8.6.1 and `hekmatinasser/verta` 9.3 (report-specified packages). No other domain dependency was added.
- No React/Vue, no microservices, no Redis, no Docker in MVP.
- See [`../ARCHITECTURE.md`](../ARCHITECTURE.md), [`../TECH_STACK.md`](../TECH_STACK.md), ADR-001/002/005/010/011.

## 4. Implemented features

**No payroll feature is implemented.** The current slice is an explicitly non-production foundation with synthetic data only.

| Feature | Report ID | Status | Evidence |
|---|---|---|---|
| Company, branches, departments, positions | F01 | **Partial** (prototype, 2026-12-15) | Migrations, tenant-scoped models, org screen, create/update, tests; guest `/onboarding` creates company + default `HQ` branch + owner in one transaction with `company.onboarded`; unique `national_id` and `registration_no`; branch/department/position deletes guarded in application code (referenced employees/children block with Persian errors; audited before snapshot) because FKs are `nullOnDelete`; no company delete route. See ADR-019 |
| Employee file | F02 | **Partial** (prototype, 2026-12-15) | Encrypted national ID + HMAC blind index + last4 (10-digit structural checksum, Persian errors, per-company duplicate and insurance-number uniqueness), encrypted bank account/Sheba with domain-separated blind indexes and last4, optional encrypted dependent national IDs, private `local`-disk documents (content-detected MIME, ≤5 MB, authorized download, no delete), audited status transitions and allowlisted audit payloads; no raw PII in lists/audit. See ADR-019 |
| Contracts, allowances, salary changes | F03 | **Partial** (prototype, 2026-12-14) | Contracts create/edit/show; overlap blocked per employee; allowance types/values with effective date + required source; owner-approved effective-dated salary changes; effective resolution; policies/audit. Payslips do not exist yet, so payslip immutability is not end-to-end testable; backdated corrections deferred. See ADR-015 |
| Attendance CSV import | F04 | **Partial** (prototype, 2026-12-15) | Strict CSV (`employee_no,work_date,check_in,check_out`), UTF-8/BOM, 2 MB/5,000 rows, Jalali dates + Persian/Latin digits, row-level Persian errors, all-or-nothing rows, exact-file and punch semantic dedupe, 250-row test, unknown employees pending, overnight shifts (`check_out < check_in` → next local day), per-user import throttle; W1-IMPORT-01 adds CSV mapping/preview (own-company `open` periods, ≤50 sample rows, data-row errors/duplicate signatures, private `local` storage, 24h expiry → 410, `attendance.view` view / `attendance.manage` upload+commit) and transactional commit through the existing import service. XLSX/Excel, formula-injection preview/export cases and scheduled preview purge not done. See ADR-017/018 and `spliter/notes/W1-IMPORT-01.md` |
| Attendance records and exceptions | F05 | **Partial** (prototype, 2026-12-15) | Derived `attendance_days` with complete/incomplete, first-in/last-out, rebuild after import/resolve/void; pending queue visible; human day corrections preserve corrected times through later imports; basic `leave_types`/`leave_entries` exist (W1-LEAVE-01) with working-day count from the company calendar, per-employee overlap block and pending/approved/rejected/cancelled flow, but leave is **not yet coupled to attendance punches or payroll**; imported-vs-manual distinction not done. See ADR-018 |
| Attendance correction | F06 | **Partial** (prototype, 2026-12-14) | Pending punch assign/exclude with mandatory reason, duplicate check, day rebuild, append-only audit; append-only accepted-day correction with reason, before/after audit, closed-period refusal; audited batch void (no delete) rebuilds affected days; bulk resolution, correction reversal, batch restore/supersede and payroll-lock enforcement not done. See ADR-018 |
| Jalali pay period | F07 | **Partial** (prototype, 2026-12-15) | Company-scoped Jalali year/month, Gregorian bounds from Verta, correct Esfand/leap length, unique period, audited close (preflight-guarded) and reasoned reopen; company holidays, seven-day workweek and `WorkingDayCalculator` exist (W1-HOLIDAY-01) but are not yet wired into attendance/payroll totals and have no effective dating. See ADR-018 |
| Versioned rule pack | F08 | **Partial** (prototype, 2026-12-15) | `rule_packs`/`rule_values` with effective dates, typed values, canonical checksum, source/sign-off metadata and synthetic flag; resolver prefers company over global, fails closed on overlap/missing/synthetic-outside-dev; no admin/approval HTTP flow, no real legal value, no G4. See W1-RULES-01 |
| Company calendar | supporting (F05/F07) | **Prototype, 2026-12-15** | `holidays` + `workweek_days`, Jalali holiday input with canonical storage, duplicate block per company, synthetic badge, RTL screens, `time.view`/`time.manage`, audit `holiday.created`/`holiday.deleted`/`workweek.updated`; calendar is not effective-dated yet (P19) |
| Roles, permissions, audit | F16 | **Partial** (prototype) | Server-side RBAC via spatie, policies, append-only `audit_logs`, no update/delete route, tests; `owner` alone has `users.view`/`users.manage`; `accountant` has read-only `audit.view` and `attendance.view`; added `contracts.*`, `allowances.*`, `attendance.*`; no time-boxed support access or user edit/delete |
| Authentication | supporting | **Done for prototype** | Session login/logout, inactive-user/suspended-session block, email normalization, throttling, `last_login_at`, audit; password reset with generic response, expiring single-use broker token, Persian notification, session revocation, audit |
| User administration | supporting (F16) | **Done for prototype** | Owner-only list/create/deactivate/activate within the same company; role allowlist, Persian validation, self/last-active-owner protection, immediate session close, credential-free audit (`user.created`/`deactivated`/`activated`); no edit/delete/role-change/admin reset |
| National-ID hash key | supporting (F16/F02) | **Done for prototype** | Dedicated `NATIONAL_ID_HASH_KEY` required outside `local`/`testing`; fails closed on blank; `APP_KEY` fallback only in local/testing; deterministic test keys in `phpunit.xml` |
| Dashboard | supporting | **Prototype** | Company counts and explicit “no payroll period” notice; no financial figures |
| F08–F15, F17–F18 | — | Not started | — |
| F19–F24 | — | Deferred (V2) | — |
| Database | — | Partial | 38 tables across 24 migrations on fresh SQLite: companies, branches, departments, positions, employees (incl. encrypted bank/Sheba columns), dependents, documents, contracts, allowance types/values, salary changes, pay periods, attendance batches/punches/days, attendance import previews, attendance day corrections, rule packs/values, holidays/workweek days, leave types/entries, users scope, audit logs, spatie/framework tables; rest design-only. W1-PEOPLE-01 migrations (`000800`–`000840`) have not been rerun on MariaDB |
| API | — | No public API (ADR-009) | — |
| UI | — | Prototype | Persian RTL shell («دقتِ آرام» design system), login/forgot/reset password, guest onboarding, dashboard, employees (incl. bank/Sheba, dependents, documents partials), organization (incl. guarded delete forms), contracts, allowance types, attendance periods/import/correction/preflight, attendance CSV import preview/mapping/expired views, period administration (close/reopen), batch void, day correction, paginated day table, 429 page, holiday list/create/delete, workweek editor, leave list/edit (type + entry forms, approve/reject/cancel), audit, company settings, user administration, error pages; Vazirmatn 33.003 local variable font with a tokenised type scale |
| Layout system | supporting | **Implemented, browser-verified 2026-12-14** | One shell contract (aligned topbar/footer/main), drawer semantics, full-width `:target` row editors, add panels, named spacing modifiers, 9-step breakpoint contract; see [`../testing/LAYOUT_VERIFICATION.md`](../testing/LAYOUT_VERIFICATION.md) and ADR-014 |
| Typography | supporting | **Implemented, loads over HTTP (Chromium pass 2026-12-14)** | One local `@font-face`, preload in three layouts, `font-display: swap`, 12px floor, tabular numerics, Bootstrap token alignment; see [`../TYPOGRAPHY.md`](../TYPOGRAPHY.md) |
| Leave types and entries | F05 (leave) | **Partial** (prototype, 2026-12-15) | Company leave types default `paid_status = unspecified`; entries calculate stored `working_days` from the workweek/holidays, block pending/approved overlap per employee, reject zero-working-day/reversed ranges, move `pending → approved/rejected/cancelled` with `decided_by/decided_at`, and record redacted audit (`leave.*`); `leave.view`/`leave.manage`/`leave.approve` (owner all, HR view/manage, accountant view); Persian RTL list/edit screens with Jalali dates. Not coupled to attendance/payroll; no balances/entitlements; audit reason column for cancel. See W1-LEAVE-01 |
| Tests | — | **218 tests / 1,581 assertions (working tree; SQLite)** | Default in-memory SQLite; includes W1-PEOPLE-01's 48 new tests / 344 assertions and 6 uncommitted dashboard-progress tests. MariaDB 11.8.10 passed 164/1,174 at W1-IMPORT-01 (non-parity) and was **not rerun** for W1-PEOPLE-01; **not MySQL 8.4 evidence**. F03 added 19 tests; P2-02b added 26; P2-04 added 13; P2-04a added 17 (176 assertions); W0-L0-01 added 4; W1-RULES-01 added 12 (27 assertions); W1-HOLIDAY-01 added 14 (50 assertions); W1-LEAVE-01 added 13 (226 assertions); W1-IMPORT-01 added 15 (175 assertions); W1-PEOPLE-01 added 48 tests (344 assertions) |

### Prototype artifacts added 2026-12-13

| Path | What it is |
|---|---|
| `app/Models/{Company,Branch,Department,Position,Employee,AuditLog}.php` | Tenant-scoped domain models; national ID encrypted with `Crypt`, blind-index hash |
| `app/Models/Concerns/BelongsToCompany.php` | Global `company_id` scope + create-time company assignment |
| `app/Policies/{EmployeePolicy,CompanyPolicy}.php` | Record-level authorization; employees cannot be deleted |
| `app/Http/Controllers/**` | Login, dashboard, organization, employees, company settings, audit |
| `app/Http/Middleware/EnsureUserIsActive.php` | Blocks disabled accounts on every authenticated request |
| `app/Support/Jalali.php` | Verta-based Jalali display helper |
| `database/migrations/2026_12_13_*` | Domain tables and user company scope |
| `database/seeders/{RolesAndPermissionsSeeder,DemoDataSeeder}.php` | Least-privilege roles + synthetic company/employees/users |
| `resources/views/**` | RTL login, dashboard, employee, organization, audit, settings screens; authenticated/guest/auth layout split; shared `x-icon` and `x-status-badge` components |
| `tests/Feature/{Authentication,Organization,Employee,DashboardAndAudit}Test.php` | Behavioural coverage for the slice |
| `PRODUCT.md`, `DESIGN.md` | Durable product/design direction «دقتِ آرام»: tokens, components, accessibility contract |
| `public/fonts/vazirmatn/` | Official Vazirmatn 33.003 variable WOFF2 + `OFL.txt`, `AUTHORS.txt`, `SOURCE.md` |
| `docs/TYPOGRAPHY.md` | Font provenance, type scale, numeric rules, verification and gaps |
| `docs/decisions/ADR-013-typography-foundation.md` | Typography decision and revisit conditions |
| `docs/testing/LAYOUT_VERIFICATION.md` | Layout method, rendered-DOM/CSS evidence, width arithmetic, and the explicit list of unverified browser checks |
| `docs/decisions/ADR-014-layout-pass.md` | Layout/spacing/responsive decision, alternatives, consequences |

### Prototype artifacts added 2026-12-14 (F03)

| Path | What it is |
|---|---|
| `database/migrations/2026_12_14_0001*`–`0004*` | `contracts`, `allowance_types`, `contract_allowances` (with `source`), `salary_changes` |
| `app/Models/{Contract,AllowanceType,ContractAllowance,SalaryChange}.php` | Labels, status helpers, effective-date `Contract::baseSalaryOn()`, relations; employee/company relations |
| `app/Services/People/ContractService.php` | Overlap check with row locks, range/history integrity, allowance validation/overlap, salary-change approval rules, audit allowlists, effective resolution |
| `app/Policies/{ContractPolicy,AllowanceTypePolicy}.php` | View/manage/approve boundaries; cross-company denied; no delete |
| `app/Http/Controllers/{Organization/ContractController,Organization/SalaryChangeController,AllowanceTypeController}.php` | Contract, salary-change and allowance-type endpoints |
| `app/Http/Requests/{StoreContractRequest,UpdateContractRequest,StoreContractAllowanceRequest,StoreSalaryChangeRequest}.php` | Server validation + Persian messages |
| `resources/views/contracts/{form,show}.blade.php`, `resources/views/settings/allowance-types.blade.php` | Persian RTL screens; inline add/edit editors share `window.inlineEditor` |
| `resources/views/employees/show.blade.php` | Contracts section replaces placeholder |
| `database/factories/{Contract,AllowanceType,ContractAllowance,SalaryChange}Factory.php` | Test/synthetic data factories |
| `tests/Feature/ContractTest.php` | 19 F03 feature tests |
| `database/seeders/{RolesAndPermissionsSeeder,DemoDataSeeder}.php` | New permissions/roles; six synthetic contracts, two synthetic allowance types (`SYN-HOUSING`, `SYN-HARDSHIP`), allowance values, one salary change; idempotent |
| `docs/decisions/ADR-015-contracts-and-effective-dated-pay.md` | F03 decisions, alternatives, prototype defaults, trade-offs |

### Prototype artifacts added 2026-12-14 (P2-02b identity hardening)

| Path | What it is |
|---|---|
| `app/Support/NationalIdHashKey.php`, `config/privacy.php` | Dedicated HMAC key resolver; fails closed outside `local`/`testing`; export/blank handling tested |
| `app/Http/Controllers/Auth/ForgotPasswordController.php`, `ResetPasswordController.php`, `app/Notifications/ResetPasswordNotification.php` | Generic throttled reset request, single-use broker reset with session revocation and audit, Persian notification |
| `app/Http/Requests/Auth/{ForgotPasswordRequest,ResetPasswordRequest}.php` | Email/token/password validation with Persian messages |
| `app/Policies/UserPolicy.php`, `app/Http/Controllers/Settings/UserController.php` | Owner-only user list/create/deactivate/activate; same-company, non-self, active-state and last-owner safeguards |
| `resources/views/auth/{forgot-password,reset-password}.blade.php`, `resources/views/settings/users/{index,create}.blade.php` | Persian RTL auth and user-administration screens using the existing design system |
| `app/Http/Requests/Auth/LoginRequest.php`, `app/Models/User.php`, `resources/views/layouts/app.blade.php`, `resources/views/partials/audit-map.php` | Lowercase/trimmed login email, `ROLE_LABELS`/`roleLabel()`, password-reset notification hook, users nav for owners, Persian audit labels/fields |
| `database/seeders/RolesAndPermissionsSeeder.php` | `users.view`/`users.manage` for `owner`; `audit.view` for `accountant` |
| `tests/Feature/{UserManagementTest,PasswordResetTest,ReadOnlyAccessTest,NationalIdHashKeyTest}.php`, updated `AuthenticationTest.php`/`DashboardAndAuditTest.php` | P2-02b coverage: 26 new tests across admin, reset, read-only audit, key resolution, login normalization/suspension |
| `phpunit.xml`, `.env.example` | Deterministic test `APP_KEY`/`NATIONAL_ID_HASH_KEY`; documented production key requirement |
| `docs/decisions/ADR-016-identity-and-organization-hardening.md`, `docs/validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md` | Decisions/trade-offs and honest MySQL 8.4 blocked / MariaDB non-parity evidence |

### Prototype artifacts added 2026-12-14 (attendance slice, P2-04)

| Path | What it is |
|---|---|
| `database/migrations/2026_12_14_000500_create_time_tables.php` | `pay_periods`, `attendance_import_batches`, `attendance_punches`, `attendance_days`; unique period per company/Jalali month, file-hash, punch identity and day aggregates |
| `app/Models/{PayPeriod,AttendanceImportBatch,AttendancePunch,AttendanceDay}.php` | Tenant-scoped models, relations, status helpers, Jalali period label |
| `app/Support/Jalali.php` | `monthBounds()` (Verta-derived Gregorian bounds/month length), `parseDate()` (strict Jalali), Persian/Latin digit helpers, timezone-aware display helpers (extended in this slice) |
| `app/Services/Time/AttendanceImportService.php` | Strict CSV parse/validation, duplicate file and punch checks, pending queue, local-time→UTC conversion, day rebuild, audited import/resolve |
| `app/Services/Time/AttendancePreflight.php` | Read-only attendance-completeness preflight with blocking/warning issues and counts |
| `app/Http/Controllers/Attendance/{PeriodController,AttendanceImportController,AttendancePunchController}.php` | Period list/create/show/template, import, pending resolution |
| `app/Http/Requests/{StorePayPeriodRequest,ImportAttendanceRequest,ResolveAttendancePunchRequest}.php` | Persian validation for period/import/resolve |
| `app/Policies/{PayPeriodPolicy,AttendanceImportBatchPolicy,AttendancePunchPolicy}.php` | View/manage boundaries, company equality, no delete |
| `resources/views/attendance/{index,show}.blade.php` | Persian RTL period list/create, preflight panel, import form, correction queue, batch list, daily table |
| `database/factories/{PayPeriod,AttendanceImportBatch,AttendancePunch,AttendanceDay}Factory.php` | Test/synthetic data factories |
| `tests/Feature/AttendanceTest.php` | 13 feature tests / 108 assertions for F04/F05/F06/F07 partial and preflight |
| `database/seeders/{RolesAndPermissionsSeeder,DemoDataSeeder}.php` | `attendance.view`/`attendance.manage`; synthetic 1405/08 period, 40 days, 80 punches via the real import service; idempotent |
| `docs/decisions/ADR-017-attendance-import-periods-and-preflight.md` | Attendance decisions, alternatives, limitations, evidence |
| `docs/validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md` | Test/MariaDB non-parity/browser evidence and explicit non-claims |

### Prototype artifacts added 2026-12-14 (attendance administration, P2-04a)

| Path | What it is |
|---|---|
| `database/migrations/2026_12_14_000600_create_attendance_administration_tables.php` | Batch `voided_at`/`voided_by`/`void_reason` + period/voided index; append-only `attendance_day_corrections`; `attendance_days.attendance_day_correction_id` |
| `app/Models/AttendanceDayCorrection.php` | Append-only correction model with company scope, employee/work-date/UTC instants, reason and corrector |
| `app/Policies/AttendanceDayPolicy.php` | `correct` ability: `attendance.manage` + same company |
| `app/Http/Requests/{ReopenPayPeriodRequest,VoidAttendanceBatchRequest,CorrectAttendanceDayRequest}.php` | Persian validation: 5–200 character reasons, 24-hour times, inequality of in/out |
| `app/Http/Controllers/Attendance/{PeriodController,ImportController,DayController}.php` | Close/reopen actions, batch void action, day correction action, 50-row day pagination |
| `app/Services/Time/AttendanceImportService.php` | Overnight out-date conversion, void-aware rebuild, `voidBatch()`, `correctDay()`, correction-preserving `rebuildDay()`, refusal to resolve punches in voided batches |
| `app/Services/Time/AttendancePreflight.php` | Ignores voided batches/punches; exposes `voided_batches` count |
| `resources/views/attendance/show.blade.php` | Management card, close/reopen forms, batch void disclosures/reasons, correction forms/badges, pagination and overnight marker |
| `resources/views/errors/429.blade.php` | Persian RTL rate-limit page |
| `app/Providers/AppServiceProvider.php` | `AttendanceDayPolicy` registration; named per-user limiters `attendance-import` (10/min), `attendance-resolve` (30/min), `attendance-admin` (20/min) |
| `tests/Feature/AttendanceAdministrationTest.php` | 17 feature tests / 176 assertions for close/reopen, void, correction, overnight, pagination, throttling and tenancy |
| `docs/decisions/ADR-018-attendance-administration.md`, `docs/validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md` | Decisions/trade-offs and SQLite/MariaDB non-parity/browser evidence |

### Extension points added 2026-12-15 (W0-L0-01)

| Path | What it is |
|---|---|
| `routes/modules/attendance.php` | Attendance routes moved verbatim (URIs, names, middleware) out of the shared route file |
| `routes/web.php` | Loads `routes/modules/*.php` inside the existing `auth` + `active` group; feature branches no longer edit this file |
| `app/Providers/AppServiceProvider.php` | Nine explicit `Gate::policy` registrations removed; policy discovery verified by convention; three attendance rate limiters kept |
| `resources/views/partials/audit-map.php` | Merge loader for view-only Persian audit maps |
| `resources/views/partials/audit-map/{base,auth,users,organization,people,contracts,attendance}.php` | Existing labels moved without key/value changes; new features add their own domain file |
| `tests/Feature/ExtensionPointsTest.php` | Proves route module loading, audit-map merge, no invented keys, and policy discovery with an empty explicit policy map |

### Prototype artifacts added 2026-12-15 (W1-PEOPLE-01, F01/F02)

| Path | What it is |
|---|---|
| `app/Support/{Digits,NationalId,Sheba}.php` | Persian/Arabic digit normalization, 10-digit national-ID structural checksum/normalization, Sheba normalization + mod-97 `isValid()` |
| `app/Http/Controllers/Auth/OnboardingController.php`, `app/Http/Requests/Auth/OnboardingRequest.php`, `routes/modules/onboarding.php`, `resources/views/onboarding.blade.php` | Guest company onboarding (company + default `HQ` branch + owner in one transaction, audit `company.onboarded`, Persian validation) |
| `database/migrations/2026_12_15_0008*.php` | `000800` employee bank/Sheba encrypted columns + blind indexes; `000810` `dependents`; `000820` `documents`; `000830` unique insurance number per company; `000840` unique company registration number |
| `app/Http/Controllers/Organization/{DependentController,DocumentController}.php`, `app/Http/Requests/{StoreDependentRequest,UpdateDependentRequest,StoreDocumentRequest}.php`, `app/Models/{Dependent,Document}.php`, `app/Policies/{DependentPolicy,DocumentPolicy}.php`, `routes/modules/people.php` | Tenant-scoped dependents (optional encrypted national ID) and private document upload/download (content-detected MIME, ≤5 MB, authorized download) |
| `resources/views/employees/partials/{dependents,documents}.blade.php` | Persian RTL employee-file sections for dependents and documents |
| `app/Http/Controllers/Organization/OrganizationController.php`, `app/Http/Controllers/Organization/EmployeeController.php`, `app/Http/Requests/{StoreEmployeeRequest,UpdateEmployeeRequest}.php`, `app/Models/Employee.php` | Employee bank/Sheba accessors + hashers, checksum/insurance/Sheba validation, guarded organization deletes, allowlisted audit payloads |
| `tests/Feature/{CompanyOnboardingTest,OrganizationDeletionTest,EmployeeValidationTest,EmployeeBankTest,DependentTest,DocumentTest,SupportValidationTest}.php` | 48 F01/F02 feature/unit tests / 344 assertions |
| `docs/decisions/ADR-019-onboarding-employee-file-and-private-documents.md` | F01/F02 decisions, alternatives, limits, evidence |

### Performance fixture added 2026-12-15 (W0-A-01)

| Path | What it is |
|---|---|
| `database/seeders/PerformanceSeeder.php` | Guarded (`local`/`testing` only) idempotent synthetic 250-employee fixture: company `national_id = 99999999999`, 3 branches, 6 departments, 12 positions, 250 employees (`PERF-0001`…`PERF-0250`), 250 contracts, 250 salary changes, 2 synthetic allowance types, 500 contract allowances, open period 1405/09, 2 import batches, 15,000 punches and 7,500 complete days. Bulk attendance writes (including the import service's `source_hash` formula and `attendance.imported` audit rows) instead of calling the import path; not referenced by `DatabaseSeeder`. |

### Phase 0 artifacts (unchanged)

| Path | What it is |
|---|---|
| `artisan`, `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/` | Laravel 13.46.0 skeleton |
| `resources/views/layouts/app.blade.php` | Base layout: `lang="fa"`, `dir="rtl"`, skip link, landmarks, local assets |
| `resources/views/errors/403,404,419,500,503.blade.php` | Persian RTL error shells without technical details |
| `public/vendor/bootstrap/` | Bootstrap RTL 5.3.9 CSS/JS + MIT license |
| `public/fonts/vazirmatn/` | Vazirmatn 33.003 variable font + OFL/AUTHORS/SOURCE (moved from `public/vendor/vazirmatn/`) |
| `public/vendor/alpinejs/` | Alpine.js 3.17.6 + license |
| `public/vendor/chart.js/` | Chart.js 4.6.3 + license (vendored; not loaded globally) |
| `public/css/app.css` | Design tokens, focus-visible, reduced-motion, print, responsive rules |
| `scripts/verify` | Local test + Pint + audit + asset-presence check |
| `docs/handoff/PHASE0_COMPLETION.md` | Filled Phase 0 evidence record (parity gaps explicit) |

## 5. Repository contents

| Path | Purpose |
|---|---|
| `AGENTS.md` | Repository operating rules |
| `FINAL_REPORT_FA.md` | Authoritative product research/spec |
| `OPENCODE_MASTER_PROMPT_HRM.md` | Engineering workflow |
| `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` | Skills, MCP, tools, installation, verification, handoff |
| `ENVIRONMENT_SETUP_REPORT.md` | Concise environment/session record |
| `README.md` | Repository index/status |
| `PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md` | Initialization and execution plan |
| `docs/PROJECT_OVERVIEW.md` | Product summary |
| `docs/REQUIREMENTS.md` | F01–F24, NFRs, roles, open questions |
| `docs/ARCHITECTURE.md` | Modular monolith, rules engine, lifecycle |
| `docs/TECH_STACK.md` | Verified versions and environment |
| `docs/UI_UX_GUIDELINES.md` | RTL, accessibility, print |
| `docs/SECURITY.md` | Threat model and controls |
| `docs/database/DATABASE_SCHEMA.md` | 37-domain-table design model + implemented prototype status (identity, contracts, attendance/import previews, leave, calendar, rule packs) |
| `docs/api/API_REFERENCE.md` | Internal contracts including prototype attendance services; no public API |
| `docs/testing/TEST_STRATEGY.md` | Pyramid, golden cases, evidence |
| `docs/testing/LAYOUT_VERIFICATION.md` | Layout evidence: static checks plus the 2026-12-14 browser pass (overflow, drawer, `:target`, print, zoom) |
| `docs/testing/BROWSER_SMOKE.md` | Verification record for the committed Chromium CDP smoke harness (`scripts/qa/smoke.mjs`) |
| `docs/plans/ROADMAP.md` | Phases and gate dependencies |
| `docs/plans/IMPLEMENTATION_PLAN.md` | Concrete Phase 0/1/2 tasks |
| `docs/validation/` | G1–G6 assets, owner decision, P2-02b/P2-04/P2-04a database and browser evidence (MySQL 8.4 blocked) |
| `docs/decisions/ADR-001…018` | Architecture, stack, security, environment, scope, no-API, Phase 0 local scaffold, prototype slice, typography, layout, contracts/allowances, identity hardening, attendance, attendance administration |
| `docs/handoff/PHASE0_COMPLETION.md` | Phase 0 evidence and gaps |
| `docs/SKILLS_REPORT.md` | Skill discovery/installation report |
| `docs/skills/SKILLS_MANIFEST.tsv` | 30-skill integrity manifest |
| `CHANGELOG.md` | Change history |

## 6. Skills installed

30 skills are installed under `/root/.agents/skills`: 26 from `sickn33/agentic-awesome-skills` at commit `a947cc0`, plus `animate` (`emilkowalski/skills@8191efe`), `design-taste-frontend` (`Leonxlnx/taste-skill@952435f`), `find-skills` (`vercel-labs/skills@d6a9216`), and `impeccable` (`pbakaus/impeccable@d1820ca`). They were restored in this container and verified against `docs/skills/SKILLS_MANIFEST.tsv` (`verified=30 mismatched=0 missing=0`). OpenCode advertises all 30 in this session. Details: [`../../AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`](../../AI_HANDOFF_AND_ENVIRONMENT_SETUP.md), [`../SKILLS_REPORT.md`](../SKILLS_REPORT.md).

## 7. Environment

| Item | State |
|---|---|
| Agent OS | Alpine Linux 3.25.0 (musl), kernel 7.3.7-1-virt, x86_64 |
| Host type | **VMware VM** (DMI: `VMware Virtual Platform`), BIOS; not Docker/LXC |
| Boot mode | Root is mounted from `/dev/sda1` (ext4); the Alpine ISO is still attached as `/dev/sr0`. A full reboot rehearsal is outstanding |
| Boot disk | `/dev/sda` = 7.0 GiB virtual disk; `/dev/sda1` 6.8 GiB ext4 mounted at `/` |
| OpenCode | 2.5.1 |
| PHP | **8.4.28** (CLI; required extensions present, Zend OPcache loaded) |
| Composer | **2.11.4** (PHAR under PHP 8.4; not Alpine's php85 package) |
| Laravel | **13.46.0** |
| MySQL | ⚠️ **MariaDB 11.8.10 is installed and running** on `127.0.0.1:3306` (owner-directed substitution). MySQL 8.4 itself is **not installed**; not parity |
| Apache | ✅ Local `apache2 2.4.72` + `php84-apache2` (mod_php) on ports 80 and 8080; PHP-FPM/TLS not provisioned |
| Node / npm | ✅ **26.15.0 / 12.2.3** (installed in the guest; still no Vite/npm runtime in the app itself) |
| Git | 2.56.1; repository on `main` |
| Python / jq | ✅ **3.14.11 / jq 1.8.1** (available for skill helpers) |
| Chromium / Playwright | ✅ **Chromium 159.0.8154.58** at `/usr/bin/chromium`; committed smoke harness `scripts/qa/smoke.mjs` uses Node built-ins only (no Playwright/npm dependency); `playwright-core` 1.57.0 remains only in the temporary `/tmp/opencode/browser` harness |
| Disk / RAM / CPU | **`/dev/sda1` 6.8 GiB ext4, ~3.0 GiB free**; 2.9 GB RAM, no swap / 2 vCPU |
| Git repository | **Yes** — baseline `81cc41c`, scaffold `6e9980a`, layout/F03 `324c252`, P2-02b `86ccdfe`, P2-02b docs `b41b070`, P2-04 `5d01f27`, P2-04 docs `e8f9d1e`, P2-04a `c0230ef`, W0-E-04 merge `7d0a04e`, ignore hygiene `a35f1ea`, W0-E-03 merge `1b9cc67`; pre-existing untracked `.opencode/` and `install-*.sh` are not part of the project |
| MCP servers | None configured; none required |
| Skills | 30 restored under `/root/.agents/skills`; manifest check recorded |

The Alpine VM is the **owner-directed local runtime**, not production parity. The root filesystem is now the persistent `/dev/sda1` (it was tmpfs in earlier sessions), and `apache2` + `mariadb` are in the default runlevel so they start at boot. A full reboot rehearsal is still outstanding (N4a). See [`../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md`](../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md), ADR-007, ADR-010, and ADR-011.

## 8. Tests and verification executed

| Check | Result |
|---|---|
| `php artisan test` | **Passed: 218 tests, 1,581 assertions** (2026-12-15 working tree; 19 F03 + 26 P2-02b + 13 P2-04 + 17 P2-04a + 4 W0-L0-01 + 12 W1-RULES-01 + 14 W1-HOLIDAY-01 + 13 W1-LEAVE-01 + 15 W1-IMPORT-01 + 48 W1-PEOPLE-01 + 6 uncommitted dashboard-progress; default in-memory SQLite) |
| `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test` | **Passed: 164 tests, 1,174 assertions** on a separate MariaDB 11.8.10 database after `migrate:fresh --seed --force` (2026-12-15, as of W1-IMPORT-01; single-writer lock held and removed; 19 migrations / 36 tables); **non-parity, not MySQL 8.4**; W1-PEOPLE-01's 48 tests / 5 migrations were **not rerun** on MariaDB |
| W0-L0-01 extension points | **Passed 2026-12-15** — 54 routes before/after with identical names; audit map 31 actions / 13 entities / 48 fields / sensitive list unchanged; `route:cache` + `route:clear` succeed; Gate explicit policy map empty and all nine policies resolve by convention; Pint passed |
| `vendor/bin/pint` | Passed |
| `sh scripts/verify` | **Partial on 2026-12-15 working tree:** assets, typography, G1 templates, dev-service syntax, PHPUnit (218 tests / 1,581 assertions) and Pint passed; exited 1 at `composer audit` (27 advisories affecting 6 Symfony packages, published 2026-12-16; E23) |
| `sh scripts/verify` (previous, W1-IMPORT-01 / `9051e6b`) | **Passed: all local checks** (164 tests, Pint, dependency audit, assets, typography, G1 templates, dev-service syntax) |
| W1-RULES-01 tests | **12 tests / 27 assertions** in `tests/Feature/RulePackTest.php`; resolver company-over-global, overlap/missing/synthetic guards, checksum; full suite 122/723 at merge |
| W1-HOLIDAY-01 tests | **14 tests / 50 assertions** in `tests/Feature/HolidayTest.php`; working-day count excludes Friday/holiday, non-working holiday no-op, range guards, Jalali input, duplicate block, tenant isolation, 403, Persian weekday message, audit snapshots |
| W1-LEAVE-01 tests | **13 tests / 226 assertions** in `tests/Feature/LeaveTest.php`; leave type defaults, entry working-day calculation, overlap block per employee, adjacent/other-employee/cancelled-rejected non-blocking, edit/approve/reject/cancel rules, permissions/tenant scope, inline throttle, RTL views and Jalali digits, empty states, redacted audit |
| W1-IMPORT-01 tests | **15 tests / 175 assertions** in `tests/Feature/AttendancePreviewTest.php`; own-company `open` periods, CSV size/row/header validation and alias mapping, ≤50 sample rows, row errors/duplicate signatures with line numbers, private `local` storage, 24h expiry 410 Persian message, transactional commit reuse/cleanup, permissions (accountant view-only), tenant 404 and `attendance.import_previewed` audit; RED 13 failures/errors then duplicate-row RED `Failed asserting that 0 is identical to 2.` MariaDB 11.8.10 full suite **164/1,174**; Chromium CDP smoke `/attendance/import` 5/5 assertions, run `20261215T070816Z-125944` (form page only) |
| W1-PEOPLE-01 tests | **48 tests / 344 assertions** across `CompanyOnboardingTest` (5), `OrganizationDeletionTest` (7), `EmployeeValidationTest` (9), `EmployeeBankTest` (5), `DependentTest` (10), `DocumentTest` (10), `SupportValidationTest` (2); RED-first for onboarding/restricted deletes then targeted GREEN **12 tests / 123 assertions**; fresh SQLite schema **38 tables / 24 migrations**; latest full working-tree suite **218 tests / 1,581 assertions** (includes 6 uncommitted dashboard-progress tests; earlier run 216/1,536); Pint passed; `sh scripts/verify` passed tests/Pint/local checks but failed at `composer audit` (E23); **not rerun on MariaDB** for these 5 migrations |
| W0-A-01 performance fixture | **Passed 2026-12-15** on MariaDB 11.8.10 `kabin_payroll`: `php artisan db:seed --class=PerformanceSeeder --force` twice — 10.21 s and 19.04 s; all 12 table counts identical via `diff`; 30 days/employee, 2 punches/day, 15,000 distinct `source_hash`, 250 distinct national-ID hashes. `APP_ENV=staging` guard exited 1 with zero rows written. `migrate:fresh` was not run (demo data in use). Merged `f9c7530`; **not a throughput benchmark and not MySQL 8.4** |
| W0-E-04 CDP smoke harness | **Passed 2026-12-15** — `node --check scripts/qa/smoke.mjs`; healthy demo `/dashboard` and `/employees` exit 0 (4/4 assertions, screenshot + `summary.json`); console-error, uncaught-exception, missing-text, HTTP 404, wrong-password, unauthenticated-redirect and held-lock cases exit 1; `--help` exit 0; lock released; no live Chromium after reaping. Post-merge on `main` (`7d0a04e` + `a35f1ea`): `/dashboard` smoke exit 0 (4/4, 5.69 s) and `sh scripts/verify` passed (136 tests / 773 assertions, Pint, audit clean). No PHPUnit tests added (command-level harness). See `docs/testing/BROWSER_SMOKE.md` |
| W0-E-03 performance baseline | **Measured 2026-12-15** on MariaDB 11.8.10 `kabin_payroll` via throwaway in-process PHPUnit HTTP-kernel probes (n = 5 per read endpoint, two runs A/B): Run B medians `/employees` 5 queries / 114.2 ms, `/employees?q=آزمون` 5 / 112.9 ms, `/attendance` 2 / 54.7 ms, `/attendance/periods/8` 18 / 573.5 ms (Run A max 1,032.8 ms), `/audit-logs` 3 / 100.5 ms; real `AttendanceImportService` 250-row import 6,047.5 ms / 1,261 queries and 5,000-row import 118,131.4 ms / 25,016 queries (68.5 MB process peak). **No code change / no optimization**; draft D-10 budgets unconfirmed; **not MySQL 8.4**. See `docs/testing/PERFORMANCE_BASELINE.md` |
| F03 MariaDB migrations/seeding | Four migrations applied on MariaDB 11.8.10; `RolesAndPermissionsSeeder` + `DemoDataSeeder` run, `DemoDataSeeder` run twice with no duplicate rows |
| P2-02b roles seeding | `RolesAndPermissionsSeeder` re-run on MariaDB 11.8.10 after adding `users.view`/`users.manage` and accountant `audit.view`; owner/accountant access verified in browser |
| Attendance MariaDB migration/seeding | Time migration applied on MariaDB 11.8.10; local `kabin_payroll` seeded with 1 synthetic 1405/08 period, 40 days, 80 punches and 1 batch; `work_date` 2026-10-23 / `punch_at` 04:30 UTC / 08:00 Asia/Tehran verified |
| P2-04a MariaDB migration | `2026_12_14_000600_create_attendance_administration_tables` applied on the local `kabin_payroll` and on the separate `kabin_payroll_test`; MariaDB test DB has **29 base tables**; `voided_at`/`voided_by`/`void_reason`, the period/voided index, `attendance_day_corrections` and its indexes, and `attendance_days.attendance_day_correction_id` FK observed |
| P2-04a feature tests | **17 tests / 176 assertions** in `tests/Feature/AttendanceAdministrationTest.php`; existing `AttendanceTest.php` (13/108) stayed green |
| F03 browser pass (Chromium 158) | **Passed 2026-12-14** — owner/HR/accountant role visibility on contract screens; inline add/edit panels focus and `Escape`; 0 horizontal overflow on five F03 pages at 390/768/1024/1440 px; 0 console errors; screenshots inspected |
| P2-02b browser pass (Chromium 158) | **Passed 2026-12-14** — forgot/reset pages, owner user list/create, accountant audit; labels, role options, password hint, deactivate confirm dialog (dismissed, HR stayed active), read-only audit with no write forms/admin links; 0 horizontal overflow at 390/768/1024/1440 px; 0 console errors; screenshots inspected |
| Attendance browser pass (Chromium 158) | **Passed 2026-12-14** — HR index/show and accountant read-only show; preflight/import/pending/batches/daily table present for HR; no import/resolve/create form for accountant; 0 horizontal overflow at 390/768/1024/1440 px; 0 console errors; screenshots inspected |
| P2-04a browser pass (Chromium 158) | **Passed 2026-12-14** — HR open/closed/reopened states and accountant read-only state; close and reopen performed through rendered forms; management card, void disclosure, 40 day-correction disclosures and 40-day table with the day pagination component; close/reopen controls hidden when not allowed; 0 horizontal overflow at 390/768/1024/1440 px; 0 console errors; screenshots inspected |
| `composer audit` | **Failed on 2026-12-15 run:** 27 advisories affecting 6 Symfony packages (`error-handler`, `http-foundation`, `http-kernel`, `mailer`, `mime`, `routing`; published 2026-12-16T08:12Z, including high CVE-2026-149628); `composer.lock` unchanged; tracked as E23. Earlier runs reported no advisories |
| Font asset integrity | Official `v33.003` SHA-256 match; `wOF2`; 111,152 bytes; `wght` 100–900 / 9 instances; 1,333 glyphs |
| Typography delivery over HTTP | WOFF2 `200 font/woff2`; `OFL.txt` `200 text/plain`; one `@font-face`; no remote font URL |
| Typography local checks | `scripts/verify` typography section passed; RtlShellTest asserts the local preload |
| Font rendering | Pango rasterisation with Fontconfig restricted to the project font directory (headings, Persian body, Rial amounts, Latin code) |
| Browser visual/console/font-fallback check | **Passed 2026-12-14** — Chromium 158 headless, 0 console errors, 7 pages |
| Layout rendered-DOM checks (10 pages) | **Passed** — 0 structural errors, 0 duplicate ids, 0 nameless buttons, 0 unlabelled visible inputs, 0 unresolved classes, 0 non-dynamic inline styles |
| Layout CSS checks | **Passed** — 470/470 braces, 0 unresolved tokens, 0 `100vw`, 0 physical `left/right` properties; 9 breakpoints + motion + print |
| Layout in-page anchors | **Passed** — 11 `#fragment` targets on `/organization`, 0 missing |
| Audit change-detail row | **Passed** — now rendered in a real browser from seeded data (1 editor row, 2 JSON blocks, close link resolves) |
| Layout browser pass (screenshots, `scrollWidth` gate, drawer, `:target`, print, 200 % zoom) | **Passed 2026-12-14** — 0 overflow at 390/768/1024/1440/720 px; drawer focus/Escape/overlay/`inert` pass; editor rows full-width; print hides chrome. Two CSS specificity defects found and fixed. See [`../testing/LAYOUT_VERIFICATION.md`](../testing/LAYOUT_VERIFICATION.md) §6 |
| `php artisan migrate:fresh --seed --force` | Passed on **MariaDB 11.8.10**; 15 migrations (3 framework + 12 application/package) + RBAC tables seeded |
| HTTP login smoke (Apache + mod_php) | `POST /login` 302 → `/dashboard`; session cookie issued |
| HTTP pages after login | `/dashboard`, `/employees`, `/organization`, `/audit-logs`, `/settings/company`, `/employees/create`, `/employees/1` all **HTTP 200** |
| Guest protection | `/dashboard` → 302 `/login` |
| MySQL 8.4 migrations/tests | **Not run — blocked** (not provisioned; MariaDB 11.8.10 is non-parity). P2-02b acceptance item remains open |
| Real email delivery of reset link | **Not run** (no mail transport configured locally; notification content/link tested with array mailer) |
| Browser keyboard/screen-reader/contrast pass | **Not run** (layout/F03/auth-user-admin browser smoke only; tab-order, screen-reader text, measured contrast remain open) |
| 320px / 200% zoom check | **Partial** — 200 % zoom checked 2026-12-14; 320 px width not specifically measured (390 px minimum passed) |
| Queue worker / scheduler / backup-restore | **Not run** |

No payroll feature is claimed working. SQLite/MariaDB results are not MySQL 8.4 evidence, and MariaDB is not a supported production target for this product.

## 9. Decisions recorded

| ADR | Decision |
|---|---|
| ADR-001 | Modular monolith and boundaries |
| ADR-002 | Stack and verified versions |
| ADR-003 | Database refinements |
| ADR-004 | Effective-dated rules and immutable calculation |
| ADR-005 | Blade + Bootstrap RTL, no SPA/build |
| ADR-006 | Security/tenancy/encryption/audit baseline |
| ADR-007 | Environment and tooling |
| ADR-008 | Validation gates and prototype boundary |
| ADR-009 | No public API in MVP |
| ADR-010 | Phase 0 local scaffold environment and deferred parity (partly superseded) |
| ADR-011 | Owner-directed Alpine host and MariaDB 11.8 substitution |
| ADR-012 | Non-production organization/employee prototype slice (auth, tenancy, RBAC, encryption, audit, demo data) |
| ADR-013 | Vazirmatn typography foundation: one local variable font, tokenised scale, Bootstrap alignment, numeric rules |
| ADR-014 | Layout pass: shell alignment contract, drawer semantics, full-width `:target` editors, add panels, named spacing modifiers, breakpoint contract |
| ADR-015 | Contracts, allowance types/values and effective-dated salary changes (F03): overlap/approval defaults, immutability, audit, synthetic demo data |
| ADR-016 | Identity and organization hardening (P2-02b): owner user administration, password reset, read-only accountant audit, fail-closed dedicated national-ID key; MySQL 8.4 run blocked |
| ADR-017 | Attendance CSV import, Jalali periods, pending-punch correction queue, derived days and attendance-completeness preflight (P2-04; F04–F07 partial) |
| ADR-018 | Attendance administration: audited period close/reopen, no-delete batch void, append-only accepted-day correction, overnight shifts, day pagination and per-user write throttling (P2-04a; F04–F07 partial) |
| ADR-019 | Onboarding, employee-file completion (checksum/insurance/Sheba, encrypted bank details, dependents) and private authorized documents (F01/F02 partial) |

## 10. Known gaps and risks (summary)

- **MySQL 8.4 is not installed.** The owner-directed runtime uses MariaDB 11.8.10; PHP-FPM and TLS are not configured. Local Apache/MariaDB runs do not close MySQL parity, and **P2-02b's MySQL 8.4 acceptance item remains blocked/not met**.
- Root is now the persistent `/dev/sda1` (6.8 GiB ext4, ~3.0 GiB free after packages/data); a **full reboot rehearsal and off-host backup** remain outstanding.
- Tests run on in-memory SQLite by default and additionally passed on a separate MariaDB 11.8.10 test database through W1-IMPORT-01 (164/1,174); W1-PEOPLE-01's 48 tests / 5 migrations were not rerun on MariaDB; neither is MySQL 8.4 evidence.
- **F01/F02 prototype gaps (W1-PEOPLE-01):** bank/Sheba, dependents, and private documents are implemented as prototype; the national-ID check is a structural 10-digit format/check-digit algorithm (not identity or legal verification), and the formal insurance check-digit rule remains unresolved (`R-1405-017`) — insurance numbers are validated as 8 Latin digits and unique per company only. Organization branch/department/position delete restrictions are application-level because the FKs are `nullOnDelete`; no company delete route exists. There is no document deletion route, no dependents-per-employee cap, and no virus scanning. Onboarding creates a single company/owner with no email verification or invitation flow. These slices were not rerun on MariaDB or MySQL 8.4. `composer audit` is currently red from newly published upstream Symfony advisories (E23). See ADR-019.
- **Other prototype gaps:** Jalali dates are displayed but forms accept Gregorian ISO dates; no session listing; auth routes and attendance write routes are throttled, but other application write routes (except dependents/documents) are not.
- **Identity hardening gaps (P2-02b):** no user edit, role change, delete, or admin-initiated password reset; real email delivery of reset links is unverified (array mailer in tests only); no time-boxed support access. Local/testing may still fall back to `APP_KEY` for the national-ID hash key; production/staging fail closed without `NATIONAL_ID_HASH_KEY`. See ADR-016.
- **F03 prototype gaps:** overlap checking is service-level (transaction locks the employee and contract rows; no database exclusion constraint, and no MySQL 8.4 concurrency test); backdated salary corrections are rejected pending a dedicated correction workflow; allowance `formula` types are rejected; no payslips/payroll runs exist, so “historical payslips do not change” is not yet end-to-end testable; approval is owner-only (segregation of duties L14 unresolved); no legal allowance type/amount is seeded. See ADR-015.
- **Attendance prototype gaps (P2-04a/W1-IMPORT-01):** batch void is not restore/supersede, and re-uploading the exact voided file bytes or an identical punch is still refused; preflight blocks only on the latest active batch's rejected rows (P12); no bulk resolution, individual-punch correction, correction reversal or export; only first-in/last-out are correctable; a corrected day can remain with `punch_count = 0` after its source batch is voided; no maximum shift length, break, overtime or night-pay rule is inferred; overnight shifts are accepted for any `check_out < check_in`; CSV mapping/preview/commit exists (W1-IMPORT-01) on private local storage, but XLSX/Excel is not supported and there is no scheduled purge of expired preview rows/files (expiry is enforced on show/commit; raw CSV remains on disk up to 24 h or until cleanup); no formula-injection preview/export surface yet (previews do not evaluate formulas); preflight is attendance-completeness only and has no payroll run/lock to gate; throttling is per user with no monitoring/alerting. See ADR-018 and [`../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md).
- **Leave gaps (W1-LEAVE-01):** leave entries are records only — they do not mutate attendance punches or flow into payroll totals; no balances/entitlements/accrual or carry-over rules exist, and `paid_status` (`paid`/`unpaid`/`unspecified`) is company configuration, not a legal rule; overlap is checked per employee only (no company-wide staffing cap, no multi-level approval); there is no leave-type deactivate/delete UI; the company calendar is not effective-dated, so editing a pending entry after a calendar change can recompute different working days; D-04/D-05 defaults remain pending owner/accountant confirmation. See `spliter/notes/W1-LEAVE-01.md`.
- **Calendar/rule-pack gaps (W1):** the company calendar (`holidays`, `workweek_days`) is not effective-dated, so payroll replay must snapshot its inputs or use versioned calendars (P19); `WorkingDayCalculator` is used by leave entries but is not yet wired into attendance or payroll totals; rule packs have a resolver but no admin/approval flow and no legal value — only synthetic seeds (P20), with W1-RULES-02 next; XLSX import stays blocked until the owner approves `W1-ENV-01` (`zip`/`gd` absent).
- **Performance fixture limits (W0-A-01):** the 250-employee fixture writes attendance in bulk and has all 30 days `complete` with no holidays/weekends/leave; it is synthetic volume for W0-E-03/W4-QA-04 measurement, not a benchmark of `AttendanceImportService`. `migrate:fresh` was not run on `kabin_payroll`; no MySQL 8.4 run.
- **Authorization gap:** accountant now has read-only audit access; time-boxed support access is still absent, and segregation of duties (L14) is unresolved.
- Browser layout pass is done (2026-12-14), but a formal keyboard tab-order audit, screen-reader announcement check, and measured contrast pass are still not run.
- Fresh-machine rehearsal (N4a) has not been performed.
- License choice is unresolved; `composer.json` has no `license` field (Composer warns).
- No queue worker, scheduler, or backup/restore has been exercised.
- Missing report supporting files: `research/`, `data/*.csv`, `report/FINAL_REPORT_FA.md`.
- 1405 values unverified; housing 30M/9M, insurance 30/33, Mehr bonus pending notification.
- No 1406 figures; must fail closed.
- Portal/bank formats, national-ID validation, official holiday calendar, retention, negative-net policy, segregation of duties unresolved.
- PHP 8.4 active support ends 2026-12-31.
- Single-developer support capacity risk.
- Validation gates G1–G6 remain open; production remains blocked by G1, G2, G4.

Full list: [`KNOWN_ISSUES.md`](KNOWN_ISSUES.md).

## 11. Incomplete work

- **MySQL 8.4** provisioning and verification; PHP-FPM; TLS. MariaDB 11.8, Apache mod_php, and local migrations are done.
- MySQL 8.4 charset/timezone/mode verification (MariaDB values recorded, not equivalent).
- Browser/a11y/print verification (Chromium/Playwright and manual pass).
- Queue worker, scheduler, backup/restore smoke test; off-host backup.
- Fresh-machine handoff rehearsal and final `PHASE0_COMPLETION.md` sign-off.
- Phase 1 consent fields, protocol lock, and 15 interviews; G1.
- Paid pilots (G2), accountant engagement/approval (G3/G4), support drill (G5), pricing (G6).
- Phase 2 prototype continuation: attendance/leave (F04–F05) is **partially done** (attendance import/correction/preflight, CSV mapping/preview/commit; basic leave types/entries and approval flow); rule-pack admin (W1-RULES-02), rule-pack draft (P2-03) and preflight/calculation (P2-05) remain blocked on the UI slice and authoritative rule sources/accountant review.
- P2-02b acceptance: **MySQL 8.4 test run only** (application scope, tests, browser checks, and ADR-016 are done). Explicit owner decision needed to continue prototype work while this acceptance item is blocked.
- P2-04/P2-04a acceptance: application scope (import, correction queue, administration, close/reopen, void, day correction, overnight, pagination, throttling) is done as a prototype, W1-LEAVE-01 adds leave types/entries on the company calendar, and W1-IMPORT-01 adds CSV mapping/preview/commit; **MySQL 8.4 parity, leave-to-attendance/payroll coupling, XLSX preview, scheduled preview cleanup, batch restore/supersede, correction reversal and payroll-lock integration remain open**.
- Payroll features F08–F15 and F17–F18; domain tables beyond the current implemented set; no payroll calculation exists.
- F01/F02 prototype completion: owner review of ADR-019; rerun the W1-PEOPLE-01 migrations and suite on MariaDB 11.8.10/MySQL 8.4 when available; formal national-ID/insurance legal rules (R-1405-017) remain unresolved.
- User edit/role-change/delete/admin password reset, real email delivery verification, and time-boxed support access.
- Browser/a11y verification beyond layout/F03/auth-user-admin smoke (keyboard tab order, screen-reader text, measured contrast).

## 12. Session handoff record (2026-12-13, owner-directed local runtime)

- **Completed:** installed PHP 8.4.28 (with required extensions), Composer 2.11.4 PHAR, and bash 5.3.9; scaffolded Laravel 13.46.0; configured fa/UTC and MySQL-target `.env.example`; vendored Bootstrap RTL/Vazirmatn/Alpine/Chart.js locally; built the RTL shell and Persian error pages; added `scripts/verify`; added 4 shell tests; restored the 30 pinned skills; committed the scaffold as `6e9980a`. Later: installed Apache 2.4.72 + mod_php; then, on the owner's instruction, installed **MariaDB 11.8.10** on `127.0.0.1:3306` (for the running session only — the VM boots from ISO into RAM), created `kabin_payroll`, ran framework migrations (9 tables), switched `.env` to MariaDB, verified Apache → PHP → MariaDB session writes, and added `scripts/dev-services`. Phase 1 prep: execution checklist, G1 tracker/coding templates, synthetic dry run, and kit/consent/rubric v0.2.
- **Unfinished:** MySQL 8.4, PHP-FPM, TLS, persistent storage/backup; browser/a11y pass; queue/scheduler/backup; fresh-machine rehearsal; license decision; all real validation interviews and product work.
- **Status:** local runtime verified; **MySQL 8.4 parity not complete**; all gates open.
- **Skills:** 30 restored under `/root/.agents/skills`; 26 AAS@`a947cc0` plus EMIL `animate`, TASTE `design-taste-frontend`, FIND `find-skills`, IMP `impeccable`; manifest verification recorded in `PHASE0_COMPLETION.md`.
- **MCP servers:** none configured; none required.
- **Dependency/config changes:** PHP 8.4.28 + extensions, Composer 2.11.4, bash 5.3.9, Apache 2.4.72 + mod_php, MariaDB 11.8.10; Node absent; MySQL 8.4/Chromium absent; Laravel 13.46.0 with PHPUnit 12.5.48 and Pint 1.32.3; no Vite/npm.
- **Decisions:** stack target retained; **MariaDB substitution recorded in ADR-011**; MySQL 8.4 parity remains open; no payroll logic or real data.
- **Known issues:** see §10 and [`KNOWN_ISSUES.md`](KNOWN_ISSUES.md).
- **Exact next steps:** review [`../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md`](../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md); approve or reject installing Alpine to the blank `/dev/sda` (with snapshot + off-VM copies first). Until then, run `sh scripts/dev-services start`; verify `sh scripts/verify` + HTTP. For MySQL 8.4 parity, provide a MySQL 8.4 host or approve a persistent VM. See [`NEXT_STEPS.md`](NEXT_STEPS.md).
- **Resources still needed:** original `research/`, `data/*.csv`, `report/FINAL_REPORT_FA.md`; MySQL 8.4 parity host; persistent storage/backup; official rule sources and accountant review. No secrets are stored here.
- **Security:** the root password shared in chat is **not** stored; rotate it. `.env` is `640 root:apache`; MariaDB listens on loopback only.

### 12.1 Session record — non-production organization/employee prototype (2026-12-13)

- **Completed:** installed `spatie/laravel-permission` 8.6.1 and `hekmatinasser/verta` 9.3; added company/branch/department/position/employee/audit migrations and user company scope; added tenant-scoped models; added session login/logout with inactive-user blocking and throttling; added owner/accountant/hr roles and six permissions; added employee, organization and company settings screens plus audit log; seeded a synthetic company with six employees and three demo users; wrote 31 feature tests (116 assertions); refreshed MariaDB with `migrate:fresh --seed`; HTTP-smoked every authenticated page.
- **Demo accounts (synthetic only):** `owner@kabin.test`, `hr@kabin.test`, `accountant@kabin.test`, password `Demo!1405`.
- **Not done:** contracts/allowances, attendance/leave, rule packs, payroll calculation, payslips/insurance/tax outputs, backup/deadlines, bank/dependent/document data, password reset/user admin, browser accessibility pass, MySQL 8.4 run.
- **Status:** prototype only. All gates remain open; no payroll logic and no production claim.
- **Commit:** `f7129f4` (`main`), with this documentation note in a follow-up commit.

### 12.2 Session record — UI system and typography foundation (2026-12-13)

- **Completed (UI):** adopted the «دقتِ آرام» design direction (`PRODUCT.md`, `DESIGN.md`); replaced `public/css/app.css` with a token/component system; split authenticated/guest/auth layouts; rebuilt the sidebar/topbar shell, drawer, stat cards, checklist, tables (stacked mobile), forms, profile, auth split screen, audit and error screens; added `x-icon` and `x-status-badge`; removed the unused status-badge partial.
- **Completed (typography):** moved the official Vazirmatn 33.003 variable WOFF2 to `public/fonts/vazirmatn/` with OFL/AUTHORS/SOURCE; one `@font-face` with `swap`; preload in all layouts; versioned caching; tokenised sizes/weights/leading (no literal `font-size`); Bootstrap variables and components bound to Vazirmatn; tabular figures for money/dates/tables; 12px minimum; removed negative tracking; `scripts/verify` and `RtlShellTest` cover the font.
- **Evidence:** `php artisan test --compact` 31/31, 116 assertions; `vendor/bin/pint --test`; `sh scripts/verify` all checks; `GET` font/CSS/license 200 with correct MIME; Pango raster inspection.
- **Not done:** no browser was available, so screenshots, console font errors, fallback detection and desktop/mobile clipping checks remain open. No payroll/feature code was added; F03 is still not started.
- **Status:** prototype only; typography foundation awaits owner review before further UI/feature work.

### 12.3 Session record — layout, spacing and responsive pass (2026-12-13)

- **Scope:** layout only. No controller, policy, migration, route, model, business rule, or payroll change.
- **Shell:** one alignment contract for `.topbar__inner` / `.app-footer__inner` / `.app-main`; `100dvh` on the app and auth shells; closed drawer has no shadow and no pointer events; drawer open locks body scroll and marks the content frame `inert`; focus moves to the drawer's close button and returns to the menu button; the topbar toggle now carries a static `aria-label` before Alpine loads.
- **Tables:** dead sticky header removed (it stacked against the sticky topbar); ≤1280 px tighter cell padding; `overflow-wrap: anywhere`; tabular numerals; stacked records at ≤760 px with the first cell as the record heading; `td.ltr` / `dd.ltr` replaced by inner `.ltr` spans.
- **Editing:** organization edit forms and audit change details moved out of the cell into full-width `:target` rows with a «بستن» link; three creation forms became collapsed add panels above their tables; `colspan` matches 5/3/3/5 columns.
- **Rhythm:** named modifiers (`.dashboard-section`, `.progress-block--spaced`, `.activity--inset`, `.empty-state--inset/--flush`, `.form-actions--flush`, `.form-aside__note`, `.home-status__actions/--note`, `.env-pill--start`, `.fact-grid--single`, `.profile-grid`) replace inline margins in nine views. One inline style remains: the dynamic progress-bar width.
- **Hierarchy:** dashboard lost a duplicate "add employee" quick link and the stat cards stopped being links; the single primary action lives in the page header.
- **Responsive:** 1399 stats 4→2, 1280 table padding, 1180 dashboard/profile/form →1 column, 1023 drawer, 760 stacked tables, 560 preview stats 2-up, 480 stat padding, 420 preview rail hidden, 360 single-column stats. Logical properties only; no `100vw`.
- **Evidence:** 31 tests / 116 assertions, Pint, `sh scripts/verify`, all ten pages HTTP 200, rendered-DOM and CSS assertions in [`../testing/LAYOUT_VERIFICATION.md`](../testing/LAYOUT_VERIFICATION.md).
- **Browser pass (2026-12-14):** Chromium 158 + `playwright-core` verified 0 horizontal overflow at 390/768/1024/1440 px and at 200 % zoom, drawer open/close/`Escape`/overlay/`inert`/focus, full-width `:target` editor rows (organization + audit), and print. Found and fixed two CSS specificity defects (drawer close button never displayed; hamburger + close button visible at ≥1024 px). See [`../testing/LAYOUT_VERIFICATION.md`](../testing/LAYOUT_VERIFICATION.md) §6.
- **Still open:** formal keyboard tab-order audit, screen-reader announcement text, measured contrast, and production-length Persian values.
- **Status:** layout implemented and browser-verified; **awaiting owner review**. No feature or payroll work was added.

### 12.4 Session record — contracts, allowance values and effective-dated salary changes (F03, 2026-12-14)

- **Scope:** non-production prototype. Four tables (`contracts`, `allowance_types`, `contract_allowances`, `salary_changes`), models, factories, policies, FormRequests, `ContractService`, three controllers, routes, Persian RTL screens, permissions, and synthetic demo data. No payroll calculation, payslip, attendance, leave, rule-pack or statutory feature was added.
- **Contract rules:** `end_date >= start_date`; overlap blocked for every non-cancelled contract of the same employee in the same company (adjacent zero-gap allowed, employee/contract row locks inside the transaction); contract number unique per company; base salary is fixed at creation and never edited by the contract form; shrinking/moving a contract may not exclude recorded salary changes or allowance windows (including open-ended allowances).
- **Allowances:** company-defined `allowance_types` versioned by `(company_id, code, effective_from)`; `fixed`/`percent` only (`formula` rejected); `taxable`/`insurable` are explicit company flags with no legal default; code/calc mode/validity immutable after create. `contract_allowances` requires exactly one value mode, `effective_from`, and a non-empty `source`; same-type windows may not overlap and must sit inside the contract and type windows; open-ended values only when both are open-ended; an existing value's type cannot be changed.
- **Salary changes:** only `contracts.approve` (`owner`) can record; reason, approver, and `approved_at` required; effective date inside the contract and after the latest recorded change; old/new base snapshots and unique effective date per contract; no update/delete routes; `Contract::baseSalaryOn()` resolves by date.
- **Authorization and audit:** new `contracts.view/manage/approve` and `allowances.view/manage`; owner=all, hr=view/manage, accountant=view; record-level company equality in policies. Seven allowlisted audit actions; no employee PII in payloads.
- **Evidence at F03 completion:** 50 tests / 209 assertions (now 89 / 498 after P2-02b and attendance); Pint; `sh scripts/verify`; MariaDB migrations + idempotent seed re-runs; browser pass at 390/768/1024/1440 px with 0 overflow and 0 console errors; role visibility checks. Details and trade-offs: ADR-015.
- **Prototype defaults awaiting owner confirmation:** per-employee overlap (not only active), `owner`-only salary approval, no legal allowance catalogue, forward-only salary changes.
- **Not done:** payroll runs/payslips (payslip immutability not yet testable end-to-end), backdated correction workflow, database-level overlap constraint, legal allowance values; P2-02b hardening was added separately afterwards (see §12.5).
- **Status:** F03 implemented as a prototype; **awaiting owner review**. All gates remain open.

### 12.5 Session record — identity and organization hardening (P2-02b, 2026-12-14)

- **Scope:** non-production prototype. Password reset, owner user administration, read-only accountant audit access, dedicated national-ID hash key, login email normalization, suspended-session blocking. **No new migration** (uses existing `users`, `sessions`, `password_reset_tokens`, RBAC tables); no payroll/legal value added.
- **User administration:** `users.view`/`users.manage` granted only to `owner`; `/settings/users` list/create/deactivate/activate. `UserPolicy` enforces same company, non-self, and active-state transitions; controller refuses deactivating the last active owner. Creation normalizes the email to lowercase/trimmed before uniqueness validation, validates Persian messages, role allowlist, 12+ character password (letters/numbers/symbols, confirmed), and records `user.created`. Deactivation clears `remember_token`, deletes `sessions` rows, writes `user.deactivated`; activation writes `user.activated`. Audit payloads exclude credentials.
- **Password reset:** `GET/POST /forgot-password` and `GET/POST /reset-password` with `throttle:5,1`; generic response prevents account enumeration; Laravel broker single-use/expiring token; custom Persian notification; successful reset hashes the new password, rotates `remember_token`, deletes all sessions, writes `auth.password_reset`; invalid/expired/reused tokens give a Persian error; weak/mismatched passwords do not consume the token. No real mail transport configured locally.
- **Read-only accountant audit:** `accountant` has `audit.view` plus existing view-only permissions; no write permissions, no user-admin access; tests verify own-company audit read and denial of write screens/endpoints; HR still denied audit.
- **National-ID hash key:** `config/privacy.php` fails closed outside `local`/`testing` when `NATIONAL_ID_HASH_KEY` is blank; configured key wins; local/testing may fall back to `APP_KEY`; `.env.example` documents generation/stability; `phpunit.xml` has deterministic test-only keys.
- **Evidence:** 76 tests / 390 assertions (SQLite default; same suite passed on a separate MariaDB 11.8.10 test database, non-parity); Pint; `sh scripts/verify`; browser pass (Chromium 158) for forgot/reset, owner user list/create, accountant read-only audit at 390/768/1024/1440 px with 0 overflow and 0 console errors; screenshots inspected. ADR-016 and [`../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md).
- **Not done / blocked:** **MySQL 8.4 test run** (no MySQL 8.4 host/package/Docker; MariaDB is not parity), real reset-email delivery, user edit/role-change/delete/admin password reset, time-boxed support access. **P2-02b acceptance is therefore not fully closed.**
- **Status:** application hardening implemented and browser-verified; **awaiting owner review of ADR-016**; all gates remain open.

### 12.6 Session record — attendance import, Jalali periods, correction queue and preflight (P2-04, 2026-12-14)

- **Scope:** non-production prototype. Four tables (`pay_periods`, `attendance_import_batches`, `attendance_punches`, `attendance_days`), models, factories, policies, FormRequests, `AttendanceImportService`, `AttendancePreflight`, three controllers, routes, Persian RTL screens, permissions, synthetic demo data, and 13 feature tests. No payroll calculation, legal value, leave entry, holiday/workweek logic, or payslip was added.
- **Jalali period:** company-scoped `(year_jalali, month_jalali)` unique; Gregorian `start_date`/`end_date` and day count derived by `Jalali::monthBounds()` (Verta); Esfand leap length tested; `open`/`closed` status checked on imports/resolutions; `attendance.period_created` audited. No close UI yet.
- **CSV import:** strict header `employee_no,work_date,check_in,check_out`; UTF-8/BOM; 2 MB and 5,000-row limits; Jalali dates with Persian/Latin digits; 24-hour times; `check_out` optional but must be after `check_in` (no overnight shifts); malformed rows rejected with line/employee_no/Persian message and never stored; rows all-or-nothing; unknown employees stored as pending punches (not dropped); exact file bytes SHA-256 unique per company; punch `source_hash` and semantic `(employee, UTC instant, direction)` dedupe; 250-row acceptance case tested.
- **Time model:** `work_date` stays company-local Gregorian; `punch_at` stored canonical UTC from company timezone and displayed converted back; verified local 08:00 = 04:30 UTC = 08:00 Asia/Tehran.
- **Days and correction queue:** derived `attendance_days` rebuilt per affected day (`complete` only with valid in/out pair, else `incomplete`); pending punches assigned or excluded with mandatory reason, same-company check, duplicate check, closed-period refusal, day rebuild, and `attendance.punch_resolved` audit with before/after; no delete paths; no batch void/supersede.
- **Preflight:** read-only `blocked`/`warning`/`ready` with stable codes; blocks on latest-batch rejected rows, pending punches, or no attendance; warns on incomplete days or active employees without days. Explicitly attendance-completeness only, not legal/payroll correctness.
- **Authorization and audit:** `attendance.view` (owner/hr/accountant), `attendance.manage` (owner/hr); company equality in policies; accountant UI is read-only (no import/resolve/create forms; template link remains). Audit actions `attendance.period_created`, `attendance.imported`, `attendance.punch_resolved`; allowlisted payloads.
- **Demo data:** synthetic 1405/08 (آبان ۱۴۰۵) period seeded with 40 days/80 punches for four active demo employees through the real import service; suspended/terminated demo employees excluded.
- **Evidence:** **89 tests / 498 assertions** on SQLite; same suite on a separate MariaDB 11.8.10 `kabin_payroll_test` database (28 tables; **non-parity, not MySQL 8.4**); Pint; `sh scripts/verify`; local `kabin_payroll` migrated and seeded; Chromium 158 browser pass for HR index/show and accountant read-only show at 390/768/1024/1440 px with 0 overflow and 0 console errors. ADR-017 and [`../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md).
- **Not done / open:** MySQL 8.4 parity run; period-close UI; batch void/supersede; historical-batch rejection reconciliation; leave entries; holidays/workweek/working days; accepted-day manual correction; overnight shifts; bulk resolution; Excel/column mapping/preview; formula-injection handling for future previews/exports; payroll-lock/preflight integration; day pagination beyond 120 rows; route throttling.
- **Status:** P2-04 application slice implemented and browser-verified; **awaiting owner review of ADR-017**; all gates remain open.

### 12.7 Session record — attendance administration hardening (P2-04a, 2026-12-14)

- **Scope:** non-production prototype. One migration adds batch void fields/index, append-only `attendance_day_corrections`, and `attendance_days.attendance_day_correction_id`; new correction model/policy/requests/day controller; extended import service, preflight, period/import controllers, routes, views, audit map and rate limiters; 17 new feature tests. No payroll calculation, legal value, leave entry, holiday/workweek logic, Excel import or payslip was added.
- **Period lifecycle:** close requires `attendance.manage`, same company, and a ready attendance preflight, re-checked under a row lock inside the transaction; close/reopen audit before/after status; reopen requires a 5–200 character reason. While closed, import/resolve/void/correct are refused; viewing/preflight/audit/pagination remain.
- **Batch void:** requires a reason, same company, open period, and a non-voided batch; sets `voided_at`/`voided_by`/`void_reason` without deleting rows; excludes the batch from preflight, pending queue and day rebuild; affected days rebuilt inside the transaction; pending punches in a voided batch remain historical but cannot be resolved; repeat void refused.
- **Day correction:** `POST /attendance/periods/{period}/days/{day}/correct` with 24-hour `first_in`/`last_out` and a reason; inserts an append-only correction row; the day points at the latest correction; later imports/resolutions preserve corrected times and update only punch count; correction survives voiding its source batch and is refused while closed.
- **Overnight shifts:** `check_out < check_in` stores the out punch on the next local day with the shift's `work_date`; equal times rejected; day completeness compares UTC instants. No shift-length, break, overtime or night-pay rule was added.
- **Pagination and throttling:** day list paginates at 50 with stable totals; named per-user limiters `attendance-import` 10/min, `attendance-resolve` 30/min, `attendance-admin` 20/min; Persian 429 page.
- **Authorization:** `AttendanceDayPolicy`, and `close`/`reopen`/`void` abilities added to existing policies; owner/HR manage, accountant read-only; cross-company routes 404.
- **Evidence:** **106 tests / 674 assertions** on SQLite; same suite on a separate MariaDB 11.8.10 `kabin_payroll_test` database (29 tables; **non-parity, not MySQL 8.4**); `vendor/bin/pint --test`; `sh scripts/verify`; local `kabin_payroll` migrated; Chromium 158 browser pass on open/closed/reopened HR states and accountant read-only at 390/768/1024/1440 px with 0 overflow and 0 console errors. ADR-018 and [`../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md).
- **Not done / open:** MySQL 8.4 parity; batch restore/supersede; correction reversal; individual/bulk punch correction; leave; holidays/workweek/working days; Excel/column mapping/preview; payroll lock; throttling monitoring. The demo period was closed and reopened during browser verification (audited) and left open; no attendance values were voided or corrected in the local demo database.
- **Status:** P2-04a application slice implemented and browser-verified; **awaiting owner review of ADR-018**; all gates remain open.
- **Commit:** `c0230ef` (`feat: add attendance administration hardening`), with this documentation note in a follow-up commit.

### 12.8 Session record — 250-employee synthetic performance seeder (W0-A-01, 2026-12-15)

- **Scope:** fixture-only seeder (`database/seeders/PerformanceSeeder.php`); no migration, route, policy, view, dependency or shared file changed; no legal value; no payroll calculation.
- **Guard and idempotency:** refuses outside `local`/`testing`; purges and recreates only its reserved company's children (keyed by synthetic `national_id = 99999999999`), keeping the company row for stable IDs. Re-running produces identical counts and never touches the demo company.
- **Evidence:** two MariaDB 11.8.10 `kabin_payroll` runs at 10.21 s / 19.04 s; 12 table counts identical; 7,500 complete days / 15,000 distinct `source_hash`; staging guard refused with exit 1 and no rows written. `sh scripts/verify` on `main` after merge: 136 tests / 773 assertions, Pint, audit clean.
- **Deviation:** bulk attendance writes rather than `AttendanceImportService` (259–269 s via the real service and its 5,000-row file cap); the product import path is unchanged and remains W0-E-03's subject. `migrate:fresh` not run on `kabin_payroll` (demo data in use).
- **Status:** merged in `f9c7530` (task commit `1d46cd5`); unblocks W0-E-03.

### 12.9 Session record — repeatable Chromium CDP smoke harness (W0-E-04, 2026-12-15)

- **Scope:** quality tooling only. Added `scripts/qa/smoke.mjs` (standalone ES module using Node 26 built-ins, no npm/packages/Playwright), `scripts/qa/README.md`, and `docs/testing/BROWSER_SMOKE.md`. No product PHP, route, migration, view, config or dependency changed.
- **Behavior:** launches `/usr/bin/chromium` with `--headless=new --remote-debugging-port=0` and a temporary `--user-data-dir`, reads the port from `DevToolsActivePort`, drives the page target over CDP (`Page`/`Runtime`/`Log`/`Network`), optionally signs in via `/login`, navigates to `--path`, waits for `Page.loadEventFired`, asserts document-ready, pathname, `h1` and every repeatable `--expect` text, and writes `storage/qa/<run>/screenshot.png` + `summary.json`. Exits `0` only when assertions pass and no errors are recorded; exits `1` on failed assertions, `console.error()`/failed `console.assert()`, `Log.entryAdded` error, uncaught exception, failed document navigation/HTTP ≥400, login failure or held browser lock.
- **Lock and output:** atomic `O_EXCL` lock at `storage/framework/locks/browser.lock` in the main checkout (resolved through `git rev-parse --git-common-dir`, shared across worktrees), released in `finally`; pre-existing lock untouched on refusal. Generated `storage/qa/` and lock directory are gitignored by L0 commit `a35f1ea`; summary never includes the password.
- **Deviation:** Chromium 159.0.8154.58 does not deliver JS `console.error()` via `Log.entryAdded`, so the harness also collects `Runtime.consoleAPICalled` error/assert entries. Graceful shutdown via CDP `Browser.close` then `SIGTERM`/`SIGKILL`; exited helpers may appear briefly as zombies until reaped, with no live Chromium left.
- **Evidence:** RED/GREEN and failure matrix in [`../testing/BROWSER_SMOKE.md`](../testing/BROWSER_SMOKE.md); merged `b4a0ee0` → `7d0a04e`; post-merge `main` smoke `/dashboard` exit 0 (4/4 assertions, 5.69 s), `sh scripts/verify` passed (136 tests / 773 assertions, Pint, audit clean). Smoke is a smoke gate, not a full E2E or visual-regression suite; MySQL 8.4 was not involved (MariaDB 11.8.10, **not parity**).
- **Status:** merged and verified; worktree removed; W0-E-03 performance baseline is next.

### 12.10 Session record — performance baseline at 250 employees (W0-E-03, 2026-12-15)

- **Scope:** measurement and documentation only. Added `docs/testing/PERFORMANCE_BASELINE.md`; no production code, route, policy, migration, view, config, dependency or test changed; no optimization was made; no legal value added.
- **Method:** throwaway PHPUnit probes (`/tmp/opencode/`, not committed) running Laravel HTTP requests in-process against the `PerformanceSeeder` fixture in MariaDB 11.8.10 `kabin_payroll`, with `APP_ENV=testing`, `APP_DEBUG=false`, query logging and `DB::listen` counting, 5 samples per read endpoint plus warm-up, two read runs (A/B), and rollback of probe writes inside an outer transaction.
- **Run B medians (n = 5):** `/employees` 5 queries / 114.2 ms; `/employees?page=17` 5 / 99.4 ms; `/employees?q=آزمون` 5 / 112.9 ms; `/attendance` 2 / 54.7 ms; `/attendance/periods/8` 18 / 573.5 ms (Run A max 1,032.8 ms); `/audit-logs` 3 / 100.5 ms. A rolled-back 5,014-audit-row probe kept `/audit-logs` at 3 queries / 158.7 ms median.
- **Real import path:** `AttendanceImportService` accepted 250 rows in 6,047.5 ms / 1,261 queries on Run B (500 punches, 250 days); 5,000 rows took 118,131.4 ms / 25,016 queries, 68.5 MB process peak, accepted 5,000 / 10,000 punches / 5,000 days. Query counts were identical across samples.
- **Evidence:** fixture counts unchanged after the probe transactions; `sh scripts/verify` on the merged branch passed (149 tests / 999 assertions, Pint, `composer audit` clean, local assets/typography/dev-services checks). Merged as `1b9cc67` (task commit `5102d07`, note SHA `6cb2f86`).
- **Limits / next:** in-process kernel on CLI without OPcache, not Apache/PHP-FPM; single sample for the 5,000-row import; MariaDB 11.8.10 only, **not MySQL 8.4 evidence**. Draft budgets (D-10) remain unconfirmed: the 5,000-row import exceeds the draft ≤60 s target by ~2× and the attendance-period page max exceeded the draft ≤800 ms while medians stayed below. Baseline feeds `W4-QA-04`; no MySQL 8.4, concurrency/throughput, page-memory or payroll-calculation measurements were made.

### 12.11 Session record — CSV import preview and commit (W1-IMPORT-01, 2026-12-15)

- **Scope:** non-production prototype. Added `attendance_import_previews` migration/model/policy, `AttendancePreviewService`, FormRequests, `ImportPreviewController`, routes, three Persian RTL Blade views, audit labels and 15 feature tests. No payroll logic, legal value, XLSX/PhpSpreadsheet dependency or scheduled purge was added.
- **Flow:** `GET /attendance/import` lists own-company `open` periods; `POST /attendance/import/preview` accepts UTF-8 CSV ≤2 MB/≤5,000 rows, parses arbitrary unique headers, suggests alias mappings for `employee_no`/`work_date`/`check_in`/`check_out`, flags invalid/out-of-period rows and duplicate punch signatures with data-row line numbers, stores ≤50 sample rows and raw CSV on the private `local` disk (`storage/app/private/import-previews/`), records `attendance.import_previewed`, and expires after 24 h (HTTP 410 with `مهلت این پیش‌نمایش به پایان رسیده است.`). `POST /attendance/import/preview/{preview}/commit` validates a complete unique mapping, locks preview/period, regenerates canonical CSV and reuses `AttendanceImportService::importContents()` inside a transaction, deleting the preview/file only after commit succeeds. Unknown employees remain pending at commit rather than preview errors.
- **Permissions and audit:** `attendance.view` can view a preview (accountant read-only); `attendance.manage` is required to upload/commit; foreign previews return 404; preview POSTs use inline `throttle:10,1`; direct import remains unchanged. Audit map changes are labels only.
- **Evidence:** `tests/Feature/AttendancePreviewTest.php` **15 tests / 175 assertions**; RED captured first (13 failures/errors, plus separate duplicate-row RED `Failed asserting that 0 is identical to 2.`); full suite **164 tests / 1,174 assertions** on in-memory SQLite and on MariaDB 11.8.10 `kabin_payroll_test` after `migrate:fresh --seed --force` (single-writer lock; 19 migrations / 36 tables; **non-parity, not MySQL 8.4**); `vendor/bin/pint --test`; `sh scripts/verify`; Chromium CDP smoke `/attendance/import` passed 5/5 assertions (run `20261215T070816Z-125944`, port 8081, `kabin_ui_check`; upload form page only). Merged `9051e6b` (task `bc17b16`, note `26d7b80`).
- **Not done / limits:** no scheduled purge of expired preview rows/files (cleanup only on show/commit; raw CSV is stored privately for up to 24 h); XLSX/Excel remains owner-gated (`W1-ENV-01`/`W1-IMPORT-02`); no formula-injection surface in preview (formulas are never evaluated) and no export yet; interactive upload/commit/accountant browser flows are covered by feature tests rather than browser smoke.
- **Status:** merged non-production prototype; **W1-RULES-02 is next**; all gates remain open, no G4 claim.

### 12.12 Session record — onboarding, employee-file completion and private documents (W1-PEOPLE-01, F01/F02, 2026-12-15)

- **Scope:** non-production prototype. Added guest onboarding (company + default `HQ` branch + owner in one transaction), unique company `registration_no`, restricted organization deletes, digit/national-ID/Sheba helpers, national-ID structural checksum and per-company unique insurance number, encrypted bank account/Sheba with blind indexes and last4, dependents with optional encrypted national ID, and private content-detected employee documents with authorized download. No payroll logic, F03 changes, legal rate/value or production claim was added.
- **Key behavior:** `/onboarding` is guest-only, CSRF-protected, `throttle:5,1`, validates Persian messages, logs in the new owner, regenerates the session, audits `company.onboarded` with an allowlisted payload, and redirects to `/dashboard`. Organization deletes require `organization.manage`, block when referenced by employees/child departments/branch departments with Persian errors, audit before snapshots inside a transaction, and return 404 for cross-tenant IDs. Employee bank blank updates preserve stored values; dependents/documents enforce policy + own-company checks with 404 on mismatched employee/child pairs; documents accept only content-detected PDF/JPEG/PNG/WebP ≤5 MB, store on the private `local` disk with UUID names, and stream with `Content-Type` + `X-Content-Type-Options: nosniff`. No raw national ID, bank account, or Sheba appears in list pages, audit payloads, or logs.
- **Evidence:** 7 new test files **48 tests / 344 assertions**; RED-first for onboarding/restricted deletes then targeted GREEN **12 tests / 123 assertions**; latest full working-tree suite **218 tests / 1,581 assertions** on in-memory SQLite (includes 6 uncommitted dashboard-progress tests; earlier run 216/1,536); fresh SQLite schema **38 tables / 24 migrations**; `vendor/bin/pint --test` passed; `sh scripts/verify` local checks/PHPUnit/Pint passed but `composer audit` failed with 27 newly published Symfony advisories (6 packages; `composer.lock` unchanged; E23). MariaDB 11.8.10 was not rerun for the five new migrations; MySQL 8.4 remains unexecuted. See ADR-019.
- **Not done / limits:** formal national-ID/insurance legal rule remains unresolved (`R-1405-017`); organization-delete restrictions are application-level (FKs `nullOnDelete`); no company or document delete route; no dependents cap or document virus scan; onboarding has no email verification/invitation; no MariaDB/MySQL 8.4 rerun for this slice.
- **Status:** implementation and targeted tests complete for the approved prototype scope; awaiting owner review of ADR-019; all gates remain open, no production claim.

## 13. Next action

1. **Owner review of W1-LEAVE-01 leave defaults (D-04/D-05), P2-04a / ADR-018, P2-04 / ADR-017, P2-02b / ADR-016, and the layout/F03 decisions** (ADR-014, ADR-015, `DESIGN.md` §3/§5, [`../testing/LAYOUT_VERIFICATION.md`](../testing/LAYOUT_VERIFICATION.md)). Confirm or change the F03 prototype defaults (per-employee overlap, owner-only salary approval, no legal allowance seed, forward-only salary changes), the leave defaults (new types default to `paid_status = unspecified`, per-employee overlap only) and attendance trade-offs (latest-active-batch preflight blocking, no-delete void without re-upload of identical evidence, first-in/last-out-only correction, overnight rule).
2. **Close the P2-02b MySQL 8.4 acceptance item:** provide a MySQL 8.4 host, or explicitly accept continuing the prototype with the item blocked and recorded as such; follow the steps in [`../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md). Re-run the full suite (including P2-04a) there too.
3. Run a focused accessibility pass (keyboard tab order, screen-reader text, contrast) — the remaining P8 items; this now includes the forgot/reset, user-administration and attendance administration screens.
4. Continue the prototype only within approved scope: integrate/review the W2 payroll-mechanism branches (`W2-PAY-01`, `W2-PAY-04`, `W2-PAY-08` are implemented on `lane/w2-pay-*` and awaiting L0 sync), finish the W1 mechanism wave next (`W1-RULES-02` rule-pack admin is next; `W1-LEAVE-01` is merged `8b8f096` and `W1-IMPORT-01` CSV preview/commit is merged `9051e6b`), and run the remaining read-only W0 audits (`W0-E-01`, `W0-E-02`, `W0-D-01`, `W0-F-01`, `W0-G-01`) plus the `W0-G-02` backup/restore drill. `W0-E-03` performance baseline is merged (`1b9cc67`) with `docs/testing/PERFORMANCE_BASELINE.md`; `W0-E-04` CDP smoke harness is merged (`7d0a04e`). `W1-ENV-01` (XLSX dependency approval) needs explicit owner approval before `W1-IMPORT-02`. Do **not** invent 1405/1406 legal values; remaining time items (batch supersede/restore, correction reversal) may be proposed as separate approved slices.
5. Verify a full reboot on persistent `/dev/sda1`, set up off-host backups, and complete the fresh-machine rehearsal (N4a) and remaining `PHASE0_COMPLETION.md` fields.
6. Complete the Phase 1 consent fields and protocol lock, then start the 15 interviews (N5).
7. Continue Phase 2 prototype work only; production payroll remains blocked until G1, G2 and G4.

See [`NEXT_STEPS.md`](NEXT_STEPS.md) and [`../validation/OWNER_DECISION_2026-12-13.md`](../validation/OWNER_DECISION_2026-12-13.md).

**Do not start production implementation before G1, G2 and G4, or a documented override.**

---

## 14. UI overhaul — floaty shell (2026-12-15, ADR-020)

Owner-directed overhaul; the earlier low-end performance note was explicitly
set aside by the owner for this pass. CSS-only v4 layer at the end of
`public/css/app.css` plus the ambient orb layer in `layouts/app|guest|auth`;
`DESIGN.md` §1/§3/§4/§7 updated. Floating inset sidebar, pill topbar/public
nav, glass cards, page-header hero panels, staggered rise entrances (auth
panel excluded so login is never gated on animation), ambient drift,
progress shine, pill buttons. Verified: full suite 218 tests passed;
Chromium browser pass on the local stack at 1440/900/390 px (0 overflow,
0 console errors, drawer open/Escape close confirmed). Gates G1–G6 remain
open; no payroll/production claim changes.

**Follow-up (same day, ADR-021):** snappy switching — cross-document View
Transitions pin sidebar/topbar while main content swaps (160ms out / 240ms
in), entrances retimed to 340ms/30ms cascade extended to table rows and
nested lists/cards, progress-board `pp-rise` capped the same way, glass
lit-edge + `prefers-reduced-transparency` fallback, shine sweeps moved to
`transform`. Verified in Chromium: `kabin-vt-in` observed live during a
sidebar switch; targeted feature tests pass.

**Rich-motion follow-up (ADR-022):** `public/js/motion.js` adds scroll
reveals, cursor spotlight + lerped card tilt + magnetic primary buttons +
orb parallax (single rAF loop, fine pointers only), count-up metrics,
WAAPI progress growth, and topbar compaction on scroll. Fully gated by
`prefers-reduced-motion` (head inline `js-motion` class + JS early-exit +
live-change teardown). Verified in Chromium incl. emulated reduced-motion
path; targeted tests pass.

**Smoothness pass (ADR-023):** owner reported remaining jank. Root causes
fixed — `backdrop-filter` removed from all cards/tables/alerts/panels
(kept only on topbar/public-nav) so the moving ambient no longer forces
per-frame re-blur; `box-shadow` removed from transitions and pulse
animations replaced with transform rings; spotlight converted to a
pre-painted transform layer; `motion.js` pointer reads batched into the
rAF loop. Added scroll-progress strip, smooth `<details>` accordions
(`interpolate-size`/`::details-content`), shared page-header VT morph,
link underline sweeps. Verified computed styles + live values in
Chromium; targeted tests pass.

**Collapsible sidebar (ADR-024):** minimize toggle under the brand
collapses the desktop rail to 88px icons-only (labels kept as accessible
names + `title` tooltips, chevron rotates, `aria-expanded` synced),
persisted in `localStorage` with pre-paint restore. Mobile drawer
unchanged (toggle hidden, full 272px). Verified in Chromium at
1440/900px incl. persistence across reload. Toggle motion upgraded to a
spring system (shared overshoot curve on rail+frame, asymmetric label
collapse/entrance, icon cascade, spring chevron; interruptible,
instant under reduced-motion).

**Dashboard layout fill (ADR-025):** metrics are compact icon cards, the
dashboard grid is height-balanced (readiness card stretches to match the
shortcuts+activity side column instead of leaving a void), quick links are
2×2 tiles, the stepper gained a rail + a pinned "next step" callout, and
the hero header carries a dot-grid texture. Verified at 1440/1024/390px
(0 overflow, 0 errors, columns measured equal-height).

**Dark mode + notifications + header polish (ADR-026):** full token-based
dark theme (toggle in app topbar + public nav, `localStorage` persisted,
pre-paint restore, system-preference first visit, print forces light),
notification bell listing the company's latest real audit events with a
today-count badge, workspace icon tile, date pill with live Persian
clock, title accent bar and context chips. Verified in Chromium in both
themes incl. guest home; targeted tests pass.

**Silk hover + bubbles + line glow (ADR-027):** owner reported hover felt
snappy/hard. Pointer physics now trails the cursor with exponential
damping (spotlight tau 180ms from card centre, tilt 130ms, magnetic
170ms, orbs 600ms), CSS hovers moved to 420ms silk ease with smaller
travels, five always-on slow aquarium bubble glows drift behind the
glass, and progress lines (dashboard + progress board) carry a soft
glow travelling along them via animated `@property --glow-x`. Verified
live in Chromium (trail convergence, bubble opacities, glow travel).

**Motion audit follow-up (2026-12-15, ADR-027):** owner reported the new
animations/physics "don't run". Served assets were current and motion ran
in Chromium (`js-motion` true, 5 bubbles + orbs + line glow animating,
spotlight/tilt/magnetic trailing, 0 console/page/network errors). Likely
client-side cause if nothing is seen on Windows: OS/browser
`prefers-reduced-motion: reduce` (Windows Animation effects off) and/or
`prefers-reduced-transparency: reduce` (Transparency effects off) — the UI
honours both by design (no JS motion, no ambient/bubbles, opaque surfaces).
Four real defects fixed: reduced-motion entrance elements could remain at
`opacity: 0` due to leftover `animation-delay` + `backwards` fill (now
`animation: none !important`, delays 0); RTL spotlight was mirrored
against a left-anchored layer (CSS `left: 0` + physical JS offsets);
dark-mode hover used the near-white light wash under light ink (dark frost
override added); reduced-transparency white fallback broke dark mode (now
`var(--surface)`). Verified in Chromium incl. emulated reduced-motion,
reduced-transparency and dark combinations; targeted tests `RtlShellTest`,
`DashboardAndAuditTest`, `DashboardProgressTest` 15 passed / 114 assertions.

**Motion-test page follow-up (2026-12-15):** `/motion-test` (sidebar tab
«تست حرکت») now animates its ball with a page-scoped dependency-free
`requestAnimationFrame` loop writing `transform: translate3d(...)` from
`track.clientWidth` instead of CSS keyframes/container units. Four real
PNG frames captured from the running page are embedded in the tab as
visual proof (`public/images/motion-test/frame-1..4.png`, ball at ~81,
360, 638, 926px from left). Chromium verification: ball moved (x 379 →
886), all 4 frames loaded (1072×220), reduced-motion stops ball and shows
notice, 0 console/network errors. `MotionTestPageTest` + `RtlShellTest`:
5 passed / 40 assertions.

**Liveliness pass (2026-12-17, ADR-028):** shared motion-token layer in
`public/css/app.css` v8 (enter/exit/fade/swap/press/ambient durations and
spring easing), shared-element `kabin-nav-active` pill on every sidebar link,
Alpine pop/fade/swap transitions across overlays/notifications/alerts/login
eye swap/allowance-types/organization/contracts/audit/progress filters,
slow aurora/breathing-orbs/header-glow/dashboard-aura depth, and a persistent
gliding progress-board section indicator with scroll-spy locking during smooth
scroll. Fixed the login eye/eye-off grid stacking and stale IntersectionObserver
override discovered in browser verification. Evidence: `verify-motion.mjs`
34/34 checks passed with 0 console/uncaught errors; smoke `/dashboard`
(4/4, `20261217T190950Z-13324`) and `/dashboard/progress` (4/4,
`20261217T191006Z-12744`); screenshots reviewed for desktop/mobile progress and
dashboard dark. `vendor/bin/phpunit`: 219 tests, 218 passed, 1 failed,
1,592 assertions (82.9s). The one failure is pre-existing/cross-feature, not a
motion regression: `LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only`
line 506 (`assertDontSee('ثبت درخواست مرخصی')` also matches the real
`leave.entry_created` notification-bell label); needs an owning-slice decision
to scope the test or change the label. `vendor/bin/pint --test` passed.
No backend/routing/database/dependency changes; gates G1–G6 remain open.
