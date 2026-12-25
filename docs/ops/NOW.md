# NOW — where the last session stopped and what is next

Updated: 2026-12-25 14:44 · by: claude-code · commit: b105640 · branch: main

## 1. Phase and progress

- Phase: `BUILD` in progress; `S00` through `S12` are merged.
- `S14` is written but unverified (status `review`). `S13` and `S15`–`S19` are not started.
- Expected totals: 32 permissions and 116 routes.

## 2. Last session

- Built S14: leave workflow and balance services, ledger migration, routes, view, nav, permission, 14 tests.
- Only `php -l` ran: PHP here is 8.3 without `vendor/`, and the owner asked for no installs.

## 3. Next actions

1. On PHP 8.4.1+: `artisan test`, Pint, `route-verify.php`, route snapshot diff, `migrate:fresh --seed` and rollback; fix failures.
2. Then mark S14 `merged` and F22 `tested`.
3. Start `S13` from `docs/plan/03_SLICES/S13-backup-restore-private-files-exports.md`.

## 4. Blockers and owner questions

- Owner gates stay at safe defaults (no penalty amounts; G-LEGAL, G-BACKUP-ENC, G-ACCT-FMT).
- Open (S14): the balance check matches accruals by the Jalali year they were recorded in, as the spec says, not the year accrued for.
- Open (S14): the spec label «سال شمسی برای accrued مانده» mixes English into the UI; confirm the wording.
- Open: annual filings also check national ID; S12 `sync` accepts an explicitly posted open period.
- Existing databases must migrate and re-run `RolesAndPermissionsSeeder`.

## 5. Health

- Last full green run predates S14 (see `docs/ops/TESTS.md`).

## 6. In-flight files

- All S14 changes are uncommitted in the working tree.
