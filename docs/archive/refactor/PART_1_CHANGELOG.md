# Part 1 — Changelog (Git Reconciliation)

Prompt: `PART_1_GIT_RECONCILIATION.md`. Date run: 2026-12-18. Result: all finished lane work is on one line (`main`); all 14 `lane/*` remote branches are now merged; local lane branches removed.

## Outcome

- Work location: **`main`** directly, per the owner's Part 0 instruction ("make it main not on branche"); no `cleanup` branch was created. All "merged into cleanup" checks from the prompt were run against `main`.
- `main` before Part 1: `1645769` (`refactor(part0): record baseline and route snapshot`), tests 222 / 1615 assertions / 1 failure (known baseline `LeaveTest`), 83 routes.
- Three `--no-ff` merges added (with their lane commits):
  1. `22fc9ec` — `merge: W1-CONTRACTS-02 contract write hardening` (clean merge)
  2. `49955df` — `merge: W1-IMPORT-03 attendance preview hardening` (conflict only in `spliter/STATUS.md`, resolved `--ours`)
  3. `4fb7e98` — `merge: W2-PAY-01/04/08 payroll schema, calculator, golden harness` (contains `w2-pay-01` + `w2-pay-04` + `w2-pay-08`; clean merge)
- **Payroll mechanism merged, not wired to HTTP/UI.**
- Checkpoint B (code state `4fb7e98`): **276 tests · 1901 assertions · 1 failure · 83 routes · Pint fail** (1 style file, recorded only).
- Commit recording this: `refactor(part1): record post-merge checkpoint B` (`docs/refactor/BASELINE.md`, `docs/refactor/PART_1_CHANGELOG.md`).

## Test counts before/after each merge

All runs: `& 'C:\tools\php84\php.exe' artisan test` (SQLite `:memory:`, `.env` DB untouched). The single known baseline failure `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` (`tests/Feature/LeaveTest.php:506`) persisted unchanged through every step; no new failures were introduced.

| After | Commit | Tests | Passed | Failures | Skipped | Assertions | Delta |
|---|---|---|---|---|---|---|---|
| Before merges (`main` @ `1645769`) | `1645769` | 222 | 221 | 1 | 0 | 1615 | — |
| Merge 1 `W1-CONTRACTS-02` | `22fc9ec` | 224 | 223 | 1 | 0 | 1627 | +2 tests, +12 assertions |
| Merge 2 `W1-IMPORT-03` | `49955df` | 228 | 227 | 1 | 0 | 1675 | +4 tests, +48 assertions |
| Merge 3 `W2-PAY-01/04/08` | `4fb7e98` | 276 | 274 | 1 | 1 | 1901 | +48 tests, +226 assertions |

- Test exit code is 1 at every step because of the pre-existing `LeaveTest` failure (documented as known baseline failure in Part 0; not introduced here, not weakened/fixed here).
- The 1 skipped test arriving with `w2-pay-08` is `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` — explicitly `markTestSkipped('One active run per company/period is enforced by W2-PAY-05 PayrollRunService.')` in the lane's own test file.
- New Unit suite: `phpunit.xml` gained a `Unit` testsuite (`tests/Unit`). `& 'C:\tools\php84\php.exe' artisan test --filter=GoldenTest` → passed, 22 tests, 22 passed, 145 assertions (all G01–G20 golden cases + checksum checks). `tests/Unit/Payroll/GoldenTest.php` exists and passes.

## Merges in detail

### Step 1 — `origin/lane/W1-CONTRACTS-02` → `22fc9ec`

- `git merge --no-ff origin/lane/W1-CONTRACTS-02 -m "merge: W1-CONTRACTS-02 contract write hardening"` → clean ("Merge made by the 'ort' strategy"), no conflicts.
- Files: `app/Services/People/ContractService.php`, `docs/decisions/ADR-015-contracts-and-effective-dated-pay.md`, `spliter/notes/W1-CONTRACTS-02.md` (new), `tests/Feature/ContractTest.php` — 4 files, +156 / −11.
- `& 'C:\tools\php84\php.exe' 'C:\ProgramData\ComposerSetup\bin\composer.phar' dump-autoload` → exit 0, "Generated optimized autoload files containing 7342 classes".
- Tests: 224 / 1627 assertions / 1 failure (same `LeaveTest`) → +2 tests, +12 assertions vs before. No new failures.

