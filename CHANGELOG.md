# Changelog

All meaningful changes to this repository are recorded here. Dates are Gregorian (YYYY-MM-DD).

## [Unreleased]

### Verified — 2026-12-15 (W0-E-03 performance baseline at 250 employees — measurement record)

- **Baseline record.** Added `docs/testing/PERFORMANCE_BASELINE.md` with pre-optimization query counts and wall times measured on the 250-employee `PerformanceSeeder` fixture through throwaway in-process PHPUnit probes against MariaDB 11.8.10 `kabin_payroll` (claims rolled back; no production code, route, migration, view, config, dependency or test changed; no optimization).
- **Run B medians (n = 5 per read endpoint; two runs A/B):** `/employees` 5 queries / 114.2 ms; `/employees?page=17` 5 / 99.4 ms; `/employees?q=آزمون` 5 / 112.9 ms; `/attendance` 2 / 54.7 ms; `/attendance/periods/8` 18 / 573.5 ms (Run A max 1,032.8 ms); `/audit-logs` 3 / 100.5 ms; rolled-back 5,014-audit-row probe 3 / 158.7 ms. Real `AttendanceImportService` path: 250-row import 6,047.5 ms / 1,261 queries; 5,000-row import 118,131.4 ms / 25,016 queries / 68.5 MB process peak (accepted 5,000 rows, 10,000 punches, 5,000 days).
- **Limitations:** CLI in-process Laravel test HTTP kernel without OPcache, single sample for the 5,000-row import, MariaDB 11.8.10 only (**not MySQL 8.4**). Draft budgets (D-10) remain unconfirmed: the 5,000-row import is ~2× the draft ≤60 s target and the attendance-period page max exceeded the draft ≤800 ms while medians stayed below. Feeds `W4-QA-04`.
- **Evidence:** `sh scripts/verify` passed (149 tests / 999 assertions, Pint, `composer audit` clean, local assets/typography/dev-services checks). Merged `1b9cc67` (task `5102d07`).
- **Docs:** task note `spliter/notes/W0-E-03.md`, `spliter/STATUS.md`, handoff docs and this changelog updated.

### Added — 2026-12-15 (W1-LEAVE-01 leave types and entries — prototype)

- **Leave types and entries (F05 leave, W1-LEAVE-01).** Migration `2026_12_15_000700_create_leave_tables.php` adds `leave_types` (company-scoped unique `code`, `paid_status` default `unspecified`, `requires_approval`, `is_active`) and `leave_entries` (stored `working_days`, `pending`/`approved`/`rejected`/`cancelled`, optional reason, `decided_by`/`decided_at`). `App\Services\Time\LeaveService` counts working days with `WorkingDayCalculator` (company workweek/holidays), refuses zero-working-day/reversed/unconfigured ranges, blocks overlap with pending/approved entries per employee under a row lock, allows editing/deciding only `pending` entries, allows cancel on pending/approved with an optional audit reason, and writes redacted `leave.type_created`/`leave.entry_created|updated|approved|rejected|cancelled` audit entries. New RTL screens `/leave` and `/leave/entries/{entry}/edit` with Jalali dates, filters, pagination, empty states and confirmation prompts; routes `/leave`, `/leave/types`, `/leave/entries`, `/leave/entries/{entry}/edit|approve|reject|cancel` with inline `throttle:10,1`; `leave.view`/`leave.manage`/`leave.approve` (owner all, HR view/manage, accountant view only). 13 tests / 226 assertions.
- **Evidence:** `tests/Feature/LeaveTest.php` — RED captured first (0 passed), then GREEN; full suite **149 tests / 999 assertions** on in-memory SQLite and on MariaDB 11.8.10 `kabin_payroll_test` after `migrate:fresh --seed --force` (single-writer lock; **non-parity, not MySQL 8.4**); `vendor/bin/pint --test`; `sh scripts/verify`. Merged `8b8f096` (task `3d5f738`). D-04/D-05 defaults still pending owner/accountant confirmation; no legal leave rule, no G4 claim, no payroll effect.
- **Not done:** leave-to-attendance punch coupling, payroll totals, balances/entitlements/accrual, leave-type edit/deactivate UI, company-wide staffing caps, CSV/XLSX leave import, effective-dated calendar inputs. `W1-IMPORT-01` and `W1-RULES-02` are next; `W1-ENV-01`/`W1-IMPORT-02` (XLSX) remain blocked on explicit owner approval.
- **Docs:** database schema, API reference, requirements F05, handoff docs, `spliter/STATUS.md`, task note and this changelog updated.

### Added — 2026-12-15 (W0-E-04 repeatable Chromium CDP smoke harness — prototype)

