# Implementation Plan

**Status:** Proposed  
**Scope:** Phase 0, Phase 1, and the Phase 2 prototype outline. Phase 3 is summarized and remains blocked by G1/G2/G4.

---

## 1. Working agreement

- One coherent vertical slice at a time.
- Code, migrations, tests, and docs change together.
- No legal/rate value without an approved, sourced rule pack.
- No real PII in development or tests.
- Every task ends with exact commands and results, not claims.
- Update `docs/handoff/` after each meaningful task.

## 2. Phase 0 — Repository and environment readiness

**Execution status (2026-12-13):** P0-01, P0-03, P0-04, P0-05, and P0-07 are **done locally** (scaffold commit `6e9980a`). P0-02 and P0-06 are **partially done**: PHP 8.4 + Composer are installed, but MySQL 8.4 and Apache are not; framework migrations ran on SQLite only. P0-08 is **partial**: `docs/handoff/PHASE0_COMPLETION.md` exists with explicit gaps, but N4a is not performed. See that record.

### P0-01 Initialize Git and repository hygiene

- **Actions:** `git init`; add `.gitignore` (`.env`, `vendor/`, `node_modules/`, storage exports/backups, IDE files), `.editorconfig`, license/notice decision.
- **Acceptance:** `git status` clean after initial commit; no secrets committed.
- **Evidence:** commit hash; file list.

### P0-02 Provision the verification environment

- **Actions:** Choose Windows/XAMPP or Linux VM/VPS (recommended: Linux VM/VPS). Install PHP 8.4 with required extensions, Composer, MySQL 8.4, Apache/PHP-FPM, Git. Configure TLS for staging.
- **Acceptance:** `php -v`, `php -m` (required extensions), `composer check-platform-reqs`, MySQL 8.4 version/connection, Apache serving a static page.
- **Evidence:** command outputs; versions recorded in handoff.
- **Do not:** call Alpine/MariaDB “MySQL 8.4”.

### P0-03 Scaffold Laravel 13

- **Actions:** create Laravel 13 project; commit `composer.lock`; configure `.env.example` (no secrets); set timezone UTC, locale `fa`, `APP_ENV` per environment.
- **Acceptance:** `php artisan about` runs; `php artisan serve` (or Apache vhost) shows the welcome page.
- **Evidence:** command output; resolved Laravel/PHP versions.

### P0-04 Base quality tooling

- **Actions:** PHPUnit config; Pint; optional PHPStan/Larastan (requires approval); `scripts/verify` running test + Pint + `composer audit`.
- **Acceptance:** a trivial test passes; `vendor/bin/pint --test` passes; `composer audit` output recorded.
- **Evidence:** exact commands/results.

### P0-05 Static assets and RTL shell

- **Actions:** vendor Bootstrap RTL 5.3.9, Vazirmatn 33.003, Alpine 3.17.6, Chart.js 4.6.3 locally with licenses (font under `public/fonts/vazirmatn/`, libraries under `public/vendor/`); base layout `<html lang="fa" dir="rtl">`; tokens CSS; login/error pages.
- **Acceptance:** no runtime CDN requests; RTL layout renders; keyboard focus visible; assets cache-busted.
- **Evidence:** browser screenshot; network log showing local-only requests.

### P0-06 Database and migration baseline

- **Actions:** create dev/staging databases with `utf8mb4`; configure strict SQL mode; run framework migrations; verify timezone/charset.
- **Acceptance:** `php artisan migrate` succeeds on empty DB; `SHOW VARIABLES` confirms charset/timezone.
- **Evidence:** command output.

### P0-07 CI or local verification command

- **Actions:** CI (if available) or `scripts/verify`; MySQL 8.4 service where feasible; no secrets in logs.
- **Acceptance:** one command reproduces install/test/style/audit checks.
- **Evidence:** pipeline run or local output.

### P0-08 Handoff completion and fresh-machine rehearsal

