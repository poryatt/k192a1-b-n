# S07 — Payroll basis confirmation & preflight

## 1. Goal (≤5 lines) and ledger IDs covered
Build F09 basis-confirmation snapshot/service and F10 payroll preflight issue catalogue/persistence: pack-driven legal-basis options shown with source and rial impact, an explicit audited per-period confirmation that updates company basis columns, and a deterministic 12-code preflight with persisted issues, phase gating, warning acknowledgment and export blocking.
Ledger IDs: L-010 (company basis columns wired into audited confirmation), L-123 (F09 explicit audited choice), L-124 (F10 catalogue/persistence), L-125 (entity refs, acknowledgment, export gate), L-224 (snapshot/service, deterministic checksum, refusal rules).
Owner gate `G-LEGAL`: no legal value, source, interpretation or insurance-number format vector is invented; every option comes from an effective-dated rule pack.

## 2. Status now: existing code to KEEP / MODIFY / DELETE (paths + reason) — for new slices write "greenfield"
| Path | Action | Evidence / reason |
|---|---|---|
| `app/Services/Payroll/` | CREATE `BasisService`, `PreflightService` | glob shows only `Calculation/PayrollCalculator.php`; no basis/preflight service exists. |
| `app/Models/PayrollPreflightIssue.php` | MODIFY | `:12` says W2-PAY-03 owns checks; `$fillable` `:20-27` lacks entity/ack columns; parent-run scope `:36-49` stays. |
| `database/migrations/2026_12_16_000820_create_payroll_preflight_issues_table.php` | KEEP | `:11-29` has run/employee/code/severity/message/resolved_at only; never edit old migration. |
| `database/factories/PayrollPreflightIssueFactory.php` | KEEP | `:12-27` remains valid when new columns are nullable. |
| `app/Models/Company.php`, `database/migrations/2026_12_13_162300_create_companies_table.php` | KEEP (read/write via service) | basis columns `Company.php:21-25,34-35`; migration `:19-23` nullable, no default. |
| `resources/views/settings/company.blade.php`, `app/Http/Requests/Settings/UpdateCompanyRequest.php` | KEEP | read-only basis card `:131-180`; request `:27-39` rejects basis fields; S07 confirms through its own route, S02 owns settings form. |
| `app/DTO/Payroll/PayrollCalculationInput.php`, `app/Services/Payroll/Calculation/PayrollCalculator.php` | KEEP | basis array `Input.php:21` never read by calculator `:35-70`; composition is S08, not S07. |
| `database/seeders/RolesAndPermissionsSeeder.php` | KEEP (S00 splits) | `:17-61` has no payroll permissions and no `Permissions/` glob; S07 adds only a permissions seeder file. |
| `routes/modules/`, `resources/views/payroll/`, `database/seeders/Permissions/`, `app/Support/Audit/Map/` | CREATE own files | globs: 8 route modules, no `payroll` view/css, no `Permissions/` dir, no payroll audit map; `AuditMap.php:18` globs `Map/*.php`; `routes/web.php:33-37` globs modules. |
| `app/Support/Audit/Map/attendance.php`, `contracts.php`, `rules.php` | KEEP | existing labels untouched; S07 adds only `payroll_readiness.php`. |

## 3. Scope in / out (out = explicit)
In: migration (new confirmations table + additive preflight columns); models; pack-driven basis option catalogue; deterministic snapshot/checksum; explicit audited confirmation updating company basis columns; `payroll.view`/`payroll.manage` seeder; readiness routes/controller/FormRequest/view/nav partial; deterministic preflight catalogue/preview/persistence/status/acknowledgment/export gate service; audit map; feature tests.
Out: legal values/sources/interpretations and insurance-number format vectors (`G-LEGAL`); settings-company editing of basis columns (S02); rule-pack admin/approval (S06); `PayrollRunService`, run creation and calculation composition (S08); payroll run HTTP/UI, warning-ack HTTP route and run policy (S09, `PreflightAckRequest` optional); payslips/filings/accounting/journal export implementations and gate call sites (S10/S11/S16); notifications/deadlines (S12); CSS file `207-payroll-readiness.css` (optional, not created).

## 4. Actors and permissions (role × action matrix; permission names from 07)
| Action | owner | accountant | hr | Enforcement |
|---|---:|---:|---:|---|
| `GET /payroll/readiness` list + `GET /payroll/readiness/{period}` readiness/preflight preview (`payroll.view`) | allow | allow | 403 | controller `abort_unless($user->can('payroll.view'), 403)`; tenant route binding → 404 other company |
| `POST /payroll/readiness/{period}/confirm` (`payroll.manage`) | allow | allow | 403 | `ConfirmBasisRequest::authorize()` + `BasisService::confirm` actor check + `throttle:20,1` |
| Service `evaluate`/`check`/`assertExportAllowed` | called by S08/S09/S10/S11/S16 services | same | denied at HTTP | no route in S07; `acknowledgeWarning` re-checks `payroll.manage` + company |
| Permission seeding | granted `payroll.view`,`payroll.manage` | granted both | none | `PayrollReadinessPermissionsSeeder` additive grants only |

