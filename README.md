# کابین حقوق و بیمه ۱۴۰۵

**«حقوق را محاسبه نکن؛ قابل اثبات کن.»**

A Persian-first, RTL payroll and insurance control cabin for Iranian SMEs (initial ICP: 10–80 employees; technical ceiling: 250). The product is designed to calculate payroll with effective-dated rule packs, show blocking errors and warnings before approval, preserve an auditable trail, and produce explainable Persian/Jalali outputs.

> **Current status: non-production prototype — organization, employee, contract and attendance foundation. No payroll feature exists.**
>
> The repository contains Laravel 13.46.0 with a Persian RTL shell plus a working-but-explicitly-non-production slice: session login and password reset, RBAC, owner user administration, read-only accountant audit, tenant-scoped organization and employee records, encrypted national IDs with a fail-closed dedicated hash key, contracts, allowance types/values, effective-dated salary changes, Jalali pay periods, strict attendance CSV import, pending-punch correction queue, derived attendance days, attendance-completeness preflight, audited period close/reopen, batch void, accepted-day correction, overnight shifts, day pagination, write throttling, append-only audit, and synthetic demo data. Frontend assets are vendored locally; 106 feature tests pass on in-memory SQLite and the same suite passed on a separate MariaDB 11.8.10 test database (29 tables; non-parity). On 2026-12-13 the owner directed use of this Alpine VM; Apache 2.4.72 + PHP 8.4.28 + **MariaDB 11.8.10** run locally. It is **not** a payroll product, and **MySQL 8.4/PHP-FPM/TLS parity and the P2-02b MySQL 8.4 acceptance run have not been completed**. No validation gate has been passed. See [`docs/handoff/CURRENT_STATE.md`](docs/handoff/CURRENT_STATE.md), ADR-011, ADR-012, ADR-015, ADR-016, ADR-017 and ADR-018.

---

## 1. Mandatory source documents

| Document | Role |
|---|---|
| [`FINAL_REPORT_FA.md`](FINAL_REPORT_FA.md) | Authoritative product research and specification |
| [`OPENCODE_MASTER_PROMPT_HRM.md`](OPENCODE_MASTER_PROMPT_HRM.md) | Engineering workflow, quality gates, documentation and handoff rules |
| [`AGENTS.md`](AGENTS.md) | Persistent repository instructions, skill routing, safety and definition of done |
| [`AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`](AI_HANDOFF_AND_ENVIRONMENT_SETUP.md) | Single entry point for skills, MCP, tools, installation, verification and handoff |
| [`PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md`](PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md) | Initialization and execution plan (partially approved 2026-12-13) |

The report's supporting research files (`research/`, `data/*.csv`, `report/`) are **not present** in this repository. The original `CHANGELOG.md` was also absent; a new changelog starts with this initialization session. These gaps are recorded in [`docs/handoff/KNOWN_ISSUES.md`](docs/handoff/KNOWN_ISSUES.md); the report remains the authoritative narrative source, but its CSV traceability cannot currently be re-run.

---

## 2. Product boundaries

**In scope for MVP:** F01–F18 — organization/employee/contract/allowances, attendance import and correction, basic leave entries, Jalali pay periods, effective-dated rule packs with ambiguity flags, preflight, payroll calculation, review/approval/lock, payslips, insurance list, payroll tax report, RBAC/audit, backup and deadline calendar.

**Explicitly V2:** F19 employee self-service (PWA), F20 attendance-device adapter, F21 accounting journal export, F22 leave workflow/balances, F23 lightweight performance review, F24 management dashboard/reporting.

**Not this product:** a generic all-in-one HRM, ATS, training platform, performance-management suite, or a replacement for a qualified accountant. The product must never promise “zero errors.” A human remains accountable for approval.

---

## 3. Validation gates — all open

No gate has been passed. The report states that primary interviews, accountant approval, and paid pilots had not been completed when it was written.

