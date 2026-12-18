# Database Schema

**Status:** Partially implemented (prototype, 2026-12-15). Migrations exist for `companies`, `branches`, `departments`, `positions`, `employees` (including encrypted bank/Sheba details), `dependents`, `documents`, the user tenant scope, `audit_logs`, spatie RBAC tables, `contracts`, `allowance_types`, `contract_allowances`, `salary_changes`, `pay_periods`, `attendance_import_batches`, `attendance_punches`, `attendance_days`, `attendance_day_corrections`, `attendance_import_previews`, `rule_packs`, `rule_values`, `holidays`, `workweek_days`, `leave_types`, and `leave_entries`. P2-02b added no domain migration: password reset and session revocation use the existing framework `password_reset_tokens` and `sessions` tables. All other domain tables remain design-only.
**Database:** Target MySQL 8.4 LTS, InnoDB, `utf8mb4`. Local prototype runs on MariaDB 11.8.10; tests use SQLite by default. A separate MariaDB 11.8.10 test database passed with 36 tables and 19 migrations after W1-IMPORT-01; the W1-PEOPLE-01 schema (38 tables and 24 migrations, including framework/RBAC tables; 24 application-domain tables plus `users`, 5 spatie RBAC, and 8 framework tables) is verified on fresh SQLite only and has **not** been rerun on MariaDB. Neither is MySQL 8.4 evidence; see [`../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md), [`../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md), and [`../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md`](../validation/P2-04A_ATTENDANCE_ADMIN_EVIDENCE_2026-12-14.md).
**Source:** Report's 35-table model plus documented refinements (ADR-003)

---

## 1. Conventions

| Topic | Convention |
|---|---|
| Keys | `BIGINT UNSIGNED` auto-increment primary keys; natural keys as unique constraints |
| Money | `BIGINT UNSIGNED` rials; never `FLOAT`/`DOUBLE`; signed only where a delta can be negative |
| Percentages | `DECIMAL(7,4)` (e.g. 0.2300) |
| Dates | `DATE` for business dates; `DATETIME(6)` UTC for timestamps |
| Effective dating | `effective_from`, `effective_to` (nullable = open); resolve by payroll period |
| Tenancy | `company_id` on every operational table; composite indexes lead with it |
| Soft delete | Only where legally/operationally safe; never for financial history |
| FKs | `RESTRICT` for legal/financial history; `SET NULL` for user references |
| Charset | `utf8mb4_unicode_ci` (or `utf8mb4_0900_ai_ci` where appropriate) |
| Naming | snake_case plural tables; `*_id` FKs; `*_at` timestamps |

## 2. Table catalog (35 report-aligned tables + refinements)

The 35 report-aligned tables include two 1:1 RBAC substitutions (`role_permissions`/`user_roles` → spatie pivots). `holidays` and `rule_sources` are additive refinements; framework tables are excluded from the count. The catalog below contains 37 domain design tables: 35 report-aligned + 2 additive refinements. The prototype additionally implements `attendance_day_corrections` (append-only evidence for human day corrections) and `attendance_import_previews` (expiring CSV mapping/sample/error preview records), so the current schema has 39 domain design entries; neither is part of the report's original design list. Of these, 24 application-domain tables exist in the prototype migrations (plus `users`, 5 spatie RBAC tables, and 8 framework tables; 38 tables total).

### 2.1 Organization and identity

