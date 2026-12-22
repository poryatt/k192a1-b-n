# S16 — Accounting journal export & company account mapping (V2 F21)

## 1. Goal (≤5 lines) and ledger IDs covered
Add V2 F21: per-company account mapping (no invented account codes; company-entered account code/name per logical journal key), and a versioned generic CSV journal generated only from a locked terminal payroll run's frozen lines/totals with balanced debit/credit lines, SHA-256 checksum, audit, permission and Persian UI.
Ledger IDs built: L-217 (accounting journal export with per-company account mapping and versioned CSV from locked runs); L-218 owner-gated (`G-ACCT-FMT`): vendor-specific accounting formats and chart-of-accounts imports are not implemented; safe default is generic `generic-v1` CSV only with company-entered account codes; unlock only by owner-approved real vendor sample/format.
No new ADR number; cites ADR-035 generic export contract and existing rule-pack/integrity principles.

## 2. Status now: existing code to KEEP / MODIFY / DELETE (paths + reason)
| Path | Action | Evidence / reason |
|---|---|---|
| `app/Models/{AccountingMapping,AccountingJournalExport}.php`, `app/Services/Accounting/{AccountingMappingService,JournalExportService}.php` | CREATE | `rg -n "AccountingMapping|JournalExport|accounting\.journal" app routes database` → no matches; no accounting tables/services (L-217 not-started). |
| `database/migrations/2026_12_20_160100_create_accounting_journal_tables.php` | CREATE | No accounting migration. |
| `app/Http/Controllers/Accounting/AccountingController.php`, `app/Http/Requests/Accounting/StoreAccountingMappingRequest.php`, `routes/modules/accounting.php`, `resources/views/accounting/index.blade.php`, `resources/views/partials/nav/accounting.blade.php` | CREATE | No accounting controller/request/route/view/nav; `routes/modules` has no `accounting.php`. |
| `database/seeders/Permissions/AccountingPermissionsSeeder.php`, `app/Support/Audit/Map/accounting.php` | CREATE | `accounting.view`/`accounting.manage` not seeded; no `Map/accounting.php`. |
| `app/Services/Filings/CsvExportWriter.php` | KEEP | S11 owns shared BOM/CRLF/RFC4180/formula-neutralization/checksum/filename writer; S16 consumes it, no duplicate writer. |
| `app/Models/{PayrollRun,PayrollItem,PayrollItemLine,Company,User}.php`, `app/Services/Payroll/PayrollRunService.php` | KEEP | S08 owns frozen runs/items/lines and lifecycle; S16 reads locked terminal runs only, never edits payroll code/models. |
| `app/Support/Audit/AuditLog.php` | KEEP | S01 audit trail; S16 records via `AuditLog::record` allowlisted payloads. |

## 3. Scope in / out (out = explicit)
In: one migration (`accounting_mappings`, `accounting_journal_exports`); two models (mapping mutable company config, export immutable); `AccountingMappingService` (upsert/list mappings, company-scoped, permission); `JournalExportService` (locked terminal run guard, frozen source aggregation, balanced generic journal lines, `CsvExportWriter`, versioned export record/checksum, audit); controller + `StoreAccountingMappingRequest` + inline export validation; 3 named routes; Persian index view + nav partial; additive `accounting.view`/`accounting.manage` owner+accountant seeder; audit labels map; tests.
Out: vendor-specific accounting-package formats/chart-of-accounts imports/export plugins (`G-ACCT-FMT` L-218); ERP/API integrations; journal from draft/approved/void/superseded runs or live tables; editable/deletable exports; bank payment files (`G-ACCT-FMT` L-244, S13); new dependencies/Node/Vite; CSS file (`216-accounting.css` optional omitted, existing classes); factories; editing S08/S11/S01/S00/shared files.

