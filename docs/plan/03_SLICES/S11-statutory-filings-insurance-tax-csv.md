# S11 — Statutory filings: insurance list, tax monthly/annual reports & CSV export

## 1. Goal (≤5 lines) and ledger IDs covered
Build F14/F15 statutory filing evidence from locked payroll runs: versioned immutable filings for monthly insurance list, monthly tax report and annual tax reconciliation, validated identity error codes, configurable mapping metadata always labelled «نگاشت قابل‌تنظیم — تأییدنشده», and generic safe CSV export with checksum/audit/permissions.
Ledger IDs built: L-140 (monthly insurance list with validated identity fields, error codes, versioned export), L-141 (monthly tax + annual reconciliation from rule-pack lines), L-154 (filing_errors + annual tax reporting/reconciliation), L-156 (PII/identity validation boundary; national ID decrypted only for authorized CSV export, never logged/audited).
Owner-gated: L-243 (`G-ACCT-FMT`): exact portal file formats are unverified; safe default is generic mapped CSV clearly labelled unverified, no portal-acceptance claim, fail-closed date/format changes only after owner supplies accepted samples.
ADR: create `docs/decisions/ADR-035-statutory-filing-and-csv-export-contract.md` (reserved ADR-035).

## 2. Status now: existing code to KEEP / MODIFY / DELETE (paths + reason) — for new slices write "greenfield"
| Path | Action | Evidence / reason |
|---|---|---|
| `app/Services/Filings/` | CREATE | `rg -n "StatutoryFiling|CsvExportWriter" app database routes` → no matches; no filing service/model/table exists (L-140/L-141). |
| `app/Models/{StatutoryFiling,StatutoryFilingLine,FilingError}.php` | CREATE | No models exist; `PayrollRun` (`locked` status), `PayrollItem`/`PayrollItemLine` frozen rows exist from S08. |
| `app/Http/Controllers/Filings/StatutoryFilingController.php`, `app/Http/Requests/Filings/GenerateStatutoryFilingRequest.php`, `routes/modules/filings.php` | CREATE | `routes/modules/` has no `filings.php`; no controller/request. |
| `resources/views/filings/index.blade.php` | CREATE | No filings view exists. |
| `database/seeders/Permissions/FilingPermissionsSeeder.php`, `app/Support/Audit/Map/filings.php` | CREATE | No `filings.view`/`filings.export` seeded; `Map/` has no filings map. |
| `app/Models/{PayrollRun,PayrollItem,PayrollItemLine,Employee,PayPeriod,Company}.php` | KEEP | Read-only inputs: `Employee::$appends` has `full_name`/`masked_national_id`, `getFullNationalIdAttribute()` exists (`:147-154`), `insurance_number` fillable; never edit models. |
| `app/Services/Payroll/{PayrollRunService,PayslipService}.php`, `app/Support/Audit/Map/payroll.php` | KEEP | S08/S10 ownership; S11 reads frozen rows only (S10 styles/CSV not shared). |
| `database/migrations/*` pending S01–S10 | KEEP | Existing migrations immutable; S11 adds one new migration only. |

## 3. Scope in / out (out = explicit)
In: one migration (3 tables); 3 immutable models; `StatutoryFilingService`; `CsvExportWriter`; route/controller/request; 3 versioned filing kinds (`insurance`, `tax_monthly`, `tax_annual`) from frozen `insurance.*`/`tax.*` item lines; identity validation error codes; latest-version annual tax reconciliation; generic CSV export with BOM/escaping/formula neutralization/checksum/mapping label; additive permission seeder; audit map/actions; Persian index view; ADR-035; two test files.
Out: HTTP UI for editing/deleting filings (immutable; regeneration creates new version); portal-specific XML/PDF/Excel formats, portal submission, acceptance claims (`G-ACCT-FMT` L-243); accounting journal/bank files (S16/S13); tax bracket/insurance rate data or calculations (S06/S08 `G-LEGAL`; S11 only reads frozen lines); payslip snapshots (S10); nav partial/CSS/factory/policy class (pool omissions below); editing S08/S07/S10 files; new dependencies.

## 4. Actors and permissions (role × action matrix; permission names from 07)
New additive permissions `filings.view`, `filings.export` (07 §4: owner + accountant yes both; HR/employee no). No other new permission.
| Action / route | owner | accountant | hr | employee | Enforcement |
|---|---:|---:|---:|---:|---|
| `GET /filings` index | allow (`filings.view`) | allow | 403 | 403 | controller `abort_unless(can('filings.view'))` + service rechecks |
| `POST /filings` generate | allow (`filings.view`) | allow | 403 | 403 | request authorize + service company/permission |
| `GET /filings/{filing}/export` CSV | allow (`filings.export`) | allow | 403 | 403 | controller + service `filings.export`; other-company filing 404 |
Tenant scope always from authenticated user's company and company-scoped binding; HR/employee authenticated denials are 403 (after `web,auth,active`); inactive/unauthenticated handled by S01 middleware. No role receives export without view.