| Table | Purpose | Key columns / constraints |
|---|---|---|
| `companies` | Tenant root | `name`, `national_id`, `registration_no`, `insurance_no?`, `tax_no?`, `housing_basis?` (`wage_table_30m`/`ss_circular_9m`/`custom`), `housing_custom_rial?`, `insurance_total_basis?` (30/33), `rounding_policy?` (`line_half_up`/`total_half_up`), `workweek` (JSON), `timezone`, `status`; `UNIQUE(national_id)`, `UNIQUE(registration_no)`; created through guest `/onboarding` with a default `HQ` branch and owner user; basis fields stay null until explicitly confirmed and audited |
| `branches` | Company locations | `company_id`, `name`, `code`, `insurance_no?`, `address`; `UNIQUE(company_id, code)` |
| `departments` | Org units | `company_id`, `branch_id?`, `name`, `parent_id?`; `UNIQUE(company_id, name, parent_id)` |
| `positions` | Job titles | `company_id`, `title`, `code`; `UNIQUE(company_id, code)` |
| `users` | Login accounts | `company_id`, `employee_id?`, `name`, `email` (normalized lowercase), `password`, `status` (`active`/`suspended`), `last_login_at`; `UNIQUE(email)`; no delete route; owner user administration is create/list/deactivate/activate only and audits `user.created`/`user.deactivated`/`user.activated` |
| `roles` | RBAC roles | spatie table; `company_id?` if per-tenant roles are enabled |
| `permissions` | RBAC permissions | spatie table |
| `model_has_roles` | User-role pivot | spatie standard |
| `role_has_permissions` | Role-permission pivot | spatie standard |
| `audit_logs` | Append-only sensitive events | `company_id`, `user_id?`, `action`, `entity_type`, `entity_id`, `before_json`, `after_json`, `reason`, `request_id`, `ip`, `created_at`; indexes `(company_id, created_at)`, `(entity_type, entity_id)`; no update/delete path |

### 2.2 People

| Table | Purpose | Key columns / constraints |
|---|---|---|
| `employees` | Employee master | **Implemented prototype:** `company_id`, `employee_no`, `first_name`, `last_name`, `national_id_encrypted`, `national_id_hash`, `national_id_last4`, `insurance_number`, `birth_date`, `hire_date`, `termination_date?`, `status`, `branch_id?`, `department_id?`, `position_id?`, bank fields `bank_name?`, `bank_account_encrypted?`, `bank_account_hash?`, `bank_account_last4?`, `sheba_encrypted?`, `sheba_hash?`, `sheba_last4?`; `UNIQUE(company_id, employee_no)`, `UNIQUE(company_id, national_id_hash)`, `UNIQUE(company_id, insurance_number)`, indexes `(company_id, status)`, `(company_id, bank_account_hash)`, `(company_id, sheba_hash)` |
| `documents` | Employee files/metadata | **Implemented prototype:** `company_id`, `employee_id` (both FKs restrict), `uploaded_by?` (null on delete), `type` (`contract`/`id_card`/`education`/`insurance`/`other`), `title?`, `original_name` (display-sanitized), `mime_type` (content-detected), `size_bytes`, `path` (private `local` disk `employee-documents/{company_id}/{uuid}.{ext}`), `file_hash`, timestamps; indexes `(company_id, employee_id)`, `(company_id, file_hash)`; no public URL; downloads require authorization |
| `dependents` | Family/insurance dependents | **Implemented prototype:** `company_id`, `employee_id` (both FKs restrict), `name`, `relation` (`child`/`spouse`/`parent`/`other`), `national_id_encrypted?`, `national_id_hash?`, `national_id_last4?`, `birth_date?`, `is_insured` (default false), timestamps; indexes `(employee_id)`, `(company_id, national_id_hash)` |
| `contracts` | Employment contracts | `company_id`, `employee_id`, `contract_no`, `type`, `start_date`, `end_date?`, `base_salary_rial`, `status`, `signed_at?`; `UNIQUE(company_id, contract_no)`; index `(company_id, employee_id, start_date, end_date)`; overlap blocked in the service for non-cancelled rows inside a row-locking transaction (no MySQL exclusion constraint) |
| `allowance_types` | Allowance definitions | `company_id`, `code`, `name`, `calc_type` (`fixed`/`percent`/`formula`), `taxable`, `insurable`, `source_note`, `effective_from`, `effective_to?`; `UNIQUE(company_id, code, effective_from)`; prototype accepts `fixed`/`percent` only and rejects `formula` |
| `contract_allowances` | Employee allowance values | `company_id`, `contract_id`, `allowance_type_id`, `amount_rial?`, `percent?`, `effective_from`, `effective_to?`, `source`; exactly one of amount/percent matching the type; `UNIQUE(contract_id, allowance_type_id, effective_from)` |
| `salary_changes` | Effective-dated salary history | `company_id`, `employee_id`, `contract_id`, `old_base_rial`, `new_base_rial`, `effective_date`, `reason`, `approved_by`, `approved_at`; `UNIQUE(contract_id, effective_date)`; index `(company_id, employee_id, effective_date)`; append-only |

### 2.3 Time and attendance