## 4. Actors and permissions (role × action matrix; permission names from 07)
New additive permissions `accounting.view` and `accounting.manage`: owner + accountant allowed; HR and employee denied (07 §4).
| Action / route | owner | accountant | hr | employee | Enforcement |
|---|---:|---:|---:|---:|---|
| `GET /accounting` mappings + recent exports (`accounting.view`) | allow | allow | 403 | 403 | controller permission + `AccountingMappingService` company filter |
| `POST /accounting/mappings` save/update one mapping (`accounting.manage`) | allow | allow | 403 | 403 | FormRequest authorize + service recheck + same company |
| `POST /accounting/journal/export` download journal CSV (`accounting.view`) | allow | allow | 403 | 403 | controller permission + service actor/company/locked-run check |
UI hides manage form for users lacking `accounting.manage`; no role gets cross-company data. Foreign company run id rejected validation without existence/data leak.

## 5. Database: for each table — columns, types, PK, FKs (ON DELETE), unique, indexes, constraints; migration filenames from 07; model + factory
Migration `database/migrations/2026_12_20_160100_create_accounting_journal_tables.php`:
```php
Schema::create('accounting_mappings', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
    $table->string('mapping_key', 40);
    $table->string('account_code', 32);
    $table->string('account_name_fa', 120);
    $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
    $table->unique(['company_id', 'mapping_key'], 'accounting_mappings_company_key_unique');
    $table->index(['company_id', 'account_code'], 'accounting_mappings_company_code_index');
});
Schema::create('accounting_journal_exports', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
    $table->foreignId('payroll_run_id')->constrained('payroll_runs')->restrictOnDelete();
    $table->unsignedInteger('export_version');
    $table->string('journal_version', 16)->default('generic-v1');
    $table->char('checksum', 64);
    $table->unsignedInteger('line_count');
    $table->bigInteger('total_debit_rial');
    $table->bigInteger('total_credit_rial');
    $table->json('lines_json');
    $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('generated_at');
    $table->timestamps();
    $table->unique(['company_id', 'payroll_run_id', 'export_version'], 'accounting_journal_exports_run_version_unique');
    $table->index(['company_id', 'generated_at'], 'accounting_journal_exports_company_generated_index');
});
```
`down()` drops `accounting_journal_exports` then `accounting_mappings`. `App\Models\AccountingMapping`: `BelongsToCompany`; `$fillable=['company_id','mapping_key','account_code','account_name_fa','updated_by']`; relation `updater()`. `App\Models\AccountingJournalExport`: `BelongsToCompany`; `$fillable=['company_id','payroll_run_id','export_version','journal_version','checksum','line_count','total_debit_rial','total_credit_rial','lines_json','generated_by','generated_at']`; casts `lines_json=>'array'`, integers, `generated_at=>'datetime'`; relations `payrollRun()`,`generator()`; `booted` `updating`/`deleting` throw `LogicException('خروجی دفتر روزنامه حسابداری تغییرناپذیر است و قابل ویرایش یا حذف نیست.')`; no factories.

