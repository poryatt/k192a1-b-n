# AGENTS.md

This repository is «کابین حقوق و بیمه ۱۴۰۵», a Persian-first payroll and insurance proof-and-control application for Iranian SMEs (ICP roughly 10–80 employees; considered ceiling 250). It is a non-production prototype: calculations use synthetic rule packs, results must stay explainable and reviewable, and the product must never promise zero errors or replace a human accountant. Product scope is defined in `docs/SCOPE.md`.

## Stack

- PHP: composer constraint `^8.3`; run on PHP 8.4+ (the installed vendor platform check requires >= 8.4.1).
- Laravel Framework `^13.17` (installed 13.46.0).
- `hekmatinasser/verta` `^9.3` for Jalali dates.
- `spatie/laravel-permission` `^8.6`; `laravel/tinker` `^3.0`.
- Dev: `phpunit/phpunit` `^12.5.12`, `laravel/pint` `^1.27`, `fakerphp/faker` `^1.23`, `mockery/mockery` `^1.6`.
- Server-rendered Blade with vendored Bootstrap RTL, Alpine.js, and Chart.js assets under `public/vendor/`. No Node/Vite or `package.json` build.

## Commands

- Run tests: `php artisan test` (SQLite `:memory:` configured in `phpunit.xml`).
- Check style: `vendor/bin/pint --test`; format a file: `vendor/bin/pint <path>`.
- Local server: `php artisan serve`.
- Build CSS: `php artisan assets:css` (concatenates `resources/css/*.css` in filename order into `public/css/app.css`); check freshness with `php artisan assets:css --check`.
- Route snapshot: `php scripts/refactor/route-snapshot.php <output-file>`; compare with `docs/refactor/baseline/routes.txt`.
- Route verification: `php scripts/refactor/route-verify.php`; fails if a route points to a missing controller class or method.

## Structure map

- `app/Http/Controllers/` — root `Controller.php` and `DashboardController.php`, plus domain sub-folders `{Attendance,Audit,Auth,Leave,Organization,People,Settings,Time}/`; controllers never contain inline `validate()`/`Validator::make`, and never contain `DB::`/`AuditLog::` outside the allowed `Auth/*` flows and `Settings\CompanySettingsController`.
- `app/Http/Requests/` — `Concerns/NormalizesCanonicalDates.php`, plus domain sub-folders `{Attendance,Auth,Leave,Organization,People,Settings,Time}/`.
- `app/Services/` — domain logic in `Organization` (`OrganizationService`), `People` (`EmployeeService`, `DependentService`, `DocumentService`, `ContractService`, `AllowanceTypeService`), `Identity` (`UserService`), `Time` (`PayPeriodService`, `HolidayService`, `WorkweekService`, `AttendanceImportService`, `AttendancePreviewService`, `AttendancePreflight`, `LeaveService`, `WorkingDayCalculator`), `Payroll/Calculation` (`PayrollCalculator`), and `Rules` (`RulePackRegistry`, `RulePackResolver`).
- `app/Models/` (tenant scope in `Concerns/BelongsToCompany.php`), `app/Policies/`, `app/DTO/Payroll/`, `app/Exceptions/{Payroll,Rules,Time}/`, `app/Notifications/`, `app/Support/` (`Jalali`, `Digits`, `NationalId`, `NationalIdHashKey`, `Sheba`, `Audit/AuditMap` + `Audit/Map/*.php`), `app/View/Composers/ShellComposer.php`, `app/Console/Commands/BuildCss.php`, `app/Http/Middleware/EnsureUserIsActive.php`.
- `routes/web.php` — auth shell only (home, guest auth routes, logout, dashboard, explicit sorted module loader). Feature routes live only in `routes/modules/<domain>.php` (`attendance`, `audit`, `leave`, `onboarding`, `organization`, `people`, `settings`, `time`).
- `resources/css/` — ordered CSS source parts (`010-…` … `100-…`); build with `php artisan assets:css`; edit `resources/css/*`, never `public/css/app.css` by hand.
- `resources/views/` — Blade templates: `layouts/{app,auth,guest}.blade.php`, boot partial `partials/head-boot.blade.php`, and domain folders `{attendance/import,audit,auth,components,contracts,employees/partials,errors,leave,organization,settings/users,time/holidays,time/workweek}/`. Served assets live in `public/{css,js,fonts,vendor}/`; main CSS is the built `public/css/app.css`; layout scripts are `public/js/ui-common.js` (shared), `public/js/app-shell.js` (app shell), and `public/js/motion.js` (motion layer).
- `database/{migrations,factories,seeders}/`; seeders include `DatabaseSeeder`, `DemoDataSeeder`, `RolesAndPermissionsSeeder`, `SyntheticRulePackSeeder`, `PerformanceSeeder`.
- `tests/Feature/` (including `tests/Feature/EndToEnd/CoreFlowTest.php`), `tests/Unit/Payroll/`, fixtures in `tests/Fixtures/Payroll/`, shared helpers in `tests/Concerns/`.
- `scripts/refactor/{route-snapshot.php,route-verify.php}`, `scripts/qa/`; `docs/` (see docs map).

