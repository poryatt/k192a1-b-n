# ADR-009: No Public API in MVP

- **Status:** Proposed
- **Date:** 2026-12-13
- **Deciders:** Project owner (pending), engineering
- **Related:** `docs/api/API_REFERENCE.md`, ADR-001

## Context

The MVP is a server-rendered Blade application for internal payroll operations. The report does not require a public API. Future V2 features (employee self-service PWA, device adapter, accounting export) may need machine interfaces, but those are not approved now.

Building a speculative API would add authentication, versioning, documentation, rate limiting, and attack surface before a measured need.

## Decision

1. MVP has **no public API**.
2. Internal contracts are application services, DTOs, and domain events — not HTTP endpoints.
3. Controllers are thin adapters over services; Blade views consume view models.
4. If a future integration is approved:
   - `/api/v1` with explicit versioning;
   - token auth (Laravel Sanctum) and per-tenant scopes;
   - idempotency keys for writes;
   - pagination/filtering and a stable error envelope;
   - contract tests and OpenAPI documentation;
   - separate threat model and rate limits.
5. No endpoint is added “just in case”.

## Rationale

- The MVP's buyer/user does not need an API.
- Every endpoint is attack surface and maintenance cost.
- Server-rendered flows already exercise the services; an API can be added later without rewriting the domain.
- The report's V2 boundaries should not be pre-built.

## Alternatives considered

| Alternative | Why not |
|---|---|
| Build REST API now for future mobile | Speculative; adds auth/versioning/security work |
| GraphQL | More complexity; no measured client need |
| Internal JSON endpoints for Alpine | Use minimal controller endpoints only where needed, scoped and authorized; not a public API |

## Consequences

**Positive:** smaller attack surface; faster MVP; simpler auth; no premature versioning.

**Negative:** V2 mobile/device work will need a new API layer; some Alpine interactions may need small internal endpoints.

**Mitigation:** keep services/DTOs clean; document future API conventions; add endpoints only with a real consumer and tests.

## Revisit triggers

- Approved V2 self-service/device/accounting integration.
- A customer requires machine export/import beyond files.
- A bank/portal mandates an API.
- Internal Alpine needs grow beyond a few scoped endpoints.

## References

- `docs/api/API_REFERENCE.md`; report V2 feature list.
