# S15 — Attendance device adapter & authenticated push endpoint (ADR-030)

## 1. Goal (≤5 lines) and ledger IDs covered
Add V2 F20: one generic authenticated HTTP push endpoint for attendance devices, hashed company-scoped device tokens, a middleware that never creates a user session, an `AttendanceDeviceAdapter` interface + reference HTTP push adapter converting generic JSON/CSV into the existing `AttendanceImportService` path (same file dedupe, pending-unknown-employee semantics, open-period guard), CLI token issuance, audits, and ADR-030 (narrow ADR-009 exception).
Ledger IDs built: L-215 (`AttendanceDeviceAdapter`, reference HTTP push endpoint, token hashing/scope/throttle); L-216 owner-gated (`G-DEVICE`): vendor protocols/SDKs (ZKTeco etc.) are not implemented; safe default is generic JSON/CSV push only with bearer device token; unlock only after owner supplies real device samples/protocol approval.
No new ADR number beyond ADR-030.

## 2. Status now: existing code to KEEP / MODIFY / DELETE (paths + reason)
| Path | Action | Evidence / reason |
|---|---|---|
| `app/Models/{AttendanceDeviceToken}.php`, `app/Services/Attendance/*`, `app/Http/Middleware/AuthenticateAttendanceDevice.php`, `app/Http/Controllers/Attendance/DevicePushController.php`, `app/Http/Requests/Attendance/DevicePushRequest.php`, `app/Console/Commands/IssueAttendanceDeviceToken.php` | CREATE | `rg -n "AttendanceDevice|DeviceToken|device.push" app routes` → no matches; no device adapter/token/endpoint exists (L-215). |
| `database/migrations/2026_12_20_150100_create_attendance_device_tokens_table.php` | CREATE | No device token table/migration. |
| `routes/public/device_api.php` | CREATE | No `routes/public` dir; S00 adds public glob outside auth; no API route exists (all 81 baseline routes are web/guest). |
| `app/Services/Time/AttendanceImportService.php`, `AttendanceImportBatch`, `AttendancePunch`, `PayPeriod` | KEEP | `AttendanceImportService::importContents(PayPeriod $period,string $contents,string $originalName,?User $actor): AttendanceImportBatch` (`app/Services/Time/AttendanceImportService.php:19-63`) already enforces open period, 2MB, 5000 rows, header, file dedupe, pending unknown rows; consumed unchanged. |
| `app/Support/Audit/Map/attendance.php` | KEEP | Existing attendance audit labels; S15 adds separate `attendance_devices.php` (audit prefix `attendance_device.`), no edit to attendance map. |
| `bootstrap/app.php`, `routes/web.php`, `app/Models/User.php` | KEEP | S00/S01 own glob/loader/middleware; S15 route file attaches its own middleware class, no alias needed; public endpoint never logs in a user. |
| `docs/decisions/ADR-009-*` | KEEP | Read/cite existing ADR-009; ADR-030 records the narrow exception. |

## 3. Scope in / out (out = explicit)
In: one migration/table/model/factory; `DeviceTokenService` (issue/verify/revoke, hashed tokens, prefix, expiry); `AttendanceDeviceAdapter` interface; `HttpPushAttendanceDeviceAdapter` (JSON or CSV body → CSV → `AttendanceImportService::importContents`); `AuthenticateAttendanceDevice` middleware; `DevicePushRequest` + `DevicePushController` JSON-only endpoint; `IssueAttendanceDeviceToken` console command; audit map/actions; ADR-030; tests.
Out: vendor device protocols, SDKs, discovery, biometric templates, ZKTeco/other parsing (`G-DEVICE`); modifying existing import/dedupe/pending semantics; modifying existing attendance tables or UI; device admin HTTP UI; token revocation UI; sessions/cookies for devices; new permissions/roles; npm/Node/Vite; new dependencies; XLSX; editing S00/S01/S05 files.

