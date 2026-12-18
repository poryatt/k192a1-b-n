> Superseded in part by ADR-029 (folder structure). Rewritten in cleanup Part 7.

# Architecture

**Status:** Proposed; a non-production prototype subset (auth, tenancy, organization, employees, contracts/allowances, audit, user administration) is implemented as of 2026-12-14 — see [`archive/handoff/CURRENT_STATE.md`](archive/handoff/CURRENT_STATE.md)
**Style:** Modular monolith (Laravel 13)  
**Related ADRs:** [`decisions/ADR-001-modular-monolith.md`](decisions/ADR-001-modular-monolith.md), [`decisions/ADR-004-rules-engine.md`](decisions/ADR-004-rules-engine.md)

---

## 1. Architectural drivers

| Driver | Consequence |
|---|---|
| Payroll correctness and explainability | Pure calculation core, versioned rule packs, persisted line-level provenance |
| Auditability | Immutable approved runs, append-only audit log, correction versions |
| Tenant isolation | `company_id` everywhere, server-side policies, scoped jobs/exports |
| Small team / single server | One deployable, one database, no microservices/Redis/Docker |
| Persian-first RTL | Server-rendered Blade, local assets, no SPA build |
| Annual legal change | Effective-dated rule packs, fail-closed resolver, new-year workflow |
| 10–250 employees | Batched calculation, indexed MySQL, database queue |

## 2. System context

```
┌─────────────────────────────────────────────────────────────┐
│ Browser (Persian RTL, local CSS/JS, A4 print)               │
└───────────────────────────┬─────────────────────────────────┘
                            │ HTTPS
┌───────────────────────────▼─────────────────────────────────┐
│ Apache 2.4 + PHP-FPM 8.4                                    │
│  Laravel 13 modular monolith                                │
│  ├─ HTTP / Blade / policies                                 │
│  ├─ Application services                                    │
│  ├─ Domain (payroll, rules, money, Jalali)                  │
│  ├─ Queue worker (database queue)                           │
│  └─ Scheduler (cron)                                        │
└──────────────┬──────────────────────────┬───────────────────┘
               │                          │
        ┌──────▼──────┐            ┌──────▼──────────────┐
        │ MySQL 8.4   │            │ Private storage     │
        │ LTS         │            │ exports, documents, │
        │             │            │ encrypted backups   │
        └─────────────┘            └─────────────────────┘
```

No external runtime service is required. No CDN. No Redis. No Docker in MVP.

## 3. Module map

```
app/Modules/
  Shared/
    Money/          integer-rial value object, arithmetic, allocation, rounding
    Jalali/         conversion, period, month length, working days
    Tenancy/        CompanyContext, global scope, tenant-aware policies
    Audit/          append-only audit writer, redaction
    Support/        Result types, clock, IDs, pagination
  Identity/         users, roles, permissions, sessions, password policy
  Organization/     companies, branches, departments, positions, calendars
  People/           employees, contracts, allowances, salary changes, documents, dependents
  Time/             attendance imports, punches, days, corrections, basic leave entries
  Payroll/          periods, runs, items, lines, adjustments, payslips
  Rules/            packs, values, brackets, insurance rates, resolver, checksum
  Statutory/        insurance/tax filings, errors, deadlines
  Reporting/        read models, variance/reconciliation reports
  Notifications/    deadline/approval/failure notices
  Integrations/     Excel/CSV, payment extracts, future device adapter
  Operations/       backup/restore, health checks, maintenance (F17)
```

`Operations` is a thin module added because F17 is mapped to “Operations” in the report's feature matrix while the report's module list omits it. This resolves the internal inconsistency without changing F17. See ADR-001.

## 4. Dependency rules

1. A module may depend on `Shared` and on another module's **public contract** (interface, DTO, event), never its internal Eloquent model.
2. Cross-module foreign keys are allowed only to stable identities: `companies`, `employees`, `users`.
3. `Reporting` does not join another module's internal tables directly; it owns read models/views.
4. Controllers and Blade templates never contain payroll formulas.
5. Domain calculation does not query the database; it receives a resolved input DTO and a rule-pack snapshot.
6. Domain events are explicit: `PayrollApproved`, `FilingFailed`, `AttendanceImported`.
7. No module reaches into another module's controller or view.

## 5. Request flow

```
HTTP
 → middleware (auth, tenant context, CSRF, throttle, security headers)
 → FormRequest validation
 → Controller (thin orchestration)
 → Application service / action
 → Domain (pure rules, value objects)
 → Repository / Eloquent
 → MySQL
 → Blade / streamed export / JSON
```

- Controllers orchestrate, not calculate.
- Form Requests validate all input server-side.
- Policies authorize records, not only routes.
- Blade escapes by default; raw HTML output is prohibited unless explicitly sanitized.
- Errors are Persian, actionable, and free of PII; technical detail goes to logs with a correlation ID.

## 6. Rules engine

### 6.1 Contracts

```php
interface RulePackResolver {
    public function forPeriod(CompanyId $company, PayPeriod $period): RulePackSnapshot;
}
```

- Selects the active pack by effective date for the payroll period.
- Throws a domain exception if no pack is active.
- Throws if overlapping active packs exist.
- Never falls back to “latest row”.

`RulePackSnapshot` is an immutable DTO containing values, brackets, insurance components, ambiguity flags, source references, and a SHA-256 checksum.

```php
final class PayrollCalculator {
    public function calculate(PayrollInput $input, RulePackSnapshot $pack): PayrollResult;
}
```

