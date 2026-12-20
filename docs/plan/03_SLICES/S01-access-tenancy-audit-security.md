# S01 — Access, tenancy, audit & security hardening

## 1. Goal (≤5 lines) and ledger IDs covered
Make tenancy fail closed, make the audit trail trustworthy (request context, redaction, append-only, `audit.view` visibility) and make the auth/session/header baseline explicit — with no new user-facing feature.
Covered (built): L-011, L-012, L-014, L-015, L-018–L-026, L-157, L-164, L-170, L-171, L-178, L-185, L-189, L-191, L-196, L-197, L-207, L-210, L-226, L-235.
Covered (owner-gated, no code): L-237/L-238/L-239 (`G-USERS`, `G-MAIL`, `G-SUPPORT`), L-245 (`G-LEGAL` retention), L-247 (`G-LEGAL` segregation of duties).
Out of S01: `PayrollSchemaTest` duplicate-run skip (L-157 remainder) stays skipped for S08; rule-pack/RuleValue tenancy (L-226 remainder) is S06.

## 2. Status now: existing code to KEEP / MODIFY / DELETE (paths + reason)
| Path | Action | Reason / evidence |
|---|---|---|
| `app/Models/Concerns/BelongsToCompany.php` | MODIFY | Scope applies only when `company_id !== null` (`:21-26`); companyless authenticated users read all tenants (A01 TEN-3). |
| `app/Models/AuditLog.php` | MODIFY | `request_id` reads only `X-Request-Id` (`:60`); no actor role/user agent; no update/delete guard; raw payloads stored (`:40-63`). |
| `resources/views/partials/shell/audit-bell.blade.php` | MODIFY (S00 handoff) | Bell/popover renders for every authenticated user; only footer link gated (`layouts/app.blade.php:224-281`, pre-S00). |
| `resources/views/errors/500.blade.php` | MODIFY | No stable code or correlation ID; copy promises logged detail (`:10`). |
| `app/Http/Middleware/AssignRequestContext.php` | CREATE | No middleware generates/forwards a request ID (A01 §3 request_id artifact). |
| `app/Http/Middleware/SecurityHeaders.php` | CREATE | No security headers; no uniform write throttle; no privileged idle timeout (A10 D8/D9, A01 D8). |
| `bootstrap/app.php` | MODIFY | Registers only `active` alias (`:15-19`); no web middleware, no domain-exception mapping. |
| `database/migrations/2026_12_20_010100_add_audit_context_columns.php` | CREATE | `audit_logs` has no `actor_role`/`user_agent` (`2026_12_13_162340:11-30`). |
| `app/Support/Audit/Map/base.php` | MODIFY | Sensitive list is stale (`:8`); no label for failed login. |
| `app/Services/Identity/UserService.php` | MODIFY | `deactivate()` has no last-owner guard (`:45-68`); controller check is check-then-act (`UserController.php:59-63`). |
| `app/Http/Controllers/Auth/LoginController.php` | MODIFY | Failed login throws before any audit (`:24-28`); no per-account limit. |
| `app/Policies/CompanyPolicy.php` | MODIFY (delete `view()`) | `view()` is never invoked (`:10-13`, A01 §3). |
| `app/View/Composers/ShellComposer.php` | KEEP | Queries remain; S01 gates render in the handoff partial (no disclosure). Query suppression is S12 notification work. |
| `app/Http/Controllers/Audit/AuditLogController.php` | KEEP | `audit.view` + explicit company filter (`:14-30`); companyless 403 comes from the new web gate. |
| `app/Http/Controllers/Organization/OrganizationController.php`, `Settings/UserController.php`, `routes/web.php`, `routes/modules/*.php`, `config/session.php`, `config/hashing.php`, `.env.example`, seeders | KEEP | Owned by S00/S02 or not needed; no route/config edits in S01. |
| `tests/Feature/LeaveTest.php:501-506` | MODIFY (test) | Red: bell label «ثبت درخواست مرخصی» (`Map/leave.php:6`) appears in `<header>`; main content correctly hides the form (A06 D1). |
| `tests/Feature/ExtensionPointsTest.php:73-78` | MODIFY (test) | Asserts the exact old `sensitive` array. |