## 4. Actors and permissions (role × action matrix; permission names from 07)
No new permission/role. Device authentication is bearer token in `attendance_device_tokens`, scoped to one company and never linked to a human user session. Console command runs operator CLI (no HTTP).
| Action / route | owner/accountant/hr/employee session | valid device token | missing/invalid/revoked/expired token | Enforcement |
|---|---|---|---|---|
| `POST /api/attendance/push` | 401 JSON (no session auth; route public) | allow own company only | 401 JSON «توکن دستگاه معتبر نیست.» | `AuthenticateAttendanceDevice` verification + company scope from token |
| `php artisan attendance:device-token <company_id> <name> [--expires-days=]` | CLI only | — | — | command validates company/name, prints plaintext once |
Cross-company `pay_period_id` in body rejected 422/validation without leaking existence; other-company tokens cannot import. No device token can access any authenticated web route or other company data.

## 5. Database: for each table — columns, types, PK, FKs (ON DELETE), unique, indexes, constraints; migration filenames from 07; model + factory
Migration `database/migrations/2026_12_20_150100_create_attendance_device_tokens_table.php`:
```php
Schema::create('attendance_device_tokens', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
    $table->string('name', 120);
    $table->char('token_hash', 64)->unique();
    $table->string('token_prefix', 12);
    $table->timestamp('last_used_at')->nullable();
    $table->timestamp('expires_at')->nullable();
    $table->timestamp('revoked_at')->nullable();
    $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    $table->index(['company_id', 'revoked_at', 'expires_at'], 'attendance_device_tokens_company_active_index');
    $table->index(['company_id', 'name'], 'attendance_device_tokens_company_name_index');
});
```
`down()` drops table. No plaintext token column. `App\Models\AttendanceDeviceToken`: `BelongsToCompany`; `$fillable=['company_id','name','token_hash','token_prefix','last_used_at','expires_at','revoked_at','issued_by']`; hidden `token_hash`; casts `last_used_at/expires_at/revoked_at=>'datetime'`; `isUsable(?CarbonInterface $now=null): bool` (`revoked_at===null && (expires_at===null || expires_at->isFuture())`); `company()` relation; no factory needed? factory `database/factories/AttendanceDeviceTokenFactory.php` included for tests, creates token via `DeviceTokenService`-shaped hash or explicit hash (never asserts plaintext storage). Audit map `attendance_devices.php` separate.