## 5. Database: for each table — columns, types, PK, FKs (ON DELETE), unique, indexes, constraints; migration filenames from 07; model + factory
Migration `database/migrations/2026_12_20_110100_create_statutory_filing_tables.php`:
```php
Schema::create('statutory_filings', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
    $table->foreignId('payroll_run_id')->constrained('payroll_runs')->restrictOnDelete();
    $table->string('kind', 24); // insurance|tax_monthly|tax_annual
    $table->unsignedSmallInteger('year_jalali');
    $table->unsignedTinyInteger('month_jalali')->nullable();
    $table->unsignedInteger('version')->default(1);
    $table->string('status', 16)->default('generated');
    $table->bigInteger('total_rial')->default(0);
    $table->unsignedInteger('line_count')->default(0);
    $table->unsignedInteger('employee_count')->default(0);
    $table->unsignedInteger('error_count')->default(0);
    $table->json('column_map_json')->nullable();
    $table->json('source_filing_ids_json')->nullable();
    $table->string('mapping_label', 120)->default('نگاشت قابل‌تنظیم — تأییدنشده');
    $table->char('snapshot_checksum', 64);
    $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('generated_at');
    $table->timestamps();
    $table->unique(['company_id', 'payroll_run_id', 'kind', 'version'], 'statutory_filings_run_kind_version_unique');
    $table->index(['company_id', 'kind', 'year_jalali', 'month_jalali'], 'statutory_filings_company_kind_period_index');
    $table->index(['company_id', 'generated_at'], 'statutory_filings_company_generated_index');
});
Schema::create('statutory_filing_lines', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('statutory_filing_id')->constrained('statutory_filings')->restrictOnDelete();
    $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
    $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
    $table->unsignedTinyInteger('month_jalali')->nullable();
    $table->string('rule_key', 120);
    $table->string('category', 24);
    $table->bigInteger('amount_rial');
    $table->foreignId('payroll_item_id')->nullable()->constrained('payroll_items')->restrictOnDelete();
    $table->foreignId('payroll_item_line_id')->nullable()->constrained('payroll_item_lines')->restrictOnDelete();
    $table->char('item_checksum', 64)->nullable();
    $table->timestamps();
    $table->unique(['statutory_filing_id', 'payroll_item_line_id'], 'statutory_filing_lines_filing_item_line_unique');
    $table->index(['company_id', 'employee_id'], 'statutory_filing_lines_company_employee_index');
    $table->index(['statutory_filing_id', 'month_jalali'], 'statutory_filing_lines_filing_month_index');
});
Schema::create('filing_errors', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('statutory_filing_id')->constrained('statutory_filings')->restrictOnDelete();
    $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
    $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
    $table->string('code', 64);
    $table->string('severity', 16)->default('error'); // error|warning
    $table->string('field', 64)->nullable();
    $table->string('message_fa', 255);
    $table->timestamps();
    $table->unique(['statutory_filing_id', 'employee_id', 'code'], 'filing_errors_filing_employee_code_unique');
    $table->index(['company_id', 'code'], 'filing_errors_company_code_index');
});
```
`down()`: `dropIfExists` in reverse order (`filing_errors`, `statutory_filing_lines`, `statutory_filings`). Models all `BelongsToCompany`; `StatutoryFiling` constants `KINDS=['insurance','tax_monthly','tax_annual']`, `MAPPING_LABEL='نگاشت قابل‌تنظیم — تأییدنشده'`, fillable `company_id,payroll_run_id,kind,year_jalali,month_jalali,version,status,total_rial,line_count,employee_count,error_count,column_map_json,source_filing_ids_json,mapping_label,generated_by,generated_at` (checksum via `forceFill`); casts arrays ints/datetimes; relations `payrollRun()`, `lines()`, `errors()`, `generator()`; `StatutoryFilingLine`/`FilingError` fillable/timestamps, relations `filing()`, `employee()`; all three `booted()` `updating`/`deleting` throw `LogicException('گزارش حقوقی و خطوط آن تغییرناپذیر است و قابل ویرایش یا حذف نیست.')`. No factory (omitted optional pool file); tests create via service.

