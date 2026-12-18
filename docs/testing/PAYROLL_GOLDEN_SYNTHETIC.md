# Synthetic Payroll Golden Harness (W2-PAY-08)

**Status:** Prototype — mechanism only.
**Fixtures:** Synthetic — not an accountant-approved case.
**Scope:** 20 hand-computed mechanism cases for `App\Services\Payroll\Calculation\PayrollCalculator`.
**Not:** this harness is **not** G3/G4 evidence and does not move any validation gate.
The accountant-approved golden set is `W5-GOLDEN-01` (after G4).

---

## 1. What this proves — and what it does not

The harness feeds 20 synthetic inputs through the calculation engine and compares
each result with hand-computed expected line amounts and totals. It protects the
mechanism against regressions in:

- integer-Rial arithmetic and line-boundary rounding;
- deterministic line ordering (`sort_order`, then `rule_key`);
- aggregation invariants (`gross`, `deductions`, `net`, `employer_cost`);
- canonical checksum stability across all 20 cases.

It does **not** prove any legal, tax, insurance or labour rule: every rule key
(`synthetic.golden.*`) and every value is invented. No real employee data is
used; every case uses synthetic employee id `42` and synthetic pack id `9001`.

**Rounding policy (candidate, pending accountant approval):** arithmetic runs
in `bcmath` at scale 6 and is rounded to integer Rial only at the line boundary
using half-up (`.5` rounds up, `.499999` rounds down). This is an explicit
mechanism choice, not a legal claim; the decision record is owned by
`W2-PAY-09`.

---

## 2. Files

| File | Purpose |
|---|---|
| `tests/Fixtures/Payroll/synthetic_golden_cases.php` | 20 labelled synthetic cases with values, input lines and hand-computed expectations |
| `tests/Unit/Payroll/GoldenTest.php` | Data-provider harness (per-case pass/fail), labelling guard, report and total checksum |
| `phpunit.xml` | Adds the `Unit` testsuite so `tests/Unit` runs in the default suite (**shared file — needs L0 approval**, see `spliter/CONFLICT_MAP.md` §2) |

The harness builds `RulePack`/`RuleValue` objects in memory; it performs no
database queries and does not read seeded packs or `.env` values.

---

## 3. Running the harness

```bash
# Unit suite only
php artisan test --testsuite=Unit

# Golden harness only
php artisan test tests/Unit/Payroll/GoldenTest.php
```

Each of the 20 cases is a separate PHPUnit dataset, so pass/fail is reported per
case. The report test also prints one `PASS`/`FAIL` line per case with its case
checksum and the aggregate checksum:

```text
G01 PASS checksum=...
...
G20 PASS checksum=...
Synthetic golden total checksum: cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee
```

---

## 4. Cases

All amounts are integer Rial. `net = gross − deductions`; `employer_cost` is
reported separately and never deducted from net.