- **Smoke harness.** `scripts/qa/smoke.mjs` drives the installed Chromium over the Chrome DevTools Protocol using Node 26 built-ins only (no npm, no `package.json`, no Playwright). It signs in when `--login`/`--password` are supplied, navigates to `--path`, waits for `Page.loadEventFired`, asserts document-ready, pathname, `h1` and every repeatable `--expect` visible text, writes `storage/qa/<run>/screenshot.png` + `summary.json`, and exits `0` on a clean run or `1` on failed assertions, console errors/asserts, uncaught exceptions or failed document navigations. It takes `storage/framework/locks/browser.lock` atomically (shared across linked worktrees via the common git dir) and releases it in `finally`.
- **Limitations / deviations:** Chromium 159.0.8154.58 does not deliver JS `console.error()` via `Log.entryAdded`, so the harness also collects `Runtime.consoleAPICalled` error/assert entries. It is a smoke gate, not an E2E or visual-regression suite. Verification runs used the running shared demo on `http://127.0.0.1:8080` with MariaDB 11.8.10 (**not MySQL 8.4**).
- **Evidence:** `scripts/qa/smoke.mjs`, `scripts/qa/README.md`, `docs/testing/BROWSER_SMOKE.md`; healthy page exit 0, `console.error()` and uncaught exception fixtures exit 1, missing text/404/wrong password/unauthenticated redirect/held lock all exit 1, `--help` exit 0. Merged `b4a0ee0` → `7d0a04e`; `.gitignore` hygiene `a35f1ea` ignores `/storage/qa/` and `/storage/framework/locks/`. On `main`: `sh scripts/verify` passed (136 tests / 773 assertions, Pint, audit clean); post-merge smoke on `/dashboard` exited 0 with 4/4 assertions. No PHPUnit tests were added (command-level harness).
- **Docs:** task note, status tracker, browser-smoke verification record and handoff docs updated.

### Added — 2026-12-15 (W0-A-01 synthetic 250-employee performance fixture — prototype)

- **Performance fixture.** `database/seeders/PerformanceSeeder.php` refuses outside `local`/`testing` and idempotently creates the report's upper-ICP dataset: 1 synthetic company (`national_id = 99999999999`), 3 branches, 6 departments, 12 positions, 250 employees (`PERF-0001`…`PERF-0250`), 250 contracts, 250 salary changes, 2 synthetic allowance types, 500 contract allowances, an open 1405/09 period, 2 import batches, 15,000 punches and 7,500 complete attendance days. It prints table counts and elapsed time.
- **Evidence:** two runs on MariaDB 11.8.10 `kabin_payroll` took **10.21 s / 19.04 s** with identical 12-table counts via `diff`; staging guard exited 1 with zero rows written. Bulk attendance writes replace calling `AttendanceImportService` (which took 259–269 s and caps one file at 5,000 rows); the product import path is unchanged and remains W0-E-03's subject. Not registered in `DatabaseSeeder`; no legal value; `migrate:fresh` not run on `kabin_payroll`; **not a throughput benchmark and not MySQL 8.4**.
- **Evidence:** on `main` after merge (`f9c7530`, task commit `1d46cd5`): full suite **136 tests / 773 assertions**, Pint, `sh scripts/verify` passed. No tests added by this fixture. **Unblocks:** W0-E-03.
- **Docs:** task note, status tracker and handoff docs updated.

### Added — 2026-12-15 (W1 mechanism: effective-dated rule packs and company calendar — prototype)

- **Rule packs (F08, W1-RULES-01).** Migration `2026_12_15_000710_create_rule_pack_tables.php` adds `rule_packs` and `rule_values` with effective dates, typed values, source/sign-off metadata, a synthetic flag and a canonical checksum recomputed on Eloquent events. `RulePackRegistry` creates packs/values and refuses duplicate global packs; `RulePackResolver` selects company over global approved packs for a date and fails closed on overlap, missing packs and synthetic packs outside `local`/`testing`. `SyntheticRulePackSeeder` is guarded and **not** registered in `DatabaseSeeder`. 12 tests / 27 assertions.
- **Company calendar and working days (F05/F07, W1-HOLIDAY-01).** Migration `2026_12_15_000720_create_holiday_and_workweek_tables.php` adds `holidays` (unique per company and date, `is_synthetic` default true) and `workweek_days` (unique per company and weekday, explicit `0 = شنبه … 6 = جمعه`). `App\Services\Time\WorkingDayCalculator` counts working days from the configured workweek with holiday override, rejects reversed ranges and ranges of 366+ days, and refuses an unconfigured company. Jalali holiday input stores canonical `Y-m-d`; duplicates are blocked. New RTL screens `/time/holidays` and `/time/workweek`, `time.view`/`time.manage` (owner/HR manage, accountant read-only), throttled writes, and append-only audit `holiday.created`/`holiday.deleted`/`workweek.updated`. 14 tests / 50 assertions.
- **Evidence:** full suite **136 tests / 773 assertions** on in-memory SQLite and on MariaDB 11.8.10 `kabin_payroll_test` after `migrate:fresh --seed --force` (single-writer lock; **non-parity, not MySQL 8.4**); `vendor/bin/pint --test`; `sh scripts/verify`. No legal/calendar value is loaded, no G4 claim, no payroll logic. **Not done:** leave entries (W1-LEAVE-01), CSV preview/commit (W1-IMPORT-01), pack admin (W1-RULES-02), XLSX (blocked on owner approval of W1-ENV-01), calendar effective dating (P19).
- **Docs:** schema, API reference, requirements F05/F07/F08, handoff docs and STATUS updated.

### Added — 2026-12-14 (P2-04a attendance administration: close/reopen, void, correction, overnight, pagination, throttling — prototype)

