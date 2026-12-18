# Roadmap

**Status:** Phase 0 local scaffold done (MySQL 8.4/PHP-FPM/TLS, off-host backup and N4a gaps remain); Phase 1 instruments drafted; Phase 2 prototype partially built (F01/F02/F03/F16, attendance F04/F05/F06/F07 partial including administration hardening, P2-02b identity hardening, UI/layout); all gates open; P2-02b's MySQL 8.4 acceptance run is blocked; dates are deliberately omitted until gates and environment are real
**Gate dependency:** Production build is blocked by G1, G2 and G4

---

## 1. Phase overview

| Phase | Goal | Gate dependency | Status |
|---|---|---|---|
| 0 | Repository and environment readiness | None | **Partial, local** — scaffold, tests, Apache/PHP/MariaDB; MySQL 8.4/PHP-FPM/TLS/N4a open |
| 1 | Validation and rule evidence | None (creates G1/G2/G4 evidence) | Instruments drafted; zero interviews |
| 2 | Non-production prototype | Owner approval; synthetic data only | **In progress** — auth/RBAC, password reset/user administration, read-only accountant audit, organization, employees, contracts/allowances (F03), attendance CSV import/correction/preflight, Jalali periods, period close/reopen, batch void, day correction, overnight shifts, pagination and write throttling (F04–F07 partial), UI/typography/layout; synthetic data only; MySQL 8.4 acceptance run blocked |
| 3 | Production MVP F01–F18 | **G1, G2, G4** | Blocked |
| 4 | Parallel runs and pilots | Phase 3; produces G3/G5/G6 | Blocked |
| 5 | Release readiness | G3/G5/G6 evidence | Blocked |
| 6 | V2 F19–F24 | G2 and separate specs | Deferred |

## 2. Phase 0 — Repository and environment readiness

**Goal:** a buildable, verifiable project with no payroll logic.

**Status (2026-12-13):** local scaffold done; MySQL 8.4/Apache/VPS, browser checks, and N4a open. Evidence: `docs/handoff/PHASE0_COMPLETION.md`.

Deliverables:

- Git repository initialized; `.gitignore`, `.editorconfig`, license/notice decision.
- Chosen environment provisioned (preferred: Linux VM/VPS with PHP 8.4 + MySQL 8.4 + Apache).
- Laravel 13 scaffold; `composer.lock` committed.
- PHPUnit + Pint configuration; trivial passing test.
- Local static assets (Bootstrap RTL, Vazirmatn, Alpine, Chart.js) with licenses.
- Base RTL layout, auth shell, error pages.
- `scripts/verify` or CI running the same checks.
- Environment and versions recorded in handoff.

**Exit evidence:**

- `php -v`, `composer check-platform-reqs`, `php artisan about` on the target environment.
- Clean install + migrate + test command output.
- No payroll calculation, no real data.

## 3. Phase 1 — Validation and rule evidence

**Goal:** close or explicitly assess the market/professional groundwork.

Deliverables:

- 15 interviews (10 HR/finance/accountants + 5 owners/managers), consent, coded pain evidence.
- At least 3 credible paid-pilot commitments.
- Official 1405 sources collected; rule register reconstructed with citations.
- Two independent accountants engaged; rule specification and golden-case inputs drafted.
- Decisions on housing basis, 30/33, pending bonus, workweek/holidays, validation rules, retention.
- Accountant review pack and difference log.
- Updated validation evidence and gate status.

**Exit:** G1 and G2 evidence; a reviewed draft rule specification; G4 preparation complete. G3/G6 remain for pilots.

## 4. Phase 2 — Non-production prototype (approval required)

**Goal:** a narrow synthetic vertical slice to support interviews and accountant review.

Scope:

1. Company/branch/employee/contract.
2. Draft 1405 rule pack with explicit ambiguity flags (not approved).
3. One pay period; small CSV attendance import; preflight; calculation for synthetic employees. **Attendance/period/preflight and administration (close/reopen, void, correction, overnight, pagination, throttling) are implemented as F04–F07 partial; rule pack and calculation are not.**
4. Itemized result + printable payslip + audit log.
5. Persistent “non-production” banner.

Out of scope: real PII, statutory submission, full RBAC matrix, V2 modules.

**Exit:** accountant feedback on explainability/data model; no gate claimed passed by the prototype alone.

## 5. Phase 3 — Production MVP (blocked)

Increments:

| Increment | Features | Outcome | Key evidence |
|---|---|---|---|
| 3.1 Foundation | F01–F03, F16 base | Tenant-safe company/employee/contract | Tenant/IDOR tests, encryption tests |
| 3.2 Time | F04–F07 | Import, correction, basic leave entries, Jalali period, holidays | Import row-error tests, period tests |
| 3.3 Rules | F08–F09 | Effective-dated packs, flags, basis confirmation | Resolver/checksum/ambiguity tests |
| 3.4 Payroll core | F10–F12 | Preflight, calculation, review/approve/lock | 20 golden cases, immutability/concurrency tests |
| 3.5 Outputs | F13–F15 | Payslips, insurance list, tax report | Reconciliation/print/export tests |
| 3.6 Operations | F17–F18 | Backup/restore, deadlines, penalty | Restore drill, deadline tests |

Each increment requires: tests run, security review, accessibility check for UI, docs/ADR/handoff update, demo evidence.

## 6. Phase 4 — Parallel runs and pilots

- 3 companies, 4–6 weeks minimum, 10–50 employees.
- Three months of parallel runs; every difference reconciled/explained.
- Measure 50-employee payroll time; target <2 hours for a familiar accountant.
- Preflight detection against known insurance error codes; target ≥90% of known ones.
- 100% printable payslips; backup restore; support response ≤1 business day.

**Exit:** G3/G5/G6 evidence; pilot reports; no unexplained difference.

## 7. Phase 5 — Release readiness

- Independent penetration test.
- Accessibility verification (WCAG 2.2 AA protocol).
- Performance baselines at 250 employees.
- Backup/restore drill and incident runbook.
- Commercial terms, support capacity, data-processing/consent review.
- Release only when gates and report success criteria are evidenced.

## 8. Phase 6 — V2

F19–F24, each with its own spec, threat model, acceptance criteria, and customer evidence. No V2 work before G2 and explicit approval.

## 9. Critical path

```
Phase 0 → Phase 1 (G1/G2/G4) → Phase 3 → Phase 4 (G3/G5/G6) → Phase 5
                     ↘ Phase 2 prototype (optional, approval)
```

Phase 2 can run in parallel with late Phase 1 only if it supports interviews/accountant review and does not consume production-build capacity.

## 10. What not to do

- Do not start Phase 3 before G1/G2/G4 or a documented override.
- Do not build V2 features early.
- Do not add Docker/Redis/React/microservices without a measured need and approval.
- Do not claim a gate passed without artifacts.
- Do not use real employee data in Phase 2.
- Do not publish dates before environment and gate evidence exist.
