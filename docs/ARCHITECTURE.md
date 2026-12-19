# Architecture

**Status:** Non-production prototype for «کابین حقوق و بیمه ۱۴۰۵» — modular Laravel 13 monolith with server-rendered Blade, Persian-first RTL, local assets, and no SPA or build tool. Product scope lives in `docs/SCOPE.md`; current feature status in `docs/STATE.md`.

---

## 1. Request flow

```
HTTP
 → routes/modules/*.php
   (8 files loaded in sorted glob order inside auth+active group from routes/web.php)
 → middleware: auth, active (EnsureUserIsActive), throttle as needed
 → FormRequest (validation, authorize mirror, prepareForValidation/canonical dates)
 → thin Controller (policy authorize/abort_unless, redirects, flash)
 → Service (business rules, DB::transaction, AuditLog::record)
 → Model (tenant scope BelongsToCompany where applicable)
 → Blade (server-rendered)
```

- Route files: `routes/web.php` owns auth/guest/logout/dashboard only; feature routes live in `routes/modules/{attendance,audit,leave,onboarding,organization,people,settings,time}.php`.
- Controllers never call inline `validate()` or `Validator::make`, and never use `DB::` or `AuditLog::` outside allowed `Auth/*` flows and `Settings\CompanySettingsController`.
- Form Requests handle all input validation server-side; `App\Http\Requests\Concerns\NormalizesCanonicalDates` normalises canonical dates during preparation.
- Services own business rules, transactions, and audit writes. Controllers stay thin.
- Errors are Persian and actionable; technical detail goes to logs without PII.

## 2. Folder map

```
app/
  Console/Commands/BuildCss.php
  DTO/Payroll/
  Exceptions/{Payroll,Rules,Time}/
  Http/
    Controllers/
      Controller.php, DashboardController.php
      {Attendance,Audit,Auth,Leave,Organization,People,Settings,Time}/
    Middleware/EnsureUserIsActive.php
    Requests/
      Concerns/NormalizesCanonicalDates.php
      {Attendance,Auth,Leave,Organization,People,Settings,Time}/
  Models/ (tenant scope in Concerns/BelongsToCompany.php)
  Notifications/
  Policies/
  Providers/
  Services/
    {Identity,Organization,People,Rules,Time}/
    Payroll/Calculation/ (PayrollCalculator)
  Support/
    Audit/AuditMap.php + Audit/Map/*.php
    Jalali.php, Digits.php, NationalId.php, NationalIdHashKey.php, Sheba.php
  View/Composers/ShellComposer.php
routes/
  web.php
  modules/{attendance,audit,leave,onboarding,organization,people,settings,time}.php
resources/
  css/ 010-… through 100-… (10 ordered source parts)
  views/
    layouts/{app,auth,guest}.blade.php
    partials/{head-boot,errors,pagination}.blade.php
    {attendance/import,audit,auth,components,contracts,employees/partials,errors,leave,organization,settings/users,time/holidays,time/workweek}/
public/
  css/app.css (built), js/{ui-common,app-shell,motion}.js, vendor/, fonts/
scripts/
  refactor/{route-snapshot.php,route-verify.php}
  qa/
tests/
  Feature/, Unit/Payroll/, Concerns/, Fixtures/Payroll/
```

Part 8 adds `docs/process/FEATURE_SLICE.md`; the `docs/process/` folder does not exist yet. No other planned directories are assumed.

## 3. Cross-cutting concerns

- **Tenancy:** `App\Models\Concerns\BelongsToCompany` applies a global `company` scope and auto-fills `company_id`. Used by 21 of 24 company-owned models; `AuditLog`, `RulePack`, and `User` use explicit filtering. Rule packs intentionally allow `company_id = null` for global packs. Policies and form requests enforce authorization; tenant scope is a safety net, not the sole control.
- **Audit trail:** `App\Models\AuditLog::record` is append-only; there is no update or delete path. Display maps live in `App\Support\Audit\AuditMap` and `app/Support/Audit/Map/*.php`.
- **Encrypted PII:** `Employee` and `Dependent` encrypt sensitive fields with `Crypt::encryptString` and support blind-index lookup via HMAC (`hash_hmac`), configured through `config/privacy.php` and `App\Support\NationalIdHashKey`.
- **Rules and calculation:** effective-dated rule packs are selected by `App\Services\Rules\RulePackResolver` and `RulePackRegistry`; `App\Services\Payroll\Calculation\PayrollCalculator` is a deterministic, database-free calculator. The resolver and calculator are not yet composed in an application service, and payroll has no HTTP routes or UI yet.
- **Jalali dates:** `App\Support\Jalali` wraps `hekmatinasser/verta`; request normalisation uses `NormalizesCanonicalDates`.
- **Permissions:** `spatie/laravel-permission` with policies and `RolesAndPermissionsSeeder`.
- **Backup/restore:** shell scripts under `scripts/` (not exercised by automated restore tests).

## 4. Frontend

- Blade layouts: `resources/views/layouts/app.blade.php`, `auth.blade.php`, `guest.blade.php`; boot partial `resources/views/partials/head-boot.blade.php`.
- Vendored assets under `public/vendor/` supply Bootstrap RTL, Alpine.js, and Chart.js; no CDN, Node, Vite, or `package.json`.
- Shared scripts: `public/js/ui-common.js`, `public/js/app-shell.js`, `public/js/motion.js`.
- CSS sources are the 10 ordered files in `resources/css/`. Build with `php artisan assets:css` (`app/Console/Commands/BuildCss.php`) into `public/css/app.css`; check freshness with `php artisan assets:css --check`. Never edit `public/css/app.css` by hand.
- Blade escapes output by default; raw HTML requires explicit sanitisation. Persian UI strings stay inline in views for now.

## 5. Testing and verification

- PHPUnit runs on in-memory SQLite (`phpunit.xml`, `:memory:`). Feature tests are in `tests/Feature/`, golden unit tests in `tests/Unit/Payroll/` with fixtures in `tests/Fixtures/Payroll/`, and shared test helpers in `tests/Concerns/`.
- Run: `php artisan test`; style: `vendor/bin/pint --test`; route target check: `php scripts/refactor/route-verify.php`.
- Route snapshot: `php scripts/refactor/route-snapshot.php <output-file>` compared against `docs/refactor/baseline/routes.txt`.
- SQLite is the verified database engine. MySQL/MariaDB parity is not verified.

## 6. Adding a feature

- Part 8 adds `docs/process/FEATURE_SLICE.md` as the feature workflow; until then, follow the existing request flow above.
- Register routes in the matching `routes/modules/<domain>.php` file, add a FormRequest, keep the controller thin, put rules/transactions/audit in a service, scope models with `BelongsToCompany`, and add a view.
- Keep legal rates, thresholds, and formulas in effective-dated rule packs, not in PHP, views, or tests.
- Add feature tests in `tests/Feature/` and unit/golden coverage in `tests/Unit/Payroll/` when calculation changes; update `docs/STATE.md` and add one line to `CHANGELOG.md`.
