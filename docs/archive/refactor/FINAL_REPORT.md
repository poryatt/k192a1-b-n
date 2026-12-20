# Cleanup final report — before / after

Measured on 2026-12-19 from commands run in the repository root (PHP 8.4.29 via `C:\tools\php84\php.exe`).

- **Before**: tag `pre-cleanup` = `6ba36c56baf80d7ad2de8ed3fdd17ed9cc2b162c` (Checkpoint A, main as found), read with `git show`, `git ls-tree`, `git cat-file`, and `git grep`.
- **After**: current working tree after Parts 0–7 (code state including `tests/Feature/EndToEnd/CoreFlowTest.php`, docs including Part 7).

## Measured before → after

| Metric | Before (`pre-cleanup`) | After (Part 7) | Method / note |
|---|---:|---:|---|
| PHP files in `app/` | 125 | 161 | Recursive `*.php` under `app/`; before via `git ls-tree`, after via `Get-ChildItem` |
| PHP lines in `app/` | 11,156 | 11,757 | Sum of `ReadAllLines().Count` / `git grep -c -e '^'` |
| Blade files in `resources/views` | 52 | 49 | Recursive `*.blade.php`; before had 11 extra `partials/audit-map/*.php` files |
| Blade lines in `resources/views` | 10,304 | 7,810 | Same line-count method, `*.blade.php` only |
| CSS source files in `resources/css` | 0 (directory absent) | 10 | Ordered `010-…` through `100-…` source parts; 6,839 total source lines |
| Largest single CSS file (lines) | 6,839 (`public/css/app.css`, the only built file) | 1,365 (`resources/css/030-screens.css`) | Largest source part after the split; built `public/css/app.css` remains 6,839 lines, byte-identical since the split in Part 4 |
| Documents at repo root | 10 `*.md` + 2 `*.txt` = 12 doc-like files, 419,606 bytes | 3 `*.md` files (`AGENTS.md`, `README.md`, `CHANGELOG.md`), 63,780 bytes | Root depth only; `CHANGELOG.md` unchanged at 52,405 bytes |
| Total bytes of startup docs an agent reads | 448,459 bytes (8 files mandated by old `AGENTS.md`: old `AGENTS.md` 24,381; `FINAL_REPORT_FA.md` 135,074; `OPENCODE_MASTER_PROMPT_HRM.md` 22,421; `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` 59,579; `README.md` 15,034; `docs/handoff/CURRENT_STATE.md` 99,191; `docs/handoff/NEXT_STEPS.md` 40,374; `CHANGELOG.md` 52,405) | 11,375 bytes (new `AGENTS.md` 7,700 + `README.md` 3,675) | Byte sizes via `git cat-file -s` before and `Get-Item.Length` after; **−437,084 bytes / −97.46%** |
| Inline `<script>` lines in layouts | 11 inline tags / 196 inclusive lines (188 content lines) across `resources/views/layouts/{app,auth,guest}.blade.php` | 1 inline tag / 3 inclusive lines (1 content line) in layouts; 4 tags / 6 lines if `partials/head-boot.blade.php` is counted once | Inline tags only (external `src=` ignored); all views went from 15 tags / 600 lines to 5 tags / 50 lines |
| Controllers containing `DB::` or `AuditLog::` | 16 files / 58 matching lines | 5 files / 9 matching lines | After = the allowed exceptions: four `Auth/*` controllers + `Settings\CompanySettingsController` |
| Routes | 83 | 81 | Before route snapshot at `1645769`; after snapshot `docs/refactor/baseline/routes.txt` (81) matches live `route:list` |
| Tests | 219 | 271 | Checkpoint G 270 + 1 `CoreFlowTest`; after suite = 269 passed + 1 pre-existing `LeaveTest.php:506` failure + 1 skipped `PayrollSchemaTest` case |
| Assertions | 1,592 | 1,903 | 1,807 at Checkpoint G + 96 from `CoreFlowTest` |
| Lane branches unmerged into `main` | 5 (`W1-CONTRACTS-02`, `W1-IMPORT-03`, `w2-pay-01`, `w2-pay-04`, `w2-pay-08` unmerged relative to `pre-cleanup`) | 0 (all 14 `origin/lane/*` merged) | `git branch --no-merged main` and `git branch -r --no-merged main` are empty; local/remote heads 1 / 15 |

## Verification

- `php artisan test`: 271 tests, 1,903 assertions, 269 passed, 1 known baseline failure (`Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only`, `tests/Feature/LeaveTest.php:506`), 1 skipped (`PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused`). The acceptance target "0 failures" is not met solely because of that pre-existing baseline failure, which is documented and intentionally not fixed in this cleanup.
- `php vendor/bin/pint --test tests/Feature/EndToEnd/CoreFlowTest.php`: passed. Whole-repo Pint still reports only the pre-existing `scripts/refactor/route-snapshot.php` violation.
- `php scripts/refactor/route-verify.php`: passes; route snapshot against `docs/refactor/baseline/routes.txt` is empty (0 diff).
- `php artisan assets:css --check`: passes.
- Synthetic golden total checksum remains `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`.
- All Part 7 work is local on `main` per the owner's existing override (prompt specified `cleanup`); nothing was pushed or merged to remote branches.
