# Requirements and Traceability

**Status:** Proposed baseline, derived from `FINAL_REPORT_FA.md`  
**Rule:** No feature is “done” because a screen exists. Acceptance must be evidenced by tests and, where relevant, accountant review.

---

## 1. Traceability chain

Every requirement must keep this chain intact:

```
Report pain ID → Feature ID → Workflow → Screen → Application service
→ Database entity → Permission/policy → Acceptance test → Evidence
```

Feature IDs F01–F24 and pain IDs P01–P25 are preserved from the report. If a report identifier is ambiguous, record the ambiguity rather than renaming it.

## 2. Functional requirements — MVP (F01–F18)

### F01 — Organization setup

- **Module:** Organization.
- **Requirement:** Create one company, at least two branches/organizational units, departments, and positions. Every record carries `company_id`.
- **Acceptance:**
  - a company can be created with a unique national/registration identifier;
  - branches/departments/positions are tenant-scoped;
  - cross-tenant access returns 404/403 without data leakage;
  - deleting an organization entity with financial history is restricted.
- **Primary tables:** `companies`, `branches`, `departments`, `positions`.
- **Prototype status (2026-12-15):** **Partial (prototype, non-production).** Guest self-registration at `/onboarding` creates one company (normalized national ID + registration number), a default `HQ` branch, and an owner user in one transaction, then logs the owner in and records `company.onboarded`. Company `national_id` and `registration_no` are unique. Branches/departments/positions support create/update and are tenant-scoped; cross-tenant access returns 404/403 with tests. Branch/department/position deletes exist but are guarded in application code (referenced employees, child departments, branch departments block deletion with Persian errors and an audited delete on success); the employee/`departments.branch_id` FKs are `nullOnDelete`, so this is not database-enforced history protection. No company delete route exists. **Limits:** national-ID checksum is a structural format check only; no MySQL 8.4 run; gates G1–G6 remain open.

### F02 — Employee file

- **Module:** People.
- **Requirement:** Create and maintain an employee file with encrypted national ID and bank details, insurance number, job/position, dependents, and documents.
- **Acceptance:**
  - duplicate national ID inside a company is blocked using a blind-index hash;
  - invalid format is rejected with a Persian message;
  - raw national ID/bank values never appear in logs, list pages, or audit payloads;
  - employee status transitions are audited.
- **Primary tables:** `employees`, `documents`, `dependents`.
- **Prototype status (2026-12-15):** **Partial (prototype, non-production).** National ID is `Crypt`-encrypted with an HMAC-SHA-256 blind index; 10-digit structural checksum and per-company duplicate checks produce Persian errors; list/show pages expose only the last four digits; audit payloads use allowlists without PII. Bank account and Sheba are encrypted with domain-separated HMAC blind indexes and last-four display; blank updates preserve stored values. Insurance number is normalized and unique per company (8 Latin digits). Dependents (with optional encrypted national ID) and employee documents (private `local` disk, content-detected MIME, authorized download, no public URL) are implemented. Employee status transitions are audited. **Limits:** the national-ID checksum is a structural format check, not identity/legal verification; the formal insurance check-digit rule remains unresolved (`R-1405-017`); no MySQL 8.4 run; gates G1–G6 remain open.

### F03 — Contracts, allowances, salary changes

- **Module:** People.
- **Requirement:** Effective-dated contracts and allowances; approved salary changes; overlapping active contracts blocked.
- **Acceptance:**
  - contract start/end dates are validated; overlap in the same company is blocked;
  - allowance amount/percentage has an effective date and source;
  - a salary change requires an approver and reason;
  - historical payslips do not change when the employee profile changes later.