## 5. Database: for each table — columns, types, PK, FKs (ON DELETE), unique, indexes, constraints; migration filenames from 07; model + factory
Migration `database/migrations/2026_12_20_070100_create_payroll_basis_confirmations_table.php` (the single reserved file performs both additive changes):
```php
Schema::create('payroll_basis_confirmations', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
    $table->foreignId('pay_period_id')->constrained('pay_periods')->restrictOnDelete();
    $table->foreignId('rule_pack_id')->constrained('rule_packs')->restrictOnDelete();
    $table->string('status', 20)->default('confirmed'); // confirmed | superseded
    $table->json('basis_json');
    $table->json('snapshot_json');
    $table->char('checksum', 64); // SHA-256 hex, service-set
    $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('confirmed_at');
    $table->timestamp('superseded_at')->nullable();
    $table->timestamps();
    $table->index(['company_id', 'pay_period_id', 'status'], 'payroll_basis_confirmations_period_status_index');
    $table->index(['company_id', 'pay_period_id', 'checksum'], 'payroll_basis_confirmations_period_checksum_index');
});
Schema::table('payroll_preflight_issues', function (Blueprint $table): void {
    $table->string('entity_type', 80)->nullable()->after('employee_id');
    $table->unsignedBigInteger('entity_id')->nullable()->after('entity_type');
    $table->foreignId('acknowledged_by')->nullable()->after('resolved_at')->constrained('users')->nullOnDelete();
    $table->timestamp('acknowledged_at')->nullable()->after('acknowledged_by');
    $table->string('acknowledgement_reason', 200)->nullable()->after('acknowledged_at');
    $table->index(['payroll_run_id', 'resolved_at'], 'payroll_preflight_issues_run_resolved_index');
    $table->index(['payroll_run_id', 'entity_type', 'entity_id'], 'payroll_preflight_issues_run_entity_index');
});
```
`down()`: drop the two preflight indexes, FK `acknowledged_by`, and added preflight columns; then `dropIfExists('payroll_basis_confirmations')`. No unique index on confirmations checksum (re-confirming after changes must be allowed); single current `confirmed` row per company+period is enforced in the service under `lockForUpdate`. Existing preflight columns/indexes/FKs unchanged.
`App\Models\PayrollBasisConfirmation`: `BelongsToCompany`, constants `STATUS_CONFIRMED='confirmed'`, `STATUS_SUPERSEDED='superseded'`, `$fillable=['company_id','pay_period_id','rule_pack_id','status','basis_json','snapshot_json','confirmed_by','confirmed_at','superseded_at']` (checksum assigned as an attribute, not mass-assigned), casts `basis_json`/`snapshot_json` array + `confirmed_at`/`superseded_at` datetime; relations `payPeriod()`, `rulePack()`, `confirmer()` (`confirmed_by`); `updating` allows only `confirmed→superseded` with `superseded_at`, everything else and `deleting` throw `LogicException('تأیید مبناهای حقوق تغییرناپذیر است.')`; no factory (tests create via service/HTTP). `PayrollPreflightIssue`: add `entity_type`, `entity_id`, `acknowledged_by`, `acknowledged_at`, `acknowledgement_reason` to `$fillable`, cast `acknowledged_at` datetime, add `acknowledgedBy(): BelongsTo`, static `entityLabel(?string $type): string` (`Employee`→«کارمند», `PayPeriod`→«دورهٔ کارکرد», `RulePack`→«بستهٔ قواعد», `PayrollRun`→«دورهٔ حقوق», `SalaryChange`→«تغییر مزد», else «موجودیت»); keep existing factory/global scope.

