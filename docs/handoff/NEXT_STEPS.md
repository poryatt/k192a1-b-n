# Next Steps

**Status:** The Alpine VM is the **owner-directed local runtime**: Apache 2.4.72 + PHP 8.4.28 + MariaDB 11.8.10. A **non-production organization/employee/contract/time prototype** (auth, RBAC, tenancy, encrypted national IDs, contracts/allowances/effective-dated salary changes, password reset, owner user administration, read-only accountant audit, dedicated national-ID hash key, Jalali periods, strict attendance CSV import, pending-punch correction, attendance days/preflight, period close/reopen, batch void, accepted-day correction, overnight shifts, pagination and write throttling, append-only audit, synthetic data including a repeatable 250-employee performance fixture, effective-dated rule packs with synthetic seeds, a company holiday/workweek calendar, and company leave types/entries with working-day counts and approval flow) is running and tested, with a documented Persian design system, a local Vazirmatn typography foundation, a browser-verified layout/responsive contract, and a committed zero-dependency Chromium CDP smoke harness (`scripts/qa/smoke.mjs`). **P2-02b's MySQL 8.4 acceptance run, PHP-FPM, TLS, off-host backups, and the fresh-machine rehearsal remain pending.** The Phase 1 execution pack is ready (0/15 interviews); all gates remain open.
**Rule:** Do not start production implementation before G1, G2 and G4, or a documented override.

> **Phase 0 record (2026-12-13):** Owner authorized Phase 0 (`docs/validation/OWNER_DECISION_2026-12-13.md` §3.1) and later directed that the product run **on this Alpine container**. The local scaffold is committed at `6e9980a`; Apache, PHP 8.4.28, Laravel 13.46.0, and MariaDB 11.8.10 now run locally. See [`PHASE0_COMPLETION.md`](PHASE0_COMPLETION.md) and ADR-011. MySQL 8.4, PHP-FPM, TLS, browser checks, persistent storage, and N4a remain open.

---

## 0. Decisions / inputs requested

1. **MySQL 8.4 parity:** provide a MySQL 8.4 host or persistent VM when parity is required; otherwise continue on MariaDB 11.8 with the deviation labelled (ADR-011).
2. **Durability:** root is now the persistent `/dev/sda1` (6.8 GiB ext4), but a full reboot rehearsal and off-host backup do not exist. Verify boot/services, then set up off-host database/project/key backups; see [`../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md`](../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md) for the original plan.
3. Confirm the **license** for the application (currently unspecified; `composer.json` warns).
4. The **Phase 2** synthetic-data prototype is **authorized and partially built** (F01/F02/F03/F16, attendance F04/F05/F06/F07 partial, P2-02b application scope). Continue prototype work only; review ADR-015 defaults for F03, ADR-016 for identity hardening, ADR-017 for attendance import/preflight, and ADR-018 for close/reopen, batch void, day correction and throttling. Production payroll remains blocked. Decide how to handle P2-02b's blocked MySQL 8.4 acceptance item.
5. Complete the Phase 1 consent fields and protocol lock, then start the 15 interviews (N5).

Until a MySQL 8.4 host exists, work is limited to the MariaDB runtime, documentation, validation instruments, and local checks that are clearly labelled non-parity.

## 1. Ordered actions

### N0 — Read the AI handoff and verify the environment

- **Status:** **Done with gaps (updated 2026-12-15).** The handoff was read; missing tools were installed; skills were restored. Apache, PHP 8.4, MariaDB 11.8, Node 26, Chromium 159, Python 3.14, and jq 1.8 now run locally. MySQL 8.4, PHP-FPM, and TLS remain absent and are recorded.
- **Acceptance:** 30 skills verified; tool versions and MCP status recorded; browser result recorded honestly; no application code changed without approval. See [`PHASE0_COMPLETION.md`](PHASE0_COMPLETION.md).
- **Skills:** `context-engineering`, `using-agent-skills`, `verification-before-completion`.

### N1 — Record owner approval

- **Status:** **Partial, updated.** Validation assets approved; Phase 2 authorized only after Phase 0; **Phase 0 start authorized** in §3.1. The owner later directed use of this Alpine host (ADR-011). Final Phase 0 acceptance still depends on MySQL 8.4 parity, PHP-FPM/TLS, and durable storage.
- **Record:** [`../validation/OWNER_DECISION_2026-12-13.md`](../validation/OWNER_DECISION_2026-12-13.md).
- **Skills:** `using-agent-skills`, `documentation-and-adrs`.

### N2 — Initialize Git and repository hygiene

- **Status:** **Done.** Repository on `main`; baseline `81cc41c`; Phase 0 scaffold `6e9980a`; clean working tree; `.gitignore`, `.editorconfig`, `.gitattributes` present; no secrets or real data tracked.
- **Evidence:** `git status`, `git log`, `git show --stat`.
- **Skills:** `clean-code`, `verification-before-completion`.

### N3 — Provision the verification environment