## 3. Scope in / out (out = explicit)
In: fail-closed trait; companyless HTTP gate; audit columns/context/redaction/append-only/scope; `audit.view` bell gate; failed-login audit; per-account+IP login limit; uniform write throttle; owner idle timeout; cookie/header baseline; 500 correlation ID; domain-exception HTTP mapping; last-owner guard; dead policy method; LeaveTest fix.
Out: new routes/permissions/roles; user edit/role change/delete/admin password reset (`G-USERS`); support role/session (`G-SUPPORT`); retention purge (`G-LEGAL`); segregation-of-duties changes (`G-LEGAL`); Argon2id switch/rehash (`G-HASH`, documented exception); real mail transport (`G-MAIL`); DB audit triggers; CSP nonce/Alpine CSP build; composer query suppression (S12); onboarding/rules/payroll audit call sites (S02/S06/S08); `PayrollSchemaTest` skip (S08).

## 4. Actors and permissions (existing names only)
| Action | owner | accountant | hr | Enforcement |
|---|---:|---:|---:|---|
| `GET /audit-logs` (`audit.view`) | allow | allow | 403 | existing permission + company gate |
| Shell activity bell | visible | visible | hidden | `audit.view` in S00 partial |
| `POST /settings/users/{user}/deactivate` (`users.manage`) | allow | 403 | 403 | `UserPolicy` + service last-owner guard |
| Last active owner deactivation | refused | — | — | `UserService` transaction + lock |
| Any route as authenticated companyless user | 403 | 403 | 403 | `SecurityHeaders` gate (except `logout`) |
| Failed login (`audit.login_failed`) | system-emitted for all roles/guests | | | `LoginController` |
| Write requests (all roles/guests) | 60/min | 60/min | 60/min | `SecurityHeaders` quota (route throttles still first) |
| User edit/role/delete/admin reset/support access | none | none | none | owner gates above |

## 5. Database
`database/migrations/2026_12_20_010100_add_audit_context_columns.php` — additive only:
```php
Schema::table('audit_logs', function (Blueprint $table): void {
    $table->string('actor_role', 32)->nullable()->after('user_id');
    $table->string('user_agent', 255)->nullable()->after('ip');
    $table->index('request_id', 'audit_logs_request_id_index');
});
// down: dropIndex('audit_logs_request_id_index'); dropColumn('user_agent'); dropColumn('actor_role');
```
Existing columns/indexes/FKs unchanged: `company_id` FK restrict, `user_id` FK nullOnDelete, `action` 60, `entity_type` 80, `entity_id`, `before_json`/`after_json` json nullable, `reason` 255, `request_id` 64, `ip` 45, `created_at`; indexes `(company_id,created_at)`, `(entity_type,entity_id)`. No destructive change; SQLite ignores `after` and supports `dropColumn` (PHP 8.4).
`AuditLog`: add `actor_role`, `user_agent` to `$fillable`; no factory (tests use `AuditLog::record`). `company_id` stays nullable for console/seed rows.

