# Completed Tasks

**Scope:** Initialization session (2026-12-13)  
**Rule:** Only work with evidence is listed. Planned work is not “completed”.

---

## 2026-12-13 — Project initialization

| # | Task | Evidence | Status |
|---:|---|---|---|
| 1 | Read `AGENTS.md`, `OPENCODE_MASTER_PROMPT_HRM.md`, and complete `FINAL_REPORT_FA.md` | Documents read; report has 1,073 lines / 13 sections | Done |
| 2 | Inspected repository and environment | No app/code/migrations/tests; Alpine 3.25; no PHP/Composer/MySQL/Apache/Python/Chromium | Done |
| 3 | Identified missing supporting files | `research/`, `data/*.csv`, `report/FINAL_REPORT_FA.md`, `CHANGELOG.md` absent | Done |
| 4 | Inventoried existing skills | `animate`, `design-taste-frontend`, `find-skills`, `impeccable`; frontmatter read | Done |
| 5 | Inspected GitHub skill repository | HTTP 200; `main`; MIT; ~56k tree entries; 3,370 top-level skills; 3,475 index records | Done |
| 6 | Staged and reviewed candidate skills | 28 staged folders; `SKILL.md` and scripts inspected; no malicious execution | Done |
| 7 | Installed 26 relevant skills | `/root/.agents/skills`; no overwrite; 30 total dirs | Done |
| 8 | Verified skill discovery | `architecture` loaded via OpenCode `skill` tool; skills appear in session list | Done |
| 9 | Verified stack versions | Packagist, laravel.com, endoflife.date, npm registry (2026-12-13) | Done |
| 10 | Created `README.md` | Repository index, gates, stack, safety notice | Done |
| 11 | Created `PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md` | Full plan; scope, architecture, stack, security, UI, testing, roadmap, gates | Done |
| 12 | Created product/requirements/architecture/stack docs | `docs/PROJECT_OVERVIEW.md`, `REQUIREMENTS.md`, `ARCHITECTURE.md`, `TECH_STACK.md` | Done |
| 13 | Created security/UI/database/testing docs | `docs/SECURITY.md`, `UI_UX_GUIDELINES.md`, `database/DATABASE_SCHEMA.md`, `testing/TEST_STRATEGY.md` | Done |
| 14 | Created plans/validation/API docs | `docs/plans/ROADMAP.md`, `IMPLEMENTATION_PLAN.md`, `validation/VALIDATION_PLAN.md`, `api/API_REFERENCE.md` | Done |
| 15 | Created ADRs 001–009 | `docs/decisions/` | Done |
| 16 | Created skill installation report | `docs/SKILLS_REPORT.md` | Done |
| 17 | Created handoff docs | `CURRENT_STATE.md`, `COMPLETED_TASKS.md`, `KNOWN_ISSUES.md`, `NEXT_STEPS.md` | Done |
| 18 | Created changelog entry | `CHANGELOG.md` | Done |

## 2026-12-13 — Fresh-container environment re-verification

| # | Task | Evidence | Status |
|---:|---|---|---|
| 19 | Confirmed repository documents survived the container reset | File listing; required sources present | Done |
| 20 | Reinstalled 30 pinned skills into `/root/.agents/skills` | AAS `a947cc0` (26) + 4 external pinned commits; guarded installers | Done |
| 21 | Verified skill integrity and names | `manifest verified: 30 skills`; `all frontmatter names match` | Done |
| 22 | Re-checked toolchain | OpenCode 2.5.1, Node 26.15.0, Git 2.56.1, Python 3.14.11, jq 1.8.2; no Chromium/Playwright/PHP/Composer/MySQL/Apache | Done |
| 23 | Corrected environment documentation | Handoff §1, `CURRENT_STATE.md` §14, `KNOWN_ISSUES.md`, `TECH_STACK.md`, ADR-007, `SKILLS_REPORT.md`, `ENVIRONMENT_SETUP_REPORT.md`, README | Done |
| 24 | Confirmed no application code or gate evidence was created | Repository inspection; all gates still open | Done |

**Not done in this re-verification:** Chromium/Playwright installation, browser smoke test, PHP/MySQL/Apache provisioning, Git initialization, Laravel scaffold, application tests, validation interviews/pilots, and any gate claim. No application code changed.

## What was explicitly not done (fresh-container re-verification, later superseded by Phase 0)

- No Laravel scaffold, application code, migrations, models, controllers, or views.
- No database creation or migration.
- No tests run (none exist).
- No browser/E2E/accessibility/performance testing.
- No real employee or payroll data.
- No statutory submission.
- No validation gate passed.
- No Git repository initialized.
- No production deployment.

## 2026-12-13 — Phase 1 validation assets (drafts)

