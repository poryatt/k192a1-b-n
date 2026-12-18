# Part 0 — Changelog (Baseline & Safety Net)

Prompt: `PART_0_BASELINE.md`. Date run: 2026-12-18. Result: baseline frozen; no application code changed by Part 0.

## Outcome

- Restore point: tag `pre-cleanup` → `6ba36c56baf80d7ad2de8ed3fdd17ed9cc2b162c` (identical to `main` as found).
- Working location: **`main`** (owner's instruction: work goes on `main`, not on branches). Temporary branches `cleanup` and `wip/pre-cleanup-motion` were removed after moving the commits.
- `main` history: `6ba36c5` (main as found) → `6e77ee4` (owner's WIP, committed on request) → Part 0 commit (`refactor(part0): record baseline and route snapshot`).
- Checkpoint A (measured on `6ba36c5`): Tests 219 · Assertions 1592 · Failures 1 · Routes 83 · Pint pass.
- After the WIP commit was placed on `main`, full `php artisan test` on `main` HEAD: 222 tests · 1615 assertions · 1 failure (same failure; `MotionShellTest` adds 3 tests / 23 assertions).
- Known baseline failure (not fixed): `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` — `tests/Feature/LeaveTest.php:506`, `assertSee` failed: response does not contain «ثبت درخواست مرخصی».

## Files added / changed / removed by Part 0

Added (only these 4; no existing file changed or removed by Part 0):

| File | Why |
|---|---|
| `scripts/refactor/route-snapshot.php` | Route snapshot script, exact content required by Part 0 Step 7; reusable in later parts. |
| `docs/refactor/baseline/routes.txt` | Route snapshot of `main` @ `6ba36c5`: 83 routes, UTF-8 without BOM, sorted. |
| `docs/refactor/BASELINE.md` | Living baseline file with Environment, Checkpoints (row A), Known baseline failures, Size snapshot. |
| `docs/refactor/PART_0_CHANGELOG.md` | This changelog. |

The preceding commit `6e77ee4` is the owner's own WIP, not Part 0 code (6 files: `public/css/app.css`, `scripts/qa/verify-motion-frames.mjs`, `tests/Feature/MotionShellTest.php`, `scripts/qa/_diag.mjs`, `scripts/qa/_diagbody.js`, `scripts/qa/_findmax.cjs`).

Not touched by Part 0: `app/`, `resources/`, `routes/`, `tests/`, `database/`, `public/`, `.env`, `vendor/`, `composer.lock`, `docs/validation/**`, existing migrations. No dependency added.

## Deviations (and authorizations)

1. **Dirty tree at Step 1 → owner authorized committing it, then moved it to `main`.**
   `git status --porcelain` on `main` showed 6 entries, so I stopped before any other action. On the owner's instruction ("I want you to commit it for me") I committed the WIP as `6e77ee4` (`chore(wip): motion glow CSS tuning, MotionShell test, QA motion diagnostics`) on a temporary branch `wip/pre-cleanup-motion` so `main` stayed untouched per the prompt. The owner then instructed "make it main not on branche", which overrides the prompt's "never touch `main`" rule:
   - `main` was fast-forwarded to `6e77ee4`, then the Part 0 commit was cherry-picked on top (linear `main`: `6ba36c5` → `6e77ee4` → Part 0 commit).
   - Temporary branches `wip/pre-cleanup-motion` and `cleanup` were deleted (`-d` / `-D`); tag `pre-cleanup` remains at `6ba36c5`.
   - Because the WIP now precedes Part 0 on `main`, `git diff pre-cleanup..main` includes the 6 WIP files; the 4 Part 0 files alone are `git diff 6e77ee4..main`.
   - Checkpoint A remains the measurement of `main` as found (`6ba36c5`, without WIP); the post-WIP measurement on `main` HEAD is recorded in `BASELINE.md`.
   - No stash/reset was used; nothing was discarded.
2. **PHP binary.** Default `php` on PATH is PHP 8.0.30 (`C:\xampp\php\php.exe`), which fails `vendor/composer/platform_check.php` (requires PHP >= 8.4.1). Found PHP 8.4.29 at `C:\tools\php84\php.exe` (with pdo_sqlite, sqlite3, mbstring, intl, dom, xml, xmlwriter, zip, gd, fileinfo, openssl, curl). All PHP commands below were run with that absolute path. Nothing in `.env` or system config was changed.
3. `git pull --ff-only` reported "Already up to date"; local `main` is 7 commits ahead of `origin/main` (before the WIP/Part 0 commits). Nothing was pushed.

## Commands run (key output)

### Step 1 — clean tree (failed → asked owner → resolved)

- `git status --porcelain` → not empty:
  ```
   M public/css/app.css
   M scripts/qa/verify-motion-frames.mjs
  ?? scripts/qa/_diag.mjs
  ?? scripts/qa/_diagbody.js
  ?? scripts/qa/_findmax.cjs
  ?? tests/Feature/MotionShellTest.php
  ```
- `git diff --stat` → `2 files changed, 76 insertions(+), 49 deletions(-)`.
- `git tag --list` → empty. `git log --oneline -1` → `6ba36c5 refactor(css): consolidate motion tokens and remove duplicate keyframes [ADR-029]`.
- `git checkout -b wip/pre-cleanup-motion` → `Switched to a new branch 'wip/pre-cleanup-motion'`.
- `git add -A && git commit -m "chore(wip): ..."` → `[wip/pre-cleanup-motion 6e77ee4] 6 files changed, 2991 insertions(+), 49 deletions(-)`.
- `git checkout main` → `Switched to branch 'main'`; `git status --porcelain` → empty.

### Step 2 — sync

- `git fetch --all --prune; git checkout main; git pull --ff-only` → `Already on 'main'`, `Already up to date.`, `Your branch is ahead of 'origin/main' by 7 commits.` HEAD = `6ba36c5`.

### Step 3 — restore point + branch

- `git tag pre-cleanup` → `git rev-parse pre-cleanup` = `6ba36c56baf80d7ad2de8ed3fdd17ed9cc2b162c`.
- `git checkout -b cleanup` → `Switched to a new branch 'cleanup'` (later removed); `git status --porcelain` → empty.

### Step 4 — environment

- `Test-Path vendor/autoload.php` → `True`; `Test-Path .env` → `True` → no `composer install`, no `.env` copy, no `key:generate` needed. Nothing changed.
- `php -v` (default PATH) → `PHP 8.0.30 (cli)`; `php artisan --version` → `RuntimeException: Composer detected issues in your platform: ... require a PHP version ">= 8.4.1". You are running 8.0.30.` (exit 1).
- Searched installs: `C:\xampp\php\php.exe` (8.0.30), `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64`, `C:\tools\php84\php.exe`.
- `& 'C:\tools\php84\php.exe' -v` → `PHP 8.4.29 (cli) ... NTS Visual C++ 2022 x64`; extensions checked: `pdo_sqlite=yes sqlite3=yes mbstring=yes intl=yes dom=yes xml=yes xmlwriter=yes zip=yes gd=yes fileinfo=yes openssl=yes curl=yes`.
- `& 'C:\tools\php84\php.exe' artisan --version` → `Laravel Framework 13.46.0`.

### Step 5 — test baseline

- `& 'C:\tools\php84\php.exe' artisan test` (on `6ba36c5`) → exit 1; `tests: 219, passed: 218, assertions: 1592, failures: 1, duration_ms: 218111`.
- Failing test: `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` (`tests/Feature/LeaveTest.php:506`) — failed asserting that response contains «ثبت درخواست مرخصی». Recorded as known baseline failure; not fixed.

### Step 6 — style baseline

- `& 'C:\tools\php84\php.exe' vendor/bin/pint --test` → exit 0, `{"tool":"pint","result":"passed"}` (0 files would change). No fixes applied.

### Step 7 — route snapshot

- Created `scripts/refactor/route-snapshot.php` (exact content from prompt) and `docs/refactor/baseline/`.
- `& 'C:\tools\php84\php.exe' scripts/refactor/route-snapshot.php docs/refactor/baseline/routes.txt` → exit 0, `Wrote 83 routes to docs/refactor/baseline/routes.txt`.
- Verified: 83 lines, UTF-8 without BOM (first bytes `68,69,76,69`), contains `GET login | login | web,guest`, `POST employees | employees.store | web,auth,active`, `GET attendance/periods/{period} | attendance.periods.show | web,auth,active`. Re-running the script later produced an identical file (`ROUTE_SNAPSHOT_REPRODUCIBLE=yes`).

### Step 8 — size snapshot

- PowerShell measurement over `app/`, `resources/views`, `public/css/app.css`, repo-wide `*.md/*.txt/*.html`, and git branches:
  - `app/` PHP: 125 files, 11,156 lines
  - `resources/views` Blade: 52 files (`*.blade.php`), 10,304 lines (63 files total; 11 non-blade are `partials/audit-map/*.php`)
  - `public/css/app.css`: 6,839 lines
  - `*.md`, `*.txt`, `*.html` outside `vendor/` (also excluding `.git/`; `node_modules/` absent): 268 files, 3,029,246 bytes
  - branches: 17 local, 15 remote (at that moment)
- `.git` contains no md/txt/html files (checked: 0), so the doc count is unaffected by excluding it.

### Step 9–10 — baseline doc + commit

- Wrote `docs/refactor/BASELINE.md` with Environment, Checkpoints (row A), Known baseline failures, Size snapshot (Part 0).
- Wrote `docs/refactor/PART_0_CHANGELOG.md` (this file).
- `git status --porcelain` before commit → the 4 added files above.
- `git add docs/refactor scripts/refactor && git commit -m "refactor(part0): record baseline and route snapshot"` → commit `2273d8c` on `cleanup` (4 files, 258 insertions).

### Owner follow-up — moved everything onto `main`

- Owner: "make it main not on branche".
- `git checkout wip/pre-cleanup-motion` → `& 'C:\tools\php84\php.exe' artisan test --filter=MotionShellTest` → `passed, tests: 3, assertions: 23`.
- `git checkout main` → `git merge --ff-only wip/pre-cleanup-motion` → `Updating 6ba36c5..6e77ee4`, `Fast-forward`, 6 files changed, 2991 insertions(+), 49 deletions(-).
- `git cherry-pick 2273d8c` → `[main 8457921] refactor(part0): record baseline and route snapshot`, 4 files changed, 258 insertions(+).
- `& 'C:\tools\php84\php.exe' artisan test` (on new `main`) → exit 1; `tests: 222, passed: 221, assertions: 1615, failures: 1` — same `LeaveTest` failure, no new failures.
- Updated `docs/refactor/BASELINE.md` and this changelog to describe `main` (no branches, WIP preceding Part 0, post-WIP test numbers); `git commit --amend --no-edit` on the Part 0 commit.
- `git branch -d wip/pre-cleanup-motion` (was merged) and `git branch -D cleanup` (superseded by cherry-pick) → both removed; `git status --porcelain` clean; `git branch --show-current` → `main`.
- Final verification: `git diff --stat 6e77ee4..main` → only the 4 Part 0 files; `git diff --stat pre-cleanup..main` → WIP (`6e77ee4`) + 4 Part 0 files; `git log --oneline --decorate -3` → `main` → Part 0 commit → `6e77ee4` → `6ba36c5` (`tag: pre-cleanup`).

## Open issues / notes for later parts

- Known baseline failure `LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` stays red until a later part explicitly addresses it; do not weaken the test.
- `php` on PATH (8.0.30) is unusable for this repo; use `C:\tools\php84\php.exe` or ask the owner to fix PATH (`C:\tools\php84` before `C:\xampp\php`). Environment gap, not a repo change.
- `main` now also contains the owner's WIP commit `6e77ee4`, including three throwaway diagnostics (`scripts/qa/_diag.mjs`, `_diagbody.js`, `_findmax.cjs`); the owner may want them removed in a later part.
- Local `main` is ahead of `origin/main`; the tag and commits exist locally only (nothing pushed).
- Full test run takes ≈2–4 minutes.

## Acceptance checklist

- [x] Tag `pre-cleanup` exists (= `6ba36c5`); all work is on `main` (temporary branches removed) per owner instruction.
- [x] `docs/refactor/baseline/routes.txt` has 83 lines (≥ 80) and contains `GET login`, `POST employees`, `GET attendance/periods/{period}`.
- [x] `BASELINE.md` has real numbers from the commands run.
- [x] Part 0 changes are only the 4 files listed in §2: `git diff --stat 6e77ee4..main` shows exactly those 4 (pre-WIP commit); `pre-cleanup..main` additionally contains the owner's WIP commit `6e77ee4` because the owner asked for everything on `main`.
- [x] `php artisan test` result equals Checkpoint A row on `6ba36c5` (219 / 1592 / 1); on `main` with the WIP it is 222 / 1615 / 1 (recorded in `BASELINE.md`).
