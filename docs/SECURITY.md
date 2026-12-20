# Security and Privacy

**Status:** Proposed baseline; controls marked “implemented (prototype)” below are verified only for the non-production prototype
**Scope:** Application, data, deployment, and operations  
**Rule:** A control is not “implemented” until it exists in code and has been verified.

> **Prototype implementation note (2026-12-14):** P2-02b added owner user administration, password reset, read-only accountant audit access, and a fail-closed dedicated national-ID hash key. The attendance slices (F04/F05/F06/F07 partial) added Jalali periods, strict CSV import, a pending-punch correction queue, derived attendance days, attendance-completeness preflight, then audited period close/reopen, batch void, accepted-day correction, overnight shifts, day pagination and write throttling, with `attendance.view`/`attendance.manage` permissions. Evidence and trade-offs are in ADR-016, ADR-017, ADR-018, `docs/validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`, `docs/validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`, and `docs/validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`. MySQL 8.4 parity, email delivery, time-boxed support access, formula-injection handling for future previews/exports, and the full pre-pilot security suite remain open.

---

## 1. Data sensitivity

The system processes:

- identity data (name, national ID, insurance number, birth date, contact details);
- employment data (contract, position, salary, allowances, attendance, leave);
- financial data (payroll lines, tax, insurance, bank account/Sheba);
- authentication data (password hashes, sessions, roles);
- audit data (who changed what, when, and why).

A breach can cause financial loss, identity theft, employee disputes, and legal liability. Security is a product requirement, not a hardening phase.

## 2. Threat model (summary)

| # | Threat | Impact | Primary mitigations |
|---|---|---|---|
| T1 | Cross-tenant access / IDOR | Data breach | `company_id` scoping, policies, tenant tests |
| T2 | Privilege escalation (accountant → owner) | Fraud/unauthorized approval | Server-side RBAC, segregation of duties, audit |
| T3 | PII/salary in logs or error pages | Privacy breach | Redaction, correlation IDs, no raw exceptions |
| T4 | CSRF/XSS/SQL injection/mass assignment | Account/data compromise | Laravel CSRF, Blade escaping, bindings, allowlists |
| T5 | Malicious file upload/import | RCE/data corruption | MIME/size/row limits, private storage, no execution |
| T6 | Unauthorized payslip/document/export download | Privacy breach | Authorized downloads, signed/streamed responses, audit |
| T7 | Tampering with approved payroll/audit | Fraud/loss of trust | Immutability, hashes, append-only audit, DB restrictions |
| T8 | Backup theft or failed restore | Data loss/breach | Encryption, off-web-root storage, restore drills |
| T9 | Dependency compromise | Supply-chain breach | Lock file, `composer audit`, review before updates |
| T10 | Insider/support misuse | Data breach | Least privilege, consented/time-boxed support, audit |
| T11 | Brute force/credential stuffing | Account takeover | Argon2id, throttling, strong policy, session controls |
| T12 | CSV/formula injection in exports | Client compromise | Escape leading `= + - @`, safe CSV encoding |
| T13 | Rule-pack tampering | Wrong payroll | Checksums, activation permission, audit, immutability |
| T14 | Session fixation/hijack | Account takeover | Regenerate on login, secure cookies, idle timeout |

## 3. Authentication

- Laravel session authentication; Argon2id password hashing.
- Minimum password length 12; block common/breached passwords where feasible; no forced periodic rotation without reason.
- Login throttling per account + IP; generic error message (“credentials invalid”).
- Session regeneration on login; invalidate on logout/password change.
- Cookies: `HttpOnly`, `Secure`, `SameSite=Lax` (or `Strict` where compatible), scoped path/domain.
- Idle timeout for privileged roles; absolute session lifetime.
- Password reset tokens single-use, expiring, throttled.
- 2FA is **V2** for owner/manager; MVP relies on strong password + throttle + login notification.

**Implemented for the prototype (2026-12-14):** login and password-reset requests normalize email to lowercase/trimmed; suspended users are logged out on the next request; `auth.login`/`auth.logout` are audited. Password reset uses the Laravel broker (`password_reset_tokens`), a single-use expiring token, route-level `throttle:5,1` plus broker throttling, a generic response for sent/unknown and broker-throttled requests, a uniform `429` from route throttling, a Persian notification, a password policy of at least 12 characters with letters/numbers/symbols, session revocation on success, and `auth.password_reset_requested`/`auth.password_reset` audit entries. Weak or mismatched reset passwords do not consume the token (tested). **Not verified:** real email delivery (local mail transport is not configured; tests use the array mailer), 2FA, login notification, idle timeout for privileged roles, and password-history/breach checks.

## 4. Authorization and tenancy

- spatie/laravel-permission for roles/permissions; Laravel policies for record-level checks.
- Every route/action checks an ability server-side; hidden menus are not authorization.
- `CompanyContext` is derived from the authenticated user, never from request input.
- Every operational query is scoped by `company_id`; global scopes are a safety net, not the only control.
- Jobs serialize `company_id` and fail closed if it cannot be resolved.
- Exports/downloads re-check authorization and tenant scope at generation and download time.
- Cross-tenant IDs return 404/403 without leaking existence or data.
- Support access: consented, time-limited, audited; not a normal tenant role.