| # | Task | Evidence | Status |
|---:|---|---|---|
| 25 | Recorded the owner's N1 decisions | [`../validation/OWNER_DECISION_2026-12-13.md`](../validation/OWNER_DECISION_2026-12-13.md): validation assets first; Linux VM/VPS target; Phase 2 only after Phase 0; Phase 0 pending | Done |
| 26 | Drafted the Persian G1 interview kit | [`../validation/INTERVIEW_KIT_FA.md`](../validation/INTERVIEW_KIT_FA.md): consent/screening/15 questions/probes/ranking/notes | Draft; not piloted |
| 27 | Drafted the consent form | [`../validation/CONSENT_FORM_FA.md`](../validation/CONSENT_FORM_FA.md) | Draft; legal review pending |
| 28 | Drafted P01–P25 coding and G1 rules | [`../validation/PAIN_CODING_RUBRIC_FA.md`](../validation/PAIN_CODING_RUBRIC_FA.md): primary P01/P03/P04; sensitivity P02/P07/P08/P10/P11; print-ready [`../validation/PAIN_CARDS_FA.md`](../validation/PAIN_CARDS_FA.md) | Draft; zero interviews |
| 29 | Drafted the 1405 rule-source register | [`../validation/RULE_SOURCE_REGISTER.md`](../validation/RULE_SOURCE_REGISTER.md): 20 rules; statuses `LAW_TEXT`/`REPORTED`/`PENDING`/`UNRESOLVED`; zero `APPROVED` | Draft; no official verification |
| 30 | Drafted the paid-pilot offer/LOI | [`../validation/PILOT_OFFER_AND_LOI_FA.md`](../validation/PILOT_OFFER_AND_LOI_FA.md) | Draft; price blank; no offer |
| 31 | Drafted the accountant review pack/form | [`../validation/ACCOUNTANT_REVIEW_PACK_FA.md`](../validation/ACCOUNTANT_REVIEW_PACK_FA.md), [`../validation/ACCOUNTANT_REVIEW_FORM_FA.md`](../validation/ACCOUNTANT_REVIEW_FORM_FA.md) | Draft; no reviewer |
| 32 | Updated the validation plan, handoff, changelog and README | Broken-link/code-fence check; see changelog | Done |
| 33 | Added Phase 0 completion template and N4a rehearsal requirements | [`PHASE0_COMPLETION_TEMPLATE.md`](PHASE0_COMPLETION_TEMPLATE.md); `NEXT_STEPS.md` N4a; `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §6/§10; `KNOWN_ISSUES.md` E10–E12 | Done |

**Not done:** interviews, consent records, G1 coding, paid commitments, LOI signatures, official source verification, accountant engagement/reviews, parallel runs, support drill, pricing acceptance, application code, Git init, environment provisioning. No gate moved.

## 2026-12-13 — Phase 0 local scaffold (authorized)

Owner authorization: `docs/validation/OWNER_DECISION_2026-12-13.md` §3.1. Evidence: `docs/handoff/PHASE0_COMPLETION.md`.

| # | Task | Evidence | Status |
|---:|---|---|---|
| 34 | Installed PHP 8.4.28 with required extensions and Composer 2.11.4 PHAR | `php -v`, `php -m`, `composer check-platform-reqs` | Done |
| 35 | Enabled Alpine `community`; installed Git 2.56.1 and Bash 5.3.9 | `git --version`, `bash --version` | Done |
| 36 | Scaffolded Laravel 13.46.0 with lock file | Scaffold commit `6e9980a`; `php artisan --version` | Done |
| 37 | Set locale `fa`, timezone UTC, MySQL-target `.env.example`, git-ignored `.env` | `.env.example`, `config/app.php`, `php artisan about` | Done |
| 38 | Vendored Bootstrap RTL 5.3.9, Vazirmatn 33.0.3, Alpine 3.17.6, Chart.js 4.6.3 with licenses | `public/vendor/`; no CDN URL in rendered HTML | Done |
| 39 | Built Persian RTL layout, status page, and 403/404/419/500/503 error shells | `resources/views/`; HTTP smoke 200/404 | Done |
| 40 | Added design tokens, focus-visible, reduced-motion, print, responsive table CSS | `public/css/app.css` | Done |
| 41 | Added PHPUnit shell tests and `scripts/verify` | 4 tests / 16 assertions pass; Pint passes; audit clean | Done |
| 42 | Committed the scaffold without overwriting project docs | `git log`: `6e9980a`; clean tree | Done |
| 43 | Restored 30 pinned skills and verified the manifest | `verified=30 mismatched=0 missing=0` | Done |
| 44 | Created `PHASE0_COMPLETION.md` with actual outputs and explicit gaps | MySQL/Apache/browser/N4a marked not done | Partial |
| 45 | Updated handoff, roadmap, implementation plan, stack, ADRs, README, changelog | This docs commit | Done |
| 46 | Installed local Apache 2.4.72 + mod_php and served the shell | `Server: Apache/2.4.72`; `/` 200; assets 200; 404 shell; no CDN | Done (local only) |
| 47 | Fixed local SQLite session-write permission failure under Apache | Initial 500 `readonly database`; after `root:apache` + group write, `/` 200 | Done (local only) |
| 48 | Ran temporary MariaDB 11.8.10 migration compatibility smoke | `migrate:fresh` passed; 9 tables; charset/timezone recorded; package removed afterwards | Done (not parity) |
| 49 | Added the Phase 1 execution checklist | [`../validation/PHASE1_EXECUTION_CHECKLIST.md`](../validation/PHASE1_EXECUTION_CHECKLIST.md): protocol lock, roles, 15-interview quota, 5-week plan, per-interview workflow, G1 calculation, exit criteria | Draft; 0/15 interviews |
| 50 | Added G1 tracker and coding-sheet templates | [`../validation/G1_TRACKER.tsv`](../validation/G1_TRACKER.tsv), [`../validation/G1_CODING_SHEET.csv`](../validation/G1_CODING_SHEET.csv): 15 empty slots; company key; companion-code and evidence columns | Empty templates; no data |
| 51 | Ran a synthetic interview/coding dry run and applied findings | [`../validation/MOCK_INTERVIEW_DRY_RUN_FA.md`](../validation/MOCK_INTERVIEW_DRY_RUN_FA.md): 2 fabricated cases; D1–D7 findings; **not evidence** | Complete; instruments revised |
| 52 | Revised interview kit, consent form, and coding rubric to v0.2 | Added companion-code field, protocol lock, data-controller/retention fields, access/correction rights, oral-consent text, amendment log | Done; legal owner review pending |
| 53 | Added `scripts/g1-count` for reproducible G1 counting | Dedupes by company, requires valid+consent+three top pains, recomputes hits from P01/P03/P04, flags `g1_hit` mismatches | Tested on synthetic TSV only; no real data |
| 54 | Installed and ran MariaDB 11.8.10 on `127.0.0.1:3306` | `utf8mb4_unicode_ci`, UTC, strict mode; `kabin_payroll`; loopback only; password only in `.env` | Done (not MySQL 8.4) |
| 55 | Ran framework migrations and DB session test on MariaDB | 9 tables; Apache request wrote a `sessions` row; Laravel log empty | Done |
| 56 | Added `scripts/dev-services` and verify checks | `start`/`stop`/`restart`/`status`; syntax/executable checks in `scripts/verify` | Done |
| 57 | Added ADR-011 and updated environment/handoff docs | Records owner-directed Alpine host, MariaDB substitution, tmpfs risk, and remaining parity gaps | Done |

**Not done in Phase 1 prep:** real interviews, signed consent records, coded data, second review, G1 result. No gate moved.

**Not done in Phase 0:** MySQL 8.4 provisioning/migrations, Apache/PHP-FPM, TLS, browser/keyboard/screen-reader/contrast/zoom checks, queue/scheduler/backup exercise, N4a rehearsal, license decision, and all payroll/domain work. No gate moved.

## 2026-12-13 — Layout, spacing and responsive pass (prototype)

| # | Task | Evidence | Status |
|---:|---|---|---|
| 58 | Loaded and applied the ten required layout/design skills before editing | `ckw-design`, `better-layout`, `design-spatial`, `design-system`, `unslop-ui`, `better-typography`, `better-ui`, `better-accessibility`, `design-taste-frontend`, `redesign-existing-projects` loaded via the native skill tool | Done |
| 59 | Audited the existing layout and presented a phased plan | Shell, grids, tables, forms, dashboard, auth, RTL and breakpoint findings; plan approved by the owner | Done |
| 60 | Unified the shell alignment and drawer behaviour | `.topbar__inner`/`.app-footer__inner`/`.app-main` share max-width + padding; `100dvh`; closed drawer has no shadow/pointer events; scroll lock; `inert`; focus move/return; static toggle label | Done |
| 61 | Moved organization/audit editing to full-width `:target` rows | 7 editor rows + 3 add panels on `/organization`; audit change detail rows with `json-view`; `colspan` 5/3/3/5; close links resolve to table titles | Done |
| 62 | Replaced inline layout styles with shared modifiers | Nine views cleaned; only the dynamic progress-bar width remains inline; 0 non-dynamic inline styles across ten rendered pages | Done |
| 63 | Fixed RTL and mobile table behaviour | `td.ltr`/`dd.ltr` → inner `.ltr` spans; stacked records at ≤760 px with the first cell as the record heading | Done |
| 64 | Wrote the responsive contract | 1399/1280/1180/1023/760/560/480/420/360 px; logical properties only; no `100vw`; `overflow-x: clip` | Done |
| 65 | Verified statically | 31 tests / 116 assertions; Pint; `sh scripts/verify`; 10 pages HTTP 200; 0 structural errors, 0 duplicate ids, 0 nameless buttons, 0 unlabelled inputs, 0 unresolved classes | Done |
| 66 | Recorded the pass | `docs/testing/LAYOUT_VERIFICATION.md`, ADR-014, `DESIGN.md` §3/§5/§9, `UI_UX_GUIDELINES.md` §5, handoff docs, changelog | Done |
| 67 | Browser verification (screenshots, `scrollWidth` gate, drawer, keyboard, print) | **Passed 2026-12-14** — Chromium 158 + playwright-core: 0 overflow at 390/768/1024/1440/720 px; drawer focus/Escape/overlay/`inert`/scroll-lock; full-width `:target` rows; print hides chrome; 0 console errors | Done |
| 68 | Fixed two CSS specificity defects found in the browser | `.sidebar .sidebar__close` (drawer close button was never displayed) and `.topbar .menu-button` (hamburger/close visible at ≥1024 px); re-verified at 390–1440 px | Done |
| 69 | Restored the local stack and port 8080 | Reinstalled Apache 2.4.72 + PHP 8.4.28 (mod_php) + MariaDB 11.8.10; `Listen 8080` + port 80; `skip-networking` removed for loopback; DB reseeded; `.env` group-readable by `apache`; services added to runlevel `default` | Done |

**Not done in the layout pass:** no controller, policy, migration, route, model, validation, authorization, audit, or payroll change. No business rule was touched.

## 2026-12-14 — Contracts, allowance values and effective-dated salary changes (F03, prototype)

| # | Task | Evidence | Status |
|---:|---|---|---|
| 70 | Added four migrations for `contracts`, `allowance_types`, `contract_allowances`, `salary_changes` | `database/migrations/2026_12_14_0001*`–`0004*`; applied on MariaDB 11.8.10 | Done |
| 71 | Added models, relations, factories, and effective-date resolution | `Contract::baseSalaryOn()`, `ContractService`, four factories; 19 feature tests | Done |
| 72 | Enforced contract rules | Start/end validation; per-employee overlap blocked for non-cancelled contracts inside a row-locked transaction; zero-gap allowed; contract number unique per company; base salary immutable via update | Done |
| 73 | Added allowance types and values | Effective-dated `allowance_types` (`fixed`/`percent`; `formula` rejected); code/mode/window immutable; `contract_allowances` require one value mode, `effective_from`, and non-empty `source`; same-type overlap blocked | Done |
| 74 | Added approved effective-dated salary changes | `owner`-only `contracts.approve`; reason/approver required; forward-only date inside contract; unique date per contract; append-only old/new snapshots; no update/delete routes | Done |
| 75 | Added authorization and audit | `contracts.view/manage/approve`, `allowances.view/manage`; record-level company checks; seven allowlisted audit actions; cross-tenant 404 | Done |
| 76 | Built Persian RTL screens | Employee contracts section; contract create/edit/show; allowance add/edit panel; salary-change form/history; allowance-type settings; shared inline editor | Done |
| 77 | Extended synthetic demo data | Six contracts, `SYN-HOUSING`/`SYN-HARDSHIP` types, allowance values, one salary change; labelled synthetic/non-legal; idempotent re-run | Done |
| 78 | Ran tests, style, verification, migrations and seeding | 50 tests / 209 assertions; Pint; `sh scripts/verify`; four migrations; both seeders run twice without duplicates | Done |
| 79 | Browser-checked the new screens and roles | Chromium 158: owner/HR/accountant visibility; inline add/edit focus + `Escape`; 0 horizontal overflow on five pages at 390/768/1024/1440 px; 0 console errors; screenshots inspected | Done |
| 80 | Recorded F03 decisions and trade-offs | [`../decisions/ADR-015-contracts-and-effective-dated-pay.md`](../decisions/ADR-015-contracts-and-effective-dated-pay.md); requirements, schema, plan, roadmap, handoff and README updated | Done |

**Not done in F03:** payroll runs/payslips (payslip immutability not end-to-end testable), backdated correction workflow, database-level overlap exclusion, legal allowance catalogue, P2-02b hardening (user admin/password reset, read-only auditor, dedicated hash key, MySQL 8.4 run). No gate moved.

## 2026-12-14 — Identity and organization hardening (P2-02b, prototype application scope)

| # | Task | Evidence | Status |
|---:|---|---|---|
| 81 | Added enumeration-resistant password reset | Forgot/reset routes with `throttle:5,1`; generic response for sent/unknown and broker-throttled requests, uniform `429` from route throttling; Laravel broker single-use/expiring token; Persian notification; weak/mismatched passwords do not consume token; invalid/expired token Persian error | Done |
| 82 | Revoked sessions and audited credential events | Successful reset rotates `remember_token`, deletes `sessions` rows, writes `auth.password_reset`; request writes `auth.password_reset_requested`; audit payloads contain no credentials | Done |
| 83 | Added owner-only user administration | `/settings/users` list/create/deactivate/activate; `users.view`/`users.manage` only for owner; role allowlist; Persian validation; email normalized before uniqueness check; 12+ character password with letters/numbers/symbols; `user.created` audit | Done |
| 84 | Enforced organization/self/last-owner safeguards | `UserPolicy` same-company/non-self checks; controller refuses deactivating last active owner; deactivation suspends, clears remember token, deletes sessions; activation restores access; both audited | Done |
| 85 | Hardened login/session behavior | Email normalized to lowercase/trim for login, password-reset requests, and user creation (before uniqueness); suspended user with an existing session logged out on next request; created user can log in with assigned password | Done |
| 86 | Added read-only accountant audit access | `accountant` gets `audit.view`; no write permissions/users access; own-company audit read tested; sensitive-screen write denial tested; HR still denied audit | Done |
| 87 | Added dedicated national-ID hash key | `NationalIdHashKey` + `config/privacy.php`; configured key wins; local/testing APP_KEY fallback only; staging/production/blank keys fail closed; tests cover stability, precedence, fallback, fail-closed | Done |
| 88 | Made test config self-contained | `phpunit.xml` deterministic non-secret `APP_KEY` and `NATIONAL_ID_HASH_KEY`; `.env.example` documents generation/stability/fail-closed rule | Done |
| 89 | Ran tests, style, verification, MariaDB non-parity run, and browser checks | 76 tests / 390 assertions on SQLite; same suite 76/390 on separate MariaDB 11.8.10 `kabin_payroll_test` (24 tables, non-parity); Pint; `sh scripts/verify`; browser pass for forgot/reset, users list/create, accountant audit at 390/768/1024/1440 px with 0 overflow/console errors | Done |
| 90 | Recorded decisions and the MySQL 8.4 gap | ADR-016; [`../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md); plan/security/schema/requirements/README/handoff updated | Done |
| 91 | Attempted MySQL 8.4 verification | **Blocked** — host has MariaDB 11.8.10 only; `apk search mysql-server/mysqld` returned no package, no Docker/Podman, no MySQL 8.4 binary. No MySQL 8.4 result is claimed; P2-02b acceptance remains open | Blocked |

