# ADR-031 — Audit context, tenancy fail-closed, and security visibility baseline

- **Date:** 2026-12-22
- **Status:** Implemented for the non-production prototype
- **Supersedes:** nothing
- **Extends:** ADR-003 (database design), ADR-006 (security, tenancy, audit), ADR-016 (identity and organization hardening)
- **Related:** [`docs/SECURITY.md`](../SECURITY.md), [`docs/plan/03_SLICES/S01-access-tenancy-audit-security.md`](../plan/03_SLICES/S01-access-tenancy-audit-security.md)

## 1. Context

S01 closes the tenancy, audit-trail, and HTTP/session hardening gaps tracked in the feature ledger (L-011, L-015, L-018–L-026, and related rows). The prototype previously:

- applied the company global scope only when a user had a non-null `company_id`, so an authenticated companyless user could read every tenant's rows;
- rendered the shell activity bell for every authenticated role, even roles without `audit.view`;
- stored audit payloads without redaction and without actor role, user agent, or a trustworthy request correlation id;
- had no append-only model guard, no security headers, no uniform write throttle, no owner idle timeout, no failed-login audit, and no domain-exception HTTP mapping;
- left the last-active-owner check in a controller check-then-act path instead of the service transaction.

## 2. Decision

### 2.1 Tenancy fails closed

`BelongsToCompany` scopes every query to `whereRaw('1 = 0')` for an authenticated user with `company_id === null`. The same user creating any tenant row without a company (or with an explicit company id) receives `AuthorizationException`. Unauthenticated console/seeders keep explicit company control. `SecurityHeaders` returns a 403 with the existing message `حساب کاربری به هیچ شرکتی متصل نیست.` on all authenticated web routes except `logout`; `AuditLog` uses the trait so authenticated reads are company-scoped while console/seeder reads remain unscoped. The existing explicit controller filters stay in place as defense in depth.

### 2.2 Audit context and correlation id

`AssignRequestContext` is prepended to the `web` middleware group. It accepts `X-Request-Id` only when it matches 8–64 characters from `[A-Za-z0-9._-]`; otherwise it generates a UUIDv4. The value is stored on the request attribute `correlation_id`, added to the log context (`request_id`), and returned as the response `X-Request-Id` header. Exception-rendered responses receive the same header and security headers through the `Exceptions::respond` callback. `AuditLog::record` captures `request_id`, `actor_role` (first role name or null), `user_agent` (truncated to 255 characters), `ip`, and the supplied `reason`. The additive migration adds `audit_logs.actor_role`, `audit_logs.user_agent`, and an index on `request_id`.

### 2.3 Redaction and append-only audit

Sensitive keys listed in `AuditMap::all()['sensitive']` — `password`, `remember_token`, `national_id`, `national_id_encrypted`, `national_id_hash`, `bank_account`, `bank_account_encrypted`, `bank_iban`, `bank_card`, `sheba`, `sheba_encrypted` — are replaced recursively with `***` on write and on read/display. The audit diff keeps rendering `پوشیده` for sensitive keys; raw JSON disclosure can show only `***`. `AuditLog` model `updating` and `deleting` events throw `LogicException`; no PUT/PATCH/DELETE route targets `audit-logs`. Database triggers remain deferred per `docs/SECURITY.md` §7.

### 2.4 Visibility and authentication hardening

The whole shell activity bell partial is rendered only for users with `audit.view`; roles without it receive no bell markup, labels, or counts. Failed logins emit `audit.login_failed` with only `after_json.email_sha256` (SHA-256 of the normalized lowercase/trimmed email) and reason `invalid_credentials` or `inactive_account`; plain email and password are never stored, and the invalid-credential response text remains `ایمیل یا رمز عبور نادرست است.`. Login failures are limited per normalized account (5 failures per 60 seconds, across IPs; the existing route `throttle:5,1` remains), returning the Persian `errors/429` view, and a successful login clears the counter.

`SecurityHeaders` enforces a uniform write quota of 60 unsafe requests per minute per authenticated actor (or guest IP), configurable through `config('security.write_per_minute', 60)`, returning the existing Persian `errors/429` view. Owners are logged out after 30 minutes without a request (`config('security.privileged_idle_minutes', 30)`) with session invalidation, token regeneration, and the error `نشست شما به دلیل بی‌فعالی طولانی بسته شد؛ دوباره وارد شوید.`. Session cookies are hardened to `http_only=true`, `same_site=lax`, and `secure` from configuration or HTTPS; production deployments must set `SESSION_SECURE_COOKIE=true` (documented, not defaulted in code).

Every web response carries `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`, and the CSP:

```
default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'
```

The `unsafe-inline`/`unsafe-eval` script allowances are an interim exception for the existing Alpine/Blade inline setup; replacing them with a nonce/build is out of S01 scope. No HSTS claim is made. Domain exceptions under `App\Exceptions\{Payroll,Rules,Time}\*` render as HTTP 422: JSON `{message, code: "E-DOMAIN", correlation_id}` or a web redirect back with error bag key `domain`, with no stack trace. The 500 page shows stable code `E-500` and the correlation id while preserving its existing Persian copy.

The last-active-owner guard is enforced inside `UserService::deactivate` within `DB::transaction` using `lockForUpdate`, throwing `ValidationException` under key `user` with `آخرین مالک فعال شرکت را نمی‌توان غیرفعال کرد؛ ابتدا مالک فعال دیگری تعیین کنید.`. The dead `CompanyPolicy::view` method is removed; `update` remains.

### 2.5 Owner-gated exceptions and documented deferrals

- **G-HASH:** hashing stays bcrypt (cost 12 outside testing). Switching to Argon2id is not done in S01; the rehash plan remains an owner decision (verify current hashes on login with `Hash::needsRehash` before any driver change).
- **G-USERS / G-SUPPORT:** no user edit, role change, delete, admin password reset, support role, or support session routes are added.
- **G-MAIL:** mail transport stays `log`/`array`; no real mailer or delivery claim.
- **G-LEGAL:** retention remains retain-by-default with no purge command, and segregation of duties stays as seeded.
- **Payroll schema skip:** the duplicate active payroll-run test remains skipped for S08.
- **S12:** composer query suppression and notification replacement of the bell remain S12 work.

## 3. Consequences

- Companyless users fail closed on reads and writes; `logout` remains available so they can clear their session.
- Audit rows are masked at rest and on display; legacy raw rows are masked on model read, though an out-of-band SQL reader could still see historical values until a controlled cleanup is approved.
- Correlation ids tie HTTP responses, error pages, logs, and audit rows together without trusting arbitrary client header values.
- The uniform write quota sits above route-specific throttles and returns the existing Persian 429 page.
- Security headers apply to normal web responses and exception-rendered responses; health `/up` stays outside the web group.

## 4. Alternatives considered

- Database triggers for append-only audit: deferred; model guards and route absence suffice for the prototype.
- CSP nonce or Alpine build: rejected for S01 to avoid new dependencies/build tooling and the documented `unsafe-inline` interim exception applies.
- Changing the hashing driver to Argon2id: deferred under `G-HASH`.
- Real mail transport, support access, retention purge, and user lifecycle administration: deferred under owner gates `G-MAIL`, `G-SUPPORT`, `G-LEGAL`, and `G-USERS`.
