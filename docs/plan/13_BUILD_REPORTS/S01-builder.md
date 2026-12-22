# S01 builder report — Access, tenancy, audit & security hardening

Date: 2026-12-22 · branch: `feature-build` · base commit: `a22b721` (S00 merged at `52242c1`)

Built directly by the integrator fallback after the dispatched builder sub-agent failed with provider “Free usage limit reached” and made no file changes.

## Files created/modified (all within S01 §14 ownership + allowed test edits/report)

Created application files:
1. `app/Http/Middleware/AssignRequestContext.php` — validates/generates `X-Request-Id` (8–64 chars `[A-Za-z0-9._-]`, else UUIDv4), stores `correlation_id` request attribute, sets log context `request_id`, hardens session config (`http_only=true`, `same_site=lax`, `secure` configured or HTTPS), adds response header.
2. `app/Http/Middleware/SecurityHeaders.php` — companyless 403 except `logout`; owner 30-minute idle timeout with session invalidation/token regeneration and Persian error; uniform 60/min unsafe-method quota keyed by actor id or guest IP returning `errors.429`; appends exact required security headers/CSP.
3. `database/migrations/2026_12_20_010100_add_audit_context_columns.php` — additive `actor_role`, `user_agent` columns plus `request_id` index; reversible `down()`.
4. `docs/decisions/ADR-031-audit-context-tenancy-and-visibility.md` — new ADR documenting fail-closed tenancy, correlation IDs, redaction/append-only audit, visibility/auth hardening, CSP interim exception, bcrypt `G-HASH` rehash plan, and owner-gated deferrals.
5. `tests/Feature/SecurityAuditHardeningTest.php` — all 25 §12 tests with exact names (see below).

Modified application files:
6. `app/Models/Concerns/BelongsToCompany.php` — authenticated companyless queries use `whereRaw('1 = 0')`; authenticated companyless creates throw `AuthorizationException` except null-company `AuditLog` system events (companyless logout); authenticated company users get null `company_id` auto-filled; unauthenticated console/seeders stay unscoped/explicit.
7. `app/Models/AuditLog.php` — uses `BelongsToCompany`; `REDACTED = '***'`; `redactPayload()` recursive key masking via `AuditMap`; `record()` captures correlation ID, actor role, ≤255 user agent, IP, reason, and redacted payloads; `before_json`/`after_json` Attribute accessors redact on write and read; `updating`/`deleting` throw `LogicException`.
8. `resources/views/partials/shell/audit-bell.blade.php` — whole `.notif` block wrapped in `@if ($shellUser?->can('audit.view'))`; existing strings/markup unchanged.
9. `resources/views/errors/500.blade.php` — adds `کد خطا: E-500`, `شناسهٔ پیگیری: …`, and support instruction while preserving existing title/description/buttons.
10. `bootstrap/app.php` — prepends `AssignRequestContext` and appends `SecurityHeaders` to `web`; maps `App\Exceptions\{Payroll,Rules,Time}\*` to JSON 422 `{message, code: "E-DOMAIN", correlation_id}` or web redirect-back `domain` error bag; `respond` callback propagates `X-Request-Id` and security headers to exception responses.
11. `app/Support/Audit/Map/base.php` — adds `audit.login_failed` label, `email_sha256` field label, and the exact 11-key §11 sensitive list.
12. `app/Services/Identity/UserService.php` — `deactivate()` now locks the user and owner count inside `DB::transaction` with `lockForUpdate`; refuses last active owner with `ValidationException` key `user` and exact message; `user.deactivated` payload unchanged.
13. `app/Http/Controllers/Auth/LoginController.php` — per-account failed-login limiter (5 per 60 s, success clears) returning Persian 429 view; emits `audit.login_failed` for unknown/invalid and inactive accounts with only `email_sha256` and reason; preserves invalid-credentials and inactive-account error texts; route `throttle:5,1` untouched.
14. `app/Policies/CompanyPolicy.php` — removes dead `view()` method; keeps `update()`.

Allowed test edits:
15. `tests/Feature/LeaveTest.php` — replaces page-wide `assertDontSee('ثبت درخواست مرخصی')` with `<main>`-scoped assertion that main content hides both the label and `route('leave.entries.store')`; RBAC/approve assertions unchanged.
16. `tests/Feature/ExtensionPointsTest.php` — updates expected `sensitive` array to the exact §11 order.

No routes, route names, permissions, roles, CSS, configs, seeders, layouts/nav partials, or S00-owned files were edited. No new dependency.

## Tests written