- **Actions:** copy [`../handoff/PHASE0_COMPLETION_TEMPLATE.md`](../handoff/PHASE0_COMPLETION_TEMPLATE.md) to `PHASE0_COMPLETION.md` and fill every required field; copy the repository (including `.git`) to a clean VM/container; follow `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §6 without using prior chat; record every failed or ambiguous step and fix the docs.
- **Acceptance:** a different operator/model can install, verify, run the trivial test, and identify the next step from the repository alone; no required field is blank; no secrets or real data are present.
- **Evidence:** completed Phase 0 record; rehearsal notes; list of doc fixes; exact commands/results.

**Phase 0 exit:** clean install, passing trivial test, local RTL shell, documented environment parity, completed Phase 0 record, and a successful fresh-machine rehearsal (or documented gaps and owner acceptance of them). No payroll logic.

## 3. Phase 1 — Validation and rule evidence

### P1-01 Interview instrument

- **Actions:** finalize consent, screening, 15-question script, pain-coding rubric, artifact request; Persian translation.
- **Acceptance:** instrument reviewed; no leading price questions; consent covers notes/anonymization.
- **Evidence:** instrument version/date.

### P1-02 Recruit and run 15 interviews

- **Actions:** 10 HR/finance/accountants + 5 owners/managers; ICP screen; record notes; code pains P01–P25; collect anonymized artifacts where consented.
- **Acceptance:** 15 completed; G1 threshold calculated (≥8/15 top-3 payroll/insurance pain).
- **Evidence:** anonymized notes; coded table; G1 result.

### P1-03 Paid-pilot recruitment

- **Actions:** define pilot offer/terms; obtain ≥3 credible commitments with payment terms (even discounted); no false delivery promises.
- **Acceptance:** signed LOI/commitment with scope, price, and dates.
- **Evidence:** count and terms (no unnecessary personal data).

### P1-04 Rule source register

- **Actions:** collect official 1405 sources; map each rule value to source/date; record ambiguities; do not invent missing values.
- **Acceptance:** every proposed value has a source ID or is explicitly `unresolved`.
- **Evidence:** rule register; source list.

### P1-05 Accountant engagement and rule specification

- **Actions:** engage two independent accountants; co-write calculation order, rounding, insurance/tax treatment, ambiguity choices; define golden-case inputs/expected outputs.
- **Acceptance:** written specification; issue log; both reviewers' comments addressed or logged.
- **Evidence:** review forms; versioned spec (G4 preparation, not yet approval).

### P1-06 Open-decision workshop

- **Actions:** decide housing basis, 30/33, pending bonus, workweek/holidays, national-ID validation, retention, negative net, segregation of duties, bank/portal formats.
- **Acceptance:** each decision recorded with owner/accountant and rationale; unresolved items remain explicit.
- **Evidence:** decision log/ADR updates.

### P1-07 Validation report

- **Actions:** summarize G1–G6 status, evidence, risks, and go/no-go recommendation.
- **Acceptance:** no gate marked passed without artifacts.
- **Evidence:** report + handoff update.

**Phase 1 exit:** G1/G2 evidence; reviewed draft rule spec; G4 preparation; open decisions documented.

## 4. Phase 2 — Non-production prototype (approval required)

**Execution status (2026-12-14):** Owner authorized the non-production prototype with synthetic data. **P2-01 is done.** **P2-02 is partially done:** auth, tenancy, organization, employee foundation, RBAC, audit, demo data; contracts/allowances/salary changes are implemented as a prototype (F03, N4c); P2-02b password reset, owner user administration, read-only accountant audit, and dedicated national-ID hash key are implemented and tested; the P2-04 attendance/period/correction/preflight slice and the P2-04a administration hardening (close/reopen, batch void, accepted-day correction, overnight shifts, pagination, throttling) are implemented and tested. Current full suite: **106 feature tests / 674 assertions**. **P2-02b's MySQL 8.4 run is still blocked** (host has MariaDB 11.8.10 only), so its acceptance item is not fully closed. The UI/typography and layout passes are implemented and browser-verified (owner review pending). P2-03 and P2-05/P2-06 are not started; P2-04/P2-04a are done as prototypes with documented gaps.

### P2-01 Scope and labelling

- Define the narrow slice; add persistent non-production banner; synthetic data policy; no real PII.
- **Acceptance:** written approval; banner visible on every screen; data seeder synthetic-only.

### P2-02 Foundation slice

- Company/branch/employee/contract migrations + minimal screens; tenant scope; audit base.
- **Acceptance:** create/edit synthetic employee; cross-tenant access denied; audit entry written.
- **Execution (2026-12-14):** **Partial — done:** company/branch/department/position/employee migrations, tenant global scope, login/RBAC, employee screens, organization screens, contracts/allowance types/allowance values/effective-dated salary changes (F03), password reset, owner user administration, read-only accountant audit, dedicated national-ID hash key (P2-02b application scope), attendance periods/import/correction/preflight (P2-04), attendance administration close/reopen/void/day-correction/overnight/pagination/throttling (P2-04a), append-only audit, synthetic seeder, **106 feature tests (674 assertions)**, MariaDB migrations/seeding (idempotent seed re-run), and browser checks for the F03/auth/user-admin/audit/attendance screens. **Not done:** bank/dependents/documents, leave/holidays, formal a11y pass, MySQL 8.4 run.

### P2-02a UI system and typography (owner-directed, before feature work)

- **Status:** **Done; owner review pending (2026-12-13).** «دقتِ آرام» tokens and shell applied; official Vazirmatn 33.003 variable WOFF2 self-hosted at `public/fonts/vazirmatn/` with license; single `@font-face`, `swap`, preload, immutable cache; tokenised sizes/weights/leading; Bootstrap alignment; 12px floor; tabular numerics.
- **Acceptance:** no remote font request; one family; no literal `font-size`; font/CSS/licence serve 200 with correct MIME; tests, Pint and `sh scripts/verify` pass.
- **Gap:** browser visual/console check was not possible at the time; subsequently covered by the 2026-12-14 browser passes.

### P2-02a2 Layout, spacing and responsive pass (owner-directed)

- **Status:** **Done; browser-verified 2026-12-14; owner review pending.** Layout-only pass: one shell alignment contract, drawer semantics (no closed shadow, scroll lock, `inert`, focus move/return), full-width `:target` row editors for organization and audit, collapsed add panels above tables, named spacing modifiers replacing nine views' inline margins, `td.ltr`/`dd.ltr` → inline `.ltr` spans, 9-step responsive contract with logical properties only.
- **Acceptance:** no route/controller/policy/migration/business-rule change; fully RTL with logical properties only; 44 px touch targets; one `h1` per page; tests, Pint and `sh scripts/verify` pass; every page returns 200.
- **Browser evidence:** 0 overflow at 390/768/1024/1440 px and 200 % zoom, drawer/Escape/focus/`inert`, `:target` editors, print, 0 console errors; see `docs/testing/LAYOUT_VERIFICATION.md` §6.

### P2-02b Identity and organization hardening (before contracts)

- Add password reset and administrative user management; add a read-only accountant/auditor role; add a dedicated `NATIONAL_ID_HASH_KEY`; run the suite on MySQL 8.4.
- **Acceptance:** owner can create/deactivate users; accountant can read audit without write access; MySQL 8.4 run recorded.
- **Execution (2026-12-14):** **Application scope done; MySQL 8.4 acceptance blocked.** Delivered: Persian forgot/reset password flow with generic (enumeration-resistant) responses, `throttle:5,1`, single-use expiring broker token, Persian notification, session revocation, and audit; owner-only user list/create/deactivate/activate with role allowlist, Persian validation, same-company/self/last-active-owner protection, session revocation, and credential-free audit; `accountant` read-only `audit.view` (no write permissions); dedicated `NATIONAL_ID_HASH_KEY` required outside `local`/`testing` with fail-closed behavior; deterministic test keys in `phpunit.xml`; login email normalization and immediate blocking of suspended users. **Evidence:** 76 tests / 390 assertions on SQLite and the same suite on a separate MariaDB 11.8.10 test database (non-parity); Pint; `sh scripts/verify`; browser checks at 390/768/1024/1440 px with 0 overflow/console errors; ADR-016; [`../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md). **Not done:** MySQL 8.4 run (blocked; no MySQL 8.4 host/package/Docker), real email delivery, user edit/role-change/delete/admin password reset, time-boxed support access. P2-02b cannot be marked complete until the MySQL 8.4 run is recorded. F03 (P2-02c) was implemented before this task; see ADR-015.

