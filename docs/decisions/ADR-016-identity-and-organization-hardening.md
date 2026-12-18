# ADR-016 — Identity and organization hardening (P2-02b)

- **Date:** 2026-12-14
- **Status:** Implemented for the non-production prototype; MySQL 8.4 acceptance run **blocked, not claimed**
- **Supersedes:** nothing
- **Extends:** ADR-006 (security/tenancy/audit), ADR-012 (prototype slice)
- **Related:** [`docs/SECURITY.md`](../SECURITY.md), [`docs/archive/plans/IMPLEMENTATION_PLAN.md`](../archive/plans/IMPLEMENTATION_PLAN.md) P2-02b, [`docs/validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md)

## 1. Context

P2-02b requires five outcomes before the prototype can be considered administratively complete:

1. an owner can create and deactivate users;
2. a read-only accountant/auditor can read the audit log without write access;
3. password reset is available without exposing whether an email exists;
4. national-ID blind indexes use a dedicated key, not `APP_KEY`;
5. the suite has been run on MySQL 8.4.

The previous slice seeded three demo users, restricted audit to `owner`, and allowed the national-ID HMAC key to fall back to `APP_KEY` in every environment. It had no password reset, no user administration, no session revocation on deactivation, and no accountant audit access. SQLite was the only test database.

This is still a **non-production prototype** with synthetic data. No gate is moved by this decision.

## 2. Requirements and constraints

- Tenant isolation, server-side authorization, and record-level policies on every new route.
- No self-deactivation and no deactivation of the last active owner.
- Suspended users must lose access immediately, including existing sessions.
- Password reset requests must not reveal whether an account exists.
- Reset tokens must be single-use, expiring, and invalidated on password change.
- Audit is append-only and must never contain passwords, reset tokens, or other credentials.
- The accountant role remains read-only; audit visibility must not create a write path.
- A dedicated national-ID HMAC key is mandatory outside `local`/`testing`; missing configuration must fail closed rather than silently use `APP_KEY`.
- Persian-first RTL UI, Persian validation messages, existing design-system components, tests, Pint, and `sh scripts/verify`.
- No new domain table, legal value, payroll feature, or dependency is introduced by this slice.

## 3. Alternatives considered

| Decision | Option | Why not chosen |
|---|---|---|
| User administration scope | Full CRUD including delete and arbitrary role edits | Deleting accounts breaks audit actor references; editing roles without a dedicated approval flow is risky in a payroll product. The prototype supports list/create/deactivate/activate only. |
| Deactivation semantics | Soft-delete the user | Soft-deleted actors remain referenced by audit; `status = suspended` is explicit, reversible, and blocks login/sessions. |
| Last-owner protection | Rely only on the actor-not-self policy | A second privileged actor could still disable the only remaining owner; an explicit active-owner count is required. |
| Password reset response | Specific success/failure messages | Enables account enumeration; a generic message is returned for known, unknown, and throttled requests. |
| Reset throttling | Only the Laravel broker throttle | Route-level `throttle:5,1` adds a second, visible limit; both are retained. |
| Reset notification | Default English Laravel notification | Violates Persian-first UI and does not state expiry/single-use clearly. |
| Session invalidation | Change password only | Existing sessions would survive a reset/deactivation; `sessions` rows are deleted and `remember_token` is rotated/cleared. |
| Accountant audit | Grant `audit.view` plus write permissions | The accountant must be able to prove and review, not alter. No write permission is granted. |
| National-ID key | Keep `APP_KEY` fallback everywhere | Rotating `APP_KEY` would silently change every blind index and break duplicate detection. |
| National-ID key | Fail if no key in local/testing too | Blocks local scaffold and CI unnecessarily; a clearly documented fallback to `APP_KEY` is allowed only there. |
| MySQL evidence | Treat MariaDB 11.8 as equivalent | MariaDB is not MySQL 8.4; parity cannot be claimed. |

## 4. Decision

### 4.1 Owner-only user administration

- Add permissions `users.view` and `users.manage`, granted only to `owner`.
- Add routes under `/settings/users`: list, create form, store, deactivate, activate. There is no update, delete, role-change, or admin password-reset route.
- `UserPolicy` enforces `users.view`/`users.manage`, same `company_id`, and forbids acting on the actor's own account. Deactivate requires an active target; activate requires a non-active target.
- The controller additionally refuses to deactivate the last active `owner` in the company with a Persian error.
- New users are created active, in the actor's company, with an email normalized to lowercase/trimmed **before uniqueness validation and storage**, an allowlisted role from `User::ROLE_LABELS`, and a password of at least 12 characters containing letters, numbers, and symbols (confirmed).
- Deactivation sets `status = suspended`, clears `remember_token`, deletes the target's `sessions` rows, and writes `user.deactivated`. Activation writes `user.activated`. Creation writes `user.created`.
- Audit payloads contain only name, email, role, and status; credentials and tokens are never stored.
- Login, forgot-password, reset-password, and user-creation email inputs are normalized to lowercase/trimmed; user-creation normalization happens before the uniqueness check. The existing `EnsureUserIsActive` middleware logs out a suspended user on the next request.

### 4.2 Password reset

- Use Laravel's password broker and the existing framework `password_reset_tokens` table.
- `GET /forgot-password` and `POST /forgot-password` (`password.request`/`password.email`), plus `GET /reset-password/{token}` and `POST /reset-password` (`password.reset`/`password.store`).
- Both POST routes are guest-only and throttled `5,1`; the broker's own throttle remains active.
- The response is the same generic Persian message for sent and unknown requests; broker-throttled attempts also return that generic message. The route-level throttle returns a uniform `429` without revealing whether the account exists.
- A request for an existing account writes `auth.password_reset_requested`. A successful reset writes `auth.password_reset`.
- A successful reset hashes and stores the new password, rotates `remember_token`, deletes every `sessions` row for the account, consumes the token, and redirects to login with a Persian success message.
- Invalid, expired, or already-used tokens return a Persian validation error. Weak or mismatched passwords are rejected before the token is consumed (tested).
- The custom `ResetPasswordNotification` is Persian, names the account, links to the named reset route, states the 60-minute single-use validity, and tells the recipient to ignore the message if they did not request it.

### 4.3 Read-only accountant audit access

- Grant `audit.view` to `accountant`; keep all existing accountant permissions read-only (`organization.view`, `employees.view`, `contracts.view`, `allowances.view`).
- Do not grant `users.view`, `users.manage`, or any write permission.
- Tests assert that the accountant can read only their own company's audit rows and has no write access to sensitive screens/endpoints; HR remains denied audit access.
- The audit screen exposes no write forms or user-administration links in the accountant view.

### 4.4 Dedicated national-ID hash key

- `config/privacy.php` resolves `NATIONAL_ID_HASH_KEY` through `App\Support\NationalIdHashKey`.
- A non-empty configured key always wins.
- `local` and `testing` may fall back to `APP_KEY` only as a development convenience.
- Every other environment throws a `RuntimeException` when the dedicated key is empty. The message explains how to generate a key and why the fallback is disabled.
- `.env.example` documents that the key must be generated once, kept stable, and never rotated casually.
- `phpunit.xml` defines deterministic, non-secret `APP_KEY` and `NATIONAL_ID_HASH_KEY` values so tests are self-contained.
- Changing the key changes every blind index by design; key backup/rotation is a deployment concern, not a silent fallback.

### 4.5 Database verification

- MySQL 8.4 is not available on the Alpine/MariaDB host. No MySQL 8.4 run is claimed.
- As an additional, explicitly non-parity check, the full suite is run against a separate MariaDB 11.8.10 database (`kabin_payroll_test`) in addition to the default in-memory SQLite run.
- The evidence, exact environment values, commands, and remaining acceptance step are recorded in [`docs/validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md).

