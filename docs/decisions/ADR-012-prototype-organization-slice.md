# ADR-012: Non-Production Organization/Employee Prototype Slice

- **Status:** Accepted for prototype only
- **Date:** 2026-12-13
- **Deciders:** Project owner (prototype authorization), engineering
- **Related:** ADR-003, ADR-005, ADR-006, ADR-008, ADR-011, `docs/SECURITY.md`, `docs/database/DATABASE_SCHEMA.md`

## Context

The owner authorized a clearly labelled **non-production** prototype with synthetic data, while all validation gates (G1–G6) and production implementation remain blocked. The repository previously contained only the Laravel skeleton and a Persian RTL shell: no authentication, no tenancy, no domain tables, and no domain tests.

The first slice must prove the safety rails that every later payroll feature depends on, without inventing payroll/legal rules:

- session authentication and server-side authorization;
- tenant isolation rooted in `companies`;
- encrypted national IDs with a searchable blind index;
- append-only audit of sensitive changes;
- an organization and employee foundation;
- Persian RTL screens, explicit empty/error states, and repeatable tests.

## Decision

Implement the following as a prototype slice, mapped to F01, F02 (partial) and F16 (partial):

1. **Authentication:** Laravel session login/logout; inactive users blocked by middleware; login throttled (`throttle:5,1`); `last_login_at` recorded; login/logout audited.
2. **RBAC:** `spatie/laravel-permission` with roles `owner`, `accountant`, `hr` and six permissions (`organization.view/manage`, `employees.view/manage`, `company.manage`, `audit.view`). Authorization is enforced by policies and explicit permission checks, never by hiding navigation.
3. **Tenancy:** `company_id` on every operational table; a `BelongsToCompany` trait applies a global scope from the authenticated user and fills `company_id` on create. Route model binding therefore returns 404 for cross-tenant IDs; policies re-check company equality.
4. **PII:** national ID encrypted with Laravel `Crypt`; HMAC-SHA-256 blind index (`config/privacy.php`, `NATIONAL_ID_HASH_KEY`, falling back to `APP_KEY` for local/testing); only last four digits displayed. National IDs are excluded from audit payloads and model serialization.
5. **Organization:** `companies`, `branches`, `departments`, `positions` with tenant-scoped uniqueness. Branches/departments/positions support create and update; no delete route while history may exist.
6. **Employees:** `employees` with unique `(company_id, employee_no)` and `(company_id, national_id_hash)`, encrypted national ID, 10-digit format check, status transitions, optional branch/department/position. No delete route. Employee create/update audited.
7. **Audit:** append-only `audit_logs` (no `updated_at`, no update/delete route) with actor, action, entity, redacted before/after, reason, request ID, IP and timestamp. Only `owner` may read it.
8. **UI:** Persian RTL Blade screens for login, dashboard, employee list/form/show, organization, company identity, and audit; Bootstrap RTL/Vazirmatn/Alpine local assets; explicit empty and error states; Jalali display via Verta.
9. **Data:** synthetic company with six employees and three demo users; no real data. Demo password is documented on the login page and in handoff docs.
10. **Tests:** feature tests for authentication, throttling, RBAC, tenant isolation, employee validation/encryption, audit behavior, and dashboard states. Tests use in-memory SQLite.

## Explicit non-goals

- No payroll, insurance, tax, contract, allowance, attendance, leave, rule-pack, payslip, filing, backup or deadline feature.
- No legal/rate value is introduced; basis fields remain null and read-only.
- No production readiness, MySQL 8.4 parity, TLS, PHP-FPM, durable storage, or gate closure is claimed.
- Bank details/Sheba, dependents, documents, password reset, user administration and a read-only accountant/auditor role are deferred.

## Consequences

**Positive:** later payroll features inherit working authentication, authorization, tenancy, encryption and audit; cross-tenant and privilege tests exist; the demo is inspectable end to end.

**Negative / risks:** the slice adds two report-specified dependencies; the global scope is defence in depth, not a substitute for policies; the fallback blind-index key is acceptable only for local/testing; SQLite test results are not MySQL 8.4 evidence; forms accept Gregorian dates while display is Jalali; no browser accessibility pass has been run.

## Revisit conditions

- Before any real employee data: provision a dedicated `NATIONAL_ID_HASH_KEY`, rotate the demo credentials, remove demo seeding, and run the MySQL 8.4 migration/test pass.
- Before payroll calculation: approve a versioned rule pack (G4) and add preflight/audit coverage for calculations.
- If per-tenant role customisation is required, revisit spatie team scoping.