| Table | Purpose | Key columns / constraints |
|---|---|---|
| `attendance_import_batches` | Import audit | **Implemented prototype:** `company_id`, `pay_period_id`, `imported_by?`, `original_name`, `file_hash` (SHA-256 of exact bytes), `total_rows`, `accepted_rows`, `rejected_rows`, `pending_rows`, `errors_json`, `voided_at?`, `voided_by?`, `void_reason?`, timestamps; `UNIQUE(company_id, file_hash)`; index `attendance_batches_period_created_index (company_id, pay_period_id, created_at)` and `attendance_batches_period_voided_index (company_id, pay_period_id, voided_at)`; no delete path; void keeps the batch and its punches as historical evidence |
| `attendance_punches` | Raw punches | **Implemented prototype:** `company_id`, `attendance_import_batch_id`, `employee_id?` (null for pending/excluded), `employee_no_raw`, `work_date` (company-local Gregorian), `punch_at` (canonical UTC), `direction` (`in`/`out`), `source_hash`, `status` (`accepted`/`pending`/`excluded`), `row_number`, `resolved_by?`, `resolved_at?`, `resolution_reason?`; `UNIQUE(company_id, source_hash)`, `UNIQUE(employee_id, punch_at, direction)`, indexes `(company_id, work_date, employee_id)`, `(company_id, status)`; no delete path; punches in a voided batch remain stored but cannot be resolved |
| `attendance_days` | Derived daily aggregate | **Implemented prototype:** `company_id`, `employee_id`, `work_date`, `first_in_at?`, `last_out_at?`, `punch_count`, `status` (`complete`/`incomplete`), `attendance_day_correction_id?` (latest correction, `RESTRICT` FK); `UNIQUE(employee_id, work_date)`, index `(company_id, work_date, status)`; rebuilt from active accepted punches; corrected first-in/last-out are preserved through rebuilds; worked/overtime/night/leave minutes are not implemented |
| `attendance_day_corrections` | Append-only human corrections | **Implemented prototype:** `company_id`, `employee_id`, `work_date`, `first_in_at`, `last_out_at` (UTC instants), `reason` (5–200 chars), `corrected_by?`, timestamps; index `(company_id, employee_id, work_date, created_at)`; no update/delete path |
| `attendance_import_previews` | Expiring CSV previews | **Implemented prototype:** `company_id`, `pay_period_id`, `user_id` (FK restrict), `original_name` (display-sanitized; max 191), `stored_path` (private `local` disk, `import-previews/<random>.csv`), `file_hash` (SHA-256 of exact uploaded bytes), `headers_json`, `mapping_json`, `sample_rows_json` (≤50 rows, only `cells` keys stored), `row_errors_json`, `total_rows`, `error_count` (default 0), `expires_at` (24h from upload), timestamps; indexes `(company_id, expires_at)` and `(company_id, pay_period_id)`; row and stored file are deleted after successful commit or on expired access (410); no separate delete route |
| `leave_types` | Leave definitions (MVP) | **Implemented prototype:** `company_id` (FK restrict), `name_fa`, `code`, `paid_status` (`paid`/`unpaid`/`unspecified`, default `unspecified`), `requires_approval` (default true), `is_active` (default true), timestamps; `UNIQUE(company_id, code)`; no entitlement, balance or legal paid/unpaid rule is assumed |
| `leave_entries` | Basic leave records (MVP) | **Implemented prototype:** `company_id`, `employee_id`, `leave_type_id` (FK restrict), `starts_on`, `ends_on`, `working_days` unsigned smallint, `status` (`pending`/`approved`/`rejected`/`cancelled`, default `pending`), `reason` nullable text, `decided_by?` nullable users FK, `decided_at?` nullable timestamp, timestamps; indexes `(company_id, employee_id, starts_on)`, `(company_id, status)`; working days stored as calculated, overlap/decision invariants enforced in the service; no attendance-punch coupling yet |
| `holidays` | Company holidays | **Implemented prototype:** `company_id` (non-null; per-company calendar), `holiday_date` (date), `title_fa` (191), `is_synthetic` (default true), `source_reference?`; `UNIQUE(company_id, holiday_date)`, index `(company_id, holiday_date)`; hard delete with an audit snapshot; no official/national calendar is seeded |
| `workweek_days` | Company workweek | **Implemented prototype:** `company_id`, `weekday` unsigned tinyint (`0 = شنبه … 6 = جمعه`), `is_working`; `UNIQUE(company_id, weekday)`; all seven rows are rewritten when the workweek is saved; no effective dating yet |

