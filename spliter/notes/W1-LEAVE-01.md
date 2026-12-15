# W1-LEAVE-01 — Leave types and entries

- **Lane:** L1
- **Branch:** `lane/W1-LEAVE-01`
- **Commit:** `3d5f738` (merged in `8b8f096`)
- **Status:** merged
- **Started / finished:** 2026-12-15 / 2026-12-15

## What changed

- Migration `2026_12_15_000700_create_leave_tables.php` adds:
  - `leave_types`: `company_id` (FK restrict), `name_fa`, `code`,
    `paid_status` (`paid` / `unpaid` / `unspecified`, default `unspecified`),
    `requires_approval` (default true), `is_active` (default true), timestamps,
    unique `(company_id, code)`.
  - `leave_entries`: `company_id`, `employee_id`, `leave_type_id` (FK restrict),
    `starts_on`, `ends_on`, `working_days` unsigned smallint, `status`
    (`pending` / `approved` / `rejected` / `cancelled`, default `pending`),
    `reason` nullable text, `decided_by` nullable FK users, `decided_at`
    nullable timestamp, timestamps; indexes `(company_id, employee_id,
    starts_on)` and `(company_id, status)`.
- `App\Models\LeaveType` and `App\Models\LeaveEntry` use `BelongsToCompany`,
  date/datetime casts, relations to employee/type/deciding user, and explicit
  status/paid-status constants. No legal paid/unpaid, entitlement or carry-over
  value is encoded.
- `App\Services\Time\LeaveService`:
  - creates types with audit `leave.type_created` and a unique-constraint
    fallback on `code`;
  - computes `working_days` with `WorkingDayCalculator` (company workweek and
    holidays), rejecting zero-working-day ranges, reversed/oversized ranges and
    unconfigured workweeks as Persian validation errors keyed on `ends_on`;
  - rejects overlap with an existing `pending`/`approved` entry for the same
    employee using `whereDate`; adjacent ranges, other employees and
    cancelled/rejected entries do not block; per-employee row lock serialises
    concurrent creates where supported;
  - only `pending` entries can be updated or decided; updates recompute
    `working_days` and exclude the edited entry from overlap checks; `approved`
    or `cancelled` entries cannot be edited;
  - cancel allowed for `pending`/`approved`, records an optional cancel reason
    on the audit log (`reason` column), never on the entry;
  - transactions + `AuditLog::record` for create/update/approve/reject/cancel
    with redacted before/after payloads (no sensitive keys).
- `LeaveController` + `routes/modules/leave.php`:
  `GET /leave`, `POST /leave/types`, `POST /leave/entries`,
  `GET /leave/entries/{leaveEntry}/edit`, `PUT /leave/entries/{leaveEntry}`,
  `POST /leave/entries/{leaveEntry}/approve|reject|cancel`. Every mutation uses
  inline `throttle:10,1`. List supports employee, status and date-range filters
  with pagination.
- `StoreLeaveTypeRequest`, `StoreLeaveEntryRequest`, `UpdateLeaveEntryRequest`,
  and `Concerns\NormalizesCanonicalDates`: Jalali input (Persian digits) or ISO
  dates normalized to canonical `Y-m-d`; tenant-scoped `exists` rules on
  employee and leave type; Persian validation messages.
- `LeaveTypePolicy` / `LeaveEntryPolicy` (auto-discovered): `leave.view`,
  `leave.manage`, `leave.approve`, company checks; accountant read-only, HR
  manage without approve, owner all three.
- Seeder adds `leave.view`, `leave.manage`, `leave.approve` to permissions and
  owner; `leave.view`/`leave.manage` to HR; `leave.view` only to accountant.
- Persian RTL views `resources/views/leave/index.blade.php` and `edit.blade.php`:
  type creation/listing, entry creation form, empty states, filters, pagination,
  Jalali dates with Persian digits, status/paid-status badges, confirmation on
  approve/reject/cancel, permission-aware actions.
- Audit map `resources/views/partials/audit-map/leave.php` adds Persian labels
  for actions/entities/fields without touching the sensitive-key list.

## RED evidence

Command:

```sh
php artisan test tests/Feature/LeaveTest.php
```

Result: 13 tests, 0 passed — 3 failures (404 on `/leave`, 404 on `/leave/types`,
route `leave.types.store` not registered) and 10 errors
(`Class "App\Models\LeaveType" not found`). The test file was written before the
migration, models, service, routes and views.

## GREEN evidence

Command:

```sh
php artisan test tests/Feature/LeaveTest.php
```

Result: 13 tests / 226 assertions passed.

## Other checks

- `vendor/bin/pint --test`: pass (whole project).
- Full suite: pass — 149 tests / 999 assertions (SQLite `:memory:`).
- `sh scripts/verify`: pass (environment, assets, typography, G1 templates,
  dev services helper, 149 tests, Pint, dependency audit).
- MariaDB 11.8.10 (`kabin_payroll_test`, single-writer lock held and removed):
  `migrate:fresh --seed --force` then the full suite — 149 tests / 999
  assertions passed.
- Browser: not run for this task — `scripts/qa/smoke.mjs` landed on `main`
  after the branch started (W0-E-04) and was not run against `/leave`;
  feature tests render both views and assert Persian strings, Jalali digits,
  empty states and role-dependent controls.

## Docs deltas

- `docs/database/DATABASE_SCHEMA.md`: add `leave_types` and `leave_entries`
  with columns, FKs, unique/indexes and status/paid-status enums.
- `docs/api/API_REFERENCE.md`: add internal web routes `GET /leave`,
  `POST /leave/types`, `POST /leave/entries`,
  `GET /leave/entries/{leaveEntry}/edit`, `PUT /leave/entries/{leaveEntry}`,
  `POST /leave/entries/{leaveEntry}/approve|reject|cancel`, inline
  `throttle:10,1` on mutations, and `leave.view`/`leave.manage`/`leave.approve`.
- `docs/REQUIREMENTS.md` F03: company leave types and entry workflow exist with
  working-day count, overlap guard, approval and cancel; no legal paid/unpaid or
  entitlement rule is assumed (default `unspecified`).
- ADR needed: no — task-card schema and service rules; attendance coupling gap
  recorded under risks.

## Risks / limitations

- Leave entries do **not** mutate attendance punches in W1; coupling is
  deliberately deferred and must be designed before payroll impact is claimed.
- Leave does not affect payroll in W1; `paid_status` is configuration only.
- Calendar/workweek changes are not effective-dated (inherited from
  W1-HOLIDAY-01); recomputing an old entry after calendar change can alter
  working days. W2 must snapshot inputs or version calendars.
- Overlap rejection is per employee only, matching the F03 default; company-wide
  staffing limits and type-specific balance/entitlement rules are out of scope.
- D-04 (F03 defaults) and D-05 (new leave types default `unspecified`) remain
  pending owner/accountant decisions.
- Approve/reject/cancel are single-step; no multi-level approval or delegation.
- No browser smoke run (harness missing).

## Not done

- Attendance punch coupling and payroll treatment of paid/unpaid leave.
- Leave balances, entitlements, carry-over, accrual or statutory leave rules.
- Deleting/deactivating a leave type UI (schema has `is_active`; no edit UI in
  this task).
- CSV/XLSX leave import.
- Any legal/labor/insurance claim or G4 validation.
