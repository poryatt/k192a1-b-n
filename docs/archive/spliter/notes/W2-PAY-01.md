# W2-PAY-01 — Payroll schema, models, factories and immutability

- **Lane:** L1 (schema review by L3 pending)
- **Branch:** `lane/w2-pay-01`
- **Commit:** `352d435` (RED test commit `b47e92a`)
- **Status:** review
- **Started / finished:** 2026-12-15 / 2026-12-15

## Goal

Add the synthetic payroll run schema (runs, items, itemized lines, preflight
issues) with integer-Rial money columns, tenant scoping, guarded financial
fields, and model-level immutability for locked/void runs. This is
**Prototype — mechanism only**; it adds no legal rates, no tax/insurance rules
and no status-transition logic (W2-PAY-05 owns transitions).

## What changed

- `database/migrations/2026_12_16_000800_create_payroll_run_tables.php` —
  `payroll_runs` with tenant/period/pack FKs (restrict on delete for
  company/period/pack), status, `is_synthetic` default `true`, approval/lock
  timestamps, `checksum` char(64), self-referencing supersede lineage, and
  `(company_id, pay_period_id)` + `(company_id, status)` indexes.
- `database/migrations/2026_12_16_000810_create_payroll_item_tables.php` —
  `payroll_items` (unique `(payroll_run_id, employee_id)`, employee/contract
  FKs restrict on delete, four `bigint` money columns, JSON snapshot, nullable
  checksum) and `payroll_item_lines` (`rule_key`, `category`, `bigint`
  `amount_rial`, nullable JSON `basis`, nullable `rule_value_id` restrict,
  `sort_order`, index `(payroll_item_id, category, sort_order)`).
- `database/migrations/2026_12_16_000820_create_payroll_preflight_issues_table.php`
  — issues with nullable employee FK (`nullOnDelete`), `code`, `severity`,
  `message_fa`, `resolved_at`, indexes `(payroll_run_id, severity)` and
  `(payroll_run_id, code)`.
- `app/Models/PayrollRun.php` — `BelongsToCompany` tenant scope, explicit
  `$fillable` excluding checksum/approval/calculation timestamps, status
  constants, relations, and `updating`/`deleting` guards that throw
  `LockedPayrollRunImmutable` for `locked`/`void` runs. A locked run may only
  record `superseded_by_run_id`; a void run accepts no change.
- `app/Models/PayrollItem.php`, `PayrollItemLine.php`,
  `PayrollPreflightIssue.php` — tenant-scoped models; item/line mutation and
  deletion are also refused when the parent run is locked or void.
- `app/Exceptions/Payroll/LockedPayrollRunImmutable.php` — Persian domain
  exception with `forRun`, `forItem`, `forLine`.
- `database/factories/PayrollRunFactory.php`, `PayrollItemFactory.php`,
  `PayrollItemLineFactory.php`, `PayrollPreflightIssueFactory.php` — factories
  create synthetic draft rows only, no legal values.
- `tests/Feature/PayrollSchemaTest.php` — schema, uniqueness, immutability,
  delete-restrict, tenant-scope and mass-assignment tests (one duplicate-active-
  run test intentionally skipped pending W2-PAY-05).

## RED evidence

Command:

```sh
php artisan test tests/Feature/PayrollSchemaTest.php
```

Run against test-only commit `b47e92a` in a clean worktree. Observed:
`10 tests / 0 passed / 1 skipped / 1 failure + 8 errors` — `payroll_items`
table absent (`ستون payroll_items.gross_rial باید وجود داشته باشد`) and
`Class "App\Models\PayrollRun" not found` for the model tests.

## GREEN evidence

Command:

```sh
php artisan test tests/Feature/PayrollSchemaTest.php
```

Observed: `10 tests / 9 passed / 1 skipped / 45 assertions`.
The skipped test is `test_duplicate_active_run_for_the_same_period_is_refused`,
explicitly deferred to W2-PAY-05 (not faked here).

## Other checks

| Check | Command | Result |
|---|---|---|
| Style | `vendor/bin/pint --test` | pass (stacked branch) |
| Full suite | `php artisan test` | pass — final stacked run in W2-PAY-08 note |
| MariaDB | `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test` | pass — MariaDB 11.8.10; `migrate:fresh` ok; `migrate:rollback --step=3` rolled back 000820/000810/000800 and re-`migrate` ok; money columns `bigint(20)` |
| Browser | not applicable (no UI) | not run |
| Verify | `sh scripts/verify` | see W2-PAY-08 note |

MariaDB engine: **MariaDB 11.8.10** (never MySQL 8.4). SQLite `Schema::getColumnType`
reports `integer` for `bigint`, so the schema test branches on driver; MariaDB
reports `bigint`.

## Authorization and tenancy

- Policy/permission added: none (no HTTP layer in this task).
- Cross-tenant test: `test_payroll_models_are_tenant_scoped` covers run, item,
  line and preflight issue queries under `BelongsToCompany`.
- Unauthorized-role test: not applicable yet; policies arrive with W2-PAY-06.

## Audit

- Keys added: none (no state transitions or HTTP actions yet).
- Redaction checked: yes/no — no personal/financial data is logged or emitted
  by this task.

## Docs deltas (for L5/L0)

- `docs/REQUIREMENTS.md` F09/F10/F11/F12 → `Prototype — mechanism only`:
  payroll run tables and immutability exist; no calculation lifecycle, HTTP,
  UI or legal rule.
- `docs/database/DATABASE_SCHEMA.md` → replace/add actual W2 tables:
  `payroll_runs`, `payroll_items`, `payroll_item_lines`,
  `payroll_preflight_issues` (integers in Rial; JSON snapshot/basis; checksum
  char(64); lineage self-FKs).
- `docs/api/API_REFERENCE.md` → no routes added.
- `docs/UI_UX_GUIDELINES.md` → no UI changes.
- ADR needed: yes — W2-PAY-09 owns ADR-021 (payroll schema), ADR-022
  (calculation/rounding), ADR-023 (lifecycle/immutability).

## Risks and limitations

- "One active run per company/period" is not enforceable with the nullable
  `supersedes_run_id` unique constraint; W2-PAY-05 service must enforce it in
  a transaction with `lockForUpdate()`.
- The existing `docs/database/DATABASE_SCHEMA.md` describes a future/proposed
  richer shape (`run_no`, `version`, `totals_json`, etc.); this task implements
  the W2 card shape only.
- Immutability is enforced in Eloquent model events; raw query-builder updates
  bypassing Eloquent are not blocked at DB level (MySQL trigger not in scope).
- No legal values exist; every run is synthetic and production use is refused
  by design at the calculation guard.

## Not done

- Status transitions, supersede service, duplicate-active-run guard (W2-PAY-05).
- Basis snapshot and preflight services (W2-PAY-02/03; leave schema not merged
  in this branch base).
- HTTP routes, policies, permissions, audit (W2-PAY-06).
- Any legal rules, rates or production readiness.

## For the integrator

- Migration slots used: `2026_12_16_000800`, `000810`, `000820`.
- Shared files touched: none.
- Merge order notes: this is commit 2–3 of a stacked branch sequence; merge
  `lane/w2-pay-01` before `lane/w2-pay-04` and `lane/w2-pay-08`. The row is
  marked `review` in `spliter/STATUS.md` on the top stacked branch
  (`lane/w2-pay-08`); L0 records the merge commit SHA.