### 2.4 Payroll

| Table | Purpose | Key columns / constraints |
|---|---|---|
| `pay_periods` | Jalali month | **Implemented prototype:** `company_id`, `year_jalali`, `month_jalali`, `start_date`, `end_date` (Gregorian bounds from Verta), `status` (`open`/`closed`; audited close/reopen); `UNIQUE(company_id, year_jalali, month_jalali)`, index `(company_id, start_date, end_date)`; planned `working_days` is not implemented |
| `payroll_runs` | Calculation version | `company_id`, `pay_period_id`, `run_no`, `status`, `version`, `rule_pack_id`, `rule_pack_checksum`, `input_snapshot` (JSON), `calculation_hash`, `totals_json`, `calculated_by`, `approved_by?`, `approved_at?`, `locked_at?`, `supersedes_run_id?`, `rejection_reason?`; `UNIQUE(pay_period_id, run_no)`; index `(company_id, status)` |
| `payroll_items` | One per employee/run | `company_id`, `payroll_run_id`, `employee_id`, `employee_snapshot` (JSON: name, national ID hash, insurance no, position, branch), `gross_rial`, `deductions_rial`, `net_rial`, `employer_cost_rial`, `rounding_remainder_rial`, `status`; `UNIQUE(payroll_run_id, employee_id)` |
| `payroll_item_lines` | Itemized earning/deduction | `company_id`, `payroll_item_id`, `rule_value_id?`, `kind` (`earning`/`deduction`/`employer`/`tax`/`insurance`), `rule_key`, `description`, `quantity`, `unit`, `rate`, `amount_rial`, `rounding_remainder`, `sort_order`; index `(payroll_item_id, kind)` |
| `payroll_adjustments` | Current-period corrections | `company_id`, `employee_id`, `source_run_id?`, `target_period_id`, `amount_rial` (signed), `reason`, `created_by`, `approved_by`, `approved_at`, `status` |
| `payment_batches` | Payment/reconciliation extract | `company_id`, `pay_period_id`, `payroll_run_id`, `file_path`, `file_hash`, `status`, `exported_by` |

### 2.5 Rules

| Table | Purpose | Key columns / constraints |
|---|---|---|
| `rule_packs` | Versioned rule pack | **Implemented prototype:** `company_id?` (null = global; company pack wins), `code`, `title_fa`, `effective_from`, `effective_to?`, `status` (`draft`/`approved`/`retired`), `is_synthetic` (default true), `source_note?`, `checksum` (char 64, canonical SHA-256), `approved_by_name?`, `approved_at?`, `approval_reference?` (external sign-off metadata; not G4), timestamps; `UNIQUE(company_id, code, effective_from)`, index `(company_id, status, effective_from)` |
| `rule_values` | Scalar rules | **Implemented prototype:** `rule_pack_id` (FK cascade), `key`, `value_type` (`int`/`decimal`/`bool`/`string`/`date`/`json`), exactly one typed column (`value_int`, `value_decimal(18,6)`, `value_bool`, `value_text`; integer Rial money, no floats), `unit?`, `source_reference?`, timestamps; `UNIQUE(rule_pack_id, key)`; checksum recomputed on model events |
| `tax_brackets` | Progressive brackets | `rule_pack_id`, `order_no`, `lower_bound_rial`, `upper_bound_rial?`, `rate`, `effective_from`; `CHECK(lower_bound < upper_bound)`, `UNIQUE(rule_pack_id, order_no)` |
| `insurance_rates` | Employee/employer components | `rule_pack_id`, `component_code` (`employee_7`, `employer_20`, `government_3`, `unemployment_3`, etc.), `rate`, `effective_from`; `UNIQUE(rule_pack_id, component_code, effective_from)` |
| `rule_sources` | Source register (refinement) | `id`, `title`, `issuer`, `reference`, `url?`, `published_at?`, `retrieved_at`, `notes` |

### 2.6 Statutory and notifications