## 6. Rules (numbered, each testable; legal values only via rule packs)
1. Option catalogue is read only from the effective approved pack value `basis.options` (`value_type='json'`): list of objects `{group, code, label_fa, source_reference, rial_impact_rial}`; `group` ∈ `housing_basis|list_total_basis|rounding_policy`; `code` unique per group (1..30 chars), `label_fa` 1..120, `source_reference` 1..191, `rial_impact_rial` int; housing entries add non-negative int `amount_rial` and optional bool `requires_custom_rial`; `list_total_basis` adds int `percent` 0..100. All three groups need ≥1 option; missing/invalid catalogue throws `ValidationException` key `basis` «فهرست گزینه‌های مبناهای قانونی در بستهٔ قواعد مؤثر کامل یا معتبر نیست.». No legal amount/rate/threshold appears in PHP, Blade, config or seeder (tests use synthetic option values).
2. Pack resolution is `RulePackResolver::forDate($company, $period->start_date)`; missing/ambiguous/synthetic-outside-local-testing exceptions propagate; a resolved pack without a 64-hex `checksum` fails closed with `ValidationException` key `basis` «اثر انگشت بستهٔ قواعد مؤثر موجود نیست؛ تأیید مبنا ممکن نیست.».
3. The readiness screen shows every option of every group side by side with `label_fa`, `source_reference` and `rial_impact_rial`; no option is preselected and no hidden default exists.
4. Confirmation requires explicit `housing_basis`, `list_total_basis`, `rounding_policy`, and `pending_bonus_decision` ∈ `exclude|include`; `include` requires non-empty `pending_bonus_source` (≤200). No default decision applies a pending-notification bonus silently.
5. Chosen codes must exist in the matching pack group; an unknown code throws `ValidationException` on that field «گزینهٔ انتخاب‌شده برای مبناهای قانونی معتبر نیست.». If chosen housing option has `requires_custom_rial=true`, integer `housing_custom_rial` ≥ 0 is required (message «برای گزینهٔ سفارشی، مبلغ ریالی را وارد کنید.»); otherwise company `housing_custom_rial` = option `amount_rial`. Company `housing_basis`=housing code, `insurance_total_basis`=list_total option `percent`, `rounding_policy`=rounding code.
6. `confirm` checks actor `can('payroll.manage')` and `actor->company_id === company->id`, and `period->company_id === company->id`; violation throws `AuthorizationException`.
7. `build` snapshot is deterministic and sorted: keys `company_id`, `pay_period{id,year_jalali,month_jalali,start_date,end_date}`, `rule_pack{id,code,checksum,is_synthetic,effective_from,effective_to}`, `options` (catalogue grouped, each group sorted by code), `employees` (active employees sorted by id; `employee_id`, `employee_no`, active contract(s) intersecting period sorted by id with `base_salary_rial = baseSalaryOn(period.end_date)`, allowances effective in period sorted by allowance_type_id/effective_from/id, salary changes up to period end sorted by effective_date/id, attendance `{days,complete_days,incomplete_days}`, approved leave `leave_days_by_type` sorted by leave_type_id). No name/national-id/insurance/bank values. `build` checksum = SHA-256 of canonical JSON (recursive key sort, `JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES`); same inputs+pack → same checksum, any change → different checksum. Snapshot excludes mutable company basis columns so identical re-confirm is idempotent.
8. Active employee scope: `status='active'`, `hire_date <= period.end_date`, and (`termination_date IS NULL` or `termination_date >= period.start_date`). Contract scope: `status='active'` with `start_date <= period.end_date` and (`end_date IS NULL` or `end_date >= period.start_date`).
9. `build` refuses with `ValidationException` key `basis`: missing contract («تأیید مبنا ممکن نیست: برای همهٔ کارکنان فعال قرارداد فعال این دوره لازم است.»), ambiguous contract («تأیید مبنا ممکن نیست: برای برخی کارکنان بیش از یک قرارداد فعال هم‌پوشان وجود دارد.»), or unresolved attendance correction when `AttendancePreflight::evaluate($period)` reports code `pending_punches`, `import_rows_rejected` or `incomplete_days`, or any `AttendanceDay` in period has `status='incomplete'` («تأیید مبنا ممکن نیست: اصلاح‌های کارکرد حل‌نشده یا روزهای ناقص وجود دارد.»).
10. `confirm` runs in `DB::transaction` with locked company row; exists current `confirmed` with identical checksum → returns it unchanged (no new row/audit/company write). Otherwise previous current becomes `superseded`+`superseded_at`, a new `confirmed` row stores `basis_json`, `snapshot_json`, checksum = SHA-256 of canonical `{basis, snapshot}`; company columns update in the same transaction; both confirmations audited.
11. Confirmation rows are immutable evidence (rule 5 model guard); only one unresolved/confirmed current row per company+period exists.
12. `PreflightService::catalogue()` is deterministic with exactly these codes/severities/messages (fixed, no PII):
```php
'rule_pack.missing' => ['error', 'بستهٔ قواعد مؤثر برای این دوره یافت نشد یا نامعین است.'],
'rule_pack.synthetic' => ['warning', 'بستهٔ قواعد این دوره ساختگی است؛ داده‌ها آزمایشی و غیرتولیدی هستند.'],
'period.not_closed' => ['error', 'دورهٔ کارکرد این ماه هنوز بسته نشده است.'],
'contract.missing' => ['error', 'برای این کارمند قرارداد فعالی در این دوره ثبت نشده است.'],
'contract.ambiguous' => ['error', 'برای این کارمند بیش از یک قرارداد هم‌پوشان در این دوره ثبت شده است.'],
'basis.unconfirmed' => ['error', 'مبناهای قانونی این دوره برای همین دوره تأیید نشده‌اند.'],
'attendance.incomplete' => ['error', 'روزهای کارکرد ناقص، تردد حل‌نشده یا ردیف ردشده در این دوره وجود دارد.'],
'employee.no_attendance' => ['error', 'برای این کارمند در این دوره هیچ روز کارکردی ثبت نشده است.'],
'run.duplicate' => ['error', 'برای این شرکت و دوره از قبل یک دورهٔ حقوق فعال وجود دارد.'],
'salary.change.overlap' => ['error', 'تغییر مزد این قرارداد با بازهٔ قرارداد یا تغییر مزد دیگری هم‌پوشانی دارد.'],
'employee.duplicate_national_id' => ['error', 'کد ملی تکراری بین کارکنان فعال این شرکت وجود دارد.'],
'employee.insurance_number_invalid' => ['error', 'شمارهٔ بیمهٔ این کارمند خالی یا نامعتبر است.'],
```
13. `check($company,$period,$run=null)` is read-only and returns issues sorted by `[code, entity_type, entity_id]`, each `{code,severity,message_fa,entity_type,entity_id,employee_id}` (entity class strings; `employee_id` set only for `Employee::class`). Triggers: resolver failure → `rule_pack.missing` (entity `PayPeriod`); synthetic pack → `rule_pack.synthetic` (entity `RulePack`); period not `closed` → `period.not_closed` (PayPeriod); contract missing/ambiguous per active employee (Employee); no `BasisService::current` → `basis.unconfirmed` (PayPeriod); `AttendancePreflight` non-empty issues or incomplete day → `attendance.incomplete` (PayPeriod); active employee with 0 `AttendanceDay` in period → `employee.no_attendance` (Employee); any non-void unsuperseded run (`superseded_by_run_id IS NULL`) for company+period excluding `$run` → `run.duplicate` (lowest-id run); active employee duplicate `national_id_hash` (defensive; DB unique already blocks writes) → `employee.duplicate_national_id` (Employee per id); active employee with null/blank `insurance_number` (deterministic subset; format vectors `G-LEGAL` out of scope) → `employee.insurance_number_invalid` (Employee); salary change effective date outside its contract range or two non-cancelled salary changes of one employee sharing an effective date → `salary.change.overlap` (each offending `SalaryChange`).
14. `evaluate(PayrollRun $run)` is allowed only when run status ∈ `draft|preflight_failed`; other statuses throw `ValidationException` key `preflight` «پیش‌بررسی فقط برای دورهٔ حقوق در وضعیت پیش‌نویس یا پیش‌بررسی‌ناموفق مجاز است.» (fail closed).
15. `evaluate` locks the run, persists issues keyed by `(code, entity_type, entity_id)`: existing unresolved matches update in place (preserving acknowledgment for same warning), absent unresolved rows get `resolved_at=now()` (never deleted; resolved history retained), new rows inserted with entity fields. Any error → run status `preflight_failed`; no errors → `preflight_failed` becomes `draft`, `draft` stays `draft`; warnings alone never set `preflight_failed`.
16. `acknowledgeWarning` accepts only unresolved `warning` issues, non-empty reason, actor with `payroll.manage` in the run's company; sets `acknowledged_by/at` + `acknowledgement_reason` and audits; error issue throws `ValidationException` key `issue` «فقط هشدارهای پیش‌بررسی قابل تأیید هستند؛ خطای مسدودکننده باید رفع شود.»; resolved issue throws «این هشدار قبلاً رفع شده است و قابل تأیید نیست.»; missing reason throws key `reason` «دلیل تأیید هشدار را وارد کنید.»; already acknowledged returns unchanged without audit.
17. `assertExportAllowed(PayrollRun $run)` throws `ValidationException` key `preflight`: unresolved error → «خروجی تا زمان رفع خطاهای مسدودکنندهٔ پیش‌بررسی ممکن نیست.»; unresolved unacknowledged warning → «تا زمانی که هشدارهای پیش‌بررسی تأیید نشوند، خروجی مجاز نیست.»; otherwise returns void. Calculation eligibility is `error_count === 0` (warnings alone allow calculation).
18. Fail-closed tenancy: `{period}` route binding uses `PayPeriod` tenant scope (other company 404); HR 403; owner/accountant allowed; companyless user denied by S01 gate; no route reads company_id/actor from request input.
19. Permissions `payroll.view`,`payroll.manage` are created via `Permission::findOrCreate($name,'web')` and granted additively to `owner` and `accountant` only; cache cleared before/after; no `syncPermissions` and no role removal.

