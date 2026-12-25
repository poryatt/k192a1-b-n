# NOW — where the last session stopped and what is next

Updated: 2026-12-25 03:12 · by: claude-code · commit: 8dc2e36 · branch: main

## 1. Phase and progress

- Phase: `BUILD` in progress; `S00` through `S10` are merged (`S10` at `5471009`).
- `S11` and `S12` are `review`: code and tests are written, but neither slice has been run.
- Expected totals are now 31 permissions and 113 routes.
- `S13`–`S19` are not started. Slice statuses live in `docs/ops/ROADMAP.md`.

## 2. Last session

- Built S12: rule-pack deadlines, permission-scoped notifications, UI, permissions, audit map and tests.

## 3. Next actions

1. On PHP 8.4.1+ run the full suite, Pint, route snapshot/verify and `migrate:fresh --seed`; fix failures.
2. Record results in `docs/ops/TESTS.md`, mark S11 and S12 merged, then continue with `S13`.

## 4. Blockers and owner questions

- No blocker. Owner gates stay at their safe defaults (no penalty amounts).
- Annual filings also check the national ID (spec rule 4 names only insurance and monthly tax); confirm or revert.
- S12 `sync` accepts an explicitly posted open period (the form offers closed ones only); confirm or reject it.

## 5. Health

- `php -l` only (PHP 8.3, no `vendor/`): suite, migration, Pint and route scripts were not run.
- Last full-suite result predates S11; see `docs/ops/TESTS.md`.
- Existing databases must re-run `RolesAndPermissionsSeeder` to get `deadlines.*`.

## 6. In-flight files

- S12 spec §14 files, `tests/Feature/DeadlinesNotificationsTest.php`, and the S11 files.
