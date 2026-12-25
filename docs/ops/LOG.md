# Session log

Newest first; each entry ≤8 lines; keep the last 12 entries (older ones rotate to `docs/archive/log/YYYY-MM.md`).

## 2026-12-25 · opencode/deepseek-v4.1-flash-free · verify S11/S12
Done: pulled `a30c56c`; full gates and migration rollback pass; S11/S12 merged.
Fixed: stale permission counts (`eea3150`).
Next: `S13` via fresh `BUILD`; open questions in NOW.md.

## 2026-12-25 · claude-code · S12 deadlines and notifications written
Done: migration, 2 models, 2 services, controller, 4 routes, 3 views, seeder, audit map, 14 tests; 31 permissions, 113 routes.
Not done: only `php -l` ran; PHP 8.3 and no `vendor/` (owner asked for no installs).
Decided (why): mail sends after commit; tests read the array mailer, as the mail fake ignores raw mail.
Next: run all gates on PHP 8.4.1+ for S11 and S12.

## 2026-12-25 · claude-code · S11 filings: HTTP, UI, permissions and tests written
Done: request, controller, 3 routes, view, `filings.*` seeder, audit map, ADR-035, 14 tests; counts 29 permissions, 109 routes.
Not done: nothing executed beyond `php -l` — suite, migration, Pint and route scripts need `vendor/` (owner asked for no installs).
Decided (why): annual filings keep the national ID check, because their CSV carries it.
Next: run the gates on PHP 8.4.1+, fix failures, then mark S11 merged.

## 2026-12-25 · claude-code · S11 filings: tables, models and services only
Done: S11 migration (3 tables), immutable `StatutoryFiling`/`StatutoryFilingLine`/`FilingError`, `StatutoryFilingService`, `CsvExportWriter`.
Not done: S11 permissions, request, controller, routes, view, audit labels, ADR-035, tests; S12–S19 not started.
Decided (why): annual filings also record `identity.missing_national_id`, because their CSV has the same national ID column; confirm against spec rule 4.
Health: `php -l` clean on the 6 new files; CSV writer checked with one direct script; suite, migration, Pint and ops lint not run (no `vendor/`, owner asked for no installs).
Next: finish S11 from its HTTP layer.

## 2026-12-25 · opencode/deepseek-v4.1-flash-free · merge S10 payslips snapshots, print & batch
Done: fast-forward merged Netlify PR #6 (`5471009`) into `main` and pushed `origin/main`; S10 adds `PayslipController`, `PayslipPolicy`, 4 routes, index/print views, nav, `210-payslips.css`, audit map, `payslips.view` seeder, route baseline 106 and 14 `PayslipTest` tests.
Done (cont.): updated only expected permission/route counts in `ParallelSafetyTest` and `PayrollReadinessTest`; no test skipped, weakened, or deleted.
Decided (why): PR branch checks were green and local payslip tests plus the full suite passed, so PR #6 superseded the local ChatGPT/DeepSeek-web attempt.
Health: 510 tests / 6,812 assertions / 0 failures / 0 skipped; routes 106; Pint/CSS/route-verify/ops lint pass; full suite 437,043 ms.
Next: fresh `BUILD` session for S11 statutory filings (insurance list, tax reports, CSV export); keep owner gates safe defaults.

## 2026-12-25 · opencode/deepseek-v4.1-flash-free · sync S10 WIP and update main
Done: committed S10 WIP `019d5ba` (snapshot migration, immutable `PayslipSnapshot` model, `PayslipService` generate/print/batch/integrity), ROADMAP S10 → `building`.
Done (cont.): removed `learn/index.html` `25a2f98`; changelog rotated 2 entries; oldest LOG entry rotated; `main` fast-forwarded to `feature-build` and pushed `origin/main`.
Decided (why): owner asked to bring `main` up to date with the current tree; partial S10 kept as WIP so S10 stays `building` and nothing is lost.
Health: 496 tests / 6,624 assertions / 496 passed / 0 failures / 0 skipped; routes 102; CSS/Pint/route-verify/ops lint pass; new S10 files have no feature tests yet.
Next: continue S10 from committed WIP (controller, policy, routes, views, CSS, seeder, audit map, nav, `PayslipTest`); keep owner gates safe defaults.

