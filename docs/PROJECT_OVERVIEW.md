# Project Overview

**Product:** کابین حقوق و بیمه ۱۴۰۵  
**Tagline:** «حقوق را محاسبه نکن؛ قابل اثبات کن.»  
**Status:** Phase 0 local scaffold complete; non-production prototype covers F01/F02/F03/F04/F05/F06/F07/F16 partially (incl. attendance); target-host parity pending — no payroll feature exists
**Authoritative source:** [`../FINAL_REPORT_FA.md`](../FINAL_REPORT_FA.md)

---

## 1. One-sentence definition

A Persian-first, RTL web application for Iranian SMEs that calculates payroll from effective-dated rule packs, prevents insurance-list errors before submission, preserves an auditable correction trail, and produces explainable Jalali/A4 outputs for a human approver.

## 2. Who it is for

| Dimension | Initial ICP |
|---|---|
| Company size | 10–80 employees (technical ceiling 250) |
| Structure | One company, one main branch, at most two organizational units |
| Buyer | Owner, finance manager, internal accountant, or external accountant |
| Current state | Excel or legacy software; at least one payroll/insurance error in the last 12 months |
| Pain priority | Calculation error, insurance rejection, penalty, retroactive correction, unprovable reports |
| Readiness | Willing to run one parallel month and provide anonymized test data |

**Explicitly outside the initial ICP:** multi-company holdings, 250+ employees, multiple branches with different rules, contractor firms with thousands of daily workers, government organizations.

## 3. The problem

The market is not short of HR software. It is short of a payroll product that a 10–80-person SME can trust and prove:

- payroll is still assembled from Excel, attendance-device exports, and manual reconciliation;
- insurance lists are rejected after submission, creating penalties and rework;
- rule changes mid-year and retroactive corrections are hard to trace;
- existing suites are bundled with accounting, too heavy to implement, or opaque about how a number was produced;
- the accountant remains accountable, but the tooling does not make their review efficient.

## 4. The promise

1. **Explainable calculation** — every line shows base, quantity, rate, rule source, and rounding.
2. **Preflight before submission** — blocking errors are separated from warnings; known insurance-list error codes are surfaced before export.
3. **Traceable corrections** — approved runs are immutable; corrections create a new version or an adjustment, never a silent edit.
4. **Persian/Jalali outputs** — payslips, insurance lists, tax reports, and reconciliation extracts that match the accountant's world.
5. **Fast, single-company setup** — no ERP implementation project.

**Anti-promises:** not a replacement for a qualified accountant; not a guarantee of “zero errors”; not an all-in-one HRM/ATS; not automatic submission to government portals; not a 250+ employee enterprise suite.

## 5. MVP scope — F01–F18

| Group | Features |
|---|---|
| Foundation | F01 organization, F02 employee file, F03 contracts/allowances |
| Time | F04 attendance import, F05 attendance records and basic leave entries, F06 corrections, F07 Jalali pay period |
| Rules | F08 rule packs, F09 basis confirmation |
| Payroll | F10 preflight, F11 calculation, F12 review/approve/lock |
| Outputs | F13 payslips, F14 insurance list, F15 payroll tax |
| Cross-cutting | F16 RBAC/audit, F17 backup/restore, F18 deadlines |

Detailed acceptance criteria: [`REQUIREMENTS.md`](REQUIREMENTS.md).

## 6. V2 scope — F19–F24

Employee self-service PWA, attendance-device adapter, accounting journal export, leave workflow/balances, lightweight performance review, management dashboard. None is approved for MVP; see the report and the roadmap.

## 7. Non-negotiable constraints

- Money stored as integer rials; no floating point.
- Legal/rate values effective-dated and versioned; calculation uses the pack effective for the payroll period.
- Approved payroll and statutory records immutable; corrections traceable.
- Every operational record tenant-scoped by `company_id`; authorization enforced server-side.
- Sensitive PII encrypted, masked where possible, kept out of logs.
- Persian-first, genuine RTL, WCAG 2.2 AA target.
- Human review and approval before money is paid or a list is submitted.
- No legal, tax, insurance, or labor rule may be guessed. Unverified values stay explicitly unresolved.
- No 1406 figures may be inferred from 1405.

## 8. Validation gates

All six gates are **open**: G1 pain evidence, G2 paid-pilot commitments, G3 parallel-run accuracy, G4 accountant approval, G5 support capacity, G6 pricing validation. Full production implementation is blocked by G1, G2 and G4 unless the owner explicitly records an override with its risks.

Details: [`validation/VALIDATION_PLAN.md`](validation/VALIDATION_PLAN.md).

## 9. Current state

| Area | State |
|---|---|
| Application code | None |
| Database/migrations | None |
| Tests | None |
| Git repository | Not initialized |
| Documentation | Initialization plan, overview, requirements, architecture, ADRs, plans, handoff |
| Skills | 26 project-relevant skills installed; 4 pre-existing preserved |

## 10. Related documents

- [`../PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md`](../PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md) — full plan
- [`REQUIREMENTS.md`](REQUIREMENTS.md) — F01–F24 and non-functional requirements
- [`ARCHITECTURE.md`](ARCHITECTURE.md) — modular monolith and domain boundaries
- [`TECH_STACK.md`](TECH_STACK.md) — verified versions
- [`database/DATABASE_SCHEMA.md`](database/DATABASE_SCHEMA.md) — data model
- [`SECURITY.md`](SECURITY.md) — threat model and controls
- [`UI_UX_GUIDELINES.md`](UI_UX_GUIDELINES.md) — RTL, accessibility, print
- [`testing/TEST_STRATEGY.md`](testing/TEST_STRATEGY.md) — verification
- [`decisions/`](decisions/) — ADRs
- [`handoff/CURRENT_STATE.md`](handoff/CURRENT_STATE.md) — cross-model handoff