## 7. Service API: class, method signatures, exceptions, audit actions emitted (payload fields)
`App\Services\Payroll\BasisService`:
- `public function options(Company $company, PayPeriod $period): array` — grouped catalogue `['housing_basis'=>list<option>, 'list_total_basis'=>list<option>, 'rounding_policy'=>list<option>]` sorted by code; throws existing rule exceptions and rule 1/2 `ValidationException`.
- `public function build(Company $company, PayPeriod $period): array` — `['rule_pack'=>..., 'options'=>..., 'snapshot'=>..., 'checksum'=>string]`; throws rule exceptions, rule 2/9 `ValidationException` (key `basis`).
- `public function confirm(Company $company, PayPeriod $period, array $data, User $actor): PayrollBasisConfirmation` — `$data` keys from §8; throws `AuthorizationException`, rule exceptions, `ValidationException` keys `basis`/`housing_basis`/`list_total_basis`/`rounding_policy`/`housing_custom_rial`.
- `public function current(Company $company, PayPeriod $period): ?PayrollBasisConfirmation` — latest `confirmed` row for company+period, `withoutGlobalScopes()` filtered explicitly.
Audit emitted by `BasisService` (`AuditLog::record`): `payroll_basis.confirmed` entity `PayrollBasisConfirmation::class`, before `{housing_basis,housing_custom_rial,insurance_total_basis,rounding_policy,previous_confirmation_id}`, after `{confirmation_id,pay_period_id,rule_pack_id,checksum,housing_basis,housing_custom_rial,insurance_total_basis,rounding_policy,list_total_basis,pending_notification_bonus,previous_confirmation_id}`, reason `data['reason'] ?? null`; on replacement also `payroll_basis.superseded` for the old row, before `{status:'confirmed',checksum}`, after `{status:'superseded',superseded_at,superseded_by_confirmation_id}`. No PII in payloads.
`App\Services\Payroll\PreflightService`:
- `public function catalogue(): array` — map `code => ['severity'=>string,'message_fa'=>string]` (12 entries, rule 12).
- `public function check(Company $company, PayPeriod $period, ?PayrollRun $run = null): array` — sorted issue arrays per rule 13; no writes; never throws for missing/ambiguous pack (becomes `rule_pack.missing`).
- `public function evaluate(PayrollRun $run): array` — persists per rules 14–15; returns `['status'=>'failed'|'warnings'|'passed','can_calculate'=>bool,'can_export'=>bool,'error_count'=>int,'warning_count'=>int,'unacknowledged_warning_count'=>int,'issues'=>Collection<int,PayrollPreflightIssue>]` (unresolved issues ordered by code/entity/is id); throws `ValidationException` key `preflight`.
- `public function acknowledgeWarning(PayrollPreflightIssue $issue, User $actor, string $reason): PayrollPreflightIssue` — throws `AuthorizationException` (wrong company/no `payroll.manage`) and `ValidationException` keys `issue`/`reason`.
- `public function assertExportAllowed(PayrollRun $run): void` — throws `ValidationException` key `preflight` per rule 17.
Audit emitted by `PreflightService`: `payroll_preflight.evaluated` entity `PayrollRun::class`, before `{status}`, after `{status,error_count,warning_count,unacknowledged_warning_count,codes}` (`codes` sorted unique strings); `payroll_preflight.warning_acknowledged` entity `PayrollPreflightIssue::class`, before `{acknowledged_by:null,acknowledged_at:null}`, after `{acknowledged_by,acknowledged_at,acknowledgement_reason,code,payroll_run_id}`, reason = user reason.

