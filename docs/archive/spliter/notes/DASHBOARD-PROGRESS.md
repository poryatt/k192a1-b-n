# Dashboard progress page (non-production status)

**Request:** Persian RTL dashboard page explaining what is done, in progress, and not done, with richer layout, animations, and real JS interactions.

**Scope:** UI/status view only. No payroll logic, legal values, migrations, dependencies, or gate changes. G1–G6 remain open; the page is not production-readiness evidence.

## What changed

- `routes/modules/dashboard.php` — authenticated `GET /dashboard/progress` named `dashboard.progress`.
- `app/Http/Controllers/DashboardProgressController.php` — loads the curated overview plus the compact JSON board index for client-side filtering.
- `app/Support/PrototypeProgress.php` — combines phases/features/gates, decorates task/feature statuses and sub-items, and computes counts/indexes. Baseline `9051e6b`, updated `1405/09/24`; summary `8/60` done (`13%`), with `17` active (review/ready), `22` todo and `13` blocked; explicitly labeled not production readiness.
- `app/Support/PrototypeProgress/WaveZero.php` … `WaveFive.php` — per-wave task data (`what`, `why`, `subitems` with status, evidence) aligned to `spliter/STATUS.md` and `docs/handoff/CURRENT_STATE.md`. `W0-G-02` is `review` with failed restore-drill evidence (`audit_logs` 139 vs 129); W1 includes review tasks for uncommitted `W1-PEOPLE-01` and unmerged branches `W1-CONTRACTS-02` and `W1-IMPORT-03`; W2 PAY-01/04/08 remain in review on branches.
- `app/Support/PrototypeProgress/Features.php` — F01–F18 cards with explainable sub-items; F03 is `done` (prototype only), F11 and F17 are `review` with branch/failed-drill evidence, and F17 does not claim restore is verified.
- `app/Support/PrototypeProgress/Gates.php` — G1–G6 cards; all remain `open` or `blocked`, never `passed`.
- `resources/views/dashboard/progress.blade.php` — RTL page with:
  - non-production warning and gate caveats;
  - hero donut/count-up summary plus phase guide;
  - sticky toolbar with section navigation, search (normalizes Persian/Arabic digits and Arabic yeh/kaf), status filter chips, live visible counts, clear filters, expand/collapse details;
  - W0–W5 phase timeline (`<details>`) with task `<details>`; each task shows «این کار چیست؟» and «چرا مهم است؟» before the explained/grouped sub-item list, plus owner/dependency/evidence;
  - F01–F18 feature cards and G1–G6 gate cards, then reading notes.
- `resources/views/dashboard/partials/progress-styles.blade.php` — page-scoped RTL CSS on the «دقتِ آرام» tokens with responsive layouts and `prefers-reduced-motion` handling.
- `resources/views/dashboard/partials/progress-scripts.blade.php` — page-scoped `progressBoard` Alpine component (JSON payload index, filtering, search-based auto-reveal, smooth section nav/active section observer, reduced-motion-aware count-up).
- `resources/views/dashboard.blade.php` — header button and quick link to the progress page.
- `resources/views/layouts/app.blade.php` — sidebar link to «پیشرفت پروژه».
- `tests/Feature/DashboardProgressTest.php` — access for owner and read-only accountant, guest redirect, section separation, dashboard link, phase/task/feature/gate content, sub-item explanation order, interaction hooks, and curated-status/gate invariants.
- `public/css/app.css` — no progress-specific CSS remains; page styles are scoped in the partial.

## Evidence

- `php artisan test tests/Feature/DashboardProgressTest.php` → **6 passed / 77 assertions** (9,730 ms).
- `vendor/bin/pint --test app/Support/PrototypeProgress.php app/Support/PrototypeProgress app/Http/Controllers/DashboardProgressController.php tests/Feature/DashboardProgressTest.php routes/modules/dashboard.php` → **passed**.
- `php -l resources/views/dashboard/progress.blade.php` → **no syntax errors**.
- Chromium CDP smoke (`scripts/qa/smoke.mjs`, port 8093, demo owner):
  `/dashboard/progress` → **8/8 assertions**, run `20261215T171005Z-34836`, no console errors/exceptions.
- Additional CDP interaction check (temporary, port 8093, demo owner):
  - initial state: Alpine initialized, counts `8/17/22/13`, 6 phases, 60 tasks, 18 features, 6 gates, no visible `[x-cloak]`, tasks start closed;
  - «مسدود» filter → 13 blocked tasks, matching details opened, Persian status line and clear action;
  - search `PAY-۰۴` (Persian digits) → PAY-04/PAY-08 tasks revealed/opened, F11 shown, clear action visible;
  - expand all → 60 tasks open; collapse → 0 open;
  - section nav to features → hash `#pp-features`, active nav/state, section scrolled below sticky toolbar;
  - 390×844 mobile viewport → no horizontal overflow, hero single column;
  - no browser console errors or exceptions.
- Screenshots reviewed: desktop above-the-fold, features section, and mobile hero.

## Notes / limits

- The status list is curated intentionally; update `PrototypeProgress` data classes when W2 branches merge, W1-PEOPLE-01 lands, or remaining W0/W1/W3–W5 statuses change.
- `W1-PEOPLE-01` is currently uncommitted work on `lane/W1-PEOPLE-01` and stays `review`; `W1-CONTRACTS-02` (`bd10973`) and `W1-IMPORT-03` (`492afaa`/`2978914`) are only on separate unmerged branches and also stay `review`. None is shown as merged or done.
- `W0-G-02` restore was actually attempted: checksum verified and four table counts matched, but `audit_logs` differed (139 source vs 129 restored), so the drill is **FAILED** and the task stays `review`; scripts remain untracked. This is not verified backup/restore evidence and is not a passed gate.
- `E23` remains an open blocker: `composer audit` reports 27 advisories in 6 Symfony packages (published 2026-12-16) and `sh scripts/verify` stops there; `composer.lock` is unchanged.
- The done percentage counts only items on this page; it is explicitly labeled as not a production-readiness metric.
- Shared handoff files (`docs/handoff/CURRENT_STATE.md`, `spliter/STATUS.md`, `CHANGELOG.md`) were left untouched because they already contain uncommitted `W1-PEOPLE-01` work; reconcile this note during integration.
- All changes for this page remain uncommitted separately from the pre-existing `W1-PEOPLE-01` working-tree changes and untracked `.opencode/`/installer files.
- No MySQL 8.4 evidence is claimed; browser/test verification used the local environment (MariaDB 11.8.10).