## 6. Rules (numbered, each testable; legal values only via rule packs)
1. Mapping keys and side contract: `AccountingMappingService::KEYS = ['earning','deduction','statutory','net','employer_statutory','employer_cost','employer_payable']` with fixed sides `debit|credit|credit|credit|debit|debit|credit`. These are journal mechanics only (no account codes/names/rates/legal values). `configuredFor(Company $company): Collection` returns explicit company filter rows ordered by `KEYS` index; `missingKeys(Company $company): array` returns keys from `KEYS` without a mapping row.
2. Save mapping: `AccountingMappingService::saveMapping(Company $company, array $data, User $actor): AccountingMapping` requires `$actor->company_id === $company->id` and `$actor->can('accounting.manage')` else `AuthorizationException` «اجازهٔ مدیریت نگاشت حساب‌ها را ندارید.»; validates `mapping_key` in `KEYS` else `ValidationException` key `mapping_key` «کلید نگاشت حساب معتبر نیست.»; `account_code` trimmed nonempty matches `/^[A-Za-z0-9][A-Za-z0-9._-]{0,31}$/` else key `account_code` «کد حساب باید ۱ تا ۳۲ نویسهٔ لاتین/رقم/نقطه/خط تیره باشد (فقط کد دلخواه شرکت، بدون قالب نرم‌افزار).»; `account_name_fa` trimmed 1..120 else key `account_name_fa` «نام حساب فارسی الزامی و حداکثر ۱۲۰ نویسه است.»; `updateOrCreate(['company_id'=>$company->id,'mapping_key'=>$key], ['account_code'=>..., 'account_name_fa'=>..., 'updated_by'=>$actor->id])` in `DB::transaction`; audit `accounting_mapping.saved` after `{mapping_key,account_code,account_name_fa}` (before when updating) with entity `AccountingMapping`, company id, entity id; never deletes rows; no invented account code/name defaults.
3. Export eligibility/source: `JournalExportService::export(Company $company, PayrollRun $run, User $actor): array` requires actor same company + `$actor->can('accounting.view')` else `AuthorizationException` «اجازهٔ خروجی دفتر روزنامه را ندارید.»; `$run->company_id === $company->id` and `$run->status === 'locked'` and `$run->superseded_by_run_id === null` else `ValidationException` key `payroll_run_id` «خروجی دفتر روزنامه فقط از دورهٔ حقوق قفل‌شدهٔ جایگزین‌نشدهٔ همین شرکت ممکن است.»; period must belong to company; all mappings for `KEYS` present (rule 1) else `ValidationException` key `mapping` «نگاشت حساب برای همهٔ کلیدهای دفتر روزنامه کامل نیست؛ ابتدا نگاشت حساب شرکت را تکمیل کنید.»; reads only frozen S08 rows explicit company/run: `PayrollItem` ordered `id` with `snapshot['totals']` and frozen `PayrollItemLine` ordered `employee_id,item_id,sort_order,id`; no live employee/contract/allowance/rule values and no recalculation of rates.
4. Balanced aggregation from frozen rows: per run sums from frozen data: `gross = Σ item snapshot totals.gross_rial`; `deduction = Σ totals.deduction_rial`; `statutory = Σ totals.statutory_rial`; `net = Σ totals.net_rial`; `employerStat = Σ frozen lines category='employer_statutory' amount_rial`; `employerCost = Σ frozen lines category='employer_cost' amount_rial`; verify frozen identity `net === gross - deduction - statutory` and non-negative sums else `ValidationException` key `payroll_run_id` «دادهٔ قفل‌شدهٔ دورهٔ حقوق با دفتر روزنامه هم‌خوانی ندارد؛ خروجی تولید نشد.»; lines (only positive/nonzero amounts? include zero too deterministic? include every key with amount even 0? Keep every key line with 0 allowed for complete mapping evidence; balance unaffected): debit lines: `earning=gross`, `employer_statutory=employerStat`, `employer_cost=employerCost`; credit lines: `deduction=deduction`, `statutory=statutory`, `net=net`, `employer_payable=employerStat+employerCost`; assert `sum debit === sum credit` else fail closed same message; each journal line keys `line_no` 1..n, `mapping_key`, `side`, `account_code`, `account_name_fa`, `description_fa` («جمع درآمد حقوق»، «جمع کسور حقوق»، «جمع قانونی کارمند»، «خالص پرداختی حقوق»، «قانونی کارفرما»، «سایر هزینهٔ کارفرما»، «بدهی قانونی و هزینهٔ کارفرما» per key), `amount_rial` positive/zero integer, `debit_rial`, `credit_rial` (one side amount, other 0). No employee names/national IDs/insurance/bank/Sheba/rule rates.
5. Versioned export record/checksum/CSV: `JournalExportService` calculates `export_version = (max export_version for company+run) + 1` (default 1) inside `DB::transaction` after locking run row `lockForUpdate`; builds CSV via `App\Services\Filings\CsvExportWriter` with headers exact `journal_version,run_no,export_version,period_label,line_no,mapping_key,side,account_code,account_name_fa,description_fa,debit_rial,credit_rial`; rows ordered line_no; `filename = CsvExportWriter::filename('accounting-journal-'.$run->run_no.'-v'.$exportVersion.'.csv')`; `checksum = hash('sha256', $csv)`; creates `AccountingJournalExport` with `lines_json` (journal line array), totals, line count, generated_by actor, generated_at now UTC; audit `accounting_journal.exported` after `{payroll_run_id,run_no,export_version,journal_version,line_count,total_debit_rial,total_credit_rial,checksum}` (entity `AccountingJournalExport`); returns `['export'=>$export,'filename'=>$filename,'content'=>$csv,'checksum'=>$checksum,'line_count'=>int,'total_debit_rial'=>int,'total_credit_rial'=>int,'mime'=>'text/csv; charset=UTF-8']`; no file written to storage; subsequent exports create next version and never overwrite/delete previous records.
6. HTTP response/validation: `AccountingController@exportJournal(Request $request): Response|RedirectResponse`: authorize `accounting.view` else 403 «اجازهٔ خروجی دفتر روزنامه را ندارید.»; validates inline `payroll_run_id` `['required','integer', Rule::exists('payroll_runs','id')->where(fn($q)=>$q->where('company_id',$request->user()->company_id))]`; messages `payroll_run_id.required` «انتخاب دورهٔ حقوق قفل‌شده الزامی است.» / `.integer` «شناسهٔ دورهٔ حقوق معتبر نیست.» / `.exists` «دورهٔ حقوق انتخاب‌شده در این شرکت وجود ندارد.»; on success returns download response headers `Content-Type: text/csv; charset=UTF-8`, `Content-Disposition: attachment; filename="<filename>"`, `X-Export-Checksum`, `X-Export-Version`, `Cache-Control: no-store`, `X-Content-Type-Options: nosniff`; validation errors JSON 422 or redirect back with errors; never leaks rows on error.
7. Mapping HTTP/list: `AccountingController@index(Request $request): View` authorize `accounting.view` 403 «اجازهٔ مشاهدهٔ نگاشت حساب‌ها را ندارید.»; passes company mappings, missing keys, recent exports (`AccountingJournalExport` explicit company filter ordered `generated_at desc,id desc` limit 10), eligible runs (locked terminal same company with `run_no`/period label), `canManage`; no queries/writes in view. Mapping store using `StoreAccountingMappingRequest` calls service; redirects to `accounting.index` with flash «نگاشت حساب ذخیره شد.».
8. Failure/atomicity/tenancy/PII/no-vendor/no-legal-values: all queries explicit company/withoutGlobalScopes with company filter; cross-company actor/run/mapping fails closed 403/validation/404; multi-row changes/audits inside `DB::transaction`; no account codes/names/rates/legal values seeded or hardcoded (only literal generic descriptions and key mechanics); no PII/employee names/national IDs/bank/Sheba/salary rows in audits/errors/logs/CSV; export record lines contain only accounts/amounts/descriptions; vendor formats not claimed (`G-ACCT-FMT` L-218 safe default generic versioned CSV); no new dependency/Node/Vite.

