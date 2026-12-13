# Current State

**Last updated:** 2026-12-13  
**Session type:** Non-production Phase 2 prototype — UI system, Vazirmatn typography foundation, auth/RBAC, organization, employee foundation  
**Overall status:** Phase 0 scaffold plus a working **non-production** organization/employee slice and a documented Persian design/typography system; MySQL 8.4/Apache/PHP-FPM/TLS parity and the fresh-machine rehearsal are **not** done; all gates open; **no payroll logic**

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
- Local Phase 0 reality: PHP 8.4.28, Laravel 13.46.0, Composer 2.11.4; **MariaDB 11.8.10 runs locally** on `127.0.0.1:3306` (owner-directed; tests use in-memory SQLite); Apache 2.4.72 + mod_php on `127.0.0.1:8080`. **MySQL 8.4, PHP-FPM, TLS, and persistent storage remain unprovisioned.** Node/Vite are **not** used.
- Installed for the prototype slice: `spatie/laravel-permission` 8.6.1 and `hekmatinasser/verta` 9.3 (report-specified packages). No other domain dependency was added.
- No React/Vue, no microservices, no Redis, no Docker in MVP.
- See [`../ARCHITECTURE.md`](../ARCHITECTURE.md), [`../TECH_STACK.md`](../TECH_STACK.md), ADR-001/002/005/010/011.

## 4. Implemented features

**No payroll feature is implemented.** The current slice is an explicitly non-production foundation with synthetic data only.