| ID | Case (fa) | What it covers | Gross | Deduction | Net | Employer cost |
|---|---|---|---:|---:|---:|---:|
| G01 | ورودی خالی | zero input; empty lines | 0 | 0 | 0 | 0 |
| G02 | گرد کردن نیم‌ریال به بالا | rounding boundary: `1 × 0.5` → 1 | 1 | 0 | 1 | 0 |
| G03 | کمتر از نیم‌ریال به پایین | rounding boundary: `1 × 0.499999` → 0 | 0 | 0 | 0 | 0 |
| G04 | بیش از نیم‌ریال به بالا | rounding boundary: `1 × 0.500001` → 1 | 1 | 0 | 1 | 0 |
| G05 | گرد کردن نیم‌ریال روی ضریب بزرگ‌تر | rounding boundary: `3 × 2.5 = 7.5` → 8 | 8 | 0 | 8 | 0 |
| G06 | چند ردیف درآمد | three earning lines, one repeated quantity `2` | 2,250,000 | 0 | 2,250,000 | 0 |
| G07 | چند ردیف کسور | two deduction lines, net can be negative | 0 | 700,000 | -700,000 | 0 |
| G08 | ترکیب یک درآمد و یک کسور | mixed earning + deduction | 1,000,000 | 250,000 | 750,000 | 0 |
| G09 | فقط هزینهٔ کارفرما | employer cost only, outside net | 0 | 0 | 0 | 500,000 |
| G10 | ترکیب کامل درآمد، کسور و هزینهٔ کارفرما | earning + deduction + employer cost | 2,000,000 | 400,000 | 1,600,000 | 600,000 |
| G11 | مقادیر بزرگ درآمد | large values (`9e12 + 5e11`) | 9,500,000,000,000 | 0 | 9,500,000,000,000 | 0 |
| G12 | درآمد و کسور بزرگ هم‌اندازه | large values offset to zero net | 9,000,000,000,000 | 9,000,000,000,000 | 0 | 0 |
| G13 | نرخ اعشاری روی مبلغ بزرگ | decimal rate `0.07 × 3,000,000` | 210,000 | 0 | 210,000 | 0 |
| G14 | اعشاری تکرارشونده نزدیک یک | `0.333333 × 3 = 0.999999` → 1 | 1 | 0 | 1 | 0 |
| G15 | نرخ اعشاری دقیق | `1.000000 × 1,234,567` | 1,234,567 | 0 | 1,234,567 | 0 |
| G16 | ضریب صفر | zero quantity produces a zero-amount line | 0 | 0 | 0 | 0 |
| G17 | مبنای خالی | empty basis carried through | 750,000 | 0 | 750,000 | 0 |
| G18 | مبنای تودرتو حفظ می‌شود | nested basis carried through unchanged | 750,000 | 0 | 750,000 | 0 |
| G19 | ترتیب مساوی با کلید قاعده شکسته می‌شود | equal `sort_order` ordered by `rule_key`; input order reversed | 3 | 0 | 3 | 0 |
| G20 | ده ردیف درآمد | ten earning lines, input order reversed against sort order | 5,500,000 | 0 | 5,500,000 | 0 |

Coverage against the task card: zero (G01), rounding boundaries (G02–G05,
G14), multiple earnings (G06), multiple deductions (G07), mixed
earning/deduction (G08, G10), employer cost (G09, G10), large values (G11,
G12), empty basis (G01, G17), one employee (all cases use employee id 42),
many lines (G20).

---

## 5. Checksums

- **Case checksum:** `PayrollCalculationResult::computeChecksum()` — SHA-256 of
  canonical JSON of lines, each line being
  `[sort_order, rule_key, category, amount_rial, canonical_basis, rule_value_id]`
  with array keys sorted recursively. Because `rule_value_id` is part of the
  tuple, the harness assigns fixture ids `1..n` per case; changing a fixture's
  value order changes that case checksum by design.
- **Total checksum:** SHA-256 of JSON `[[case_id, case_checksum], ...]` sorted
  by `case_id`, compared with `total_checksum` in the fixture file:
  `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`.

Checksums are engine-output fingerprints, not legal proof. A changed total
checksum means fixture or engine output changed; that must be reviewed, never
blindly updated.

---

## 6. Verification evidence

| Check | Command | Result |
|---|---|---|
| Golden harness | `php artisan test --testsuite=Unit` | Passed — 22 tests, 145 assertions (20 cases + 2 harness guards) |
| Full suite (SQLite `:memory:`) | `php artisan test` | Passed — 170 tests, 169 passed, 1 skipped (W2-PAY-05), 949 assertions |
| Full suite (MariaDB 11.8.10) | `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test` | Passed — 170 tests, 169 passed, 1 skipped, 949 assertions |
| Style | `vendor/bin/pint --test` | Passed |
| Local verify | `sh scripts/verify` | Passed (`verify: all local checks passed`) |

The harness itself is database-free; the MariaDB run is evidence for the schema
and feature suite, not for the golden arithmetic.

---

## 7. Limits and follow-ups

- Not accountant-reviewed; no legal rates, brackets, ceilings or leave rules.
- `W5-GOLDEN-01` must replace/extend this with the accountant-approved fixture
  set and reviewer sign-off once G4 is reached.
- Adding `tests/Unit` to `phpunit.xml` is a shared-file change awaiting L0
  approval; without it the golden harness must be invoked by path.