## 7. Service API: class, method signatures, exceptions, audit actions emitted (payload fields)
- `App\Services\Accounting\AccountingMappingService`: constants `KEYS` and `SIDES` (§6 rule 1); `configuredFor(Company $company): Collection`; `missingKeys(Company $company): array`; `saveMapping(Company $company, array $data, User $actor): AccountingMapping`; throws `AuthorizationException`, `ValidationException` keys `mapping_key`,`account_code`,`account_name_fa`; audits `accounting_mapping.saved` after `{mapping_key,account_code,account_name_fa}`.
- `App\Services\Accounting\JournalExportService` (injects `AccountingMappingService`, `CsvExportWriter`): `export(Company $company, PayrollRun $run, User $actor): array` (§6 rules 3–5); `canExportRun(PayrollRun $run): bool` (`status==='locked' && superseded_by_run_id===null`); throws `AuthorizationException`, `ValidationException` keys `payroll_run_id`,`mapping`; audits `accounting_journal.exported` after allowlisted fields §6 rule 5.
- `App\Http\Controllers\Accounting\AccountingController`: `index(Request $request): View`; `storeMapping(StoreAccountingMappingRequest $request): RedirectResponse` (calls `saveMapping`); `exportJournal(Request $request): Response|RedirectResponse` (inline validation §6 rule 6, service call); thin, no DB writes/audit/CSV building.
- `App\Http\Requests\Accounting\StoreAccountingMappingRequest`: authorize `$this->user()?->can('accounting.manage') ?? false`; rules per §6 rule 2; exact messages §6 rule 2; no company_id/updated_by accepted.
- Models `AccountingMapping` (mutable config) / `AccountingJournalExport` (immutable) §5. Admin maps `accounting_mapping.`, `accounting_journal.`.