- **Status:** **Done locally, with parity gaps.** PHP 8.4.28 + extensions and Composer 2.11.4 are installed. Apache 2.4.72 + mod_php serves the shell on `127.0.0.1:8080`. **MariaDB 11.8.10** runs on `127.0.0.1:3306`; `php artisan migrate --force` created 9 framework tables; Apache → PHP → MariaDB session writes verified. Root is now on persistent `/dev/sda1`. **Not done:** MySQL 8.4, PHP-FPM, TLS, reboot rehearsal, off-host backups.
- **Remaining actions:** when parity is required, install/verify MySQL 8.4 and PHP-FPM/TLS on a durable host; re-run migrations and record MySQL charset/timezone/mode. Do not call MariaDB “MySQL 8.4”.
- **Acceptance:** `php -v`, `php -m`, `composer check-platform-reqs`, MySQL 8.4 connection, Apache/PHP-FPM serving the app; exact versions, paths, services, DB name/user, domain/TLS recorded in `PHASE0_COMPLETION.md`.
- **Do not:** label Alpine/MariaDB as MySQL 8.4 parity.
- **Skills:** `laravel-development-workflow`, `lint-and-validate`.

### N4 — Scaffold Laravel 13 and quality baseline

- **Status:** **Done locally (2026-12-13).** Laravel 13.46.0 scaffold; `composer.lock` committed; PHPUnit 12.5.48; Pint 1.32.3; `scripts/verify`; Persian RTL shell; local Bootstrap RTL/Vazirmatn/Alpine/Chart.js; no Vite/npm; MariaDB migrations and `scripts/dev-services`.
- **Evidence:** `php artisan about`; 4 tests / 16 assertions pass; Pint passes; `composer audit` clean; HTTP smoke (`/` 200, assets 200, 404 shell, no CDN); 9 migrations ran on MariaDB; session row written.
- **Remaining:** MySQL 8.4 migration baseline (N3), browser/a11y/print evidence, queue/scheduler/backup smoke tests, durable storage.
- **Skills:** `laravel-expert`, `laravel-development-workflow`, `clean-code`, `build-ui`, `web-design-system`.

### N4a — Fresh-machine handoff rehearsal

