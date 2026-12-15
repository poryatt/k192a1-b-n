# W1-PEOPLE-01 — Complete F01 organization setup and F02 employee file

- **Lane:** L1
- **Branch:** `lane/W1-PEOPLE-01`
- **Status:** implemented as a non-production prototype (2026-12-15); owner review pending
- **Started:** 2026-12-15
- **Scope:** F01 and F02 only. No contract, allowance, salary-change, payroll,
  attendance, leave or rule-pack files are changed.

## Goal

Close the documented F01/F02 prototype gaps without moving any validation gate:

- F02: national-ID checksum, insurance-number format/duplicate checks, encrypted
  bank account/Sheba with masked display, dependents, private document uploads.
- F01: in-app company onboarding with a unique national identifier and default
  branch; deletion of unused branches/departments/positions with restriction when
  employees still reference them.

## Boundaries

- No legal rate, tax, insurance contribution or payroll value is introduced.
- No raw national ID, bank account or Sheba value is written to audit payloads,
  logs, list pages or exception messages.
- Documents are stored on the private `local` disk and served only through an
  authorized download route.
- The prototype status remains non-production; G1–G6 stay open.

## Slices — outcomes

1. **National-ID checksum and insurance-number validation.** `App\Support\Digits`,
   `NationalId` (structural 10-digit check digit, repeated digits rejected,
   Persian/Arabic digit normalization, Persian messages, vectors
   `1234567891`/`0012345679`/`0013542419`/`۱۲۳۴۵۶۷۸۹۱`) and `Sheba` (IR + 24
   digits, mod-97). Insurance numbers are exactly 8 Latin digits and unique per
   company (`000830`); the formal insurance check-digit/legal rule remains
   unresolved (`R-1405-017`) and was not invented.
2. **Encrypted bank account/Sheba fields and Persian UI.** Migration `000800`
   adds `bank_name`, encrypted bank account/Sheba, blind indexes
   (domain-separated HMAC with `NATIONAL_ID_HASH_KEY`) and last4 to
   `employees`; blank updates preserve stored values; employee audit allowlists
   contain only masked/last4 fragments.
3. **Dependents.** Migration `000810` creates company-scoped `dependents` with
   optional encrypted national ID + blind index + last4, relation, birth date
   and insured flag; CRUD routes under `/employees/{employee}/dependents`
   (`throttle:10,1`), policies, cross-tenant/pairing 404, allowlisted
   `dependent.created/updated/deleted` audit.
4. **Documents.** Migration `000820` creates company-scoped `documents` on the
   private `local` disk under UUID paths; only content-detected PDF/JPEG/PNG/WebP
   ≤5,120 KB are accepted; authorized download requires `employees.view` + same
   company and sets `Content-Type` + `X-Content-Type-Options: nosniff`; upload is
   audited as `document.uploaded` without paths/content; no delete route and
   `DocumentPolicy::delete()` is false.
5. **Company onboarding and restricted organization deletes.** Guest
   `/onboarding` GET/POST (`guest`, POST `throttle:5,1`, custom Persian messages)
   creates company (unique 10–11-digit `national_id` and unique `registration_no`
   via `000840`), default `HQ` branch and owner in one transaction, logs in the
   owner, regenerates session and audits `company.onboarded`. Organization
   branch/department/position DELETE routes (`organization.manage`) refuse
   deletion when referenced (employees, child departments, branch departments)
   with Persian errors and audit `branch.deleted`/`department.deleted`/
   `position.deleted` with before snapshots inside transactions; cross-tenant
   IDs 404; no company delete route.

## Evidence

- New test files (7): `tests/Feature/CompanyOnboardingTest.php` (5),
  `OrganizationDeletionTest.php` (7), `EmployeeValidationTest.php` (9),
  `EmployeeBankTest.php` (5), `DependentTest.php` (10), `DocumentTest.php` (10),
  `SupportValidationTest.php` (2) — **48 tests / 344 assertions passed**.
- Onboarding/restricted-delete slice ran RED-first then **12 tests / 123
  assertions** green; targeted F01/F02 suite **48 / 344** green.
- Latest full working-tree suite: **218 tests / 1,581 assertions passed** on
  in-memory SQLite (~88 s; includes 6 parallel-lane dashboard-progress tests;
  an earlier run was 216/1,536). Fresh SQLite schema: **38 tables / 24
  migrations**.
- `vendor/bin/pint --test` passed (after fixing three files); latest
  `sh scripts/verify` passed assets, typography, G1 templates, dev-service
  syntax, PHPUnit and Pint but **failed at `composer audit`** — 27 advisories
  affecting 6 Symfony packages, published 2026-12-16; `composer.lock` unchanged
  and unrelated to F01/F02; open as E23 for a separate dependency-update slice
  (see handoff/ADR-019).
- MariaDB 11.8.10 was **not rerun** for the five new migrations (`000800`–`000840`);
  MySQL 8.4 was not run. No browser/accessibility pass for new screens.

## Limits / not done

- National-ID check is a structural format check, not identity or legal
  verification; formal insurance/national-ID rules remain unresolved (L8,
  R-1405-017).
- Organization-delete restrictions are application-level because existing FKs
  are `nullOnDelete`.
- No company delete route, no document delete route, no dependents cap, no
  virus scanning, no onboarding email verification/invitation.
- No MariaDB 11.8.10/MySQL 8.4 rerun, no new browser smoke/a11y pass; no gate
  claimed passed and no payroll logic added. `composer audit` is currently red
  from newly published upstream Symfony advisories (E23), not from this lane.

## Docs updated

`docs/REQUIREMENTS.md` F01/F02, `docs/database/DATABASE_SCHEMA.md`,
`docs/api/API_REFERENCE.md`, `docs/decisions/ADR-019-onboarding-employee-file-and-private-documents.md`,
`docs/handoff/CURRENT_STATE.md`, `docs/handoff/NEXT_STEPS.md`,
`docs/handoff/KNOWN_ISSUES.md`, `CHANGELOG.md`, this note.