- **Primary tables:** `contracts`, `allowance_types`, `contract_allowances`, `salary_changes`.
- **Prototype status (2026-12-14):** **Partial, non-production.** Implemented and browser-checked: contract create/edit with Persian start/end validation; per-employee overlap blocked for every non-cancelled contract (adjacent zero-gap contracts allowed); contract base salary fixed at creation; effective-dated salary changes with approver (`owner`), reason, unique date per contract, forward-only dates, and append-only history; `Contract::baseSalaryOn()` effective resolution; company-defined allowance types and contract allowance values with `effective_from` + required `source`; fixed/percent modes only (`formula` rejected); type and window immutability; tenant isolation, policies, and allowlisted audit for all seven actions. **Not done:** payslips/payroll runs do not exist, so “historical payslips do not change” is not yet end-to-end testable; backdated corrections, database-level overlap constraints, and legal allowance catalogues are absent. Decisions and trade-offs: [`decisions/ADR-015-contracts-and-effective-dated-pay.md`](decisions/ADR-015-contracts-and-effective-dated-pay.md).

### F04 — Attendance import

- **Module:** Integrations / Time.
- **Requirement:** Import Excel/CSV attendance with column mapping, preview, row-level errors, duplicate-file detection, and idempotent commit.
- **Acceptance:**
  - a 250-row file produces per-row errors without silently saving bad rows;
  - duplicate file hash is warned before commit;
  - unmatched employee identifiers are listed, not dropped;
  - formula/CSV-injection payloads are neutralized in previews and exports.
- **Primary tables:** `attendance_import_batches`, `attendance_punches`.
- **Prototype status (2026-12-15):** **Partial, non-production.** CSV-only import with a strict `employee_no,work_date,check_in,check_out` header, UTF-8/BOM handling, 2 MB/5,000-row limits, Jalali dates, Persian/Latin digits, per-row Persian errors, all-or-nothing row inserts, exact file-byte SHA-256 rejection, and punch-level semantic dedupe. A 250-row file is tested with row-level accounting. Unmatched employee numbers become pending punches in a correction queue rather than being dropped. Overnight shifts (`check_out < check_in`) store the out punch on the next local day. W1-IMPORT-01 (2026-12-15) adds a CSV mapping/preview step: any unique headers can be mapped to the four canonical fields, up to 50 sample rows and row errors are shown in a Persian RTL preview, duplicate punch signatures and out-of-period/invalid rows are flagged with data-row line numbers, and the preview is stored on private local storage for at most 24 hours. Commit validates the mapping and delegates to the existing transactional import service; previews are audited as `attendance.import_previewed`; `attendance.view` can view a preview (accountant read-only) while `attendance.manage` uploads/commits; preview POSTs are limited to 10/minute per user. **Not done:** Excel/column mapping for XLSX (blocked on W1-ENV-01/W1-IMPORT-02); scheduled purge of expired preview files (expiry is enforced/cleaned on access); formula-injection neutralization in future exports (previews do not evaluate formulas and there is no export yet). Decisions: [`decisions/ADR-017-attendance-import-periods-and-preflight.md`](decisions/ADR-017-attendance-import-periods-and-preflight.md), [`decisions/ADR-018-attendance-administration.md`](decisions/ADR-018-attendance-administration.md).

### F05 — Attendance records and exceptions

- **Module:** Time.
- **Requirement:** Consolidate punches into attendance days; record basic leave entries; show missing punches, orphans, and pending corrections. Full leave workflow/balances are V2 (F22).
- **Acceptance:**
  - `employee_id + work_date` is unique;
  - a day with incomplete punches is flagged, not guessed;
  - imported vs manual records are distinguishable;
  - basic leave entry records type/date/approval and flows into payroll;
  - totals used by payroll are visible before calculation.
