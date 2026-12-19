# Part 7 changelog — Prove the pieces connect (E2E smoke) & write the truth down

Date: 2026-12-19. Branch: `main` (owner override; prompt named `cleanup`). Nothing was pushed, forced, or merged on remote branches. No database changes, no new libraries, no application code changes, and no existing test was weakened, edited, skipped, or deleted. The only code added in Part 7 is `tests/Feature/EndToEnd/CoreFlowTest.php`.

## Step 1 — `CoreFlowTest` (E2E smoke)

Created `tests/Feature/EndToEnd/CoreFlowTest.php` (`Tests\Feature\EndToEnd\CoreFlowTest`): one test method `test_core_flow_connects_end_to_end`, using `RefreshDatabase` + `InteractsWithTenancy`, SQLite `:memory:`, and only HTTP routes (no direct service calls; the only model factories create the second tenant for the isolation check). Payload shapes were copied from existing tests and FormRequests. Result: **PASS — 1 test, 96 assertions, ~1.9 s**; no defect fixes were needed and there is no `markTestIncomplete`.

Flow steps exercised and verified:

1. Guest `GET /onboarding` → 200; `POST /onboarding` creates company + owner + default branch, redirects `/dashboard`, owner authenticated. Then `POST /logout` → `/login` and `POST /login` with the onboarding credentials → `/dashboard`, owner authenticated.
2. `POST /organization/departments` (`name`) and `POST /organization/positions` (`title`, `code`) → 302 back to `/organization`; both rows persisted under the new company.
3. `POST /employees` with valid national ID `1234567891` → redirect `/employees/{id}`; employee persisted in company.
4. `POST /settings/allowance-types` (`SYN-MEAL`, fixed) → 302; `POST /employees/{id}/contracts` (`CT-9001`, permanent, 90,000,000 Rial) → `/contracts/{id}`; `POST /contracts/{id}/allowances` (15,000,000 Rial) → `/contracts/{id}`; all rows persisted.
5. `PUT /time/workweek` (`working => [0,1,2,3,4]`) → `/time/workweek`; `POST /time/holidays` (`۱۴۰۴/۱۰/۱۵`) → `/time/holidays`; holiday stored as `2026-01-05`, synthetic.
6. `POST /attendance/periods` (`year_jalali=1405`, `month_jalali=9`) → `/attendance/periods/{id}`, status `open`; `POST /attendance/import/preview` uploads a 2-row Persian-header CSV (`کد کارمندی,تاریخ کارکرد,ساعت ورود,ساعت خروج`) → `/attendance/import/preview/{id}` and the preview page is 200; `POST /attendance/import/preview/{id}/commit` with zero-based mapping → `/attendance/periods/{id}`, batch `accepted_rows=2`, 2 `AttendanceDay` rows.
7. `POST /leave/types` (`annual`) → `/leave`; `POST /leave/entries` for the employee over `2026-01-03..2026-01-09` → `/leave`, `working_days=4` (calendar + holiday applied), status `pending`; owner `POST /leave/entries/{id}/approve` → `/leave`, status `approved`.
8. `POST /attendance/periods/{id}/close` → `/attendance/periods/{id}`, attendance preflight passed, period status `closed`.
9. Owner `GET /audit-logs` → 200; `audit_logs` for the company contains all 18 real actions emitted by steps 1–8: `company.onboarded`, `auth.logout`, `auth.login`, `department.created`, `position.created`, `employee.created`, `allowance_type.created`, `contract.created`, `contract_allowance.created`, `workweek.updated`, `holiday.created`, `attendance.period_created`, `attendance.import_previewed`, `attendance.imported`, `leave.type_created`, `leave.entry_created`, `leave.entry_approved`, `attendance.period_closed`.
10. Second-company owner (`makeCompany()`/`makeUser()` factories only) gets **404** on the first tenant's `/employees/{id}`, `/contracts/{id}`, and `/attendance/periods/{id}`.

Commit: `9f832e1 refactor(part7): end-to-end core flow test`.

## Step 2 — Connection Matrix (`docs/STATE.md`)

Added the 9-row code-derived Connection Matrix and a `## Connection Matrix` section. Verdicts:

| # | Pair | Verdict | Key evidence / consequence |
|---|---|---|---|
| 1 | Leave ↔ company calendar | yes | `LeaveService::createEntry/::updateEntry` → `calculateWorkingDays` → `WorkingDayCalculator::workingDaysBetween` (reads `WorkweekDay`/`Holiday`); stores a write-time snapshot that does not recalculate on later calendar changes. |
| 2 | Attendance totals/days ↔ company calendar | **no** | `no reference found` for `WorkingDayCalculator`, `Holiday`, or `WorkweekDay` in `app/Services/Time/Attendance*.php`, attendance controllers, and requests; `AttendanceImportService::validateRow` checks period bounds only and `AttendancePreflight::evaluate` counts batches/punches/days/employees only. **Consequence:** attendance accepts and counts punches/days on holidays and off-days like working days; preflight has no expected-working-day check. |
| 3 | Attendance ↔ Leave | **no** | `no reference found` for `LeaveEntry`/`LeaveType` in attendance services and for attendance models in `LeaveService`; `LeaveService` docblock defers coupling; `AttendancePreflight::evaluate` ignores leave rows. **Consequence:** approved leave does not create/alter attendance days or exempt employees from `employees_without_days`/`no_attendance` findings; punches on leave dates are accepted. |
| 4 | Pay period ↔ attendance preflight ↔ close | yes (attendance scope) | `PayPeriodService::close` injects/calls `AttendancePreflight::evaluate`, refuses when `can_proceed` is false; closed periods guard import/preview/resolve/void/correct. Consequence: genuine transactional attendance gate that freezes attendance writes, but creates/locks no payroll run and checks no contracts/rule packs (`PayrollRunService` absent). |
| 5 | Contracts/allowances/salary changes ↔ `PayrollCalculator` | **no** | `no reference found` for `Contract`, `ContractAllowance`, `SalaryChange`, or `AllowanceType` in `app/Services/Payroll/`; `PayrollCalculator::calculate` reads only `PayrollCalculationInput` quantities and `RulePack`/`RuleValue`. **Consequence:** base salary, allowances (`taxable`/`insurable` included), and salary changes never affect calculated amounts; `payroll_items.contract_id`/`snapshot` stay unfilled schema slots. |
| 6 | Rule packs (`RulePackResolver`) ↔ `PayrollCalculator` | **partial** | `PayrollCalculator::calculate` consumes a `RulePack`/`RuleValue` and enforces synthetic rules; `RulePackResolver::forDate`/`value` has `no reference found` in `app/` outside tests, `forDate` does not eager-load `values` required by the calculator, and no service composes them. **Consequence:** calculator is rule-pack-driven in tests only; effective-dated selection, ambiguity rejection, and value lookup have no runtime effect until a payroll pipeline composes resolver → calculator. |
| 7 | Rule packs ↔ HTTP admin | **no** | `no reference found` for `RulePack` in `routes/modules/*.php`, `app/Http/Controllers`, `app/Http/Requests`, `app/Policies`, or `RolesAndPermissionsSeeder` permissions; only service classes and unregistered `SyntheticRulePackSeeder`. **Consequence:** packs are programmatic-only, with no admin/approval flow or permission gate, and `RulePackRegistry::approve` writes no audit entry. |
| 8 | Payroll models/calculator ↔ HTTP, policies, permissions, views | **no** | `no reference found` for `PayrollRun`, `PayrollItem`, `PayrollItemLine`, `PayrollPreflightIssue`, or `PayrollCalculator` in payroll routes/controllers/requests/policies/permissions/views; `PayrollRun` docblock names absent `PayrollRunService`. **Consequence:** payroll is schema + unit-tested library only; no user can create/run/approve/lock, and immutability guards protect rows no HTTP path writes. |
| 9 | Audit ↔ writes | **partial** | 48 `AuditLog::record(` call sites in `app/`: Auth controllers 5, `CompanySettingsController` 1, `Services/Identity` 3, `Services/Organization` 9, `Services/People` 14, `Services/Time` 16; `Services/Rules`, `Services/Payroll`, other controllers 0. **Consequence:** broad service-layer audit coverage, but rule-pack create/approve, preview deletion/commit cleanup, onboarding's aggregate branch/user writes, and derived attendance-day rebuilds are not separately audited. |

Commit: `7f27b89 refactor(part7): connection matrix in state`.

