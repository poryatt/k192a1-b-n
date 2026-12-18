# W1-CONTRACTS-02 — F03 contract write hardening

- **Lane:** L1
- **Branch:** `lane/W1-CONTRACTS-02`
- **Worktree:** `/home/worktrees/W1-CONTRACTS-02`
- **Status:** done (branch only; not merged to `main`)
- **Started:** 2026-12-15

## Scope

F03 only: `app/Services/People/ContractService.php`, `tests/Feature/ContractTest.php`, and ADR-015. No F01/F02, employee, payroll, attendance, route, migration, or shared runtime files were changed in `/home/project`.

## Changes

1. `ContractService::update()` now refreshes the contract row under `lockForUpdate()` after the employee/overlap locks, before range/history checks and audit capture. This closes the race with allowance/salary-change writes on the same contract and prevents a stale route-bound model from producing a wrong audit `before` state.
2. `ContractService` now rejects new allowance values, allowance-value edits, and salary changes on a `cancelled` contract with a Persian field error; `lockContract()` returns the freshly locked contract so status/range checks use committed state.

## Tests and evidence

- RED first: 2 new tests failed before the service change (cancelled-contract writes accepted; stale update audit showed old state).
- `php artisan test --compact tests/Feature/ContractTest.php` — **21 tests / 105 assertions passed**.
- `php artisan test --compact` — **166 tests / 1,186 assertions passed** (SQLite `:memory:`).
- `./vendor/bin/pint --dirty` — passed.
- Not run: MySQL 8.4 concurrency run (no MySQL 8.4 host); browser pass (no UI/route change). Gates G1–G6 remain open; prototype remains non-production.