- **Primary tables:** `attendance_days`, `attendance_punches`, `leave_types`, `leave_entries`.
- **Prototype status (2026-12-15):** **Partial, non-production.** Accepted punches are aggregated into `attendance_days` per employee/workday; a day is `complete` only with an in/out pair in the correct order, otherwise `incomplete`; aggregate rows are rebuilt after import/resolution/void and deleted when no accepted punches remain. A human correction for first-in/last-out is preserved through later imports and batch void. Pending punches and unknown employees are visible in the correction queue. The period page paginates days at 50. Basic company leave types and entry records now exist (`W1-LEAVE-01`, 2026-12-15): a type defaults to `paid_status = unspecified`, entries calculate stored `working_days` from the company workweek and holidays, block overlapping pending/approved entries per employee, and move through pending → approved/rejected/cancelled with audit. **Not done:** coupling leave to attendance punches or payroll totals, leave balances/entitlements, imported-vs-manual distinction (all current records are imported), and F22's full workflow/balances. Company holidays and the workweek are not yet wired into attendance or payroll totals. See ADR-018.

### F06 — Attendance correction

- **Module:** Time.
- **Requirement:** Correct attendance with a mandatory reason and an immutable audit entry.
- **Acceptance:**
  - reason is required;
  - before/after values are recorded;
  - correction is blocked after the payroll run is locked;
  - corrected values flow into a new calculation version, not a locked run.
- **Primary tables:** `attendance_days`, `audit_logs`.
- **Prototype status (2026-12-14):** **Partial, non-production.** Pending punches can be assigned to a same-company employee or excluded; both require a non-empty reason, are refused after a closed period or on an already-resolved row, rebuild the affected day, and write an append-only `attendance.punch_resolved` audit entry with before/after values and actor. Accepted days can be corrected with a 5–200 character reason: each correction is an append-only `attendance_day_corrections` row, the day points at the latest correction, later imports update only the punch count, and `attendance.day_corrected` records before/after values. A wrong import batch can be voided (no delete) with a reason: the batch and its punches stay stored but are excluded from preflight/pending/aggregation, and affected days are rebuilt. Pending punches inside a voided batch cannot be resolved. Period close is refused while attendance preflight is blocked; reopening requires a reason. Import is limited to 10/minute per user, pending resolution to 30/minute, and administrative writes (period create/close/reopen, batch void, day correction) to 20/minute. **Not done:** individual-punch or bulk correction, correction reversal, batch restore/supersede, and payroll-lock enforcement (no payroll run exists); the period `open` status is the current guard. See ADR-017 and ADR-018.

### F07 — Jalali pay period

- **Module:** Payroll.
- **Requirement:** Create a Jalali year/month pay period with correct month length, holidays, and working days; duplicate periods blocked.
- **Acceptance:**
  - 29/30/31-day months handled, including leap years;
  - official holidays configurable per company/year;
  - `UNIQUE(company_id, year_jalali, month_jalali)`;
  - period stores both Jalali labels and Gregorian boundaries.
- **Primary tables:** `pay_periods`, `holidays` (proposed addition).
- **Prototype status (2026-12-14):** **Partial, non-production.** A company-scoped Jalali year/month period is created with Gregorian `start_date`/`end_date` derived from `Jalali::monthBounds()` (Verta), correct 29/30/31-day lengths and Esfand leap-year behavior; `UNIQUE(company_id, year_jalali, month_jalali)` blocks duplicates; `open`/`closed` status exists and imports/resolutions/void/correction check it. Close is audited, requires `attendance.manage`, and is refused while attendance preflight is blocked; reopen is audited and requires a reason. **Not done:** statutory/calendar configurability (no official holiday source is loaded), payroll-run locking, and wiring the working-day count into attendance/payroll totals. Company holidays, the seven-day workweek and `App\Services\Time\WorkingDayCalculator` exist (W1-HOLIDAY-01, 2026-12-15). This is an attendance-period lock, not a payroll lock. See ADR-017 and ADR-018.

### F08 — Versioned rule pack

- **Module:** Rules.
- **Requirement:** Store rates, thresholds, ceilings, exemptions, brackets, and insurance components in effective-dated packs with source references and checksums.
- **Acceptance:**
  - no legal rate/ceiling/formula hard-coded in PHP, Blade, or config;
  - resolver selects by payroll period, not “latest row”;
  - overlapping active packs or missing packs fail closed;
  - pack activation is permission-controlled and audited;
  - checksum detects unauthorized changes.
