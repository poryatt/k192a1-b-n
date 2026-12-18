> Superseded in part by ADR-029 (folder structure). Rewritten in cleanup Part 7.

# ADR-001: Modular Monolith and Module Boundaries

- **Status:** Proposed
- **Date:** 2026-12-13
- **Deciders:** Project owner (pending), engineering
- **Related:** `docs/ARCHITECTURE.md`, ADR-002, ADR-004

## Context

The product is a Persian-first payroll/insurance application for Iranian SMEs with 10–80 employees (technical ceiling 250). It will initially be built and operated by a very small team, deployed on a single VPS or customer on-prem server. The domain is calculation- and audit-heavy, not traffic-heavy.

The report proposes a modular monolith and explicitly excludes microservices, Redis, Docker, React, and Vue for the MVP. The report's module list includes `Shared`, `Identity`, `Organization`, `People`, `Time`, `Payroll`, `Rules`, `Statutory`, `Reporting`, `Notifications`, and `Integrations`.

## Decision

Build a **Laravel 13 modular monolith** with modules under `app/Modules/` and these boundaries:

`Shared`, `Identity`, `Organization`, `People`, `Time`, `Payroll`, `Rules`, `Statutory`, `Reporting`, `Notifications`, `Integrations`, plus a thin `Operations` module for F17.

Rules:

1. Modules communicate through public contracts (interfaces, DTOs, domain events), not each other's Eloquent models.
2. Cross-module FKs only to stable identities: `companies`, `employees`, `users`.
3. `Reporting` owns read models; it does not join internal tables directly.
4. Controllers/Blade contain no payroll formulas.
5. The calculation domain is pure and database-free.
6. One deployable, one database, no network hops.

## Alternatives considered

| Alternative | Pros | Cons | Why rejected |
|---|---|---|---|
| Microservices | Independent scaling/deploy | Distributed transactions, ops burden, latency | Grossly disproportionate for ≤250 employees and a small team |
| Single flat Laravel app | Fastest start | Entanglement of payroll/rules/statutory; harder to test and change | Fails long-term maintainability and audit boundaries |
| Modular monolith with package-per-module (Composer) | Strong isolation | Overhead, versioning, local path repos | Unnecessary at this scale; can extract later |
| Hexagonal/DDD full layering everywhere | Rigorous | Ceremony for CRUD modules | Apply DDD only to payroll/rules; CRUD stays simple |

## Consequences

**Positive:** one deployment; simple transactions; clear payroll boundary; easy local development; extraction path if needed.

**Negative:** module discipline must be reviewed; a monolith can drift into a flat app; one process failure affects all modules.

**Mitigation:** dependency tests/architecture checks; code review; module-owned contracts; no cross-module model imports; ADR-001 revisit trigger.

## Revisit triggers

- Multiple teams need independent deployment.
- Payroll batch exceeds single-server practical limits.
- A module needs a different runtime/language.
- Module boundary tests are routinely bypassed.

## References

- `FINAL_REPORT_FA.md` architecture and module sections.
- `docs/ARCHITECTURE.md`.
