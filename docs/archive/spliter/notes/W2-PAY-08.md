# W2-PAY-08 — Synthetic golden harness (20 cases)

- **Lane:** L4
- **Branch:** `lane/w2-pay-08`
- **Commit:** `1e46a5b` (RED harness commit `e33d71c`; final evidence/status/docs commit on same branch)
- **Status:** review
- **Started / finished:** 2026-12-15 / 2026-12-15

## Goal

Add a database-free golden harness of 20 hand-computed synthetic cases for the
payroll calculation engine, with a per-case pass/fail report, a total checksum
and explicit labelling that every case is **synthetic — not an
accountant-approved case**. This is **not** the G3/G4 golden set; the
accountant-approved set is `W5-GOLDEN-01`.

## What changed

- `tests/Fixtures/Payroll/synthetic_golden_cases.php` — 20 cases (`G01`–`G20`)
  with rule values, input lines and hand-computed expected lines/totals. Every
  case and the fixture metadata carry the label
  `synthetic — not an accountant-approved case`; keys are `synthetic.golden.*`
  and values are invented. Covers zero input, rounding boundaries
  (`0.5`, `0.499999`, `0.500001`, `3 × 2.5`, `0.333333 × 3`), multiple
  earnings, multiple deductions, mixed earning/deduction, employer cost,
  large values (`9e12`), empty/nested basis, one synthetic employee (`42`),
  ten-line sorting, equal-sort tie-break by `rule_key`, and decimal rates.
- `tests/Unit/Payroll/GoldenTest.php` — PHPUnit data-provider harness:
  - one dataset per case with exact line/total assertions;
  - guard test for exactly 20 unique cases, synthetic label and metadata label;
  - report test that prints `Gxx PASS/FAIL checksum=...` per case and compares
    the aggregate SHA-256 of `[[case_id, case_checksum], ...]` with
    `total_checksum` in the fixture
    (`cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`).
- `docs/testing/PAYROLL_GOLDEN_SYNTHETIC.md` — L4 evidence record: scope,
  non-claims (not G3/G4), rounding candidate policy, files, run commands,
  case table, checksum definition, verification results and follow-ups.
- `phpunit.xml` — **shared file (L6-owned)**: added a `Unit` testsuite so
  `tests/Unit` runs in the default `php artisan test` suite. This change
  requires **L0 approval** per `spliter/CONFLICT_MAP.md` §2; if not approved,
  revert that hunk and run the harness by path
  (`php artisan test tests/Unit/Payroll/GoldenTest.php`).

The harness constructs `RulePack`/`RuleValue` models in memory, assigns
deterministic fixture value ids `1..n`, and performs no DB queries.

## RED evidence

Command:

```sh
php artisan test tests/Unit/Payroll/GoldenTest.php
```

Run against harness-only commit `e33d71c` in a clean worktree. Observed:
`2 tests / 0 passed / 2 errors` — `require(.../Fixtures/Payroll/synthetic_golden_cases.php):
Failed to open stream: No such file or directory` (fixture not yet committed).

## GREEN evidence

Commands:

```sh
php artisan test tests/Unit/Payroll/GoldenTest.php
php artisan test --testsuite=Unit
php artisan test
```

Observed:

- Golden harness: `22 tests / 22 passed / 145 assertions`
  (20 cases + 2 harness guards; report printed `G01`–`G20 PASS` and total
  checksum `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`).
- Full suite (SQLite `:memory:`): `170 tests / 169 passed / 1 skipped / 949
  assertions` (skip is the intentional W2-PAY-05 duplicate-active-run test).

## Other checks

| Check | Command | Result |
|---|---|---|
| Style | `vendor/bin/pint --test` | pass |
| Full suite (SQLite) | `php artisan test` | pass — 170 tests / 169 passed / 1 skipped / 949 assertions |
| Full suite (MariaDB) | `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test` | pass — **MariaDB 11.8.10**; 170 tests / 169 passed / 1 skipped / 949 assertions |
| Browser | not applicable — harness is CLI/PHPUnit only | not run |
| Verify | `sh scripts/verify` | pass — `verify: all local checks passed` |

Environment: PHP 8.4.28, Laravel 13.46.0, MariaDB 11.8.10 (never MySQL 8.4).

## Authorization and tenancy

- Policy/permission added: none (test/evidence task only).
- Cross-tenant test: not applicable — harness is DB-free and uses synthetic
  employee id 42.
- Unauthorized-role test: not applicable; no HTTP surface.

## Audit

- Keys added: none.
- Redaction checked: yes — no real employee data or PII; every fixture uses
  synthetic ids and invented keys/values.

## Docs deltas (for L5/L0)

- `docs/testing/PAYROLL_GOLDEN_SYNTHETIC.md` → added by this task (L4-owned).
- `docs/REQUIREMENTS.md` F11 → mention synthetic 20-case harness exists; still
  `Prototype — mechanism only`; not G3/G4 evidence.
- `docs/database/DATABASE_SCHEMA.md` → no schema changes.
- `docs/api/API_REFERENCE.md` → no routes.
- `docs/UI_UX_GUIDELINES.md` → no UI changes.
- ADR needed: no new ADR; rounding/checksum decisions are covered by
  W2-PAY-09 (ADR-022).
- `docs/testing/TEST_STRATEGY.md` (if updated by L5) should mark the 20-case
  synthetic harness as present and still await W5-GOLDEN-01.

## Risks and limitations

- **Not accountant-approved** and not legal evidence; no real tax, insurance,
  labour or severance rule is tested. It does not move G1–G6.
- Total checksum depends on fixture value-id assignment (`1..n` per case) and
  canonical tuple ordering; any fixture edit changes the checksum and requires
  review rather than blind updating.
- `GoldenTest` extends `Tests\TestCase` (boots the Laravel app to resolve the
  calculator) but touches no database; still requires the Unit suite or an
  explicit path invocation.
- The report test writes per-case lines to STDOUT, which appears in test
  output by design.
- `phpunit.xml` is L6-owned; merging the Unit testsuite requires L0 approval.
- Only one synthetic employee id is used; multi-employee run totals belong to
  W2-PAY-05 and W3.

## Not done

- Accountant-approved golden cases and reviewer sign-off (`W5-GOLDEN-01`,
  blocked by G4).
- Any real legal/statutory values, tax brackets, insurance ceilings or leave
  rules.
- Golden coverage of persisted payroll run items/checksums (needs W2-PAY-05).
- G3 parallel-run evidence.

## For the integrator

- Migration slots used: none.
- Shared files touched: `phpunit.xml` (L6-owned) — adds `Unit` testsuite;
  **needs L0 approval** per `CONFLICT_MAP.md` §2. If rejected, drop the
  `phpunit.xml` hunk and invoke the harness by path (or document the gap).
- Merge order notes: stacked on `lane/w2-pay-04` (which is stacked on
  `lane/w2-pay-01`), all based on `abfa8c4`; merge order
  `lane/w2-pay-01` → `lane/w2-pay-04` → `lane/w2-pay-08`. `git merge-tree`
  against `main` reported no conflicts (re-checked before handoff).
  `spliter/STATUS.md` rows for W2-PAY-01/04/08 are marked `review` in the
  final docs commit on this branch; L0 updates them to `merged` with merge
  SHAs after integration checks.
