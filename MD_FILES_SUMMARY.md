# Markdown Files Summary

Date: 2026-12-20  
Scope: tracked `.md` files in this repository (156 total). Ignored tooling files (for example `.opencode/` skills and `vendor/` package docs) are not counted.

## Why so many `.md` files?

This project is a Persian-first payroll and insurance proof-and-control prototype. Its rules require:

- Status, scope, and architecture to be written down and easy to review.
- Payroll and attendance calculations to be explainable and backed by evidence.
- Significant decisions and security/tenancy trade-offs to be recorded as ADRs.
- Cleanup/refactor work to keep a measured baseline and per-part changelog.
- Business validation and historical planning notes to be kept, but moved out of the active engineering path.

`AGENTS.md` and `README.md` are the entry points. Most other docs are reference material and should only be opened when a task needs them. `docs/archive/**` and `docs/validation/**` are explicitly outside the normal engineering reading path.

## Where the markdown files live

| Area | Files | Purpose |
|---|---:|---|
| Repository root | 3 | Project entry point, agent rules, change log |
| `docs/` core | 10 | Current status, scope, requirements, architecture, security, design, typography |
| `docs/decisions/` | 30 | Architecture Decision Records (ADR index + 29 ADRs) |
| `docs/plan/` | 21 | Feature-plan audit/slice/build artifacts (currently partial; see below) |
| `docs/process/` | 1 | Feature slice implementation protocol |
| `docs/refactor/` | 11 | Cleanup baseline, final before/after report, Part 0–8 changelogs |
| `docs/testing/` | 5 | Test strategy, browser smoke, layout, payroll golden, performance evidence |
| `docs/database/` | 1 | Database schema reference |
| `docs/api/` | 1 | Internal contract/API reference (no public API in MVP) |
| `docs/validation/` | 15 | Persian business/interview/accountant-review instruments and test evidence |
| `docs/archive/` | 54 | Archived handoffs, plans, parallel-execution (spliter) history |
| `public/` asset docs | 3 | Font source record and vendored JS licenses |
| `scripts/qa/` | 1 | Browser smoke harness README |
| **Total** | **156** | |

---

## 1. Repository root (3 files)

| File | Why it exists |
|---|---|
| `README.md` | Main project overview: what the prototype is, local setup, commands, and links to `STATE`, `SCOPE`, baseline, and ADRs. |
| `AGENTS.md` | Rules for AI coding agents and contributors: stack, commands, structure map, conventions, docs map, do-not-read defaults, definition of done, feature-slice process, and the `BUILD` prompt rule. |
| `CHANGELOG.md` | Append-only change notes (191 lines). `AGENTS.md` says to add one line per change and never read the whole file. |

## 2. `docs/` core (10 files)

These are the active product/engineering documents:

| File | Why it exists |
|---|---|
| `docs/STATE.md` | Single status document: current implementation status, known open gaps, connection/tenancy coverage. Open this first. |
| `docs/SCOPE.md` | Scope definition: MVP F01–F18, future V2 F19–F24, and explicit non-goals. |
| `docs/REQUIREMENTS.md` | Detailed requirements and traceability chain for feature IDs referenced by `SCOPE.md`. |
| `docs/ARCHITECTURE.md` | Architecture as built: request flow, folder map, cross-cutting concerns, frontend, testing. |
| `docs/TECH_STACK.md` | Verified stack/version baseline (Laravel 13, PHP, MySQL/MariaDB, Blade, vendor assets). |
| `docs/SECURITY.md` | Security/privacy/tenancy baseline, controls, prototype boundaries, and evidence links. |
| `docs/UI_UX_GUIDELINES.md` | RTL, responsive, and WCAG 2.2 AA UI/UX rules for accountants/HR/admin users. |
| `docs/TYPOGRAPHY.md` | Vazirmatn typography foundation and type system. |
| `docs/DESIGN.md` | Design system: glass/floating visual direction, color, spacing, surfaces, motion rules. |
| `docs/PRODUCT.md` | Product definition, target users, and outcomes. |

## 3. `docs/decisions/` (30 files)

`docs/decisions/README.md` is the ADR index. The 29 ADRs record major decisions and trade-offs:

- **ADR-001–012:** modular monolith, stack/versions, database design, effective-dated rules engine, Blade/RTL frontend, security/tenancy, environment/tooling, validation gates, no public API, local scaffold and host parity.
- **ADR-013–014:** Vazirmatn typography foundation; layout/spacing/responsive pass.
- **ADR-015–019:** contracts and effective-dated pay; identity/organization hardening; attendance import/periods/preflight; attendance administration; onboarding/employee files/private documents.
- **ADR-020–029:** floaty glass UI overhaul, view transitions, motion layers, smoothness pass, collapsible sidebar, dashboard layout, dark mode/notifications/header, hover/bubble effects, liveliness pass, and cleanup structure.

Open `docs/decisions/README.md` for the one-line decision and status of each ADR.

## 4. `docs/plan/` (21 files)

This folder is the build-ready plan produced during the `feature-plan` session. It is currently **partial/in progress**.

| File | Why it exists |
|---|---|
| `00_README.md` | How to read the plan; preflight record, slice table, supervisor slice decisions. |
| `01_FEATURE_LEDGER.md` | Consolidated feature/gap ledger (rows `L-001`–`L-254`) with status, evidence, decision, and slice assignment. |
| `02_AUDIT/A01…A10-*.md` (10 files) | Evidence-backed domain audits: organization/auth/RBAC/audit, employee PII, contracts/allowances, attendance import/days/periods, leave/calendar, rule packs, payroll mechanism, outputs/operations, cross-cutting concerns. |
| `03_SLICES/S01-access-tenancy-audit-security.md` | First build-ready slice specification (currently the only slice file present). |
| `07_ID_ALLOCATION.md` | Reserved migration files, permissions, routes, audit prefixes, CSS files, service names, test files, ADRs. |
| `10_REVIEW/spot-checks.md` | Supervisor spot-checks verifying audit evidence claims. |
| `PLAN_MASTER_PROMPT.md` | Master prompt for the supervised multi-agent planning phase. |
| `BUILD_MASTER_PROMPT.md` | Master prompt for the wave-based build phase; requires `docs/plan/11_BUILD_READINESS.md` with `GO`. |
| `OWNER_SCOPE_OVERRIDE.md` | Owner decision bringing V2 features F19–F24 into scope. |
| `TEMPLATES/` (3 files) | Templates for audit reports, slice specs, and subagent briefs. |

**Incomplete parts:** `00_README.md` references additional files that are not present yet (`04_DEPENDENCY_AND_WAVES.md`, `05_CONTRACTS.md`, `06_OWNERSHIP_MAP.md`, `08_TEST_STRATEGY.md`, `09_RISKS_AND_OWNER_GATES.md`, `11_BUILD_READINESS.md`, `PLAN_CHANGELOG.md`, and more slice specs such as `S00` and `S02+`). The `AGENTS.md` instruction for `BUILD` will refuse until `11_BUILD_READINESS.md` exists and contains `GO`.

## 5. `docs/process/` (1 file)

| File | Why it exists |
|---|---|
| `docs/process/FEATURE_SLICE.md` | Protocol for implementing one vertical user-visible slice per session: migration → model/factory → service → form request → policy → controller → routes → views → docs/tests. |

## 6. `docs/refactor/` (11 files)

Cleanup/refactoring record:

| File | Why it exists |
|---|---|
| `BASELINE.md` | Living baseline: restore point (`pre-cleanup` tag), environment, test/route counts, per-part checkpoints. |
| `FINAL_REPORT.md` | Before/after measured cleanup report. |
| `PART_0_CHANGELOG.md` … `PART_8_CHANGELOG.md` | Per-part changelogs: baseline/safety net, git reconciliation, docs diet, dev-leftover removal, frontend structure, routes/controllers/requests move, thin controllers/services/form requests, end-to-end proof, and feature-slice protocol. |

## 7. `docs/testing/` (5 files)

| File | Why it exists |
|---|---|
| `TEST_STRATEGY.md` | Test pyramid, planned suites, and evidence rules. Many suites are still planned. |
| `BROWSER_SMOKE.md` | Documentation for the Chromium/CDP smoke harness (`scripts/qa/smoke.mjs`). |
| `LAYOUT_VERIFICATION.md` | Layout/spacing/RTL verification record (static + Chromium evidence; not payroll/production evidence). |
| `PAYROLL_GOLDEN_SYNTHETIC.md` | Synthetic 20-case payroll calculation golden harness documentation; not accountant-approved G3/G4 evidence. |
| `PERFORMANCE_BASELINE.md` | Performance baseline on a 250-employee synthetic fixture (MariaDB 11.8 local evidence; no optimization claimed). |