### P2-02c Contracts, allowance values and effective-dated salary changes (F03)

- **Status:** **Done as a non-production prototype (2026-12-14); owner review pending.** Four new tables; contract overlap blocking per employee; allowance types/values effective-dated with required source; owner-approved salary changes with reason and append-only history; Persian RTL screens; synthetic demo data.
- **Acceptance:** overlap in the same company is blocked; allowance values require effective date and source; salary changes require approver and reason; cross-tenant access denied; Persian validation messages; tests, Pint, `verify`, and browser checks pass; no payroll calculation added. Historical-payslip immutability awaits F11+ payroll runs.
- **Evidence:** 50 tests / 209 assertions at completion (now 89 / 498 after P2-02b and P2-04); ADR-015; browser pass.
- **Scope note:** P2-02b remains open only for the MySQL 8.4 run; F03 defaults (overlap scope, owner-only approval, no legal allowance seed) are recorded in ADR-015 for owner confirmation.

### P2-03 Draft rule pack + basis screen

- Draft 1405 pack with flags; first-run basis confirmation; checksum; audit choice.
- **Acceptance:** no hard-coded values; ambiguity choices visible; pack not marked approved.

### P2-04 Attendance import + preflight

- **Status:** **Done as a non-production prototype (2026-12-14); owner review pending.** Implemented a company-scoped Jalali period (correct month bounds from Verta, duplicate blocked), strict CSV import with row-level Persian errors and duplicate file/punch protection, unknown-employee pending queue with assign/exclude + reason + append-only audit, derived `attendance_days` (`complete`/`incomplete`), and a read-only preflight (blocking: latest-batch rejected rows, pending punches, no attendance; warnings: incomplete days, active employees without days). Owner/HR manage; accountant view-only.
- **Acceptance:** bad rows rejected without storage; identical file bytes rejected; pending rows visible and resolvable; 250-row file accounted; Esfand/leap month length tested; tenant isolation and accountant read-only tested; preflight blocks/warns as designed; no payroll calculation or legal value added.
- **Evidence:** 13 attendance tests within a full suite of **89 tests / 498 assertions** (SQLite); same suite passed on a separate MariaDB 11.8.10 test database (28 tables, **non-parity, not MySQL 8.4**); Pint; `sh scripts/verify`; local migration/seed; Chromium 158 browser pass at 390/768/1024/1440 px with 0 overflow/console errors. See ADR-017 and [`../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md).
- **Not done:** Excel/column mapping/preview (F04 remainder), leave entries (F05), bulk resolution and individual-punch correction (F06), holidays/working days (F07), payroll-lock enforcement, and expanded payroll preflight. Accepted-day correction, batch void, period close/reopen, overnight shifts, pagination and throttling were added in P2-04a. MySQL 8.4 acceptance remains blocked.

### P2-04a Attendance administration hardening

- **Status:** **Done as a non-production prototype (2026-12-14); owner review pending.** Extends P2-04 without adding any payroll or legal calculation.
- **Scope:** period close/reopen with audit and preflight guard; void an import batch (no delete) with reason, hiding its punches from aggregation/preflight and rebuilding affected days; append-only accepted-day correction with reason and before/after audit; overnight shifts; paginated attendance days; route throttling for write endpoints.
- **Acceptance:** close blocked while the attendance preflight is blocked; reopen requires a reason; void requires a reason, is refused after close or twice, and removes the batch from preflight/aggregation; resolving a pending punch in a voided batch is refused; day correction creates an append-only correction row and audit entry, rebuilds the day, and survives later imports; overnight out-punch is stored on the next local day; day list paginates with stable totals; write endpoints are rate-limited; accountant remains read-only; tenant isolation holds.
- **Out of scope:** leave entries, holidays/workweek, payroll runs/locks, Excel import, payroll preflight, and any legal value.
- **Evidence:** `AttendanceAdministrationTest.php` 17 tests / 176 assertions; full suite **106 tests / 674 assertions** on SQLite and on a separate MariaDB 11.8.10 `kabin_payroll_test` database (29 tables, non-parity, not MySQL 8.4); Pint; `sh scripts/verify`; local migration; Chromium 158 browser pass on open/closed/reopened HR states and accountant read-only at four widths with 0 overflow/console errors. See ADR-018 and [`../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md).