| Feature | Report ID | Status | Evidence |
|---|---|---|---|
| Company, branches, departments, positions | F01 | **Partial** (prototype) | Migrations, tenant-scoped models, org screen, create/update, tests |
| Employee file | F02 | **Partial** (prototype) | Encrypted national ID + hash + last4, duplicate/format checks, create/edit/show, audit; bank details, dependents and documents **not implemented** |
| Roles, permissions, audit | F16 | **Partial** (prototype) | Server-side RBAC via spatie, policies, append-only `audit_logs`, no update/delete route, tests |
| Authentication | supporting | **Done for prototype** | Session login/logout, inactive-user block, throttling, `last_login_at`, audit |
| Dashboard | supporting | **Prototype** | Company counts and explicit “no payroll period” notice; no financial figures |
| F03–F15, F17–F18 | — | Not started | — |
| F19–F24 | — | Deferred (V2) | — |
| Database | — | Partial | Domain migrations for companies, branches, departments, positions, employees, users scope, audit logs, spatie RBAC; rest design-only |
| API | — | No public API (ADR-009) | — |
| UI | — | Prototype | Persian RTL shell («دقتِ آرام» design system), login, dashboard, employees, organization, audit, company settings, error pages; Vazirmatn 33.003 local variable font with a tokenised type scale |
| Typography | supporting | **Implemented, browser check pending** | One local `@font-face`, preload in three layouts, `font-display: swap`, 12px floor, tabular numerics, Bootstrap token alignment; see [`../TYPOGRAPHY.md`](../TYPOGRAPHY.md) |
| Tests | — | 31 feature tests / 116 assertions | In-memory SQLite only; not MySQL 8.4 evidence |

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
| `docs/database/DATABASE_SCHEMA.md` | 35-table model + refinements |
| `docs/api/API_REFERENCE.md` | Internal contracts; no public API |
| `docs/testing/TEST_STRATEGY.md` | Pyramid, golden cases, evidence |
| `docs/plans/ROADMAP.md` | Phases and gate dependencies |
| `docs/plans/IMPLEMENTATION_PLAN.md` | Concrete Phase 0/1/2 tasks |
| `docs/validation/` | G1–G6 assets and owner decision |
| `docs/decisions/ADR-001…012` | Architecture, stack, security, environment, scope, no-API, Phase 0 local scaffold, prototype slice |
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
| Boot mode | **Alpine live ISO in RAM**: `/dev/sr0` = `alpine-virt 3.25.0`; `/` is tmpfs |
| Boot disk | `/dev/sda` = 7.0 GiB virtual disk, **blank and unused** |
| OpenCode | 2.5.1 |
| PHP | **8.4.28** (CLI; required extensions present, Zend OPcache loaded) |
| Composer | **2.11.4** (PHAR under PHP 8.4; not Alpine's php85 package) |
| Laravel | **13.46.0** |
| MySQL | ⚠️ **MariaDB 11.8.10 is installed and running** on `127.0.0.1:3306` (owner-directed substitution). MySQL 8.4 itself is **not installed**; not parity |
| Apache | ✅ Local `apache2 2.4.72` + `php84-apache2` (mod_php) on ports 80 and 8080; PHP-FPM/TLS not provisioned |
| Node / npm | ❌ Not installed (no Vite/npm runtime needed) |
| Git | 2.56.1; repository on `main` |
| Python / jq | ❌ Not installed in this container (skill helpers requiring them are not run) |
| Chromium / Playwright | ❌ Not installed; no browser/a11y pass performed |
| Disk / RAM / CPU | 1.2 GB tmpfs, ~129 MB free; 2.3 GB RAM (~1.1 GB shared by tmpfs), no swap / 2 vCPU |
| Git repository | **Yes** — baseline `81cc41c`, scaffold `6e9980a`, clean working tree |
| MCP servers | None configured; none required |
| Skills | 30 restored under `/root/.agents/skills`; manifest check recorded |

The Alpine VM is the **owner-directed local runtime**, not production parity. The VM boots from the Alpine ISO and `/` is tmpfs (RAM), so packages, database data, and `.env` are lost on a VM reboot. The 7 GiB `/dev/sda` is blank. See [`../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md`](../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md), ADR-007, ADR-010, and ADR-011.

## 8. Tests and verification executed

| Check | Result |
|---|---|
| `php artisan test` | **Passed: 31 tests, 116 assertions** (2026-12-13 prototype slice) |
| `vendor/bin/pint --dirty` | Passed after fixes |
| `sh scripts/verify` | **Passed: all local checks** (tests, Pint, audit, assets) |
| `composer audit` | No security vulnerability advisories found |
| Font asset integrity | Official `v33.003` SHA-256 match; `wOF2`; 111,152 bytes; `wght` 100–900 / 9 instances; 1,333 glyphs |
| Typography delivery over HTTP | WOFF2 `200 font/woff2`; `OFL.txt` `200 text/plain`; one `@font-face`; no remote font URL |
| Typography local checks | `scripts/verify` typography section passed; RtlShellTest asserts the local preload |
| Font rendering | Pango rasterisation with Fontconfig restricted to the project font directory (headings, Persian body, Rial amounts, Latin code) |
| Browser visual/console/font-fallback check | **Not run** (no browser engine; ~75 MB free on tmpfs) |
| `php artisan migrate:fresh --seed --force` | Passed on **MariaDB 11.8.10**; 8 migrations + RBAC tables seeded |
| HTTP login smoke (Apache + mod_php) | `POST /login` 302 → `/dashboard`; session cookie issued |
| HTTP pages after login | `/dashboard`, `/employees`, `/organization`, `/audit-logs`, `/settings/company`, `/employees/create`, `/employees/1` all **HTTP 200** |
| Guest protection | `/dashboard` → 302 `/login` |
| MySQL 8.4 migrations | **Not run** (not provisioned) |
| Browser keyboard/screen-reader/contrast pass | **Not run** (no Chromium/Playwright) |
| 320px / 200% zoom check | **Not run** |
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

## 10. Known gaps and risks (summary)

- **MySQL 8.4 is not installed.** The owner-directed runtime uses MariaDB 11.8.10; PHP-FPM and TLS are not configured. Local Apache/MariaDB runs do not close MySQL parity.
- The VM boots from the Alpine ISO with a **tmpfs root**; database data and configuration are lost on a VM reboot. `/dev/sda` (7 GiB) is blank, so no on-disk copy exists and no off-host backup exists yet.
- Tests run on in-memory SQLite only; they are not MySQL 8.4 evidence.
- **Prototype gaps:** bank details/Sheba, dependents, and documents (F02 remainder) are not implemented; national-ID checksum validation is not implemented (only 10-digit format + uniqueness); Jalali dates are displayed but forms accept Gregorian ISO dates; no password reset, user administration, or session listing; no rate limiting beyond login.
- **Authorization gap:** audit visibility is restricted to `owner`; there is no read-only accountant/auditor role yet, and no time-boxed support access.
- No browser, keyboard, screen-reader, contrast, or 320px/200% zoom pass has been run.
- Fresh-machine rehearsal (N4a) has not been performed.
- License choice is unresolved; `composer.json` has no `license` field (Composer warns).
- No queue worker, scheduler, or backup/restore has been exercised.
- Missing report supporting files: `research/`, `data/*.csv`, `report/FINAL_REPORT_FA.md`.
- 1405 values unverified; housing 30M/9M, insurance 30/33, Mehr bonus pending notification.
- No 1406 figures; must fail closed.
- Portal/bank formats, national-ID validation, workweek/holidays, retention, negative-net policy, segregation of duties unresolved.
- PHP 8.4 active support ends 2026-12-31.
- Single-developer support capacity risk.
- Validation gates G1–G6 remain open; production remains blocked by G1, G2, G4.

Full list: [`KNOWN_ISSUES.md`](KNOWN_ISSUES.md).

## 11. Incomplete work

- **MySQL 8.4** provisioning and verification; PHP-FPM; TLS. MariaDB 11.8, Apache mod_php, and local migrations are done.
- MySQL 8.4 charset/timezone/mode verification (MariaDB values recorded, not equivalent).
- Browser/a11y/print verification (Chromium/Playwright and manual pass).
- Queue worker, scheduler, backup/restore smoke test; off-host backup for the tmpfs host.
- Fresh-machine handoff rehearsal and final `PHASE0_COMPLETION.md` sign-off.
- Phase 1 consent fields, protocol lock, and 15 interviews; G1.
- Paid pilots (G2), accountant engagement/approval (G3/G4), support drill (G5), pricing (G6).
- Phase 2 prototype continuation: contracts/allowances (F03), attendance/leave (F04–F05), rule-pack imports (F06–F07), then preflight/calculation only after an approved rules package.
- Payroll features F03–F15 and F17–F18; domain tables beyond the current eight; no payroll calculation exists.
- User administration (creating users, password reset), accountant read-only audit role, time-boxed support access.
- Browser/a11y verification and a MySQL 8.4 migration run.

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

## 13. Next action

1. **Owner review of the typography foundation** (`docs/TYPOGRAPHY.md`, `DESIGN.md` §2). Do not start further UI redesign or feature work until it is approved.
2. When a browser-capable host exists, close the visual/console/mobile checks and update §8.
3. Continue the prototype with the smallest next vertical slice: contracts and effective-dated allowances (F03), after deciding salary-change/overlap rules.
4. Keep the persistence decision open: snapshot, off-VM copies, then `setup-disk -m sys /dev/sda` (or an alternative) before data durability matters.
5. Provide a MySQL 8.4 host or persistent VM when parity is required; otherwise continue on MariaDB with the deviation labelled.
6. Perform the fresh-machine rehearsal (N4a) and fill the remaining `PHASE0_COMPLETION.md` fields.
7. Complete the Phase 1 consent fields and protocol lock, then start the 15 interviews (N5).
8. Continue Phase 2 prototype work only; production payroll remains blocked until G1, G2 and G4.

See [`NEXT_STEPS.md`](NEXT_STEPS.md) and [`../validation/OWNER_DECISION_2026-12-13.md`](../validation/OWNER_DECISION_2026-12-13.md).

**Do not start production implementation before G1, G2 and G4, or a documented override.**