## 6. Rules (numbered, each testable; legal values only via rule packs)
1. Generate entry: `StatutoryFilingService::generate(Company $company, PayrollRun $run, string $kind, int $yearJalali, ?int $monthJalali, User $actor, array $columnMap = []): StatutoryFiling` in `DB::transaction`, locks run. Requires actor same company and `filings.view` (else `AuthorizationException` «اجازهٔ مشاهدهٔ گزارش‌های حقوقی را ندارید.»), kind in `KINDS` (else key `kind` «نوع گزارش حقوقی معتبر نیست.»), run same company and `status='locked'` (else key `run` «گزارش حقوقی فقط برای دورهٔ حقوق قفل‌شدهٔ همین شرکت قابل تولید است.»), and `superseded_by_run_id === null` (else key `run` «نسخهٔ جایگزین‌شدهٔ دورهٔ حقوق مبنای گزارش حقوقی نیست.»); period `year_jalali` matches `$yearJalali` and for non-annual kinds `month_jalali` non-null equal to period month (else key `period` «دورهٔ کارکرد انتخاب‌شده با سال یا ماه گزارش هم‌خوانی ندارد.»); annual requires `monthJalali === null`, monthly/insurance require 1..12.
2. Versioning: `version = (max version for company_id+payroll_run_id+kind)+1` under lock; no unique-key race leaks (unique constraint violation caught and retried once inside new transaction or converted to key `filing` «نسخهٔ گزارش حقوقی هم‌زمان ثبت شد؛ دوباره تلاش کنید.»); never update/delete prior filings; all versions remain listable/exportable by id. Filing snapshot checksum rule 6; generated with `generated_by=$actor->id`, `generated_at=now()`.
3. Line selection from frozen S08 rows only (`payroll_items` snapshot and `payroll_item_lines` basis, no live contract/rule calculations): `insurance` selects lines of the run whose `rule_key` starts `insurance.employee.` or `insurance.employer.`, one filing line per source line with `category` copied, `amount_rial` copied int, `payroll_item_line_id`, `payroll_item_id`, `item_checksum=item.checksum`, `month_jalali=$period->month_jalali`; `tax_monthly` selects lines whose `rule_key` starts `tax.`, same mapping; `tax_annual` builds aggregate lines per `(month_jalali,employee_id,rule_key,category)` from monthly source filings (rule 5), `payroll_item_line_id`/`payroll_item_id`/`item_checksum` null, `month_jalali` set. Lines sorted by `employee_id, month_jalali, rule_key, category`. No line amount is recomputed or rounded here; `total_rial=Σ amount_rial`, `line_count=count`, `employee_count=distinct employee_id`.
4. Identity validation errors (append-only `filing_errors`, no PII messages): for every distinct employee in filing lines, inspect explicitly company-scoped `Employee`: missing/blank `employee_no` → `identity.missing_employee_no` field `employee_no` «شمارهٔ کارمند برای خروجی هویتی ثبت نشده است.»; blank `full_name` → `identity.missing_name` field `full_name` «نام کارمند برای خروجی هویتی ثبت نشده است.»; for `insurance` missing/blank `insurance_number` → `identity.missing_insurance_number` field `insurance_number` «شمارهٔ بیمهٔ کارمند ثبت نشده است.»; for `insurance` or `tax_monthly` missing national ID (`national_id_encrypted` null) → `identity.missing_national_id` field `national_id` «کد ملی کارمند برای خروجی هویتی در دسترس نیست.»; all severity `error`. `error_count=count(errors)`; errors stored without national ID/insurance number values. A filing with `error_count>0` remains visible but export is blocked (rule 8).
5. Annual tax report and reconciliation (Q4): `tax_annual` for company+year finds, for each month 1..12, the latest `tax_monthly` filing (`version` desc, `id` desc) in same company+year whose source run is `locked` and has `superseded_by_run_id IS NULL`; if none overall throws key `filing` «برای گزارش سالانه حداقل یک گزارش مالیات ماهانه لازم است.»; `source_filing_ids_json` lists selected monthly filing ids sorted; aggregate lines rule 3; computes `monthly_total = Σ source.total_rial` and requires `annual.total_rial === monthly_total` and per-month sums equal each selected source filing's lines totals, else throws key `filing` «جمع گزارش سالانه با گزارش‌های ماهانه هم‌خوانی ندارد.»; emits audit `tax_filing.annual_reconciled` after `{filing_id,run_id,year_jalali,source_filing_ids,monthly_total_rial,annual_total_rial}`; identity errors are re-evaluated from employees (rule 4, tax identity codes only). Monthly/insurance kinds do not set source ids/audit.
6. Canonical snapshot checksum + immutability: before insert build payload `{company_id,payroll_run_id,kind,year_jalali,month_jalali,version,mapping_label,column_map,snapshot_lines:[{employee_id,month_jalali,rule_key,category,amount_rial,payroll_item_line_id,item_checksum}],errors:[{employee_id,code,severity,field,message_fa}],total_rial,line_count,employee_count,error_count,source_filing_ids}`; `snapshot_checksum=hash('sha256', json_encode(canonicalized payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES))` recursive key sort preserving list order, stored `forceFill`. `assertIntegrity(StatutoryFiling $filing): void` rebuilds from persisted row/lines/errors and compares `hash_equals`; mismatch throws key `filing` «رونوشت گزارش حقوقی با اثر انگشت خود هم‌خوانی ندارد؛ خروجی متوقف شد.» and blocks export. Model guards forbid any later change.
7. Mapping metadata and generic CSV contract (ADR-035): allowed `column_map` logical keys are `employee_no`, `employee_name`, `national_id`, `insurance_number` (insurance only), `month_jalali`, `rule_key`, `category`, `amount_rial`, `mapping_label`; unknown key or non-string/length>64 throws key `column_map` «کلید نگاشت ستون «<key>» مجاز نیست.» / validation messages §8; stored in `column_map_json` sorted by key, immutable; default header is the logical key itself. Every CSV includes header row, one row per filing line ordered as rule 3, identity columns resolved at export time from company-scoped `Employee` (`full_national_id` only inside CSV bytes; never in response logs/audit/flash), and values: `employee_no`, `full_name`, `full_national_id` (blank if absent; but errors block), `insurance_number` (insurance only), `month_jalali` (line month or period month), `rule_key`, `category`, `amount_rial` int, `mapping_label` exact «نگاشت قابل‌تنظیم — تأییدنشده»; no portal acceptance column/claim. `CsvExportWriter` emits UTF-8 BOM `\xEF\xBB\xBF`, CRLF line endings, RFC 4180 quoting/escaping (double quotes; quote fields containing comma/quote/CR/LF), null-safe empty cells, and formula-injection neutralization: string cells beginning with `=`, `+`, `-`, `@`, tab or CR are prefixed with `'`; intended integer amount cells are emitted as plain integers not neutralized; newlines inside strings preserved only after neutralization. Content checksum `sha256(content)` returned in `X-Export-Checksum`.
8. Export: `StatutoryFilingService::export(StatutoryFiling $filing, User $actor): array` verifies actor company and `filings.export` (else `AuthorizationException` «اجازهٔ خروجی گزارش‌های حقوقی را ندارید.»), verifies integrity rule 6, requires `error_count===0` / no error-severity rows (else `ValidationException` key `filing` «فایل حقوقی دارای خطای هویتی حل‌نشده است و قابل خروجی نیست.»), builds CSV per rule 7, returns `['filename'=>'filing-'.$filing->id.'-'.$filing->kind.'-v'.$filing->version.'.csv','content'=>string,'checksum'=>string,'mime'=>'text/csv; charset=UTF-8']`; emits `filing.exported` after `{filing_id,run_id,kind,year_jalali,month_jalali,version,checksum,line_count}` (no PII, no CSV bytes). Controller streams response with `Content-Type`, `Content-Disposition: attachment; filename="<filename>"`, `X-Export-Checksum`, `Cache-Control: no-store`.
9. Generate audit: after inserts emit `filing.generated` after `{filing_id,run_id,kind,year_jalali,month_jalali,version,line_count,employee_count,error_count,total_rial}` inside transaction; any failure rolls back filing/lines/errors/audits. Index is read-only and company-filtered.
10. Failure/tenancy/PII/legal values: all queries explicit company filters or `withoutGlobalScopes()` with explicit `company_id`; other-company filing 404; cross-company actor AuthorizationException/403; national ID decrypted only in export service memory for CSV bytes; errors/audits/views/logs never contain national ID, insurance number, bank, Sheba or raw rows; no tax brackets/rates/thresholds/penalty numbers/legal dates hardcoded in PHP/config/seeders/view/tests fixtures (only synthetic amounts in tests). No HTTP response caching.