## 6. Rules (numbered, each testable; legal values only via rule packs)
1. Token issuance (CLI/service): `IssueAttendanceDeviceToken` signature `attendance:device-token {company_id : شناسهٔ شرکت} {name : نام دستگاه} {--expires-days= : انقضای توکن بر حسب روز (اختیاری)}`; parses company id, finds `Company::query()->find($id)` else prints «شرکت با این شناسه یافت نشد.» and returns `FAILURE`; validates name trimmed 1..120 else «نام دستگاه الزامی است و حداکثر ۱۲۰ نویسه است.»; optional expires-days positive int 1..3650 else «مدت انقضا باید بین ۱ تا ۳۶۵۰ روز باشد.»; calls `DeviceTokenService::issue($company, $name, $expiresInDays, null)`; prints only «توکن دستگاه ساخته شد و فقط همین بار نمایش داده می‌شود:» + plaintext token + token id/prefix/expiry (never prints hash/name PII); returns `SUCCESS`.
2. Token storage/service: `DeviceTokenService::issue(Company $company, string $name, ?int $expiresInDays = null, ?User $actor = null): array` requires name non-blank ≤120 (else `ValidationException` key `name`), company exists; generates `plainToken='kdt_'.bin2hex(random_bytes(32))` (70 chars), hash `hash('sha256',$plainToken)`, prefix `substr($plainToken,0,12)`, expires `now()->addDays($expiresInDays)` if given; creates `AttendanceDeviceToken` in `DB::transaction`; emits `attendance_device.token_issued` after `{token_id,token_prefix,company_id,expires_at}` (never plaintext/hash); returns `['token'=>$plainToken,'id'=>$token->id,'prefix'=>$token->token_prefix,'expires_at'=>$token->expires_at?->toIso8601String()]`; plaintext never stored/logged/audited. `verify(string $plainToken): ?AttendanceDeviceToken` hashes with sha256, queries explicit `where('token_hash',$hash)` with `withoutGlobalScopes()`, ensures token usable (`isUsable()`) and company exists with status active else null; touches `last_used_at=now()` only for verified token (update single column, no audit); returns token or null. `revoke(AttendanceDeviceToken $token, ?User $actor = null): AttendanceDeviceToken` sets `revoked_at=now()` once if null; audits `attendance_device.token_revoked` after `{token_id,token_prefix}`; service method available for tests/CLI, no HTTP route.
3. Middleware: `AuthenticateAttendanceDevice::handle(Request $request, Closure $next): Response` extracts bearer token from `Authorization: Bearer <token>` or `X-Device-Token`; blank/malformed/wrong/revoked/expired/unknown-company token → JSON 401 `{ "message": "توکن دستگاه معتبر نیست." }` with `Cache-Control: no-store`; never authenticates a user (`Auth::check()` remains false), never starts session, never reveals whether token exists; on success sets request attributes `attendance_device_token` and `attendance_device_company_id`, calls next; any exception in verification fails closed 401 (no stack traces/PII); updates `last_used_at` best-effort inside verify. Middleware is attached directly by route file (no bootstrap alias edit).
4. Payload validation: `DevicePushRequest` authorize returns true only when request attribute `attendance_device_token` is an `AttendanceDeviceToken` instance (middleware must have run; else 403 JSON «توکن دستگاه معتبر نیست.»); rules: `pay_period_id` `['required','integer', Rule::exists('pay_periods','id')->where(fn($q)=>$q->where('company_id',$this->attributes->get('attendance_device_company_id')))]`; `format` `['required','string','in:csv,json']`; `csv` nullable required_if format,csv `['nullable','required_if:format,csv','string','max:2097152']`; `rows` nullable required_if format,json `['nullable','required_if:format,json','array','max:5000']`; `rows.*.employee_no` required_with rows `['required_with:rows','string','max:64']`; `rows.*.work_date`/`check_in`/`check_out` strings max 32; exact messages: `pay_period_id.required` «شناسهٔ دورهٔ کارکرد الزامی است.» / `.exists` «دورهٔ کارکرد انتخاب‌شده در همین شرکت ثبت نشده است.»; `format.in` «قالب ارسال باید csv یا json باشد.»; `csv.required_if` «برای قالب csv، مقدار content/متن CSV الزامی است.»; `rows.required_if` «برای قالب json، آرایهٔ rows الزامی است.»; `rows.max` «حداکثر ۵۰۰۰ ردیف در هر ارسال مجاز است.»; `csv.max` «حجم محتوای ارسالی بیش از ۲ مگابایت است.». No request accepts company_id, user_id, file path or token.
5. Adapter contract/reference: `App\Services\Attendance\AttendanceDeviceAdapter` interface declares `public function push(AttendanceDeviceToken $token, array $payload): AttendanceImportBatch;`; `HttpPushAttendanceDeviceAdapter` implements it, injects `AttendanceImportService`, verifies token company active/usable and same company period (`PayPeriod::withoutGlobalScopes()->where('company_id',$token->company_id)->whereKey($payload['pay_period_id'])->first()` else ValidationException key `pay_period_id`); for `format=csv` uses `$payload['csv']`; for `format=json` converts rows into canonical CSV using `AttendanceImportService::HEADER` (`employee_no,work_date,check_in,check_out`) with `fputcsv` to temp stream and CRLF/UTF-8, rejecting non-scalar/missing column rows with ValidationException key `rows` «ردیف‌های JSON باید دقیقاً ستون‌های employee_no، work_date، check_in و check_out را داشته باشند.»; calls `$this->imports->importContents($period, $contents, 'device-'.$token->token_prefix.'.'.($format==='csv'?'csv':'json'), null)` unchanged; no new parsing/dedupe rules; returns batch; audits `attendance_device.push_accepted` after `{device_token_id,device_prefix,pay_period_id,batch_id,total_rows,accepted_rows,pending_rows,rejected_rows}` (no names/PII/payload); validation/closed-period/duplicate-file failures bubble to controller; controller catches `ValidationException`, emits `attendance_device.push_rejected` after `{device_token_id,device_prefix,pay_period_id,error_count}` (no payload/PII), returns JSON 422 `{ "message": "محتوای ارسالی دستگاه معتبر نیست.", "errors": ... }`.
6. Response/HTTP: `DevicePushController::push(DevicePushRequest $request): JsonResponse` uses validated data, gets token from request attribute, calls adapter; returns 201 JSON `{ "batch_id": int, "pay_period_id": int, "total_rows": int, "accepted_rows": int, "pending_rows": int, "rejected_rows": int }` with `Content-Type: application/json; charset=UTF-8`, `Cache-Control: no-store`, `X-Content-Type-Options: nosniff`; on `ValidationException` returns JSON 422 as rule 5; never returns user/session cookies; no HTML error page for API path (bootstrap `shouldRenderJsonWhen` already treats `api/*`, S15 also sets Accept/expects JSON).
7. Failure/atomicity/tenancy/PII/no-legal-values: all token/period/import queries explicit `company_id`; cross-company token/period reject 422/401 without cross-tenant existence leak; token plaintext appears only in CLI output once and test variables, never DB/audit/log/exception; hashes use SHA-256; no legal rates/dates/thresholds hardcoded; dates remain Jalali/Gregorian accepted by existing import service only; concurrent pushes rely on existing import service transaction/dedupe/locks; no new dependency/Node/Vite.
8. ADR-030 content: record narrow exception to ADR-009 (no public API) for `POST /api/attendance/push` only; token auth/no user session; company-scoped hashed tokens; generic JSON/CSV only; vendor protocols remain gated (`G-DEVICE`); rate limit and audit rules; safe default no vendor SDK; exact file `docs/decisions/ADR-030-attendance-device-push-endpoint.md`.