## 8. FormRequests: rules + exact Persian messages; authorize()
`App\Http\Requests\Payroll\ConfirmBasisRequest` — `authorize(): bool` returns `$this->user() !== null && $this->user()->can('payroll.manage') && $this->route('period') instanceof PayPeriod && $this->user()->company_id === $this->route('period')->company_id`.
Rules: `housing_basis` `['required','string','max:30']`; `housing_custom_rial` `['nullable','integer','min:0']`; `list_total_basis` `['required','string','max:30']`; `rounding_policy` `['required','string','max:30']`; `pending_bonus_decision` `['required','string', Rule::in(['exclude','include'])]`; `pending_bonus_source` `['nullable','required_if:pending_bonus_decision,include','string','max:200']`; `reason` `['nullable','string','max:255']`.
Messages: `housing_basis.required` «مبنای مسکن را انتخاب کنید.»; `housing_basis.string|max` «مبنای مسکن انتخاب‌شده معتبر نیست.»; `housing_custom_rial.integer` «مبلغ سفارشی مبنای مسکن باید عدد صحیح ریال باشد.»; `housing_custom_rial.min` «مبلغ سفارشی مبنای مسکن نمی‌تواند منفی باشد.»; `list_total_basis.required` «مبنای کل بیمه (list_total_basis) را انتخاب کنید.»; `list_total_basis.string|max` «مبنای کل بیمه انتخاب‌شده معتبر نیست.»; `rounding_policy.required` «سیاست گردکردن را انتخاب کنید.»; `rounding_policy.string|max` «سیاست گردکردن انتخاب‌شده معتبر نیست.»; `pending_bonus_decision.required` «دربارهٔ پاداش اطلاعیهٔ معلق تصمیم صریح بگیرید.»; `pending_bonus_decision.in` «تصمیم پاداش اطلاعیهٔ معلق باید «اعمال نشود» یا «با منبع تأییدشده اعمال شود» باشد.»; `pending_bonus_source.required_if` «برای اعمال پاداش اطلاعیهٔ معلق، منبع تأییدشده را وارد کنید.»; `pending_bonus_source.string|max` «منبع پاداش اطلاعیهٔ معلق معتبر نیست.»; `reason.string|max` «دلیل تأیید حداکثر ۲۵۵ نویسه است.».

## 9. Routes: method, URI, name, middleware, throttle, controller@method
All in `routes/modules/payroll_readiness.php` (inside existing `web,auth,active` module glob; CSRF default `web`; no named limiter added):
| Method | URI | Name | Middleware / check | Controller@method |
|---|---|---|---|---|
| GET | `/payroll/readiness` | `payroll.readiness.index` | inherited `web,auth,active`; controller `payroll.view` | `ReadinessController@index` |
| GET | `/payroll/readiness/{period}` | `payroll.readiness.show` | inherited; `payroll.view`; tenant-scoped `PayPeriod` binding | `ReadinessController@show` |
| POST | `/payroll/readiness/{period}/confirm` | `payroll.readiness.confirm` | inherited + `throttle:20,1`; `ConfirmBasisRequest` (`payroll.manage`) | `ReadinessController@confirm` |
Controller stays thin: `index` lists paginated company periods (order desc `start_date`, 12/page) with current confirmed per period; `show` catches rule/options exceptions into `$packError` (no 500), passes grouped options, current confirmation, `PreflightService::check` enriched with `entity_label`; `confirm` calls service and redirects to `payroll.readiness.show` with flash «مبناهای قانونی دوره ثبت و مهر تأیید شد.»; caught rule exceptions redirect back with errors key `basis`.

