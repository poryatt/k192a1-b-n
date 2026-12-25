# Evidence — gaps (Known open gaps + moved sections)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

## Known open gaps

1. Payroll run lifecycle service is absent (`PayrollRunService`, W2-PAY-05): no draft → preflight → calculated → reviewed → approved → locked transitions.
2. One active payroll run per company/period is not enforced; `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` is skipped pending W2-PAY-05.
3. Payroll preflight checks are absent (W2-PAY-03); only the `payroll_preflight_issues` table and model exist.
4. Payroll is synthetic-only and unwired to HTTP/UI; no routes, controllers, or views.
5. Basis confirmation (F09) has no implementation, so the calculation basis cannot yet be reviewed and approved.
6. Payslip (F13), insurance list (F14), tax report (F15), and deadline/penalty visibility (F18) have no implementation.
7. Rule-pack values are synthetic and no 1405/1406 legal rates are verified; the calculator's rounding mode is an unapproved synthetic candidate pending W2-PAY-09.
8. Leave has a known failing feature test at `tests/Feature/LeaveTest.php:506`; balances/entitlements and payroll coupling are absent.
9. Attendance, leave, and holidays are not yet coupled to payroll totals.
10. S13 backup/restore and export tests are written but have not been run; no real MariaDB backup or restore drill has been performed.
11. Tenancy findings (Part 7, not changed): `App\Models\AuditLog` (`app/Models/AuditLog.php`), `App\Models\RulePack` (`app/Models/RulePack.php`, intentional for global packs), and `App\Models\User` (`app/Models/User.php`) have a `company_id` column but do not use `BelongsToCompany`; they rely on explicit company filtering. `App\Models\RuleValue` (`app/Models/RuleValue.php`) has no tenant global scope and relies on access through a resolved `RulePack`.
12. Rule packs have no HTTP admin/approval flow, route, controller, or permission (Connection Matrix rows 7); `RulePackRegistry::create`/`approve` and `RulePackResolver` are service-only and `RulePackRegistry` writes no audit entries.
13. The connection gaps recorded in the Connection Matrix remain open: attendance ignores the company calendar and leave; contracts, allowances, and salary changes do not feed `PayrollCalculator`; `RulePackResolver` is not composed with `PayrollCalculator`; payroll models/calculator have no HTTP, policies, permissions, or views.

## Removed in cleanup

- Part 3 removed the hard-coded project-progress dashboard (`dashboard.progress`; `App\Support\PrototypeProgress*`, `DashboardProgressController`, route module, views, test) and the `/motion-test` lab page (route, view, frames, test) because they were development leftovers duplicating this status and lab assets; restore any removed path with `git checkout pre-cleanup -- <path>`.

## Conventions

- Edit `resources/css/*`, never `public/css/app.css` by hand; `public/css/app.css` is built from the ordered `resources/css/*.css` sources with `php artisan assets:css` (`php artisan assets:css --check` verifies it is current).
