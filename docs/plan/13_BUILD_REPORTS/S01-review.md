# S01 review — Access, tenancy, audit & security hardening

Reviewer: fresh read-only reviewer (did not build S01) · Date: 2026-12-22
Verdict: **PASS** (0 findings)

## Findings

| file:line | spec section | expected | actual | fix |
|---|---|---|---|---|
| none | — | — | — | — |

## Accepted spec interpretations / reviewer notes

These were checked against the spec, named tests and ownership pool; they are recorded for integrator disposition, not counted as findings:

1. **Login limiter key (§6 rule 13 vs §12 test 15).** `LoginController.php:27-35` keys the controller limiter by normalized account (`login:` + SHA-256 of trimmed/lowercased email) across IPs and clears it on success; the existing route `throttle:5,1` remains the per-IP layer. `test_login_is_throttled_per_account_across_ips` passes (cross-IP block at attempt 6, clear after successful login). This matches the §4 per-account+IP intent and test 15; spec wording "email+IP" is imprecise (already noted in the builder report).
2. **Companyless `AuditLog` creation exception (§6 rule 2 vs rule 3/test 1).** `BelongsToCompany.php:48-53` permits only `AuditLog` rows with `company_id === null` when the authenticated actor is companyless, so `POST /logout` still records `auth.logout` with null company (test 1); all other null/explicit-company creates by a companyless user throw `AuthorizationException` (test 3).
3. **HR response and the literal `آخرین رویدادها` (§6 rule 6 / §16 manual).** The bell partial is fully wrapped and renders nothing for HR (`audit-bell.blade.php:1,60`). The untouched dashboard main-content card heading `آخرین رویدادهای حساس` (`dashboard.blade.php:147`, pre-existing and outside S01 ownership) contains the manual's phrase as a substring; test 7 asserts full-HTML absence of bell markup/labels/empty/footer/aria and `<header>` absence of the bell label. This is the manual wording's pre-existing dashboard overlap, not bell leakage.
4. **Companyless HTML 403 copy (§6 rule 3).** `SecurityHeaders.php:19-21` uses `abort(403, 'حساب کاربری به هیچ شرکتی متصل نیست.')`; JSON responses carry the exact text (test 1), while the untouched shared `errors/403.blade.php` does not render exception messages (same as baseline `DashboardController.php:18`). No S01-owned view change was available/required.
5. **W4 controller grep caveat.** Among controllers, only `LoginController.php` changed; it contains no `DB::` and no inline `validate()`. It contains `AuditLog::record` at lines 39, 63 (new `audit.login_failed`, explicitly required by §4 Enforcement `LoginController`, §9 table and §12 tests 13–15) and 81, 91 (pre-existing `auth.login`/`auth.logout`, unchanged). Other controllers' pre-existing `AuditLog::`/`DB::` calls (`ForgotPasswordController.php:33`, `OnboardingController.php:28,57`, `ResetPasswordController.php:34,41,43`, `CompanySettingsController.php:32`) are untouched baseline outside S01's diff. Preserving the spec-mandated auth-controller audit pattern is consistent with the existing structure; no new service path exists in S01's 12-file ownership pool.

## Checklist evidence

### §16 item 1 — `SecurityAuditHardeningTest.php` (25 passed, 0 failed)

`C:\tools\php84\php.exe artisan test tests/Feature/SecurityAuditHardeningTest.php`

```json
{"tool":"phpunit","result":"passed","tests":25,"passed":25,"assertions":297,"duration_ms":25786}
```

`--testdox` shows all 25 tests and `OK (25 tests, 297 assertions)`. A scripted diff of the 25 §12 test names against the 25 methods in `SecurityAuditHardeningTest.php` found 0 missing/extra names. Wiring assertion `test_audit_view_gates_the_shell_activity_bell_end_to_end` passes (owner + accountant GET `/dashboard`: `.notif`, `notif__panel`, `آخرین رویدادها`, `همهٔ رویدادها`, `href=route('audit.index')`); HR counterpart test passes (`class="notif"`, `notif__`, `اعلان تازه‌ای نیست.`, `همهٔ رویدادها`, `aria-label="اعلان‌ها"` absent; `<header>` has neither `آخرین رویدادها` nor `همهٔ رویدادها`). Edge cases covered by the passing tests: invalid/oversize header replaced by UUIDv4, nested/legacy sensitive payload masking, 60/61 write boundary, two owners then last-owner refusal, other-company audit rows hidden, production-env CSRF 419 restored in `finally`.