## 10. Views and UI: files, components reused, exact Persian labels/buttons/messages, empty/error states
`resources/views/payroll/readiness.blade.php` (`@extends('layouts.app')`, reuses `x-icon`, `x-fa-num`, `partials.errors`, `status`/`alert`/`card`/`table-surface`/`empty-state` classes; no queries/data maps in Blade; one template serves index when `$period === null` and detail otherwise). Title «آمادگی حقوق — کابین حقوق و بیمه ۱۴۰۵»; h1 «آمادگی حقوق».
Index mode: description «دورهٔ ماهانه را انتخاب کنید تا مبناهای قانونی آن تأیید و پیش‌بررسی شود.»; table headings «دوره»، «بازهٔ تاریخ»، «وضعیت تأیید مبنا»، «عملیات»; status «تأییدشده»/«تأییدنشده»; row link «بررسی آمادگی»; empty state title «هنوز دورهٔ کارکردی ساخته نشده است», body «برای شروع، ابتدا از صفحهٔ کارکرد و حضور یک دورهٔ ماهانه بسازید.», link «رفتن به کارکرد و حضور» (when allowed).
Detail mode: back link «بازگشت به فهرست دوره‌ها»; period label via `$period->label()`; info alert «هیچ مقدار قانونی در کد برنامه ثبت نشده است؛ همهٔ گزینه‌ها از بستهٔ قواعد مؤثر برای تاریخ شروع دوره خوانده می‌شوند.»; pack error alert (`role="alert"`) title «بستهٔ قواعد مؤثر در دسترس نیست» + `$packError`.
Basis card title «مبناهای قانونی دوره»: group headings «مبنای مسکن»، «مبنای کل بیمه (list_total_basis)»، «سیاست گردکردن»; each option shows `label_fa`, «منبع:» + `source_reference`, «اثر ریالی:» + formatted `rial_impact_rial` + «ریال», side by side (no preselected radio). Current confirmation panel when present: badge «تأییدشده», «اثر انگشت تأیید:» + checksum, «زمان تأیید:» (Jalali via `Jalali::dateTime`), «مبنای مسکن:»، «مبنای کل بیمه:»، «سیاست گردکردن:»، «پاداش اطلاعیهٔ معلق:» with «اعمال نشود»/«با منبع تأییدشده اعمال شود» + «منبع:».
Confirm form (only when `$canManage` and options exist; `@include('partials.errors')`): radios `housing_basis`, `list_total_basis`, `rounding_policy`; optional input «مبلغ سفارشی مبنای مسکن (ریال)»; radios `pending_bonus_decision` labels «اعمال نشود»/«با منبع تأییدشده اعمال شود»; input «منبع تأییدشدهٔ پاداش اطلاعیهٔ معلق»; input «دلیل یا یادداشت تأیید (اختیاری)»; submit button «ثبت و تأیید مبناهای قانونی»; note «تا زمانی که گزینه‌ها را صریحاً انتخاب نکنید، هیچ مبنای پیش‌فرضی ثبت نمی‌شود.»; without manage show «برای تأیید مبناهای قانونی به دسترسی مدیریت حقوق نیاز دارید.».
Preflight card title «پیش‌بررسی دوره»: counts «خطاهای مسدودکننده:»/«هشدارها:»; empty «هیچ خطا یا هشداری یافت نشد.»; error group «خطاهای مسدودکننده»; warning group «هشدارها (نیازمند تأیید پیش از خروجی)»; each row shows `message_fa`, `<code class="ltr">{{ $issue['code'] }}</code>`, «منبع:» + `entity_label` + `#entity_id`.
`resources/views/partials/nav/payroll.blade.php` (created here, edited only by S09 handoff): `@if ($shellUser?->can('payroll.view'))` nav group label «حقوق و دستمزد» with link `route('payroll.readiness.index')`, title «آمادگی حقوق», icon `shield`, label «آمادگی حقوق», `aria-current="page"` when `request()->routeIs('payroll.readiness.*')`. No CSS change; `207-payroll-readiness.css` not created.

## 11. Audit labels (Persian) for app/Support/Audit/Map/<domain>.php
`app/Support/Audit/Map/payroll_readiness.php`:
```php
return [
    'actions' => [
        'payroll_basis.confirmed' => 'تأیید مبناهای قانونی حقوق',
        'payroll_basis.superseded' => 'جایگزینی تأیید مبناهای قانونی',
        'payroll_preflight.evaluated' => 'اجرای پیش‌بررسی حقوق',
        'payroll_preflight.warning_acknowledged' => 'تأیید هشدار پیش‌بررسی حقوق',
    ],
    'entities' => [
        'PayrollBasisConfirmation' => 'تأیید مبناهای حقوق',
        'PayrollPreflightIssue' => 'یافتهٔ پیش‌بررسی حقوق',
        'PayrollRun' => 'دورهٔ حقوق',
    ],
    'fields' => [
        'housing_basis' => 'مبنای مسکن',
        'housing_custom_rial' => 'مبلغ سفارشی مبنای مسکن (ریال)',
        'insurance_total_basis' => 'مبنای کل بیمه',
        'list_total_basis' => 'مبنای کل لیست بیمه',
        'rounding_policy' => 'سیاست گردکردن',
        'pending_notification_bonus' => 'تصمیم پاداش اطلاعیهٔ معلق',
        'pending_notification_bonus_decision' => 'تصمیم پاداش اطلاعیهٔ معلق',
        'checksum' => 'اثر انگشت محتوا',
        'error_count' => 'شمار خطاها',
        'warning_count' => 'شمار هشدارها',
        'unacknowledged_warning_count' => 'شمار هشدارهای تأییدنشده',
        'acknowledgement_reason' => 'دلیل تأیید هشدار',
        'superseded_by_confirmation_id' => 'شناسهٔ تأیید جایگزین',
    ],
];
```

