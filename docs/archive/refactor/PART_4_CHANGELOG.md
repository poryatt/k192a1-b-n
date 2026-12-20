# Part 4 — Frontend Structure Cleanup Changelog

Date: 2026-12-18
Branch: `main` (owner override; no `cleanup` branch created)
Base: `da9d8f7` (Part 3 changelog)

Scope: split the CSS source behind a deterministic build command, extract duplicated layout boot/script logic, move `@php` shell data into a view composer, and move the audit label map out of `resources/views`. No database changes, no added libraries, no Node/Vite/Sass/bundler, no changes to `public/js/motion.js`, `.env`, `vendor/`, `storage/`, existing migrations, `composer.lock`, `docs/validation/**`, `public/vendor/**`, or `public/fonts/**`.

## Step commits

| Step | Commit | Message |
|---|---|---|
| 1 | `8dc5950` | `refactor(part4): css build command` |
| 2 | `f6d97b4` | `refactor(part4): split css sources` |
| 3 | `fa09d40` | `refactor(part4): boot partial` |
| 4 | `edfa7f3` | `refactor(part4): extract inline scripts` |
| 5 | `4d3dc36` | `refactor(part4): shell view composer` |
| 6 | `be03c56` | `refactor(part4): move audit map support` |
| 7 | docs/checkpoint commit containing this file | `refactor(part4): docs and checkpoint` |

## Per-file moves and additions (old → new)

### New files

- `app/Console/Commands/BuildCss.php` — `php artisan assets:css {--check}` command (Step 1).
- `tests/Feature/CssBuildTest.php` — asserts `assets:css --check` succeeds (Step 2).
- `resources/views/partials/head-boot.blade.php` — pre-paint boot scripts + `x-cloak` style, parameterized by `$shell` (Step 3).
- `public/js/ui-common.js` — shared UI behavior (Step 4).
- `public/js/app-shell.js` — app-layout-only behavior (Step 4).
- `app/View/Composers/ShellComposer.php` — shell layout data formerly in the app layout `@php` block (Step 5).
- `app/Support/Audit/AuditMap.php` — replaces `resources/views/partials/audit-map.php` (Step 6).

### Moved files (100% renames, contents unchanged)

- `resources/views/partials/audit-map/attendance.php` → `app/Support/Audit/Map/attendance.php`
- `resources/views/partials/audit-map/auth.php` → `app/Support/Audit/Map/auth.php`
- `resources/views/partials/audit-map/base.php` → `app/Support/Audit/Map/base.php`
- `resources/views/partials/audit-map/contracts.php` → `app/Support/Audit/Map/contracts.php`
- `resources/views/partials/audit-map/leave.php` → `app/Support/Audit/Map/leave.php`
- `resources/views/partials/audit-map/organization.php` → `app/Support/Audit/Map/organization.php`
- `resources/views/partials/audit-map/people.php` → `app/Support/Audit/Map/people.php`
- `resources/views/partials/audit-map/rules.php` → `app/Support/Audit/Map/rules.php`
- `resources/views/partials/audit-map/time.php` → `app/Support/Audit/Map/time.php`
- `resources/views/partials/audit-map/users.php` → `app/Support/Audit/Map/users.php`

### Deleted

- `resources/views/partials/audit-map.php` (old loader; replaced by `App\Support\Audit\AuditMap::all()`).
- Empty `resources/views/partials/audit-map/` directory left by the move (removed locally; git tracks no empty directories).

### Modified

