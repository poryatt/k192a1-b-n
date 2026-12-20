# AGENTS.md

This repository is «کابین حقوق و بیمه ۱۴۰۵», a Persian-first payroll and insurance proof-and-control app for Iranian SMEs (10–80 employees, ceiling 250; scope in `docs/SCOPE.md`).
It is a non-production prototype: calculations use synthetic rule packs, results must stay explainable and reviewable, and it never promises zero errors or replaces a human accountant.

## Session protocol
- **START:** read `docs/ops/NOW.md` only; run `php -v`; then read exactly the files NOW §3 names.
- **END (mandatory, also after failures/interruptions, before the final answer):**
  - overwrite `NOW.md`; prepend a `LOG.md` entry; `php scripts/ops/ops.php log …` for each committed change;
  - refresh `TESTS.md` "Latest run" if tests ran; update the `STATE.md` row or `ROADMAP.md` status if a status changed;
  - run `php scripts/ops/ops.php lint`; commit `docs(ops): session end`.

## Single home
- Where are we / what next? → `docs/ops/NOW.md` — overwrite at session end.
- What is planned, in what order, status? → `docs/ops/ROADMAP.md` — edit status cells in place.
- Tests healthy? Which fail/skip why? Which feature has tests? → `docs/ops/TESTS.md` — edit in place.
- What happened in each past session? → `docs/ops/LOG.md` — append at top, newest first.
- What exists in code per feature? → `docs/STATE.md` index + `docs/state/*.md` evidence — edit rows in place.
- What changed in product/code? → `CHANGELOG.md` — one line per change, newest first.
- Why was it decided so? → `docs/decisions/` — new ADR only.

## Hard rules
- Money is integer Rial; legal rates, thresholds, and rules live only in effective-dated rule packs, never guessed or hard-coded.
- Tenancy via `BelongsToCompany`; never bypass company filters.
- Audit sensitive changes via `AuditLog::record`; audit history and locked payroll are immutable.
- Controllers stay thin; business rules, transactions, and audit belong in Services.
- Persian UI strings stay inline and are never reworded during refactors; no Node/Vite or new dependency without an ADR.
- Never weaken, skip, or delete tests to get green.

## Commands
PHP gotcha: PATH `php` is 8.0.30 and fails the vendor platform check (>=8.4.1); use PHP 8.4, e.g. `C:\tools\php84\php.exe`.
- Tests: `C:\tools\php84\php.exe artisan test` (SQLite `:memory:`).
- Style: `C:\tools\php84\php.exe vendor/bin/pint --test`; format: `vendor/bin/pint <path>`.
- Serve: `C:\tools\php84\php.exe artisan serve`.
- CSS: `C:\tools\php84\php.exe artisan assets:css`; check `--check`.
- Route snapshot: `C:\tools\php84\php.exe scripts/refactor/route-snapshot.php <tmp>`; compare `docs/refactor/baseline/routes.txt`.
- Route verify: `C:\tools\php84\php.exe scripts/refactor/route-verify.php`.
- Ops gate: `C:\tools\php84\php.exe scripts/ops/ops.php lint` (`log`, `rotate`, `stats`).

## Task → read
| Task | Read |
|---|---|
| any task | `docs/ops/NOW.md` |
| build a slice | its spec in `docs/plan/03_SLICES/` + `docs/process/FEATURE_SLICE.md` + the `docs/state/<domain>.md` you touch |
| tests | `docs/ops/TESTS.md` |
| a feature's status | `docs/STATE.md` |
| why was X decided | `docs/decisions/README.md` then one ADR |
| UI | `docs/DESIGN.md` |
| security/tenancy | `docs/SECURITY.md` + `docs/state/tenancy.md` |
| database | `docs/database/DATABASE_SCHEMA.md` |
| architecture | `docs/ARCHITECTURE.md` |

## Triggers
- Whole message `PLAN` → read `docs/plan/PLAN_MASTER_PROMPT.md` and `docs/ops/NOW.md`, resume.
- Whole message `BUILD` → read `docs/plan/BUILD_MASTER_PROMPT.md`; refuse unless `docs/plan/11_BUILD_READINESS.md` contains the line `GO`.
- Feature work follows `docs/process/FEATURE_SLICE.md`; one slice per session.

## Do not read
`docs/archive/**`, `docs/validation/**`, `docs/plan/01_FEATURE_LEDGER.md` and `docs/plan/02_AUDIT/**` in full (grep by ID), `.opencode/` skills, any `*.html`.