- **Primary tables:** `rule_packs`, `rule_values`, `tax_brackets`, `insurance_rates`.
- **Prototype status (2026-12-15):** **Partial, non-production.** `rule_packs`/`rule_values` store effective-dated, typed values with a canonical checksum, source/sign-off metadata and a synthetic flag. The resolver selects a company pack over a global pack for a date, refuses overlapping approved ranges, missing packs, and synthetic packs outside `local`/`testing`. The seeded packs are obviously fake and are not registered in `DatabaseSeeder`. **Not done:** admin/approval HTTP flow, `tax_brackets`/`insurance_rates` tables, any real legal value, and G4 review. See W1-RULES-01.

### F09 — Basis confirmation

- **Module:** Rules.
- **Requirement:** On first use and on ambiguity, show every legal basis with source and rial impact; require an explicit, audited choice.
- **Acceptance:**
  - housing 30,000,000 vs 9,000,000 is shown side by side when unresolved;
  - insurance total 30% vs 33% is an explicit `list_total_basis`;
  - pending-notification bonus is not applied silently;
  - no hidden default exists in code or database seed.
- **Primary tables:** `rule_packs`, `audit_logs`, company settings.

### F10 — Preflight

- **Module:** Payroll.
- **Requirement:** Blocking errors prevent calculation/export; warnings are visible with reasons and entity links.
- **Acceptance:**
  - active contract missing, duplicate national ID, invalid insurance number, missing attendance, duplicate period, and no active rule pack are blocking;
  - each issue has a stable code, Persian message, and entity reference;
  - export cannot proceed while a blocking issue exists;
  - warnings require acknowledgment, not silent dismissal.
- **Primary tables:** `payroll_runs` (preflight result), `statutory_filings`.

### F11 — Payroll calculation

- **Module:** Payroll.
- **Requirement:** Calculate payroll from a resolved input and an immutable rule-pack snapshot; persist itemized lines with rule references and a reproducible hash.
- **Acceptance:**
  - 20 golden cases match accountant-approved expected values with zero unexplained difference;
  - money is integer rials; rounding policy is explicit;
  - same input + same pack yields the same calculation hash;
  - employer/employee insurance components and tax brackets are itemized;
  - calculation never reads “latest” mutable values.
- **Primary tables:** `payroll_items`, `payroll_item_lines`, `payroll_runs`.

### F12 — Review, approval, lock

- **Module:** Payroll.
- **Requirement:** Review variances, joiners/leavers, negative net, insurance ceiling, and payslip/list differences; approve with authorization; lock immutably.
- **Acceptance:**
  - approval re-checks run status/version and writes an audit record;
  - approved/locked runs reject edits;
  - correction creates a new run (`run_no + 1`, `supersedes_run_id`) or an adjustment;
  - no delete path exists for approved runs.
- **Primary tables:** `payroll_runs`, `payroll_adjustments`, `audit_logs`.

### F13 — Payslip

- **Module:** Payroll / Reporting.
- **Requirement:** Produce a Persian A4 payslip per employee and a batch print for up to 250 employees; totals reconcile with payroll items.
- **Acceptance:**
  - earnings − deductions − statutory = net, with no unexplained rounding gap;
  - employee/company snapshot data is used, not live profile data;
  - A4 print does not split an employee's totals;
  - 250 payslips print without broken layout;
  - only authorized users can view/print others' payslips.
- **Primary tables:** `payroll_items`, `payroll_item_lines` (with snapshot columns).

### F14 — Insurance list

- **Module:** Statutory.
- **Requirement:** Build the monthly insurance list with expected columns, preflight known error codes, and a versioned export.
- **Acceptance:**
  - required identity/contract/insurance fields are validated before export;
  - known error codes are reported with row references;
  - no claim of portal acceptance until a real accepted file is tested;
  - export is authorized, audited, and checksummed.
- **Primary tables:** `statutory_filings`, `filing_errors`.