- **Status:** **Not started.** No second clean VM/container has been used; Docker is excluded.
- **Actions:** copy the repository (including `.git`) to a clean environment; follow `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §6 without prior chat; install/verify the toolchain and skills; run `sh scripts/verify`; record every failed/ambiguous step; fix the docs; fill the remaining `PHASE0_COMPLETION.md` fields.
- **Acceptance:** a different operator/model can set up, verify, run the test, and identify the next step from the repository alone; gaps are fixed or explicitly accepted by the owner.
- **Skills:** `verification-before-completion`, `documentation-and-adrs`, `context-engineering`.

### N4b — Non-production foundation slice (F01/F02/F16, prototype)

- **Status:** **Done as a prototype (2026-12-13).** Session auth, inactive-user blocking, throttling, roles/permissions, tenant global scope + policies, encrypted national ID with HMAC blind index, organization CRUD (create/update), employee create/edit/show, company identity settings, append-only audit, synthetic seeder, Persian RTL screens. Contracts/allowances/salary changes were added separately in N4c (2026-12-14).
- **Evidence:** 31 tests / 116 assertions; Pint; `sh scripts/verify`; MariaDB `migrate:fresh --seed`; HTTP 200 on all authenticated pages after login; see [`CURRENT_STATE.md`](CURRENT_STATE.md) §8.
- **Not done:** attendance/leave, rule packs, payroll, outputs, formal browser a11y pass, MySQL 8.4 run. Bank/Sheba details, dependents and private documents were added later by W1-PEOPLE-01 (N4k); password reset/user administration was added later in N4d.
- **Skills used:** `laravel-development-workflow`, `test-driven-development`, `build-ui`, `ui-states`, `database-design`, `lint-and-validate`.

### N4b1 — UI system and Vazirmatn typography foundation (prototype)

- **Status:** **Done; owner review pending (2026-12-13).** «دقتِ آرام» design tokens and layout shell applied; official Vazirmatn 33.003 variable WOFF2 installed at `public/fonts/vazirmatn/` with OFL/AUTHORS/SOURCE; one `@font-face` with `font-display: swap`, preload in all layouts, immutable caching; tokenised sizes/weights/leading, 12px floor, tabular numerics, Bootstrap family alignment.
- **Evidence:** [`../TYPOGRAPHY.md`](../TYPOGRAPHY.md); ADR-013; 31 tests / 116 assertions; Pint; `sh scripts/verify` (incl. typography checks); font/CSS/licence HTTP 200 with `font/woff2`; SHA-256 match with upstream `v33.003`; Pango raster inspection.
- **Gap at the time:** no browser engine on this VM, so screenshots, console errors, fallback-font detection and mobile clipping were unverified. Browser checks were completed in N4b2 (2026-12-14); formal keyboard/screen-reader/contrast checks remain open.
- **Do not:** continue UI redesign or feature work until the owner approves the typography foundation.
- **Skills used:** `design-taste-frontend`, `web-design-system`, `build-ui`, `ui-states`, `better-typography`, `design-system`, `accessibility-compliance-accessibility-audit`, `impeccable`, `verification-before-completion`.

### N4b2 — Layout, spacing and responsive pass (prototype)

- **Status:** **Done; browser-verified 2026-12-14; owner review pending.** Layout-only pass over the authenticated and public shells: one alignment contract for topbar/footer/main; drawer semantics (no closed shadow, scroll lock, `inert`, focus move/return); full-width `:target` row editors for organization and audit; collapsed add panels above tables; nine inline-margin views replaced by named spacing modifiers; `td.ltr`/`dd.ltr` → inline `.ltr` spans; 9-step responsive contract with logical properties only.
- **Evidence:** [`../testing/LAYOUT_VERIFICATION.md`](../testing/LAYOUT_VERIFICATION.md); ADR-014; 31 tests / 116 assertions at the time (now 50 with F03); Pint; `sh scripts/verify`; all ten pages HTTP 200; rendered-DOM and CSS assertions; browser pass (overflow, drawer, `:target`, print, zoom) with 0 console errors.
- **Browser-checked gaps:** screenshots, the `scrollWidth` overflow gate, drawer focus/Escape/overlay/`inert`, 200 % zoom and print preview are **now verified**; two CSS specificity defects were found and fixed. Still open: formal keyboard tab-order audit, screen-reader text, measured contrast.
- **Do not:** start further UI redesign without owner review. F03 reuses the frozen layout system without redesigning the shell.
- **Skills used:** `ckw-design`, `better-layout`, `design-spatial`, `design-system`, `unslop-ui`, `better-typography`, `better-ui`, `better-accessibility`, `design-taste-frontend`, `redesign-existing-projects`.

### N4c — Contracts, allowance values and effective-dated salary changes (F03)

- **Status:** **Done as a non-production prototype (2026-12-14); owner review pending.** Four tables (`contracts`, `allowance_types`, `contract_allowances`, `salary_changes`), models, factories, policies, FormRequests, `ContractService`, controllers/routes, Persian RTL screens on employee/contract/allowance-type pages, permissions, synthetic demo data, and 19 new feature tests.
- **Acceptance evidence:** start/end validation; per-employee overlap blocked for non-cancelled contracts (zero-gap allowed); allowance values require `effective_from` + non-empty `source` and match fixed/percent mode; salary changes require `owner` approval, reason, in-contract and forward-only effective date; append-only history; `Contract::baseSalaryOn()`; cross-tenant denied; Persian messages; audit allowlists. At F03 completion: 50 tests / 209 assertions (now 76 / 390 after P2-02b), Pint, `sh scripts/verify`, MariaDB migrations/seeding, and browser checks pass.
- **Defaults awaiting owner confirmation (ADR-015):** per-employee overlap, owner-only salary approval, no legal allowance catalogue, forward-only salary changes, contract base salary not editable via update form, `formula` rejected.
- **Not done:** payroll runs/payslips (so payslip immutability is not end-to-end testable), backdated correction workflow, database-level overlap constraint. P2-02b identity hardening was added separately in N4d.
- **Skills used:** `laravel-development-workflow`, `laravel-expert`, `test-driven-development`, `database-design`, `api-patterns`, `clean-code`, `security-and-hardening`, `laravel-security-audit`, `code-review-and-quality`, `build-ui`, `ui-states`, `design-taste-frontend`, `accessibility-compliance-accessibility-audit`, `spec-driven-development`, `writing-plans`, `documentation-and-adrs`, `lint-and-validate`, `verification-before-completion`.

### N4d — Identity and organization hardening (P2-02b)

- **Status:** **Application scope done (2026-12-14); browser-verified; MySQL 8.4 acceptance blocked.** Password reset (generic responses, throttle, single-use expiring broker token, Persian notification, session revocation, audit); owner-only user list/create/deactivate/activate with role allowlist, self/last-active-owner protection, session close, credential-free audit; accountant read-only `audit.view`; dedicated `NATIONAL_ID_HASH_KEY` that fails closed outside `local`/`testing`; login email normalization and suspended-session blocking.
- **Evidence:** 76 tests / 390 assertions on SQLite; same suite on a separate MariaDB 11.8.10 test database (non-parity); Pint; `sh scripts/verify`; browser pass for forgot/reset, user list/create, and accountant audit at 390/768/1024/1440 px (0 overflow, 0 console errors); ADR-016; [`../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md).
- **Not done / blocked:** **MySQL 8.4 test run** (no MySQL 8.4 server/package/Docker; MariaDB is not parity), real reset-email delivery, user edit/role-change/delete/admin password reset, time-boxed support access. **P2-02b acceptance is not fully closed**, so do not mark it done in any gate/readiness statement.
- **Commit:** `86ccdfe` (`feat: add identity hardening and read-only audit access`), including ADR-016 and the database-evidence record. Pre-existing untracked `.opencode/` and `install-*.sh` were excluded.
- **Next action:** provide a MySQL 8.4 host and run `migrate:fresh --seed` + the full suite, or record an explicit owner decision to continue with the acceptance item blocked.
- **Do not:** claim MySQL 8.4 evidence from MariaDB; treat the accountant as writable; grant `users.*` beyond owner.
- **Skills used:** `laravel-development-workflow`, `laravel-expert`, `test-driven-development`, `security-and-hardening`, `verification-before-completion`, `documentation-and-adrs`, `lint-and-validate`.

### N4e — Attendance CSV import, Jalali periods, correction queue and preflight (P2-04; F04/F05/F06/F07 partial)