## 6. Rules (numbered, testable)
1. Authenticated user with `company_id === null`: every `BelongsToCompany` query is scoped to zero rows (`whereRaw('1 = 0')`); never unscoped.
2. Same user creating a tenant row with null `company_id` gets `AuthorizationException` (403); explicit `company_id` is allowed only for unauthenticated console/seeders.
3. Same user on any authenticated web route gets 403 with existing text `حساب کاربری به هیچ شرکتی متصل نیست.` (reused from `DashboardController:18`), except `logout`.
4. `AuditLog` uses `BelongsToCompany`: authenticated reads are company-scoped; console/seeder reads stay unscoped; explicit controller filters remain.
5. A companyless viewer can never read `/audit-logs` or null-company rows (403 before query).
6. Bell markup, action labels, times and today count render only with `audit.view`; roles without it receive no bell text/HTML and no audit metadata.
7. Every `AuditLog::record` stores `request_id` = correlation ID (8–64 chars `[A-Za-z0-9._-]` from `X-Request-Id`, else generated UUIDv4), `actor_role` = first role name or null, `user_agent` ≤255, `ip`, and the passed `reason`.
8. The same correlation ID is returned in response header `X-Request-Id`; invalid headers are replaced, never echoed.
9. Sensitive keys are replaced with `***` on write and on read/display: `password, remember_token, national_id, national_id_encrypted, national_id_hash, bank_account, bank_account_encrypted, bank_iban, bank_card, sheba, sheba_encrypted` (recursive arrays).
10. `نمایش دادهٔ خام` may show `***` but never a sensitive value; the diff keeps showing `پوشیده` for sensitive keys.
11. `audit_logs` is append-only: model `updating`/`deleting` throw `LogicException`; no PUT/PATCH/DELETE route targets `audit-logs`; DB triggers remain deferred.
12. Failed login emits `audit.login_failed` with `after_json.email_sha256` = SHA-256 of normalized email, `reason` = `invalid_credentials` or `inactive_account`; never password/plain email; response text stays `ایمیل یا رمز عبور نادرست است.`
13. Login limit: 5 failed attempts per normalized email+IP per 60 s → 429 (`errors/429`); successful login clears the counter; route `throttle:5,1` remains.
14. Uniform write throttle: 60 unsafe requests/min per actor (or IP for guests) → Persian `errors/429`; `config('security.write_per_minute', 60)`.
15. Owner idle timeout: 30 min without a request (`config('security.privileged_idle_minutes', 30)`) logs out, invalidates session/token and redirects to login with `نشست شما به دلیل بی‌فعالی طولانی بسته شد؛ دوباره وارد شوید.`
16. Session cookie: `http_only=true`, `same_site=lax`; `secure` = configured value or HTTPS request; production must set `SESSION_SECURE_COOKIE=true` (documented, not defaulted).
17. Every web response carries `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()` and CSP `default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'` (inline script interim documented in ADR-031; no HSTS claim).
18. 500 page shows stable code `E-500` + correlation ID; no stack/path/PII; existing Persian copy preserved.
19. `App\Exceptions\{Payroll,Rules,Time}\*` render 422: JSON `{message, code:"E-DOMAIN", correlation_id}`; web redirect back with error bag `domain`; no stack trace.
20. Last-owner guard runs inside `DB::transaction` with `lockForUpdate`; message `آخرین مالک فعال شرکت را نمی‌توان غیرفعال کرد؛ ابتدا مالک فعال دیگری تعیین کنید.`; applies to all service callers.
21. `CompanyPolicy::view` is removed; `update` stays.
22. `/up` returns 200; logs carry `request_id` context; no sensitive values are logged.
23. Hashing stays bcrypt (cost 12 outside testing) under documented exception `G-HASH`; no silent driver switch; ADR-031 records the rehash plan.
24. Retention stays retain-by-default with no purge command (`G-LEGAL`); segregation of duties stays as seeded (`G-LEGAL`); no lifecycle/support routes (`G-USERS`/`G-SUPPORT`); mail stays `log`/`array` (`G-MAIL`).
25. `LeaveTest` fix scopes the assertion to `<main>`; the RBAC assertions (no create/decide for accountant, no approve for HR) are unchanged.

