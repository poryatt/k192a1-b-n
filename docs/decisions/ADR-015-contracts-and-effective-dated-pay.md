# ADR-015 — Contracts, allowance values, and effective-dated salary changes (F03)

- **Date:** 2026-12-14
- **Status:** Accepted (prototype implemented; owner review pending)
- **Supersedes:** nothing
- **Related:** ADR-004 (effective dating and immutable calculation), ADR-006 (security/tenancy/audit), ADR-008 (validation gates), ADR-012 (prototype slice), [`docs/REQUIREMENTS.md`](../REQUIREMENTS.md) F03, [`docs/database/DATABASE_SCHEMA.md`](../database/DATABASE_SCHEMA.md) §2.2

## 1. Context

F03 requires effective-dated employment contracts, allowance values, and approved salary changes as the contractual base for later payroll, without computing payroll yet. The report's acceptance criteria are:

- contract start/end dates are validated and overlapping active contracts in the same company are blocked;
- every allowance amount or percentage has an effective date and a source;
- a salary change requires an approver and a reason;
- historical payslips must not change later.

No legal rate, threshold, or allowance amount is verified; all G1–G6 gates remain open. The slice is a non-production prototype with synthetic data only. Three business-rule choices were not explicitly answered by the owner (the question was dismissed), so they are recorded here as prototype defaults for owner review before any pilot data.

## 2. Requirements and constraints

- Tenant isolation on every query, route binding, export, and audit row; cross-tenant access must fail closed.
- Money as integer Rial; percentages as fixed-precision decimal.
- Every allowance value needs `effective_from` and a non-empty `source`.
- Salary changes need a reason and an authorized approver; history is append-only and resolved by effective date, never rewritten.
- No hard-coded legal/tax/insurance rates or legal allowance amounts; demo data must be synthetic and labelled.
- Consistent with the existing Laravel/Blade/RTL stack, policies, FormRequests, service layer, append-only `audit_logs`, and test/Pint/verify workflow.
- The layout pass was complete and frozen; this slice adds screens using existing design-system components without redesigning the shell.

## 3. Alternatives considered

| Decision | Option | Why not chosen (for the prototype) |
|---|---|---|
| Overlap scope | Block overlap only for `active` contracts | Draft and upcoming contracts would allow hidden double-booking; blocking anything except `cancelled` is safer. |
| Overlap scope | Block overlap across the whole company | A person holds one employment relationship; overlap is per employee. |
| Overlap enforcement | Database exclusion constraint | MySQL 8.4 has no portable exclusion constraint for date ranges; service-level check inside a transaction with `lockForUpdate` is used and documented as a prototype concurrency boundary. |
| Salary approver | Any user with `contracts.manage` | `hr` manages contract data but should not self-approve pay; split `contracts.approve` to `owner`. |
| Salary approver | Accountant role | The accountant role is read-only in this prototype; approval rights can be revisited with segregation policy (L14). |
| Allowance values | Seed standard Iranian allowance types/amounts | Would encode unverified legal values and violate the fail-closed rule; types and values are company-defined and synthetic. |
| Allowance calculation | Support `formula` now | The report reserves it, but no safe expression engine or approval exists; reject it with a clear Persian message instead of a fake implementation. |
| Salary history | Overwrite `base_salary_rial` on raise | Destroys historical reproducibility; instead store immutable `salary_changes` and resolve by date. |
| Base salary editing | Allow full edit on contract form | Bypasses reason/approver; base salary is fixed at contract creation and changed only via salary-change workflow. |
| Backdated changes | Allow inserting older salary changes and recalculate later rows | Later rows store `old_base_rial` snapshots that would silently become inconsistent; require a correction workflow that does not exist yet. |
| Allowance type edits | Allow changing code/calc_type/validity | Existing contract values and future payslips must stay explainable; only display name, flags, and source note are editable after creation. |

## 4. Decision