## 8. FormRequests: rules + exact Persian messages; authorize()
`App\Http\Requests\Accounting\StoreAccountingMappingRequest`:
- `authorize(): bool` → `$this->user()?->can('accounting.manage') ?? false`; deny 403 «اجازهٔ مدیریت نگاشت حساب‌ها را ندارید.».
- `prepareForValidation`: trim `mapping_key`, `account_code`, `account_name_fa`.
- Rules: `mapping_key` `['required','string', Rule::in(AccountingMappingService::KEYS)]`; `account_code` `['required','string','max:32','regex:/^[A-Za-z0-9][A-Za-z0-9._-]{0,31}$/']`; `account_name_fa` `['required','string','max:120']`.
- Messages exact: `mapping_key.required` «انتخاب کلید نگاشت حساب الزامی است.»; `mapping_key.in` «کلید نگاشت حساب معتبر نیست.»; `account_code.required` «کد حساب الزامی است.»; `account_code.max` «کد حساب حداکثر ۳۲ نویسه است.»; `account_code.regex` «کد حساب باید ۱ تا ۳۲ نویسهٔ لاتین/رقم/نقطه/خط تیره باشد (فقط کد دلخواه شرکت، بدون قالب نرم‌افزار).»; `account_name_fa.required` «نام حساب فارسی الزامی است.»; `account_name_fa.max` «نام حساب فارسی حداکثر ۱۲۰ نویسه است.».
`exportJournal` uses inline validation §6 rule 6 (no FormRequest class in pool); no request accepts company_id, side, debit/credit, totals, checksum or file path.

## 9. Routes: method, URI, name, middleware, throttle, controller@method
All in `routes/modules/accounting.php` (inside existing `web,auth,active` module glob; CSRF default `web`; inline throttles; no named limiter; route prefix `accounting.`):
| Method | URI | Name | Middleware / check | Controller@method |
|---|---|---|---|---|
| GET | `/accounting` | `accounting.index` | inherited; `accounting.view` (403) | `AccountingController@index` |
| POST | `/accounting/mappings` | `accounting.mappings.store` | inherited + `throttle:10,1`; `accounting.manage` FormRequest | `AccountingController@storeMapping` |
| POST | `/accounting/journal/export` | `accounting.journal.export` | inherited + `throttle:10,1`; `accounting.view` + inline validation | `AccountingController@exportJournal` |
Route names use only reserved `accounting.` prefix; adds exactly 3 routes to snapshot; no show/delete/update routes.