**Not done in P2-02b:** MySQL 8.4 test/migration run, real reset-email delivery, user edit/role-change/delete/admin-initiated password reset, and time-boxed support access. The accountant role remains read-only by design. No gate moved.

**Commit:** `86ccdfe` (`feat: add identity hardening and read-only audit access`). Pre-existing untracked `.opencode/` and `install-*.sh` files were not committed.

## 2026-12-14 — Attendance CSV import, Jalali periods, correction queue and preflight (P2-04; F04/F05/F06/F07 partial)

| # | Task | Evidence | Status |
|---:|---|---|---|
| 92 | Added four time/attendance migrations | `2026_12_14_000500_create_time_tables.php`: `pay_periods`, `attendance_import_batches`, `attendance_punches`, `attendance_days`; applied on MariaDB 11.8.10 | Done |
| 93 | Added Jalali period creation and month bounds | `Jalali::monthBounds()` derives Gregorian start/end/day count from Verta; unique `(company_id, year_jalali, month_jalali)`; Esfand leap length tested; `attendance.period_created` audit | Done |
| 94 | Added strict CSV import and duplicate protection | Exact `employee_no,work_date,check_in,check_out` header; UTF-8/BOM; 2 MB/5,000 rows; Jalali dates/digits; per-row Persian errors; all-or-nothing rows; file SHA-256 and punch semantic dedupe; 250-row test | Done |
| 95 | Added pending-punch correction queue | Unknown employee rows stored pending (not dropped); assign/exclude with mandatory reason, same-company check, duplicate check, closed-period refusal, day rebuild, append-only audit | Done |
| 96 | Added derived attendance days and canonical time handling | `first_in_at`/`last_out_at`, `punch_count`, `complete`/`incomplete`; rebuild after import/resolve; local `work_date` + UTC `punch_at`; verified 08:00 Asia/Tehran = 04:30 UTC | Done |
| 97 | Added attendance-completeness preflight | Blocks on latest-batch rejected rows, pending punches, no attendance; warns on incomplete days/active employees without days; stable codes/counts; explicitly not payroll/legal validation | Done |
| 98 | Added policies, permissions and Persian RTL screens | Owner/HR `attendance.view`+`attendance.manage`; accountant view-only; company equality; no delete; period list/create/show, import, template, correction queue, batches and daily table | Done |
| 99 | Extended synthetic demo data | One 1405/08 period, 40 days, 80 punches, one batch via the real import service for four active demo employees; suspended/terminated excluded; idempotent | Done |
| 100 | Added automated coverage | `AttendanceTest.php` 13 tests / 108 assertions; full suite 89 tests / 498 assertions on SQLite and on separate MariaDB 11.8.10 `kabin_payroll_test` (28 tables, non-parity) | Done |
| 101 | Ran style, verification and browser checks | Pint; `sh scripts/verify`; local migrate/seed; Chromium 158 HR index/show + accountant read-only show at 390/768/1024/1440 px with 0 overflow/console errors | Done |
| 102 | Recorded attendance decisions and evidence | ADR-017; [`../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md); requirements, schema, plan, roadmap, security, test strategy, README, changelog and handoff updated | Done |

**Not done in P2-04:** MySQL 8.4 parity run; period-close UI; batch void/supersede and historical-batch reconciliation; leave entries (F05); holidays/workweek/working days (F07); accepted-day correction/overnight shifts/bulk resolution (F06); Excel/column mapping/preview and formula-injection handling (F04 remainder); payroll-lock/preflight integration; day pagination beyond 120 rows; import route throttling. No payroll calculation, legal value or gate was added.

**Commit:** `5d01f27` (`feat: add attendance import, Jalali periods and preflight`) plus this follow-up documentation note. Pre-existing untracked `.opencode/` and `install-*.sh` files were not committed.

## 2026-12-14 — Attendance administration hardening (P2-04a; F04/F05/F06/F07 partial)

| # | Task | Evidence | Status |
|---:|---|---|---|
| 103 | Added administration migration | `2026_12_14_000600_create_attendance_administration_tables.php`: batch `voided_at`/`voided_by`/`void_reason` + index, append-only `attendance_day_corrections`, `attendance_days.attendance_day_correction_id`; applied on MariaDB 11.8.10 | Done |
| 104 | Added audited period close/reopen | Close requires `attendance.manage`, same company and a ready preflight, re-checked under a row lock; reopen requires a 5–200 character reason; audit `attendance.period_closed`/`period_reopened`; closed periods refuse import/resolve/void/correct | Done |
| 105 | Added batch void without deletion | Reason required; one-time only; refused after close; sets void metadata; excludes batch from preflight/pending/aggregation; rebuilds affected days inside the transaction; pending punches remain historical but cannot be resolved; audit `attendance.batch_voided` | Done |
| 106 | Added append-only accepted-day correction | `POST /attendance/periods/{period}/days/{day}/correct`; 24-hour first-in/last-out + reason; new `attendance_day_corrections` row; day points at latest correction; corrected times survive later imports and batch void; audit `attendance.day_corrected` | Done |
| 107 | Added overnight-shift semantics | `check_out < check_in` stores the out punch on the next local day with the shift's `work_date`; equal times rejected; completeness compares UTC instants; no shift/overtime/night-pay rule inferred | Done |
| 108 | Added day pagination and write throttling | Days paginate at 50 with stable totals; named per-user limiters import 10/min, resolve 30/min, admin 20/min; Persian 429 page | Done |
| 109 | Extended UI and authorization | Management card, close/reopen forms, void/correction disclosures, corrected badges, pagination and overnight marker; `AttendanceDayPolicy`, policy `close`/`reopen`/`void`; owner/HR manage, accountant read-only; cross-company 404 | Done |
| 110 | Added automated coverage | `AttendanceAdministrationTest.php` 17 tests / 176 assertions; existing `AttendanceTest.php` (13/108) green; full suite 106 tests / 674 assertions on SQLite and on separate MariaDB 11.8.10 `kabin_payroll_test` (29 tables, non-parity) | Done |
| 111 | Ran style, verification and browser checks | Pint; `sh scripts/verify`; local migration; Chromium 158 open/closed/reopened HR states and accountant read-only at 390/768/1024/1440 px with 0 overflow/console errors | Done |
| 112 | Recorded decisions and evidence | ADR-018; [`../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md); requirements, schema, API, security, test strategy, implementation plan, roadmap, README, changelog and handoff updated | Done |