## 2026-12-24 · opencode/deepseek-v4.1-flash-free · build S09 payroll workspace HTTP + UI
Done: 10 `payroll.*` routes (8 writes inline `throttle:20,1`), thin `PayrollRunController` delegating to S08/S07 services, 3 FormRequests, `PayrollRunPolicy`, additive owner-only `payroll.approve` seeder, Persian index/show views, nav link, scoped `209-payroll.css`.
Done (cont.): 14 exact `PayrollWorkspaceTest` tests; shared expectations/route baseline advanced (26 permissions, 102 routes); reviewer PASS, 0 findings; merged `81ef772`.
Decided (why): logged 5 S09 clarifications in `docs/plan/12_SPEC_CHANGES.md` (permission/route counts + lifecycle revoke setup; supersede expected-version/redirect and reviewed void gating; `@method('POST')`; fail-closed read copy; persisted preflight reads).
Health: 496 tests / 6,624 assertions / 496 passed / 0 failures / 0 skipped; routes 102; CSS/Pint/route-verify/ops lint pass; golden checksum verified (`2e7ea6e1a7ce22b0f7e67cdad710194668fe74926eda1934304570756d848d35`); full suite 418,252 ms.
Next: fresh `BUILD` session for `S10` payslips snapshots, A4 print & 250 batch; keep owner gates safe defaults and locked-run guarantees.

## 2026-12-24 · opencode/deepseek-v4.1-flash-free · build offline backend course learning app
Done: standalone learn/index.html (Persian RTL, offline): 26 lessons, 8 modules, 8-day plan, 89 quiz questions, flashcards with spaced review, glossary, cheat sheet, final quiz, progress backup, explain-back, mastery, adaptive next steps, interactive lab.
Decided (why): single-file no-CDN/no-dependency app avoids build drift; repo-inspired active-learning elements (explain-back self-check, weighted mastery, spaced-review due cards, adaptive next step, guided request/rate-limit/tx lab) added while keeping Kabin concepts mapped.
Health: headless Edge checks 150+396 passed, 0 console errors, 0 a11y findings, 16 scripts parse, 0 external requests; project PHPUnit suite not rerun; feat commit `622f5c8`.
Next: review `learn/index.html`; merge/session-end reviewed uncommitted S09 workspace slice, then S10; keep owner gates safe defaults.

## 2026-12-24 · opencode/deepseek-v4.1-flash-free · build S08 payroll calculation & run lifecycle services
Done: DB-free `PayrollCalculator` with canonical checksums/DTOs, `PayrollInputAssembler`, atomic `PayrollCalculationService` run/item/line persistence, `PayrollRunService` guarded create/calculate/review/approve/lock/void/supersede with owner-only `payroll.approve`.
Done (cont.): immutable approved/locked/void model guards, audit map actions, additive line-category migration, 27 exact tests (`PayrollCalculationPipelineTest`, `PayrollLifecycleTest`), `PayrollSchemaTest` skip resolved; merged `5cbd62c`.
Decided (why): logged 4 S08 clarifications in `docs/plan/12_SPEC_CHANGES.md` (factories untouched, immutability boundaries/`PayrollItem` omission, calculator/DTO constants and checksum rules, pre-increment run checksum and lock derivation).
Health: 482 tests / 6,008 assertions / 482 passed / 0 failures / 0 skipped; routes 92; CSS/Pint/route-verify/ops lint pass; golden total checksum refreshed after arithmetic verification.
Next: fresh `BUILD` session for `S09` payroll workspace HTTP + UI; keep owner gates safe defaults.