- **Status:** **Done as a non-production prototype (2026-12-14); owner review pending.** Four tables (`pay_periods`, `attendance_import_batches`, `attendance_punches`, `attendance_days`), models, factories, policies, FormRequests, `AttendanceImportService`, `AttendancePreflight`, controllers/routes, Persian RTL period list/show screens, `attendance.view`/`attendance.manage` permissions, synthetic 1405/08 demo data, and 13 new feature tests.
- **Acceptance evidence:** Jalali period uniqueness and Verta-derived month bounds including Esfand leap length; strict CSV header/UTF-8/2 MB/5,000-row limits; Jalali dates/digits; per-row Persian errors with no bad-row storage; all-or-nothing rows; exact-file SHA-256 and punch semantic dedupe; unknown employees pending; assign/exclude with reason + append-only audit; derived days rebuilt after import/resolve; preflight blocks on latest-batch rejected rows/pending punches/no attendance and warns on incomplete days/employees without days; 250-row test; tenant isolation; accountant read-only. At completion: full suite **89 tests / 498 assertions** on SQLite and on a separate MariaDB 11.8.10 test database (28 tables, **non-parity, not MySQL 8.4**); now superseded by **106 / 674** after P2-04a. Pint; `sh scripts/verify`; local migration/seed; Chromium 158 browser pass at 390/768/1024/1440 px with 0 overflow/console errors. See ADR-017 and [`../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md).
- **Not done:** MySQL 8.4 parity; batch restore/supersede and historical-batch reconciliation; leave entries (F05); holidays/workweek/working days (F07); bulk resolution; individual-punch correction and correction reversal; Excel/column mapping/preview and formula-injection handling (F04 remainder); payroll-lock enforcement/preflight integration. Period close/reopen, batch void, accepted-day correction, overnight shifts, day pagination and write throttling were added in N4f/P2-04a.
- **Do not:** treat attendance preflight as payroll/legal validation; claim MySQL 8.4 evidence from MariaDB; auto-create employees from import rows; delete pending rows instead of resolving/excluding them.
- **Skills used:** `documentation-and-adrs`, `verification-before-completion`, `laravel-development-workflow`, `laravel-expert`, `test-driven-development`, `database-design`, `clean-code`, `security-and-hardening`, `lint-and-validate`.

### N4f — Attendance administration hardening (P2-04a; F04/F05/F06/F07 partial)

- **Status:** **Done as a non-production prototype (2026-12-14); owner review pending.** One migration (batch void fields/index, append-only `attendance_day_corrections`, `attendance_days.attendance_day_correction_id`), new correction model/policy/requests and `DayController`, extended import/preflight/period/import controllers, routes, Persian UI, error page, audit map and named limiters, and 17 new feature tests.
- **Acceptance evidence:** close blocked while attendance preflight is blocked and succeeds only when ready, inside a row-locked transaction; reopen requires a 5–200 character reason; closed periods refuse import/resolve/void/correct; void requires a reason, is refused twice or after close, excludes the batch from preflight/pending/aggregation, rebuilds affected days, and refuses resolving its pending punches; accepted-day correction is append-only, audited, survives later imports and voiding, and is refused for equal times/short reasons/closed periods; overnight `check_out < check_in` lands on the next local day; 60-day pagination is 50+10 with stable totals; import 10/min, resolve 30/min and admin 20/min limits return 429; owner/HR manage, accountant read-only, cross-company 404. Full suite **106 tests / 674 assertions** on SQLite and on a separate MariaDB 11.8.10 `kabin_payroll_test` database (29 tables, **non-parity, not MySQL 8.4**); Pint; `sh scripts/verify`; local migration; Chromium 158 browser pass on open/closed/reopened HR states and accountant read-only at 390/768/1024/1440 px with 0 overflow/console errors. See ADR-018 and [`../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md).
- **Not done:** MySQL 8.4 parity; batch restore/supersede (identical voided bytes/punches remain reserved); correction reversal; individual/bulk punch correction; leave; holidays/workweek; Excel preview; payroll lock; throttling monitoring; maximum shift/break/overtime/night-pay rules (intentionally not inferred).
- **Do not:** treat period close as a payroll lock; delete or rewrite voided batches; allow an accountant to void/correct; claim MySQL 8.4 evidence from MariaDB; infer legal shift/overtime rules.
- **Commit:** `c0230ef` (`feat: add attendance administration hardening`), including ADR-018 and the P2-04a evidence note; pre-existing untracked `.opencode/` and `install-*.sh` were excluded.
- **Skills used:** `laravel-development-workflow`, `laravel-expert`, `test-driven-development`, `database-design`, `clean-code`, `security-and-hardening`, `build-ui`, `ui-states`, `documentation-and-adrs`, `verification-before-completion`, `lint-and-validate`.

### N4g — Effective-dated rule packs and company calendar (W1-RULES-01, W1-HOLIDAY-01; F08/F05/F07 partial)

