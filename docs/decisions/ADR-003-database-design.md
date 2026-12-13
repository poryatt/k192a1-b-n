# ADR-003: Database Design and 35-Table Refinements

- **Status:** Proposed
- **Date:** 2026-12-13
- **Deciders:** Project owner/accountant (pending), engineering
- **Related:** `docs/database/DATABASE_SCHEMA.md`, ADR-004, ADR-006

## Context

The report defines a 35-table domain model with integer-rial money, effective-dated rules, immutable approved payroll, tenant scoping, encrypted PII with searchable hashes, and append-only audit logs.

During design, several gaps/conflicts appeared:

- F07 needs variable official holidays, but the table list omits a holiday table.
- Workweek is unspecified.
- Historical payslips would change if they read live employee/profile data.
- Reproducibility needs an input snapshot, calculation hash, and rule-pack checksum.
- spatie/laravel-permission uses its own pivot table names.
- Laravel needs framework tables that are not domain tables.

## Decision

Preserve the report's 35-table domain model, including `leave_types` and `leave_entries` for basic MVP leave entry, and add documented refinements:

1. Add `holidays` (national/company, effective date, type).
2. Add `rule_sources` for rule-value source traceability.
3. Add explicit `companies` basis fields (`housing_basis`, `insurance_total_basis`, `rounding_policy`) with no hidden defaults.
4. Add company workweek configuration (`companies.workweek` JSON or a calendar table).
5. Add snapshot columns/JSON to `payroll_items` for employee name, national ID hash, insurance number, position, branch.
6. Add `payroll_runs.input_snapshot`, `calculation_hash`, `rule_pack_checksum`, `version`.
7. Add `attendance_import_batches.errors_json` and `file_hash`.
8. Replace `role_permissions`/`user_roles` 1:1 with spatie's `role_has_permissions`/`model_has_roles`; the logical model is unchanged.
9. Keep `payslips` derivation from frozen items as the default; a materialized `payslips` table is an open question, not an approved addition.
10. Exclude framework tables (`sessions`, `jobs`, `failed_jobs`, `cache`, etc.) from the 35-table count.

Conventions:

- `BIGINT UNSIGNED` money in rials; `DECIMAL(7,4)` percentages.
- `DATE` business dates; `DATETIME(6)` UTC timestamps.
- `company_id` on every operational table; composite indexes lead with it.
- `RESTRICT` for financial/legal FKs; `SET NULL` for user references.
- National ID encrypted + HMAC blind index + last4; bank/Sheba encrypted.

## Rationale

- A payslip is a historical document; it must not change when an employee's name or position changes.
- Investigation requires knowing the exact inputs and rule pack used.
- Matching spatie's schema avoids fragile overrides.
- Basic leave entry is MVP per the report's `leave_entries` table; full leave workflow/balances remain V2.
- Holidays/workweek are real calculation inputs, not UI preferences.
- The refinements are additive and preserve report semantics; none adds a V2 feature.

## Alternatives considered

| Alternative | Why not |
|---|---|
| Keep exactly 35 tables, no holidays | Cannot satisfy F07 for variable holidays |
| Store holiday dates as JSON on `pay_periods` | Harder to query/audit; duplicates across periods |
| Read live employee data for payslips | Historical documents would silently change |
| Custom RBAC tables | Fights the selected package; migration/maintenance burden |
| Store money as DECIMAL | Report requires integer rials; avoids rounding ambiguity |
| Add leave-balance tables now | F22 is V2; scope creep |

## Consequences

**Positive:** reproducible payroll, stable payslips, correct holiday handling, package alignment.

**Negative:** more columns/JSON to maintain; snapshot duplication; migration must be careful with encryption keys.

**Mitigation:** schema tests; immutable snapshots; documented JSON shapes; key management in `SECURITY.md`; review before migrations.

## Open questions

- `payslips` as a table vs derived frozen items.
- Roles global vs per-company (spatie teams).
- `payment_batches` MVP vs generic export (report ambiguous).
- Retention/archive policy.

## Revisit triggers

- Accountant requires a different historical snapshot.
- Multi-company/multi-tenant-per-user becomes real.
- MySQL limitations force a redesign (unlikely at this scale).
- Audit/retention law requires archival tables.

## References

- `FINAL_REPORT_FA.md` data model and non-functional rules.
- `docs/database/DATABASE_SCHEMA.md`.