## Step 3 — Tenancy coverage (`docs/STATE.md`)

Added `## Tenancy coverage`. Inventory: **24 tables/models have `company_id`; 21 use `App\Models\Concerns\BelongsToCompany`**. The 21: `AllowanceType`, `AttendanceDay`, `AttendanceDayCorrection`, `AttendanceImportBatch`, `AttendanceImportPreview`, `AttendancePunch`, `Branch`, `Contract`, `ContractAllowance`, `Department`, `Dependent`, `Document`, `Employee`, `Holiday`, `LeaveEntry`, `LeaveType`, `PayPeriod`, `PayrollRun`, `Position`, `SalaryChange`, `WorkweekDay`.

Findings (records only; **not changed** in Part 7):

- `App\Models\AuditLog` (`app/Models/AuditLog.php`) — `company_id` nullable, no trait; reads filtered explicitly in `AuditLogController::index`/`ShellComposer`, writes set `company_id` in `AuditLog::record`.
- `App\Models\RulePack` (`app/Models/RulePack.php`) — `company_id` nullable, no trait (intentional so global `company_id = null` packs remain resolvable); `RulePackResolver` and `RulePackRegistry` filter explicitly.
- `App\Models\User` (`app/Models/User.php`) — `company_id` nullable, no trait; listing/owner-count filtered in `UserController`, target checks in `UserPolicy`, auth email lookups global.

Also recorded: `PayrollItem`, `PayrollItemLine`, and `PayrollPreflightIssue` have no `company_id` but have direct parent-`payroll_runs` global scopes; `RuleValue` has no `company_id` and no global scope (parent-owned, read via a resolved `RulePack`) — noted as open gap; `Company` is the root tenant; Spatie RBAC is global (`teams` disabled); `BelongsToCompany` only filters/fills when an authenticated user has a non-null `company_id`.

Added gaps 11–13 to `docs/STATE.md → Known open gaps`. Commit: `52b54b7 refactor(part7): tenancy coverage in state`.

## Step 4 — `docs/ARCHITECTURE.md` rewrite

Replaced the 249-line document with a 103-line code-derived architecture (`≤150` required). Removed the `Superseded in part by ADR-029` banner, stale status/archive links, and old claims; ADR-001 was not touched. Sections: request flow (`routes/modules → FormRequest → Controller(authorize) → Service(transaction + AuditLog) → Model → Blade`), real folder map from the repository, cross-cutting concerns (tenancy trait and its 21/24 coverage, append-only audit + `AuditMap`, encrypted PII/HMAC blind index, rule packs/resolver/calculator composition status, Jalali, permissions), frontend (Blade RTL + vendored Bootstrap/Alpine/Chart.js, `resources/css` → `artisan assets:css`, no Node/Vite), testing (SQLite `:memory:`; MySQL/MariaDB parity **not verified**), and adding a feature (Part 8 adds `docs/process/FEATURE_SLICE.md`, explicitly noted as not yet existing). Every other cited path/class exists.

Commit: `5079d5e refactor(part7): rewrite architecture to match code`.

## Step 5 — `AGENTS.md` final pass

Aligned the Structure map with `docs/ARCHITECTURE.md` (real view folders, `tests/Feature/EndToEnd/CoreFlowTest.php`, `tests/Concerns/`, `scripts/refactor` files, `app/Http/Middleware/EnsureUserIsActive.php`, `app/DTO/Payroll/`, exception folders; removed nonexistent `public/images/`). Updated the `docs/ARCHITECTURE.md` and `docs/refactor/FINAL_REPORT.md` docs-map lines. Final length: **79 lines** (`≤120` required).

Commit: `ef003ae refactor(part7): align agents structure map with architecture`.

## Step 6 — `docs/refactor/FINAL_REPORT.md`

Created the measured before (`pre-cleanup` = `6ba36c5`) → after table. Key measured results:

- `app/`: 125 PHP files / 11,156 lines → 161 / 11,757.
- Blade: 52 files / 10,304 lines → 49 / 7,810.
- CSS sources: 0 (directory absent) → 10 (`resources/css/*.css`, 6,839 lines); largest source `030-screens.css` 1,365 lines (before largest single built CSS `public/css/app.css` 6,839 lines, still 6,839 after split).
- Repo-root docs: 12 doc-like files / 419,606 B → 3 `*.md` files / 63,780 B (`CHANGELOG.md` unchanged 52,405 B).
- Startup docs: old 8-file mandated set 448,459 B → new `AGENTS.md` 7,700 + `README.md` 3,675 = 11,375 B (−437,084 B / −97.46%).
- Inline `<script>` in layouts: 11 tags / 196 inclusive lines (188 content) → 1 tag / 3 lines (1 content); 4 tags / 6 lines counting `partials/head-boot.blade.php` once; all views 15/600 → 5/50.
- Controllers with `DB::`/`AuditLog::`: 16 files / 58 lines → 5 / 9 (only allowed `Auth/*` + `CompanySettingsController`).
- Routes: 83 → 81. Tests: 219 → 271. Assertions: 1,592 → 1,903.
- Lane branches unmerged into `main`: 5 before (`W1-CONTRACTS-02`, `W1-IMPORT-03`, `w2-pay-01`, `w2-pay-04`, `w2-pay-08` relative to `pre-cleanup`) → 0 after (all 14 `origin/lane/*` merged).

Commit: `1a0ec86 refactor(part7): before and after final report`.

## Step 7 — Checkpoint H and verification

- Appended Checkpoint H row (`271 tests`, `1,903 assertions`, `1 failure`, `81 routes`) and narrative to `docs/refactor/BASELINE.md`; H = G (270 / 1,807) + `CoreFlowTest` (1 / 96), no `markTestIncomplete`.
- `php artisan test`: 271 tests, 1,903 assertions, 269 passed, 1 known pre-existing failure (`Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only`, `tests/Feature/LeaveTest.php:506`), 1 skipped (`PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused`), ~70 s.
- `php artisan test --filter=CoreFlowTest`: 1 passed, 96 assertions.
- `php vendor/bin/pint --test tests/Feature/EndToEnd/CoreFlowTest.php`: pass; whole-repo Pint still only pre-existing `scripts/refactor/route-snapshot.php`.
- `php scripts/refactor/route-verify.php`: `All route actions resolve.`
- `php scripts/refactor/route-snapshot.php <temp>` vs `docs/refactor/baseline/routes.txt`: 81 routes, diff exit 0 (empty).
- `php artisan assets:css --check`: `public/css/app.css is up to date.`
- Synthetic golden total checksum: `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee` (unchanged).
- Updated `docs/STATE.md` header date to 2026-12-19 / Part 7 reference.
- Wrote `docs/refactor/PART_7_CHANGELOG.md` (this file).

Commit: `refactor(part7): checkpoint h and part 7 changelog`.

## Deviations

1. **Branch:** all Part 7 commits are on local `main` per the owner's existing override (Parts 0–6 also ran on `main`); the prompt's `cleanup` branch was not used. Nothing was pushed, and remote branches were not touched.
2. **Acceptance "0 failures":** the full suite still has the one pre-existing baseline failure (`tests/Feature/LeaveTest.php:506`) and one pre-existing skip (`PayrollSchemaTest`), not caused by Part 7. It is documented rather than silently fixed (out of behavior-neutral scope) or weakened.
3. **Root `CHANGELOG.md`:** not edited, consistent with Parts 0–6 and the Part 7 file list (which did not include it); all Part 7 change history is in this file and `docs/refactor/BASELINE.md`.
4. **No defect fixes:** none were needed; application code and database were not modified in Part 7.

## Open issues

- Connection Matrix `no`/`partial` rows (attendance↔calendar, attendance↔leave, contracts↔calculator, resolver↔calculator, rule packs↔HTTP, payroll↔HTTP, partial audit coverage) remain as recorded in `docs/STATE.md`.
- Tenancy findings (`AuditLog`, `RulePack`, `User` without `BelongsToCompany`; `RuleValue` without a tenant scope) were recorded only and left unchanged.
- Carried baseline issues from earlier parts remain: known LeaveTest failure, skipped `PayrollSchemaTest` case, absent `PayrollRunService`/payroll preflight/basis/payslip/insurance/tax/deadline features, synthetic-only rule packs, and Part 6 observations noted in `docs/refactor/PART_6_CHANGELOG.md` (no app code touched in Part 7).
