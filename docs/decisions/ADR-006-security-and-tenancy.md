# ADR-006: Security, Tenancy, Encryption, and Audit Baseline

- **Status:** Proposed
- **Date:** 2026-12-13
- **Deciders:** Project owner (pending), engineering/security review
- **Related:** `docs/SECURITY.md`, ADR-003, ADR-004

## Context

The application handles national IDs, bank accounts, salaries, employment data, and statutory filings. A breach or silent tampering can cause financial loss, identity theft, legal liability, and loss of customer trust. The product is multi-tenant by `company_id`, operated by a small team, and may run on customer on-prem servers.

The report requires server-side RBAC, tenant isolation, encrypted PII with searchable hashes, append-only audit logs, CSRF protection, secure sessions, and no PII in logs.

## Decision

Adopt this baseline:

1. **Tenancy:** `companies` is the tenant root; `company_id` on every operational table; `CompanyContext` from the authenticated user only; policies/scopes/jobs/exports all re-check; cross-tenant IDs return 404/403.
2. **AuthN:** Laravel session auth; Argon2id; strong password policy; login throttling; secure cookies; session regeneration; idle timeout for privileged roles.
3. **AuthZ:** spatie/laravel-permission + Laravel policies; every route/action checked server-side; no menu-only security.
4. **PII:** national ID/bank encrypted; HMAC-SHA-256 blind index with a key separate from `APP_KEY`; last4 for display; no raw PII in logs/errors/audit payloads.
5. **Audit:** append-only `audit_logs` with actor/action/entity/redacted before-after/reason/request ID/IP/time; no update/delete path.
6. **Input/output:** Form Requests, allowlists, integer money parsing, file validation, Blade escaping, CSV formula-injection mitigation, bound SQL.
7. **Files:** private storage outside web root; authorized streaming downloads; checksums; no execution.
8. **Backups:** encrypted, off-web-root, restore tested, failure alerts.
9. **Transport:** HTTPS, HSTS after stability, CSP, nosniff, referrer policy, frame protection.
10. **Verification:** tenant/IDOR/authz/CSRF/XSS/SQLi/upload/rate-limit/session/audit tests; independent pen test before commercial release.

## Rationale

- Payroll is a high-trust, high-impact domain; “we’ll harden later” is unacceptable.
- Tenant isolation must be defense-in-depth, not a single global scope.
- Blind indexing enables duplicate detection without storing plaintext.
- Append-only audit is a product feature and a legal/operational necessity.
- The baseline is achievable with Laravel’s built-in security features and minimal dependencies.

## Alternatives considered

| Alternative | Why not |
|---|---|
| Store national ID plaintext for easy search | Privacy/legal risk; unacceptable |
| Only global Eloquent scope for tenancy | One bypass leaks data; jobs/exports need explicit scope |
| 2FA in MVP | Valuable but deferred; strong password + throttle + notification first |
| Database triggers for audit | Harder to deploy/test; application-level append-only baseline first |
| External SIEM | Overkill for MVP; revisit at scale |

## Consequences

**Positive:** clear security expectations; auditable changes; safer multi-tenancy; defensible privacy posture.

**Negative:** encryption/key management complexity; search only by exact hash; audit storage growth; more tests.

**Mitigation:** key rotation/backup procedure; redaction review; retention policy; security test suite; pen test before release.

## Revisit triggers

- A customer requires SSO/2FA/IP allowlists.
- A breach/incident reveals a gap.
- Multi-company-per-user changes tenant model.
- Legal retention/notification requirements change.
- Audit volume requires archival/partitioning.

## References

- Report security/privacy requirements.
- `docs/SECURITY.md`; `docs/database/DATABASE_SCHEMA.md` §7.
- ADR-016 implements the prototype identity hardening (owner user administration, password reset, read-only accountant audit, fail-closed dedicated national-ID key).