- **Status:** **Merged as non-production prototypes (2026-12-15).** `W1-RULES-01` (`abfa8c4`) adds `rule_packs`/`rule_values`, `RulePackRegistry`, `RulePackResolver`, a synthetic-pack guard outside `local`/`testing`, canonical checksum and synthetic-only seeds (not registered in `DatabaseSeeder`); 12 tests / 27 assertions. `W1-HOLIDAY-01` (`16a8bac`) adds `holidays`/`workweek_days`, `WorkingDayCalculator` (company workweek + holiday override, reversed-range and 366-day guards), Jalali holiday input stored as canonical `Y-m-d`, RTL holiday list/delete and workweek editor, `time.view`/`time.manage`, audit `holiday.created`/`holiday.deleted`/`workweek.updated`; 14 tests / 50 assertions.
- **Acceptance evidence:** full suite **136 tests / 773 assertions** on in-memory SQLite and on MariaDB 11.8.10 `kabin_payroll_test` after `migrate:fresh --seed --force` (single-writer lock; **non-parity, not MySQL 8.4**); `vendor/bin/pint --test`; `sh scripts/verify`. No official holiday or legal value is loaded; UI marks holidays synthetic; cross-company access is 404; accountant is read-only.
- **Not done / next:** `W1-IMPORT-01` (CSV preview/commit), `W1-RULES-02` (pack admin/approval); `W1-LEAVE-01` is merged (`8b8f096`, task `3d5f738`). `W1-ENV-01`/`W1-IMPORT-02` (XLSX) stay blocked on explicit owner approval. The calendar is not effective-dated (P19) — W2 payroll replay must snapshot its inputs or add versioned calendars. No G4 claim.
- **Do not:** treat the synthetic packs or company calendar as official/legal data; edit rule values with raw SQL (checksum is recomputed by Eloquent events); silently install `zip`/`gd`/PhpSpreadsheet.
- **Skills used:** `laravel-development-workflow`, `laravel-expert`, `test-driven-development`, `database-design`, `clean-code`, `security-and-hardening`, `build-ui`, `ui-states`, `documentation-and-adrs`, `verification-before-completion`, `lint-and-validate`.

### N4h — 250-employee synthetic performance fixture (W0-A-01)

- **Status:** **Merged as a non-production fixture (2026-12-15).** `database/seeders/PerformanceSeeder.php` refuses outside `local`/`testing`; creates one synthetic company (`national_id = 99999999999`), 3 branches, 6 departments, 12 positions, 250 employees, 250 contracts, 250 salary changes, 2 synthetic allowance types, 500 contract allowances, one open 1405/09 period, 2 import batches, 15,000 punches and 7,500 complete attendance days; idempotent by purging/recreating only its own company's children. Bulk writes instead of `AttendanceImportService` (the real import path took 259–269 s and caps one file at 5,000 rows); not registered in `DatabaseSeeder`.
- **Acceptance evidence:** `php artisan db:seed --class=PerformanceSeeder --force` twice on MariaDB 11.8.10 `kabin_payroll` took 10.21 s and 19.04 s; all 12 table counts identical between runs; 30 days/employee, 2 punches/day, 15,000 distinct `source_hash`, 250 distinct national-ID hashes; `APP_ENV=staging` guard exited 1 and wrote zero rows. On `main` after merge (`f9c7530`): `sh scripts/verify` passed, 136 tests / 773 assertions, Pint, `composer audit`.
- **Not done / next:** `migrate:fresh` was not run on `kabin_payroll` (demo data in use); no MySQL 8.4 run; the fixture is synthetic volume, **not** an import-throughput benchmark. `W0-E-03` (performance baseline) is now unblocked and must label the product import path separately.
- **Do not:** run this seeder outside `local`/`testing`; treat its bulk-attendance shortcut as a product pattern; change the `COMPANY_NATIONAL_ID` constant without cleaning up the old synthetic company; infer legal allowance values or payroll results from it.
- **Skills used:** `laravel-development-workflow`, `laravel-expert`, `test-driven-development`, `database-design`, `clean-code`, `verification-before-completion`, `lint-and-validate`.

### N4i — Repeatable Chromium CDP smoke harness (W0-E-04)

- **Status:** **Merged and verified (2026-12-15).** `scripts/qa/smoke.mjs` is a zero-dependency Node 26 module (no npm/`package.json`/Playwright) that spawns `/usr/bin/chromium` with `--headless=new --remote-debugging-port=0` + temporary profile, drives the page over CDP, optionally signs in, asserts document-ready/pathname/`h1`/repeatable `--expect` text, and writes `storage/qa/<run>/screenshot.png` + `summary.json`. It exits `0` only on a clean run; exits `1` on failed assertions, console errors/asserts, uncaught exceptions, failed document navigations/HTTP ≥400, login failure or held browser lock.
- **Lock and hygiene:** atomic `O_EXCL` lock at `storage/framework/locks/browser.lock` in the main checkout (shared across linked worktrees via git common dir), released in `finally`; generated `storage/qa/` and lock storage are gitignored (`a35f1ea`); password is never written to output/summary.
- **Acceptance evidence:** RED/GREEN and failure matrix in [`../testing/BROWSER_SMOKE.md`](../testing/BROWSER_SMOKE.md); merged `b4a0ee0` → `7d0a04e`; post-merge smoke on `main` `/dashboard` exit 0 (4/4 assertions, 5.69 s); `sh scripts/verify` passed (136 tests / 773 assertions, Pint, `composer audit`). Chromium 159.0.8154.58 does not deliver JS `console.error()` via `Log.entryAdded`, so the harness also collects `Runtime.consoleAPICalled` error/assert entries. No PHPUnit tests added (command-level harness).
- **Not done / next:** smoke gate only — no full E2E, interaction or visual-regression suite; no Playwright/npm dependency; MariaDB 11.8.10 run only, **not MySQL 8.4**. Next W0 task is `W0-E-03` performance baseline.
- **Do not:** commit `storage/qa/` output or `storage/framework/locks/`; delete a held lock while a Chromium process is live; claim smoke coverage as E2E/visual verification.
- **Skills used:** `e2e-testing`, `verification-before-completion`, `security-review`, `coding-standards`.