**Implemented for the prototype (2026-12-14):** `owner` alone receives `users.view`/`users.manage` and can list, create, deactivate, and activate users in the same company. `UserPolicy` enforces company equality, forbids acting on one's own account, and the controller refuses deactivation of the last active owner. Deactivation suspends the account, clears `remember_token`, deletes its `sessions` rows, and is audited (`user.created`, `user.deactivated`, `user.activated`) with no credentials in payloads. There is no update, delete, role-change, or admin password-reset route. `accountant` receives `audit.view` and only read permissions across current screens; HR remains denied audit. **Attendance (2026-12-14):** `attendance.view` is granted to owner/HR/accountant; `attendance.manage` only to owner/HR. `PayPeriodPolicy` (`view`/`manage`/`close`/`reopen`), `AttendanceImportBatchPolicy` (`view`/`manage`/`void`), `AttendanceDayPolicy` (`correct`) and `AttendancePunchPolicy` compare the user's company with the record's company and expose no delete path; `accountant` cannot create/close/reopen periods, import, void batches, correct days, or resolve punches (verified by tests and browser inspection). Cross-company identifiers return 404. **Not done:** time-boxed support access, user edit/role change/delete, and admin-initiated password reset.

## 5. Input and output

- Form Requests for all writes; allowlists for mass assignment.
- Integer parsing for money; reject floats and ambiguous separators; handle Persian/Latin digits explicitly.
- File uploads: allowed MIME/extensions, size/row limits, checksum, private storage, no executable paths.
- CSV/XLSX previews and exports neutralize formula injection (leading `=`, `+`, `-`, `@`, tab, CR).

**Implemented for the prototype (attendance, 2026-12-14):** CSV import requires `attendance.manage`, UTF-8 encoding, at most 2 MB and 5,000 rows, and the exact four-column header. Original file bytes are not stored; only the original filename, SHA-256 of the bytes, counters, and row errors (line number, raw employee number, Persian message) are persisted. Malformed rows are never stored; unknown employee numbers become pending punches rather than auto-creating master data. Imported values are rendered through Blade escaping. Batch void, day correction and period close/reopen require a reason where applicable and re-check company ownership, open/closed state and day-in-period bounds server-side. Write routes use named per-user limiters: import 10/min, resolve 30/min, admin writes 20/min; exceeding them returns HTTP 429 with a Persian page. There is no attendance preview or export surface yet; formula-injection neutralization must be added with the first preview/export. **Not done:** MIME/extension sniffing beyond the UploadedFile validation, malware scanning, throttling monitoring, and throttling on non-attendance write routes.
- Blade escapes by default; raw HTML is prohibited unless sanitized with a reviewed allowlist.
- SQL via Eloquent/query builder bindings; raw SQL only with bindings and review.
- JSON responses use explicit resource fields; no model serialization of secrets.

## 6. PII encryption and search

- `national_id_encrypted` and bank account/Sheba encrypted at rest (Laravel `encrypted` cast or explicit encryption service).
- `national_id_hash` = HMAC-SHA-256 with a key **separate** from `APP_KEY`, used for exact duplicate lookup/uniqueness.
- Last 4 digits stored for masked display (`****1234`); never display full values in lists.
- Dependents' national IDs treated the same way.
- Encryption keys in environment/secret storage, not the repository; rotation procedure documented.
- Key loss is data loss: back up keys securely and separately from the database.
- Do not log decrypted values, even at debug level; audit entries store redacted before/after.

**Implemented for the prototype (2026-12-14):** `NATIONAL_ID_HASH_KEY` is required outside `local`/`testing`; `config/privacy.php` fails closed with a `RuntimeException` when it is blank, explaining how to generate it. A configured key always wins. The `APP_KEY` fallback remains only for `local`/`testing` convenience. `.env.example` documents the rule and `phpunit.xml` provides deterministic test-only values. Key rotation/migration remains an operational procedure (not automated).

## 7. Audit trail

`audit_logs` is append-only from the application:

- actor (`user_id`, role), action, entity type/id, company_id;
- before/after (redacted for PII/salary where not required);
- reason (required for corrections/approvals), request ID, IP, user agent, timestamp;
- no update/delete route, policy, or repository method;
- retention follows legal review; do not delete financial history.

Database-level triggers are deferred; if added, they must not create a second conflicting audit model.

**Implemented for the prototype (attendance, 2026-12-14):** `attendance.period_created` (year/month/derived Gregorian bounds/status), `attendance.imported` (period, filename, row counters), `attendance.punch_resolved` (before/after status and employee id, mandatory reason), `attendance.period_closed`/`period_reopened` (before/after status and reopen reason), `attendance.batch_voided` (reason and original filename) and `attendance.day_corrected` (before/after times, correction id, reason) are recorded through the existing allowlisted append-only audit log. Raw file bytes and national IDs are not stored in these payloads. Periods, batches, punches and corrections have no update/delete route for audit history; batch void sets metadata instead of deleting; pending punches are resolved, never deleted (except that a pending row can be excluded and keeps its record).