- Pure functions; no DB, no clock, no global state.
- Emits itemized lines with a `rule_key` and rounding remainder.
- Same input + same pack → same canonical hash.

### 6.2 Supporting services

| Service | Responsibility |
|---|---|
| `PreflightChecker` | Blocking/warning checks before calculation and export |
| `InsuranceExportBuilder` | Versioned insurance list from calculated results |
| `TaxReportBuilder` | Monthly/annual tax report |
| `PayslipBuilder` | Printable A4 data with reconciled totals |
| `CalculationHasher` | Canonical serialization + SHA-256 |
| `RulePackService` | Draft, compare, approve, activate, checksum |

### 6.3 No hard-coded legal values

No rate, ceiling, exemption, bracket, or formula constant may live in PHP, Blade, config, or a migration default. Values live in effective-dated rule tables and are referenced by key. Tests may use fixtures, but fixtures are labelled and not production data.

## 7. Payroll run lifecycle

```
draft → calculating → calculated → in_review → approved → locked
                                      ↘ rejected
```

| State | Meaning | Allowed edits |
|---|---|---|
| `draft` | Period open, data editable | Inputs, attendance |
| `calculating` | Job running; optimistic version lock | None |
| `calculated` | Results available | Recalculate creates new version |
| `in_review` | Reviewer examining variances/preflight | Review notes only |
| `approved` | Authorized approval recorded | No edits to items/lines |
| `locked` | Exports/archive complete; immutable | No edits; correction only |
| `rejected` | Sent back with reason | Inputs may be corrected; new run version |

Corrections never mutate a locked run:

- **Adjustment:** current-period `payroll_adjustments` referencing the original run/period.
- **Corrective run:** same period, `run_no + 1`, `supersedes_run_id` set; both retained.
- A change-impact report shows employee/line/month deltas.

## 8. Tenancy and authorization

- `companies` is the tenant root.
- Every operational table has `company_id`.
- `CompanyContext` is derived from the authenticated user and never trusted from request input.
- Eloquent global scopes are a safety net, not the only control: policies, query scopes, jobs, exports, downloads, and reports re-check company scope.
- Jobs serialize `company_id`; a job that cannot resolve a company fails closed.
- Cross-tenant IDs return 404/403 without data leakage.

## 9. Concurrency and transactions

- One transaction per employee calculation; a single bad employee does not corrupt the run.
- A short final transaction updates run status/totals.
- `payroll_runs.version` is an optimistic lock; approval re-checks status and version inside a transaction with row locking.
- Unique constraints:
  - `pay_periods(company_id, year_jalali, month_jalali)`
  - `payroll_runs(pay_period_id, run_no)`
  - `payroll_items(payroll_run_id, employee_id)`
- Long exports are queued; UI shows progress and a download link when ready.

## 10. Queues and scheduling

- Database queue only; no Redis.
- Jobs: attendance import post-processing, payroll calculation batches, export generation, notifications, backup verification.
- Idempotency keys for imports/exports.
- Bounded batch size (e.g. 500 employees — operational, not legal).
- Failed jobs visible to operators; retries bounded and idempotent.
- Scheduler: nightly backup, deadline reminders, stale-session cleanup, queue health check.

Caching is limited to derived, non-authoritative data. Rule packs and payroll results are read from the database.

## 11. Deployment topology

- Single VPS or customer on-prem server for MVP.
- Apache document root points to `public/`; app/storage outside web root.
- PHP-FPM 8.4; MySQL 8.4 LTS; TLS mandatory.
- Queue worker and scheduler supervised.
- Deploy: `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, config/route/view cache, restart workers.
- Backups encrypted outside web root; restore tested.

No Docker in MVP. Docker may be reconsidered for CI/reproducibility only with explicit approval.

## 12. Observability and failure handling

- Structured logs with correlation IDs.
- No national ID, bank account, salary amount, password, or token in logs.
- Audit log is a product feature, not a log file.
- Failed jobs/backup failures create operator notifications.
- Health checks: DB connectivity, queue backlog, storage writability, last successful backup.
- No claim of high availability; the MVP is a single-server product with tested backups.

## 13. Architectural decisions

| ADR | Decision |
|---|---|
| ADR-001 | Modular monolith and module boundaries |
| ADR-002 | Stack and verified version baseline |
| ADR-003 | Database design and 35-table refinements |
| ADR-004 | Effective-dated rules engine and immutable calculation |
| ADR-005 | Blade + Bootstrap RTL, no SPA/build tool |
| ADR-006 | Security, tenancy, encryption, audit baseline |
| ADR-007 | Environment and tooling |
| ADR-008 | Validation gates and prototype boundary |
| ADR-009 | No public API in MVP |
| ADR-010 | Phase 0 local scaffold and deferred parity |
| ADR-011 | Owner-directed Alpine host and MariaDB 11.8 substitution |
| ADR-012 | Non-production organization/employee prototype slice |
| ADR-013 | Vazirmatn typography foundation |
| ADR-014 | Layout/spacing/responsive contract |
| ADR-015 | Contracts, allowances and effective-dated salary changes |
| ADR-016 | Identity and organization hardening |
| ADR-017 | Attendance CSV import, Jalali periods, correction queue and preflight |

## 14. Revisit triggers

- Payroll batch exceeds practical single-server limits.
- Multiple companies per installation becomes a real requirement.
- A bank/portal mandates a machine-to-machine API.
- Measured frontend performance requires a build pipeline.
- A second delivery team makes module extraction beneficial.
- Security review finds the tenancy model insufficient.