- `resources/views/layouts/app.blade.php` — boot partial include, inline scripts extracted, `@php` shell data removed.
- `resources/views/layouts/auth.blade.php` — boot partial include, inline scripts extracted.
- `resources/views/layouts/guest.blade.php` — boot partial include, inline scripts extracted.
- `app/Providers/AppServiceProvider.php` — registers `View::composer('layouts.app', ShellComposer::class)`.
- `resources/views/dashboard.blade.php` — audit map loaded via `\App\Support\Audit\AuditMap::all()`.
- `resources/views/audit/index.blade.php` — audit map loaded via `\App\Support\Audit\AuditMap::all()`.
- `tests/Feature/ExtensionPointsTest.php` — audit map path/class assertions retargeted (see below).
- `AGENTS.md`, `docs/STATE.md`, `docs/refactor/BASELINE.md` — structure, CSS rule, Checkpoint E.

## Step 1 — `BuildCss` command (`8dc5950`)

- Created `app/Console/Commands/BuildCss.php` exactly as specified in the prompt: signature `assets:css {--check : Fail if public/css/app.css is not up to date}`, glob `resource_path('css/*.css')`, `sort(..., SORT_STRING)`, concatenate, compare against / write `public_path('css/app.css')`, messages as given.
- Verified registration: `php artisan list --raw` includes `assets:css` with description `Concatenate resources/css/*.css (filename order) into public/css/app.css`.
- Full suite after step: **269 tests / 1,798 assertions / 1 failure / 1 skipped** (identical to Checkpoint D; same pre-existing `LeaveTest` failure).

## Step 2 — CSS split (`f6d97b4`)

The actual `public/css/app.css` is **6,839 lines / 161,670 bytes**, not the 6,536 lines described in the prompt. The split used the actual banner boundaries (`/* ---...` comment blocks) so the 10 files are byte-exact slices; no CSS rule was edited, reordered, reformatted, or deduplicated.

| Source file | `app.css` line range | Lines | Bytes |
|---|---|---:|---:|
| `resources/css/010-tokens-base.css` | 1–335 | 335 | 7,063 |
| `resources/css/020-shell-buttons-page-alerts.css` | 336–1162 | 827 | 16,663 |
| `resources/css/030-screens.css` | 1163–2527 | 1,365 | 26,859 |
| `resources/css/040-responsive-refinements.css` | 2528–3072 | 545 | 9,964 |
| `resources/css/050-v3-shared-components.css` | 3073–3894 | 822 | 16,458 |
| `resources/css/060-v4-floaty.css` | 3895–4701 | 807 | 21,446 |
| `resources/css/070-v5-v7-snappy-motion.css` | 4702–5206 | 505 | 19,256 |
| `resources/css/080-sidebar-rail.css` | 5207–5513 | 307 | 9,066 |
| `resources/css/090-dashboard-fill-silk-header.css` | 5514–6257 | 744 | 19,264 |
| `resources/css/100-v8-motion-system.css` | 6258–6839 | 582 | 15,631 |
| **Total** | **1–6839** | **6,839** | **161,670** |

Verification after split/rebuild:

- Original `public/css/app.css`: 161,670 bytes, 6,839 lines, SHA-256 `CEE18B932DA1589DA16B51BD06E3EAC47AAC189015D1FF1F3CDD1AB1759ADC9F`.
- `php artisan assets:css`: `Built 10 files into public/css/app.css`, exit 0.
- Rebuilt file SHA-256: `CEE18B932DA1589DA16B51BD06E3EAC47AAC189015D1FF1F3CDD1AB1759ADC9F` (identical).
- `php artisan assets:css --check`: `public/css/app.css is up to date.`, exit 0.
- `git diff --exit-code 8dc5950 -- public/css/app.css`: exit 0 (byte-identical to the pre-split working tree at Step 1 HEAD).
- `git diff --exit-code 6e77ee4 -- public/css/app.css`: exit 0 (also identical to the owner's WIP CSS commit before Part 0/Part 4).
- `git diff --exit-code pre-cleanup -- public/css/app.css`: exit 1, showing the pre-existing owner WIP CSS delta (`6e77ee4`, 48 insertions / 48 deletions) because tag `pre-cleanup` (`6ba36c5`) predates that WIP commit. Part 4 did not change CSS; see Deviations.
- `resources/css/` contains exactly 10 files; sizes sum to 161,670 bytes / 6,839 lines.

Added `tests/Feature/CssBuildTest.php` (1 test, 1 assertion):

```php
$this->artisan('assets:css', ['--check' => true])->assertSuccessful();
```

Full suite after step: **270 tests / 1,799 assertions / 1 failure / 1 skipped** (Checkpoint D + 1 test / +1 assertion; same pre-existing failure and skip).

## Step 3 — Boot partial (`fa09d40`)

Created `resources/views/partials/head-boot.blade.php` taking `$shell` (bool), containing in order:

1. `js-motion` one-liner script (verbatim).
2. Only if `$shell`: `sidebar-collapsed` one-liner script (verbatim) and `<style>[x-cloak]{display:none!important}</style>`.
3. `kabin-theme` pre-paint one-liner script (verbatim).

Replaced the corresponding inline lines in the layouts:

- `resources/views/layouts/app.blade.php` → `@include('partials.head-boot', ['shell' => true])`; removed the separate `<style>[x-cloak]…</style>` from this layout (now in the partial).
- `resources/views/layouts/auth.blade.php` → `@include('partials.head-boot', ['shell' => false])`.
- `resources/views/layouts/guest.blade.php` → `@include('partials.head-boot', ['shell' => false])`.

`RtlShellTest` assertions (local assets, Alpine tag, Vazirmatn preload) remain unchanged and pass. `php artisan view:cache` / `view:clear` succeeded. Full suite: 270 / 1,799 / 1 failure / 1 skipped.

## Step 4 — Extract inline scripts (`edfa7f3`)

The bottom `<script>` blocks of the three layouts were compared; shared blocks were token-identical after trimming indentation (verified normalized equality: app theme vs guest theme, app invalid vs auth invalid, app submit vs auth submit).

### Code mapping

| Destination | Code moved |
|---|---|
| `public/js/ui-common.js` | Shared `DOMContentLoaded` listener containing: theme toggle sync/click + `kabin-theme` localStorage (from app/guest); invalid-field focus/scroll (`[aria-invalid="true"]`) and `[data-busy-label]` submit busy state/spinner (from app/auth). |
| `public/js/app-shell.js` | Top-level `window.inlineEditor = function (add, edit) { ... };` (app only, intentionally outside `DOMContentLoaded`); plus app-only `DOMContentLoaded` listener with sidebar toggle (`#sidebarToggle` sync/click + `kabin-sidebar-collapsed` localStorage) and clock (`[data-clock]` tick + 30s interval). |

Source line references in the app layout before Step 4: `window.inlineEditor` original lines 417–458, sidebar toggle 461–480, theme toggle 482–507, clock 509–516, invalid focus 518–524, submit handler 526–535. Auth layout: invalid 77–83, submit 85–94. Guest layout: theme toggle 67–92.

### Layout loading changes

- App layout bottom, in order: `js/ui-common.js` (`?v={{ filemtime(public_path('js/ui-common.js')) }}`, `defer`), `js/app-shell.js` (`?v={{ filemtime(public_path('js/app-shell.js')) }}`, `defer`), `vendor/alpinejs/alpine.min.js` (`?v=3.17.6`, `defer`), `js/motion.js` (`?v={{ filemtime(public_path('js/motion.js')) }}`, `defer`), then `@stack('scripts')`. `app-shell.js` comes before `alpine.min.js`, so `window.inlineEditor` is defined before Alpine initializes; both new scripts register their `DOMContentLoaded` listeners before Alpine/motion deferred scripts execute.
- Auth/guest layouts bottom, in order: `js/ui-common.js` (deferred, same cache-busting pattern), `alpine.min.js`, `motion.js`, then `@stack('scripts')`.
- The large bottom inline `<script>` blocks were deleted from all three layouts.
- The top-of-head ADR-029 `pagereveal` gate in `layouts/app.blade.php` was **not** moved to an external file because it is a pre-paint/head timing script, not one of the bottom `DOMContentLoaded` blocks. To meet the acceptance rule "no layout contains an inline `<script>` longer than 3 lines", it was compacted from 15 lines to a 3-line inline block (`<script>`, code line, `</script>`), moving its explanatory comment to a preceding Blade comment. Its tokens/behavior and all `MotionShellTest` substrings (`window.addEventListener("pagereveal"`, `if (e.viewTransition)`, `document.documentElement.classList.add("vt-active")`) are preserved; no test assertions were retargeted for this.

Layout inline-script verification: app layout has 1 inline block (3 lines max); auth/guest have 0 inline blocks. `node --check` passed for both new JS files (exit 0). Full suite: 270 / 1,799 / 1 failure / 1 skipped.

## Step 5 — Shell data out of Blade (`4d3dc36`)

Created `App\View\Composers\ShellComposer` with `compose(View $view): void`, computing the exact same variables and logic that lived in the app layout `@php` block:

- `$shellUser = auth()->user();`
- `$shellCompany = $shellUser?->company;`
- `$shellRole = User::ROLE_LABELS[$shellUser?->getRoleNames()->first()] ?? 'کاربر';`
- `$initial = $shellUser ? mb_substr($shellUser->name, 0, 1) : 'ک';`
- `$shellNotifications` (latest 6 `AuditLog::where('company_id', ...)` rows or empty collection)
- `$shellTodayCount` (`AuditLog::where('company_id', ...)->where('created_at', '>=', now()->startOfDay())->count()` or 0)
- `$shellAuditMap` (in this step still `require resource_path('views/partials/audit-map.php')`, replaced in Step 6)

Registered in `AppServiceProvider::boot()`:

```php
View::composer('layouts.app', ShellComposer::class);
```

Deleted the entire `@php … @endphp` block from `resources/views/layouts/app.blade.php`. Verified no `@php`/`@endphp` in the app layout and no `AuditLog::` or `::where(` in `resources/views`. Pint passed on touched files. Full suite: 270 / 1,799 / 1 failure / 1 skipped.

## Step 6 — Audit map support (`be03c56`)

- Moved 10 domain map PHP files via `git mv` from `resources/views/partials/audit-map/*.php` to `app/Support/Audit/Map/*.php` (all 100% renames, contents unchanged).
- Deleted `resources/views/partials/audit-map.php`.
- Created `App\Support\Audit\AuditMap` with `public static function all(): array`:
  - static per-process/request memoization (`static $map`);
  - sections `['actions', 'entities', 'fields', 'sensitive']` initialized with `array_fill_keys(..., [])`;
  - globs `__DIR__.'/Map/*.php'`, explicitly `sort($files, SORT_STRING)`, merges each section with `array_replace` when present and an array (same semantics as the old loader; old `glob` was alphabetical).
- Replaced the three `require resource_path('views/partials/audit-map.php')` usages:
  - `app/View/Composers/ShellComposer.php` → `AuditMap::all()` (imported `App\Support\Audit\AuditMap`).
  - `resources/views/dashboard.blade.php` line 7 → `\App\Support\Audit\AuditMap::all()`.
  - `resources/views/audit/index.blade.php` line 7 → `\App\Support\Audit\AuditMap::all()`.

### Retargeted test assertions (before/after)

`tests/Feature/ExtensionPointsTest.php`:

| Before | After |
|---|---|
| `$this->assertDirectoryExists(resource_path('views/partials/audit-map'));` | `$this->assertDirectoryExists(app_path('Support/Audit/Map'));` |
| `$map = require resource_path('views/partials/audit-map.php');` (in both audit-map tests) | `$map = AuditMap::all();` with `use App\Support\Audit\AuditMap;` added |

All substantive assertions were retained unchanged and with equal strength: four section keys in order (`actions`, `entities`, `fields`, `sensitive`), `auth.login` = `ورود به حساب`, `attendance.day_corrected` = `اصلاح روز کارکرد`, the exact sensitive field list, and absence of invented unknown keys (`audit.unknown_key`, `UnknownEntity`, `unknown_field`). Assertion/test counts before and after: 270 tests / 1,799 assertions (no change).

Guards verified: `rg -n "audit-map" app resources tests` returned 0 hits; `rg -n "::where\(|AuditLog::" resources/views` returned 0 hits; `resource_path` has no remaining views/composer usages. Pint passed on touched files. Full suite: 270 / 1,799 / 1 failure / 1 skipped.

## Step 7 — Docs and checkpoint

- `AGENTS.md`: added `php artisan assets:css`/`--check` to Commands; Structure map now lists `resources/css/` source parts, `public/js/{ui-common,app-shell,motion}.js`, `partials/head-boot.blade.php`, `app/Support/Audit/AuditMap` + `Audit/Map/*.php`, `app/View/Composers/ShellComposer.php`, and `app/Console/Commands/BuildCss.php`, with the rule: edit `resources/css/*`, never `public/css/app.css` by hand.
- `docs/STATE.md`: added a Conventions section with the same CSS source/build rule (STATE had no existing Conventions section; created one before Known open gaps).
- `docs/refactor/BASELINE.md`: appended row `| E | Part 4 (frontend structure) | be03c56 | 270 | 1799 | 1 | 81 | fail |` and the Checkpoint E narrative below.
- Wrote this `docs/refactor/PART_4_CHANGELOG.md`.

## Final verification results

| Check | Result |
|---|---|
| `php artisan assets:css --check` | `public/css/app.css is up to date.` — exit 0 |
| `php artisan assets:css` | `Built 10 files into public/css/app.css` — exit 0 |
| `resources/css/` count + total size | 10 files, 161,670 bytes (sums to original `public/css/app.css` size; original 161,670 bytes / 6,839 lines) |
| CSS SHA-256 before/after | `CEE18B932DA1589DA16B51BD06E3EAC47AAC189015D1FF1F3CDD1AB1759ADC9F` unchanged |
| `git diff --exit-code 8dc5950 -- public/css/app.css` | exit 0 |
| `git diff --exit-code 6e77ee4 -- public/css/app.css` | exit 0 |
| `git diff --exit-code pre-cleanup -- public/css/app.css` | exit 1 (pre-existing owner WIP delta; see Deviations) |
| `php artisan view:cache` then `view:clear` | both exit 0 (`Blade templates cached successfully.` / `Compiled views cleared successfully.`) |
| Layout inline scripts | app: 1 block, max 3 lines (`pagereveal`); auth: 0; guest: 0 |
| `@php` in `resources/views/layouts/app.blade.php` | 0 hits |
| `rg -n "::where\(\|AuditLog::" resources/views` | 0 hits |
| `rg -n "audit-map" app resources tests` | 0 hits |
| Route snapshot | `Wrote 81 routes`; diff vs `docs/refactor/baseline/routes.txt`: 0 lines (both 81 lines) |
| `vendor/bin/pint --test` on touched PHP files | pass (`{"tool":"pint","result":"passed"}`), exit 0 |
| `vendor/bin/pint --test` whole repo | exit 1 only on pre-existing `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`); no new finding |
| `node --check public/js/ui-common.js` / `app-shell.js` | both exit 0 |
| `php artisan test` final | **270 tests / 268 passed / 1 failure / 1 skipped / 1,799 assertions** (~93–99s) |
| Known failure | `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` (`tests/Feature/LeaveTest.php:506`) — pre-existing baseline failure, not introduced by Part 4 |
| Known skip | `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` (W2-PAY-05) — pre-existing |
| Manual browser smoke | **not performed** — no interactive browser/browser automation was available in this environment; not claimed as passed |

