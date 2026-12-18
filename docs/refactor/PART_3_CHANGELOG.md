# Part 3 — Changelog (Remove Development Leftovers from the Product)

Prompt: `PART_3_REMOVE_DEV_LEFTOVERS.md`. Date run: 2026-12-18. Branch: `main` (owner override; no `cleanup` branch). Nothing pushed.
Result: the hard-coded project-progress dashboard (`dashboard.progress`) and the `/motion-test` lab page are removed from product code. Two routes disappear (`dashboard.progress`, `motion-test`), the two named test files are deleted, and two views plus three out-of-list references were edited. No database, CSS, or production motion-script changes were made.

## Outcome

- **N tests / M assertions removed:** **7 tests / 100 assertions**. Step 1 command:
  `C:\tools\php84\php.exe artisan test tests/Feature/DashboardProgressTest.php tests/Feature/MotionTestPageTest.php`
  → exit 0, `TESTS=7 PASSED=7 ASSERTIONS=100 FAILED= SKIPPED= DURATION_MS=5698`.
  `DashboardProgressTest` + `MotionTestPageTest` are the only deleted test files.
- **Expected from Checkpoint B:** 276 − 7 = **269 tests**, 1901 − 100 = **1801 assertions**, failures unchanged (1 known baseline failure), skipped unchanged (1).
- **Actual Checkpoint D:** **269 tests = 267 passed + 1 known failure + 1 skipped; 1798 assertions**; failures unchanged. The 3-assertion difference is the approved out-of-list edit to `tests/Feature/MotionShellTest.php` (see Deviations).
- **Removed routes (2):**
  - `GET dashboard/progress | dashboard.progress | web,auth,active`
  - `GET motion-test | motion-test | web,auth,active`
- **Route count:** 83 → **81**; route snapshot diff against the previous baseline is exactly those two removed lines; `docs/refactor/baseline/routes.txt` was overwritten with the new 81-route snapshot.
- **No database changes.** No migration, seeder, `.env`, `vendor/`, `composer.lock`, or `docs/validation/**` changes.

## Commits

| Step | Commit | Message | Notes |
|---|---|---|---|
| 1 | — | — | Count only; no file changes. N = 7, M = 100. |
| 2 | — | — | Reference scan only. 3 extra hits reported; owner approved updating them. |
| 3 + 4 | `29a55af` | `refactor(part3): remove progress dashboard and motion lab` | View edits + deletions + approved 3-file edits; 27 files, +3/−4,188. Step 3 `view:cache` verified before deletion; see Deviations. |
| 5 | `90bcaeb` | `refactor(part3): route snapshot` | Replaced baseline `routes.txt` with 81-route snapshot; 2 deletions. |
| 6 | `aabb3f8` | `refactor(part3): docs` | `docs/STATE.md` "Removed in cleanup" line; `AGENTS.md` structure map. |
| 7 | `1e053be` | `refactor(part3): checkpoint D` | Appended row D to `docs/refactor/BASELINE.md`. |
| Closing | this commit | `refactor(part3): changelog` | Adds `docs/refactor/PART_3_CHANGELOG.md`. |

## Step 2 reference scan

Command run (CSS excluded):

```text
rg -n --no-heading --glob '*.php' --glob '*.mjs' --glob '*.js' \
  'PrototypeProgress|dashboard\.progress|motion-test|DashboardProgress|labs\.' \
  app resources routes tests scripts config public
```

Initial scan: **50 hits**. 47 were in files named for deletion or the two EDIT views. 3 hits outside the DELETE/EDIT lists were reported to the owner, who approved updating all three:

1. `tests/Feature/MotionShellTest.php:38` — loop included `route('dashboard.progress')`; changed the loop to only `route('dashboard')`; test and its assertions kept.
2. `scripts/qa/_diag.mjs:44` — removed `'/motion-test'` from `SNAPSHOT_PAGES`.
3. `scripts/qa/verify-motion-frames.mjs:44` — removed `'/motion-test'` from `SNAPSHOT_PAGES`.

Final scan after edits and deletions: **0 hits**. The two QA scripts still carry literal `/dashboard/progress` path strings (slash form, not matched by the dot-pattern scan) — see Observed, not changed.

## Files deleted (22 files; 18 text files = 4,166 lines + 4 PNGs)