## 10. Views and UI: files, components reused, exact Persian labels/buttons/messages, empty/error states
- `resources/views/accounting/index.blade.php` (`@extends('layouts.app')`; `partials.errors`; `x-fa-num`; existing card/table/alert/button/input classes; no inline JS/CSS/queries): title «دفتر روزنامهٔ حسابداری — کابین حقوق و بیمه ۱۴۰۵»; h1 «دفتر روزنامهٔ حسابداری»; alert exact «خروجی دفتر روزنامه فقط CSV عمومی و نسخه‌دار است؛ قالب نرم‌افزار حسابداری شرکتی/سفارشی تا تأیید مالک پشتیبانی نمی‌شود.»; intro «نگاشت حساب‌ها را شرکت تعیین می‌کند؛ هیچ کد حساب یا قالب حسابداری در کد ثابت نشده است و دفتر روزنامه فقط از دورهٔ حقوق قفل‌شدهٔ جایگزین‌نشده ساخته می‌شود.»; flash success «نگاشت حساب ذخیره شد.» / «دفتر روزنامه با موفقیت تولید شد.».
  - Mapping card h2 «نگاشت حساب‌های شرکت»: table columns «کلید منطقی»، «حساب بدهکار/بستانکار»، «کد حساب»، «نام حساب», «وضعیت»; mapping key labels exact «درآمد حقوق (`earning`)»? Keep plain Persian labels + key: `earning` «درآمد حقوق», `deduction` «کسورات», `statutory` «قانونی کارمند», `net` «خالص پرداختی», `employer_statutory` «قانونی کارفرما», `employer_cost` «هزینهٔ کارفرما», `employer_payable` «بدهی قانونی و کارفرما»; side text «بدهکار»/«بستانکار»; configured row shows code/name; missing row status text «نگاشت‌نشده — خروجی مسدود»; if `$canManage` form POST `accounting.mappings.store` with `@csrf`: select label «کلید نگاشت حساب» options above; input label «کد حساب (دلخواه شرکت)» placeholder «مثلاً 2101»; input label «نام حساب فارسی»; submit button «ذخیرهٔ نگاشت حساب»; hint «کد و نام حساب را خود شرکت وارد می‌کند؛ این برنامه هیچ کد حساب استانداردی پیشنهاد نمی‌دهد.»; empty mappings «هنوز هیچ نگاشت حسابی ثبت نشده است.».
  - Journal card h2 «تولید دفتر روزنامه (CSV نسخه‌دار)»: if no eligible runs empty «دورهٔ حقوق قفل‌شدهٔ جایگزین‌نشده‌ای برای خروجی وجود ندارد.»; else form POST `accounting.journal.export` `@csrf` select label «دورهٔ حقوق قفل‌شده» options «دورهٔ حقوق <run_no> — <period label> — نسخهٔ <version>»; submit button «دریافت دفتر روزنامه CSV»; note «هر خروجی یک شمارهٔ نسخهٔ تازه می‌گیرد و رکورد آن تغییرناپذیر نگهداری می‌شود.»; missing mapping warning alert «نگاشت حساب کامل نیست؛ تا تکمیل همهٔ کلیدها خروجی تولید نمی‌شود.».
  - Recent exports card h2 «خروجی‌های اخیر دفتر روزنامه»: columns «دورهٔ حقوق»، «نسخهٔ خروجی»، «نسخهٔ قالب»، «تعداد ردیف»، «جمع بدهکار (ریال)»، «جمع بستانکار (ریال)»، «اثر انگشت»، «زمان»; empty «هنوز دفتر روزنامه‌ای تولید نشده است.»; checksum shortened LTR with title full; values via `x-fa-num`.
- `resources/views/partials/nav/accounting.blade.php`: guarded `@if ($shellUser?->can('accounting.view'))`; link `route('accounting.index')` label «دفتر روزنامهٔ حسابداری» active when `request()->routeIs('accounting.*')`; no other nav edited.
- States: errors via `partials.errors`; disabled submits/loading existing; 403/404/419/429/500 existing error views; no color-only cues (text status labels). No CSS file added.

## 11. Audit labels (Persian) for app/Support/Audit/Map/<domain>.php
New `app/Support/Audit/Map/accounting.php`:
- actions: `'accounting_mapping.saved' => 'ذخیرهٔ نگاشت حساب شرکت'`, `'accounting_journal.exported' => 'تولید خروجی دفتر روزنامه'`.
- entities: `'AccountingMapping' => 'نگاشت حساب شرکت'`, `'AccountingJournalExport' => 'خروجی دفتر روزنامه'`.
- fields: `mapping_key` «کلید نگاشت حساب», `account_code` «کد حساب», `account_name_fa` «نام حساب», `payroll_run_id` «دورهٔ حقوق», `run_no` «شمارهٔ اجرا», `export_version` «نسخهٔ خروجی», `journal_version` «نسخهٔ قالب دفتر روزنامه», `line_count` «تعداد ردیف‌ها», `total_debit_rial` «جمع بدهکار (ریال)», `total_credit_rial` «جمع بستانکار (ریال)», `checksum` «اثر انگشت». Never PII/employee names/national ID/bank/Sheba/rows. No other map edited.