### N5 — Validation instrument and interviews (Phase 1)

- **Status:** **Execution pack ready; zero real interviews run.** Instruments at v0.2 after a synthetic dry run: [`../validation/PHASE1_EXECUTION_CHECKLIST.md`](../validation/PHASE1_EXECUTION_CHECKLIST.md), [`../validation/G1_TRACKER.tsv`](../validation/G1_TRACKER.tsv), [`../validation/G1_CODING_SHEET.csv`](../validation/G1_CODING_SHEET.csv), [`../validation/MOCK_INTERVIEW_DRY_RUN_FA.md`](../validation/MOCK_INTERVIEW_DRY_RUN_FA.md).
- **Assets:** [`../validation/INTERVIEW_KIT_FA.md`](../validation/INTERVIEW_KIT_FA.md), [`../validation/CONSENT_FORM_FA.md`](../validation/CONSENT_FORM_FA.md), [`../validation/PAIN_CODING_RUBRIC_FA.md`](../validation/PAIN_CODING_RUBRIC_FA.md), [`../validation/PAIN_CARDS_FA.md`](../validation/PAIN_CARDS_FA.md).
- **Actions:** owner completes consent data-controller/retention fields; lock protocol (commit + date); schedule 15 interviews; code P01–P25 within 24h; second-review 20%; compute G1 from the tracker.
- **Acceptance:** 15 valid interviews; anonymized notes; G1 threshold evaluated; no personal data committed.
- **Skills:** `web-project-brainstorming`, `using-agent-skills`, `spec-driven-development`.

### N6 — Paid-pilot recruitment (G2)

- **Status:** **Template drafted; no offer, price, or commitment.** [`../validation/PILOT_OFFER_AND_LOI_FA.md`](../validation/PILOT_OFFER_AND_LOI_FA.md).
- **Actions:** define scope/terms; obtain ≥3 credible paid commitments.
- **Acceptance:** signed LOI/commitment with price/dates/scope.
- **Skills:** `web-project-brainstorming`, `documentation-and-adrs`.

### N7 — Rule source register and accountant engagement (G4 prep)

- **Status:** **Register and review pack drafted; no official verification and no accountant engaged.** [`../validation/RULE_SOURCE_REGISTER.md`](../validation/RULE_SOURCE_REGISTER.md), [`../validation/ACCOUNTANT_REVIEW_PACK_FA.md`](../validation/ACCOUNTANT_REVIEW_PACK_FA.md), [`../validation/ACCOUNTANT_REVIEW_FORM_FA.md`](../validation/ACCOUNTANT_REVIEW_FORM_FA.md).
- **Actions:** collect 1405 sources; map values; engage two independent accountants; draft rule spec and golden-case inputs; log ambiguities.
- **Acceptance:** every value sourced or `unresolved`; review forms; issue log.
- **Skills:** `spec-driven-development`, `documentation-and-adrs`, `laravel-development-workflow` (domain modeling later).

### N8 — Resolve open decisions

- **Status:** Not started; blocked on N7 evidence.
- **Actions:** housing basis, 30/33, pending bonus, holidays/workweek, national ID, retention, negative net, segregation, bank/portal formats.
- **Acceptance:** each decision recorded with owner/accountant and rationale.
- **Skills:** `architecture`, `documentation-and-adrs`.

### N9 — Phase 2 prototype (only if approved)

- **Status:** **In progress (updated 2026-12-15).** Owner authorized the synthetic prototype; F01/F02/F03/F16 partial slice, attendance F04/F05/F06/F07 partial including administration hardening (close/reopen, void, day correction, overnight, pagination, throttling), auth/RBAC, UI/typography/layout, P2-02b application scope, effective-dated rule packs/company calendar, the 250-employee synthetic fixture with a recorded performance baseline, leave types/entries, a committed Chromium CDP smoke harness, and browser checks exist. W1-PEOPLE-01 (N4k) completes the prototype F01/F02 gaps: guest onboarding, encrypted bank/Sheba, dependents, private documents, checksum/insurance validation and guarded organization deletes. **P2-02b's MySQL 8.4 run remains blocked**; W2 payroll-mechanism branches (`W2-PAY-01/04/08`) are in review, and CSV preview/commit (`W1-IMPORT-01`) and rule-pack admin (`W1-RULES-02`) remain next; P2-05 calculation and P2-06 accountant review not started; N3/N4a and MySQL parity remain open.
- **Prerequisites:** N3/N4a; synthetic data policy; N7 draft pack; explicit confirmation after Phase 0.
- **Actions:** narrow slice per `docs/plans/IMPLEMENTATION_PLAN.md` §4; persistent non-production banner.
- **Acceptance:** accountant feedback; no real PII; no gate claimed passed.
- **Skills:** `laravel-expert`, `laravel-development-workflow`, `test-driven-development`, `build-ui`, `ui-states`, `accessibility-compliance-accessibility-audit`.

