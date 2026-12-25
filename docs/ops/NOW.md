# NOW — where the last session stopped and what is next

Updated: 2026-12-25 02:58 · by: claude-code · commit: 3c60a9c · branch: main

## 1. Phase and progress

- Phase: `BUILD` in progress; `S00` through `S10` are merged (`S10` at `5471009`).
- `S11` statutory filings is `review`: all slice files and its 14 tests are written, but none of them has been run.
- Expected totals are now 29 permissions and 109 routes.
- `S12`–`S19` are not started. Slice statuses live in `docs/ops/ROADMAP.md`.

## 2. Last session

- Added the S11 request, controller, routes, view, permissions, audit map, ADR-035 and two test files.

## 3. Next actions

1. On PHP 8.4.1+ run the full suite, Pint, route snapshot/verify and `migrate:fresh --seed`; fix failures.
2. Record results in `docs/ops/TESTS.md`, mark S11 merged, then continue with `S12`.

## 4. Blockers and owner questions

- No blocker. Owner gates stay at their safe defaults.
- Annual filings also check the national ID (spec rule 4 names only insurance and monthly tax); confirm or revert.

## 5. Health

- `php -l` only. No `vendor/`, so suite, migration, Pint and route scripts were not run.
- Last full-suite result predates S11; see `docs/ops/TESTS.md`.

## 6. In-flight files

- S11 files listed in spec §14, `tests/Feature/{Insurance,Tax}FilingTest.php`, `tests/Concerns/BuildsFilingRuns.php`.
