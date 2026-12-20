# Project state

Date: 2026-12-20 · Evidence lives in `docs/state/*.md` (moved verbatim from the old `docs/STATE.md`; `git show pre-ops:docs/STATE.md`). Numbers live in `docs/ops/TESTS.md`.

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
| F08 | service | Versioned rule pack | [evidence](state/rules-payroll.md#f08) |
| F09 | none | Basis confirmation | [evidence](state/rules-payroll.md#f09) |
| F10 | schema | Preflight | [evidence](state/rules-payroll.md#f10) |
| F11 | service | Payroll calculation | [evidence](state/rules-payroll.md#f11) |
| F12 | schema | Review, approval, lock | [evidence](state/rules-payroll.md#f12) |
| F13 | none | Payslip | [evidence](state/rules-payroll.md#f13) |
| F14 | none | Insurance list | [evidence](state/rules-payroll.md#f14) |
| F15 | none | Payroll tax | [evidence](state/rules-payroll.md#f15) |
| F16 | tested | Roles, permissions, audit | [evidence](state/platform-security.md#f16) |
| F17 | service | Backup and restore | [evidence](state/platform-security.md#f17) |
| F18 | none | Deadlines and penalty visibility | [evidence](state/rules-payroll.md#f18) |
| A1 | tested | Authentication | [evidence](state/platform-security.md#a1) |
| A2 | tested | User admin | [evidence](state/platform-security.md#a2) |
| A3 | tested | Audit log | [evidence](state/platform-security.md#a3) |
| A4 | tested | Company calendar | [evidence](state/leave-calendar.md#a4) |
| A5 | tested | Leave | [evidence](state/leave-calendar.md#a5) |
| A6 | service | Payroll mechanism (merged, not wired) | [evidence](state/rules-payroll.md#a6) |

Connection Matrix: [state/connections.md](state/connections.md) · Tenancy coverage: [state/tenancy.md](state/tenancy.md)

## Open gaps

1. Payroll run lifecycle service absent and one active run per period not enforced (W2-PAY-05) → S08
2. Basis confirmation (F09) and payroll preflight checks (W2-PAY-03) are absent → S07
3. Payroll is synthetic-only and unwired to HTTP/UI (no routes, controllers, or views) → S09
4. Payslip (F13) has no implementation → S10
5. Insurance list (F14) and tax report (F15) have no implementation → S11
6. Deadline and penalty visibility (F18) has no implementation → S12
7. Rule packs: synthetic/unverified legal rates, unapproved rounding (W2-PAY-09), no HTTP admin/approval, no audit → S06
8. Leave has a known failing feature test at `tests/Feature/LeaveTest.php:506` → S01
9. Leave balances/entitlements and payroll coupling are absent → S14
10. Attendance, leave, and holidays are not yet coupled to payroll totals → S05
11. Contracts, allowances, and salary changes do not feed `PayrollCalculator` → S04
12. Backup/restore exists only as shell scripts; no automated restore drill → S13
13. Tenancy findings: `AuditLog`, `RulePack`, `User`, `RuleValue` rely on explicit company filtering → S01
14. `RulePackResolver` is not composed with `PayrollCalculator` at runtime → S08
