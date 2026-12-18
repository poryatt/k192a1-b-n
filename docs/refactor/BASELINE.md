# Cleanup baseline (living file)
Restore point: tag `pre-cleanup` = 6ba36c56baf80d7ad2de8ed3fdd17ed9cc2b162c

## Environment
- PHP: 8.4.29 (cli) (NTS Visual C++ 2022 x64), binary `C:\tools\php84\php.exe`.
  Default `php` on PATH is 8.0.30 (`C:\xampp\php\php.exe`), which `vendor/composer/platform_check.php` rejects (requires >= 8.4.1). Every PHP command was run with the 8.4 binary.
- Laravel (`php artisan --version`): Laravel Framework 13.46.0.
- Test DB driver: sqlite `:memory:` (`phpunit.xml`: `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`). The `.env` database was not touched.
- Platform: Windows, repo `C:\Users\porya\Desktop\coding\kabin`. Current branch **`main`**; work lives directly on `main` per the owner's instruction (temporary branches `cleanup` and `wip/pre-cleanup-motion` were removed). `main` is ahead of `origin/main`; nothing was pushed.
- History on `main`: `6ba36c5` (tag `pre-cleanup`, main as found) → `6e77ee4` (owner's WIP committed on request: CSS motion/glow tuning, motion QA script, `MotionShellTest`, three temp `_diag*` files) → `1645769` (Part 0 commit `refactor(part0): record baseline and route snapshot`) → `22fc9ec` (merge `W1-CONTRACTS-02`) → `49955df` (merge `W1-IMPORT-03`) → `4fb7e98` (merge `W2-PAY-01/04/08`) → `28b3544` (Part 1 checkpoint B record) → `7cc68b7` (Part 2 archive moves) → `28bb9c3` → `6f3e8d2` → `9b31a41` → `014205f` → `5f4b3f9` → `480557e` (Part 2 docs diet; docs only, code unchanged since `4fb7e98`) → `29a55af` (Part 3 removes progress dashboard and motion lab; 27 files, +3/−4,188) → `90bcaeb` (route snapshot baseline, 83 → 81) → `aabb3f8` (Part 3 docs: STATE + AGENTS). Part 1, Part 2 and Part 3 ran on `main` per the owner's instruction (no `cleanup` branch).

## Checkpoints
| ID | After | Commit | Tests | Assertions | Failures | Routes | Pint |
|---|---|---|---|---|---|---|---|
| A  | Part 0 (main as found) | 6ba36c5 | 219 | 1592 | 1 | 83 | pass |
| B  | Part 1 (after merges) | 4fb7e98 | 276 | 1901 | 1 | 83 | fail |
| C  | Part 2 (docs diet) | 480557e | 276 | 1901 | 1 | 83 | fail |
| D  | Part 3 (remove dev leftovers) | 29a55af | 269 | 1798 | 1 | 81 | fail |
| E  | Part 4 (frontend structure) | be03c56 | 270 | 1799 | 1 | 81 | fail |
| F  | Part 5 (routes & namespaces) | 8dc7fc8 | 270 | 1807 | 1 | 81 | fail |

Checkpoint A was measured on `6ba36c5` (code without the owner WIP). After the WIP commit `6e77ee4` was placed on `main`, a full `php artisan test` on the new `main` HEAD gave 222 tests / 1615 assertions / 1 failure (the 3 extra tests / 23 extra assertions are `MotionShellTest`; the same `LeaveTest` failure remains). Pint and the 83-route snapshot were measured on `6ba36c5`.

Checkpoint B (Part 1, code state `4fb7e98` after merging `W1-CONTRACTS-02`, `W1-IMPORT-03` and `W2-PAY-01/04/08`): 276 tests = 274 passed + 1 failure (the same known `LeaveTest` baseline failure) + 1 skipped (`PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused`, deferred in the lane to W2-PAY-05); 1901 assertions. Routes still 83 (snapshot identical to Part 0: payroll mechanism is merged, not wired to HTTP/UI). `vendor/bin/pint --test` on B exits 1 on 1 file: `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`); not fixed here (Part 1 Step 7 says record only).

Checkpoint C (Part 2, docs-only on code state `480557e`; no PHP/Blade/JS/CSS/test files touched): tests equal B — 276 tests = 274 passed + 1 known failure (the same `LeaveTest` baseline failure) + 1 skipped (the same `PayrollSchemaTest` case); 1901 assertions. Routes still 83 (snapshot identical to Part 0 baseline). `vendor/bin/pint --test` still exits 1 on the same 1 file `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`); recorded only, not fixed in Part 2.