## 12. Tests: file names and the list of test method names (success, validation, 403, other-company, rule edge cases) + one wiring assertion ("proof it is connected")
`tests/Feature/AccountingJournalTest.php` (new; `RefreshDatabase`, `InteractsWithTenancy`; 14 methods): 1 `test_mapping_requires_accounting_manage_and_owner_accountant_only` · 2 `test_mapping_validation_rejects_unknown_key_bad_code_and_blank_name` · 3 `test_mapping_upsert_is_company_scoped_and_audited_without_invented_codes` · 4 `test_export_requires_same_company_accountant_and_complete_mappings` · 5 `test_export_rejects_draft_approved_void_or_superseded_runs` · 6 `test_export_reads_frozen_locked_terminal_run_totals_and_lines_not_live_tables` · 7 `test_journal_debits_equal_credits_and_uses_fixed_sides_for_all_keys` · 8 `test_export_versions_increment_and_records_are_immutable` · 9 `test_csv_has_bom_crlf_headers_formula_neutralization_and_sha256_checksum` · 10 `test_foreign_company_actor_run_mapping_and_export_are_isolated` · 11 `test_exports_and_audits_contain_no_employee_pii_and_are_company_filtered` · 12 `test_vendor_formats_are_gated_and_ui_states_no_vendor_claim` · 13 `test_export_validation_and_http_download_headers` · 14 `test_http_accounting_index_mapping_store_export_nav_and_service_are_wired` (**wiring assertion**: seeds company/rule pack/period/locked terminal run via S08 services/factories and S11 CsvExportWriter; acts as accountant, GET `accounting.index` sees mapping labels/missing warning/nav link, POST mapping for all 7 keys, POST export -> asserts route→controller→`AccountingMappingService`/`JournalExportService`→`CsvExportWriter`, response headers `X-Export-Checksum`/`X-Export-Version`, audit tails `accounting_mapping.saved`/`accounting_journal.exported`, DB export row balanced lines). Existing tests stay green; synthetic data only; no skip/weakening.

## 13. Integration: Provides (signatures others may call) / Requires (from which slice, exact signatures)
Provides:
- `AccountingMappingService::KEYS/SIDES/configuredFor/missingKeys/saveMapping`; `JournalExportService::export/canExportRun`; tables/models `accounting_mappings`/`accounting_journal_exports`; routes `accounting.index|mappings.store|journal.export`; permissions `accounting.view`/`accounting.manage`; nav partial; audit labels map; `generic-v1` CSV contract (§6 rule 5) for future vendor formats without changing core service.
Requires:
- S00: `RolesAndPermissionsSeeder` glob-loads `Permissions/*PermissionsSeeder.php`; `layouts/app.blade.php` includes `partials/nav/*.blade.php` with `$shellUser`; `routes/web.php` globs `routes/modules/*.php`; `AuditMap` globs `Map/*.php`; `partials.errors`.
- S01: `BelongsToCompany` fail-closed scope/route binding; `AuditLog::record(string $action,string $entityType,?int $entityId=null,?int $companyId=null,?array $before=null,?array $after=null,?string $reason=null): self`; `SecurityHeaders`; `web,auth,active` group/error views.
- S08: `PayrollRun` fields `company_id,pay_period_id,run_no,version,status` (`locked`),`superseded_by_run_id`, `checksum`; `PayrollItem` `company_id`? run relation, `snapshot['totals']` keys `gross_rial,deduction_rial,statutory_rial,employer_cost_rial,net_rial`; `PayrollItemLine` `payroll_item_id,rule_key,category` (`earning|deduction|statutory|employer_statutory|employer_cost`), `amount_rial`,`sort_order`; `PayPeriod::label()`.
- S11: `App\Services\Filings\CsvExportWriter::write(array $headers, array $rows): string`, `checksum(string $content): string`, `filename(string $base): string`.
- S03/S05/S08 existing models for factories/tests; `Company` model; `User` permission APIs; `DB::transaction`, `lockForUpdate`, `ValidationException`, `AuthorizationException`, `Symfony\Component\HttpFoundation\Response`, `x-fa-num`, `Jalali`, Spatie `Permission::findOrCreate`/`Role::findByName(..., 'web')`/`givePermissionTo`; no new dependencies.

