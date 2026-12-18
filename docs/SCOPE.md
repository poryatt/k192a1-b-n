# Scope

**Product:** «کابین حقوق و بیمه ۱۴۰۵» — a Persian-first payroll and insurance proof-and-control application for Iranian SMEs (roughly 10–80 employees; considered range 10–250). It makes payroll calculations explainable, checks statutory submissions before they happen, keeps corrections traceable, and produces usable Persian outputs.

**Decision (do not revisit):** the product definition is unchanged. A generic all-in-one HRM/ATS is an explicit non-goal. This file lists the MVP and V2 identifiers; details live in `REQUIREMENTS.md`.

## MVP — F01–F18

| ID | Feature |
|---|---|
| F01 | Organization setup |
| F02 | Employee file |
| F03 | Contracts, allowances, salary changes |
| F04 | Attendance import |
| F05 | Attendance records and exceptions |
| F06 | Attendance correction |
| F07 | Jalali pay period |
| F08 | Versioned rule pack |
| F09 | Basis confirmation |
| F10 | Preflight |
| F11 | Payroll calculation |
| F12 | Review, approval, lock |
| F13 | Payslip |
| F14 | Insurance list |
| F15 | Payroll tax |
| F16 | Roles, permissions, audit |
| F17 | Backup and restore |
| F18 | Deadlines and penalty visibility |

## V2 — F19–F24

| ID | Feature |
|---|---|
| F19 | Employee self-service PWA |
| F20 | Attendance-device adapter |
| F21 | Accounting journal export |
| F22 | Leave workflow and balances |
| F23 | Lightweight performance review |
| F24 | Management dashboard |

## Non-goals

- Generic all-in-one HRM/ATS suite; recruitment, training, and broad ERP features are out of scope.
- Replacing a human accountant; the product supports review and approval, not professional judgment.
- Full accounting/general ledger; journal export is deferred to V2 (F21).
- Employee self-service PWA and attendance-device adapters in the MVP (F19/F20 are V2).
- Microservices, extra infrastructure, or Node/Vite build tooling; the product stays a modular Laravel monolith.
- “Zero errors” promises. Calculations must stay explainable, reviewable, and traceable.
