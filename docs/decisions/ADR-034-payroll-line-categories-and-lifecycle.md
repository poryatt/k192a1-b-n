# ADR-034 — Payroll line categories and run lifecycle

- **Date:** 2026-12-24
- **Status:** Implemented for the non-production prototype
- **Supersedes:** nothing
- **Extends:** ADR-003 (database design), ADR-004 (rules engine), ADR-006 (security, tenancy, audit), ADR-033 (rule-pack approval and checksum verification)
- **Related:** [`docs/plan/03_SLICES/S08-payroll-calculation-run-lifecycle.md`](../plan/03_SLICES/S08-payroll-calculation-run-lifecycle.md)

## 1. Context

Payroll calculation previously supported only scalar rule-value lines multiplied by quantity, three line categories, no run numbering or versioning, and a service-only "one active run" rule that duplicate fixture rows could bypass. There was no guarded lifecycle beyond `locked`/`void`, no audit label map for run actions, and checksums omitted employee, pack, and basis context. Exact legal formulas, rates, brackets, rounding policy, and negative-net policy remain behind owner gate `G-LEGAL` (L-122/L-130/L-246); this slice must stay synthetic, fail-closed, and explainable.

## 2. Decision

### 2.1 Five line categories and synthetic-safe composition

`PayrollItemLine::CATEGORIES` and the widened `payroll_item_lines.category` (`string(24)`) cover exactly five categories: `earning`, `deduction`, `employer_cost`, `statutory`, `employer_statutory`. Totals are derived invariantly: `gross = Σ earning`, `deduction = Σ deduction`, `statutory = Σ statutory`, `employerStatutory = Σ employer_statutory`, `net = gross − deduction − statutory`, `employerCost = Σ employer_cost`. A negative net is kept only as a synthetic candidate, marked in result/basis, with no invented policy.

Direct compensation lines (base salary, allowances) carry `ruleValueId=null` and a non-negative integer Rial amount capped per line, bypassing `RuleValue` lookup; percent allowances use integer half-up arithmetic. Pack-driven lines remain generic scalar `int`/`decimal` values under reserved prefixes `insurance.employee.` (`statutory`), `insurance.employer.` (`employer_statutory`), and `tax.` (`statutory`), with quantity from `unit` (`base_salary_multiplier` or `unit`). JSON brackets, unsupported types/units, and any non-scalar rule fail closed with a Persian `rule_pack` validation message; no legal formula, rate, bracket, or rounding value is written in PHP, config, or seeders. The calculator stays database-free, and the safe synthetic default (`is_synthetic=true`, synthetic packs only in `local|testing`) is preserved.

### 2.2 Run lifecycle, single active run, numbering and version

`payroll_runs` gains nullable `run_no`, `version` (default 1), and nullable `char(64)` `active_key`, with unique `(company_id, pay_period_id, run_no)`, unique `(company_id, active_key)`, and index `(company_id, pay_period_id, status)`. The additive migration backfills existing rows sequentially per company/period (`run_no` from 1, `version=1`), sets `active_key=sha256(company_id.'|'.pay_period_id)` for non-void rows (`void` stays null), and disambiguates later duplicate non-void fixture rows with `|id` so the unique index builds; `down()` drops the indexes/columns and restores `string(16)`.

The guarded lifecycle is `draft → preflight_failed/calculated → reviewed → approved → locked` plus `void` from pre-mutable states, and `supersede` from a locked run with no successor. `PayrollRunService` is the only write path: it enforces same-company actor and `payroll.manage`/`payroll.approve`, optimistic `version` checks, closed period, preflight re-check on approve, checksum re-check on lock, atomic transactions, and audit rows with allowlisted non-PII payloads under the new `Map/payroll.php` labels. Exactly one non-void run holds the active key per company/period; void and supersede clear it, and supersede only links successor/`active_key`/`version` on the old row without touching contents or checksum.

### 2.3 Immutability and checksum coverage

Approved, locked, and void runs are immutable (`PayrollRun::isImmutable()`); updates/deletes outside the allowed transition fields (approved→locked, locked→supersede link) throw `LockedPayrollRunImmutable`, and item/line model guards check the parent run. Services never use query-builder mass updates/deletes on runs/items/lines. Result checksums are recomputed internally as SHA-256 of canonical JSON covering `{employee_id, pack_id, basis, lines sorted canonical}` with recursive key sort; any externally supplied checksum is ignored. The persisted run checksum covers `{run_no, version, pay_period_id, rule_pack_id, rule_pack_checksum, basis_confirmation_id, basis_checksum, items:[{employee_id, checksum} sorted]}`, binding the run to its frozen inputs, pack, and basis.

## 3. Consequences

- Five categories, deterministic direct and scalar pack lines, and negative-net labelling are available without any legal claim or hard-coded rate.
- A second active run per company/period is refused by both service and database unique constraint; numbering and versioning are monotonic and concurrency-safe.
- Approved/locked/void rows and their items/lines are tamper-evident and immutable; supersede keeps historical checksums intact.
- JSON bracket processing, statutory formulas, rounding policy, and negative-net policy remain deferred to owner-approved `G-LEGAL` rules and algorithms; unsupported rule shapes fail closed.
- No HTTP/UI, permission seeder, route, CSS, dependency, or existing S04–S07 service/migration is modified in this slice.

## 4. Alternatives considered

- Hard-coding statutory/tax/insurance formulas or brackets to make pack lines complete: rejected by `G-LEGAL`; synthetic scalar rules with fail-closed unsupported types are the safe default.
- Enforcing single active run only in service code: rejected because duplicate fixture rows already existed and concurrency requires a database unique key.
- Deducting negative net or forcing a floor: rejected as an invented policy; it stays a marked synthetic candidate for the owner gate.
- Editing approved/void rows in place for corrections: rejected; corrections use supersede lineage with preserved checksums and immutable rows.
