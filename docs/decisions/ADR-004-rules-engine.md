# ADR-004: Effective-Dated Rules Engine and Immutable Calculation

- **Status:** Proposed
- **Date:** 2026-12-13
- **Deciders:** Project owner/accountant (pending), engineering
- **Related:** `docs/ARCHITECTURE.md` §6–7, ADR-003

## Context

Payroll depends on rates, thresholds, ceilings, exemptions, brackets, and insurance components that change by year, and sometimes mid-year. The report documents real 1405 ambiguities (housing 30M vs 9M; insurance total 30% vs 33%; pending bonus notification). It explicitly forbids hard-coded rates and warns that 1406 values are unknown.

A calculation must be explainable and reproducible months later, even after rates change.

## Decision

1. All legal values live in **effective-dated rule packs** (`rule_packs`, `rule_values`, `tax_brackets`, `insurance_rates`, `rule_sources`).
2. `RulePackResolver` selects the pack effective for the **payroll period**, not the latest row.
3. Missing or overlapping active packs fail closed; there is no silent fallback.
4. `RulePackSnapshot` is immutable and checksummed (SHA-256). Activation requires permission and audit.
5. `PayrollCalculator` is pure: input DTO + snapshot → itemized result. No DB, clock, or global state.
6. Every line persists `rule_key`, quantity, rate, amount, and rounding remainder.
7. `payroll_runs` stores `input_snapshot`, `rule_pack_checksum`, `calculation_hash`, `version`.
8. Approved/locked runs are immutable. Corrections create a new run (`run_no + 1`, `supersedes_run_id`) or a current-period adjustment.
9. Ambiguities are explicit flags with no hidden default. The first-run basis screen shows sources and rial impact; the choice is audited.
10. `pending_notification` rules cannot be used in production calculations; simulation only with a visible warning.
11. No 1406+ value is inferred from 1405. A new pack requires an official source, effective dates, comparison, two-accountant approval, audit, and simulation.

## Rationale

- Payroll errors are costly and trust-destroying; reproducibility is non-negotiable.
- Effective dating prevents the classic “latest rate applied to old period” bug.
- A pure calculator is unit-testable against golden cases.
- Explicit ambiguity handling avoids silently choosing a legal interpretation.
- Immutability plus versioning preserves audit history without blocking corrections.

## Alternatives considered

| Alternative | Why not |
|---|---|
| Rates in config/env | No effective dating, no audit, deployment required per change |
| Rates in code constants | Explicitly forbidden by the report; untestable history |
| “Latest active pack” query | Wrong for retroactive/corrective runs |
| Mutable approved runs | Destroys audit trail and payslip integrity |
| One giant `settings` table | No versioning/checksum/source traceability |
| Auto-select a default for ambiguities | Hides a legal decision; unacceptable |

## Consequences

**Positive:** reproducible calculations; testable domain; auditable rule changes; safe corrections; explicit legal choices.

**Negative:** more tables/UI (rule pack management); snapshot storage; accountants must approve packs before use; performance cost of snapshot serialization (acceptable at this scale).

**Mitigation:** rule-pack admin screens; checksum verification; golden cases; simulation mode; immutable storage.

## Revisit triggers

- Accountant requires a rule type the model cannot express.
- A regulator mandates a specific calculation sequence.
- Performance measurements show snapshot/hash overhead is material.
- Multi-company shared packs require a different scoping model.

## References

- Report sections on rule versioning, ambiguities, corrections, and 1406.
- `docs/ARCHITECTURE.md` §6–7; `docs/testing/TEST_STRATEGY.md` golden cases.
