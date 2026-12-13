# Changelog

All meaningful changes to this repository are recorded here. Dates are Gregorian (YYYY-MM-DD).

## [Unreleased]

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