## 7. Service API: class, method signatures, exceptions, audit actions emitted (payload fields)
- `App\Services\Attendance\DeviceTokenService`: `issue(Company $company, string $name, ?int $expiresInDays = null, ?User $actor = null): array`; `verify(string $plainToken): ?AttendanceDeviceToken`; `revoke(AttendanceDeviceToken $token, ?User $actor = null): AttendanceDeviceToken`; throws `ValidationException` key `name`; audits `attendance_device.token_issued` after `{token_id,token_prefix,company_id,expires_at}` and `attendance_device.token_revoked` after `{token_id,token_prefix}`.
- `App\Services\Attendance\AttendanceDeviceAdapter` (interface): `push(AttendanceDeviceToken $token, array $payload): AttendanceImportBatch`.
- `App\Services\Attendance\HttpPushAttendanceDeviceAdapter` (implements interface; injects `AttendanceImportService`): `push(...): AttendanceImportBatch`; throws `ValidationException` keys `pay_period_id`,`rows`; audits `attendance_device.push_accepted` after allowlisted batch counters.
- `App\Http\Middleware\AuthenticateAttendanceDevice`: `handle(Request $request, Closure $next): Response`; attributes set; JSON 401.
- `App\Http\Controllers\Attendance\DevicePushController`: `push(DevicePushRequest $request): JsonResponse`; catches `ValidationException` (§6 rule 5); audits `attendance_device.push_rejected`; thin controller.
- `App\Console\Commands\IssueAttendanceDeviceToken`: signature §6 rule 1; returns `SUCCESS|FAILURE`; prints plaintext once.
- `App\Models\AttendanceDeviceToken` helpers §5; `AttendanceDeviceTokenFactory` state helper `expired()`, `revoked()`; no other services called besides existing import service.