| Table | Purpose | Key columns / constraints |
|---|---|---|
| `statutory_filings` | Insurance/tax filing | `company_id`, `pay_period_id`, `payroll_run_id?`, `type` (`insurance`/`tax`), `status`, `version`, `file_path?`, `file_hash?`, `exported_by?`, `exported_at?`, `submitted_at?`, `response_note?`; `UNIQUE(company_id, pay_period_id, type, version)` |
| `filing_errors` | Preflight/submission issues | `company_id`, `statutory_filing_id`, `code`, `severity`, `message`, `employee_id?`, `row_ref?`, `resolved_at?` |
| `notifications` | In-app notices | `company_id`, `user_id?`, `type`, `title`, `body`, `due_at?`, `read_at?`, `severity`; index `(company_id, user_id, read_at)` |

### 2.7 Framework tables (not counted in the 35 report-aligned tables)

`sessions`, `jobs`, `failed_jobs`, `job_batches`, `cache`, `cache_locks`, `password_reset_tokens`, `migrations`. These are runtime infrastructure, not domain tables.

## 3. Refinements to the report's model (ADR-003)

The report's 35 tables are preserved as a domain model, including `leave_types` and `leave_entries` for basic MVP leave entry. `role_permissions` and `user_roles` are replaced 1:1 by spatie's `role_has_permissions` and `model_has_roles`; the logical model is unchanged. The following are additive refinements:

| Refinement | Reason |
|---|---|
| Add `holidays` | F07 requires variable holidays; the 35-table list omits them |
| Add `rule_sources` | Source traceability for rule values beyond free-text notes |
| Add explicit basis fields to `companies` (`housing_basis`, `insurance_total_basis`, `rounding_policy`) | No hidden defaults for legal ambiguities; choices are per company and audited |
| Add `companies.workweek` or `company_calendars` | Workweek is unspecified; must be configurable/auditable |
| Snapshot columns on `payroll_items` | Payslips must not change when profile data changes |
| `payroll_runs.input_snapshot`, `calculation_hash`, `rule_pack_checksum` | Reproducibility and investigation |
| `attendance_import_batches.errors_json`, `file_hash` | Row-level errors and duplicate detection without extra tables |
| Use spatie's standard RBAC tables | Avoid fighting the package; logical model preserved |
| Optional materialized `payslips` | Not approved; derive from frozen items first (open question) |
| Framework tables excluded from the count | Runtime, not domain |

## 4. Relationships (simplified)

```
companies 1─* branches / departments / positions / users / employees
employees 1─* contracts 1─* contract_allowances
employees 1─* attendance_punches / attendance_days / attendance_day_corrections / dependents / documents
companies 1─* pay_periods 1─* attendance_import_batches 1─* attendance_punches
companies 1─* pay_periods 1─* attendance_import_previews *─1 users (both company-scoped)
employees 1─* attendance_day_corrections
attendance_days *─0..1 attendance_day_corrections (latest pointer, RESTRICT)
employees 1─* leave_entries *─1 leave_types (both company-scoped)
leave_entries *─0..1 users (decided_by, nullable)
companies 1─* pay_periods 1─* payroll_runs 1─* payroll_items 1─* payroll_item_lines
rule_packs 1─* rule_values / tax_brackets / insurance_rates
rule_sources 1─* rule_values (source_id, nullable)
pay_periods 1─* statutory_filings 1─* filing_errors
payroll_runs 0..1─* payroll_runs (supersedes_run_id)
users 1─* audit_logs
```

## 5. Critical constraints and indexes

