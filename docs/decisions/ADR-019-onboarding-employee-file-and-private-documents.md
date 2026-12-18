# ADR-019 — Company onboarding, employee-file completion and private documents

- **Date:** 2026-12-15
- **Status:** Implemented for the non-production prototype on `lane/W1-PEOPLE-01` (F01/F02 completion); owner review pending; MySQL 8.4 run **not performed, not claimed**
- **Supersedes:** nothing
- **Extends:** ADR-003 (database), ADR-004 (effective-dated rules and immutability), ADR-006 (security/tenancy/audit), ADR-007 (environment claims), ADR-016 (identity hardening)
- **Related:** [`docs/REQUIREMENTS.md`](../REQUIREMENTS.md) F01/F02, [`docs/archive/handoff/CURRENT_STATE.md`](../archive/handoff/CURRENT_STATE.md), [`docs/archive/handoff/KNOWN_ISSUES.md`](../archive/handoff/KNOWN_ISSUES.md), [`docs/validation/RULE_SOURCE_REGISTER.md`](../validation/RULE_SOURCE_REGISTER.md) R-1405-017

## 1. Context

F01 and F02 existed as a prototype with company/branch/department/position
create/update, employee create/edit/show, encrypted national IDs with an HMAC
blind index, and append-only audit. The handoff documents recorded six gaps:

- no in-app company onboarding and no uniqueness constraint on company
  registration numbers;
- unused branches, departments and positions could not be deleted safely;
- national-ID validation checked only 10 digits, not the check digit;
- insurance numbers were neither format-limited nor unique per company;
- bank account/Sheba details, dependents and document storage did not exist;
- deleted or new sensitive fields had to be kept out of audit payloads, list
  pages and logs.

This slice closes those gaps **without** adding contracts, allowances, salary
changes, payroll logic, legal rates or production claims. It does not change
F03 behavior, attendance, leave, rules or dashboard work owned by other lanes.

## 2. Decisions

### 2.1 Guest company onboarding

- `GET /onboarding` (form) and `POST /onboarding` (create) are guest-only routes
  in `routes/modules/onboarding.php`, exempted from the `auth` and `active`
  middleware, with `guest` and (on POST) `throttle:5,1`.
- `OnboardingRequest` trims and normalizes inputs: company national ID and
  registration number accept Persian/Arabic digits and spaces/dashes, owner
  email is lowercased. Validation requires:
  - `company_name` (≤200), `name` (≤150);
  - company `national_id` 10–11 digits, unique on `companies.national_id`;
  - `registration_no` ≤30, unique on `companies.registration_no`;
  - `email` ≤150, valid, unique on `users.email`;
  - password confirmed, minimum 12 characters with letters, numbers and
    symbols.
- Persian validation messages are defined on the request; no `lang/fa` tree is
  introduced.
- The create action runs in one `DB::transaction`:
  1. `Company` (`name`, normalized `national_id`, `registration_no`,
     `timezone = Asia/Tehran`, `status = active`);
  2. default `Branch` «دفتر مرکزی» with code `HQ`;
  3. owner `User` (`status = active`, `last_login_at = now()`), assigned role
     `owner`;
  4. owner login, session regeneration and append-only
     `company.onboarded` audit with an allowlisted payload (no password).
- On success the owner is redirected to `/dashboard` with a Persian status
  message. Existing authenticated users cannot call onboarding because of the
  `guest` middleware. There is no invitation flow, email verification, or
  company deletion route.
- Migration `2026_12_15_000840_add_unique_registration_no_to_companies_table.php`
  enforces `UNIQUE(registration_no)`; company settings update validation uses
  `Rule::unique(...)->ignore($company->id)`.

### 2.2 National-ID, insurance-number and Sheba validation

- `App\Support\Digits` normalizes Persian/Arabic digits and strips separators.
- `App\Support\NationalId` validates a 10-digit national ID using the Iranian
  structural check-digit algorithm and rejects repeated-digit values
  (`^(\d)\1{9}$`). `withCheckDigit()` is used by seeders/tests to build
  structurally valid synthetic IDs. This is documented in code and here as a
  **format check, not identity or legal verification**. Test vectors include
  `1234567891`, `0012345679`, `0013542419` and Persian-digit
  `۱۲۳۴۵۶۷۸۹۱`.