## Conventions

- Request flow: authorize via middleware/policy → thin controller calls a Service → respond. Business rules, transactions, and `AuditLog::record` belong in Services.
- Tenancy: scope tenant-owned models with `BelongsToCompany` (or the equivalent company global scope on child rows); never bypass company filters in queries, jobs, exports, or authorization.
- Audit: record sensitive changes with `AuditLog::record`; treat audit history and locked payroll as immutable.
- Dates: use `App\Support\Jalali` (Verta) for Jalali conversion/display; follow the repository's canonical storage conventions.
- Money is integer Rial; legal rates, thresholds, and rules live in effective-dated rule packs, never hard-coded in PHP, views, or tests. Never guess a legal value.
- Persian UI strings stay inline for now and are never reworded during refactors; `lang/` files are deferred.
- Do not add Node/Vite, React/Vue, or new infrastructure without an approved decision record.

## Do not read by default

- `docs/archive/**` — archived history; links may be stale.
- `docs/validation/**` — business/interview instruments, out of engineering scope.
- `CHANGELOG.md` — append-only; never read in full.
- Any `*.html` in `docs/`.

## Docs map

- `README.md` — what the project is, local setup, and commands.
- `docs/STATE.md` — the single status document and known open gaps; open first.
- `docs/SCOPE.md` — F01–F18 MVP, F19–F24 V2, and non-goals.
- `docs/REQUIREMENTS.md` — detailed requirements and traceability; open when working a feature ID.
- `docs/ARCHITECTURE.md` — architecture as built: request flow, folder map, cross-cutting concerns, frontend, testing (Part 7 rewrite).
- `docs/TECH_STACK.md` — technology stack and version record.
- `docs/SECURITY.md` — security, privacy, and tenancy baseline.
- `docs/UI_UX_GUIDELINES.md` — UI/UX, RTL, and accessibility rules.
- `docs/TYPOGRAPHY.md` — Vazirmatn typography foundation.
- `docs/DESIGN.md` — design system and motion rules.
- `docs/PRODUCT.md` — product definition, users, and outcomes.
- `docs/decisions/README.md` — ADR index; open the linked ADR for a specific decision.
- `docs/database/DATABASE_SCHEMA.md` — database schema reference.
- `docs/api/API_REFERENCE.md` — internal contracts (no public API in the MVP).
- `docs/testing/TEST_STRATEGY.md` — test approach; sibling files cover smoke, layout verification, performance baseline, and the synthetic payroll golden harness.
- `docs/refactor/BASELINE.md` — cleanup checkpoints and measured numbers; `docs/refactor/FINAL_REPORT.md` — before/after cleanup metrics; `docs/refactor/PART_*_CHANGELOG.md` — cleanup history.
- `CHANGELOG.md` — append-only change notes; add one line per change without reading the whole file.

## Definition of done

- Tests pass at or above the latest checkpoint in `docs/refactor/BASELINE.md`; never weaken, skip, or delete tests to get green.
- `vendor/bin/pint --test` is clean on touched files.
- The relevant row/evidence in `docs/STATE.md` is updated when a status changes.
- One line is added to `CHANGELOG.md` for the change.

## Feature work

Every new feature or change of behavior follows `docs/process/FEATURE_SLICE.md`. One slice per session. Start by reading only the slice prompt + `docs/STATE.md`.
If the user's whole message is `BUILD`: read `docs/plan/BUILD_MASTER_PROMPT.md` and execute it; refuse unless `docs/plan/11_BUILD_READINESS.md` contains the line `GO`.