## 8. FormRequests: rules + exact Persian messages; authorize()
`App\Http\Requests\Attendance\DevicePushRequest`:
- `authorize(): bool` returns `$this->attributes->get('attendance_device_token') instanceof AttendanceDeviceToken`; failure JSON 403 «توکن دستگاه معتبر نیست.».
- `rules(): array` as §6 rule 4 (company-scoped `Rule::exists`, conditional csv/rows validation, array max 5000, 2MB content cap).
- `messages(): array` exact set in §6 rule 4; additional `rows.array` «ردیف‌های ارسال باید آرایه باشند.»; `rows.*.employee_no.max` «کد پرسنلی حداکثر ۶۴ نویسه است.»; `rows.*.work_date.max` / `.check_in.max` / `.check_out.max` «مقدار تاریخ/ساعت حداکثر ۳۲ نویسه است.».
No FormRequest for token issue (console only). No user-supplied company/allowed fields accepted.

## 9. Routes: method, URI, name, middleware, throttle, controller@method
`routes/public/device_api.php` (loaded outside `auth`/`active` by S00 public glob; route itself attaches middleware and JSON response):
| Method | URI | Name | Middleware / throttle | Controller@method |
|---|---|---|---|---|
| POST | `/api/attendance/push` | `attendance.device.push` | `api` (S00 loader) + `AuthenticateAttendanceDevice` + `throttle:60,1`; JSON only | `DevicePushController@push` |
No web/auth routes added; no public route other than this; route name prefix `attendance.device.`; adds exactly 1 route to snapshot (baseline 81 + earlier slices + 1). Command route not HTTP; console auto-discovery via Laravel 13 `app/Console/Commands`.

## 10. Views and UI: files, components reused, exact Persian labels/buttons/messages, empty/error states
No Blade view/CSS/nav/UI in S15 (JSON-only endpoint per 07; no new permissions/UI). Responses/errors exact JSON messages in §6/§8:
- 201 success object rule 6 (keys as listed, ints).
- 401 invalid/missing token `{ "message": "توکن دستگاه معتبر نیست." }`.
- 403 authorize failure `{ "message": "توکن دستگاه معتبر نیست." }`.
- 422 validation/closed-period/duplicate file uses Laravel JSON `{ "message": "محتوای ارسالی دستگاه معتبر نیست.", "errors": { ... } }`; existing import error messages preserved (e.g. closed period «این دوره بسته شده است و ورود کارکرد تازه در آن مجاز نیست.»; duplicate file existing message; unknown employee stored pending).
- 429 throttle default JSON/HTML per Laravel `api` path renders JSON 429 «Too Many Attempts.»? Keep framework JSON; no custom view.
No PII in any response beyond counts/ids; no HTML/CSS/JS added.