- `App\Support\Sheba` normalizes Persian/Arabic digits, removes spaces/dashes,
  uppercases, accepts a bare 24-digit BBAN by adding `IR`, and validates
  `IR` + 24 digits with ISO 13616 mod-97.
- Insurance numbers are normalized to Latin digits and validated as exactly 8
  digits, unique per company (`Rule::unique('employees', 'insurance_number')`
  scoped by `company_id`, plus migration
  `2026_12_15_000830_make_insurance_number_unique_per_company.php`). **No
  insurance check-digit or legal rule is invented** because
  `docs/validation/RULE_SOURCE_REGISTER.md` R-1405-017 remains `UNRESOLVED`.
- Employee national ID and insurance validation produce Persian messages and
  apply on create and update (update ignores the employee's own row for
  uniqueness). Employee national IDs are still unique per company via the
  HMAC blind index, so duplicate national IDs in one company are blocked before
  storage.

### 2.3 Encrypted bank account and Sheba

- Migration `2026_12_15_000800_add_bank_details_to_employees_table.php` adds
  `bank_name`, `bank_account_encrypted`, `bank_account_hash`,
  `bank_account_last4`, `sheba_encrypted`, `sheba_hash`, `sheba_last4` to
  `employees`.
- Bank account numbers are 6–20 digits (optional); Sheba uses the validated
  normalized form (optional). Blank values on update preserve the stored value
  rather than clearing it.
- Values are stored with Laravel `Crypt` and a blind index using HMAC-SHA-256
  with the existing `NATIONAL_ID_HASH_KEY`, domain-separated as
  `bank-account:` and `sheba:` through `Employee::hashBankAccount()` and
  `Employee::hashSheba()`. Display uses last-four masking only; full values are
  accessor-only and are never included in list pages, audit payloads or logs.
- Employee create/update audit payloads use an explicit allowlist containing
  `bank_name`, `bank_account_last4` and `sheba_last4` only. Existing
  national-ID last-four masking and status-transition audit
  (`employee.status_changed`) are retained.

### 2.4 Dependents

- Migration `2026_12_15_000810_create_dependents_table.php` creates
  `dependents` with `company_id`, `employee_id`, `name`, `relation`
  (`child|spouse|parent|other`), optional encrypted national ID + blind index +
  last4, optional `birth_date`, and `is_insured`.
- Routes in `routes/modules/people.php`:
  - `POST /employees/{employee}/dependents` (`throttle:10,1`);
  - `PUT /employees/{employee}/dependents/{dependent}` (`throttle:10,1`);
  - `DELETE /employees/{employee}/dependents/{dependent}` (`throttle:10,1`).
- `StoreDependentRequest`/`UpdateDependentRequest` authorize via
  `EmployeePolicy::update` (`employees.manage` + same company). Optional
  national IDs reuse `NationalId::isValid()` and the shared
  `Employee::hashNationalId()`; `Dependent` encrypts with `Crypt` and stores
  only last4 for display.
- `DependentController` verifies `dependent->employee_id === employee->id`
  (404 on mismatch) and authorizes with `DependentPolicy` (`employees.view`/
  `employees.manage` + same company); cross-tenant IDs return 404 through
  tenant scoping/route binding.
- Dependent create/update/delete are audited as `dependent.created`,
  `dependent.updated`, `dependent.deleted` inside transactions with allowlisted
  fields (name, relation, birth date, insured flag, national-ID last4 only).

### 2.5 Private employee documents

- Migration `2026_12_15_000820_create_documents_table.php` creates `documents`
  with `company_id`, `employee_id`, `uploaded_by`, `type`
  (`contract|id_card|education|insurance|other`), optional `title`,
  `original_name`, detected `mime_type`, `size_bytes`, private `path`,
  `file_hash` (SHA-256), timestamps; `path` is hidden from serialization.