## Deviations

1. **Branch:** All Part 4 work was committed directly on `main` per the owner's earlier instruction, not on a `cleanup` branch. Nothing was pushed and no remote branches were touched (same deviation as Parts 1–3).
2. **CSS line numbers:** The prompt's ranges (ending at 6,229/`end` for a 6,536-line file) did not match the actual 6,839-line `public/css/app.css`. The split used the actual banner boundaries listed above; byte-identity was then proven by SHA-256 and `assets:css --check`.
3. **`pre-cleanup` CSS diff:** The checklist asks for `git diff --exit-code pre-cleanup -- public/css/app.css` to exit 0. Tag `pre-cleanup` is `6ba36c5`; owner WIP commit `6e77ee4` (already recorded in `BASELINE.md` history) changed 48 lines of `public/css/app.css` before Part 0. Part 4 intentionally did not revert that WIP CSS. Verification instead proved byte-identity against the pre-split Step 1 commit `8dc5950` and owner WIP commit `6e77ee4` (both exit 0), plus unchanged SHA-256. The literal `pre-cleanup` diff remains non-zero solely for that pre-existing WIP delta.
4. **Acceptance failure count:** Acceptance says "Checkpoint D + 1 test, 0 failures". Actual is Checkpoint D + 1 test (`CssBuildTest`) = 270 tests / 1,799 assertions with the pre-existing 1 `LeaveTest` baseline failure (and 1 skipped `PayrollSchemaTest`). Fixing `LeaveTest` is outside Part 4's behavior-neutral frontend scope and was not attempted; tests were not weakened or skipped.
5. **Head `pagereveal` script:** Kept inline in `layouts/app.blade.php` (compacted to 3 lines) rather than moved to deferred `app-shell.js`, to preserve its head/pre-paint `pagereveal` timing. `MotionShellTest` assertions were left untouched and still pass.
6. **`CHANGELOG.md`:** Not read or edited. Part 4's read-budget rule lists `CHANGELOG.md` as never-read and its closing instruction enumerates the Part 4 docs; Parts 0–3 likewise made no commits to the root `CHANGELOG.md`.

