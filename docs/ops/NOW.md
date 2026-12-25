# NOW — where the last session stopped and what is next

Updated: 2026-12-25 15:05 · by: claude-code · commit: 59a94a5 · branch: main

## 1. Phase and progress

- Phase: `BUILD` in progress; `S00` through `S12` are merged.
- `S14` and `S15` are written but unverified (status `review`). `S13` and `S16`–`S19` are not started.
- Expected totals: 32 permissions and 117 routes.

## 2. Last session

- Built S15 (owner picked it ahead of S13): device tokens, push endpoint, adapter, CLI, ADR-030, 14 tests.
- Only `php -l` and ops lint ran: PHP here is 8.3 without `vendor/`, and the owner asked for no installs.

## 3. Next actions

1. On PHP 8.4.1+: `artisan test`, Pint, `route-verify.php`, route snapshot diff, `migrate:fresh --seed` and rollback; fix failures.
2. Send one real POST to `/api/attendance/push` on a served app (tests skip CSRF).
3. Then mark S14 and S15 `merged`, F22 and F20 `tested`.
4. Then `S13` from `docs/plan/03_SLICES/S13-backup-restore-private-files-exports.md`.

## 4. Blockers and owner questions

- Owner gates stay at safe defaults (no penalty amounts; G-LEGAL, G-BACKUP-ENC, G-ACCT-FMT, G-DEVICE).
- Open (S15): spec says tokens are 70 chars; its own formula gives 68, which the code follows.
- Open (S14): the balance check matches accruals by the Jalali year they were recorded in, not the year accrued for.
- Open (S14): the spec label «سال شمسی برای accrued مانده» mixes English into the UI; confirm the wording.
- Open: annual filings also check national ID; S12 `sync` accepts an explicitly posted open period.
- Existing databases must migrate and re-run `RolesAndPermissionsSeeder`.

## 5. Health

- Last full green run predates S14 and S15 (see `docs/ops/TESTS.md`).

## 6. In-flight files

- All S15 changes are uncommitted in the working tree.