- Routes:
  - `POST /employees/{employee}/documents` (`throttle:10,1`);
  - `GET /employees/{employee}/documents/{document}/download`.
- `StoreDocumentRequest` requires `employees.manage` on the employee, a valid
  type, optional title ≤150, and a file ≤5,120 KB. Only **content-detected**
  MIME types are trusted via `finfo`: `application/pdf`, `image/jpeg`,
  `image/png`, `image/webp`; client MIME/extension are ignored. Original names
  are sanitized (basename, control characters stripped, trimmed, max 150).
- Files are stored on the private `local` disk under
  `employee-documents/{company_id}/{uuid}.{ext}`; there is no public URL.
  A database failure after storing deletes the file.
- Download checks `document->employee_id === employee->id` (404), authorizes
  `DocumentPolicy::view` (`employees.view` + same company), returns 404 if the
  file is missing, and streams the file with the detected `Content-Type` and
  `X-Content-Type-Options: nosniff`.
- Upload is audited as `document.uploaded` with allowlisted metadata
  (employee, type, title, original name, MIME, size, hash, uploader). Paths and
  file contents are not logged or put in audit payloads. `DocumentPolicy::delete`
  returns `false`: uploaded evidence is retained and there is no delete route.
- `tests` fake both `local` and `public` disks; no virus scanning is implemented.

### 2.6 Restricted organization deletes

- `routes/modules/organization.php` adds:
  - `DELETE /organization/branches/{branch}` (`destroyBranch`);
  - `DELETE /organization/departments/{department}` (`destroyDepartment`);
  - `DELETE /organization/positions/{position}` (`destroyPosition`).
- All require `organization.manage` and the authenticated user's company
  (tenant-global scope + route binding gives 404 for cross-tenant IDs).
- Deletion is refused with a Persian `organization` validation error when the
  branch still has employees or departments, the department still has
  employees or child departments, or the position still has employees.
  `Branch::departments()` was added for this check.
- Allowed deletes run in a transaction and audit `branch.deleted`,
  `department.deleted` or `position.deleted` with a before snapshot; there is
  no company delete route.
- The existing foreign keys use `nullOnDelete`, so the restriction is enforced
  in application code, not by a database constraint. Confirmed delete forms are
  rendered on the organization screen.

### 2.7 Authorization and audit summary

| Action | Ability / route requirement | Audit action |
|---|---|---|
| Onboard company | guest + `throttle:5,1` | `company.onboarded` |
| Delete branch | `organization.manage` + reference check | `branch.deleted` |
| Delete department | `organization.manage` + reference check | `department.deleted` |
| Delete position | `organization.manage` + reference check | `position.deleted` |
| Create/update employee | `employees.manage` (existing policy) | `employee.created` / `employee.updated` / `employee.status_changed` with allowlists |
| Manage dependents | `employees.manage` + same company | `dependent.created` / `dependent.updated` / `dependent.deleted` |
| Upload document | `employees.manage` + same company | `document.uploaded` |
| Download document | `employees.view` + same company | read-only, no audit |
| Update company settings | existing owner/company policy | existing audit + unique `registration_no` validation |

Audit rows remain append-only; payloads contain only masked/last-four
fragments and metadata. Cross-company route IDs return 404; authorization
failures return 403.

## 3. Alternatives considered