- `companies`: `UNIQUE(national_id)`, `UNIQUE(registration_no)`.
- `employees`: `UNIQUE(company_id, national_id_hash)`, `UNIQUE(company_id, employee_no)`, `UNIQUE(company_id, insurance_number)`; blind-index indexes `(company_id, bank_account_hash)`, `(company_id, sheba_hash)`.
- `dependents`: FKs restrict; optional encrypted national ID with hash + last4; indexes `(employee_id)`, `(company_id, national_id_hash)`; per-company duplicate national IDs are checked in validation (no DB unique constraint).
- `documents`: FKs restrict; `uploaded_by` null on delete; index `(company_id, employee_id)`, `(company_id, file_hash)`; files live on the private `local` disk, are limited to content-detected PDF/JPEG/PNG/WebP up to 5 MB, and have no public URL.
- Organization deletes: no company delete route exists; branch/department/position deletes are guarded in `OrganizationController` (referenced employees, child departments, or branch departments block deletion with Persian errors and an audit record). The `employees.branch_id`/`department_id`/`position_id` and `departments.branch_id` FKs are `nullOnDelete`, so this restriction is application-level rather than DB-enforced history protection.
- `contracts`: index `(company_id, employee_id, start_date, end_date)`.
- `attendance_days`: `UNIQUE(employee_id, work_date)`; `attendance_day_correction_id` FK `RESTRICT` to the latest correction.
- `attendance_day_corrections`: index `(company_id, employee_id, work_date, created_at)`; append-only, no update/delete path.
- `attendance_punches`: `UNIQUE(company_id, source_hash)`, `UNIQUE(employee_id, punch_at, direction)` (pending/excluded rows keep `employee_id` null); index `(company_id, work_date, employee_id)`.
- `attendance_import_batches`: `UNIQUE(company_id, file_hash)`; index `(company_id, pay_period_id, voided_at)`. Void fields are nullable; a voided batch remains stored.
- `attendance_import_previews`: FKs to company, `pay_period_id` and `user_id` all `RESTRICT`; indexes `(company_id, expires_at)` and `(company_id, pay_period_id)`; tenant-scoped show/commit, 24-hour expiry returns 410, committed rows are deleted and their stored CSV removed only after the import transaction commits.
- `leave_entries`: index `(company_id, employee_id, starts_on)` and `(company_id, status)`;
  pending/approved overlap is rejected per employee in the service under a row lock;
  only pending entries are editable or decidable, cancel exists for pending/approved;
  no delete path.
- `pay_periods`: `UNIQUE(company_id, year_jalali, month_jalali)`.
- `payroll_runs`: `UNIQUE(pay_period_id, run_no)`, index `(company_id, status)`.
- `payroll_items`: `UNIQUE(payroll_run_id, employee_id)`.
- `rule_values`: `UNIQUE(rule_pack_id, key, effective_from)`; index `(rule_pack_id, key)`.
- `tax_brackets`: `CHECK(lower_bound < upper_bound)`, `UNIQUE(rule_pack_id, order_no)`.
- `insurance_rates`: `UNIQUE(rule_pack_id, component_code, effective_from)`.
- `audit_logs`: `(company_id, created_at)`, `(entity_type, entity_id)`; no update/delete path.
- `statutory_filings`: `UNIQUE(company_id, pay_period_id, type, version)`.

Enforce invariants in services/value objects too; DB constraints are the last line of defense, not the only one.

## 6. Effective dating and rule resolution

- Residence rule: the pack active for the **payroll period**, not the latest row.
- `rule_packs` must not overlap for the same scope/company while active.
- `effective_to` null = open-ended.
- A new year requires a new pack; no implicit carry-forward of 1405 values.
- `pending_notification` flags rules that are announced but not final; such rules cannot be used for production calculation.
- Ambiguity flags (housing basis, 30/33 total) are stored explicitly and resolved by company/period with an audit entry.

## 7. Encryption and search

| Data | Storage |
|---|---|
| National ID | `national_id_encrypted` (AES-256 via Laravel), `national_id_hash` (HMAC-SHA-256, separate `NATIONAL_ID_HASH_KEY`), `national_id_last4`. A dedicated key is mandatory outside `local`/`testing`; `APP_KEY` fallback is local/testing-only and the app fails closed otherwise (ADR-016). |
| Bank account/Sheba | **Implemented prototype:** `bank_account_encrypted` / `sheba_encrypted` (Laravel `Crypt`), domain-separated HMAC-SHA-256 blind indexes (`bank_account_hash`, `sheba_hash` using `bank-account:` / `sheba:` prefixes), and last 4 for display; blank updates preserve stored values |
| Dependents' national ID | **Implemented prototype:** optional `national_id_encrypted` + HMAC-SHA-256 `national_id_hash` (shared `Employee::hashNationalId()` domain) + `national_id_last4` |
| Passwords | Argon2id hash (Laravel) |
| Audit before/after | redacted JSON; no full PII/salary unless required and approved |

Keys are not in the repository. Key rotation and backup are documented in `SECURITY.md`.

## 8. Data volume and performance

- 250 employees × 12 months × ~100 lines ≈ 300k lines/year.
- Use aggregate queries and pagination for review screens; avoid N+1.
- Batch calculation in bounded chunks; one transaction per employee.
- Index tenant + date/status access paths; verify with `EXPLAIN` on representative data.
- No partitioning in MVP; revisit only if measured.