### P2-05 Calculation + payslip + audit

- Pure calculator for a small synthetic population; itemized lines; printable payslip; audit.
- **Acceptance:** totals reconcile; same input/pack → same hash; payslip prints A4.

### P2-06 Accountant review

- Walk through explainability, data model, ambiguities; capture feedback.
- **Acceptance:** written feedback; issues logged; no gate claimed passed.

## 5. Phase 3 — Production MVP outline (blocked)

| Increment | Main work | Exit evidence |
|---|---|---|
| 3.1 Foundation | Shared/Identity/Organization/People; F01–F03; RBAC base | Tenant/IDOR/encryption tests; employee/contract acceptance |
| 3.2 Time | F04–F07; import/correction/basic leave/period/holidays | Import row errors; period/holiday tests; audit |
| 3.3 Rules | F08–F09; packs/resolver/basis | Resolver/checksum/ambiguity tests; accountant review |
| 3.4 Payroll core | F10–F12; preflight/calculation/review/approve/lock | 20 golden cases; immutability/concurrency tests |
| 3.5 Outputs | F13–F15; payslips/insurance/tax | Print/reconciliation/export tests |
| 3.6 Operations | F17–F18; backup/deadlines | Restore drill; deadline/penalty tests |

Each increment: code + migrations + tests + docs + security/a11y review + demo evidence.

