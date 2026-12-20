# Evidence — platform-security (A1 auth, A2 users, A3 audit, F16, F17 backup)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

### A1

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A1 | Authentication | tested | Routes `login`, `login.store`, `logout`, `password.*`; `Auth\LoginController`, `ForgotPasswordController`, `ResetPasswordController`; `AuthenticationTest.php`, `PasswordResetTest.php` |

### A2

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A2 | User admin | tested | Routes `settings.users.index/store/activate/deactivate`; `Settings\UserController`, `App\Services\Identity\UserService`, `App\Http\Requests\Settings\StoreUserRequest`, `UserPolicy`; `UserManagementTest.php` |

### A3

| ID | Feature | Status | Evidence |
|---|---|---|---|
| A3 | Audit log | tested | Route `audit.index`; `Audit\AuditLogController`, `App\Models\AuditLog`; `DashboardAndAuditTest.php` |

### F16

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F16 | Roles, permissions, audit | tested | Routes `settings.users.*`, `audit.index`; `Settings\UserController`, `Settings\CompanySettingsController`, `App\Services\Identity\UserService`; `App\Http\Requests\Settings\{StoreUserRequest,UpdateCompanyRequest}`; `UserPolicy` and other policies; `RolesAndPermissionsSeeder`; `UserManagementTest.php`, `ReadOnlyAccessTest.php`, `DashboardAndAuditTest.php` |

### F17

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F17 | Backup and restore | service | Operational scripts `scripts/db-backup`, `scripts/db-restore-check` (shell; no HTTP or feature test). |