## 9. Migration policy

- One migration per logical change; reversible where possible.
- Destructive changes require backup + staging dry run + rollback plan.
- Never edit an applied migration in shared environments.
- Seeders contain only reference/demo data; no real PII; legal values only via approved rule packs.
- Golden fixtures are separate from production seeders and labelled “unverified” until G4.

## 10. Open schema questions

1. Whether `payslips` is a table or derived from frozen items (currently derive + optional materialization).
2. Whether roles are global or per-company (spatie teams).
3. Whether `payment_batches` is MVP or a generic export (report ambiguous).
4. Whether leave balances need their own tables in MVP (F22 is V2).
5. Whether audit needs a separate append-only archive table after N years.
6. Exact national-ID/insurance-number validation rules.
7. Data retention/deletion policy (legal review).

## 11. Prototype implementation status (2026-12-15)

| Table | Migration | Notes |
|---|---|---|
| `companies` | `2026_12_13_162300_create_companies_table.php` | Unique `national_id`; unique `registration_no` added by `2026_12_15_000840`; legal basis fields nullable and not exposed for editing |
| `branches` | `2026_12_13_162310_create_organization_tables.php` | `UNIQUE(company_id, code)`; FK restrict on company |
| `departments` | same | Self-parent FK, nullable branch |
| `positions` | same | `UNIQUE(company_id, code)` |
| `employees` | `2026_12_13_162320_create_employees_table.php` | Encrypted national ID, HMAC blind index, unique per company; `insurance_number` unique per company from `2026_12_15_000830`; bank/Sheba encrypted columns + blind indexes from `2026_12_15_000800` |
| `users` scope | `2026_12_13_162330_add_company_scope_to_users_table.php` | Nullable `company_id`, `employee_id`, `status`, `last_login_at` |
| `audit_logs` | `2026_12_13_162340_create_audit_logs_table.php` | Append-only; no `updated_at` |
| spatie RBAC | `2026_12_13_162228_create_permission_tables.php` | Published package migration |
| `contracts` | `2026_12_14_000100_create_contracts_table.php` | Integer Rial; per-company contract number; FKs restrict; no soft delete |
| `allowance_types` | `2026_12_14_000200_create_allowance_types_table.php` | Versioned by `(company_id, code, effective_from)`; decimal percent `(5,2)`; `formula` rejected by validation |
| `contract_allowances` | `2026_12_14_000300_create_contract_allowances_table.php` | Required `source`; one value mode; unique per type/effective date; FKs restrict |
| `salary_changes` | `2026_12_14_000400_create_salary_changes_table.php` | Append-only; old/new base snapshots; unique effective date per contract; approver FK |
| `pay_periods` | `2026_12_14_000500_create_time_tables.php` | Jalali year/month unique per company; Gregorian bounds; `open`/`closed` status; FKs restrict; no delete path |
| `attendance_import_batches` | same | Exact-file SHA-256 unique per company; row counters + `errors_json`; `pay_period_id`/importer FKs; explicit index name for 64-char limit |
| `attendance_punches` | same | Local `work_date`, UTC `punch_at`, raw employee no, pending/accepted/excluded status, resolution fields; source-hash and employee-time-direction uniqueness; FKs restrict |
| `attendance_days` | same | Derived aggregate, `complete`/`incomplete`, unique employee/workday, first-in/last-out UTC timestamps; latest-correction pointer added later |
| `attendance_import_batches` void fields/index | `2026_12_14_000600_create_attendance_administration_tables.php` | Adds nullable `voided_at`, `voided_by` FK and `void_reason` (200); index `(company_id, pay_period_id, voided_at)`; no delete path |
| `attendance_day_corrections` | same | Append-only company/employee/work-date corrections with UTC first-in/last-out, 5–200 character reason, corrector; index `(company_id, employee_id, work_date, created_at)` |
| `attendance_days.attendance_day_correction_id` | same | Nullable `RESTRICT` FK pointing at the latest human correction; preserves corrected times through rebuilds |
| `rule_packs` | `2026_12_15_000710_create_rule_pack_tables.php` | Effective-dated packs, nullable global scope, status, `is_synthetic`, source/sign-off metadata, canonical checksum; company/global/date indexes |
| `rule_values` | same | Exactly one typed value column per row (`integer`/`decimal(18,6)`/`string`/`json`); checksum recomputed on model events |
| `holidays` | `2026_12_15_000720_create_holiday_and_workweek_tables.php` | Company calendar; unique `(company_id, holiday_date)`; `is_synthetic` default true; FK restrict |
| `workweek_days` | same | Unique `(company_id, weekday)`; explicit `0 = شنبه … 6 = جمعه` mapping |
| `leave_types` | `2026_12_15_000700_create_leave_tables.php` | Company leave definitions; unique `(company_id, code)`; `paid_status` defaults to `unspecified`; no legal paid/unpaid rule |
| `leave_entries` | same | Leave requests with stored `working_days`, `pending`/`approved`/`rejected`/`cancelled`, decider FK/timestamp; per-employee/date and company/status indexes |
| `attendance_import_previews` | `2026_12_15_000730_create_attendance_import_previews_table.php` | Expiring CSV preview rows: company/period/user FKs restrict, stored original name/path/hash, JSON headers/mapping/samples/errors, row counts, `expires_at`; indexes `(company_id, expires_at)`, `(company_id, pay_period_id)`; no delete route |
| `employees` bank/Sheba columns | `2026_12_15_000800_add_bank_details_to_employees_table.php` | Adds nullable `bank_name(100)`, `bank_account_encrypted`, `bank_account_hash(64)`, `bank_account_last4(4)`, `sheba_encrypted`, `sheba_hash(64)`, `sheba_last4(4)`; indexes `(company_id, bank_account_hash)`, `(company_id, sheba_hash)` |
| `dependents` | `2026_12_15_000810_create_dependents_table.php` | Company/employee FKs restrict; `name(150)`, `relation(20)`, optional encrypted national ID + hash + last4, `birth_date?`, `is_insured` default false; indexes `(employee_id)`, `(company_id, national_id_hash)` |
| `documents` | `2026_12_15_000820_create_documents_table.php` | Company/employee FKs restrict, `uploaded_by?` null on delete; `type(30)`, `title?`, sanitized `original_name`, content-detected `mime_type`, `size_bytes`, private `path`, `file_hash`; indexes `(company_id, employee_id)`, `(company_id, file_hash)` |
| `employees` insurance uniqueness | `2026_12_15_000830_make_insurance_number_unique_per_company.php` | Replaces the non-unique `(company_id, insurance_number)` index with a unique index |
| `companies` registration uniqueness | `2026_12_15_000840_add_unique_registration_no_to_companies_table.php` | Adds unique index on nullable `registration_no`; onboarding requires it, company settings validate it with an ignore-self rule |