## 7. Service API (no controller logic; services own transactions + audit)
- `App\Models\AuditLog::record(string $action, string $entityType, ?int $entityId = null, ?int $companyId = null, ?array $before = null, ?array $after = null, ?string $reason = null): self` — unchanged signature; adds context columns and redacts payloads.
- `App\Models\AuditLog::redactPayload(mixed $payload): mixed` — recursive sensitive-key masking; public for future slices.
- `App\Models\AuditLog::REDACTED = '***'`.
- `App\Http\Middleware\AssignRequestContext::handle(Request $request, Closure $next): Response` — correlation ID, log context, session config hardening, response header.
- `App\Http\Middleware\SecurityHeaders::handle(Request $request, Closure $next): Response` — companyless 403, owner idle timeout, write quota (429 view), headers.
- `App\Services\Identity\UserService::deactivate(User $user): void` — now throws `ValidationException` (key `user`) for the last active owner; transaction + lock; `user.deactivated` payload unchanged.
- Exceptions: `Illuminate\Auth\Access\AuthorizationException` (rules 2), `LogicException` (rule 11), `ValidationException` (rule 20), domain `RuntimeException` subclasses mapped by rule 19.
- Emitted audit actions: new `audit.login_failed` (payload `email_sha256`, reason `invalid_credentials|inactive_account`); existing `auth.login`/`auth.logout`/`user.*` unchanged.

## 8. FormRequests
None — uses existing requests (`LoginRequest`, `StoreUserRequest`, etc.); no new rules/messages.

## 9. Routes
No new route, URI, name, verb or controller action. `routes/web.php` and `routes/modules/*.php` are untouched.
| Existing route | Middleware / handler | S01 effect |
|---|---|---|
| `POST /login` (`login.store`) | `web,guest,throttle:5,1` → `LoginController@store` | per-account+IP limiter + `audit.login_failed` |
| `POST /logout` (`logout`) | `web,auth,active` → `LoginController@destroy` | unchanged audit; exempt from companyless 403 |
| `GET /audit-logs` (`audit.index`) | `web,auth,active` + `audit.view` → `AuditLogController@index` | company gate 403; scope/redaction |
| all `web` routes | `bootstrap/app.php`: prepend `AssignRequestContext`, append `SecurityHeaders` | ID/header/session/quota/idle |
| `GET /up` | health (no web group) | unchanged, 200 |
Route snapshot must remain 81 lines, byte-identical (group middleware is stored as `web`).

## 10. Views and UI (exact existing Persian strings; no inline JS/CSS)
- `partials/shell/audit-bell.blade.php`: wrap the whole `.notif` block in `@if ($shellUser?->can('audit.view'))`; keep `aria-label="اعلان‌ها"`, `title="اعلان‌ها"`, `آخرین رویدادها`, `اعلان تازه‌ای نیست.`, footer `همهٔ رویدادها`. No placeholder for denied roles.
- `audit/index.blade.php` (unchanged): raw JSON now renders redacted model values (`***`); `جزئیات تغییر`, `نمایش دادهٔ خام`, `فقط خواندنی` copy untouched.
- `errors/500.blade.php`: keep title/description/buttons; add `کد خطا: E-500`, `شناسهٔ پیگیری: {{ request()->attributes->get('correlation_id') ?? '—' }}`, `این شناسه را هنگام تماس با پشتیبانی اعلام کنید.`
- States: HR sees no bell; companyless user gets 403; write limit shows existing `errors/429` copy; audit empty/filter states unchanged.

## 11. Audit labels (Persian) — `app/Support/Audit/Map/base.php`
```php
'actions' => ['system.seeded' => 'بارگذاری دادهٔ نمونه', 'audit.login_failed' => 'ورود ناموفق'],
'fields'  => ['email_sha256' => 'اثر انگشت ایمیل'],
'sensitive' => ['password','remember_token','national_id','national_id_encrypted','national_id_hash','bank_account','bank_account_encrypted','bank_iban','bank_card','sheba','sheba_encrypted'],
```
All other action labels stay in their existing map files; no label is reworded.