| Alternative | Why rejected |
|---|---|
| Seed companies only; no onboarding | Leaves F01 without an in-app path and forces direct database work; a guest onboarding transaction with explicit validation and audit is small and testable. |
| Static invitation/email verification in this slice | No real mail transport is verified locally (P5b) and it expands identity scope; onboarding stays simple and owner review is pending. |
| Trust only 10-digit format for national IDs | Invalid check digits pass silently; the structural check digit is deterministic and testable, while still documented as non-legal. |
| Invent an insurance check-digit algorithm | R-1405-017 is unresolved; guessing a legal rule violates the project rules. Only 8-digit format + per-company uniqueness are enforced. |
| Store bank/Sheba in plaintext or only mask in UI | Salary/identity data requires encryption at rest; `Crypt` + domain-separated HMAC preserves duplicate checks and last-four display without storing raw values. |
| Put raw bank/Sheba into audit before/after payloads | Violates the PII rule; explicit allowlists with last4 keep audit useful without exposing sensitive values. |
| Public disk or direct file URL for documents | Sensitive identity/contract documents must never be publicly reachable; private `local` disk + authorized streaming download with `nosniff` is the minimum prototype control. |
| Allow document deletion immediately | Retention/deletion law and policy are unresolved; `DocumentPolicy::delete` returns false and no route exists until retention rules are approved. |
| Hard-delete organization rows with database FK errors | Gives opaque 500 errors and weak Persian UX; explicit pre-checks with Persian messages and audit before snapshots keep the operation understandable and traceable. |
| Add database triggers for org deletes | More invasive than the prototype needs and still needs application messaging; documented as application-level limitation instead. |

## 4. Consequences

### Positive

- F01 now has an end-to-end guest onboarding path with unique company
  identifiers, default branch, owner role and audit.
- Unused organization branches/departments/positions can be removed safely with
  Persian errors and audit snapshots; used rows remain protected.
- Employee files support validated national IDs (structural checksum),
  insurance numbers (format + unique per company), encrypted bank/Sheba with
  masked display, dependents and private documents.
- Sensitive data is encrypted, masked and excluded from audit payloads, list
  pages and logs by allowlist.
- New routes are tenant-scoped, policy-protected and write paths are throttled
  where applicable; tests cover cross-tenant 404 and role checks.

### Trade-offs and limitations

- National-ID validation is a structural format check only, not identity or
  legal verification; the insurance check-digit/legal rule remains unresolved
  (L8/R-1405-017).
- Organization delete restrictions are application-level because the existing
  foreign keys are `nullOnDelete`; direct database deletes are not blocked by a
  constraint.
- No company delete route; no document delete route; no dependents cap; no
  virus/malware scan; no file-content OCR or retention policy.
- Onboarding has no email verification, invitation flow or captcha beyond the
  per-user/IP throttle; it creates one owner for one new company.
- Bank account/Sheba HMAC keys reuse `NATIONAL_ID_HASH_KEY` with domain
  separation; key rotation/backup policy remains an operational concern.
- Documents are on the private `local` disk; off-host backup/encryption at rest
  and restore testing remain environment work.
- The five new W1-PEOPLE-01 migrations (`000800`–`000840`) were verified on
  fresh SQLite only; MariaDB 11.8.10 was not rerun and MySQL 8.4 remains
  unavailable. Neither is production parity evidence.
- `composer audit` currently fails with 27 newly published Symfony advisories
  (6 packages, reported 2026-12-16) while `composer.lock` is unchanged; this is
  an open repository-wide dependency risk (E23) that must be resolved before
  production and is not specific to this lane.
- All validation gates G1–G6 remain open; this is a non-production prototype.

## 5. Migration and operational impact

- New migrations:
  - `2026_12_15_000800_add_bank_details_to_employees_table.php`: bank/Sheba
    encrypted columns, hashes, last4 on `employees`;
  - `2026_12_15_000810_create_dependents_table.php`: `dependents`;
  - `2026_12_15_000820_create_documents_table.php`: `documents`;
  - `2026_12_15_000830_make_insurance_number_unique_per_company.php`:
    per-company unique index on `employees.insurance_number`;
  - `2026_12_15_000840_add_unique_registration_no_to_companies_table.php`:
    unique index on `companies.registration_no`.
- Fresh SQLite schema: **38 tables / 24 migrations** (24 application-domain
  tables plus `users`, 5 spatie RBAC tables and 8 framework tables).
- Seeder/factory updates: `DemoDataSeeder` and `EmployeeFactory` use
  structurally valid national IDs; `PerformanceSeeder` preserves its 250
  unique synthetic fixture. Existing demo rows without bank/Sheba/dependents/
  documents remain valid (all new columns nullable/optional).
- No new Composer package, queue, cache, Redis or external service is required.
- Existing `routes/web.php` remains unchanged; the new routes live in
  `routes/modules/{onboarding,organization,people}.php`.