**Not done in P2-04a:** MySQL 8.4 parity; batch restore/supersede (identical voided bytes/punches remain reserved); correction reversal; individual/bulk punch correction; leave; holidays/workweek; Excel preview; payroll lock; throttling monitoring; maximum shift/break/overtime/night-pay rules. No payroll calculation, legal value or gate was added.

**Commit:** `c0230ef` (`feat: add attendance administration hardening`) plus this follow-up documentation note. Pre-existing untracked `.opencode/` and `install-*.sh` files were not committed.

## 2026-12-15 — Repeatable Chromium CDP smoke harness (W0-E-04)

| # | Task | Evidence | Status |
|---:|---|---|---|
| 113 | Added zero-dependency CDP smoke harness | `scripts/qa/smoke.mjs` uses Node 26 built-ins only; launches `/usr/bin/chromium` with `--headless=new --remote-debugging-port=0` + temp profile, reads `DevToolsActivePort`, drives the page via CDP, optionally signs in, waits for `Page.loadEventFired`, asserts `h1`/pathname/document-ready/every `--expect`, writes screenshot + `summary.json`, exits `0`/`1`; no npm/`package.json`/Playwright | Done |
| 114 | Added atomic shared browser lock and cleanup | `storage/framework/locks/browser.lock` created with `O_EXCL` in the main checkout (resolved via git common dir), shared across worktrees, released in `finally`; pre-existing lock untouched; graceful `Browser.close` then signal fallback; password never written to summary/output | Done |
| 115 | Documented options, semantics and verification | `scripts/qa/README.md`, `docs/testing/BROWSER_SMOKE.md`; healthy page exit 0, `console.error()`/uncaught exception/missing text/HTTP 404/wrong password/unauthenticated redirect/held lock exit 1, `--help` exit 0; Chromium 159 detection gap closed by also collecting `Runtime.consoleAPICalled` error/assert entries | Done |
| 116 | Merged and integrated | Task commit `b4a0ee0` (`feat(qa): add Chromium CDP smoke harness [W0-E-04]`), merged `--no-ff` as `7d0a04e`; L0 `.gitignore` hygiene `a35f1ea` ignores `/storage/qa/` and `/storage/framework/locks/`; post-merge smoke on `main` `/dashboard` exit 0 (4/4 assertions, 5.69 s); `sh scripts/verify` passed (136 tests / 773 assertions, Pint, `composer audit` clean); lock released, no live Chromium, worktree removed | Done |