### Step 2 — `origin/lane/W1-IMPORT-03` → `49955df`

- `git merge --no-ff origin/lane/W1-IMPORT-03 -m "merge: W1-IMPORT-03 attendance preview hardening"` → `CONFLICT (content): Merge conflict in spliter/STATUS.md` (the only conflict, as expected).
- Resolution: `git checkout --ours spliter/STATUS.md`, `git add spliter/STATUS.md`, `git commit --no-edit` → `[main 49955df] merge: W1-IMPORT-03 attendance preview hardening`.
- Other files merged cleanly: `app/Http/Controllers/Attendance/ImportPreviewController.php`, `app/Services/Time/AttendancePreviewService.php`, `resources/views/attendance/import/show.blade.php`, `spliter/notes/W1-IMPORT-03.md` (new), `tests/Feature/AttendancePreviewTest.php`.
- Tests: 228 / 1675 assertions / 1 failure (same `LeaveTest`) → +4 tests, +48 assertions. No new failures.

### Step 3 — `origin/lane/w2-pay-08` only → `4fb7e98`

- `git merge --no-ff origin/lane/w2-pay-08 -m "merge: W2-PAY-01/04/08 payroll schema, calculator, golden harness"` → clean merge (auto-merged `spliter/STATUS.md`); **no conflicts**. `w2-pay-01` and `w2-pay-04` were merged only via `w2-pay-08` (they are ancestors of it), never separately.
- 29 files changed, +3081 lines. New: `app/DTO/Payroll/*` (4), `app/Exceptions/Payroll/*` (4), `app/Models/Payroll{Run,Item,ItemLine,PreflightIssue}.php`, `app/Services/Payroll/Calculation/PayrollCalculator.php`, 4 payroll factories, 3 migrations (`2026_12_16_000800_create_payroll_run_tables.php`, `2026_12_16_000810_create_payroll_item_tables.php`, `2026_12_16_000820_create_payroll_preflight_issues_table.php`), `docs/testing/PAYROLL_GOLDEN_SYNTHETIC.md`, `spliter/notes/W2-PAY-01.md`, `W2-PAY-04.md`, `W2-PAY-08.md`, `tests/Feature/PayrollCalculationTest.php`, `tests/Feature/PayrollSchemaTest.php`, `tests/Fixtures/Payroll/synthetic_golden_cases.php`, `tests/Unit/Payroll/GoldenTest.php`, plus `phpunit.xml` (+3 lines: `Unit` testsuite pointing at `tests/Unit`).
- `composer dump-autoload` → exit 0, "Generated optimized autoload files containing 7362 classes".
- Tests: 276 / 1901 assertions / 274 passed / 1 failure (same `LeaveTest`) / 1 skipped (see above) → +48 tests, +226 assertions. No new failures.
- SQLite table creation: covered by the test run itself (as permitted by the prompt) — `RefreshDatabase` migrates every migration, including the four payroll tables (`payroll_runs`, `payroll_items`, `payroll_item_lines`, `payroll_preflight_issues`), on in-memory SQLite; `PayrollSchemaTest` and `PayrollCalculationTest` executed against them with no migration errors, and `GoldenTest` passed (22/22). No `migrate:fresh`/`db:wipe`/seeder was run against `.env` DB.

### Step 4 — Confirm "merged but not wired"

- `& 'C:\tools\php84\php.exe' scripts/refactor/route-snapshot.php "$env:TEMP\kabin-routes-part1.txt"` → `Wrote 83 routes`.
- Phrase/byte comparison with `docs/refactor/baseline/routes.txt` → **identical** (83 lines, same SHA-256). Payroll has no HTTP layer yet; no routes, controllers or views added.
- Recorded: **"Payroll mechanism merged, not wired to HTTP/UI."**

### Step 5 — Nothing left behind

- `git branch -r --no-merged main` → **empty** (all 14 `lane/*` remote branches and `origin/main` are merged into `main`). No exceptions to explain.

### Step 6 — Branch hygiene