## 5. Consequences

### Benefits

- Account provisioning and suspension are auditable and owner-controlled, with self/last-owner safeguards.
- A suspended or password-reset account loses existing sessions instead of remaining usable until expiry.
- Password reset works without account enumeration and with Persian messaging.
- The accountant can independently review the audit trail while remaining read-only.
- Production cannot start with an accidental `APP_KEY`-derived blind-index key.
- Test configuration no longer depends on a machine-local `.env`.

### Costs and trade-offs

- There is no user edit, role-change, delete, or admin-initiated password reset; an owner cannot correct a typo or change a role without a future slice. The forgot-password flow is the only self-service credential recovery.
- The last-owner rule is application-level; direct database edits are outside its protection.
- Email delivery is not configured on the local host. Tests use the array mailer and assert notification content; real SMTP delivery remains unverified.
- Session revocation depends on the `sessions` table, so a non-database session driver would need an equivalent invalidation mechanism.
- The dedicated key must be provisioned and backed up; losing it breaks duplicate detection for existing national IDs.
- MySQL 8.4 acceptance remains open; MariaDB results are not parity evidence.

### Migration and deployment impact

- No new domain migration: the slice uses the existing `users`, `sessions`, and `password_reset_tokens` tables plus spatie RBAC rows.
- A deployment outside `local`/`testing` must set `NATIONAL_ID_HASH_KEY` before boot or the application fails closed. If an existing prototype database used `APP_KEY` as the blind-index key, set the dedicated key to the same stable value before switching, or accept that existing hashes will no longer match.
- Re-running `RolesAndPermissionsSeeder` grants the new permissions and `accountant` audit access; the demo seeder remains synthetic.

## 6. Evidence

| Check | Result |
|---|---|
| Focused P2-02b suite | 27 tests / 174 assertions passed, then 31 / 200 after login and user-login additions |
| Full suite (default in-memory SQLite) | **76 tests / 390 assertions passed** |
| Full suite (separate MariaDB 11.8.10 `kabin_payroll_test`) | **76 tests / 390 assertions passed** — non-parity, not MySQL 8.4 |
| Pint | Passed |
| `sh scripts/verify` | Passed (76 tests, Pint, dependency audit, assets, typography, templates) |
| Browser pass (Chromium 158, real Apache/MariaDB) | Forgot/reset pages, owner user list/create, accountant audit at 390/768/1024/1440 px; 0 horizontal overflow, 0 console errors; labels, role options, reset hint, confirm dialog, read-only audit all verified |
| MySQL 8.4 | **Not run — unavailable**. Recorded in the database evidence file; P2-02b acceptance is not fully closed |

The P2-02b tests are `tests/Feature/UserManagementTest.php` (10), `PasswordResetTest.php` (6), `ReadOnlyAccessTest.php` (3), `NationalIdHashKeyTest.php` (5), plus 2 login/session tests in `AuthenticationTest.php` and updated audit expectations.

## 7. Revisit conditions

- A MySQL 8.4 host becomes available; run migrations, seed, and the full suite there and record the result.
- Email delivery is configured; verify a real reset email end to end, including link host/scheme and expiry.
- The owner needs user edit, role change, delete, or admin-initiated password reset; design a dedicated audited flow with last-owner protection.
- A time-boxed support-access capability is required; do not reuse the accountant role.
- Session storage changes away from the database driver; replace direct `sessions` deletion with the driver-neutral invalidation mechanism.
- Key rotation or multi-environment key management is required; document and test blind-index migration.
- The accountant needs any write capability; revisit segregation of duties (L14) before granting it.