**Not done in W0-E-04:** no PHPUnit tests or new product code (command-level harness); no full E2E or visual-regression suite; no Playwright/npm dependency; no MySQL 8.4 run (smoke ran against the local MariaDB 11.8.10 stack, non-parity). Generated `storage/qa/` output is ignored and not tracked. Pre-existing untracked `.opencode/` and `install-*.sh` files were not committed.

**Commits:** `b4a0ee0` (task), `7d0a04e` (merge), `a35f1ea` (L0 ignore hygiene).

## Verification notes

- Documentation existence verified via filesystem listing.
- Skill count and frontmatter names verified via shell listing.
- `architecture` skill load verified via native tool.
- Version claims verified against sources on 2026-12-13; no claim that they remain current later.
- No command output was fabricated; unrun checks are reported as unrun.
- 2026-12-13 Phase 1 prep check: 51 Markdown files (excluding `vendor/`) had no broken relative links and balanced code fences; `G1_TRACKER.tsv` and `G1_CODING_SHEET.csv` have 17 fields per row. This checks formatting only, not content accuracy or legal validity.
- 2026-12-13 owner-directed runtime check: MariaDB `11.8.10-MariaDB`, `utf8mb4`, `utf8mb4_unicode_ci`, `+00:00`; `php artisan migrate:status` shows 3 migrations / 9 tables; `curl /` → 200; `sessions` row written; `storage/logs/laravel.log` 0 bytes; root@localhost uses `unix_socket`; TCP root login denied; `scripts/dev-services status` → both up.
- 2026-12-14 F03 check: `php artisan test` 50/50 (209 assertions), `./vendor/bin/pint` passed, `sh scripts/verify` all checks passed; four F03 migrations applied on MariaDB 11.8.10; `DemoDataSeeder` run twice with no duplicate rows; browser pass (Chromium 158) 0 overflow and 0 console errors on five pages at four widths. No legal value was added.
- 2026-12-14 P2-02b check: `php artisan test` 76/76 (390 assertions), `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test` 76/76 (390 assertions) on MariaDB 11.8.10 (non-parity), Pint passed, `sh scripts/verify` passed; `RolesAndPermissionsSeeder` re-run; Chromium 158 browser pass verified forgot/reset, owner user list/create, and accountant read-only audit at 390/768/1024/1440 px with 0 overflow/console errors. **MySQL 8.4 was not run**; see [`../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md).
- 2026-12-14 P2-04 check: `php artisan test` 89/89 (498 assertions), `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test` 89/89 (498 assertions) on MariaDB 11.8.10 (28 tables, non-parity), Pint passed, `sh scripts/verify` passed; local `kabin_payroll` migrated/seeded with 1 period, 40 days, 80 punches, 1 batch; Chromium 158 attendance browser pass at 390/768/1024/1440 px with 0 overflow/console errors. **MySQL 8.4 was not run**; see [`../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md).
- 2026-12-14 P2-04a check: `php artisan test` 106/106 (674 assertions), `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test` 106/106 (674 assertions) on MariaDB 11.8.10 (29 tables, non-parity), Pint passed, `sh scripts/verify` passed; local `kabin_payroll` migrated with `2026_12_14_000600`; Chromium 158 open/closed/reopened HR states and accountant read-only pass at 390/768/1024/1440 px with 0 overflow/console errors; close/reopen were exercised through the rendered forms and left audited, period open. **MySQL 8.4 was not run**; see [`../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md).
- 2026-12-15 W1-RULES-01: effective-dated `rule_packs`/`rule_values`, `RulePackRegistry`, `RulePackResolver`, synthetic-pack production guard and checksum; 12 tests / 27 assertions; full suite 122/723; Pint; `sh scripts/verify`; MariaDB 11.8.10 `kabin_payroll_test` full suite. Merged `abfa8c4`. No legal value or G4 claim.
- 2026-12-15 W1-HOLIDAY-01: `holidays`/`workweek_days`, `WorkingDayCalculator` (workweek + holiday override, 366-day and reversed-range guards), Jalali holiday input with canonical storage, RTL holiday/workweek screens, `time.view`/`time.manage`, audit `holiday.created`/`holiday.deleted`/`workweek.updated`; 14 tests / 50 assertions; full suite 136/773 on SQLite and MariaDB 11.8.10 `kabin_payroll_test` (non-parity); Pint; `sh scripts/verify`. Merged `16a8bac`. No official calendar or legal value.
- 2026-12-15 W0-A-01: guarded idempotent `PerformanceSeeder` creating 1 synthetic company (`national_id = 99999999999`), 3 branches, 6 departments, 12 positions, 250 employees, 250 contracts, 250 salary changes, 2 synthetic allowance types, 500 contract allowances, one open 1405/09 period, 2 import batches, 15,000 punches and 7,500 complete days; bulk attendance writes instead of the import service (259–269 s → 10.21 s / 19.04 s on MariaDB 11.8.10 `kabin_payroll`); staging guard refused with exit 1 and zero rows. No tests added; full suite 136/773 and `sh scripts/verify` pass on `main`; merged `f9c7530` (task commit `1d46cd5`). Fixture-only, not a throughput benchmark; `migrate:fresh` not run on `kabin_payroll`; not MySQL 8.4.
- 2026-12-15 W0-E-04: committed zero-dependency Chromium CDP smoke harness `scripts/qa/smoke.mjs` with atomic shared browser lock, screenshot + JSON summary under ignored `storage/qa/`, exit 0/1 semantics; Chromium 159.0.8154.58 also collects `Runtime.consoleAPICalled` error/assert entries because `console.error()` did not surface via `Log.entryAdded`. Healthy demo `/dashboard` and `/employees` exit 0; console-error/uncaught/missing-text/404/wrong-password/unauthenticated/held-lock cases exit 1; `--help` exit 0. No tests added; `sh scripts/verify` and post-merge `/dashboard` smoke passed on `main`; merged `7d0a04e` (task commit `b4a0ee0`), ignore hygiene `a35f1ea`. Smoke gate only, not full E2E/visual regression; MariaDB 11.8.10 non-parity, not MySQL 8.4.
- No interview, LOI, accountant form, or gate evidence was produced; those remain **not run**.
- 2026-12-15 W0-E-03: `docs/testing/PERFORMANCE_BASELINE.md` records pre-optimization in-process PHPUnit probe measurements on MariaDB 11.8.10 `kabin_payroll` at the 250-employee fixture (n = 5, two read runs; Run B medians `/employees` 5 queries / 114.2 ms, `/employees?q=آزمون` 5 / 112.9 ms, `/attendance` 2 / 54.7 ms, `/attendance/periods/8` 18 / 573.5 ms, `/audit-logs` 3 / 100.5 ms; real 250-row import 6,047.5 ms / 1,261 queries; 5,000-row import 118,131.4 ms / 25,016 queries / 68.5 MB peak); no code change/optimization; `sh scripts/verify` passed (149 tests / 999 assertions); merged `1b9cc67` (task `5102d07`). **Not MySQL 8.4**; draft budgets D-10 unconfirmed.

## Next

See [`NEXT_STEPS.md`](NEXT_STEPS.md).

## 2026-12-15 — W1-LEAVE-01 leave types and entries

- **Commit:** task `3d5f738` (`feat(time): add leave types and entries [W1-LEAVE-01]`), merged `--no-ff` as `8b8f096`.
- **Changed:** migration `2026_12_15_000700_create_leave_tables.php` (`leave_types`, `leave_entries`), models, `LeaveService` (working-day count via `WorkingDayCalculator`, per-employee overlap under row lock, pending-only edit/decision, cancel with optional audit reason), `LeaveController`, requests + Jalali/ISO date normalizer, policies, routes (`/leave`, `/leave/types`, `/leave/entries`, `/leave/entries/{entry}/edit|approve|reject|cancel`, inline `throttle:10,1`), seeder (`leave.view`/`leave.manage`/`leave.approve`; accountant view only), RTL views `leave/index` + `leave/edit`, audit map `leave.php`.
- **Evidence:** `tests/Feature/LeaveTest.php` 13 tests / 226 assertions (RED captured first, 0 passed/3 failures + missing classes/routes); full suite **149 tests / 999 assertions** on SQLite `:memory:` and on MariaDB 11.8.10 `kabin_payroll_test` after `migrate:fresh --seed --force` (single-writer lock; non-parity, not MySQL 8.4); `vendor/bin/pint --test`; `sh scripts/verify`. Browser smoke not run for `/leave` (harness landed after the branch started).
- **Not done:** leave-to-attendance punch coupling, payroll impact, balances/entitlements/accrual, leave-type edit/deactivate UI, CSV/XLSX leave import, company-wide staffing caps; calendar effective dating (P19) inherited.
- **Docs:** schema, API reference, REQUIREMENTS F05, handoff docs, `spliter/STATUS.md`, `spliter/notes/W1-LEAVE-01.md`, `CHANGELOG.md`.

## 2026-12-15 — W0-E-03 performance baseline at 250 employees (measurement record)

- **Commit:** task `5102d07` (`docs: record W0-E-03 performance baseline at 250 employees`), merged `--no-ff` as `1b9cc67`; note SHA update `6cb2f86`.
- **Changed:** added `docs/testing/PERFORMANCE_BASELINE.md`, `spliter/notes/W0-E-03.md` and L0 handoff/status records. No production code, route, migration, view, config, dependency or test changed; no optimization performed.
- **Evidence:** in-process PHPUnit probes against MariaDB 11.8.10 `kabin_payroll` with the `PerformanceSeeder` fixture (writes rolled back): Run B medians (n = 5) `/employees` 5 queries / 114.2 ms; `/employees?q=آزمون` 5 / 112.9 ms; `/attendance` 2 / 54.7 ms; `/attendance/periods/8` 18 / 573.5 ms (Run A max 1,032.8 ms); `/audit-logs` 3 / 100.5 ms; real `AttendanceImportService` 250-row import 6,047.5 ms / 1,261 queries, 5,000-row import 118,131.4 ms / 25,016 queries / 68.5 MB peak; rolled-back 5,014-audit-row probe 3 / 158.7 ms. `sh scripts/verify` passed (149 tests / 999 assertions, Pint, audit clean). **MariaDB 11.8.10 only, not MySQL 8.4**; draft D-10 budgets unconfirmed.
- **Not done:** no optimization, no MySQL 8.4/Apache/PHP-FPM run, no concurrency/throughput, page-memory or payroll-calculation measurement.
- **Docs:** `docs/testing/PERFORMANCE_BASELINE.md`, `spliter/STATUS.md`, `spliter/notes/W0-E-03.md`, `docs/handoff/CURRENT_STATE.md`, `NEXT_STEPS.md`, `COMPLETED_TASKS.md`, `CHANGELOG.md`.