## 6. Task template

```
### Task ID — Title
- Goal:
- Files/modules:
- Acceptance criteria:
- Tests to add/run:
- Security/tenant impact:
- Accessibility impact:
- Docs to update:
- Evidence (command/result):
- Status: Proposed | In progress | Done | Blocked
```

## 7. Definition of done

- Acceptance criteria demonstrated.
- Tests added and run; exact command/result recorded.
- Tenant/authz reviewed.
- Accessibility checked for UI.
- Docs/ADRs/handoff updated.
- No gate/legal rule claimed without evidence.
- `verification-before-completion` applied.

## 8. First executable action

The first action is **not** scaffolding Laravel. It is:

1. review the Phase 1 assets drafted on 2026-12-13 (`docs/validation/INTERVIEW_KIT_FA.md`, `CONSENT_FORM_FA.md`, `PAIN_CODING_RUBRIC_FA.md`, `RULE_SOURCE_REGISTER.md`, `PILOT_OFFER_AND_LOI_FA.md`, `ACCOUNTANT_REVIEW_PACK_FA.md`);
2. complete the Phase 0 parity work: provision the Linux VM/VPS (PHP 8.4 + MySQL 8.4 + Apache), run MySQL migrations, then perform N4a and finish `docs/handoff/PHASE0_COMPLETION.md` (Phase 0 start is authorized; final acceptance is not);
3. run mock interviews/review the instruments, then start P1-01/P1-02 with real participants;
4. only after Phase 0 parity and explicit confirmation, start the Phase 2 synthetic-data prototype.

The owner selected Linux VM/VPS as the future parity target on 2026-12-13, authorized Phase 0 start, and the local scaffold is committed. No VPS, MySQL 8.4, or Apache exists yet; SQLite runs are smoke-only. If the owner wants the Phase 2 prototype before parity is recorded, record the override and its risks first.
