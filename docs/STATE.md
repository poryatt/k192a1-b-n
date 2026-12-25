# Project state

Date: 2026-12-25 · Evidence lives in `docs/state/*.md` (moved verbatim from the old `docs/STATE.md`; `git show pre-ops:docs/STATE.md`). Numbers live in `docs/ops/TESTS.md`.

## Status vocabulary

- `none` — no implementation found.
- `schema` — migration and model only.
- `service` — logic exists, no HTTP.
- `http+ui` — routes, controllers, and views, no feature tests.
- `tested` — `http+ui` plus feature tests.

## Features

| ID | status | what | evidence |
|---|---|---|---|
| F01 | tested | Organization setup | [evidence](state/org-people.md#f01) |
| F02 | tested | Employee file | [evidence](state/org-people.md#f02) |
| F03 | tested | Contracts, allowances, salary changes | [evidence](state/contracts.md#f03) |
| F04 | tested | Attendance import | [evidence](state/time-attendance.md#f04) |
| F05 | tested | Attendance records and exceptions | [evidence](state/time-attendance.md#f05) |
| F06 | tested | Attendance correction | [evidence](state/time-attendance.md#f06) |
| F07 | tested | Jalali pay period | [evidence](state/time-attendance.md#f07) |
| F08 | tested | Versioned rule pack | [evidence](state/rules-payroll.md#f08) |
| F09 | tested | Basis confirmation | [evidence](state/rules-payroll.md#f09) |
| F10 | tested | Preflight | [evidence](state/rules-payroll.md#f10) |
| F11 | tested | Payroll calculation | [evidence](state/rules-payroll.md#f11) |
| F12 | tested | Review, approval, lock | [evidence](state/rules-payroll.md#f12) |
| F13 | tested | Payslip | [evidence](state/rules-payroll.md#f13) |
| F14 | tested | Insurance list | [evidence](state/rules-payroll.md#f14) |
| F15 | tested | Payroll tax | [evidence](state/rules-payroll.md#f15) |
| F16 | tested | Roles, permissions, audit | [evidence](state/platform-security.md#f16) |
| F17 | service | Backup and restore | [evidence](state/platform-security.md#f17) |
| F22 | http+ui | Leave workflow and balances (tests not run) | [evidence](state/leave-calendar.md#f22) |
| F20 | http+ui | Attendance device push endpoint (tests not run; API only) | [evidence](state/time-attendance.md#f20) |
| F18 | tested | Deadlines and penalty visibility | [evidence](state/rules-payroll.md#f18) |
| A1 | tested | Authentication | [evidence](state/platform-security.md#a1) |
| A2 | tested | User admin | [evidence](state/platform-security.md#a2) |
| A3 | tested | Audit log | [evidence](state/platform-security.md#a3) |
| A4 | tested | Company calendar | [evidence](state/leave-calendar.md#a4) |
| A5 | tested | Leave | [evidence](state/leave-calendar.md#a5) |
| A6 | tested | Payroll mechanism | [evidence](state/rules-payroll.md#a6) |

Connection Matrix: [state/connections.md](state/connections.md) · Tenancy coverage: [state/tenancy.md](state/tenancy.md)

## Open gaps

1. Payroll run lifecycle service absent and one active run per period not enforced (W2-PAY-05) → S08
2. Basis confirmation (F09) and payroll preflight checks (W2-PAY-03) are absent → S07
3. Payroll is synthetic-only and unwired to HTTP/UI (no routes, controllers, or views) → S09
4. Insurance list (F14) and tax report (F15) are implemented but their tests have not been run → S11
5. Deadline and penalty visibility (F18) has no implementation → S12
6. Rule packs: synthetic/unverified legal rates, unapproved rounding (W2-PAY-09), no HTTP admin/approval, no audit → S06
7. Leave balance ledger and workflow are written but unverified (S14); no legal entitlement values (G-LEGAL)
8. Attendance, leave, and holidays are not yet coupled to payroll totals → S05
9. Contracts, allowances, and salary changes do not feed `PayrollCalculator` → S04
10. Backup/restore exists only as shell scripts; no automated restore drill → S13
11. Tenancy findings: `RulePack` and `RuleValue` rely on explicit company filtering → S06; `User` lookups stay explicit by design (login/reset/owner checks)
12. `RulePackResolver` is not composed with `PayrollCalculator` at runtime → S08