## 7. Service API: class, method signatures, exceptions, audit actions emitted (payload fields)
- `App\Services\Filings\StatutoryFilingService`: `public function generate(Company $company, PayrollRun $run, string $kind, int $yearJalali, ?int $monthJalali, User $actor, array $columnMap = []): StatutoryFiling`; `public function export(StatutoryFiling $filing, User $actor): array`; `public function latest(Company $company, PayrollRun $run, string $kind): ?StatutoryFiling` (max version, company scoped); `public function assertIntegrity(StatutoryFiling $filing): void`; `public function linesFor(StatutoryFiling $filing): Collection` (ordered `employee_id, month_jalali, rule_key, category`); `public function errorsFor(StatutoryFiling $filing): Collection` (ordered `code, employee_id`). Throws `AuthorizationException`, `ValidationException` keys `run`,`period`,`kind`,`filing`,`column_map`; audits `filing.generated`, `filing.exported`, `tax_filing.annual_reconciled` as rules 5/8/9; transaction rollback on any failure.
- `App\Services\Filings\CsvExportWriter`: `public function write(array $headers, array $rows): string`; `public function checksum(string $content): string` (`hash('sha256',$content)`); `public function neutralizeCell(mixed $value): string`; `public function filename(string $base): string` (ASCII `[A-Za-z0-9._-]` only, `.csv`). No DB/audit.
- `App\Models\StatutoryFiling`: constants `KINDS`, `MAPPING_LABEL`; `StatutoryFilingLine`/`FilingError` immutable; no factory.
- Controller `App\Http\Controllers\Filings\StatutoryFilingController`: `index(Request $request): View`; `store(GenerateStatutoryFilingRequest $request): RedirectResponse`; `export(Request $request, StatutoryFiling $filing): Response|RedirectResponse` (`Symfony\Component\HttpFoundation\Response`); checks `abort_unless($request->user()->can('filings.view'), 403)` / `filings.export` before service; catches `ValidationException` → back with errors (JSON 422), `AuthorizationException` → 403; no DB writes/audit in controller.
- Policy class omitted (pool optional): controller gates by permission + tenant-scoped binding; service rechecks company+permission.