### N10 — Phase 3 production MVP (blocked)

- **Prerequisites:** G1, G2, G4 (or documented override).
- **Actions:** vertical increments 3.1–3.6.
- **Acceptance:** per-increment tests, security/a11y review, docs, demo evidence.
- **Skills:** full project set (see `docs/SKILLS_REPORT.md`).

## 2. Parallelization

```
N1 ──┬── N2 (done) ── N3 (local done; VPS pending) ── N4 (local done) ── N4a ── (N9 if approved)
     └── N5 ── N6
          └── N7 ── N8
```

- N3/N4a can run while N5–N8 progress, but no production payroll code.
- N9 must not consume production-build capacity or accept real data.
- N10 waits for gates.

## 3. Do not do

- Do not scaffold payroll features before approval.
- Do not use real employee/national ID/bank/salary data.
- Do not encode 1405 values from memory or assume 1406.
- Do not claim MySQL 8.4 tests from SQLite/MariaDB.
- Do not claim browser/a11y verification without running it.
- Do not add Docker/Redis/React/microservices/V2 features.
- Do not mark gates passed without artifacts.
- Do not weaken tests to get green.
- Do not publish dates before environment and gate evidence exist.

## 4. Skills to discover/load next

| Task | Load first |
|---|---|
| Owner decision/handoff | `using-agent-skills`, `context-engineering` |
| Environment/scaffold | `laravel-development-workflow`, `laravel-expert`, `lint-and-validate` |
| Validation/interviews | `web-project-brainstorming`, `spec-driven-development` |
| Rule spec/ADRs | `documentation-and-adrs`, `architecture` |
| Prototype UI | `build-ui`, `ui-states`, `web-design-system`, `accessibility-compliance-accessibility-audit` |
| Tests | `test-driven-development`, `verification-before-completion` |
| Security | `security-and-hardening`, `laravel-security-audit` |

## 5. Acceptance for “initialization complete”

- [x] Mandatory documents read.
- [x] Repository/environment inspected; gaps recorded.
- [x] Skills discovered, installed, verified.
- [x] Scope, features, roles, workflows, gates documented.
- [x] Stack verified; deviations recorded in ADRs.
- [x] Architecture, frontend, backend, DB, security, UI/UX, testing, deployment documented.
- [x] ADRs, roadmap, implementation plan, validation plan, handoff exist.
- [x] No real application data; no payroll logic.
- [x] No gate claimed passed.
- [x] Environment/skill handoff documented with exact provenance and verification commands.
- [x] Phase 0 local scaffold: Git history, PHP 8.4.28, Laravel 13.46.0, RTL shell, local assets, tests/Pint/audit.
- [~] MySQL 8.4/Apache/VPS parity provisioned and verified.
- [~] Browser/a11y/print verification.
- [~] Fresh-machine rehearsal (N4a).
- [~] Owner approval recorded (Phase 0 start recorded; final Phase 0 acceptance pending).
- [ ] Validation instruments reviewed and used for 15 interviews.
- [ ] Paid pilots / accountant review / support and pricing evidence.

### N4i — Leave types and entries (W1-LEAVE-01; F05 partial)

- **Status:** **Merged as a non-production prototype (2026-12-15).** `leave_types` (company-scoped, `paid_status` default `unspecified`, unique code per company) and `leave_entries` (stored `working_days`, `pending`/`approved`/`rejected`/`cancelled`, `decided_by`/`decided_at`). `LeaveService` computes working days from the company workweek and holidays, rejects zero-working-day/reversed/unconfigured-calendar ranges, blocks overlap with pending/approved entries per employee under a row lock, restricts edit/decision to `pending`, allows cancel on pending/approved with optional audit reason, and writes redacted `leave.*` audit. Routes `/leave`, `/leave/types`, `/leave/entries`, `/leave/entries/{entry}/edit|approve|reject|cancel` with inline `throttle:10,1`. Permissions `leave.view`/`leave.manage`/`leave.approve` (owner all; HR view/manage; accountant view only). Persian RTL list/edit screens, empty states, Jalali dates, filter/pagination.
- **Acceptance evidence:** `tests/Feature/LeaveTest.php` 13 tests / 226 assertions (RED captured first); full suite **149 tests / 999 assertions** on in-memory SQLite and on MariaDB 11.8.10 `kabin_payroll_test` after `migrate:fresh --seed --force` (single-writer lock; **non-parity, not MySQL 8.4**); `vendor/bin/pint --test`; `sh scripts/verify`. Merged `8b8f096` (task `3d5f738`).
- **Not done / next:** leave does **not** mutate attendance punches or flow into payroll totals; no balances/entitlements/accrual, no leave-type edit/deactivate UI, no company-wide staffing caps, no multi-level approval; the company calendar is not effective-dated (P19) so recomputation after a calendar change can alter working days; D-04/D-05 remain pending owner/accountant confirmation; browser smoke not run for `/leave`. `W1-IMPORT-01` and `W1-RULES-02` are next; `W1-ENV-01`/`W1-IMPORT-02` (XLSX) stay blocked on explicit owner approval. No legal leave rule or G4 claim.
- **Do not:** treat `paid_status` as a legal rule; describe leave as affecting payroll in W1; allow decisions on non-pending entries; infer entitlement/accrual values; claim MySQL 8.4 or G4 evidence.
- **Skills used:** `laravel-development-workflow`, `laravel-expert`, `test-driven-development`, `database-design`, `clean-code`, `security-and-hardening`, `build-ui`, `ui-states`, `documentation-and-adrs`, `verification-before-completion`, `lint-and-validate`.