### Progress dashboard service/data (why: hard-coded third copy of status already in `docs/STATE.md`)

| File | Lines | Bytes |
|---|---:|---:|
| `app/Support/PrototypeProgress.php` | 217 | 7,128 |
| `app/Support/PrototypeProgress/Features.php` | 239 | 15,056 |
| `app/Support/PrototypeProgress/Gates.php` | 70 | 3,748 |
| `app/Support/PrototypeProgress/WaveZero.php` | 234 | 16,990 |
| `app/Support/PrototypeProgress/WaveOne.php` | 179 | 14,119 |
| `app/Support/PrototypeProgress/WaveTwo.php` | 162 | 11,663 |
| `app/Support/PrototypeProgress/WaveThree.php` | 188 | 12,433 |
| `app/Support/PrototypeProgress/WaveFour.php` | 158 | 9,868 |
| `app/Support/PrototypeProgress/WaveFive.php` | 129 | 8,466 |

### Progress dashboard HTTP, route, views, and test (why: all served only the removed `dashboard.progress` screen)

| File | Lines | Bytes |
|---|---:|---:|
| `app/Http/Controllers/DashboardProgressController.php` | 30 | 904 |
| `routes/modules/dashboard.php` | 6 | 199 |
| `resources/views/dashboard/progress.blade.php` | 594 | 37,066 |
| `resources/views/dashboard/partials/progress-scripts.blade.php` | 272 | 11,087 |
| `resources/views/dashboard/partials/progress-styles.blade.php` | 1,254 | 30,890 |
| `tests/Feature/DashboardProgressTest.php` | 138 | 5,778 |

### Motion test lab (why: `/motion-test` development lab page and its image frames, not product UI; `public/js/motion.js` is kept)

| File | Lines / bytes |
|---|---:|
| `routes/modules/motion-test.php` | 5 lines / 116 B |
| `resources/views/labs/motion-test.blade.php` | 238 lines / 8,793 B |
| `public/images/motion-test/frame-1.png` | 11,684 B |
| `public/images/motion-test/frame-2.png` | 11,596 B |
| `public/images/motion-test/frame-3.png` | 11,929 B |
| `public/images/motion-test/frame-4.png` | 12,005 B |
| `tests/Feature/MotionTestPageTest.php` | 53 lines / 1,846 B |

Deleted directories became empty and are removed from the working tree: `app/Support/PrototypeProgress/`, `resources/views/dashboard/partials/`, `resources/views/labs/`, `public/images/motion-test/`.

**Kept intentionally:** `public/js/motion.js` (production motion layer, unchanged), `public/css/app.css` (unchanged), `resources/views/dashboard.blade.php` (real dashboard and its readiness stepper, retained with only the removed links deleted).

## Files edited / created

| File | Change | Why |
|---|---|---|
| `resources/views/dashboard.blade.php` | −9 lines | Removed the page-header «پیشرفت پروژه» button and quick-links tile pointing to `dashboard.progress`; kept all other actions and the readiness stepper. |
| `resources/views/layouts/app.blade.php` | −10 lines | Removed the two nav links to `dashboard.progress` and `motion-test`; kept remaining nav group markup valid. |
| `tests/Feature/MotionShellTest.php` | +1/−1 | Approved deviation: loop is now `[route('dashboard')]` instead of including `route('dashboard.progress')`; assertion count drops by 3. |
| `scripts/qa/_diag.mjs` | +1/−1 | Approved deviation: removed `'/motion-test'` from `SNAPSHOT_PAGES`. |
| `scripts/qa/verify-motion-frames.mjs` | +1/−1 | Approved deviation: removed `'/motion-test'` from `SNAPSHOT_PAGES`. |
| `docs/refactor/baseline/routes.txt` | 83 → 81 lines | Regenerated route snapshot baseline; diff is exactly the two removed routes. |
| `docs/STATE.md` | +3 lines (new section/bullet) | Added "Removed in cleanup" line: what, why, and restore command. |
| `AGENTS.md` | 2 lines changed | Structure map: removed `PrototypeProgress` from `app/Support/` and `dashboard,motion-test` from `routes/modules/`. |
| `docs/refactor/BASELINE.md` | updated history line, row D, Checkpoint D note | Records Checkpoint D and measured numbers. |
| `docs/refactor/PART_3_CHANGELOG.md` | new file | This full changelog. |