`tests/Feature/SecurityAuditHardeningTest.php` (`RefreshDatabase`, `InteractsWithTenancy`), exact §12 names:
1. `test_companyless_authenticated_user_is_forbidden_on_tenant_routes`
2. `test_company_scoped_queries_fail_closed_for_companyless_users`
3. `test_companyless_user_cannot_create_a_tenant_row_without_company`
4. `test_companyless_accountant_cannot_read_audit_logs`
5. `test_audit_reads_are_scoped_to_the_actor_company`
6. `test_audit_view_gates_the_shell_activity_bell_end_to_end` (wiring assertion)
7. `test_hr_receives_no_audit_bell_labels_count_or_markup`
8. `test_audit_record_captures_request_id_actor_role_user_agent_and_reason`
9. `test_request_id_header_is_preserved_when_valid_and_replaced_when_invalid`
10. `test_audit_sensitive_keys_are_redacted_on_write_and_read`
11. `test_audit_raw_json_disclosure_never_shows_sensitive_values`
12. `test_audit_log_rejects_update_and_delete_and_exposes_no_write_route`
13. `test_failed_login_is_audited_without_password_or_plain_email`
14. `test_failed_login_for_unknown_email_is_audited_without_company`
15. `test_login_is_throttled_per_account_across_ips`
16. `test_write_requests_share_a_uniform_persian_429_throttle`
17. `test_owner_idle_timeout_invalidates_the_session`
18. `test_security_headers_and_correlation_id_are_added_to_web_responses`
19. `test_health_endpoint_is_available`
20. `test_error_page_500_shows_stable_code_and_correlation_id`
21. `test_domain_exceptions_render_persian_422_with_correlation_id`
22. `test_csrf_token_is_required_for_state_changing_web_posts`
23. `test_last_owner_deactivation_is_refused_inside_the_service_transaction`
24. `test_dead_company_policy_view_method_is_removed`
25. `test_audit_map_sensitive_keys_cover_encrypted_employee_fields`

Edge cases covered: companyless 403 both HTML and JSON + logout exemption; companyless zero-row scope for branches/employees/audit and explicit company_id rejection; `/audit-logs` 403 before query and null-company rows hidden; other-company audit rows hidden and shown only after logout; HR HTML assertions scoped to whole response except dashboard main-content date labels; invalid request IDs replaced by UUIDv4; nested and legacy raw sensitive values masked on read/write; raw JSON disclosure shows `***` only; failed-login unknown/inactive/known account without plain email/password; per-account cross-IP limit boundary and success clear; 60-request write quota boundary with Persian 429; owner vs accountant idle timeout; exact security headers/CSP and session cookie flags; `/up` 200; 500 page code/correlation/no path/leak; web + JSON domain exception mapping for three domain namespaces; production-env CSRF 419; two owners then last-owner refusal inside service with no audit row on refusal.

## Verification output

- `C:\tools\php84\php.exe -l` on all 13 touched/new PHP application + test files: `No syntax errors detected` for each.
- `composer dump-autoload` succeeds (pre-existing PSR-4 warning for S00 `BasePermissionsSeeder` only).
- `C:\tools\php84\php.exe artisan test tests/Feature/SecurityAuditHardeningTest.php`: passed, 25 tests, 297 assertions, 0 failed/errors/skipped.
- `C:\tools\php84\php.exe artisan test tests/Feature/DependentTest.php tests/Feature/SecurityAuditHardeningTest.php`: passed, 35 tests, 353 assertions.
- Full suite: 304 tests, 303 passed, 1 skipped (pre-existing `PayrollSchemaTest` S08 duplicate-run skip), 0 failures, 2394 assertions; golden checksum unchanged.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on all touched/new PHP files: passed (`{"tool":"pint","result":"passed"}`).
- `C:\tools\php84\php.exe artisan assets:css --check`: `public/css/app.css is up to date.`
- `C:\tools\php84\php.exe scripts\refactor\route-snapshot.php storage/tmp/routes-s01.txt`: `Wrote 81 routes`; `git diff --no-index docs/refactor/baseline/routes.txt storage/tmp/routes-s01.txt` empty.
- `C:\tools\php84\php.exe scripts\refactor\route-verify.php`: `All route actions resolve.`

## Deviations / spec interpretations

- **Login limiter key (§6 rule 13 vs §12 test 15).** §6 rule 13 and §4 mention “per-account+IP”; §12 test 15 is named `test_login_is_throttled_per_account_across_ips`, and ledger L-022/A01 A1-3 require per-account lockout against distributed attempts. Implemented as a per-normalized-account limiter (SHA-256 email key) across IPs, while the existing route `throttle:5,1` remains the per-IP layer; successful login clears the account counter. Test 15 asserts cross-IP lockout and success clear. No existing test weakened.
- **AuditLog exception for companyless system events.** §6 rule 2 requires companyless creates to fail; `auth.logout` for a companyless user must still be recorded with `company_id = null` (rule 3 exempts logout from 403 and §4 says existing `auth.logout` unchanged). Trait allows only `AuditLog` rows with null `company_id` when authenticated user is companyless.
- **Companyless 403 text.** `resources/views/errors/403.blade.php` does not render the exception message; middleware uses `abort(403, 'حساب کاربری به هیچ شرکتی متصل نیست.')` (for JSON, `message` carries the exact text) matching existing `DashboardController` behavior without editing the unowned 403 view.
- **Companyless bell test assertion.** The dashboard main-content heading `آخرین رویدادهای حساس` contains `آخرین رویدادها` as a substring, so test 7 asserts absence of bell markup, `.notif` selectors, empty copy, footer link and `aria-label="اعلان‌ها"` across the full HTML, and scopes the literal `آخرین رویدادها` check to the `<header>` fragment where the bell lives.
- **No spec changes were made in `docs/plan/12_SPEC_CHANGES.md` during build**; the login-key clarification above is recorded here for reviewer/integrator disposition.

## Notes

- No tests weakened, skipped, or deleted; `PayrollSchemaTest` skip untouched; `LeaveTest` fix only narrows the assertion scope to `<main>` as specified.
- `storage/tmp/` route-snapshot temp file is untracked and removed before commit; `storage/tmp/.gitignore` handling unchanged.