## Observed, not changed

- CSS pass stacking/overrides from v3 through v8 and duplicate selectors were left byte-identical; deduplication is explicitly deferred in §7 of the prompt and needs visual regression tooling.
- The unused `.pp-bar` rules (including `.pp-bar .pp-bar__fill` left by Part 3's removal of the progress page) remain in the CSS source because splitting had to remain byte-identical.
- `MotionShellTest` still has the pre-existing method name containing `progress` (`test_dashboard_and_progress_heroes_opt_into_the_glow_field`) even though the progress screen was removed in Part 3; not renamed here.
- Part 3 leftovers noted previously (QA scripts `scripts/qa/_diag.mjs` / `scripts/qa/verify-motion-frames.mjs` mentioning `/dashboard/progress`, ADR-027 mentions, and the full-repo `scripts/refactor/route-snapshot.php` Pint finding) were not touched by Part 4.
- `public/js/motion.js` was not modified (SHA/content untouched).
- No browser/DOM automation was run; visual appearance and interactive persistence were not manually smoke-tested.

## Open issues

- CSS deduplication across v3–v8 layers remains deferred pending screenshot/visual regression coverage.
- Known `LeaveTest` failure at `tests/Feature/LeaveTest.php:506` remains open and prevents a literal "0 failures" suite despite no Part 4 regression.
- Manual browser smoke (login styling, theme persistence, sidebar collapse persistence, inline editor on organization page) still needs a human/browser session.
- The `pre-cleanup` tag's CSS baseline discrepancy (owner WIP `6e77ee4` after the tag) remains; reconciling the tag or checklist baseline is outside Part 4.
- Whole-repo `vendor/bin/pint --test` still exits 1 on the pre-existing `scripts/refactor/route-snapshot.php` blank-line fixer.