### F15 — Payroll tax

- **Module:** Statutory / Reporting.
- **Requirement:** Calculate monthly tax with effective-dated exemption and brackets; produce monthly/annual reports.
- **Acceptance:**
  - tax total matches accountant-approved golden cases;
  - bracket boundaries are tested (below/at/above);
  - exemption is applied by rule pack, not a constant;
  - annual report reconciles with monthly filings.
- **Primary tables:** `rule_values`, `tax_brackets`, `statutory_filings`.

### F16 — Roles, permissions, audit

- **Module:** Identity / Shared.
- **Requirement:** Server-side RBAC with record-level policies and an append-only audit log for sensitive changes and approvals.
- **Acceptance:**
  - every route/action is authorized server-side;
  - cross-tenant and IDOR attempts are denied;
  - audit entries include actor, action, entity, before/after (redacted), reason, request ID, timestamp;
  - application code has no update/delete path for audit rows.
- **Primary tables:** `users`, `roles`, `permissions`, `model_has_roles`, `role_has_permissions`, `audit_logs`.
- **Prototype status (2026-12-14):** **Partial.** Existing routes use server-side permission/policy checks; cross-tenant and role-denial paths are tested; `audit_logs` is append-only with no update/delete route. P2-02b added owner-only user administration (`users.view`/`users.manage`), a read-only `accountant` audit role (`audit.view`, no write permissions), self/last-active-owner protection, immediate session revocation on suspension/password reset, and credential-free audit entries. Time-boxed support access, user edit/role-change/delete, admin-initiated password reset, and redaction review for every future entity are **not** done. See ADR-016.

### F17 — Backup and restore

- **Module:** Operations.
- **Requirement:** Encrypted backup of database and private files; tested restore; export of employee/contract/run data.
- **Acceptance:**
  - restore is exercised before pilot and at least quarterly;
  - backup is outside the web root and access-controlled;
  - failure raises an operator notification;
  - restore does not silently drop audit history.
- **Primary tables:** storage + `audit_logs` (no domain table required).

### F18 — Deadlines and penalty visibility

- **Module:** Statutory / Notifications.
- **Requirement:** Show statutory due dates, warnings, and a penalty scenario on the dashboard; notify responsible roles.
- **Acceptance:**
  - due dates come from effective-dated rules/calendar, not hard-coded UI;
  - warnings distinguish “due soon” from “overdue” with text + icon;
  - notification recipients are permission-scoped;
  - a missed deadline shows an estimated penalty scenario clearly labelled as an estimate.
- **Primary tables:** `notifications`, `rule_values`.

## 3. V2 requirements (F19–F24)

| ID | Feature | Why deferred |
|---|---|---|
| F19 | Employee self-service PWA | Not the primary buyer; wait for calculation stability and security review |
| F20 | Attendance-device adapter | Requires real device/file samples and field testing |
| F21 | Accounting journal export | Requires customer chart-of-accounts mapping |
| F22 | Leave workflow and balances | Full workflow/balances; basic `leave_entries` are already MVP (F05) |
| F23 | Lightweight performance review | Weak SME purchase priority; scope creep risk |
| F24 | Management dashboard | After data cleanliness and statutory reports stabilize |

## 4. Non-functional requirements

