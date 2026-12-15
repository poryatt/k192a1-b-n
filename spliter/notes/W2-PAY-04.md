# W2-PAY-04 — Deterministic payroll calculation engine

- **Lane:** L1
- **Branch:** `lane/w2-pay-04`
- **Commit:** `05e935c` (RED test commit `cae88b8`)
- **Status:** review
- **Started / finished:** 2026-12-15 / 2026-12-15

## Goal

Provide a pure, database-free calculation engine that turns a `RulePack` plus
ordered line requests into immutable integer-Rial results with explicit line
ordering, invariants and a reproducible checksum. This is **Prototype —
mechanism only** and reads every number from the supplied pack; it contains no
legal, tax, insurance or labour value.

## What changed

- `app/DTO/Payroll/PayrollLineRequest.php` — immutable line request
  (`ruleKey`, `category`, decimal-string `quantity` up to 6 fractional digits,
  `basis`, non-negative `sortOrder`); rejects unknown category, empty key,
  negative/non-numeric quantities and negative sort order.
- `app/DTO/Payroll/PayrollCalculationInput.php` — immutable employee input
  (`employeeId`, `basis`, `lines`, `packId`); validates positive ids.
- `app/DTO/Payroll/PayrollLineResult.php` — one result line with integer
  `amountRial`, `basis`, `ruleValueId`, `sortOrder`, and `canonical()`
  representation with recursively sorted basis keys.
- `app/DTO/Payroll/PayrollCalculationResult.php` — aggregates totals, enforces
  `gross = sum(earning)`, `deductions = sum(deduction)`,
  `net = gross − deductions`, `employer_cost = sum(employer_cost)` in the
  constructor, guards integer overflow, and computes a SHA-256 checksum over
  canonical JSON of sorted lines.
- `app/Services/Payroll/Calculation/PayrollCalculator.php` — pure
  `calculate(input, pack)`:
  - refuses synthetic packs outside `local`/`testing` via
    `SyntheticRulePackNotAllowed`;
  - requires loaded `values` relation and matching pack id;
  - resolves each `ruleKey` from the pack (unknown key →
    `MissingRuleValue`);
  - accepts `int` and `decimal` rule values only (other types →
    `InvalidPayrollRuleValue`; negative value → `PayrollAmountOutOfRange`);
  - multiplies value × quantity with `bcmath` at scale 6 and rounds half-up
    at the line boundary (`bcadd($scaled, '0.5', 0)`) to integer Rial;
  - rejects line amounts above `MAX_AMOUNT_RIAL = 9_000_000_000_000_000`
    (`PayrollAmountOutOfRange`) and overflow.
- `app/Exceptions/Payroll/InvalidPayrollRuleValue.php`,
  `PayrollAmountOutOfRange.php`, `PayrollInvariantViolation.php` — Persian
  domain exceptions.
- `tests/Feature/PayrollCalculationTest.php` — 16 tests covering empty input,
  earning/deduction/employer-cost lines, rounding boundaries, deterministic
  ordering, checksum stability, unknown key, production synthetic guard,
  large-value rejection, negative values, bad type, pack mismatch and
  invariant violation.

No rule key is hard-coded in PHP; keys are always looked up from the pack.
No model/DB query is performed inside the calculator.

## RED evidence

Command:

```sh
php artisan test tests/Feature/PayrollCalculationTest.php
```

Run against test-only commit `cae88b8` in a clean worktree. Observed:
`16 tests / 0 passed / 3 failures + 13 errors` — `Class
"App\DTO\Payroll\PayrollLineRequest" not found`, `Class
"App\DTO\Payroll\PayrollCalculationInput" not found`, `Class
"App\Exceptions\Payroll\PayrollAmountOutOfRange" does not exist`, etc.

## GREEN evidence

Command:

```sh
php artisan test tests/Feature/PayrollCalculationTest.php
```

Observed: `16 tests / 16 passed / 36 assertions`.

## Other checks

| Check | Command | Result |
|---|---|---|
| Style | `vendor/bin/pint --test` | pass (stacked branch) |
| Full suite | `php artisan test` | pass — final stacked run in W2-PAY-08 note |
| MariaDB | `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test` | pass — MariaDB 11.8.10 (see W2-PAY-08 note) |
| Browser | not applicable (pure engine) | not run |
| Verify | `sh scripts/verify` | see W2-PAY-08 note |

MariaDB engine: **MariaDB 11.8.10** (never MySQL 8.4).

## Authorization and tenancy

- Policy/permission added: none (pure domain engine; no HTTP layer).
- Cross-tenant test: not applicable (calculator receives a loaded pack and does
  no queries); tenant scoping of persisted result rows is covered by W2-PAY-01.
- Unauthorized-role test: not applicable; route authorization arrives in
  W2-PAY-06.
- Synthetic guard: `test_synthetic_pack_is_refused_outside_local_and_testing`
  verifies refusal in `production`.

## Audit

- Keys added: none.
- Redaction checked: yes/no — no PII or salary is logged; errors include only
  rule keys/ids and numeric amounts.

## Docs deltas (for L5/L0)

- `docs/REQUIREMENTS.md` F11 → `Prototype — mechanism only`: deterministic
  engine with integer-Rial line rounding and canonical checksum exists; no
  statutory brackets/ceilings/rates or approved golden cases.
- `docs/database/DATABASE_SCHEMA.md` → no new tables in this task; results map
  to `payroll_items` / `payroll_item_lines` from W2-PAY-01.
- `docs/api/API_REFERENCE.md` → no routes.
- `docs/UI_UX_GUIDELINES.md` → no UI changes.
- ADR needed: yes — W2-PAY-09 owns ADR-022 (calculation engine, ordering,
  candidate half-up rounding, checksum contents and its inclusion of
  `rule_value_id`).

## Risks and limitations

- **Rounding is a candidate**, not an approved legal rule: bcmath scale 6 with
  half-up at line boundary (`0.5` rounds up). It needs accountant review (G4 /
  W5-GOLDEN-01) before any production claim.
- The task card mentions `RoundingMode::halfUp`; this PHP/Laravel baseline has
  no such enum/case, so the equivalent explicit `bcadd(..., '0.5', 0)`
  emulation is used and documented for ADR-022.
- Checksums include `rule_value_id`, so replaying the same numeric inputs with
  reordered or differently assigned value ids changes the hash by design;
  callers must persist value ids deterministically.
- Line ordering compares the full canonical tuple after `sort_order` and
  `rule_key`; duplicate rule keys with equal sort order get a deterministic
  tie-break on category/amount/basis/value id, which is stricter than the
  card's two-key rule.
- `quantity` must be a non-negative decimal string with max 6 fractional
  digits; callers holding floats must format them explicitly.
- No tax brackets, insurance ceiling, overtime/night/holiday multiplier,
  severance or Eidi logic (explicit non-goals).

## Not done

- Basis snapshot and preflight services (W2-PAY-02/03).
- Run lifecycle, persistence of results, approval/lock/supersede (W2-PAY-05).
- HTTP/UI/audit (W2-PAY-06/07).
- Accountant-approved golden cases (W5-GOLDEN-01; W2-PAY-08 is synthetic only).
- Any production-usable legal rule or G4 evidence.

## For the integrator

- Migration slots used: none.
- Shared files touched: none.
- Merge order notes: stacked on `lane/w2-pay-01`; merge after
  `lane/w2-pay-01` and before `lane/w2-pay-08`. The row is marked `review` in
  `spliter/STATUS.md` on the top stacked branch (`lane/w2-pay-08`); L0 records
  the merge commit SHA.
