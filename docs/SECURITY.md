# Security and Privacy

**Status:** Proposed baseline  
**Scope:** Application, data, deployment, and operations  
**Rule:** A control is not “implemented” until it exists in code and has been verified.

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

## 4. Authorization and tenancy

- spatie/laravel-permission for roles/permissions; Laravel policies for record-level checks.
- Every route/action checks an ability server-side; hidden menus are not authorization.
- `CompanyContext` is derived from the authenticated user, never from request input.
- Every operational query is scoped by `company_id`; global scopes are a safety net, not the only control.
- Jobs serialize `company_id` and fail closed if it cannot be resolved.
- Exports/downloads re-check authorization and tenant scope at generation and download time.
- Cross-tenant IDs return 404/403 without leaking existence or data.
- Support access: consented, time-limited, audited; not a normal tenant role.

## 5. Input and output

- Form Requests for all writes; allowlists for mass assignment.
- Integer parsing for money; reject floats and ambiguous separators; handle Persian/Latin digits explicitly.
- File uploads: allowed MIME/extensions, size/row limits, checksum, private storage, no executable paths.
- CSV/XLSX previews and exports neutralize formula injection (leading `=`, `+`, `-`, `@`, tab, CR).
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

## 7. Audit trail

`audit_logs` is append-only from the application:

- actor (`user_id`, role), action, entity type/id, company_id;
- before/after (redacted for PII/salary where not required);
- reason (required for corrections/approvals), request ID, IP, user agent, timestamp;
- no update/delete route, policy, or repository method;
- retention follows legal review; do not delete financial history.

Database-level triggers are deferred; if added, they must not create a second conflicting audit model.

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
