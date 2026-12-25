# Evidence — platform-security (A1 auth, A2 users, A3 audit, F16, F17 backup)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

### A1

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A1 | Authentication | tested | Routes `login`, `login.store`, `logout`, `password.*`; `Auth\LoginController`, `ForgotPasswordController`, `ResetPasswordController`; `SecurityAuditHardeningTest.php` (failed-login audit without plain email/password, per-account cross-IP limiter, uniform write 429, owner idle timeout, security headers/correlation id, production CSRF); `AuthenticationTest.php`, `PasswordResetTest.php` |

### A2

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A2 | User admin | tested | Routes `settings.users.index/store/activate/deactivate`; `Settings\UserController`, `App\Services\Identity\UserService` (transaction + `lockForUpdate` last-active-owner guard), `App\Http\Requests\Settings\StoreUserRequest`, `UserPolicy`; `UserManagementTest.php`, `SecurityAuditHardeningTest.php` |

### A3

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A3 | Audit log | tested | Route `audit.index`; `Audit\AuditLogController`, `App\Models\AuditLog` (context columns, recursive `***` redaction on write/read, append-only model guard, `BelongsToCompany` scope), `AssignRequestContext`, `SecurityHeaders`, `App\Support\Audit\Map\base.php`; `DashboardAndAuditTest.php`, `SecurityAuditHardeningTest.php`, `ExtensionPointsTest.php`, `LeaveTest.php` |

### F16

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F16 | Roles, permissions, audit | tested | Routes `settings.users.*`, `audit.index`; `Settings\UserController`, `Settings\CompanySettingsController`, `App\Services\Identity\UserService`; `App\Http\Requests\Settings\{StoreUserRequest,UpdateCompanyRequest}`; `UserPolicy` and other policies (`CompanyPolicy` without dead `view`); `RolesAndPermissionsSeeder`; `UserManagementTest.php`, `ReadOnlyAccessTest.php`, `DashboardAndAuditTest.php`, `SecurityAuditHardeningTest.php` |

### F17

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F17 | Backup and restore | http+ui | `scripts/db-backup` (policy gate, private files, manifest), `scripts/db-restore-check` (required checksum, all-table parity), `app/Services/Ops/*`, `backup:run`, `backup:verify-restore`, `/exports`; `BackupRestoreHardeningTest` and `DataExportTest` written, not run. |