### N4j — Performance baseline at 250 employees (W0-E-03)

- **Status:** **Merged as a measurement record (2026-12-15).** `docs/testing/PERFORMANCE_BASELINE.md` records pre-optimization query counts and wall times on the 250-employee synthetic fixture using throwaway in-process PHPUnit probes against MariaDB 11.8.10 `kabin_payroll` (claims rolled back inside an outer transaction). No production code, route, migration, config, dependency or test changed; no optimization was made.
- **Acceptance evidence:** two read runs (n = 5 each); Run B medians `/employees` 5 queries / 114.2 ms, `/employees?q=آزمون` 5 / 112.9 ms, `/attendance` 2 / 54.7 ms, `/attendance/periods/8` 18 / 573.5 ms (Run A max 1,032.8 ms), `/audit-logs` 3 / 100.5 ms; rolled-back 5,014-audit-row probe 3 / 158.7 ms. Real `AttendanceImportService` 250-row import 6,047.5 ms / 1,261 queries; 5,000-row import 118,131.4 ms / 25,016 queries / 68.5 MB process peak; accepted 5,000 rows (10,000 punches, 5,000 days). `sh scripts/verify` passed (149 tests / 999 assertions, Pint, `composer audit` clean). Merged `1b9cc67` (task commit `5102d07`).
- **Not done / next:** in-process kernel only, single 5,000-row sample, no concurrency/throughput/page-memory or payroll-calculation measurement; MariaDB 11.8.10 only, **not MySQL 8.4**. Draft budgets (D-10) remain unconfirmed — the 5,000-row import is ~2× the draft ≤60 s target and the attendance-period page max exceeded the draft ≤800 ms. Feeds `W4-QA-04`; `W1-IMPORT-01`/`W1-RULES-02` and W2 payroll-mechanism review are next.
- **Do not:** treat this baseline as MySQL 8.4, production p95, or an optimization result; claim `W0-A-01`'s bulk fixture writes as product import throughput; infer legal/payroll values.
- **Skills used:** `laravel-development-workflow`, `test-driven-development`, `verification-before-completion`, `lint-and-validate`.

### N4k — Organization onboarding and employee-file completion (W1-PEOPLE-01; F01/F02 prototype)

- **Status:** **Implemented on lane/W1-PEOPLE-01 (non-production prototype, 2026-12-15); owner review pending.** Guest `/onboarding` creates a company (unique `national_id` and `registration_no`), default `HQ` branch and owner user in one transaction with `company.onboarded` audit; organization branch/department/position deletes are restricted when referenced and audited; national-ID structural check digit, 8-digit per-company unique insurance number, encrypted bank account/Sheba with blind indexes and last4; dependents with optional encrypted national ID; private `local`-disk documents with content-detected MIME, ≤5 MB and authorized download. Persian RTL UI and audit allowlists updated. See ADR-019.
- **Acceptance evidence:** 7 new test files **48 tests / 344 assertions** (`CompanyOnboardingTest`, `OrganizationDeletionTest`, `EmployeeValidationTest`, `EmployeeBankTest`, `DependentTest`, `DocumentTest`, `SupportValidationTest`); targeted **12 tests / 123 assertions** for onboarding/restricted deletes; latest full working-tree suite **218 tests / 1,581 assertions** on in-memory SQLite (includes 6 parallel-lane dashboard-progress tests); fresh SQLite schema **38 tables / 24 migrations**; `vendor/bin/pint --test` passes. Latest `sh scripts/verify` passed assets, typography, G1-template and dev-service checks, PHPUnit and Pint, but **failed at `composer audit`** (27 advisories affecting 6 Symfony packages, published 2026-12-16; `composer.lock` unchanged; open repository-wide dependency issue E23). MariaDB 11.8.10 was **not rerun** for the five new migrations; **not MySQL 8.4 evidence**.
- **Not done / next:** formal national-ID/insurance legal validation rules remain unresolved (`R-1405-017`/L8); org-delete limits are application-level because FKs are `nullOnDelete`; no company/document delete route, no dependent cap, no virus scan, no onboarding email verification/invitation; Symfony dependency advisories (audit red) require a separate reviewed update; rerun on MariaDB 11.8.10/MySQL 8.4 when available. Owner review of ADR-019; no gate claim.
- **Do not:** treat the structural checksum as identity/legal verification; store raw PII in audit/logs/lists; expose document files publicly; enable document deletion without an approved retention policy; claim parity evidence from SQLite.