- **Attendance administration (F04/F05/F06/F07 partial, non-payroll).** New migration `2026_12_14_000600_create_attendance_administration_tables.php` adds `voided_at`/`voided_by`/`void_reason` and a `(company_id, pay_period_id, voided_at)` index to `attendance_import_batches`, creates append-only `attendance_day_corrections`, and adds the nullable `attendance_days.attendance_day_correction_id` pointer. New model/policy/requests/controller, extended import service/preflight/period/import controllers, routes, Persian UI, 429 page and audit labels.
- **Period close/reopen.** `POST /attendance/periods/{period}/close` requires `attendance.manage`, the same company, and a ready attendance preflight, re-checked under a row lock inside the transaction; `POST /attendance/periods/{period}/reopen` requires a 5–200 character reason. Both audit before/after status. While closed, import, pending-punch resolve, batch void and day correction are refused; viewing, preflight, audit and pagination remain available. This is an attendance-period lock, **not** a payroll lock.
- **Batch void without deletion.** `POST /attendance/batches/{batch}/void` requires a reason, an open period, and a non-voided batch. The batch, its punches, errors and file hash stay stored with void metadata. Voided batches are excluded from preflight, the pending queue and derived-day rebuild; affected days are rebuilt inside the transaction. Pending punches in a voided batch cannot be resolved. Re-uploading the exact voided file or an identical punch remains refused (documented limitation).
- **Append-only accepted-day correction.** `POST /attendance/periods/{period}/days/{day}/correct` takes 24-hour `first_in`/`last_out`, requires a 5–200 character reason, and inserts an `attendance_day_corrections` row. The day points at the latest correction; later imports/resolutions update only `punch_count`, and the correction survives voiding its source batch. Equal times, out-of-period days, short reasons and closed periods are rejected.
- **Overnight shifts and pagination.** `check_out < check_in` now stores the out punch on the next local day while keeping the shift's local `work_date`; equal times remain invalid. No shift-length, break, overtime or night-pay rule was inferred. Attendance days paginate at 50 with stable totals and query-string preservation.
- **Write throttling.** Named per-user limiters in `AppServiceProvider`: `attendance-import` 10/min, `attendance-resolve` 30/min, `attendance-admin` 20/min for period create/close/reopen, batch void and day correction. Exceeding a limiter returns HTTP 429 with a Persian page.
- **Permissions and UI.** Owner/HR manage; accountant remains read-only. New `AttendanceDayPolicy`, and `close`/`reopen`/`void` abilities on existing policies; all compare `company_id` and expose no delete path. The period page gains a management card, close/reopen forms, batch void disclosures/reasons, corrected-day badges/reasons, pagination and an overnight `(روز بعد)` marker.
- **Evidence:** `AttendanceAdministrationTest.php` 17 tests / 176 assertions; existing `AttendanceTest.php` (13/108) remained green. Full suite **106 tests / 674 assertions** on in-memory SQLite and on a separate MariaDB 11.8.10 `kabin_payroll_test` database (29 tables, **non-parity, not MySQL 8.4**); Pint; `sh scripts/verify`; local migration; Chromium 158 browser pass on open/closed/reopened HR states and accountant read-only at 390/768/1024/1440 px with 0 overflow/console errors.
- **Docs:** added ADR-018 and [`docs/validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](docs/validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md); updated requirements, database schema, API reference, security, test strategy, implementation plan, roadmap, README, and handoff/changelog/completed-tasks/known-issues docs.
- **Not done:** MySQL 8.4 parity; batch restore/supersede; correction reversal; individual/bulk punch correction; leave entries; holidays/workweek/working days; Excel/column mapping/preview; formula-injection preview/export handling; payroll-lock enforcement; throttling monitoring; legal shift/overtime/night-pay rules. No payroll calculation or legal value was added. All G1–G6 gates remain open.

### Added — 2026-12-14 (P2-04 attendance CSV import, Jalali periods, correction queue, preflight — prototype)

- **Attendance slice (F04/F05/F06/F07 partial, non-payroll).** New migration `2026_12_14_000500_create_time_tables.php` adds `pay_periods`, `attendance_import_batches`, `attendance_punches`, and `attendance_days`. Models, factories, policies, FormRequests, `App\Services\Time\AttendanceImportService`, `App\Services\Time\AttendancePreflight`, controllers, routes, and Persian RTL period list/show screens.
- **Jalali periods.** Company-scoped `(year_jalali, month_jalali)` unique; Gregorian `start_date`/`end_date` and day count derived by `Jalali::monthBounds()` (Verta), including Esfand/leap behavior; `attendance.period_created` audit; `open`/`closed` check on imports/resolutions (no close UI yet).
- **Strict CSV import.** Exact `employee_no,work_date,check_in,check_out` header, UTF-8/BOM, 2 MB and 5,000-row limits, Jalali dates with Persian/Latin digits, 24-hour times, per-row Persian errors, no malformed row storage, all-or-nothing row inserts, exact file-byte SHA-256 rejection per company, and punch semantic dedupe (employee + UTC instant + direction). Unknown employee numbers become pending punches in the correction queue rather than being dropped. A corrected row matching a pending punch previously assigned to an employee is rejected as duplicate.
- **Time model and days.** `work_date` stays the company-local Gregorian workday; `punch_at` is canonical UTC derived from company timezone and displayed converted back. `attendance_days` is a derived aggregate (`complete` only with a valid in/out pair, else `incomplete`) rebuilt after import/resolution and deleted when no accepted punches remain.
- **Correction queue and audit.** Pending punches can be assigned to a same-company employee or excluded, requiring a non-empty reason; closed periods and already-resolved rows are refused; duplicates are blocked; affected days rebuild inside the transaction. Append-only audit actions: `attendance.punch_resolved` (before/after status/employee + reason), `attendance.imported` (counters/filename), `attendance.period_created`. No delete route/policy for periods, batches, or punches.
- **Preflight (attendance completeness only).** Blocks on rejections in the latest batch, pending punches, or no attendance days; warns on incomplete days or active employees without days; returns `blocked`/`warning`/`ready`, `can_proceed`, issues and counts. It is explicitly not payroll/legal validation and has no payroll run to gate.
- **Permissions and demo data.** Owner/HR receive `attendance.view` + `attendance.manage`; accountant is read-only (`attendance.view`). Local company scope enforced by policies. `DemoDataSeeder` seeds a synthetic `1405/08` period with 40 days and 80 punches for four active demo employees via the real import service.
- **Evidence:** 13 attendance tests / 108 assertions; full suite **89 tests / 498 assertions** on in-memory SQLite and on a separate MariaDB 11.8.10 `kabin_payroll_test` database (28 tables, **non-parity, not MySQL 8.4**); Pint; `sh scripts/verify`; local migrate/seed; Chromium 158 browser pass for HR index/show and accountant read-only show at 390/768/1024/1440 px with 0 overflow and 0 console errors.
- **Docs:** added ADR-017 and [`docs/validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](docs/validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md); updated requirements, database schema, test strategy, security, API reference, implementation plan, roadmap, README, and handoff/changelog/known-issues/completed-tasks docs. Fixed the missing F04 heading in `docs/REQUIREMENTS.md`.
- **Not done:** MySQL 8.4 parity run; period-close UI; batch void/supersede and historical-batch reconciliation; leave entries (F05); holidays/workweek/working days (F07); accepted-day correction, overnight shifts, bulk resolution, payroll-lock enforcement (F06); Excel/column mapping/preview and formula-injection handling (F04 remainder); payroll calculation or any legal/tax/insurance value; day pagination beyond 120 rows; import route throttling. All G1–G6 gates remain open.