| Gate | Required evidence | Status |
|---|---|---|
| **G1 — Pain** | At least 8 of 15 interviewees rank payroll error / insurance rejection / penalty in their top three pains | **Open — no interviews** |
| **G2 — Payment** | At least 3 credible paid-pilot commitments (even discounted) | **Open — no commitments** |
| **G3 — Accuracy** | Three months of parallel runs with zero or explainable differences | **Open — no parallel runs** |
| **G4 — Professional approval** | Two independent accountants approve the 1405 rule pack and insurance outputs | **Open — no approvals** |
| **G5 — Support** | One-business-day response and peak-period coverage can be committed | **Open — no support model tested** |
| **G6 — Willingness to pay** | At least 3 customers accept the proposed pricing model | **Open — no pricing validation** |

**Consequence:** full production implementation must not begin before **G1, G2 and G4** are satisfied, or before the user explicitly authorizes a documented change to that decision. A clearly labelled **non-production prototype** with synthetic data is the maximum permitted build before those gates, and only after explicit approval.

See [`docs/validation/VALIDATION_PLAN.md`](docs/validation/VALIDATION_PLAN.md).

---

## 4. Proposed stack (verified December 2026)

| Layer | Choice | Verified baseline |
|---|---|---|
| Language | PHP | 8.4.x (security support to 2028-12-31; active support ends 2026-12-31) |
| Framework | Laravel | 13.x (latest verified: 13.46.0; security fixes to 2028-03-17) |
| Database | MySQL | 8.4 LTS (latest verified: 8.4.13; support to 2029-04-30) |
| Web server | Apache | 2.4.x |
| UI | Blade + Bootstrap RTL | Bootstrap 5.3.9 |
| Font | Vazirmatn | 33.003 (local variable WOFF2, SIL OFL 1.1) |
| Interaction | Alpine.js | 3.17.6 |
| Charts | Chart.js | 4.6.3 (only where useful) |
| Jalali dates | Verta | 9.3 (report's “1.x” is stale) |
| Excel | PhpSpreadsheet | 5.12.0 (report's “2.x” is stale) |
| RBAC | spatie/laravel-permission | 8.6.1 (report's “6.x” is stale; supports Laravel 13) |
| Queue | Laravel database queue | No Redis |
| Tests | PHPUnit | 12.5.x (Laravel 13 skeleton baseline) |
| VCS | Git | 2.x |

No React, Vue, microservices, Redis, or Docker in the MVP. Frontend assets are served locally for offline/on-prem deployments; no runtime CDN dependency.

See [`docs/TECH_STACK.md`](docs/TECH_STACK.md) and [`docs/decisions/`](docs/decisions/).

---

## 5. Documentation map

| Area | Document |
|---|---|
| **Initialization & execution plan** | [`PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md`](PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md) |
| Product overview | [`docs/PROJECT_OVERVIEW.md`](docs/PROJECT_OVERVIEW.md) |
| Requirements and traceability | [`docs/REQUIREMENTS.md`](docs/REQUIREMENTS.md) |
| Architecture | [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) |
| Technology stack | [`docs/TECH_STACK.md`](docs/TECH_STACK.md) |
| Database schema | [`docs/database/DATABASE_SCHEMA.md`](docs/database/DATABASE_SCHEMA.md) |
| Security & privacy | [`docs/SECURITY.md`](docs/SECURITY.md) |
| UI/UX, RTL & accessibility | [`docs/UI_UX_GUIDELINES.md`](docs/UI_UX_GUIDELINES.md) |
| Test strategy | [`docs/testing/TEST_STRATEGY.md`](docs/testing/TEST_STRATEGY.md) |
| API / internal contracts | [`docs/api/API_REFERENCE.md`](docs/api/API_REFERENCE.md) |
| Roadmap | [`docs/plans/ROADMAP.md`](docs/plans/ROADMAP.md) |
| Implementation plan | [`docs/plans/IMPLEMENTATION_PLAN.md`](docs/plans/IMPLEMENTATION_PLAN.md) |
| Validation plan & gates | [`docs/validation/VALIDATION_PLAN.md`](docs/validation/VALIDATION_PLAN.md) |
| Phase 1 owner decision | [`docs/validation/OWNER_DECISION_2026-12-13.md`](docs/validation/OWNER_DECISION_2026-12-13.md) |
| Database evidence (MySQL 8.4 blocked; MariaDB non-parity) | [`P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](docs/validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md), [`P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](docs/validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md), [`P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](docs/validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md) |
| Interview kit / consent / coding | [`INTERVIEW_KIT_FA.md`](docs/validation/INTERVIEW_KIT_FA.md), [`CONSENT_FORM_FA.md`](docs/validation/CONSENT_FORM_FA.md), [`PAIN_CODING_RUBRIC_FA.md`](docs/validation/PAIN_CODING_RUBRIC_FA.md), [`PAIN_CARDS_FA.md`](docs/validation/PAIN_CARDS_FA.md) |
| Rule register | [`RULE_SOURCE_REGISTER.md`](docs/validation/RULE_SOURCE_REGISTER.md) |
| Pilot offer / LOI | [`PILOT_OFFER_AND_LOI_FA.md`](docs/validation/PILOT_OFFER_AND_LOI_FA.md) |
| Accountant review pack / form | [`ACCOUNTANT_REVIEW_PACK_FA.md`](docs/validation/ACCOUNTANT_REVIEW_PACK_FA.md), [`ACCOUNTANT_REVIEW_FORM_FA.md`](docs/validation/ACCOUNTANT_REVIEW_FORM_FA.md) |
| ADRs | [`docs/decisions/`](docs/decisions/) |
| **Environment & AI setup** | [`AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`](AI_HANDOFF_AND_ENVIRONMENT_SETUP.md) |
| Environment setup report (session record) | [`ENVIRONMENT_SETUP_REPORT.md`](ENVIRONMENT_SETUP_REPORT.md) |
| Skill installation report | [`docs/SKILLS_REPORT.md`](docs/SKILLS_REPORT.md) |
| Skill integrity manifest | [`docs/skills/SKILLS_MANIFEST.tsv`](docs/skills/SKILLS_MANIFEST.tsv) |
| Handoff | [`docs/handoff/CURRENT_STATE.md`](docs/handoff/CURRENT_STATE.md), [`NEXT_STEPS.md`](docs/handoff/NEXT_STEPS.md), [`KNOWN_ISSUES.md`](docs/handoff/KNOWN_ISSUES.md) |
| Phase 0 completion record | [`docs/handoff/PHASE0_COMPLETION.md`](docs/handoff/PHASE0_COMPLETION.md) |
| Phase 0 completion template | [`docs/handoff/PHASE0_COMPLETION_TEMPLATE.md`](docs/handoff/PHASE0_COMPLETION_TEMPLATE.md) |

---

## 6. Environment status

The OpenCode agent currently runs on **Alpine Linux 3.25** with PHP 8.4.28, Composer 2.11.4 (PHAR under PHP 8.4), Git 2.56.1, Bash 5.3.9, Apache 2.4.72 + mod_php, **MariaDB 11.8.10**, and **30 installed skills** (restored from pinned commits and manifest-verified 30/30 on 2026-12-13). Laravel 13.46.0 is scaffolded; migrations and DB-backed sessions work.

**Not installed here:** MySQL 8.4, PHP-FPM, and TLS. Tests default to in-memory SQLite; the full suite also passed on a separate MariaDB 11.8.10 test database (29 tables, non-parity). MariaDB is a **documented substitution**, not **MySQL 8.4** parity; Alpine's `mysql` package is MariaDB 11.8, not Oracle MySQL 8.4. Chromium 158 and Node 26 exist in the temporary `/tmp/opencode/browser` harness (not project dependencies). Root is on the persistent `/dev/sda1`; a full reboot rehearsal and off-host backups remain outstanding. See [`docs/validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](docs/validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md), [`docs/validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](docs/validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md) and [`docs/validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](docs/validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md).

Start/stop the local services with:

```sh
sh scripts/dev-services start
sh scripts/dev-services status
```

The agent environment is **not** the production environment. See [`docs/handoff/PHASE0_COMPLETION.md`](docs/handoff/PHASE0_COMPLETION.md), [`AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`](AI_HANDOFF_AND_ENVIRONMENT_SETUP.md), [`docs/decisions/ADR-007-environment-and-tooling.md`](docs/decisions/ADR-007-environment-and-tooling.md), and [`docs/handoff/KNOWN_ISSUES.md`](docs/handoff/KNOWN_ISSUES.md). Root is now on the persistent `/dev/sda1`, but a reboot rehearsal and off-host backups have not been completed; do not assume production durability.

Do not treat a passing local shell test as evidence of payroll correctness, MySQL behaviour, or browser accessibility.

### Synthetic demo login

After `php artisan migrate:fresh --seed`, open `/login` and use one of these **synthetic** accounts (password `Demo!1405`):

| Email | Role | Can do |
|---|---|---|
| `owner@kabin.test` | owner | organization, employees, contracts, allowances, attendance, company settings, users, audit |
| `hr@kabin.test` | hr | view organization; manage employees, contracts, allowances, attendance; no audit or users |
| `accountant@kabin.test` | accountant | read-only view of organization, employees, contracts, allowances, attendance, and audit |

Never use demo credentials or seeded data outside this prototype. The login page shows the same credentials.

---

## 7. Safety and legal notice

- This repository is not legal, tax, insurance, or accounting advice.
- The 1405 rule values in the report are **unverified draft values**. They are not approved for production calculation.
- No rate, threshold, ceiling, exemption, or legal formula may be hard-coded in application code.
- No figure for 1406 may be inferred from 1405. A new effective-dated, authoritative rule pack is required.
- Financial history must not be silently updated or deleted. Approved runs are immutable; corrections create traceable versions or adjustments.
- Sensitive personal and financial data must be encrypted, access-controlled, and kept out of logs.

---

## 8. Next action

**Decision requested:** provide a **MySQL 8.4** host to close P2-02b's acceptance item and verify parity (or explicitly accept continuing with that item blocked); verify a full reboot and set up off-host backups; confirm the application license.

On 2026-12-13 the owner approved preparing validation assets first, authorized the Phase 2 prototype only after Phase 0, authorized Phase 0 start (§3.1 of the owner decision), and then directed that the product run **on this Alpine VM**. Apache 2.4.72 + PHP 8.4.28 + MariaDB 11.8.10 now run locally; migrations, seeders, DB-backed sessions, and the 105-test suite are verified on the non-parity runtime. Root is now the persistent `/dev/sda1`; a reboot rehearsal and off-host backups are still outstanding.

The next executable steps are:

1. Keep the local runtime healthy with `sh scripts/dev-services start`; run `sh scripts/verify`.
2. Provide a MySQL 8.4 host and run `php artisan migrate:fresh --seed --force` plus the full suite (including the attendance slice) there to close P2-02b's MySQL 8.4 acceptance item; record exact results per [`docs/validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](docs/validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md) (and PHP-FPM/TLS parity when exposed).
3. Run the focused keyboard/screen-reader/contrast pass on the existing screens; overflow, zoom, print, and browser smoke checks are already recorded.
4. Verify a full reboot, set up off-host backups, perform the N4a fresh-machine rehearsal, and finish the remaining Phase 0 fields.
5. Complete the Phase 1 consent fields and protocol lock, then begin the 15 interviews.

Full production implementation remains blocked by G1, G2 and G4. See [`docs/handoff/NEXT_STEPS.md`](docs/handoff/NEXT_STEPS.md) and [`docs/validation/OWNER_DECISION_2026-12-13.md`](docs/validation/OWNER_DECISION_2026-12-13.md).
