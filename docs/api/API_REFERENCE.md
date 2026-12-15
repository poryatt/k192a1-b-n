# API and Internal Contracts

**Status:** No public API in MVP (ADR-009)  
**Purpose:** Document internal service contracts and future API conventions without building speculative endpoints.

---

## 1. MVP position

- Server-rendered Blade application.
- No `/api` routes for external consumers.
- Internal boundaries are application services, DTOs, and domain events.
- Controllers are thin adapters; they do not contain payroll logic.
- The current non-production prototype exposes only Blade web routes (auth/password reset, organization, employees, contracts, allowances, attendance, audit, owner user administration). No JSON API or public contract exists yet; auth/user-admin behavior is recorded in ADR-016, attendance import/preflight in ADR-017, and attendance administration in ADR-018.

### 1.1 Prototype attendance routes (web, not public API)

| Method | Path | Ability | Purpose |
|---|---|---|---|
| GET | `/attendance` | `attendance.view` | Period list (paginated) |
| POST | `/attendance/periods` | `attendance.manage` | Create a Jalali period from year/month |
| GET | `/attendance/template` | `attendance.view` | Static CSV template download |
| GET | `/attendance/periods/{period}` | `attendance.view` | Preflight, batches, pending queue, correction forms, paginated day table |
| POST | `/attendance/periods/{period}/import` | `attendance.manage` | Import the strict attendance CSV (10/min per user) |
| POST | `/attendance/periods/{period}/close` | `attendance.manage` | Close the period after a ready attendance preflight |
| POST | `/attendance/periods/{period}/reopen` | `attendance.manage` | Reopen a closed period with a 5–200 character reason |
| POST | `/attendance/periods/{period}/days/{day}/correct` | `attendance.manage` | Append an accepted-day first-in/last-out correction with a reason |
| POST | `/attendance/batches/{batch}/void` | `attendance.manage` | Void an import batch without deleting it, with a reason |
| POST | `/attendance/punches/{punch}/resolve` | `attendance.manage` | Assign or exclude a pending punch with a reason (30/min per user) |

All routes are session-authenticated, CSRF-protected, and company-scoped by policy. Period create/close/reopen, batch void and day correction share the `attendance-admin` limiter (20/min per user). Exceeding a limiter returns a Persian 429 page. They are not an external API and have no versioning promise.

### 1.2 Prototype calendar routes (web, not public API)


| Method | Path | Ability | Purpose |
|---|---|---|---|
| GET | `/time/holidays` | `time.view` | Company holiday list (paginated, Jalali dates) |
| POST | `/time/holidays` | `time.manage` | Create a company holiday from a Jalali or ISO date (10/min per user) |
| DELETE | `/time/holidays/{holiday}` | `time.manage` | Delete a company holiday with an audit snapshot (10/min per user) |
| GET | `/time/workweek` | `time.view` | Edit the seven company weekdays |
| PUT | `/time/workweek` | `time.manage` | Replace the working weekdays (10/min per user) |

Session-authenticated, CSRF-protected, company-scoped by `HolidayPolicy`/`WorkweekDayPolicy`; cross-company ids return 404. `weekday` is `0 = شنبه … 6 = جمعه`. Holidays are always written as synthetic and are not an official calendar; there is no working-day JSON API.

### 1.3 Prototype leave routes (web, not public API)

| Method | Path | Ability | Purpose |
|---|---|---|---|
| GET | `/leave` | `leave.view` | Leave type and entry list with employee/status/date filters, Jalali dates and pagination |
| POST | `/leave/types` | `leave.manage` | Create a company leave type (10/min per user) |
| POST | `/leave/entries` | `leave.manage` | Create a pending leave entry; working days come from the company calendar (10/min per user) |
| GET | `/leave/entries/{leaveEntry}/edit` | `leave.manage` | Edit a pending leave entry (non-pending redirects to `/leave`) |
| PUT | `/leave/entries/{leaveEntry}` | `leave.manage` | Update a pending leave entry and recompute working days (10/min per user) |
| POST | `/leave/entries/{leaveEntry}/approve` | `leave.approve` | Approve a pending entry (10/min per user) |
| POST | `/leave/entries/{leaveEntry}/reject` | `leave.approve` | Reject a pending entry (10/min per user) |
| POST | `/leave/entries/{leaveEntry}/cancel` | `leave.manage` | Cancel a pending or approved entry; optional reason is recorded on the audit log (10/min per user) |

All routes are session-authenticated, CSRF-protected, and company-scoped by
policy; cross-company IDs return 404. Leave entries do not mutate attendance
punches and do not affect payroll in W1. `owner` holds
`leave.view`/`leave.manage`/`leave.approve`, `hr` holds
`leave.view`/`leave.manage`, and `accountant` holds `leave.view` only.

## 2. Internal service contracts (proposed)

```php
interface RulePackResolver {
    public function forPeriod(CompanyId $company, PayPeriod $period): RulePackSnapshot;
}

interface PayrollCalculator {
    public function calculate(PayrollInput $input, RulePackSnapshot $pack): PayrollResult;
}

interface PreflightChecker {
    public function check(PayrollInput $input, RulePackSnapshot $pack): PreflightResult;
}

interface InsuranceExportBuilder {
    public function build(PayrollRun $run, RulePackSnapshot $pack): ExportArtifact;
}

interface TaxReportBuilder {
    public function build(PayrollRun $run, RulePackSnapshot $pack): TaxReport;
}

interface PayslipBuilder {
    public function build(PayrollItem $item): PayslipView;
}
```