### §16 item 2 — `LeaveTest.php` (13 passed, 0 failed/skipped)

`C:\tools\php84\php.exe artisan test tests/Feature/LeaveTest.php`

```json
{"tool":"phpunit","result":"passed","tests":13,"passed":13,"assertions":227,"duration_ms":17603}
```

The diff only replaces the old page-wide assertion with `<main>`-scoped `Str::between($response->getContent(), '<main', '</main>')` checks (`LeaveTest.php:503-510`); `assertSee($type->name_fa)` and all 403/approve assertions remain unchanged.

### §16 item 3 — related suites all pass

`C:\tools\php84\php.exe artisan test tests/Feature/ExtensionPointsTest.php tests/Feature/ReadOnlyAccessTest.php tests/Feature/UserManagementTest.php tests/Feature/DashboardAndAuditTest.php`

```json
{"tool":"phpunit","result":"passed","tests":22,"passed":22,"assertions":153,"duration_ms":21148}
```

### §16 item 4 — full suite (≥296 tests / ≥1903 assertions, 0 failures, 1 known skip only)

`C:\tools\php84\php.exe artisan test`

```json
{"tool":"phpunit","result":"passed","tests":304,"passed":303,"assertions":2394,"duration_ms":130670,"skipped":1}
```

- Golden total checksum unchanged (`cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`).
- Skip identity confirmed: `PayrollSchemaTest.php:254-259` `test_duplicate_active_run_for_the_same_period_is_refused` (`markTestSkipped('One active run per company/period is enforced by W2-PAY-05 PayrollRunService.')`). Standalone `PayrollSchemaTest` = 10 tests / 9 passed / 1 skipped / 45 assertions; filtered skip test = 1 skipped. No new skips; `PayrollSchemaTest.php` untouched.

### §16 item 5 — Pint

`C:\tools\php84\php.exe vendor/bin/pint --test <12 §14 files + 3 touched tests>` → `{"tool":"pint","result":"passed"}`.
Full `C:\tools\php84\php.exe vendor/bin/pint --test` → `{"tool":"pint","result":"passed"}` (no pre-existing failure reported). `php -l` on all 13 touched/new PHP files → `No syntax errors detected` for each.

### §16 item 6 — route snapshot, baseline identity, route verify

- `php scripts/refactor/route-snapshot.php storage/tmp/routes-s01.txt` → `Wrote 81 routes`; line count 81.
- `git diff --no-index docs/refactor/baseline/routes.txt storage/tmp/routes-s01.txt` → empty (exit 0); both files 6010 bytes; byte-identical.
- `php scripts/refactor/route-verify.php` → `All route actions resolve.`
- Spec §9 snapshot lines present: `GET audit-logs | audit.index | web,auth,active`; `POST login | login.store | web,guest,throttle:5,1`; `POST logout | logout | web,auth,active`. `routes/web.php` and `routes/modules/*.php` have no diff.

### §16 item 7 — CSS check

`C:\tools\php84\php.exe artisan assets:css --check` → `public/css/app.css is up to date.` No CSS file changed.

### §16 item 8 — manual checklist mapped to automated evidence

- Owner/accountant see the bell: test 6 (`/dashboard` markup/labels/link assertions) passed.
- HR HTML has no bell markup/labels/count: test 7 passed; see note 3 for the pre-existing dashboard heading substring.
- Companyless user gets 403: test 1 passed (HTML `/dashboard`, `/organization` + JSON exact message + logout exemption 302/login/audit row).
- 500 page shows `E-500` + correlation ID matching `X-Request-Id`: test 20 passed with header `Corr-500-Test-123` and page `شناسهٔ پیگیری: Corr-500-Test-123`, existing copy preserved (`errors/500.blade.php:13-15`), no exception text/path leaked.
- No interactive browser click-through was performed in this read-only review.

### W4 reviewer checklist