Checkpoint D (Part 3, code state `29a55af`; removal of the progress dashboard and motion lab): 269 tests = 267 passed + 1 known failure (the same `LeaveTest` baseline failure) + 1 skipped (the same `PayrollSchemaTest` case); 1798 assertions. Step 1 measured N = 7 tests / M = 100 assertions removed (`DashboardProgressTest` + `MotionTestPageTest`), so 276 − 7 = 269 tests and 1901 − 100 = 1801 assertions expected; the 3 fewer assertions are the owner-approved deviation editing `tests/Feature/MotionShellTest.php` to drop `route('dashboard.progress')` from its loop (3 assertions per URL), leaving the retained dashboard iteration and its assertions intact. Routes 83 → 81 (diff exactly the two removed routes `dashboard/progress` and `motion-test`; `docs/refactor/baseline/routes.txt` updated). Dashboard still renders: `DashboardAndAuditTest` 5 passed / 20 assertions. `vendor/bin/pint --test` still exits 1 on the same 1 file `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`); no new Pint finding.

Checkpoint E (Part 4, code/test state `be03c56`; docs/checkpoint commit follows): 270 tests = 268 passed + 1 known failure (the same `LeaveTest` baseline failure) + 1 skipped (the same `PayrollSchemaTest` case); 1799 assertions. That is Checkpoint D + 1 test (`CssBuildTest`, `assets:css --check`, +1 assertion); the acceptance "0 failures" target is not met solely because of the pre-existing baseline failure, not a Part 4 regression. Routes still 81 (snapshot identical to `docs/refactor/baseline/routes.txt`). `vendor/bin/pint --test` exits 1 only on the same 1 pre-existing file `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`); all touched files pass. `public/css/app.css` is byte-identical to its pre-split content (161,670 bytes / 6,839 lines; SHA-256 `CEE18B932DA1589DA16B51BD06E3EAC47AAC189015D1FF1F3CDD1AB1759ADC9F`); the 10 `resources/css/*.css` sources sum to 161,670 bytes, and `php artisan assets:css --check` passes. `git diff --exit-code 8dc5950 -- public/css/app.css` and `git diff --exit-code 6e77ee4 -- public/css/app.css` exit 0; the literal `pre-cleanup` diff exits 1 only because tag `pre-cleanup` (`6ba36c5`) predates the owner WIP CSS commit `6e77ee4` (48/48 lines), not because of Part 4.

Checkpoint F (Part 5, code state `8dc7fc8`; docs/checkpoint commit follows): 270 tests = 268 passed + 1 known failure (the same `LeaveTest` baseline failure at `tests/Feature/LeaveTest.php:506`) + 1 skipped (the same `PayrollSchemaTest` case); 1807 assertions = Checkpoint E + 8 strengthening assertions added to the existing `tests/Feature/ExtensionPointsTest.php::test_attendance_routes_are_loaded_from_a_route_module` (4 module-file existence checks and 4 representative route-name checks for `people`, `organization`, `settings`, `audit`); test count is unchanged from E. Routes still 81 (snapshot identical to `docs/refactor/baseline/routes.txt`; `php scripts/refactor/route-verify.php` prints `All route actions resolve.`; `php artisan route:cache` then `route:clear` succeed; application route definitions = 78, plus 3 framework routes `storage/{path}` GET/PUT and `up`). `vendor/bin/pint --test` still exits 1 only on the same 1 pre-existing file `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`); all touched files pass. Part 5 is pure moves/namespace and import updates/route-file redistribution: no controller or request method-body changes and no database changes. Step 4 was verification-only at `8dc7fc8` (snapshot diff empty; no files changed, no commit).

## Known baseline failures
- `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` (`tests/Feature/LeaveTest.php:506`) — `assertSee` failed: response does not contain «ثبت درخواست مرخصی». Present before any Part 0 change; intentionally not fixed here.

## Size snapshot (Part 0)
| Metric | Value |
|---|---|
| PHP files / lines in `app/` | 125 files / 11,156 lines |
| Blade views (`*.blade.php`) / lines in `resources/views` | 52 files / 10,304 lines (63 files total in `resources/views`; other 11 are `partials/audit-map/*.php`) |
| Lines in `public/css/app.css` | 6,839 lines |
| `*.md`, `*.txt`, `*.html` files outside `vendor/` | 268 files / 3,029,246 bytes |
| Local / remote branches | 17 / 15 (measured while `cleanup` + `wip/pre-cleanup-motion` existed; 15 / 15 after removing them) |

Method: line counts via .NET `File.ReadAllLines(...).Count` (same as `wc -l` for newline-terminated files). Doc-file count is recursive from repo root excluding `vendor/`, `.git/`, `node_modules/` (absent); it includes `.opencode/` (130 files, 849,405 B), `docs/` (69 / 1,265,838 B), `spliter/` (32 / 221,073 B), `storage/` (20 / 264,020 B), `public/` (4 / 5,775 B), `scripts/` (1 / 3,529 B) and 12 repo-root files (419,606 B). Branch counts from `git branch --list` and `git branch -r` at measurement time.