1. **Contracts.** `contracts` stores `company_id`, `employee_id`, `contract_no` (unique per company), `type` (`permanent`, `fixed_term`, `project`, `part_time`), `start_date`, `end_date` (nullable = open-ended), integer `base_salary_rial`, `status` (`draft`, `active`, `ended`, `cancelled`), and `signed_at`. `end_date >= start_date` is validated. Overlap is inclusive of both endpoints checked against every non-cancelled contract of the same employee in the same company; adjacent zero-gap contracts are allowed. The check runs inside a transaction that locks the employee row, then the employee's contract rows with `lockForUpdate`, so concurrent writes for the same employee serialize even when no contract exists yet. A contract update then locks and refreshes its own contract row before range/history checks and audit capture, so it serializes with allowance and salary-change writes and records the committed before-state; the employee-row lock is taken first to preserve lock ordering with contract creation.
2. **Contract range integrity.** Shrinking or moving a contract may not exclude already recorded salary changes or allowance windows; the service rejects such updates with Persian field errors. An open-ended allowance also blocks giving the contract an end date until the allowance window is corrected. Base salary is never changed by contract update.
3. **Allowance types.** `allowance_types` is versioned by `(company_id, code, effective_from)`. `calc_type` supports `fixed` and `percent`; `formula` is rejected explicitly. `taxable` and `insurable` are explicit company flags with no legal default. After creation, `code`, `calc_type`, and the validity window are immutable; name, flags, and `source_note` remain editable.
4. **Contract allowances.** `contract_allowances` stores exactly one of `amount_rial` (integer Rial) or `percent` (decimal 5,2), matching the selected type's `calc_type`. Every row requires `effective_from` and a non-empty `source`. Rows of the same type on one contract may not overlap, and the window must sit inside both the contract and the allowance type's validity window. An open-ended value is only allowed when both the contract and the type are open-ended. The type of an existing value is immutable; a tampered type id is ignored. Unique `(contract_id, allowance_type_id, effective_from)`.
5. **Cancelled contracts.** A cancelled contract refuses new allowance values, allowance-value edits, and new salary changes with a Persian field error (`effective_from` or `effective_date`); existing history remains auditable and no row/audit is created. Other contract fields remain governed by the existing update rules.
6. **Salary changes.** `salary_changes` stores `old_base_rial`, `new_base_rial`, unique `effective_date` per contract, a required `reason`, `approved_by`, and `approved_at`. Only a user with `contracts.approve` (`owner`) can record one. The effective date must be inside the contract range and after the latest already-recorded change (backdated corrections are blocked until a dedicated correction workflow exists). Original `base_salary_rial` and prior rows are never modified or deleted; there are no update/delete routes.
7. **Effective resolution.** `Contract::baseSalaryOn($date)` returns the latest change with `effective_date <= $date`, otherwise the original base. It is used by contract/employee views and the service; no floating-point money is used.
8. **Authorization.** `contracts.view` (owner, hr, accountant), `contracts.manage` (owner, hr), `contracts.approve` (owner), `allowances.view` (owner, hr, accountant), `allowances.manage` (owner, hr). Policies enforce record-level company equality in addition to the global tenant scope. Contract and allowance-type deletes are denied.
9. **Audit.** `contract.created`, `contract.updated`, `contract_allowance.created`, `contract_allowance.updated`, `salary_change.recorded`, `allowance_type.created`, and `allowance_type.updated` write allowlisted payloads to the append-only audit log; no employee PII is included.
10. **Synthetic demo data.** `DemoDataSeeder` creates six synthetic contracts, two synthetic allowance types (`SYN-HOUSING` fixed, `SYN-HARDSHIP` percent), two allowance values, and one salary change, all explicitly labelled «دادهٔ ساختگی نمونه» and not legal values. Seeding is idempotent.

## 5. Consequences

### Benefits

- F03's contractual data model and validations exist with Persian messages, tests, policies, and audit.
- Historical salary values are reproducible by date; existing rows are never rewritten.
- Tenant isolation, role boundaries, and no-delete policies are consistent with earlier slices.
- No unverified legal value entered the database.

### Costs and trade-offs

- Overlap concurrency protection depends on the service transaction and the employee/contract row locks; there is no database exclusion constraint, and no MySQL 8.4 concurrency test has been run. The unique effective-date constraint and row locks are the current backstops.
- Backdated salary corrections and effective-date corrections are blocked rather than half-supported; a dedicated correction workflow is pending.
- Approval is limited to `owner`; segregation of duties (L14) is unresolved.
- Payslip immutability cannot yet be tested end-to-end because payroll runs/payslips (F11+) do not exist; the effective-date resolver and append-only salary history are the contract-side foundation.
- Allowance type immutability means correcting a wrong calculation mode requires creating a new type version with a new code/window rather than editing history.

### Migration impact

Four new tables (`contracts`, `allowance_types`, `contract_allowances`, `salary_changes`) and four factories; no existing table altered. Existing companies/employees keep working; demo seeding adds synthetic rows idempotently.

## 6. Evidence

- `php artisan test` — **50 tests / 209 assertions passed** (includes `tests/Feature/ContractTest.php`: contract create, overlap, zero-gap, cancelled, range validation, tenant isolation, role boundaries, salary history/effective resolution, approval/reason/unique/backdated/range rules, allowance source/mode/overlap/type window/open-ended rejection, allowance type tamper resistance, allowance edit audit, allowance type permissions/immutability).
- `./vendor/bin/pint` — passed.
- `sh scripts/verify` — all local checks passed (50 tests, Pint, dependency audit, local assets).
- MariaDB 11.8.10: four migrations applied, roles re-seeded, `DemoDataSeeder` run twice without duplicate rows.
- Browser pass (Chromium 158 + `playwright-core`, real Apache/MariaDB stack): owner/HR/accountant views, add/edit panels with focus and `Escape`, 0 horizontal overflow on five F03 pages at 390/768/1024/1440 px, 0 console errors; screenshots inspected at desktop and mobile.
- **2026-12-15 hardening (`lane/W1-CONTRACTS-02`):** `php artisan test --compact tests/Feature/ContractTest.php` — **21 tests / 105 assertions passed** (includes new cancelled-contract write rejection and stale-state update audit tests). `php artisan test --compact` — **166 tests / 1,186 assertions passed**. `./vendor/bin/pint --dirty` — passed. SQLite `:memory:` only; MySQL 8.4 concurrency exercise remains pending.
- No legal value was added; all seeded allowances/contracts are labelled synthetic.
- These counts are the F03 record at the time. After ADR-016 (P2-02b), ADR-017 (P2-04 attendance) and ADR-018 (P2-04a administration), the current full suite is **106 tests / 674 assertions** on SQLite and the same suite on a separate MariaDB 11.8.10 test database (non-parity). See ADR-016, ADR-017 and ADR-018.

## 7. Revisit conditions

- Owner confirms or changes the prototype defaults (per-employee overlap, owner-only approval, no legal allowance seed).
- Segregation-of-duties policy (L14) is decided, or accountant approval rights are needed.
- A backdated salary/allowance correction requirement is confirmed; design an append-only correction workflow instead of allowing edits.
- Production increment needs database-level overlap protection or MySQL 8.4 concurrency evidence.
- Payroll runs/payslips are implemented; test that stored payslips resolve contract data from their own snapshots and never change when later salary changes are recorded.
- A legal allowance catalogue is approved by an accountant (G4); then a versioned, sourced rules/allowance seed may replace synthetic demo types.
