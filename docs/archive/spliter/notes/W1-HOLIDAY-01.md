# W1-HOLIDAY-01 — Holidays, workweek and working-day service

- **Lane:** L1
- **Branch:** `lane/W1-HOLIDAY-01`
- **Commit:** `8e0b54c` (merged in `16a8bac`)
- **Status:** merged
- **Started / finished:** 2026-12-15 / 2026-12-15

## What changed

- Migration `2026_12_15_000720_create_holiday_and_workweek_tables.php` adds
  `holidays` (unique `(company_id, holiday_date)`, `is_synthetic` default true,
  nullable `source_reference`) and `workweek_days` (unique
  `(company_id, weekday)`, `0 = شنبه … 6 = جمعه`).
- `App\Models\Holiday` and `App\Models\WorkweekDay` use `BelongsToCompany` and
  expose the explicit `PERSIAN_WEEKDAYS` map. No locale-derived weekday math.
- `App\Services\Time\WorkingDayCalculator`:
  - `isWorkingDay()` — workweek first, holiday overrides a working weekday.
  - `workingDaysBetween()` — inclusive count; throws on reversed range and on
    ranges of 366 days or more; refuses a company without a configured workweek.
  - Persian weekday is `(Carbon dayOfWeek + 1) % 7`; comparisons use canonical
    `Y-m-d`, never Jalali strings.
- `App\Exceptions\Time\WorkweekNotConfigured` and
  `App\Exceptions\Time\InvalidWorkingDayRange` with Persian messages.
- `StoreHolidayRequest` normalizes a Jalali date (Persian digits included) or an
  ISO `Y-m-d` to canonical storage. Duplicate detection uses a `whereDate`
  closure plus a DB-unique fallback in the controller, because SQLite stores the
  date cast as a datetime string.
- `UpdateWorkweekRequest` validates `working[]` as distinct integers `0..6` with
  the required Persian messages.
- `Time\HolidayController` (list/create/delete) and `Time\WorkweekController`
  (edit/update seven rows) record `holiday.created`, `holiday.deleted` and
  `workweek.updated` (before/after weekday arrays) inside a transaction.
- `HolidayPolicy` and `WorkweekDayPolicy` enforce `time.view` / `time.manage`
  and company scope server-side; routes are throttled at `10,1`.
- Persian RTL views: holiday list with empty state, `ساختگی` badge, Jalali
  dates, delete confirmation; workweek editor with a disabled/permission state
  and a “not configured yet” notice.
- Seeder appends `time.view` + `time.manage` to owner/hr and `time.view` to
  accountant; audit-map `time.php` adds Persian labels.

## RED evidence

Command:

```sh
php artisan test tests/Feature/HolidayTest.php
```

Result: 14 tests, 0 passed — 5 failures (undefined routes/views) and 9 errors
(`Target class [App\Services\Time\WorkingDayCalculator]`, `Holiday`,
`WorkweekDay` do not exist). The test file was written before the code.

## GREEN evidence

Command:

```sh
php artisan test tests/Feature/HolidayTest.php
```

Result: 14 tests / 50 assertions passed.

## Other checks

- `vendor/bin/pint --test`: pass (whole project).
- Full suite: pass — 136 tests / 773 assertions (SQLite `:memory:`).
- MariaDB 11.8.10 (`kabin_payroll_test`, single-writer lock held and removed):
  `migrate:fresh --seed --force` then the full suite — 136 tests / 773
  assertions passed.
- Browser: not run — no `scripts/qa/smoke.mjs` harness in the repo; the feature
  tests render both pages and assert the Persian strings, badge and RTL layout
  contract inherited from `layouts.app`.

## Docs deltas

- `docs/database/DATABASE_SCHEMA.md` §2.3: add `holidays` and `workweek_days`
  with their unique keys and the explicit weekday mapping.
- `docs/api/API_REFERENCE.md` §1.1: add internal web routes `GET /time/holidays`,
  `POST /time/holidays`, `DELETE /time/holidays/{holiday}`, `GET/PUT
  /time/workweek` and the `time.view`/`time.manage` permissions.
- `docs/REQUIREMENTS.md` F05/F07: company workweek and holidays exist as
  configuration; they carry no legal value and no official calendar.
- ADR needed: no — a company-scoped calendar is the task-card schema. The
  effective-dating gap is recorded under risks for W2.

## Risks / limitations

- The workweek/holiday calendar has **no effective dating**. Replaying an old
  payroll period later would use the current calendar. W2 must either
  snapshot the working-day inputs into the run or add effective-dated calendar
  versions before calculation is considered reproducible.
- Workweek update rewrites all seven rows in one transaction; two concurrent
  administrators last-write-wins (the audit entry keeps both snapshots).
- Holidays are hard-deleted; the audit entry preserves the removed values.
- Duplicate detection relies on a request rule plus the unique index fallback;
  on SQLite the date column stores a datetime string, hence `whereDate`.
- No official holiday/calendar source is loaded; the form always writes
  `is_synthetic = true`, and the UI says the calendar is not the official one.

## Not done

- Wiring `WorkingDayCalculator` into leave entries, attendance or payroll (W1-LEAVE-01, W2).
- Holiday import (CSV/XLSX) and Jalali-year bulk copy.
- Calendar effective dating / payroll snapshotting (W2).
- Any legal calendar, official holiday list or G4 claim.