## CSS selectors now unused (listed, NOT removed)

`public/css/app.css` was not edited and remains byte-identical to Part 2.

- **Now unused in `app.css`:** `.pp-bar .pp-bar__fill` at `public/css/app.css:5871` (its declarations include an animation reference to `pp-grow`; the `@keyframes pp-grow` definition lived in the deleted inline `progress-styles.blade.php`). No other `.pp-*` selector exists in `app.css`.
- **Still in use (do not treat as unused):** `.progress-block`, `.progress-block--spaced`, `.progress-block__head`, `.progress`, `.progress__bar`, `.progress__bar::after` — used by the real dashboard readiness stepper and `public/js/motion.js` (`document.querySelectorAll('.progress__bar')`). `.progress-block__head` at line 3044 remains valid.
- **Removed with inline styles, not in `app.css`:** progress-board classes (`pp-bar`, `pp-bar__fill`, `pp-bar--sm`, `pp-grow`, and the remaining `pp-*` classes) were in `resources/views/dashboard/partials/progress-styles.blade.php`; motion-lab classes (`motion-demo*`, `motion-proof*`) were inline in `resources/views/labs/motion-test.blade.php`. Both files were deleted.

## Restore instructions

Removed files exist in tag `pre-cleanup` (`6ba36c5`). Restore specific paths with:

```text
git checkout pre-cleanup -- app/Support/PrototypeProgress.php app/Support/PrototypeProgress app/Http/Controllers/DashboardProgressController.php routes/modules/dashboard.php resources/views/dashboard/progress.blade.php resources/views/dashboard/partials/progress-scripts.blade.php resources/views/dashboard/partials/progress-styles.blade.php tests/Feature/DashboardProgressTest.php routes/modules/motion-test.php resources/views/labs/motion-test.blade.php public/images/motion-test tests/Feature/MotionTestPageTest.php
```

To undo the complete Part 3 removal (including the view links, loop edit, QA script entries, and route baseline), revert the removal commit `git revert 29a55af`, and restore the previous route baseline with `git show 90bcaeb^:docs/refactor/baseline/routes.txt` if needed. Note `tests/Feature/MotionShellTest.php` and `scripts/qa/_diag.mjs` were added after tag `pre-cleanup`, so their pre-removal versions live at `29a55af^` rather than `pre-cleanup`.

## Verification evidence