## 14. Files created/modified (exact paths, ≤12 excluding tests) — must match 06_OWNERSHIP_MAP
1 `database/migrations/2026_12_20_160100_create_accounting_journal_tables.php` · 2 `app/Models/AccountingMapping.php` · 3 `app/Models/AccountingJournalExport.php` · 4 `app/Services/Accounting/AccountingMappingService.php` · 5 `app/Services/Accounting/JournalExportService.php` · 6 `app/Http/Controllers/Accounting/AccountingController.php` · 7 `app/Http/Requests/Accounting/StoreAccountingMappingRequest.php` · 8 `routes/modules/accounting.php` · 9 `resources/views/accounting/index.blade.php` · 10 `resources/views/partials/nav/accounting.blade.php` · 11 `database/seeders/Permissions/AccountingPermissionsSeeder.php` · 12 `app/Support/Audit/Map/accounting.php`.
All 12 in 07 §2 S16 pool. Not counted (tests): `tests/Feature/AccountingJournalTest.php`. Explicit pool omissions: `resources/css/216-accounting.css` (optional; existing classes used). No factory pool file exists for these models.

## 15. Must NOT do (table)
| Do not | Why |
|---|---|
| Implement/claim vendor-specific accounting formats, chart-of-accounts imports, or prefill account codes | `G-ACCT-FMT` L-218 owner gate; safe default generic CSV |
| Export from draft/approved/void/superseded runs or live employee/contract/rule data | L-217 locked-terminal frozen source rule |
| Allow unbalanced journal entries, update/delete stored exports, or overwrite versions | Integrity/immutability/export versioning |
| Leak employee names/national ID/insurance/bank/Sheba/rates/PII in CSV, audits, lines/errors | PII/legal-value hard rules |
| Let HR/employee access `/accounting` or accountant save mapping without permission | 07 §4 matrix |
| Duplicate CSV writer instead of S11 `CsvExportWriter`; add dependencies/Node/Vite; inline JS/CSS/queries in Blade | Ownership/DRY/hard rules |
| Edit S08/S11/S01/S00 files or old migrations; skip/weaken/delete tests or seed real account codes/legal values | Slice ownership/hard rules |

## 16. Acceptance checklist (commands + expected results)
- `C:\tools\php84\php.exe artisan test tests/Feature/AccountingJournalTest.php` → 14 passed, 0 failed, 0 skipped.
- `C:\tools\php84\php.exe artisan test` → 0 failures, 0 skipped after S01–S15 built.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on 10 touched PHP files + test → clean.
- `C:\tools\php84\php.exe scripts/refactor/route-snapshot.php storage/tmp/routes-s16.txt` → post-S15 snapshot plus exactly `GET accounting`, `POST accounting/mappings`, `POST accounting/journal/export` names `accounting.index`, `accounting.mappings.store`, `accounting.journal.export`; `C:\tools\php84\php.exe scripts/refactor/route-verify.php` → `All route actions resolve.`.
- `C:\tools\php84\php.exe artisan migrate:fresh --seed` → `accounting_mappings`/`accounting_journal_exports` created with FKs/unique/indexes; rollback clean; `C:\tools\php84\php.exe artisan assets:css --check` → passes (no CSS change).
- `rg -n "national_id|full_name|bank_account|sheba|insurance_number" app/Services/Accounting app/Support/Audit/Map/accounting.php resources/views/accounting` → no matches; `rg -n "::query|::where|DB::" resources/views/accounting resources/views/partials/nav/accounting.blade.php` → no matches; `rg -n "QuickBooks|SAP|Holoo|Sepidar|vendor" app/Services/Accounting resources/views/accounting` → only gate/no-vendor text, no vendor implementation.
- Manual: owner/accountant maps all 7 keys with own codes; locked terminal run exports balanced CSV v1; re-export v2 with new immutable record; missing key blocks; other-company run rejected; HR/employee 403; accounting_view user can download but not save mapping.