## 8. FormRequests: rules + exact Persian messages; authorize()
`App\Http\Requests\Filings\GenerateStatutoryFilingRequest`: `authorize(): bool` returns `(bool) $this->user()?->can('filings.view')` (403 otherwise). Rules: `payroll_run_id` `['required','integer', Rule::exists('payroll_runs','id')->where(fn($q)=>$q->where('company_id',$this->user()->company_id))]`; `kind` `['required','string', Rule::in(['insurance','tax_monthly','tax_annual'])]`; `year_jalali` `['required','integer','min:1300','max:1500']`; `month_jalali` `['nullable','integer','min:1','max:12']`; `column_map` `['nullable','array','max:12']`; `column_map.*` `['string','max:64']`; `after()` adds `month_jalali.required` when kind in `insurance|tax_monthly` and null, and `month_jalali.prohibited` when kind `tax_annual` and non-null. Exact messages: `payroll_run_id.required` «دورهٔ حقوق قفل‌شده را انتخاب کنید.»; `payroll_run_id.integer` «شناسهٔ دورهٔ حقوق معتبر نیست.»; `payroll_run_id.exists` «دورهٔ حقوق انتخاب‌شده در این شرکت وجود ندارد.»; `kind.required` «نوع گزارش حقوقی را انتخاب کنید.»; `kind.in` «نوع گزارش حقوقی معتبر نیست.»; `kind.string` «نوع گزارش حقوقی معتبر نیست.»; `year_jalali.required` «سال گزارش را وارد کنید.»; `year_jalali.integer` «سال گزارش معتبر نیست.»; `year_jalali.min` / `year_jalali.max` «سال گزارش خارج از بازهٔ مجاز است.»; `month_jalali.integer` «ماه گزارش معتبر نیست.»; `month_jalali.min` / `month_jalali.max` «ماه گزارش باید بین ۱ تا ۱۲ باشد.»; `month_jalali.required` «ماه گزارش برای این نوع گزارش الزامی است.»; `month_jalali.prohibited` «ماه گزارش برای گزارش سالانه نباید ثبت شود.»; `column_map.array` «نگاشت ستون‌ها معتبر نیست.»; `column_map.max` «تعداد ستون‌های نگاشت حداکثر ۱۲ است.»; `column_map.*.string` «عنوان ستون نگاشت معتبر نیست.»; `column_map.*.max` «عنوان ستون نگاشت حداکثر ۶۴ نویسه است.». Unknown logical keys rejected in service rule 7 with `ValidationException` key `column_map`. No field accepts amounts, totals, checksum, status or company_id.