| Check | Result |
|---|---|
| Step 1 targeted tests | 7 tests / 7 passed / 100 assertions / exit 0 |
| Step 3 `php artisan view:cache` | Succeeded (`INFO Blade templates cached successfully.`), then `view:clear` succeeded |
| Step 3 tests before deletion | 276 tests / 272 passed / 1882 assertions / 3 failures / 1 skipped / exit 1; the 2 non-baseline failures were `DashboardProgressTest::test_dashboard_links_to_the_progress_page` and `MotionTestPageTest::test_motion_test_page_is_auth_only_and_scoped_to_its_own_route`, both in files deleted in Step 4; third was baseline `LeaveTest` |
| Step 4 final grep | 0 hits |
| Step 4 tests after removal | 269 tests / 267 passed / 1798 assertions / 1 failure / 1 skipped / exit 1 / 101,404 ms; only failure `LeaveTest` baseline |
| Step 5 snapshot diff | Exactly 2 removed lines (`dashboard/progress`, `motion-test`), 0 added; updated baseline has 81 lines |
| Step 5 tests | 269 / 267 / 1798 / 1 failure / 1 skipped / 99,867 ms |
| Step 6 tests | 269 / 267 / 1798 / 1 failure / 1 skipped / 98,917 ms |
| Step 7 tests | 269 / 267 / 1798 / 1 failure / 1 skipped / 96,546 ms; only failure `LeaveTest` baseline at `tests/Feature/LeaveTest.php:506` |
| Step 7 route snapshot vs baseline | Identical (81 routes) |
| Step 7 final `view:cache` / `view:clear` | Both succeeded |
| Step 7 `vendor/bin/pint --test` | Exit 1 on the same pre-existing 1 file: `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`); no new Pint finding |
| Existing dashboard test | `tests/Feature/DashboardAndAuditTest.php`: 5 tests / 5 passed / 20 assertions / exit 0; `/dashboard` still renders |
| `git diff --shortstat pre-cleanup..HEAD -- app resources routes tests public` | `49 files changed, 2997 insertions(+), 4241 deletions(-)` (contains Part 1's merged payroll work as well as Part 3) |
| Part 3-only shortstat `fa2bb56..HEAD -- app resources routes tests public` | `25 files changed, 1 insertion(+), 4186 deletions(-)` — the single insertion is the approved `MotionShellTest.php` loop-line replacement; no unrelated insertions |
| Removal commit shortstat | `27 files changed, 3 insertions(+), 4188 deletions(-)` |

The skipped test remains the existing `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` (`markTestSkipped`, deferred to W2-PAY-05); no new skips.

## Deviations

1. **Branch:** worked directly on `main` per the owner's earlier instruction, not on `cleanup`; no `cleanup` branch exists, nothing was pushed.
2. **Steps 3 and 4 combined:** view edits and deletions landed in one commit `29a55af` (`refactor(part3): remove progress dashboard and motion lab`). Editing the views while keeping the tests made two tests for the deleted routes fail temporarily until Step 4 deleted those tests; `view:cache` was verified immediately after Step 3 edits, before deletion.
3. **Out-of-list edits approved by owner:** Step 2 found 3 hits outside the DELETE/EDIT lists (`MotionShellTest.php:38`, `_diag.mjs:44`, `verify-motion-frames.mjs:44`). After reporting and asking, the owner selected "Update all three, then continue"; all three were updated as described above and are documented here.
4. **Assertion count differs by 3:** expected Checkpoint D = 269 tests / 1801 assertions (B − N / B − M), measured = 269 tests / 1798 assertions. `MotionShellTest` runs 3 assertions per URL (`assertOk`, `assertStringContainsString`, `assertMatchesRegularExpression`), so removing the deleted `dashboard.progress` URL from its loop removes 3 assertions; the test itself, its method, and its dashboard assertions remain intact. Row D and the Checkpoint D note in `docs/refactor/BASELINE.md` record 1798.
5. **`rg` scan form:** the scan used ripgrep with `--glob` filters (equivalent to the prompt's grep command); CSS/public assets were excluded as instructed. The exact Step 2 regex returned 0 hits after cleanup.

## Observed, not changed

- `scripts/qa/_diag.mjs` and `scripts/qa/verify-motion-frames.mjs` still contain literal `'/dashboard/progress'` entries in `SNAPSHOT_PAGES` and `NAV_PAIRS` (slash form, not matched by the Step 2 dot pattern). Running them now would target a removed route; only `'/motion-test'` was removed as approved.
- `tests/Feature/MotionShellTest.php` method name remains `test_dashboard_and_progress_heroes_opt_into_the_glow_field` even though the progress URL was removed from its loop.
- `docs/decisions/ADR-027-silk-hover-bubbles-line-glow.md` still describes the removed progress board and `.pp-bar__fill`; ADR bodies were left untouched in this part.
- `public/css/app.css` intentionally retains now-unused `.pp-bar .pp-bar__fill` (listed above); Part 4 requires a byte-identical split.
- `public/js/motion.js` remains as the production motion layer (explicitly KEEP).
- `CHANGELOG.md` was not read or modified per the Part 3 read budget/append-only rule.
- `docs/archive/**` references remain in archive only and were not read; part of the archived history is retained by the `pre-cleanup` tag.

## Open issues

- Pre-existing known failure: `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` (`tests/Feature/LeaveTest.php:506`) remains red; unchanged by Part 3.
- Pre-existing skipped test: `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` (W2-PAY-05) remains skipped.
- Pre-existing Pint failure on `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`) remains; recorded only.
- QA motion scripts still reference the removed `/dashboard/progress` route (see Observed, not changed); decide in a later part whether to delete or update those scripts.
- `MotionShellTest` method name and ADR-027's progress-board references are stale; not part of Part 3 scope.
- `public/css/app.css` still contains the unused `.pp-bar .pp-bar__fill` selector, deferred to Part 4's CSS split.
- No `resources/css/` or `php artisan assets:css` command exists yet; planned later cleanup parts.