## 11. Audit labels (Persian) for app/Support/Audit/Map/<domain>.php
New `app/Support/Audit/Map/attendance_devices.php`:
- actions: `'attendance_device.token_issued' => 'صدور توکن دستگاه حضور و غیاب'`, `'attendance_device.token_revoked' => 'ابطال توکن دستگاه حضور و غیاب'`, `'attendance_device.push_accepted' => 'پذیرش ارسال دستگاه حضور و غیاب'`, `'attendance_device.push_rejected' => 'رد ارسال دستگاه حضور و غیاب'`.
- entities: `'AttendanceDeviceToken' => 'توکن دستگاه حضور و غیاب'`, `'AttendanceImportBatch' => 'فایل ورود کارکرد'`.
- fields: `token_id` «شناسهٔ توکن», `token_prefix` «پیشوند توکن», `device_token_id` «توکن دستگاه», `device_prefix` «پیشوند دستگاه», `pay_period_id` «دورهٔ کارکرد», `batch_id` «فایل ورود کارکرد», `total_rows` «کل ردیف‌ها», `accepted_rows` «ردیف‌های پذیرفته», `pending_rows` «ردیف‌های در انتظار», `rejected_rows` «ردیف‌های ردشده`, `expires_at` «انقضا», `error_count` «تعداد خطاها». Never token plaintext/hash or employee PII.

## 12. Tests: file names and the list of test method names (success, validation, 403, other-company, rule edge cases) + one wiring assertion ("proof it is connected")
`tests/Feature/AttendanceDeviceAdapterTest.php` (new; `RefreshDatabase`, `InteractsWithTenancy`; 14 methods): 1 `test_issue_command_stores_only_hash_prints_token_once_and_validates_company_and_name` · 2 `test_token_service_verify_accepts_active_and_rejects_missing_expired_revoked_or_inactive_company` · 3 `test_middleware_returns_json_401_without_authenticating_and_accepts_bearer_and_header` · 4 `test_push_endpoint_requires_middleware_token_and_rejects_missing_invalid` · 5 `test_csv_push_feeds_existing_import_service_and_returns_batch_counts` · 6 `test_json_push_converts_rows_to_canonical_csv_and_keeps_pending_unknown_employee` · 7 `test_duplicate_file_and_closed_period_are_rejected_through_existing_import_rules` · 8 `test_payload_validation_rejects_bad_format_missing_content_foreign_period_and_bad_json_rows` · 9 `test_device_token_is_company_scoped_and_foreign_period_is_rejected_without_leak` · 10 `test_rate_limit_applies_at_sixty_per_minute_and_no_session_cookie_is_set` · 11 `test_token_issue_verify_revoke_and_push_audits_are_redacted_and_labelled` · 12 `test_revocation_and_expiry_immediately_block_push` · 13 `test_adr_030_and_public_route_glob_and_no_dependency_added` · 14 `test_public_push_route_wiring_middleware_request_adapter_import_audit` (**wiring assertion**: creates company/workweek/employee/period via factories, issues token via service/command, posts public `attendance.device.push` with bearer token -> asserts route loaded outside auth by S00 public glob, middleware ran, `DevicePushRequest`, `HttpPushAttendanceDeviceAdapter`, `AttendanceImportService` batch/punches rows created, JSON shape, audit tails `attendance_device.push_accepted`, and missing token yields 401 JSON). Existing attendance tests stay green; no skipped/deleted tests; descriptors synthetic.

## 13. Integration: Provides (signatures others may call) / Requires (from which slice, exact signatures)
Provides:
- `DeviceTokenService::issue/verify/revoke`, `AttendanceDeviceAdapter` interface + `HttpPushAttendanceDeviceAdapter::push`, `AttendanceDeviceToken` model/table, `attendance.device.push` route, middleware, command, audit labels; future vendor adapters only need implement interface and register without editing attendance import service; S15 ADR-030.
Requires:
- S00: `routes/web.php` loads `routes/public/*.php` outside auth/active with `api` middleware group (or equivalent public loader); `AuditMap` globs `Map/*.php`; `RolesAndPermissionsSeeder` unaffected. S00 must land before S15 (wave 0).
- S01: `Database`/`Company` `status`; `AuditLog::record(string $action,string $entityType,?int $entityId=null,?int $companyId=null,?array $before=null,?array $after=null,?string $reason=null): self`; `BelongsToCompany`; error JSON handling in `bootstrap/app.php` (`$request->is('api/*')` existing).
- S05: `AttendanceImportService::importContents(PayPeriod $period, string $contents, string $originalName, ?User $actor): AttendanceImportBatch`; existing import messages/dedupe/pending behavior; `PayPeriod` `company_id`,`status`; `AttendanceImportBatch` counters (`total_rows`,`accepted_rows`,`pending_rows`,`rejected_rows`).
- Existing: `Company` model/status, `User` nullable actor, `PayPeriod::withoutGlobalScopes()`, `DB::transaction`, `Illuminate\Support\Facades\Route`, `Illuminate\Support\Str`/random_bytes, `fputcsv`, Laravel throttle middleware, `ValidationException`/JSON responses, `x-fa-num` not used; no new dependencies.

## 14. Files created/modified (exact paths, ≤12 excluding tests) — must match 06_OWNERSHIP_MAP
1 `database/migrations/2026_12_20_150100_create_attendance_device_tokens_table.php` · 2 `app/Models/AttendanceDeviceToken.php` · 3 `app/Services/Attendance/DeviceTokenService.php` · 4 `app/Services/Attendance/AttendanceDeviceAdapter.php` · 5 `app/Services/Attendance/HttpPushAttendanceDeviceAdapter.php` · 6 `app/Http/Middleware/AuthenticateAttendanceDevice.php` · 7 `app/Http/Controllers/Attendance/DevicePushController.php` · 8 `app/Http/Requests/Attendance/DevicePushRequest.php` · 9 `routes/public/device_api.php` · 10 `app/Console/Commands/IssueAttendanceDeviceToken.php` · 11 `app/Support/Audit/Map/attendance_devices.php` · 12 `database/factories/AttendanceDeviceTokenFactory.php`.
All 12 in 07 §2 S15 pool. Not counted (tests/docs): `tests/Feature/AttendanceDeviceAdapterTest.php`, `docs/decisions/ADR-030-attendance-device-push-endpoint.md`. Explicit pool omissions: none (all 12 pool application files used; docs/ADR excluded from cap).

## 15. Must NOT do (table)
| Do not | Why |
|---|---|
| Implement vendor protocols/SDKs or claim ZKTeco compatibility before owner samples | `G-DEVICE` L-216 owner gate; generic JSON/CSV only |
| Add HTTP routes outside `/api/attendance/push` or expose authenticated web UI for devices | ADR-030 narrow exception to ADR-009 |
| Store plaintext token, log/audit/return hash, or authenticate a human user/session from device token | Token security/PII; L-215 |
| Change existing import dedupe/pending/error semantics, attendance tables, or S05 services | Ownership; reuse proven path |
| Allow any token to submit to another company's period or closed period | Tenancy/closed-period hard rule |
| Add dependency/Node/Vite/XLSX or new permission/role; edit S00/S01/S05 files | Hard rules/slice cap |
| Skip/weaken/delete tests or use real employee/device PII in fixtures | Hard rules |

## 16. Acceptance checklist (commands + expected results)
- `C:\tools\php84\php.exe artisan test tests/Feature/AttendanceDeviceAdapterTest.php` → 14 passed, 0 failed, 0 skipped.
- `C:\tools\php84\php.exe artisan test` → 0 failures, 0 skipped after S01–S14 built.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on 11 touched PHP files + test → clean.
- `C:\tools\php84\php.exe artisan list attendance` → lists `attendance:device-token`; `C:\tools\php84\php.exe artisan attendance:device-token --help` shows args/options; `C:\tools\php84\php.exe scripts/refactor/route-snapshot.php storage/tmp/routes-s15.txt` → post-S14 plus exactly `POST api/attendance/push` named `attendance.device.push` outside auth; `C:\tools\php84\php.exe scripts/refactor/route-verify.php` → `All route actions resolve.`.
- `C:\tools\php84\php.exe artisan migrate:fresh --seed` → `attendance_device_tokens` created; rollback clean; `C:\tools\php84\php.exe artisan assets:css --check` → passes (no CSS).
- `rg -n "plain|token_plain|plainToken" database app/Models app/Support/Audit/Map/attendance_devices.php` → no stored plaintext column (service/test variables only); `rg -n "national_id|bank_account|sheba|insurance_number" app/Services/Attendance app/Http/Controllers/Attendance/DevicePushController.php app/Support/Audit/Map/attendance_devices.php` → no matches; `test -f docs/decisions/ADR-030-attendance-device-push-endpoint.md` → exists.
- Manual: run command, curl POST with bearer CSV/JSON → 201 counts/batch; revoke/expire → 401 JSON; wrong period → 422 without leak; >60 req/min → 429.
