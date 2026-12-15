# Performance Baseline — 250-Employee Synthetic Fixture

**Date:** 2026-12-15  
**Task:** `W0-E-03` (L4, branch `lane/W0-E-03`)  
**Status:** Baseline recorded. No optimization performed. Local prototype evidence on **MariaDB 11.8.10** — not MySQL 8.4, not production, and not a budget verdict.  
**Fixture:** `database/seeders/PerformanceSeeder.php` (`W0-A-01`)  
**Related:** `W4-QA-04` (draft budgets, pending owner approval per D-10), `docs/testing/TEST_STRATEGY.md` §3.

---

## 1. Purpose and scope

Record query counts and wall times **before** any optimization on the 250-employee
synthetic fixture, so later work compares against a known baseline.

Measured paths:

| # | Path | What ran |
|---|---|---|
| 1 | Employee list pagination | `GET /employees` page 1 (15/page), page 17 (last), and `?q=آزمون` (all 250 match) |
| 2 | Attendance period index | `GET /attendance` (1 period with batch count) |
| 3 | Attendance period page | `GET /attendance/periods/8` (period 1405/09: 7,500 days, 50/page, 2 batches, 250 active employees in the correction select, preflight) |
| 4 | Attendance import (real path) | `POST /attendance/periods/{id}/import` → FormRequest → `ImportController::store` → `AttendanceImportService::importUploadedFile`; 250-row file and 5,000-row file (service `MAX_ROWS`) |
| 5 | Audit log | `GET /audit-logs` (fixture's 14 rows), plus a supplemental 5,014-row volume point |

Not measured: MySQL 8.4, Apache/PHP-FPM end-to-end HTTP latency, concurrency or
throughput, payroll calculation (not on this branch), page memory for reads.
No production code, configuration, index, query or fixture was modified.

---

## 2. Environment

| Item | Value |
|---|---|
| Host | Alpine 3.25, 2 vCPU, 2.9 GB RAM (~1.4 GB available), Linux 7.3.8-0-virt |
| Host load average | 1.48–1.94 on 2 vCPU during the runs (shared host) — expect variance |
| PHP | 8.4.28 CLI; `opcache.enable=1`, `opcache.enable_cli=0`; `memory_limit=128M` |
| Framework | Laravel 13.46.0 |
| Database | MariaDB **11.8.10**, database `kabin_payroll` (local) — **not MySQL 8.4** |
| Probe runtime | PHPUnit through Laravel's test HTTP kernel; `APP_ENV=testing`, `APP_DEBUG=false`, array cache/session, sync queue, array mail |
| Code state | `lane/W0-E-03` at `542db81`, based on main `8b8f096` (W1-LEAVE-01 merged) |

Because the probe uses the in-process HTTP kernel, wall times exclude Apache,
PHP-FPM, TLS and network round-trips, and CLI has no OPcache. They are useful
for relative comparison and as a pre-optimization record, not as production
page-speed figures.

---

## 3. Fixture and probe isolation

Synthetic company: id 2, `national_id = 99999999999`, name `شرکت آزمون کارایی ۲۵۰ نفر`.

| Table | Rows |
|---|---:|
| branches / departments / positions | 3 / 6 / 12 |
| employees / contracts / salary_changes | 250 / 250 / 250 |
| allowance_types / contract_allowances | 2 / 500 |
| pay_periods | 1 (1405/09, id 8, open) |
| attendance_import_batches | 2 (3,750 rows each) |
| attendance_punches | 15,000 |
| attendance_days | 7,500 |
| audit_logs | 14 |
| users (company 2) | 0 |

Every probe ran inside an outer `DB::beginTransaction()` and rolled back in
`finally`. Imports used a temporary 1405/10 period created inside the
transaction; the fixture's 1405/09 period was not written to. After the runs the
counts above were re-verified unchanged (periods 1, days 7,500, punches 15,000,
batches 2, audits 14, company-2 users 0). Two temporary owner users created by
the 5,000-row probe before its transaction were deleted afterwards, including
their `model_has_roles` pivots (`model_has_roles` rows for those IDs now 0).

---

## 4. Method

- **Warm-up:** one `GET /employees` before sampling to compile Blade views and
  warm permission caches.
- **Per sample:** `DB::flushQueryLog()`; `DB::enableQueryLog()`; start
  `hrtime(true)`; issue and assert the request; stop the timer; count
  `DB::getQueryLog()`. For the import: `POST /attendance/periods/{id}/import`
  with an `UploadedFile`, assert HTTP 302 and no validation errors. Query count
  includes every statement on the default connection during the request
  (authorization, Eloquent, pagination counts, audit insert). Query-log
  collection adds a small overhead to the logged wall times.
- **What wall time includes:** Laravel test HTTP kernel — routing, middleware,
  FormRequest validation, controller/service work, Eloquent, Blade rendering
  and the response assertion. It excludes PHPUnit bootstrap, application boot,
  fixture seeding, Apache/PHP-FPM, TLS and network.
- **Samples:** 5 measured requests per read endpoint per run, after one
  warm-up; two independent runs (Run A, then Run B about two minutes later).
  Empirically the max of 5 samples is the closest available point to a p95;
  formal p95 needs a larger sample and was not measured.
- **Import files:** header `employee_no,work_date,check_in,check_out`.
  250-row file = every employee on `1405/10/01`, `08:00`–`17:00`.
  5,000-row file = every employee × 20 days (`1405/10/01`–`1405/10/20`), same
  times. The 5,000-row run counted queries with a `DB::listen` counter instead
  of the query log (25k log entries would inflate memory) and read
  `memory_get_peak_usage(true)` before and after the request; its wall time is
  therefore not directly comparable to the query-logged 250-row times.
- **Audit volume supplement:** 5,000 synthetic `audit_logs` rows for company 2
  (`perf.synthetic_event_0..4`, 1,000 each) inserted inside the rolled-back
  transaction, then `/audit-logs` and
  `/audit-logs?action=perf.synthetic_event_2` sampled 5× each.
- Times are rounded to 0.1 ms; medians are reported as the headline number.

---

## 5. Results — Run B (primary)

### 5.1 Read endpoints (n = 5 each)

| Endpoint | Data touched | Queries | Median ms | Min–Max ms | Mean ms |
|---|---|---:|---:|---:|---:|
| `GET /employees` (page 1) | 250 employees, 15/page, eager branch/department/position | 5 | 114.2 | 103.8–123.4 | 114.8 |
| `GET /employees?page=17` (last page) | 10 rows on last page | 5 | 99.4 | 92.6–120.1 | 102.0 |
| `GET /employees?q=آزمون` | LIKE on first/last/employee_no; 250 match, 15/page | 5 | 112.9 | 99.7–123.5 | 113.5 |
| `GET /attendance` | 1 period + batch count | 2 | 54.7 | 51.1–64.4 | 57.4 |
| `GET /attendance/periods/8` | 7,500 days (50/page), 2 batches, 250-option select, preflight | 18 | 573.5 | 547.5–584.9 | 571.3 |
| `GET /audit-logs` (14 rows) | 25/page | 3 | 100.5 | 89.3–102.3 | 97.7 |

Query breakdown (same in every sample):

| Endpoint | Statements |
|---|---|
| `/employees` (all three variants) | `employees` 2 (pagination count + page), `branches` 1, `departments` 1, `positions` 1 = 5 |
| `/attendance` | `pay_periods` 1, `attendance_import_batches` 1 = 2 |
| `/attendance/periods/8` | `attendance_days` 6, `attendance_import_batches` 4, `employees` 4, `attendance_punches` 2, `pay_periods` 1, `companies` 1 = 18 |
| `/audit-logs` | `audit_logs` 3 (count, page, distinct-action list) = 3 |

### 5.2 Attendance import — real HTTP path

| File rows | Elapsed ms | Queries | ms/row | Queries/row | Accepted / pending / rejected | Punches / days created | PHP process peak |
|---|---:|---:|---:|---:|---|---|---|
| 250 (1 day × 250) | 6,047.5 | 1,261 | 24.19 | 5.04 | 250 / 0 / 0 | 500 / 250 | not measured |
| 5,000 (20 days × 250) | 118,131.4 (118.1 s) | 25,016 | 23.63 | 5.00 | 5,000 / 0 / 0 | 10,000 / 5,000 | 68.5 MB peak (40.5 MB before, +28.0 MB during); limit 128M |

Each import returned one batch and one `attendance.imported` audit entry
(audit count 14 → 15 inside the transaction); HTTP 302, no validation errors.

250-row statement breakdown:

| Statement | Count |
|---|---:|
| INSERT `attendance_punches` | 500 |
| SELECT `attendance_punches` | 252 |
| SELECT `attendance_days` | 250 |
| INSERT `attendance_days` | 250 |
| SELECT `pay_periods` | 2 |
| SELECT `attendance_import_batches` | 2 |
| SELECT `companies` | 1 |
| INSERT `attendance_import_batches` | 1 |
| SELECT `employees` | 1 |
| UPDATE `attendance_import_batches` | 1 |
| INSERT `audit_logs` | 1 |
| **Total** | **1,261** |

The 5,000-row file issued 25,016 queries, i.e. the same 5.00 queries per row
with linear scaling; time per row was effectively unchanged (23.6 vs 24.2 ms).

### 5.3 Audit volume supplement (n = 5 each)

| Scenario | Rows for company | Queries | Median ms | Min–Max ms | Mean ms |
|---|---:|---:|---:|---:|---:|
| `GET /audit-logs` page 1 | 5,014 | 3 | 158.7 | 143.1–172.8 | 156.9 |
| `GET /audit-logs?action=perf.synthetic_event_2` | 5,014 (1,000 match) | 3 | 151.9 | 137.1–278.7 | 173.9 |

Query count stays at 3 (`audit_logs` count, page, distinct actions).
`audit_logs` has an existing `(company_id, created_at)` index.

---

## 6. Run A repeat sample (same fixture, ~2 minutes earlier)

| Endpoint | Queries | Median ms | Min–Max ms | Mean ms |
|---|---:|---:|---:|---:|
| `GET /employees` (page 1) | 5 | 85.5 | 70.4–139.6 | 93.9 |
| `GET /attendance` | 2 | 66.5 | 48.5–165.9 | 81.5 |
| `GET /attendance/periods/8` | 18 | 457.6 | 391.5–1,032.8 | 567.4 |
| `GET /audit-logs` (14 rows) | 3 | 92.2 | 83.9–103.7 | 93.2 |
| `POST import` (250 rows) | 1,261 | 9,441.8 (9.44 s) | — | — |

Read medians moved 1.05–1.25× between runs, and the 250-row import moved 1.56×
(6.05 s vs 9.44 s), on the shared 2-vCPU host. Query counts were identical
across runs and samples. Future comparisons should use query counts plus
repeated medians (≥5 samples), not single timings.

---

## 7. Observations for later tasks (nothing changed here)

1. **Read pages issue few, stable queries** (2–18 per request). The attendance
   period page is the slowest read page (median 457.6–573.5 ms, Run A max
   1,032.8 ms) while issuing only 18 queries, so most of its wall time is
   outside SQL — Blade rendering of the 707-line view (50 day rows, 2 batch
   cards, 250-option select) and preflight work. This was not decomposed in
   this task.
2. **Attendance import is linear per row at ~5 queries and ~24 ms per row.**
   A 5,000-row file (the service's `MAX_ROWS`) took 118.1 s and 25,016 queries.
   The 250-row file took 6.0–9.4 s. Both write 2 punches + 1 attendance day per
   row with per-row SELECT/INSERT work and per-row `rebuildDay`.
3. **Memory** for the 5,000-row import: process peak 68.5 MB, +28.0 MB during
   the request, under the 128M CLI limit. Other endpoints were not measured.
4. **Audit page** stays at 3 queries: ~100 ms at 14 rows and ~152–159 ms at
   5,014 rows. The distinct-action `pluck` scans the company's audit rows;
   recheck at larger volumes.
5. **Draft W4-QA-04 targets** (not owner-approved per D-10, and measured here
   with n=5 in-process rather than p95 over a live server) for context only:

   | Flow | Draft target | Baseline |
   |---|---|---|
   | Employee list | ≤500 ms | median 85.5–114.2 ms, max 139.6 ms — under |
   | Attendance period page | ≤800 ms | median 457.6–573.5 ms, max 1,032.8 ms — borderline at max; p95 not measured |
   | CSV import 5,000 rows | ≤60 s, ≤256 MB | 118.1 s, 68.5 MB peak — time is ~2× the target |

   These are observations, not a pass/fail verdict; budgets still need owner
   confirmation.
6. **Database version:** all numbers are MariaDB 11.8.10. MySQL 8.4 acceptance
   remains open (`W4-ENV-01`, D-09), and nothing here should be cited as MySQL
   8.4 evidence.

---

## 8. Reproduction

The probe was a throwaway PHPUnit test under `/tmp/opencode/` (not committed;
the owned path of `W0-E-03` is this document). To repeat:

1. Ensure the fixture exists on a local/testing database:
   `php artisan db:seed --class=PerformanceSeeder --force` (see
   `spliter/notes/W0-A-01.md`; it refuses outside `local`/`testing`).
2. Create a temporary `phpunit.xml` with `bootstrap="vendor/autoload.php"`,
   `APP_ENV=testing`, `APP_DEBUG=false`, `DB_CONNECTION=mysql`,
   `DB_DATABASE=kabin_payroll`, `CACHE_STORE=array`, `SESSION_DRIVER=array`,
   `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`, and the app's existing dev
   `APP_KEY` / `NATIONAL_ID_HASH_KEY` (do not copy keys into documentation or
   commits).
3. In the test: find the company by `national_id = 99999999999`; outside
   measurement `DB::beginTransaction()`; create a temporary `owner` user inside
   the transaction so it rolls back; then for each request:

   ```php
   DB::flushQueryLog();
   DB::enableQueryLog();
   $t = hrtime(true);
   $this->actingAs($user)->get($uri)->assertOk();
   $ms = (hrtime(true) - $t) / 1_000_000;
   $queries = count(DB::getQueryLog());
   DB::disableQueryLog();
   ```

   For the import, `post()` an `UploadedFile` and assert 302 + no validation
   errors. For the 5,000-row run, count with `DB::listen(fn () => $count++)`
   instead of enabling the query log.
4. Roll back, delete any probe user created outside the transaction, and
   re-verify the fixture counts listed in §3 are unchanged.

---

## Appendix A — Raw sample times, Run B (ms)

| Endpoint | Samples (5) | Median |
|---|---|---:|
| `/employees` page 1 | 103.8, 112.2, 114.2, 120.2, 123.4 | 114.2 |
| `/employees?page=17` | 92.6, 97.0, 99.4, 100.7, 120.1 | 99.4 |
| `/employees?q=آزمون` | 99.7, 109.6, 112.9, 121.7, 123.5 | 112.9 |
| `/attendance` | 51.1, 54.5, 54.7, 62.3, 64.4 | 54.7 |
| `/attendance/periods/8` | 547.5, 571.0, 573.5, 579.5, 584.9 | 573.5 |
| `/audit-logs` (14 rows) | 89.3, 94.4, 100.5, 102.0, 102.3 | 100.5 |
| `/audit-logs` (5,014 rows) | 143.1, 149.0, 158.7, 160.9, 172.8 | 158.7 |
| `/audit-logs?action=…` (5,014 rows) | 137.1, 144.0, 151.9, 157.9, 278.7 | 151.9 |

## Appendix B — Raw sample times, Run A (ms)

| Endpoint | Samples (5) | Median |
|---|---|---:|
| `/employees` page 1 | 70.4, 80.9, 85.5, 92.8, 139.6 | 85.5 |
| `/attendance` | 48.5, 58.0, 66.5, 68.6, 165.9 | 66.5 |
| `/attendance/periods/8` | 391.5, 445.3, 457.6, 509.9, 1,032.8 | 457.6 |
| `/audit-logs` (14 rows) | 83.9, 90.3, 92.2, 96.0, 103.7 | 92.2 |

Single-run figures not in the tables above: Run A import 9,441.8 ms / 1,261
queries; Run B 5,000-row import 118,131.4 ms / 25,016 queries / 68.5 MB process
peak; Run B import 6,047.5 ms / 1,261 queries.