## 12. Tests
`tests/Feature/SecurityAuditHardeningTest.php` (new; `InteractsWithTenancy`, `RefreshDatabase`):
1 `test_companyless_authenticated_user_is_forbidden_on_tenant_routes` · 2 `test_company_scoped_queries_fail_closed_for_companyless_users` · 3 `test_companyless_user_cannot_create_a_tenant_row_without_company` · 4 `test_companyless_accountant_cannot_read_audit_logs` · 5 `test_audit_reads_are_scoped_to_the_actor_company` · 6 `test_audit_view_gates_the_shell_activity_bell_end_to_end` (**wiring assertion**) · 7 `test_hr_receives_no_audit_bell_labels_count_or_markup` · 8 `test_audit_record_captures_request_id_actor_role_user_agent_and_reason` · 9 `test_request_id_header_is_preserved_when_valid_and_replaced_when_invalid` · 10 `test_audit_sensitive_keys_are_redacted_on_write_and_read` · 11 `test_audit_raw_json_disclosure_never_shows_sensitive_values` · 12 `test_audit_log_rejects_update_and_delete_and_exposes_no_write_route` · 13 `test_failed_login_is_audited_without_password_or_plain_email` · 14 `test_failed_login_for_unknown_email_is_audited_without_company` · 15 `test_login_is_throttled_per_account_across_ips` · 16 `test_write_requests_share_a_uniform_persian_429_throttle` · 17 `test_owner_idle_timeout_invalidates_the_session` · 18 `test_security_headers_and_correlation_id_are_added_to_web_responses` · 19 `test_health_endpoint_is_available` · 20 `test_error_page_500_shows_stable_code_and_correlation_id` · 21 `test_domain_exceptions_render_persian_422_with_correlation_id` · 22 `test_csrf_token_is_required_for_state_changing_web_posts` · 23 `test_last_owner_deactivation_is_refused_inside_the_service_transaction` · 24 `test_dead_company_policy_view_method_is_removed` · 25 `test_audit_map_sensitive_keys_cover_encrypted_employee_fields`.
Test edits: `tests/Feature/LeaveTest.php::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` — replace `assertDontSee('ثبت درخواست مرخصی')` with a `<main>`-scoped assertion (`Str::between($response->getContent(), '<main', '</main>')` must not contain `ثبت درخواست مرخصی` nor `route('leave.entries.store')`; keep `assertSee($type->name_fa)` and all 403/approve assertions). `tests/Feature/ExtensionPointsTest.php::test_audit_map_is_merged_from_domain_files_with_all_four_sections` — update the expected `sensitive` array to §11 order.
Rule edge cases: invalid header replaced; nested sensitive arrays masked; throttle boundary; two owners then last-owner refusal; other-company audit rows hidden; CSRF test sets `$this->app['env'] = 'production'` for the request (Laravel skips CSRF in `testing`) and restores it.

## 13. Integration
Provides:
- `AuditLog::record(...)` and `AuditLog::redactPayload(mixed): mixed` for every slice; `audit_logs.actor_role`/`user_agent` columns.
- `AssignRequestContext` correlation ID via request attribute `correlation_id` and `X-Request-Id`; `SecurityHeaders` web gate/quota/idle.
- `UserService::deactivate(User): void` now safe for any caller (throws `ValidationException`).
- `CompanyPolicy` without `view`; `Map/base.php` sensitive list applied to all payloads.
Requires:
- `from S00: resources/views/partials/shell/audit-bell.blade.php` extracted from the existing bell and rendered inside `layouts/app.blade.php` with `App\View\Composers\ShellComposer::compose(View $view): void` variables `$shellUser`, `$shellNotifications`, `$shellTodayCount`, `$shellAuditMap` (precondition; S01 wraps the partial).
- `from S00: Database\Seeders\RolesAndPermissionsSeeder::run(): void` via `Permissions/00BasePermissionsSeeder` keeps roles `owner/accountant/hr` and `audit.view` on owner+accountant unchanged.
- Existing: `App\Support\Audit\AuditMap::all(): array`; `App\Models\User::getRoleNames(): Collection`; `App\Models\User::can(string $ability): bool`; `config('session.http_only')`, `config('session.same_site')`, `config('session.secure')`; `errors/429.blade.php`; `EnsureUserIsActive::handle(Request $request, Closure $next): Response`.
- `from S08: none`; S12 (`NotificationService`) will later replace the bell.