- **Every named §12 test exists and passes; wiring assertion passes:** 25/25 exact names present and passing (see item 1); `test_audit_view_gates_the_shell_activity_bell_end_to_end` is a real end-to-end dashboard render assertion.
- **Must NOT list respected:**
  - No routes/route names/permissions/roles added or edited: route snapshot byte-identical; `git diff -- routes config database/seeders resources/views/layouts resources/views/partials/nav .env.example` empty.
  - No user edit/role/delete/admin reset/support access, retention/purge command, SoD change, DB triggers, second audit model, or CSP nonce/removal: `git status` shows only the 12 owned app files, ADR-031, 3 allowed tests, `docs/ops/ROADMAP.md` (status `building`), report/temp; migration is additive columns/index only; `app/Console/Commands` still only `BuildCss.php`.
  - Hashing stays bcrypt: `php artisan config:show hashing` → `driver bcrypt`, `rounds 12`, `rehash_on_login true`; no `config/hashing.php` edit/add; ADR-031 §2.5 records the `G-HASH` rehash plan.
  - Mail stays log/array: `config:show mail` → `default log`; config untouched. ADR-031 records owner-gated deferrals.
  - `PayrollSchemaTest` duplicate-run skip untouched; `LeaveTest` assertion scoped to `<main>` and RBAC assertions preserved (not weakened).
  - No routes/auth config/layout/nav/seeders edited; `docs/plan/13_BUILD_REPORTS/S01-builder.md` exists and matches the work.
- **Persian strings exact:** scripted comparison of 15 spec literals against code returned all `spec=True code=True` (`حساب کاربری به هیچ شرکتی متصل نیست.` in `SecurityHeaders.php:20`/`BelongsToCompany.php:55`; `ایمیل یا رمز عبور نادرست است.` in `LoginController.php:49`; `نشست شما به دلیل بی‌فعالی طولانی بسته شد؛ دوباره وارد شوید.` in `SecurityHeaders.php:34`; last-owner message in `UserService.php:66`; bell `aria-label`/`title="اعلان‌ها"`, `آخرین رویدادها`, `اعلان تازه‌ای نیست.`, `همهٔ رویدادها`; `کد خطا: E-500`, `شناسهٔ پیگیری: …`, `این شناسه را هنگام تماس با پشتیبانی اعلام کنید.`; `audit.login_failed`/`email_sha256`/`system.seeded` labels). Existing `errors/500` description/title/buttons, `system.seeded` base label and `errors/429` copy (`کمی صبر کنید`) are unchanged from HEAD.
- **FormRequest::authorize() matches controller policy:** no FormRequest added/changed in S01; existing `LoginRequest::authorize()` returns `true` and controller remains guest/throttle gated; no policy/controller authorization change except removing dead `CompanyPolicy::view` (no remaining `authorize('view', $company)` callers; grep found only other models' policies).
- **Routes match §9:** 81-line byte-identical snapshot, `web,auth,active` / `web,guest,throttle:5,1` entries confirmed; `bootstrap/app.php:23-26` prepends `AssignRequestContext` and appends `SecurityHeaders` to `web`; `/up` health route test passes 200.
- **Audit labels exist for every emitted action:** new `audit.login_failed` → `ورود ناموفق` (`app/Support/Audit/Map/base.php:6`), field `email_sha256` → `اثر انگشت ایمیل` (`:10`); sensitive list is the exact 11 keys in §11 order (`:13-25`). Emitted existing `auth.login`/`auth.logout` (`Map/auth.php:5-6`), `user.deactivated` (`Map/users.php:6`), `system.seeded` (`Map/base.php:5`) all have labels; `ExtensionPointsTest` map merge test passes.
- **No inline JS/CSS added:** view diff adds only `@if ($shellUser?->can('audit.view'))`/`@endif` to `audit-bell.blade.php` (existing Alpine attributes untouched) and 3 `<p>` lines to `errors/500.blade.php`; no `<script>`, `<style>` or `style=` additions anywhere in the diff.
- **No `DB::`/`AuditLog::` in controllers:** see note 5 for the spec-mandated `LoginController` audit calls and pre-existing pattern; no new `DB::`/inline validation in any controller.

### Ownership / scope check

`git status --porcelain` application paths match S01 ownership exactly: 12 §14 files (10 PHP + 2 Blade), allowed test edits (`LeaveTest.php`, `ExtensionPointsTest.php`), new test `SecurityAuditHardeningTest.php`, `ADR-031-audit-context-tenancy-and-visibility.md`, `docs/ops/ROADMAP.md` (only `specd`→`building`), reports, and untracked `storage/tmp/` route-snapshot temp (spec §16 command output; builder report notes removal before commit). No other application code/config/routes changed.