## 9. Routes: method, URI, name, middleware, throttle, controller@method
All in `routes/modules/filings.php` (inside existing `web,auth,active` module glob; CSRF default `web`; inline throttle on export `throttle:30,1`; no named limiter):
| Method | URI | Name | Middleware / check | Controller@method |
|---|---|---|---|---|
| GET | `/filings` | `filings.index` | inherited; `filings.view` (controller `abort_unless`) | `StatutoryFilingController@index` |
| POST | `/filings` | `filings.store` | inherited; `GenerateStatutoryFilingRequest` (`filings.view`) | `StatutoryFilingController@store` |
| GET | `/filings/{filing}/export` | `filings.export` | inherited + `throttle:30,1`; `filings.export` + company-scoped binding | `StatutoryFilingController@export` |
`{filing}` company-scoped binding → 404 other company; no edit/delete routes; route names `filings.*` reserved to S11; adds exactly 3 routes to snapshot.

## 10. Views and UI: files, components reused, exact Persian labels/buttons/messages, empty/error states
`resources/views/filings/index.blade.php` (`@extends('layouts.app')`; reuse `partials.errors`, `x-fa-num`, existing table/card/alert classes; no inline JS/CSS, no queries): title «گزارش‌های قانونی — کابین حقوق و بیمه ۱۴۰۵»; h1 «گزارش‌های قانونی (بیمه و مالیات)»; alert exact «نگاشت قابل‌تنظیم — تأییدنشده» plus note «این خروجی‌ها قالب عمومی CSV هستند و تأیید سامانهٔ مقصد یا پذیرش پرتال را تضمین نمی‌کنند.»; flash success «گزارش حقوقی تولید شد.»; errors via `partials.errors` incl. keys `filing`,`run`,`period`,`column_map`. Generate card title «تولید گزارش حقوقی»: form POST `filings.store` with `@csrf`; fields labels «دورهٔ حقوق قفل‌شده» (select of terminal locked runs: label «دورهٔ حقوق <run_no> — <period label>»), «نوع گزارش» (options values `insurance`→«فهرست بیمه ماهانه», `tax_monthly`→«گزارش مالیات ماهانه», `tax_annual`→«گزارش مالیات سالانه»), «سال گزارش» number, «ماه گزارش (برای گزارش سالانه خالی بگذارید)» number, optional mapping inputs named `column_map[<key>]` for allowed keys with placeholders logical key names; submit «تولید گزارش». When no terminal locked run: «دورهٔ حقوق قفل‌شده‌ای برای تولید گزارش وجود ندارد.» (no form). List heading «گزارش‌های تولیدشده»; columns «شناسه»، «نوع»، «سال»، «ماه»، «دورهٔ حقوق»، «نسخه»، «جمع (ریال)»، «تعداد خطوط»، «تعداد کارکنان»، «خطاها»، «اثر انگشت»، «عملیات»; kind labels as above; row actions: when `error_count===0` link «خروجی CSV» to `filings.export`; when errors show text «ابتدا خطاهای هویتی را رفع کنید.» and list errors as `code` + `message_fa` (never national ID/insurance number values); annual rows show note «گزارش سالانه از جمع گزارش‌های مالیات ماهانه ساخته می‌شود و جمع آن‌ها را بازتولید می‌کند.»; mapping label shown per filing; empty state «هنوز گزارش حقوقی تولید نشده است.»; pagination 15/page existing links. Loading/disabled conventions existing; 403/404/419/429/500 existing error views. Nav partial omitted in this slice (pool limit; route reachable directly/by links).

## 11. Audit labels (Persian) for app/Support/Audit/Map/<domain>.php
New `app/Support/Audit/Map/filings.php`:
- actions: `'filing.generated' => 'تولید گزارش حقوقی'`, `'filing.exported' => 'خروجی CSV گزارش حقوقی'`, `'tax_filing.annual_reconciled' => 'تجمیع گزارش سالانه مالیات'`.
- entities: `'StatutoryFiling' => 'گزارش حقوقی'`, `'StatutoryFilingLine' => 'خط گزارش حقوقی'`, `'FilingError' => 'خطای گزارش حقوقی'`.
- fields: `filing_id` «گزارش حقوقی», `run_id` «دورهٔ حقوق», `kind` «نوع گزارش», `year_jalali` «سال», `month_jalali` «ماه», `version` «نسخه», `line_count` «تعداد خطوط», `employee_count` «تعداد کارکنان», `error_count` «تعداد خطاها», `total_rial` «جمع (ریال)», `checksum` «اثر انگشت», `source_filing_ids` «گزارش‌های ماهانهٔ مبنا», `monthly_total_rial` «جمع گزارش‌های ماهانه (ریال)», `annual_total_rial` «جمع گزارش سالانه (ریال)». No other map edited.