## 14. Files created/modified (12 application files; all in 07 §2 S01 pool)
1 `app/Models/Concerns/BelongsToCompany.php` · 2 `app/Models/AuditLog.php` · 3 `resources/views/partials/shell/audit-bell.blade.php` · 4 `resources/views/errors/500.blade.php` · 5 `app/Http/Middleware/AssignRequestContext.php` · 6 `app/Http/Middleware/SecurityHeaders.php` · 7 `bootstrap/app.php` · 8 `database/migrations/2026_12_20_010100_add_audit_context_columns.php` · 9 `app/Support/Audit/Map/base.php` · 10 `app/Services/Identity/UserService.php` · 11 `app/Http/Controllers/Auth/LoginController.php` · 12 `app/Policies/CompanyPolicy.php`.
Not counted: `docs/decisions/ADR-031-audit-context-tenancy-and-visibility.md` (new), `tests/Feature/SecurityAuditHardeningTest.php`, `tests/Feature/LeaveTest.php`, `tests/Feature/ExtensionPointsTest.php`. No CSS file (`resources/css/201-security-audit.css` not needed).

## 15. Must NOT do
| Do not | Why |
|---|---|
| Add routes, route names, permissions, roles, or edit route files | 07 §2 pool; S00 owns shared routing |
| Add user edit/role change/delete/admin reset/support access | `G-USERS`/`G-SUPPORT` owner gates; no allocated route file |
| Switch hashing to Argon2id or write a rehash migration | `G-HASH`; bcrypt documented exception in ADR-031 |
| Configure a real mailer or claim delivery | `G-MAIL`; no transport credentials/decision |
| Add retention/purge commands or legal periods | `G-LEGAL`; retain-by-default |
| Change approval/segregation-of-duties rules | `G-LEGAL`; owner-only approvals unchanged |
| Add DB triggers or a second audit model | SECURITY §7 defers triggers |
| Add CSP nonce/Alpine CSP build or remove `unsafe-inline`/`unsafe-eval` | Interim documented in ADR-031 |
| Edit `layouts/app.blade.php`, nav partials, seeders, `config/session.php`, `.env.example` | S00-owned or not in pool |
| Unskip `PayrollSchemaTest` duplicate-run case | S08 owns it |
| Reword existing Persian strings or weaken `LeaveTest` | Slice convention |

## 16. Acceptance checklist (commands + expected results)
- `php artisan test tests/Feature/SecurityAuditHardeningTest.php` → 25 passed, 0 failed.
- `php artisan test tests/Feature/LeaveTest.php` → 13 passed (previously 1 failure), 0 skipped.
- `php artisan test tests/Feature/ExtensionPointsTest.php tests/Feature/ReadOnlyAccessTest.php tests/Feature/UserManagementTest.php tests/Feature/DashboardAndAuditTest.php` → all pass.
- `php artisan test` → ≥ 296 tests / ≥ 1903 assertions; **0 failures**, 1 pre-existing skip only (`PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused`, S08); no new skips.
- `vendor/bin/pint --test` on the 12 touched PHP files → clean; full run may still report only the pre-existing `scripts/refactor/route-snapshot.php` (untouched; do not edit).
- `php scripts/refactor/route-snapshot.php storage/tmp/routes-s01.txt` → 81 routes; `git diff --no-index docs/refactor/baseline/routes.txt storage/tmp/routes-s01.txt` empty.
- `php scripts/refactor/route-verify.php` → `All route actions resolve.`
- `php artisan assets:css --check` → passes (no CSS change).
- Manual: owner/accountant see the bell; HR HTML contains no `آخرین رویدادها`; companyless user gets 403; 500 page shows `E-500` + a correlation ID matching the `X-Request-Id` response header.