### DTO principles

- Immutable readonly classes where possible.
- Money as integer rial value object; no floats.
- Explicit `companyId` on every request DTO.
- No Eloquent models in domain DTOs.
- Stable error codes; Persian messages at the presentation boundary.

### 2.1 Implemented prototype attendance services

```php
final class AttendanceImportService
{
    public function importUploadedFile(PayPeriod $period, UploadedFile $file, User $actor): AttendanceImportBatch;
    public function importContents(PayPeriod $period, string $contents, string $originalName, ?User $actor): AttendanceImportBatch;
    public function resolve(AttendancePunch $punch, string $action, ?int $employeeId, string $reason, User $actor): AttendancePunch;
    public function voidBatch(AttendanceImportBatch $batch, string $reason, User $actor): AttendanceImportBatch;
    public function correctDay(PayPeriod $period, AttendanceDay $day, string $firstIn, string $lastOut, string $reason, User $actor): AttendanceDayCorrection;
    public function rebuildDay(int $companyId, int $employeeId, string $workDate): void;
}

final class AttendancePreflight
{
    /** @return array{status: 'blocked'|'warning'|'ready', can_proceed: bool, issues: list<array{severity: string, code: string, message: string}>, counts: array<string, int>} */
    public function evaluate(PayPeriod $period): array;
}
```

`importContents` is the testable core; `importUploadedFile` reads the uploaded bytes and delegates. Validation failures throw `ValidationException` with Persian messages. Import/resolve/void/correction run inside database transactions and write append-only audit entries. `AttendancePreflight` ignores voided batches and pending punches inside them, is read-only, and validates attendance completeness only, not payroll or legal correctness. A corrected day keeps its corrected first-in/last-out while `rebuildDay` updates only `punch_count`; overnight out-times are interpreted on the next local day. Closing an attendance period is not a payroll lock.

### Domain events (examples)

- `PayrollCalculated`, `PayrollApproved`, `PayrollLocked`
- `AttendanceImported`, `AttendanceCorrected`
- `FilingExportFailed`, `BackupFailed`
- `RulePackActivated`

Events are in-process; no message broker in MVP.

## 3. Controller conventions (internal)

- Route model binding + policy check.
- FormRequest for writes.
- Service call returns a result DTO; controller maps to view/redirect.
- Flash messages in Persian; no PII.
- Downloads stream through authorized controllers.

## 4. Future public API (only if approved)

### Versioning

- `/api/v1/...`; breaking changes require a new version.
- Deprecation policy documented before first consumer.

### Authentication

- Laravel Sanctum tokens; per-tenant scopes.
- Token abilities map to permissions; no wildcard by default.
- Tokens expire; revocation supported.

### Conventions

| Topic | Convention |
|---|---|
| Content type | `application/json; charset=utf-8` |
| IDs | Opaque strings/ULIDs or integers; never expose sequential IDs without authorization |
| Pagination | Cursor or page/size with stable ordering |
| Filtering | Explicit allowlist; no raw SQL |
| Errors | `{ "error": { "code": "...", "message": "...", "fields": {...}, "request_id": "..." } }` |
| Idempotency | `Idempotency-Key` header for writes |
| Rate limits | Per token/tenant; `429` with `Retry-After` |
| Dates | ISO 8601 Gregorian in transport; Jalali presentation in UI |
| Money | Integer rials; explicit `currency: "IRR"` |
| PII | Masked by default; full value only with explicit scope and audit |

### Candidate endpoints (not approved)

- `POST /api/v1/auth/token`
- `GET /api/v1/employees`
- `GET /api/v1/payroll-runs/{id}`
- `GET /api/v1/payslips/{id}`
- `POST /api/v1/attendance/imports`

Do not implement until a real consumer, threat model, and tests exist.

## 5. Export/file contracts

Files are the MVP integration surface:

- Insurance list: versioned columns, header row, Latin digits, checksum, audit.
- Tax report: monthly/annual, reconciled totals.
- Payslip: A4 print/PDF via browser.
- Reconciliation extract: documented columns; no hidden transformations.
- CSV: UTF-8 with BOM where Excel requires it; formula-injection escaping.

Exact column layouts are **unresolved** until real accepted samples are obtained.

## 6. Error codes (internal baseline)

| Code | Meaning |
|---|---|
| `AUTH_INVALID` | Invalid credentials |
| `AUTH_FORBIDDEN` | Not authorized for this action/record |
| `TENANT_MISMATCH` | Record not in the active company |
| `VALIDATION_FAILED` | Field validation failed |
| `RULE_PACK_MISSING` | No active pack for the period |
| `RULE_PACK_OVERLAP` | Overlapping active packs |
| `PREFLIGHT_BLOCKING` | Blocking issues prevent calculation/export |
| `RUN_IMMUTABLE` | Run is approved/locked |
| `RUN_VERSION_CONFLICT` | Stale optimistic version |
| `IMPORT_ROW_ERROR` | Row-level import failure |
| `EXPORT_FAILED` | Export generation failure |
| `FILE_INVALID` | Upload type/size/content rejected |

Messages are Persian at the UI; codes are stable for tests/logs.

## 7. Contract testing

- DTO/serialization tests for stable shapes.
- Export header/column tests.
- Calculation hash reproducibility tests.
- Future API: OpenAPI + contract tests before external use.