| ID | Area | Requirement |
|---|---|---|
| NFR-01 | Money | Integer rials (`BIGINT UNSIGNED`); no float/double; percentages `DECIMAL(7,4)` |
| NFR-02 | Dates | Gregorian storage; Jalali presentation; period stores both; UTC timestamps |
| NFR-03 | Rules | Effective-dated; resolved by payroll period; immutable after activation |
| NFR-04 | Immutability | Approved runs/statutory records immutable; corrections versioned |
| NFR-05 | Audit | Append-only sensitive-change log; no update/delete path |
| NFR-06 | Tenancy | `company_id` on every operational row; enforced in queries/jobs/exports/policies |
| NFR-07 | Privacy | Encrypt national ID/bank; blind index for exact search; no PII in logs |
| NFR-08 | Performance | 250 employees × 12 months × ~100 lines ≈ 300k lines/year with indexed queries |
| NFR-09 | Concurrency | Per-employee transaction; optimistic run version; approval re-check |
| NFR-10 | Availability | Single-server MVP with tested backup/restore; no false HA claim |
| NFR-11 | Accessibility | WCAG 2.2 AA target; keyboard, focus, labels, errors, contrast, 320px reflow, 200% zoom |
| NFR-12 | RTL | `dir="rtl"`; logical CSS properties; mixed-direction text handled |
| NFR-13 | Localization | Persian UI, Jalali dates, explicit rial/toman labels; Latin digits in machine exports |
| NFR-14 | Offline/on-prem | Local assets; no runtime CDN |
| NFR-15 | Browsers | Current Chrome/Edge/Firefox/Safari; no IE11 |
| NFR-16 | Security | See `SECURITY.md`; server-side authz, CSRF, validation, encryption, audit |
| NFR-17 | Maintainability | Modular monolith; small services; no hard-coded legal values |
| NFR-18 | Testability | Domain logic pure; golden cases; reproducible calculation hash |
| NFR-19 | Observability | Correlation IDs; health checks; no sensitive values in logs |
| NFR-20 | Deployability | Apache + PHP-FPM + MySQL on VPS/on-prem; no Docker requirement |

## 5. Roles and permissions (baseline)

| Capability | Owner | Accountant | HR/admin | Employee | Support |
|---|---:|---:|---:|---:|---:|
| Company settings | write | read | read | — | consented, audited |
| Employee file | read | write | write | own only (V2) | consented, audited |
| Contracts/salary | approve | write draft | limited | own (V2) | no |
| Attendance import/correct | read | write | write | — | no |
| Rule pack activation | approve | propose | — | — | no |
| Calculate payroll | — | run | — | — | no |
| Approve/lock payroll | approve | configurable | — | — | no |
| Payslips (all) | read | read | limited | own (V2) | consented |
| Insurance/tax export | read | write | — | — | no |
| Audit log | read | read | — | — | read (own actions) |
| Backup/restore | approve | — | — | — | operations only |

Hiding a menu is not authorization. Every capability is enforced by policy/ability on the server.

> **Prototype divergence (2026-12-14):** the implemented `accountant` role is strictly read-only across current screens (`organization.view`, `employees.view`, `contracts.view`, `allowances.view`, `audit.view`); it has no write or approval capability. `owner` alone has `users.view`/`users.manage` and `contracts.approve`. The wider capability matrix above describes the intended product and remains subject to the unresolved segregation-of-duties decision (L14).

## 6. Open requirement questions

These must not be guessed; they require owner/accountant decisions:

1. Exact payroll formula specification and interpretation of each 1405 rule.
2. Housing allowance basis and insurance total basis defaults.
3. Mehr 1405 bonus application date after official notification.
4. National ID / insurance number validation rules and vectors.
5. Workweek, holidays, and Friday/overtime treatment per company.
6. Bank payment file format.
7. Reconciliation export vs formal accounting journal (F21 is V2).
8. Negative net pay: warning vs blocking.
9. Segregation of duties for approval.
10. Data retention and deletion policy.
11. Support access and consent mechanism.
12. PHP 8.4 vs 8.5 before production.
13. Dev environment choice.
14. CI provider and MySQL 8.4 service availability.
15. Pricing/pilot terms (G6).

## 7. Acceptance evidence rule

A requirement is complete only when:

- the acceptance criteria are demonstrated;
- automated tests exist and were run (or the absence is explicitly reported);
- authorization and tenant isolation were checked;
- accessibility was checked for user-facing flows;
- documentation and handoff were updated;
- no gate or legal rule is claimed passed without evidence.

See [`testing/TEST_STRATEGY.md`](testing/TEST_STRATEGY.md).