### Added — 2026-12-14 (P2-02b identity and organization hardening — prototype)

- **Owner user administration.** New `users.view`/`users.manage` permissions granted only to `owner`. `/settings/users` lists users in the current company and allows create, deactivate, and activate; there is no edit, delete, role-change, or admin password-reset route. `UserPolicy` enforces same-company and non-self boundaries plus active-state transitions; the controller refuses to deactivate the last active owner. New users require an allowlisted role, unique lowercase email, and a 12+ character confirmed password with letters/numbers/symbols, with Persian validation messages. Deactivation suspends the account, clears `remember_token`, deletes its `sessions` rows, and audits `user.created`/`user.deactivated`/`user.activated` with no credentials in payloads. Login emails are normalized to lowercase/trim; a suspended user's existing session is logged out on the next request.
- **Password reset.** Guest routes `forgot-password`/`reset-password` using the Laravel broker and existing `password_reset_tokens` table. Requests are throttled (`throttle:5,1`) and return the same generic message for sent, unknown, and broker-throttled emails; route-level throttling returns a uniform `429`. Reset tokens are single-use and expiring; the custom notification is Persian and points to the named reset route; successful reset hashes the password, rotates `remember_token`, revokes all sessions, and audits `auth.password_reset`; request for an existing account audits `auth.password_reset_requested`. Invalid/expired tokens return a Persian error; weak or mismatched passwords do not consume the token. Persian RTL forgot/reset screens added with links from login.
- **Read-only accountant audit access.** `accountant` now receives `audit.view` while remaining read-only across current screens (`organization.view`, `employees.view`, `contracts.view`, `allowances.view`); no write permissions, user-administration access, or audit write path. HR remains denied audit. Audit screen map/labels include the new auth/user actions and `email`/`role` fields.
- **Dedicated national-ID hash key.** `App\Support\NationalIdHashKey` and `config/privacy.php` resolve `NATIONAL_ID_HASH_KEY`. A configured key always wins; only `local`/`testing` may fall back to `APP_KEY`; staging/production/blank fail closed with an explanatory `RuntimeException`. `.env.example` documents generation and stability; `phpunit.xml` includes deterministic non-secret test keys.
- **No new migration, dependency, or legal value.** Uses existing `users`, `sessions`, `password_reset_tokens`, and RBAC tables; demo data remains synthetic.
- **Evidence:** 76 tests / 390 assertions on in-memory SQLite; the same 76/390 suite passed on a separate MariaDB 11.8.10 `kabin_payroll_test` database (24 tables, non-parity); Pint passed; `sh scripts/verify` passed; Chromium 158 browser pass for forgot/reset, owner user list/create, and accountant read-only audit at 390/768/1024/1440 px with 0 horizontal overflow and 0 console errors.
- **Docs:** added ADR-016 and [`docs/validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](docs/validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md); updated requirements, security, schema, implementation plan, roadmap, README, and handoff docs.
- **Not done / blocked:** **MySQL 8.4 test run was not possible** (host has MariaDB 11.8.10 only; no MySQL 8.4 package/Docker), so P2-02b's acceptance item remains open and no MySQL 8.4 evidence is claimed. Also not done: real reset-email delivery, user edit/role-change/delete/admin reset, time-boxed support access. All G1–G6 gates remain open.

### Added — 2026-12-14 (F03 contracts, allowance values, effective-dated salary changes — prototype)

- **F03 non-production slice.** Four new tables: `contracts` (unique `contract_no` per company, integer Rial base, statuses, nullable end date), `allowance_types` (versioned by code + `effective_from`, `fixed`/`percent`, flags, source note), `contract_allowances` (required `source`, one value mode, effective window), and `salary_changes` (old/new base snapshots, reason, approver, unique effective date per contract). Models, factories, policies, FormRequests, `App\Services\People\ContractService`, controllers, routes, Persian RTL screens on the employee/contract/allowance-type pages, and new permissions (`contracts.view/manage/approve`, `allowances.view/manage`) with owner/HR/accountant boundaries.
- **Rules enforced:** contract `end_date >= start_date`; per-employee overlap blocked for every non-cancelled contract in a row-locked transaction (adjacent zero-gap allowed); shrinking/moving a contract cannot orphan recorded salary changes or allowance windows; base salary is fixed at contract creation and changed only through approved salary changes; allowance values require an effective date and non-empty source and must match the type's mode and windows; `formula` types are rejected; code/calc mode/validity of an allowance type are immutable after creation; salary changes need `owner` approval, a reason, an in-contract forward-only effective date, and are append-only with no update/delete routes; `Contract::baseSalaryOn()` resolves by date.
- **Synthetic demo data:** six synthetic contracts, `SYN-HOUSING`/`SYN-HARDSHIP` allowance types, two allowance values, one salary change; explicitly labelled synthetic/non-legal; seeding remains idempotent. No legal/tax/insurance value was added.
- **Evidence:** 50 tests / 209 assertions (19 new in `tests/Feature/ContractTest.php`); Pint; `sh scripts/verify`; four migrations applied on MariaDB 11.8.10; seeders re-run without duplicates; Chromium 158 browser pass on five F03 pages at 390/768/1024/1440 px with 0 horizontal overflow, 0 console errors, role visibility checks, inline editor focus + `Escape`.
- **Docs:** added ADR-015; updated requirements, database schema status, implementation plan, roadmap, README, handoff docs, and audit map/views.
- **Not done:** no payroll calculation, payslips, attendance, leave, rule-pack or statutory output; historical-payslip immutability remains untestable until payslips exist; backdated corrections and DB-level overlap constraints are deferred; all G1–G6 gates remain open.

### Fixed / Verified — 2026-12-14 (port 8080 restored; browser verification completed)

- **Port 8080 was unreachable** because this boot had no PHP, Apache or MariaDB installed and no services were in a runlevel. Reinstalled `apache2` + `php84`/`php84-apache2` (mod_php) + `mariadb`/`mariadb-client` with the required PHP extensions, recreated `/etc/apache2/conf.d/laravel-local.conf` (`Listen 8080`, port 80 alias, DocumentRoot `/home/project/public`, `FallbackResource /index.php`), removed MariaDB's default `skip-networking` so Laravel can reach `127.0.0.1:3306`, rebuilt the demo database (`migrate --seed`), and fixed `.env` group ownership so the `apache` user can read it. `apache2` and `mariadb` are now in the default runlevel and start at boot. Verified: `/`, `/login`, `/dashboard`, `/employees`, `/organization`, `/audit-logs`, `/settings/company` return 200 on `127.0.0.1:8080`, port 80, and `192.168.184.131` (both ports); CSS and the Vazirmatn WOFF2 return 200.
- **Browser verification of the layout pass is now done** (Chromium 158 + `playwright-core` 1.57.0, headless, real Apache+MariaDB stack): 0 horizontal overflow on 7 pages at 390/768/1024/1440 px and at 200 % zoom; drawer open/close, overlay click, `Escape`, `inert`, scroll lock and focus return all pass; organization and audit `:target` editor rows render full-width with no topbar overlap; print hides the shell. 0 console errors.
- **Two CSS specificity defects fixed:** `.sidebar .sidebar__close { display:none }` prevented the drawer close button from ever showing on mobile, and `.icon-button { display:inline-grid }` made the hamburger and close button visible at ≥1024 px. Both rules are now scoped (`.sidebar .sidebar__close`, `.topbar .menu-button`) in base and media-query form.
- Docs updated: `docs/testing/LAYOUT_VERIFICATION.md` §6 (results), `KNOWN_ISSUES.md` (L1/L4/L5/E4/E5/E15/P8), `CURRENT_STATE.md` (environment, §8, §12.3, §13). No application logic, schema, route, or business rule changed.
- Still open: formal keyboard tab-order audit, screen-reader announcement text, measured contrast, production-length Persian fixtures.

### Changed — 2026-12-13 (layout, spacing and responsive pass)

- **Layout only.** No controller, policy, migration, route, model, validation, authorization, audit, or payroll change.
- **Shell:** `.topbar__inner`, `.app-footer__inner` and `.app-main` now share one max-width + inline-padding contract, so their text edges align at every width. App and auth shells use `100dvh`. The closed drawer has no shadow and no pointer events; opening it locks body scroll, marks the content frame `inert`, moves focus to the drawer's close button, and returns focus to the menu button on close. The topbar toggle carries a static `aria-label` before Alpine loads.
- **Editing:** organization branch/department/position edit forms and audit change details moved out of table cells into full-width `:target` rows with `colspan` 5/3/3/5 and a «بستن» link back to the table title. Three creation forms became collapsed add panels above their tables. No JavaScript was added.
- **Rhythm and hierarchy:** named modifiers (`.dashboard-section`, `.progress-block--spaced`, `.activity--inset`, `.empty-state--inset`, `.empty-state--flush`, `.form-actions--flush`, `.form-aside__note`, `.home-status__actions`, `.home-status__note`, `.env-pill--start`, `.fact-grid--single`, `.profile-grid`) replace inline margins in nine views; one inline style remains (the dynamic progress-bar width). The dashboard lost a duplicate "add employee" link and its stat cards stopped being links; the single primary action stays in the page header.
- **Tables and RTL:** removed the dead sticky table header (it stacked against the sticky topbar); ≤1280 px tighter cell padding; `overflow-wrap: anywhere`; tabular numerals; stacked records at ≤760 px with the first cell as the record heading; `td.ltr` / `dd.ltr` replaced by inner `.ltr` spans; JSON detail blocks wrap and scroll instead of forcing the row wider.
- **Responsive:** one documented contract — 1399 stats 4→2, 1280 table padding, 1180 dashboard/profile/form → 1 column, 1023 drawer, 760 stacked tables, 560 preview stats 2-up, 480 stat padding, 420 preview rail hidden, 360 single-column stats. Logical properties only; no `100vw`; `overflow-x: clip` keeps the sticky topbar working.
- **Evidence:** 31 tests / 116 assertions, Pint, `sh scripts/verify`, all ten pages HTTP 200, 0 structural DOM errors, 0 duplicate ids, 0 nameless buttons, 0 unlabelled visible inputs, 0 unresolved classes, 11/11 in-page anchors resolving. Method and gaps: [`docs/testing/LAYOUT_VERIFICATION.md`](docs/testing/LAYOUT_VERIFICATION.md); decision: ADR-014.
- **Not verified:** ~~screenshots, the `scrollWidth` overflow gate, drawer/keyboard behaviour, 200 % zoom and print preview (no browser engine on this host)~~ — **completed 2026-12-14; see the entry above.**
- No gates moved; all G1–G6 remain open.

### Added — 2026-12-13 (UI system and Vazirmatn typography foundation)

- Applied the «دقتِ آرام» product/design direction: `PRODUCT.md`, `DESIGN.md`, a new token-based `public/css/app.css`, authenticated/guest/auth layouts, sidebar/topbar shell, mobile drawer, status pills, empty/error states, and shared `x-icon` / `x-status-badge` components.
- Installed the official **Vazirmatn 33.003** variable WOFF2 (`wght` 100–900) at `public/fonts/vazirmatn/` with `OFL.txt`, `AUTHORS.txt`, and `SOURCE.md`; removed the duplicate `public/vendor/vazirmatn/` copy.
- Typography: one local `@font-face` with `font-display: swap`, `font-weight: 100 900`, versioned URL, preload in all layouts, immutable cache header; tokenised sizes/weights/leading; 12px floor; no negative tracking; tabular figures for money/dates/tables; Bootstrap family/size/weight variables bound to Vazirmatn.
- Added `docs/TYPOGRAPHY.md` and ADR-013; added a typography section to `scripts/verify` and a preload assertion to `RtlShellTest`.
- Evidence: 31 tests / 116 assertions, Pint, `sh scripts/verify`, font/CSS/licence HTTP 200 with `font/woff2`, SHA-256 match with upstream, Fontconfig/Pango raster inspection. **No browser was available**, so screenshot/console/mobile checks remain open.
- No business logic, database, architecture, payroll, or feature work was added; F03 is not started.

### Added — 2026-12-13 (infrastructure assessment and persistence plan)

- Inspected the runtime read-only: it is a **VMware VM** (not Docker/LXC) booted from the **`alpine-virt 3.25.0` ISO**; `/` is tmpfs in RAM and `/dev/sda` (7 GiB) is **blank and unused**.
- Added [`docs/INFRASTRUCTURE_ASSESSMENT_2026-12-13.md`](docs/INFRASTRUCTURE_ASSESSMENT_2026-12-13.md): storage map, ephemerality, VMware persistence options, `setup-disk -m sys /dev/sda` plan, Windows/NAT access, and security notes. **Nothing was executed.**
- Corrected environment wording from “container” to “VM/live ISO” in ADR-011, `CURRENT_STATE.md`, `KNOWN_ISSUES.md`, `PHASE0_COMPLETION.md`, `README.md`, `TECH_STACK.md`, `NEXT_STEPS.md`, and the plain-text Phase 1 status file.
- No database, MariaDB, or Phase 1/2 changes.

### Added — 2026-12-13 (Phase 0 local scaffold)

- Installed PHP 8.4.28 with required extensions, Composer 2.11.4 PHAR, Git 2.56.1, and Bash 5.3.9 in the Alpine agent; enabled Alpine `community`.
- Scaffolded **Laravel 13.46.0** (PHPUnit 12.5.48, Pint 1.32.3) and committed the lock file; scaffold commit `6e9980a`.
- Configured application locale `fa`, timezone `UTC`, MySQL-target `.env.example` with placeholders, and a git-ignored local `.env`.
- Vendored Bootstrap RTL 5.3.9, Vazirmatn 33.0.3, Alpine.js 3.17.6, and Chart.js 4.6.3 under `public/vendor/` with licenses; no Vite/npm/CDN runtime.
- Added a Persian RTL base layout (`lang="fa"`, `dir="rtl"`, skip link, landmarks), a non-production status page, and 403/404/419/500/503 error shells.
- Added design tokens, focus-visible styles, reduced-motion handling, responsive table rules, and print CSS in `public/css/app.css`.
- Added four shell tests (RTL, local-assets-only, 404 shell, fa/UTC defaults) and `scripts/verify` (assets + tests + Pint + audit).
- Restored all 30 pinned skills and verified them against `docs/skills/SKILLS_MANIFEST.tsv` (`verified=30 mismatched=0 missing=0`).
- Added `docs/handoff/PHASE0_COMPLETION.md`, ADR-010, and updated CURRENT_STATE, NEXT_STEPS, KNOWN_ISSUES, COMPLETED_TASKS, README, ROADMAP, IMPLEMENTATION_PLAN, TECH_STACK, PROJECT_OVERVIEW, ENVIRONMENT_SETUP_REPORT, and ADR-007.
- Installed local Apache 2.4.72 + `php84-apache2` (mod_php) and verified the RTL shell over HTTP on `127.0.0.1:8080` (200 for page/assets, Persian 404, no CDN). Fixed a local SQLite session write permission error.
- Ran a temporary MariaDB 11.8.10 dev-only compatibility smoke: `migrate:fresh` created 9 framework tables; recorded charset/collation/timezone/sql_mode; removed MariaDB afterwards to reclaim tmpfs. **Not MySQL 8.4 evidence.**
- No payroll logic, domain tables, real data, or gate evidence was created.

### Added — 2026-12-13 (Phase 1 execution pack)

- Added [`docs/validation/PHASE1_EXECUTION_CHECKLIST.md`](docs/validation/PHASE1_EXECUTION_CHECKLIST.md): protocol lock, roles/segregation, 15-interview quota, 5-week schedule, per-interview workflow, coding QA, G1 formula, and Phase 1 exit criteria.
- Added [`docs/validation/G1_TRACKER.tsv`](docs/validation/G1_TRACKER.tsv) and [`docs/validation/G1_CODING_SHEET.csv`](docs/validation/G1_CODING_SHEET.csv) as empty 15-slot templates with company, companion-code, and evidence columns.
- Added [`scripts/g1-count`](scripts/g1-count): dedupes by company, requires valid+consent+three top pains, recomputes P01/P03/P04 hits, and flags `g1_hit` mismatches. Tested on a synthetic TSV only.
- Ran a synthetic dry run and recorded D1–D7 in [`docs/validation/MOCK_INTERVIEW_DRY_RUN_FA.md`](docs/validation/MOCK_INTERVIEW_DRY_RUN_FA.md); explicitly **not G1 evidence**.
- Revised [`INTERVIEW_KIT_FA.md`](docs/validation/INTERVIEW_KIT_FA.md), [`CONSENT_FORM_FA.md`](docs/validation/CONSENT_FORM_FA.md), and [`PAIN_CODING_RUBRIC_FA.md`](docs/validation/PAIN_CODING_RUBRIC_FA.md) to v0.2: companion-code capture, protocol lock, data-controller/retention fields, access/correction rights, oral-consent text, and amendment log.
- Updated the validation plan index, `CURRENT_STATE.md`, `NEXT_STEPS.md` (N5), and `COMPLETED_TASKS.md`. **Zero real interviews; G1 remains open.**

### Changed — 2026-12-13 (owner-directed local runtime)

- The owner directed that the product run **on this Alpine container**, not a separate VM/VPS, and supplied root credentials. The agent was already root; the password is **not stored** and should be rotated.
- Installed **MariaDB 11.8.10** permanently, bound to `127.0.0.1:3306`, with `utf8mb4`/`utf8mb4_unicode_ci`, UTC, and strict SQL mode. Created `kabin_payroll` and user `kabin`; generated password lives only in the git-ignored `.env` (`640 root:apache`).
- Ran `php artisan migrate --force`: 9 framework tables created. Verified Apache → PHP → MariaDB session writes; `storage/logs/laravel.log` empty after the request.
- Added `scripts/dev-services {start|stop|restart|status}` and wired syntax/executable checks into `scripts/verify`.
- Added **ADR-011** and marked ADR-010 partly superseded. Updated `PHASE0_COMPLETION.md`, `CURRENT_STATE.md`, `NEXT_STEPS.md`, `KNOWN_ISSUES.md`, `TECH_STACK.md`, `README.md`, and `ENVIRONMENT_SETUP_REPORT.md`.
- **Still not done:** MySQL 8.4, PHP-FPM, TLS, durable storage/backup, browser/a11y, N4a. The host is tmpfs-backed and **not production-ready**; no gate moved.

### Added — 2026-12-13

- Read and reconciled `AGENTS.md`, `OPENCODE_MASTER_PROMPT_HRM.md`, and the complete `FINAL_REPORT_FA.md`.
- Recorded missing supporting sources: `research/`, `data/*.csv`, `report/FINAL_REPORT_FA.md`, `CHANGELOG.md`.
- Inspected `https://github.com/sickn33/agentic-awesome-skills`; staged and reviewed candidate skills; installed 26 relevant skills under `~/.agents/skills`; preserved 4 pre-existing skills; verified `architecture` via OpenCode.
- Verified current stack versions and support windows (Laravel 13.46.0, PHP 8.4.28, MySQL 8.4.13, spatie 8.6.1, PhpSpreadsheet 5.12.0, Verta 9.3, Bootstrap 5.3.9, Vazirmatn 33.0.3, Alpine 3.17.6, Chart.js 4.6.3).
- Added `README.md` and `PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md`.
- Added product, requirements, architecture, stack, UI/UX, security, database, API, testing, roadmap, implementation, and validation documents under `docs/`.
- Added ADR-001 through ADR-009.
- Added skill installation report and cross-model handoff documents.
- Added `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`: 30-skill inventory with exact repositories/paths/pins, guarded install scripts, MCP status, toolchain provisioning for Alpine/Debian/Fedora, verification, troubleshooting, and maintenance contract.
- Added `docs/skills/SKILLS_MANIFEST.tsv`: 30 tree digests and `SKILL.md` hashes, verified with a Python checker.
- Added `ENVIRONMENT_SETUP_REPORT.md`: a concise session record of the delivered handoff, environment changes, skill provenance, verification results, open gates, and next actions.
- Updated `AGENTS.md` startup/session-handoff steps to require reading the environment handoff and running its verification before development.
- Validated the guarded skill-install scripts (`bash -n`); the external-skill test installed `animate` from its pinned SHA, while the larger Taste fetch aborted on a transient HTTP/2 reset without touching the existing installation.
- Reconciled skill provenance: 26 AAS skills match commit `a947cc0` (not the `v22.2.0` tag commit); `animate` comes from `emilkowalski/skills@8191efe`; `design-taste-frontend` from `Leonxlnx/taste-skill@952435f`; `find-skills` from `vercel-labs/skills@d6a9216`; `impeccable` from `pbakaus/impeccable@skill-v4.13.11`.
- Installed Python 3.14.11 and jq 1.8.2; verified all bundled Python files compile and four skill helper scripts exit `0` on an empty fixture.
- Prior session: installed Chromium 158.0.8127.107 and Playwright 1.57.0 for browser tooling; system Chromium passed the headless Playwright smoke test, including Persian RTL text and the `playwright-skill` executor. These tools are absent in the current container (see the re-verification entry below).
- Recorded all validation gates G1–G6 as open; no production implementation started.

### Added — 2026-12-13 (fresh-container re-verification)

- Re-ran the environment startup ritual in a fresh Alpine container after the previous session's installed tools were lost.
- Reinstalled all 30 skills from the pinned commits: AAS `a947cc0`, `animate@8191efe`, `design-taste-frontend@952435f`, `find-skills@d6a9216`, `impeccable@d1820ca`.
- Verified skill integrity: `manifest verified: 30 skills`; all 30 frontmatter names match directory names.
- Corrected the environment records: Chromium/Playwright are not installed in the current container, the browser smoke test was not re-run, and PHP/Composer/MySQL 8.4/Apache remain absent. See `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §1, `docs/handoff/CURRENT_STATE.md` §14, and ADR-007.
- No application code, migrations, tests, Git repository, or validation-gate evidence was created or changed.

### Added — 2026-12-13 (Phase 1 validation assets)

- Recorded the owner's partial N1 decision in `docs/validation/OWNER_DECISION_2026-12-13.md`: validation assets first; Linux VM/VPS as the future parity target; Phase 2 prototype only after Phase 0; Phase 0 not yet approved.
- Added the Persian G1 interview kit (`docs/validation/INTERVIEW_KIT_FA.md`), consent form (`CONSENT_FORM_FA.md`), P01–P25 coding/G1 rules (`PAIN_CODING_RUBRIC_FA.md`), and print-ready pain cards (`PAIN_CARDS_FA.md`).
- Added the 1405 rule-source register (`RULE_SOURCE_REGISTER.md`) with 20 rule rows; no value is approved, no 1406 value exists, and ambiguities are explicitly `UNRESOLVED`/`PENDING`.
- Added the paid-pilot offer/LOI template (`PILOT_OFFER_AND_LOI_FA.md`) with blank price fields; no offer or commitment was made.
- Added the G4 accountant review pack and independent review form (`ACCOUNTANT_REVIEW_PACK_FA.md`, `ACCOUNTANT_REVIEW_FORM_FA.md`); no reviewer was engaged.
- Updated `VALIDATION_PLAN.md`, `NEXT_STEPS.md`, `CURRENT_STATE.md`, `COMPLETED_TASKS.md`, and `README.md` to distinguish tools from evidence.
- No application code, migrations, tests, Git repository, environment provisioning, interviews, LOIs, accountant approvals, or gate passes.

### Added — 2026-12-13 (handoff readiness)

- Added `docs/handoff/PHASE0_COMPLETION_TEMPLATE.md`: a required record for Phase 0 facts, commands, versions, services, secrets locations, acceptance checks, and a fresh-machine rehearsal.
- Added N4a to `NEXT_STEPS.md`: a clean-machine rehearsal that must pass (or have owner-accepted gaps) before Phase 0 is considered complete.
- Updated `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` to require copying `.git` history, recording the target environment, and filling the Phase 0 record.
- Added E10–E12 to `KNOWN_ISSUES.md`: no verified target-OS runbook, no Phase 0 completion record, and no fresh-machine rehearsal.
- No application code, environment provisioning, or gate evidence was created.

### Changed

- Corrected stale package versions from the report (spatie 6.x → 8.6.1, PhpSpreadsheet 2.x → 5.12.0, Verta 1.x → 9.3, PHPUnit 11.x → 12.5.x) with evidence; architecture unchanged.
- Resolved the report's module/table inconsistencies via ADR-001 (Operations module) and ADR-003 (holidays/workweek/snapshots/RBAC tables).

### Security

- No application code or real personal/financial data was created or processed.
- No untrusted skill script was executed against the project.
- Secrets were not committed.

### Known limitations (Phase 1 section, later superseded by Phase 0)

- ~~No Git repository initialized yet.~~ Superseded: repository on `main`, scaffold `6e9980a`.
- ~~No PHP/Composer/MySQL/Apache environment available in the agent.~~ Superseded in part: PHP 8.4.28 and Composer 2.11.4 are installed; MySQL 8.4 and Apache remain unavailable.
- Alpine `composer` depends on PHP 8.5; Alpine `mysql` is MariaDB 11.8, not MySQL 8.4. Neither is parity evidence.
- Playwright is not installed in the current container; when installed, it works only with system Chromium via `executablePath` on Alpine. Playwright's bundled glibc browser is not the runtime.
- 1405 rules remain unverified; no 1406 values.
- No payroll/domain tests exist; only four Laravel shell tests.