## 12. Tests: file names and the list of test method names (success, validation, 403, other-company, rule edge cases) + one wiring assertion ("proof it is connected")
`tests/Feature/InsuranceFilingTest.php` (new; `RefreshDatabase`, `InteractsWithTenancy`; 6 methods): 1 `test_insurance_filing_requires_locked_terminal_run_and_filings_view` · 2 `test_insurance_filing_generates_versioned_lines_from_frozen_insurance_prefixes_only` · 3 `test_insurance_identity_errors_record_exact_codes_and_block_export` · 4 `test_insurance_csv_has_bom_crlf_escaping_formula_neutralization_checksum_and_mapping_label` · 5 `test_insurance_export_requires_permission_is_company_scoped_and_hr_is_forbidden` · 6 `test_http_generate_list_and_export_insurance_filing_are_wired_with_audits` (**wiring assertion**: seeds S08 locked run with synthetic `insurance.employee.*`/`insurance.employer.*`/`tax.*` lines, POST `filings.store`, GET `filings.index`, GET `filings.export`, asserts exact CSV bytes/headers/checksum, `filing.generated` + `filing.exported` audits).
`tests/Feature/TaxFilingTest.php` (new; 8 methods): 1 `test_monthly_tax_filing_selects_only_tax_prefix_lines_from_locked_run` · 2 `test_monthly_tax_filing_records_missing_identity_errors_and_blocks_export` · 3 `test_annual_tax_report_requires_monthly_filings_and_reconciles_exact_monthly_sum` · 4 `test_annual_tax_report_uses_latest_monthly_versions_without_double_counting` · 5 `test_regenerate_creates_new_version_and_keeps_old_filing_immutable` · 6 `test_filing_models_block_update_delete_and_integrity_mismatch_blocks_export` · 7 `test_tax_csv_neutralizes_formula_cells_and_audits_never_contain_national_id_or_insurance_number` · 8 `test_owner_and_accountant_can_view_and_export_while_hr_other_company_and_invalid_inputs_are_rejected`.
Existing tests must stay green (`PayrollLifecycleTest`, `PayrollWorkspaceTest`, `PayslipTest`, `ReadOnlyAccessTest`). No test skipped/weakened/deleted; PII fixtures synthetic.

## 13. Integration: Provides (signatures others may call) / Requires (from which slice, exact signatures)
Provides:
- `StatutoryFilingService::{generate,export,latest,assertIntegrity,linesFor,errorsFor}` and CSV writer `write/checksum/neutralizeCell/filename`; tables/models `statutory_filings`, `statutory_filing_lines`, `filing_errors` (immutable, company-scoped); routes `filings.index|store|export` and permission seeder `filings.view`/`filings.export`; audit actions/labels §11; ADR-035 generic CSV contract reusable by S13/S16 conventions (separate classes there, no shared file edit).
Requires:
- S00: `RolesAndPermissionsSeeder` glob-loads `Permissions/*PermissionsSeeder.php` (additive grants only); `layouts/app.blade.php` provides app shell for index; `routes/web.php` globs `routes/modules/*.php`; `AuditMap` globs `Map/*.php`; `partials.errors`.
- S01: `BelongsToCompany` fail-closed scope/binding; `AuditLog::record(string $action,string $entityType,?int $entityId=null,?int $companyId=null,?array $before=null,?array $after=null,?string $reason=null): self`; `SecurityHeaders`; `web,auth,active` group/error views.
- S08: `PayrollRun` status `locked`, fields `superseded_by_run_id`,`checksum`,`run_no`,`version`,`pay_period_id`,`company_id`; `PayrollItem` fields `snapshot['totals']`,`checksum`,`employee_id`; `PayrollItemLine` fields `rule_key` prefixes `insurance.employee.`,`insurance.employer.`,`tax.`, `category`,`amount_rial`,`sort_order`,`basis`; frozen rows immutable; `PayPeriod` fields `year_jalali`,`month_jalali`,`label()`.
- S03/S04/S07 existing: `Employee` fields `employee_no`,`first_name`,`last_name`,`full_name` accessor, `insurance_number`,`national_id_encrypted`, `full_national_id` accessor, `BelongsToCompany`; `payroll.readiness` permissions untouched; no S07/S10 service call.
- Existing: `DB::transaction`, `lockForUpdate`, `UniqueConstraintViolationException`, `ValidationException`, `AuthorizationException`, `x-fa-num`, `partials.errors`, Spatie permission/role APIs; no new dependencies.