## 6. Evidence

- New test files (48 tests / 344 assertions):
  - `tests/Feature/CompanyOnboardingTest.php` (5 tests): guest onboarding,
    validation/uniqueness, transaction and audit, login/redirect, guest-only
    behavior;
  - `tests/Feature/OrganizationDeletionTest.php` (7 tests): restricted deletes,
    Persian errors, audit snapshots, tenant 404 and permission checks;
  - `tests/Feature/EmployeeValidationTest.php` (9 tests): national-ID checksum
    and Persian-digit normalization, duplicate per company, insurance format
    and per-company uniqueness, Persian messages;
  - `tests/Feature/EmployeeBankTest.php` (5 tests): encrypted bank/Sheba
    storage, domain-separated blind indexes, last4 display, blank update
    preservation, validation errors;
  - `tests/Feature/DependentTest.php` (10 tests): CRUD, encrypted national ID +
    last4, pairing/tenant 404, policy and audit allowlists;
  - `tests/Feature/DocumentTest.php` (10 tests): private storage, content MIME
    validation, size/type rules, authorized download headers, missing-file 404,
    no delete policy, audit excludes paths/content;
  - `tests/Feature/SupportValidationTest.php` (2 tests): digit/national-ID/
    Sheba helper vectors including Persian digits.
- Targeted F01/F02 slice: **48 tests / 344 assertions passed**; onboarding and
  restricted-delete slice ran RED-first then **12 tests / 123 assertions** green.
- Latest full working-tree suite: **218 tests / 1,581 assertions passed** on
  in-memory SQLite (~88 s in the latest `sh scripts/verify` run) — includes
  parallel-lane dashboard-progress tests (6) that are not part of this lane; an
  earlier run in the same session was 216/1,536. The F01/F02 lane adds 48 tests
  / 344 assertions to the 164/1,174 baseline at `9051e6b`.
- Fresh SQLite migration verification: **38 tables / 24 migrations**.
- Style/verification: `vendor/bin/pint --test` passed after formatting the three
  new/touched files. The latest `sh scripts/verify` passed local assets,
  typography, G1-template and dev-service checks, PHPUnit (218 tests / 1,581
  assertions) and Pint, but **failed at `composer audit`**: 27 advisories
  affecting 6 Symfony packages (`symfony/error-handler`,
  `symfony/http-foundation`, `symfony/http-kernel`, `symfony/mailer`,
  `symfony/mime`, `symfony/routing`; published/reported 2026-12-16T08:12Z,
  including high-severity CVE-2026-149628). `composer.json`/`composer.lock` are
  unchanged by this lane; these are upstream dependency advisories, not
  introduced by F01/F02, and remain open for a separate dependency-update task.
- MariaDB 11.8.10 was **not rerun** for the new migrations/tests; MySQL 8.4 was
  not run. No browser smoke or accessibility pass was added for the new
  screens in this slice.
- Updated documentation: `docs/REQUIREMENTS.md` F01/F02,
  `docs/database/DATABASE_SCHEMA.md`, `docs/api/API_REFERENCE.md`,
  `docs/handoff/CURRENT_STATE.md`, `docs/handoff/NEXT_STEPS.md`,
  `docs/handoff/KNOWN_ISSUES.md`, `CHANGELOG.md`, and
  `spliter/notes/W1-PEOPLE-01.md`.

## 7. Revisit conditions

Revisit this ADR when:

- an authoritative national-ID/insurance algorithm or legal rule is approved
  (R-1405-017/L8) and may replace the structural/format checks;
- organization records need database-level delete protection or soft deletes;
- document retention/deletion policy, virus scanning, off-host encrypted
  storage or a document versioning workflow is approved;
- onboarding requires email verification, invitations, captcha or multiple
  companies per owner;
- dependents need caps, insured-status rules, or linkage to insurance/legal
  calculations;
- bank/Sheba values feed a payment export or require an explicit key rotation
  procedure;
- MySQL 8.4 or a production-like target becomes available for parity evidence.