The prototype still has no payroll or statutory table. Rule packs hold schema,
synthetic seeds and (from W1-RULES-02) draft/approval admin — no legal value is
loaded or approved. Payroll runs/payslips do not exist yet, so no stored payslip
can be checked against later salary changes. Leave entries exist as records with
approval flow and working-day counts but are not yet coupled to attendance or
payroll and encode no legal entitlement rule. `attendance_import_previews`
stores raw uploaded CSV bytes on private local storage for up to 24 hours; no
scheduled purge exists yet, so expired previews/files are only deleted when the
preview is viewed or committed.

P2-02b (2026-12-14) added no migration. It uses the existing `users.status`/`last_login_at`, framework `sessions` (rows deleted when an account is suspended or its password is reset), and framework `password_reset_tokens` (single-use expiring broker tokens). `roles`/`permissions` seed rows gain `users.view`/`users.manage` for `owner` and `audit.view` for `accountant`, plus `attendance.view`/`attendance.manage` for the attendance slice. P2-04a added `2026_12_14_000600_create_attendance_administration_tables.php` (batch void fields, `attendance_day_corrections`, latest-correction pointer). W1-PEOPLE-01 added `2026_12_15_000800`–`2026_12_15_000840` (employee bank/Sheba columns and blind indexes, `dependents`, `documents`, unique insurance number per company, unique company registration number). A fresh SQLite migration was verified with 38 tables across 24 migrations; the new W1-PEOPLE-01 migrations have not been rerun on MariaDB 11.8.10. The MySQL 8.4 run remains unexecuted; MariaDB 11.8.10 is non-parity evidence.
