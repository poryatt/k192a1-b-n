# ADR-030 — Attendance device push endpoint

- **Date:** 2026-12-25
- **Status:** Implemented for the non-production prototype; test suite not yet run
- **Supersedes:** nothing
- **Narrow exception to:** ADR-009 (no public API)
- **Related:** [`docs/plan/03_SLICES/S15-attendance-device-adapter.md`](../plan/03_SLICES/S15-attendance-device-adapter.md)

## 1. Context

Attendance devices cannot log in as a person. ADR-009 allows no public API.

## 2. Decision

- One exception only: `POST /api/attendance/push`.
- Bearer (or `X-Device-Token`) token per device, scoped to one company. Only its SHA-256 hash and a 12-character prefix are stored. No user session.
- Tokens are issued by the operator CLI and shown once. There is no HTTP administration.
- The route removes the `web` middleware group (CSRF, session, cookies), because the public route loader sits inside the `web` routes file.
- Generic JSON or CSV only, fed unchanged into `AttendanceImportService`. No vendor protocol or SDK (`G-DEVICE`).
- Limit of 60 requests per minute per IP, applied before token checks.
- Issue, revoke, accepted and rejected pushes are audited without payload or PII. Request-shape errors and 401s are not audited.

## 3. Consequences

- A vendor adapter needs real samples, protocol approval and a new slice.
- The specification's ADR-009 future-API conventions (`/api/v1`, Sanctum, idempotency keys) are not adopted here; repeated files are refused by the existing file dedupe.