## 12. Tests: file names and the list of test method names (success, validation, 403, other-company, rule edge cases) + one wiring assertion ("proof it is connected")
`tests/Feature/PayrollReadinessTest.php` (new; `InteractsWithTenancy`, `RefreshDatabase`, seeds roles; helpers create synthetic rule pack via `RulePackRegistry` with `basis.options` synthetic values and checksum, period, contracts, attendance):
1 `test_readiness_page_shows_all_basis_options_with_source_and_rial_impact` (**wiring assertion**: GET `route('payroll.readiness.show',$period)` as accountant renders `payroll/readiness.blade.php`, nav link «آمادگی حقوق», both synthetic housing options side by side with source and rial impact, and list_total options) · 2 `test_readiness_index_lists_periods_and_empty_state` · 3 `test_owner_can_confirm_basis_and_company_columns_and_audit_are_updated` · 4 `test_accountant_can_confirm_basis_with_explicit_pending_bonus_decision` · 5 `test_confirming_same_basis_is_idempotent` · 6 `test_reconfirming_with_different_choice_supersedes_previous_confirmation` · 7 `test_hr_is_forbidden_from_readiness_and_confirm` (403 GET+POST, no row) · 8 `test_other_company_period_is_not_found` (404 GET+POST, no row) · 9 `test_basis_confirmation_validation_requires_explicit_choices` (messages §8) · 10 `test_include_pending_bonus_requires_source` · 11 `test_rejects_unknown_basis_codes_from_rule_pack` · 12 `test_custom_housing_option_requires_custom_rial_and_stores_it` · 13 `test_basis_snapshot_is_deterministic_and_changes_with_inputs` (two builds same checksum; allowance/attendance change → different; snapshot keys/no PII) · 14 `test_basis_build_refuses_missing_or_ambiguous_contract` · 15 `test_basis_build_refuses_unresolved_attendance_correction` (pending punch/incomplete day) · 16 `test_basis_confirmation_fails_closed_when_rule_pack_missing_or_ambiguous` (no row) · 17 `test_readiness_page_shows_pack_error_state_without_rule_pack` (200, error text, no form) · 18 `test_preflight_catalogue_is_deterministic_and_contains_required_codes` (exact 12 keys/severities/messages, no PII) · 19 `test_preflight_check_reports_blocking_issues_with_entity_references` (open period, unconfirmed basis, missing contract, no attendance, blank insurance; sorted; fixed keys; no employee name/national id/insurance number in messages) · 20 `test_preflight_evaluate_persists_issues_sets_failed_and_resolves_history` (idempotent re-run, resolved_at history kept, status draft↔preflight_failed, audit) · 21 `test_preflight_evaluate_refuses_non_draft_phase` (`calculated`/`locked` throws `ValidationException`, no new rows) · 22 `test_preflight_warning_acknowledgment_and_export_gate` (synthetic warning blocks export until `acknowledgeWarning`; audit; idempotent; error blocks export with error message; ack error throws; wrong-company/HR actor throws `AuthorizationException`) · 23 `test_preflight_reports_duplicate_run_and_salary_change_overlap` · 24 `test_payroll_readiness_permissions_are_seeded_additively` (owner+accountant both perms, HR none; seeded via `Permissions/` glob).

## 13. Integration: Provides (signatures others may call) / Requires (from which slice, exact signatures)
Provides:
- `BasisService::current(Company $company, PayPeriod $period): ?PayrollBasisConfirmation` and `build(Company, PayPeriod): array` for S08 input assembly; `confirm(...)` for S09/handoff; confirmed row `basis_json`/`snapshot_json`/`checksum` serialized into `PayrollCalculationInput::$basis` by S08.
- `PreflightService::check(Company, PayPeriod, ?PayrollRun = null): array` for previews; `evaluate(PayrollRun): array` called by S08 `PayrollRunService` before calculation (and S09 re-run); `acknowledgeWarning(PayrollPreflightIssue, User, string): PayrollPreflightIssue` for S09 `PreflightAckRequest`; `assertExportAllowed(PayrollRun): void` called by S10/S11/S16 before any export; `catalogue(): array` for UI/tests.
- `PayrollBasisConfirmation` model/table + `PayrollPreflightIssue` entity/ack fields; `PayrollPreflightIssue::entityLabel(?string): string`; routes `payroll.readiness.*`; nav partial handoff to S09; audit actions in §11.
Requires:
- S00: `RolesAndPermissionsSeeder::run(): void` loads `database/seeders/Permissions/*PermissionsSeeder.php` in filename order with roles `owner/accountant/hr` and additive grants; `layouts/app.blade.php` includes `resources/views/partials/nav/*.blade.php` (variables `$shellUser` present); `routes/web.php:33-37` module glob unchanged.
- S01: `AuditLog::record(string $action, string $entityType, ?int $entityId = null, ?int $companyId = null, ?array $before = null, ?array $after = null, ?string $reason = null): self` with redaction/context; companyless web 403 gate.
- S04: models/columns `Contract`, `ContractAllowance`, `AllowanceType`, `SalaryChange`; `Contract::baseSalaryOn(?CarbonInterface $date = null): int`; existing factories kept (`CompensationResolver` not called by S07).
- S05: `App\Services\Time\AttendancePreflight::evaluate(PayPeriod $period): array` preserving `issues: list<array{severity,code,message}>` (`AttendancePreflight.php:29-148`); `PayPeriod` statuses `open|closed`; `AttendanceDay` statuses `complete|incomplete`.
- S06: `RulePackResolver::forDate(?Company $company, CarbonInterface $date): RulePack` and `RulePackResolver::value(RulePack $pack, string $key): int|float|bool|string|array|null`; approved effective pack carries 64-hex `checksum` and JSON value key `basis.options`; no legal values seeded by S06.