## 8. Database and API references (2 files)

| File | Why it exists |
|---|---|
| `docs/database/DATABASE_SCHEMA.md` | Target MySQL 8.4 schema design and which tables/migrations currently exist in the prototype. |
| `docs/api/API_REFERENCE.md` | Internal service contracts and future API conventions; MVP has no public API (ADR-009). |

## 9. `docs/validation/` (15 files)

Business/validation instruments and evidence records. `AGENTS.md` marks this folder as business/interview material, out of engineering scope, and not to be read by default.

- **Persian business instruments:** `ACCOUNTANT_REVIEW_FORM_FA.md`, `ACCOUNTANT_REVIEW_PACK_FA.md`, `CONSENT_FORM_FA.md`, `INTERVIEW_KIT_FA.md`, `MOCK_INTERVIEW_DRY_RUN_FA.md`, `PAIN_CARDS_FA.md`, `PAIN_CODING_RUBRIC_FA.md`, `PILOT_OFFER_AND_LOI_FA.md`.
- **Plans/decisions/registers:** `OWNER_DECISION_2026-12-13.md`, `PHASE1_EXECUTION_CHECKLIST.md`, `RULE_SOURCE_REGISTER.md`, `VALIDATION_PLAN.md`.
- **Evidence records:** `P2-02B_DATABASE_EVIDENCE_2026-12-14.md`, `P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`, `P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md` (SQLite/MariaDB/browser evidence; MySQL 8.4 not claimed).

## 10. `docs/archive/` (54 files)

Archived history kept for reference. `docs/archive/README.md` says links inside may be stale and files should be read only if a task names them. If needed, start with `docs/archive/README.md` (index) and the relevant subfolder README/task note.

| Subfolder | Count | Contents |
|---|---:|---|
| `docs/archive/` | 1 | `README.md` (archive index) |
| `docs/archive/handoff/` | 6 | Earlier handoff snapshots: completed tasks, current state, known issues, next steps, Phase 0 completion record/template |
| `docs/archive/misc/` | 2 | Infrastructure assessment, project overview |
| `docs/archive/plans/` | 2 | Implementation plan, roadmap |
| `docs/archive/root/` | 5 | Early master prompt, environment setup reports, handoff prompt, final Persian report, project initialization/execution plan |
| `docs/archive/skills/` | 1 | Skill discovery/installation report |
| `docs/archive/spliter/` | 37 | Parallel execution history: master plan, conflict map, dependency graph, merge protocol, status, lanes `L0`–`L7`, waves `W0`–`W5`, per-lane task notes, request templates |

The spliter content is from the earlier lane-based parallel work that was reconciled onto `main` during cleanup Parts 1–8.

## 11. Asset, vendor, and tooling docs (4 files)

| File | Why it exists |
|---|---|
| `public/fonts/vazirmatn/SOURCE.md` | Vazirmatn font version, source URL, file hash, and license record. |
| `public/vendor/alpinejs/LICENSE.md` | License for the vendored Alpine.js asset. |
| `public/vendor/chart.js/LICENSE.md` | License for the vendored Chart.js asset. |
| `scripts/qa/README.md` | Usage documentation for the zero-dependency browser smoke harness. |

## Quick reading guide

- **New to the project:** `README.md` → `docs/STATE.md` → `docs/SCOPE.md` → `docs/ARCHITECTURE.md`.
- **Working on a feature:** `AGENTS.md` → `docs/process/FEATURE_SLICE.md` → `docs/STATE.md` → relevant `docs/decisions/`.
- **Understanding a decision or trade-off:** `docs/decisions/README.md`.
- **Checking test evidence:** `docs/testing/TEST_STRATEGY.md` plus the relevant evidence file.
- **Planning/building the next phase:** `docs/plan/00_README.md` (but plan is currently partial; `11_BUILD_READINESS.md` is missing).
- **Avoid by default:** `docs/archive/**`, `docs/validation/**`, full `CHANGELOG.md`, and `.opencode/` skill markdown files (ignored local tooling, not part of the repository).