- Local merged branches deleted with `git branch -d` (all fully merged into `main`, 14): `lane/W0-A-01`, `lane/W0-E-03`, `lane/W0-E-04`, `lane/W0-L0-01`, `lane/W1-CONTRACTS-02`, `lane/W1-HOLIDAY-01`, `lane/W1-IMPORT-01`, `lane/W1-IMPORT-03`, `lane/W1-LEAVE-01`, `lane/W1-PEOPLE-01`, `lane/W1-RULES-01`, `lane/w2-pay-01`, `lane/w2-pay-04`, `lane/w2-pay-08`. Remaining local branch: `main` only.
- `git worktree prune` was needed first: two stale *prunable* worktree entries pointed at missing `/home/worktrees/W1-CONTRACTS-02` and `/home/worktrees/W2-PAY-01` (metadata only; directories did not exist, no files touched).
- Remote branches: **not deleted** (prompt: never delete remote branches). Commands for the owner to run manually:

```bash
# one-shot (all 14 merged lanes)
git push origin --delete lane/W0-A-01 lane/W0-E-03 lane/W0-E-04 lane/W0-L0-01 \
  lane/W1-CONTRACTS-02 lane/W1-HOLIDAY-01 lane/W1-IMPORT-01 lane/W1-IMPORT-03 \
  lane/W1-LEAVE-01 lane/W1-PEOPLE-01 lane/W1-RULES-01 \
  lane/w2-pay-01 lane/w2-pay-04 lane/w2-pay-08

# or individually: git push origin --delete lane/<name>
```

### Step 7 — Checkpoint B (appended to `docs/refactor/BASELINE.md`)

- Row: `| B | Part 1 (after merges) | 4fb7e98 | 276 | 1901 | 1 | 83 | fail |`
- `& 'C:\tools\php84\php.exe' vendor/bin/pint --test` → exit 1: 1 file would change — `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`). Not applied (prompt: "record only"); the file is the Part 0 script required verbatim.

### Step 8 — Commit

- `git add docs/refactor/BASELINE.md docs/refactor/PART_1_CHANGELOG.md && git commit -m "refactor(part1): record post-merge checkpoint B"`.

## Files added / changed by Part 1

- `docs/refactor/BASELINE.md` — added Checkpoint B row + notes; history line updated.
- `docs/refactor/PART_1_CHANGELOG.md` — this file (new).
- Code/migrations/tests arrived only through the three merge commits (no hand edits).

## Deviations

1. **Branch:** Part 1 executed on `main` instead of a `cleanup` branch, because the owner instructed in Part 0 that work should be on `main`, not on branches; `cleanup` did not exist. All verification commands from the prompt that mention `cleanup` were run against `main`.
2. **"php artisan test must pass":** the suite still exits 1 at each step due to the single known baseline failure from Part 0 (`LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only`, `tests/Feature/LeaveTest.php:506`), which predates Part 1 and is carried as the documented baseline failure. Gate applied: no new failures, test count strictly increased every step (222 → 224 → 228 → 276). Not fixed or weakened here (Part 1 is git reconciliation; rule 5).
3. **PHP/composer:** all commands used `C:\tools\php84\php.exe` (8.4.29) and `C:\ProgramData\ComposerSetup\bin\composer.phar`, since default `php` on PATH is 8.0.30 (rejected by vendor platform check).
4. **Worktree prune:** `git worktree prune` (metadata cleanup of two already-missing prunable worktrees) was required before `git branch -d` could delete `lane/W1-CONTRACTS-02` and `lane/w2-pay-08`; no branch content or files were deleted by it.
5. `php artisan migrate --pretend --env=testing` was not run; the prompt explicitly allows "or the test run itself", which fully migrated SQLite and passed the payroll schema tests.

## Open issues

- Known baseline failure `LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` is still red (carried from Part 0).
- `vendor/bin/pint --test` fails on `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`); recorded only in Part 1 — needs an explicit decision in a later part before style can be green again (the file was required verbatim in Part 0).
- 14 merged remote `lane/*` branches still exist on `origin` until the owner runs the delete commands above (nothing was pushed).
- `main` is now 24 commits ahead of `origin/main`; local only.
- Skipped test `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` awaits W2-PAY-05 (duplicate-active-run enforcement by `PayrollRunService`); do not silently remove it.
- Payroll mechanism is merged but has no routes/controllers/views/UI yet (expected; wiring is a later feature slice).
- Part 1 is merged onto `main` together with the owner's WIP (`6e77ee4`), including the three temp `scripts/qa/_diag*` / `_findmax.cjs` files still present on `main`.