## 14. Files created/modified (exact paths, ≤12 excluding tests) — must match 06_OWNERSHIP_MAP
1 `database/migrations/2026_12_20_070100_create_payroll_basis_confirmations_table.php` · 2 `app/Models/PayrollBasisConfirmation.php` · 3 `app/Models/PayrollPreflightIssue.php` · 4 `app/Services/Payroll/BasisService.php` · 5 `app/Services/Payroll/PreflightService.php` · 6 `app/Http/Controllers/Payroll/ReadinessController.php` · 7 `app/Http/Requests/Payroll/ConfirmBasisRequest.php` · 8 `routes/modules/payroll_readiness.php` · 9 `resources/views/payroll/readiness.blade.php` · 10 `resources/views/partials/nav/payroll.blade.php` · 11 `database/seeders/Permissions/PayrollReadinessPermissionsSeeder.php` · 12 `app/Support/Audit/Map/payroll_readiness.php`.
Not counted: `tests/Feature/PayrollReadinessTest.php`. Omitted from pool: `PayrollReadinessPolicy.php` (authorization inline via permission + FormRequest + service), `resources/css/207-payroll-readiness.css` (optional).

## 15. Must NOT do (table)
| Do not | Why |
|---|---|
| Hard-code legal rates/thresholds/amounts/sources or insurance-number format vectors in PHP/Blade/seeder/config/tests fixtures | `G-LEGAL`; only synthetic pack option values in tests; format vectors owner-gated |
| Edit `settings/company.blade.php`, `UpdateCompanyRequest.php`, existing company/settings routes | S02 ownership; S07 writes company columns only via `BasisService::confirm` |
| Modify `PayrollCalculator`, `PayrollCalculationInput`, `PayrollRun`, `PayrollRunService` or add run creation/lifecycle | S08 ownership; S07 only reads run status and updates draft/preflight_failed in `PreflightService` |
| Add payroll run routes/views/controller, warning-ack HTTP route, `PayrollRunPolicy`, `PreflightAckRequest` | S09 ownership/handoff; nav partial handed off |
| Implement payslips/filings/journal exports or call export gate from a new S07 route | S10/S11/S16 ownership; S07 provides service only |
| Edit old migration `2026_12_16_000820...`, add a second migration, or edit `PayrollPreflightIssueFactory` | 07 reserves one migration; nullable additions keep factory valid |
| Add new exception/DTO/factory/policy/CSS/JS files or new dependencies | 07 §2 S07 pool and ≤12 cap; use existing exceptions + arrays |
| Edit `RolesAndPermissionsSeeder.php`, `layouts/app.blade.php`, any other slice's nav/audit map, or reword existing Persian strings | S00 shared-file split; slice convention |
| Weaken/skip/delete tests, seed legal values in tenant seeders, or claim legal correctness | Hard rules; prototype synthetic-only |

## 16. Acceptance checklist (commands + expected results)
- `C:\tools\php84\php.exe artisan test tests/Feature/PayrollReadinessTest.php` → 24 passed, 0 failed.
- `C:\tools\php84\php.exe artisan test tests/Feature/PayrollSchemaTest.php tests/Feature/RulePackTest.php` → all pass (existing schema/rule behavior unchanged; pre-existing duplicate-run skip remains for S08).
- `C:\tools\php84\php.exe artisan test` → all pass, 0 failures, no new skips (only pre-existing `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused`).
- `C:\tools\php84\php.exe vendor\bin\pint --test` on the 12 touched PHP files + test → clean.
- `C:\tools\php84\php.exe scripts/refactor/route-snapshot.php storage/tmp/routes-s07.txt` → adds exactly 3 routes (`payroll.readiness.index`, `payroll.readiness.show`, `payroll.readiness.confirm`); `C:\tools\php84\php.exe scripts/refactor/route-verify.php` → `All route actions resolve.`
- `C:\tools\php84\php.exe artisan assets:css --check` → passes (no CSS change).
- `rg -n "30_?000_?000|9_?000_?000|list_total_basis.*(30|33)" app/Services/Payroll app/Http/Controllers/Payroll app/Http/Requests/Payroll resources/views/payroll routes/modules/payroll_readiness.php database/seeders/Permissions/PayrollReadinessPermissionsSeeder.php` → no matches (no legal values in code).