## 8. Files and exports

- Private storage outside the web root; no direct public URLs.
- Downloads streamed through an authorized controller; `Content-Disposition: attachment`; correct MIME.
- Filenames sanitized; no user-controlled path traversal.
- Exports include only the requesting tenant's data and only permitted columns.
- Payslip/document access audited where sensitive.
- Temporary export files cleaned up on a schedule.

## 9. Backups

- Nightly encrypted database + private-file backup outside the web root.
- Encryption key stored separately; restore requires both.
- Restore tested before pilot and at least quarterly.
- Backup failure raises an operator notification.
- Backups never committed to Git or stored in a public directory.
- Retention configurable; legal retention unresolved (see known issues).

## 10. Transport and headers

- HTTPS mandatory in production; HTTP redirects to HTTPS.
- HSTS after confirming HTTPS stability.
- CSP with a nonce/hash strategy; no `unsafe-inline` for scripts if avoidable; local assets only.
- `X-Content-Type-Options: nosniff`.
- `Referrer-Policy: strict-origin-when-cross-origin` or stricter.
- Frame protection (`frame-ancestors 'none'` via CSP / `X-Frame-Options: DENY`).
- Permissions-Policy minimal.

## 11. Rate limiting and abuse

- Login, password reset, imports, exports, expensive reports, and search endpoints throttled.
- Per-account and per-IP limits; progressive delay.
- Large exports queued with a per-tenant concurrency cap.
- Monitor failed login spikes and repeated authorization failures.

## 12. Error handling and logging

- User-facing errors: Persian message + stable code + correlation ID; no stack trace, SQL, path, or PII.
- Logs: structured, correlation ID, actor/company/run IDs; never national ID, bank account, salary amount, password, token, or full request body.
- Log retention defined; access restricted.
- Failed jobs/logs reviewed for sensitive leakage before enabling verbose modes.

## 13. Dependency and supply chain

- `composer.lock` committed; `composer audit` in verification.
- Review package maintainers, licenses, and release notes before major updates.
- No unvetted scripts from skill repositories or the internet executed against the project.
- Static assets pinned and licensed; verify integrity.
- CI runs tests and audit; no secrets in CI logs.

## 14. Security verification

Minimum test coverage before pilot:

- tenant isolation across list/detail/update/export/download;
- IDOR on employee, payslip, document, run, filing;
- privilege escalation matrix (each role × each sensitive action);
- CSRF on state-changing routes;
- XSS payloads in names/notes/import fields;
- SQL injection attempts on filters/sort;
- mass assignment of `company_id`, `status`, `approved_by`, salary fields;
- file upload type/size/path traversal;
- CSV formula injection;
- rate limiting and session fixation;
- audit immutability (no update/delete path);
- backup restore.

**Prototype evidence (2026-12-14):** `php artisan test` — full suite on in-memory SQLite (current totals live in `docs/ops/TESTS.md`); the same suite passed on a separate MariaDB 11.8.10 test database (29 tables, non-parity, **not** MySQL 8.4). Coverage includes owner user management, self/last-owner/tenant boundaries, password reset enumeration resistance, throttling, single-use/expired/weak-password behavior, session revocation, Persian notification, accountant read-only audit and write denial, HR audit denial, dedicated-key precedence and fail-closed behavior, credential-free audit payloads, attendance period uniqueness/month bounds, CSV header/size/row validation, duplicate file/punch rejection, pending resolution with reason and audit, period close/reopen guards and audit, batch void effects and refusal after close, append-only day correction surviving imports/void, overnight shift storage, day pagination, import/resolve/admin throttling with 429, tenant isolation, and accountant read-only attendance. Browser checks covered the forgot/reset, user-admin, attendance, and attendance-administration screens at 390/768/1024/1440 px. **Not run:** MySQL 8.4, real email delivery, attendance formula-injection preview/export cases, full RBAC matrix beyond current screens, independent penetration test, backup restore.

An independent penetration test is required before commercial release. A scanner or checklist is not proof of security.

## 15. Deferred controls (documented, not claimed)

- 2FA/SSO/IP allowlists/hardware keys.
- SIEM integration and real-time intrusion detection.
- Database audit triggers.
- Field-level encryption for every PII column beyond national ID/bank (evaluate).
- Automated key rotation.
- Formal incident-response drill (plan exists before pilot).

## 16. Incident response (minimum)

1. Contain: revoke sessions/credentials, isolate host, disable affected integration.
2. Assess: scope, data types, tenants, legal notification obligations.
3. Notify: owner, affected customers, authorities where required, within legal timelines.
4. Recover: restore from verified backup, rotate keys, patch root cause.
5. Learn: post-incident review, tests, documentation, handoff update.

Contact and escalation details are not stored in this repository; they belong in the private operations runbook.

## 17. Security definition of done

- Threat-relevant tests executed and recorded.
- Authorization checked on every new route/action.
- Tenant scope checked on every new query/job/export.
- No PII in logs/errors.
- Audit entry present for sensitive changes.
- Dependencies audited.
- Security docs and handoff updated.
- No claim of “secure” without evidence and review.
