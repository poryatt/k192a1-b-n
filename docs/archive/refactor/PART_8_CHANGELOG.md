# Part 8 changelog — Feature-slice protocol (cleanup close)

Date: 2026-12-19. Branch: `cleanup` (new local branch created from `619f6f4`, Part 7's final commit). `main` was not touched and remains at `619f6f4`; nothing was pushed, and remote branches were untouched. Docs only: no application code, no database changes, no tests changed.

Commits on `cleanup`:

- `6316f9d refactor(part8): feature slice protocol`
- `ced4b89 refactor(part8): link agents to feature slice protocol`
- `79fda84 refactor(part8): checkpoint i`
- plus this changelog commit (`refactor(part8): part 8 changelog`), after which total commits in `pre-cleanup..cleanup` = **60** (59 before it; 58 at the Step 4 check before the checkpoint commit).

## Step 1 — `docs/process/FEATURE_SLICE.md`

Added `docs/process/FEATURE_SLICE.md` (new folder `docs/process/`). Content was copied verbatim from protocol §4 and verified byte-for-byte against prompt lines 49–82: **34 lines, 3,501 bytes, LF endings, single trailing newline**.

No path corrections were needed: every concrete path/class/command target in §4 exists (verified by agents + filesystem checks):

- `app/Services/{Identity,Organization,Payroll,People,Rules,Time}`
- `app/Http/Requests/` domains and `app/Http/Controllers/` domains
- `app/Policies`
- `app/Models/Concerns/BelongsToCompany.php`
- `app/Support/Jalali.php`
- `app/Support/Audit/Map/<domain>.php` (10 maps)
- `database/seeders/RolesAndPermissionsSeeder.php`
- `database/migrations` (27 files matching `YYYY_MM_DD_NNNNNN_*.php`)
- `database/factories`
- `routes/modules/` (8 files)
- `resources/views/` domain dirs
- `resources/css/` (10 parts, `010`–`100`)
- `public/js/` (3 files)
- `tests/Concerns/InteractsWithTenancy.php`
- `docs/STATE.md`, `docs/refactor/BASELINE.md`, `docs/refactor/baseline/routes.txt`
- `scripts/refactor/route-snapshot.php`, `scripts/refactor/route-verify.php`
- `vendor/bin/pint`
- `CHANGELOG.md`, `docs/decisions/`

Nothing else was missing.

## Step 2 — Verified document commands

Environment preamble: default PATH `php` is `C:\xampp\php\php.exe` PHP 8.0.30; `vendor/composer/platform_check.php:7` requires `PHP_VERSION_ID >= 80401`, so all commands were executed with `C:\tools\php84\php.exe` (PHP 8.4.29), matching `docs/refactor/BASELINE.md`.

Results:

1. `php artisan assets:css --check` → exit 0, output `public/css/app.css is up to date.`
2. `php scripts/refactor/route-snapshot.php C:\Users\porya\AppData\Local\Temp\opencode\part8-verify-routes.txt` → exit 0, wrote 81 routes; `git diff --no-index --stat` vs `docs/refactor/baseline/routes.txt` empty with exit 0; both 81 lines, SHA-256 `C5848259D714731A949FF477726BB1FEDCBB1D904156F058FE79168ADA9F5D62`.
3. `php scripts/refactor/route-verify.php` → exit 0, output `All route actions resolve.`
4. `vendor/bin/pint --test` → exit 1:

```json
{"tool":"pint","result":"fail","files":[{"path":"scripts\\refactor\\route-snapshot.php","fixers":["blank_line_after_opening_tag"]}]}
```

Only the pre-existing violation; Part 8 touched no PHP, so there is no new finding.

## Step 3 — `AGENTS.md` pointer

Edited `AGENTS.md`: replaced the `(added in Part 8)` bullet pointer with a `## Feature work` section containing the exact sentence:

> Every new feature or change of behavior follows `docs/process/FEATURE_SLICE.md`. One slice per session. Start by reading only the slice prompt + `docs/STATE.md`.

Final length **82 lines** (≤120), nothing else changed. No "Feature work" section existed before; this minimal edit satisfies Step 3 without adding content beyond the pointer.

## Step 4 — Closing checks

- Full `php artisan test` via PHP 8.4.29 → result failed = expected baseline: **271 tests, 269 passed, 1,903 assertions, 1 failed, 1 skipped**, duration **81,394 ms**.
  - Failure: `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` at `tests/Feature/LeaveTest.php:506` (pre-existing known baseline failure).
  - Skipped: `PayrollSchemaTest`.
  - Synthetic golden checksum: `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`.
  - Equal to Checkpoint H.
- Working tree clean at checkpoint commit `79fda84`.
- `git log --oneline pre-cleanup..cleanup | wc -l` (run via Git Bash because `wc` is not native PowerShell) = **58** before the checkpoint commit; **59** after `79fda84`; **60** after this changelog commit.
- Appended row `I` to `docs/refactor/BASELINE.md`:

```
| I  | Part 8 (cleanup complete) | 619f6f4 | 271 | 1903 | 1 | 81 | fail |
```

Plus a Checkpoint I narrative paragraph.

## Step 5 — Hand-over message

Review:
```
git log --oneline pre-cleanup..cleanup
git diff --stat pre-cleanup..cleanup
```
Owner-only adopt (after review; not run by agent):
```
git checkout main && git merge --no-ff cleanup
```
Remote lane branches are NOT deleted (owner-only, saved in `docs/refactor/PART_1_CHANGELOG.md`):
```
# one-shot (all 14 merged lanes)
git push origin --delete lane/W0-A-01 lane/W0-E-03 lane/W0-E-04 lane/W0-L0-01 \
  lane/W1-CONTRACTS-02 lane/W1-HOLIDAY-01 lane/W1-IMPORT-01 lane/W1-IMPORT-03 \
  lane/W1-LEAVE-01 lane/W1-PEOPLE-01 lane/W1-RULES-01 \
  lane/w2-pay-01 lane/w2-pay-04 lane/w2-pay-08

# or individually: git push origin --delete lane/<name>
```

Note: `--no-ff` creates a merge commit because `cleanup` is ahead of `main`; pushing after merge would publish all 63 prior local commits + Part 8 + the merge to `origin/main` (owner decision; not done).

## Deviations / observations

1. Protocol §2's file list omitted `BASELINE.md`, but Step 4/acceptance explicitly requires row I, so `BASELINE.md` was edited only for that append.
2. `php` and `vendor/bin/pint` were recorded with the 8.4 binary, because the default PATH PHP 8.0.30 is rejected by `vendor/composer/platform_check.php`.
3. No path changes were made to the protocol text.
4. Root `CHANGELOG.md` was not edited (not in the Part 8 file list; consistent with Parts 0–7 — do not read it).
5. Stale docs observed but NOT edited because outside the allowlist: `docs/ARCHITECTURE.md:71` and `:100` still say Part 8 adds `FEATURE_SLICE` / `docs/process` doesn't exist yet, and `docs/refactor/BASELINE.md:9` still says the current branch is `main` and `cleanup` was removed. Recorded for follow-up.

## Acceptance checklist

- [x] `docs/process/FEATURE_SLICE.md` exists; content is verbatim from protocol §4, and its paths + commands were verified.
- [x] `AGENTS.md` is 82 lines (≤120) and links to the protocol.
- [x] Tests = Checkpoint H (271 / 1,903 / 1 known baseline failure / 1 skipped).
- [x] Working tree clean after the checkpoint commit.
- [x] `docs/refactor/BASELINE.md` has row `I`.

Cleanup complete — Parts 0–8 done, final checkpoint I numbers 271 tests / 1903 assertions / 269 passed / 1 known baseline failure (LeaveTest.php:506) / 1 skipped / 81 routes.
