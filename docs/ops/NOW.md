# NOW — where the last session stopped and what is next

Updated: 2026-12-25 14:10 · by: claude-code · commit: b105640 · branch: main

## 1. Phase and progress

- Phase: `BUILD` in progress; `S00` through `S12` are merged. `S13` is `building`: written, not verified.
- Expected totals after S13: 32 permissions and 115 routes.
- `S14`–`S19` are not started. Slice statuses live in `docs/ops/ROADMAP.md`.

## 2. Last session

- Wrote S13: backup gate, manifest, strict restore drill, `backup:run`, `backup:verify-restore`, `/exports`, 20 tests.
- Ran `php -l`, `sh -n`, and the scripts/guard/manifest against stubbed Laravel and MariaDB. Nothing was installed.

## 3. Next actions

1. On PHP 8.4.1+ with `vendor/`: run the S13 tests, full suite, Pint, route-verify, route snapshot, `assets:css --check`.
2. Do one real `backup:run` + `backup:verify-restore` on MariaDB, then mark S13 merged.

## 4. Blockers and owner questions

- Open (S13): `backup:run` writes `backup.completed` audit rows after the dump, so a later restore drill, which
  compares every table with the live source (spec rule 6), reports a mismatch when any company exists.
  Decide: record row counts at backup time, or drill only against a quiet database.
- Owner gates stay at safe defaults (G-LEGAL, G-BACKUP-ENC, G-ACCT-FMT).
- Open: annual filings also check national ID (spec rule 4 names insurance and monthly tax only); confirm or revert.
- Open: S12 `sync` accepts an explicitly posted open period (form offers closed ones only); confirm or reject.
- Existing databases must re-run `RolesAndPermissionsSeeder` (`filings.*`, `deadlines.*`, `exports.run`).

## 5. Health

- S13 unverified by the test suite. Last green run predates it (`docs/ops/TESTS.md`).

## 6. In-flight files

- All S13 changes, left uncommitted for the platform to commit.
