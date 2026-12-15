# Test Strategy

**Status:** Living document; prototype evidence is tracked in §9 and handoff docs. Many planned suites below do not exist yet.
**Principles:** A test not run is not passing. A green unit test does not prove payroll correctness. Never weaken a test to get a green result.

---

## 1. Test pyramid

| Level | Scope | Examples | Tool |
|---|---|---|---|
| Unit | Pure domain/value objects | Money arithmetic, rounding, allocation, Jalali conversion, month length, tax brackets, insurance ceiling, rule resolver | PHPUnit |
| Feature/integration | Services + database | Employee/contract rules, attendance import, preflight, payroll lifecycle, approval immutability, exports, RBAC/tenancy | PHPUnit + MySQL 8.4 |
| Contract | Stable outputs | Export headers/columns/checksums, calculation hash reproducibility, rule-pack checksum | PHPUnit |
| Browser/E2E | Critical journeys | Login → setup → employee → import → calculate → review → approve → print → export; permission denied | Playwright (Node) |
| Accessibility | Manual + automated | Keyboard, screen reader, zoom, reflow, errors, contrast, target size | Manual protocol + tooling |
| Security | Adversarial | IDOR, tenant isolation, privilege escalation, CSRF, XSS, SQLi, upload, export auth | PHPUnit + review |
| Performance | Measured | 250-employee calculation, review page, import, print batch | Profiling/benchmarks |
| Operations | Recovery | Backup/restore, queue failure, migration rollback/dry run | Runbook + script |

## 2. Golden payroll cases (20)

The report requires golden cases with accountant-approved inputs and expected outputs. Until G4, fixtures are **proposed and unverified**; they must be labelled and must not contain real employee data.

| # | Case | What it proves |
|---:|---|---|
| 1 | Minimum wage | Legal floor applied |
| 2 | Insurance ceiling | Base capped correctly |
| 3 | Tax brackets | Progressive boundaries |
| 4 | Leave | Paid/unpaid leave effect |
| 5 | Overtime | Rate and hours |
| 6 | Night shift | Night premium |
| 7 | Mid-month contract | Proration |
| 8 | Termination/settlement | Final settlement |
| 9 | New employee | First partial month |
| 10 | Leaver | Exit month |
| 11 | Below-minimum wage | Blocking/preflight |
| 12 | Above-ceiling base | Insurance cap |
| 13 | Tax exemption | Exemption threshold |
| 14 | Eid bonus | Bonus treatment |
| 15 | Child allowance | Dependent allowance |
| 16 | Housing 30 vs 9 | Ambiguity basis |
| 17 | Insurance total 30 vs 33 | Ambiguity basis |
| 18 | Pending bonus | Not applied silently |
| 19 | Retroactive correction | New version, not mutation |
| 20 | Payslip/list mismatch | Reconciliation blocks |

Each fixture must include: scenario description, input data, rule pack version/checksum, expected lines, rounding policy, expected net/tax/insurance, and source/reviewer status.

## 3. Required test suites

### 3.1 Domain/unit

- Money: add/subtract/allocate, rounding half-up, remainder distribution, no float.
- Jalali: 29/30/31 days, leap years, conversion round-trip, period boundaries.
- Rules: resolver by period, missing/overlapping packs fail closed, checksum stability.
- Tax: below/at/above bracket boundaries, exemption, annualization if applicable.
- Insurance: employee/employer components, ceiling, 30/33 basis.
- Preflight: each blocking/warning code has a positive and negative test.

### 3.2 Feature/integration

- Employee uniqueness (national ID hash), contract overlap, effective-dated salary changes.
- Identity: login/logout/suspension, email normalization, password reset enumeration resistance/throttling/token expiry/session revocation, owner user administration with tenant/self/last-owner safeguards, accountant read-only audit/write denial, HR audit denial, dedicated hash-key precedence and fail-closed behavior.
- Attendance import: valid file, duplicate hash, orphan rows, 250 rows, Jalali dates/digits, invalid headers, all-or-nothing rows, corrected-row dedupe after pending assignment, 5,000-row limit, tenant isolation, accountant read-only, preflight block/warn states. (Excel/preview/formula-injection cases remain future F04 work.)
- Basic leave entry: type/date/approval flows into payroll; full workflow/balances remain V2.
- Payroll lifecycle: draft → calculated → approved → locked; edit rejection; corrective run; adjustment.
- Approval concurrency: two approvers, stale version rejected.
- Immutability: no update/delete path for approved/locked runs and audit.
- Exports: authorization, columns, checksum, tenant scope.
- RBAC matrix: each role × each sensitive action.
- Tenant isolation: list/detail/update/export/download with a foreign ID.
- Deadlines/notifications: due/overdue/penalty estimate.

### 3.3 Browser/E2E (critical)

1. Login → company setup → basis confirmation → employee → contract → attendance import → preflight → calculate → review → approve → lock → payslip print → insurance export.
2. Permission denied: HR cannot approve; accountant cannot access another tenant; employee cannot view others.
3. Correction after lock creates a new version and preserves the original.
4. A blocking preflight issue prevents export.
5. A4 print for a long name/large amount does not break layout.

Playwright is available only in a temporary browser harness on this VM; there is no committed E2E suite. Do not claim browser tests until committed and run.

### 3.4 Accessibility

Manual protocol per `UI_UX_GUIDELINES.md`:

- keyboard-only pass on login, employee form, import, review, approval, print;
- screen reader (NVDA or equivalent) on forms/errors/tables;
- 200% zoom, 320px reflow;
- contrast, target size, focus visibility;
- mixed Persian/Latin/account numbers;
- national-ID and Jalali date errors;
- A4 print legibility.

Automated checks are supplementary.

### 3.5 Security

- IDOR/tenant isolation on every resource route.
- Privilege escalation matrix.
- CSRF on all state-changing forms.
- XSS payloads in names, notes, import fields, reasons.
- SQL injection attempts on filters/sort/search.
- Mass assignment of `company_id`, `status`, `approved_by`, salary fields.
- File upload MIME/size/path traversal.
- CSV formula injection in previews/exports.
- Rate limiting/session fixation.
- Audit immutability and redaction.
- Backup restore.

### 3.6 Performance

Baselines to set before optimizing:

- calculate 250 employees with ~100 lines each;
- review page load with filters;
- import 250/2,500 rows;
- batch print 250 payslips;
- export insurance/tax files.

Targets are provisional until measured; do not optimize speculatively. Use `EXPLAIN` and query counts.

### 3.7 Operations

- Backup → restore into a clean database; verify row counts and checksums.
- Queue failure/retry/idempotency.
- Migration dry run on a staging clone; rollback plan for destructive changes.
- Health checks for DB/queue/storage/backup age.

## 4. Test data policy

- Synthetic data only until a pilot agreement and security review exist.
- No real national IDs, bank accounts, salaries, or names in fixtures.
- Fixtures are labelled: `synthetic`, `reconstructed-from-report`, `accountant-approved`.
- A reconstructed fixture must cite the report section and must not claim CSV provenance.
- Golden expected values require accountant sign-off (G4) before being called authoritative.

## 5. Environments

| Environment | Tests |
|---|---|
| Local | Unit/feature with MySQL 8.4; no production data |
| CI | Unit/feature/static/security where feasible; MySQL 8.4 service if available |
| Staging | Migrations, E2E, accessibility, performance, restore drill |
| Production | Smoke tests only; no destructive test data |

Do not claim MySQL 8.4 results if tests ran on MariaDB 11.8. Label environment explicitly.

## 6. Commands (to exist after scaffold)

```bash
php artisan test                 # PHPUnit
vendor/bin/pint --test           # style
composer audit                   # dependency advisories
php artisan migrate:fresh --seed # local only
node scripts/qa/smoke.mjs --help  # committed zero-dependency CDP smoke harness
```

Record actual outcomes, not expectations.

## 7. CI gates (proposed)

1. Composer install with lock file.
2. Platform requirements check.
3. Pint.
4. PHPUnit (unit + feature) on MySQL 8.4.
5. Migration check on a clean database.
6. Security tests (tenant/IDOR/authz subset).
7. Build/static asset check.
8. Optional: browser smoke on staging.

No merge with failing tests. No weakening tests without explanation and approval.

## 8. Definition of done for a change

- Acceptance criteria demonstrated.
- Tests added/updated and actually run; exact command + result recorded.
- Failure/unrun checks reported honestly.
- Tenant/authz reviewed.
- Accessibility checked for UI changes.
- Docs/ADRs/handoff updated.
- No gate or legal rule claimed passed without evidence.
- `verification-before-completion` applied to the final claim.

## 9. Current test status (prototype, 2026-12-15)

| Suite | Status |
|---|---|
| Unit | None dedicated; some pure behavior (national-ID hash-key resolution, Jalali month bounds/dates) is covered in feature tests |
| Feature | **136 tests / 773 assertions passed** on in-memory SQLite; same suite passed on a separate MariaDB 11.8.10 test database (non-parity, **not** MySQL 8.4). Covers auth, RBAC/tenancy, organization/employees, F03 contracts/allowances/salary changes, attendance import/period/preflight, attendance administration close/reopen/void/correction/overnight/pagination/throttling, audit, P2-02b identity hardening, extension points, rule packs and holidays/workweek |
| Browser smoke | Committed zero-dependency Chromium CDP harness `scripts/qa/smoke.mjs` (W0-E-04): one page per run, login optional, text/heading/path assertions, console-error/exception/failed-navigation failure, screenshot + JSON summary under ignored `storage/qa/`; verified in [`BROWSER_SMOKE.md`](BROWSER_SMOKE.md). Smoke gate only |
| E2E | No committed Playwright suite or multi-step E2E; temporary Chromium harness ran browser checks for layout/F03/auth-user-admin/attendance/administration screens (0 overflow/console errors) |
| Accessibility | No formal keyboard/screen-reader/contrast suite; overflow, zoom, print, and browser smoke checks recorded in handoff/`LAYOUT_VERIFICATION.md` |
| Security | Partial feature coverage (tenant isolation, role denial, audit immutability, credential-free audit, reset/token/session behavior, key fail-closed, attendance CSV/row limits, tenant checks and write throttling); no independent penetration test |
| Performance | Fixture and smoke checks only; `W0-E-03` 250-employee baseline pending (attendance 250-row functional case only) |
| Backup/restore | None |
| MySQL 8.4 | **Not run — blocked** (MariaDB substitution only; P2-02b acceptance open) |

Green feature tests do not prove payroll correctness, accessibility, or production security, and must not be described as MySQL 8.4 evidence.