## 14. Files created/modified (exact paths, ≤12 excluding tests) — must match 06_OWNERSHIP_MAP
1 `database/migrations/2026_12_20_110100_create_statutory_filing_tables.php` · 2 `app/Models/StatutoryFiling.php` · 3 `app/Models/StatutoryFilingLine.php` · 4 `app/Models/FilingError.php` · 5 `app/Services/Filings/StatutoryFilingService.php` · 6 `app/Services/Filings/CsvExportWriter.php` · 7 `app/Http/Controllers/Filings/StatutoryFilingController.php` · 8 `app/Http/Requests/Filings/GenerateStatutoryFilingRequest.php` · 9 `routes/modules/filings.php` · 10 `resources/views/filings/index.blade.php` · 11 `database/seeders/Permissions/FilingPermissionsSeeder.php` · 12 `app/Support/Audit/Map/filings.php`.
All 12 in 07 §2 S11 pool. Not counted (tests/docs/ADR): `tests/Feature/InsuranceFilingTest.php`, `tests/Feature/TaxFilingTest.php`, `docs/decisions/ADR-035-statutory-filing-and-csv-export-contract.md`. Explicit pool omissions: `resources/views/partials/nav/filings.blade.php` (nav link deferred; cap), `database/factories/StatutoryFilingFactory.php`, `app/Policies/StatutoryFilingPolicy.php` (optional; controller/service permission gates), `resources/css/211-filings.css` (optional; existing classes reused).

## 15. Must NOT do (table)
| Do not | Why |
|---|---|
| Hardcode tax brackets, insurance rates, thresholds, legal dates or penalty values; recompute statutory amounts | Rule-pack-only hard rules; S11 copies frozen S08 line amounts |
| Claim portal acceptance or encode unverified portal formats; omit «نگاشت قابل‌تنظیم — تأییدنشده» label | `G-ACCT-FMT` L-243; ADR-035 safe default |
| Store/log/audit raw national ID, insurance number, bank/Sheba or CSV rows; include PII in error messages/flash/views | PII hard rules; national ID decrypted only inside authorized CSV export bytes |
| Allow editing/deleting filings, lines or errors; silently regenerate over an old version; export filings with identity errors | Immutability/versioning/append-only evidence; fail closed |
| Create filing from draft/approved/void/superseded run or let HR/employee/other-company users list/generate/export | Locked-only source, tenant isolation, 07 §4 permissions |
| Let invoice/annual sum mismatch pass; aggregate duplicate monthly versions; double count | Q4 annual reconciliation exactness |
| Add edit/delete routes, new dependencies, Node/Vite, inline JS/CSS, DB queries in views, or edit S08/S10/S07 files/maps | Slice ownership/cap/hard rules |
| Skip/weaken/delete tests or weaken CSV escaping/neutralization assertions | Hard rules |

## 16. Acceptance checklist (commands + expected results)
- `C:\tools\php84\php.exe artisan test tests/Feature/InsuranceFilingTest.php tests/Feature/TaxFilingTest.php` → 14 passed (6+8), 0 failed, 0 skipped.
- `C:\tools\php84\php.exe artisan test` → 0 failures, 0 skipped after S01–S10 built.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on 10 touched PHP files + 2 tests → clean.
- `C:\tools\php84\php.exe scripts/refactor/route-snapshot.php storage/tmp/routes-s11.txt` → post-S10 snapshot plus exactly 3 `filings.*` routes; `C:\tools\php84\php.exe scripts/refactor/route-verify.php` → `All route actions resolve.`.
- `C:\tools\php84\php.exe artisan migrate:fresh --seed` → filings migration creates 3 tables with FKs/unique/index constraints; rollback drops cleanly.
- `rg -n "national_id|full_national_id|insurance_number" app/Services/Filings/CsvExportWriter.php app/Support/Audit/Map/filings.php resources/views/filings` → no matches; `rg -n "::query|::where|DB::" resources/views/filings` → no matches.
- `rg -n "0\\.[0-9]+.*(rate|bracket)|tax.*rate|insurance.*rate|30_?000_?000|9_?000_?000" app/Services/Filings resources/views/filings database/migrations/2026_12_20_110100_create_statutory_filing_tables.php` → no matches; `rg -n "statutory_filings|payroll_item_line_id" database/migrations/2026_12_20_110100_create_statutory_filing_tables.php` → matches.
- Manual: generate insurance and monthly tax filings from locked runs → CSV downloads with BOM/header/checksum; annual filing sums equal monthly totals; each filing shows label «نگاشت قابل‌تنظیم — تأییدنشده»; missing insurance number records error code and blocks export; HR gets 403.
