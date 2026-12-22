# S12 — Statutory deadlines & permission-scoped notifications

## 1. Goal (≤5 lines) and ledger IDs covered
Build F18 deadlines and notification infrastructure: rule-pack-driven deadline occurrences for closed periods (no hardcoded legal dates), permission-scoped persisted notifications with read state and mail transport, dashboard deadline widget, nav link, Persian index/complete/read flows, audits and tests.
Ledger IDs built: L-148 (statutory due-date occurrences, warnings, permission-scoped notices), L-151 (notification persistence, permission-scoped recipients, mail transport), L-169 (user notifications table + verified mail channel via `Mail` fake/log-safe transport).
Owner-gated: L-149 (`G-DEADLINES`): penalty-estimate policy conflict is unresolved; safe default is NO penalty calculation/amount anywhere (`penalty_amount_rial` always null, UI says «قواعد جریمه تأییدنشده — مبلغی محاسبه نمی‌شود.»); unlock only by owner-approved penalty rule keys/formula in a future change.
No new ADR number; cites existing ADR-009 / owner-scope override and 07 §4/§5.

## 2. Status now: existing code to KEEP / MODIFY / DELETE (paths + reason) — for new slices write "greenfield"
| Path | Action | Evidence / reason |
|---|---|---|
| `app/Services/{Deadlines,Notifications}/` | CREATE | `Get-ChildItem app/Services` has no Deadlines/Notifications; no deadline/notification service exists (L-148/L-151). |
| `app/Models/{DeadlineOccurrence,Notification}.php` | CREATE | No deadline/notification models; only `app/Notifications/ResetPasswordNotification.php` exists (mail only). |
| `app/Http/Controllers/Deadlines/DeadlineController.php`, `routes/modules/deadlines.php` | CREATE | `routes/modules` has no `deadlines.php`; no deadline controller. |
| `resources/views/deadlines/index.blade.php`, `dashboard/sections/90-deadlines.blade.php`, `partials/nav/deadlines.blade.php` | CREATE | No deadline views/section/nav; dashboard sections folder added by S00 glob loader. |
| `database/seeders/Permissions/DeadlinePermissionsSeeder.php`, `app/Support/Audit/Map/deadlines.php` | CREATE | `deadlines.view`/`deadlines.manage` not seeded; `Map/` has no deadlines map. |
| `app/View/Composers/ShellComposer.php`, `resources/views/layouts/app.blade.php`, `resources/views/dashboard.blade.php` | KEEP | S01/S00 owned; S12 uses existing `$shellUser` nav loader and S00 dashboard section glob; no edit. |
| `app/Services/Rules/{RulePackResolver,RulePackResolver}.php`, `app/Models/User.php` | KEEP | S06 resolver consumed via `forDate/value`; `User` has `company_id`, `email`, `status`, Spatie `HasRoles`/`permission()` scope; no edit. |
| `database/migrations/2026_12_15_000710_create_rule_pack_tables.php` | KEEP | Old migration immutable; S12 adds one new migration only. |

## 3. Scope in / out (out = explicit)
In: one migration (`deadline_occurrences`, `notifications`); two models; `DeadlineService`, `NotificationService`; controller + routes; Persian deadlines/notifications view, dashboard section partial, nav partial; additive permission seeder; audit map/actions; rule-pack-driven due dates and warning window; permission-scoped per-user notification persistence, dedupe, read state, mail transport via `Mail::raw`; overdue/due-soon notices; tests.
Out: penalty calculation/amounts (`G-DEADLINES` L-149); hardcoded legal due dates, grace periods, warning windows, penalties or thresholds; editing S06/S01/S00/S08 services or shared layouts; new notification mail class/models (uses built-in `Mail` facade); queue workers (mail sent inline best-effort); real SMTP delivery guarantee (tests use `Mail::fake()`, default `log` mailer documented); new permissions beyond §4; CSS file (`212-deadlines.css` optional omitted); FormRequest class (inline validation); factories (omitted); browser push/PWA (S18).

## 4. Actors and permissions (role × action matrix; permission names from 07)
New additive permissions: `deadlines.view` (owner + accountant), `deadlines.manage` (owner only). HR/employee denied.
| Action / route | owner | accountant | hr | employee | Enforcement |
|---|---:|---:|---:|---:|---|
| `GET /deadlines` list occurrences + own notifications (`deadlines.view`) | allow | allow | 403 | 403 | controller `abort_unless(can('deadlines.view'))` + service recheck |
| `POST /deadlines/sync` generate occurrences/notices (`deadlines.manage`) | allow | 403 | 403 | 403 | controller permission + service actor/company check |
| `POST /deadlines/{deadline}/complete` (`deadlines.manage`) | allow | 403 | 403 | 403 | controller + service same company/role |
| `POST /notifications/{notification}/read` recipient | own only | own only | own only | own only | service checks notification `company_id`/`user_id` equals actor; others 403/404 |
Tenant scope from authenticated user's company; route-bound deadline/notification scoped to company (other-company 404; non-recipient notification 403). No role gets cross-user notifications.

## 5. Database: for each table — columns, types, PK, FKs (ON DELETE), unique, indexes, constraints; migration filenames from 07; model + factory
Migration `database/migrations/2026_12_20_120100_create_deadline_and_notification_tables.php`:
```php
Schema::create('deadline_occurrences', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
    $table->foreignId('pay_period_id')->constrained('pay_periods')->restrictOnDelete();
    $table->string('kind', 32); // insurance|tax
    $table->string('rule_key', 120);
    $table->string('label_fa', 120);
    $table->date('due_date');
    $table->date('period_end_date');
    $table->string('status', 16)->default('pending'); // pending|completed
    $table->bigInteger('penalty_amount_rial')->nullable();
    $table->string('penalty_note', 255)->default('قواعد جریمه تأییدنشده — مبلغی محاسبه نمی‌شود.');
    $table->foreignId('resolved_rule_pack_id')->nullable()->constrained('rule_packs')->nullOnDelete();
    $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamp('completed_at')->nullable();
    $table->string('completion_note', 255)->nullable();
    $table->timestamps();
    $table->unique(['company_id', 'pay_period_id', 'kind'], 'deadline_occurrences_company_period_kind_unique');
    $table->index(['company_id', 'status', 'due_date'], 'deadline_occurrences_company_status_due_index');
    $table->index(['company_id', 'kind', 'due_date'], 'deadline_occurrences_company_kind_due_index');
});
Schema::create('notifications', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
    $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
    $table->string('permission', 80)->nullable();
    $table->foreignId('deadline_occurrence_id')->nullable()->constrained('deadline_occurrences')->nullOnDelete();
    $table->string('type', 80); // deadline.due_soon|deadline.overdue
    $table->string('dedupe_key', 120);
    $table->string('title_fa', 160);
    $table->string('body_fa', 500);
    $table->json('data_json')->nullable();
    $table->timestamp('read_at')->nullable();
    $table->timestamps();
    $table->unique(['company_id', 'user_id', 'dedupe_key'], 'notifications_company_user_dedupe_unique');
    $table->index(['company_id', 'user_id', 'read_at'], 'notifications_company_user_read_index');
    $table->index(['company_id', 'type'], 'notifications_company_type_index');
});
```
`down()`: drop `notifications` then `deadline_occurrences`. `App\Models\DeadlineOccurrence`: `BelongsToCompany`; constants `KINDS=['insurance','tax']`, `STATUSES=['pending','completed']`, `PENALTY_NOTE='قواعد جریمه تأییدنشده — مبلغی محاسبه نمی‌شود.'`; fillable `company_id,pay_period_id,kind,rule_key,label_fa,due_date,period_end_date,status,completed_by,completed_at,completion_note,resolved_rule_pack_id,penalty_note`; casts dates/datetime; relations `payPeriod()`,`rulePack()`,`completer()`; `saving` guard throws `LogicException('محاسبهٔ جریمه تا تأیید قواعد جریمه مجاز نیست.')` when `penalty_amount_rial !== null`; `isOverdue(?CarbonInterface $today=null): bool` (`status==='pending' && due_date->lt(($today ?? now($this->company?->timezone ?? config('app.timezone')))->startOfDay())`); no factory. `App\Models\Notification`: `BelongsToCompany`; fillable `company_id,user_id,permission,deadline_occurrence_id,type,dedupe_key,title_fa,body_fa,data_json,read_at`; casts `data_json=>'array'`,`read_at=>'datetime'`; relations `user()`,`deadlineOccurrence()`; no factory.

## 6. Rules (numbered, each testable; legal values only via rule packs)
1. Rule-pack-derived due dates only: `DeadlineService::sync(Company $company, PayPeriod $period, User $actor): array` runs in transaction, requires actor same company + `deadlines.manage` (else `AuthorizationException` «فقط مالک شرکت می‌تواند مهلت‌های قانونی را مدیریت کند.»), resolves approved effective pack via `RulePackResolver::forDate($company, $period->end_date)`. For each kind in `['insurance','tax']` read `deadline.<kind>.offset_days` (scalar `int` value ≥0, unit `days`/`unit` or no unit accepted); missing pack/rule or missing key ⇒ skip that kind; non-int/negative/decimal/invalid ⇒ `ValidationException` key `rule_pack` «مقدار قاعدهٔ مهلت «<key>» باید عدد صحیح نامنفی باشد.»; if no kind configured returns `['created'=>0,'existing'=>0,'notified'=>0,'skipped_kinds'=>['insurance','tax'],'reason'=>'rule_pack_incomplete']` with zero writes/audits and no invented date. `due_date = $period->end_date->copy()->addDays($offset)`; `period_end_date = $period->end_date`; `rule_key='deadline.'.$kind.'.offset_days'`; `label_fa` from optional pack string `deadline.<kind>.label` if non-blank (≤120 chars) else generic «مهلت بیمه» / «مهلت مالیات» (generic labels only, no legal dates). Never hardcode offsets/dates/grace periods.
2. Occurrence idempotency/persistence: `firstOrCreate(['company_id'=>$company->id,'pay_period_id'=>$period->id,'kind'=>$kind], remaining attrs incl. `due_date`,`period_end_date`,`rule_key`,`label_fa`,`penalty_amount_rial'=>null`,`penalty_note` constant,`resolved_rule_pack_id'=>$pack->id`,`status'=>'pending'`); existing row unchanged (completed stays completed, pending due date not overwritten). Each newly created occurrence emits `deadline.generated` after `{deadline_id,pay_period_id,kind,due_date,resolved_rule_pack_id}` in same transaction. Return `['created'=>int,'existing'=>int,'notified'=>int,'skipped_kinds'=>list<string>,'reason'=>?string]`; `notified` = notices newly created across kinds (rule 4). Any failure rolls back all.
3. Complete: `DeadlineService::complete(DeadlineOccurrence $deadline, User $actor, ?string $note = null): DeadlineOccurrence` requires same company + `deadlines.manage` (same messages), `status==='pending'` else `ValidationException` key `deadline` «این مهلت قانونی قبلاً تکمیل شده است.»; trims `$note`; blank ⇒ null; length >255 throws key `completion_note` «یادداشت تکمیل حداکثر ۲۵۵ نویسه است.»; sets `status='completed'`,`completed_by=$actor->id`,`completed_at=now()`,`completion_note`; emits `deadline.completed` after `{deadline_id,kind,due_date,completed_by}`; penalty fields remain null/unchanged. Never deletes/reopens occurrences.
4. Deadline notifications (permission-scoped): `DeadlineService::notifyDeadline(DeadlineOccurrence $deadline, User $actor): array` skips completed occurrences (returns `created=0`); determines company local today and pack warning window from resolved approved pack `deadline.warning_days` scalar `int` ≥0 (missing/invalid ⇒ no `due_soon` notice, only overdue rule); type `deadline.overdue` when `due_date < today`, else `deadline.due_soon` when `today <= due_date <= today + warning_days`; otherwise no notice. Title/body exact Persian: overdue `title_fa='مهلت قانونی گذشته است'`, `body_fa='مهلت «'.label.'» با سررسید '.due_date.' گذشته و هنوز تکمیل نشده است. جریمه بر اساس قواعد تأییدنشده محاسبه نمی‌شود.'`; due_soon `title_fa='مهلت قانونی نزدیک است'`, `body_fa='مهلت «'.label.'» با سررسید '.due_date.' نزدیک است.'`; data exact `{deadline_id,kind,due_date,status}`; `dedupe_key='deadline:'.$deadline->id.':'.($type==='deadline.overdue'?'overdue':'due_soon').':'.$due_dateYmd`; calls `NotificationService::notifyPermission($company,'deadlines.view',$type,$title,$body,$dedupeKey,$data,$deadline,true,$actor)`; emits `deadline.notified` after `{deadline_id,type,recipient_count,created_count}` (no PII/emails in payload); returns `['type'=>?string,'recipient_count'=>int,'created_count'=>int]`.
5. Sync company: `DeadlineService::syncForCompany(Company $company, User $actor, ?PayPeriod $period = null): array` requires same company + `deadlines.manage`; if `$period` given must belong to company (else `ValidationException` key `pay_period_id` «دورهٔ کارکرد انتخاب‌شده در این شرکت وجود ندارد.»); otherwise iterates all company `status='closed'` periods ordered `end_date asc, id asc`; aggregates `sync` counts plus `periods` count; emits no extra audit beyond rules 2/4; controller flash handles `reason='rule_pack_incomplete'`.
6. Notification persistence and permission-scoped recipients: `NotificationService::notifyPermission(Company $company, string $permission, string $type, string $titleFa, string $bodyFa, string $dedupeKey, array $data = [], ?DeadlineOccurrence $deadline = null, bool $sendMail = true, ?User $actor = null): array` resolves recipients as active users (`status='active'`) belonging to `$company->id` holding `$permission` via Spatie permission relation (explicit company filter; no cross-company/global super-admin recipients), sorted by `id`; for each recipient `firstOrCreate(['company_id'=>$company->id,'user_id'=>$user->id,'dedupe_key'=>$dedupeKey], ['permission'=>$permission,'deadline_occurrence_id'=>$deadline?->id,'type'=>$type,'title_fa'=>$titleFa,'body_fa'=>$bodyFa,'data_json'=>$data,'read_at'=>null])` inside `DB::transaction`; no update of existing rows. Returns `['recipient_count'=>int,'created_count'=>int,'existing_count'=>int,'mailed_count'=>int]`. Duplicate calls never duplicate rows or re-mail existing rows.
7. Mail transport (L-169): for each newly created notification when `$sendMail` and recipient `email` non-blank, send plain-text mail via `Mail::raw($bodyFa."\n\n".$titleFa, fn($m)=>$m->to($user->email)->subject($titleFa))`; wrap each send in try/catch `\Throwable` and continue without exposing recipient email/PII to logs/audit/response; in-app row persists even if mail fails; test with `Mail::fake()` asserts recipients only permission-scoped active same-company users, subject/body contain no PII. No queue job/new dependency; real delivery depends on configured mailer (default log); documented in ADR? no new ADR; note in spec.
8. Recipient read/list: `NotificationService::notificationsFor(User $user, int $limit = 20): Collection` explicit `where('company_id',$user->company_id)->where('user_id',$user->id)` ordered `created_at desc,id desc` limit 20; `unreadCount(User $user): int` same filters `read_at IS NULL`; `markRead(Notification $notification, User $actor): Notification` verifies `$actor->company_id !== null && $notification->company_id === $actor->company_id && $notification->user_id === $actor->id` else `AuthorizationException` «اجازهٔ دسترسی به این اعلان را ندارید.»; sets `read_at=now()` only if null (idempotent); no audit action for read.
9. Deadlines read/widget: `DeadlineService::occurrencesFor(Company $company, User $actor): Collection` requires `deadlines.view` (else `AuthorizationException` «اجازهٔ مشاهدهٔ مهلت‌های قانونی را ندارید.»), explicit company filter, ordered `status asc, due_date asc, id asc`; `dashboardWidget(?User $user): array` returns `['can_view'=>bool,'can_manage'=>bool,'occurrences'=>list<DeadlineOccurrence> (≤3 pending ordered due_date asc,id asc),'unread_notifications'=>int]` or `can_view=false` with empty lists when user/company missing or lacks `deadlines.view`; read-only, no writes/mail. Overdue state derived via `isOverdue()` at render only, never persisted.
10. Failure/atomicity/tenancy/PII/no-legal-values: all queries explicit `company_id`/`withoutGlobalScopes()` with company filter; route-bound `{deadline}` company scoped → 404 other company; cross-company actor fails closed; notification views only own rows; bodies/titles/data/audits/mails never contain national ID, insurance number, bank/Sheba, employee name or salary amounts; no invented legal dates/penalty/grace numbers in PHP/config/seeders/views/tests fixtures (synthetic test packs/dates only); multi-row changes/audits/notifications inside `DB::transaction` with rollback.

## 7. Service API: class, method signatures, exceptions, audit actions emitted (payload fields)
- `App\Services\Deadlines\DeadlineService`: `sync(Company $company, PayPeriod $period, User $actor): array`; `syncForCompany(Company $company, User $actor, ?PayPeriod $period = null): array`; `complete(DeadlineOccurrence $deadline, User $actor, ?string $note = null): DeadlineOccurrence`; `notifyDeadline(DeadlineOccurrence $deadline, User $actor): array`; `occurrencesFor(Company $company, User $actor): Collection`; `dashboardWidget(?User $user): array`. Audits `deadline.generated` (after), `deadline.completed` (after), `deadline.notified` (after) per rules 2/3/4; throws `AuthorizationException`, `ValidationException` keys `rule_pack`,`deadline`,`completion_note`,`pay_period_id`.
- `App\Services\Notifications\NotificationService`: `notifyPermission(...)` (rule 6 signature), `notificationsFor(User $user, int $limit = 20): Collection`, `unreadCount(User $user): int`, `markRead(Notification $notification, User $actor): Notification`; throws `AuthorizationException`; no direct audit (deadline service audits notifications).
- `App\Http\Controllers\Deadlines\DeadlineController`: `index(Request $request): View`; `sync(Request $request): RedirectResponse`; `complete(Request $request, DeadlineOccurrence $deadline): RedirectResponse`; `markRead(Request $request, Notification $notification): RedirectResponse`. Inline validation §8; catches `ValidationException` → back with errors (JSON 422), `AuthorizationException` → 403; no DB writes/audit in controller.
- Models helpers §5. No new ADR/number.

## 8. FormRequests: rules + exact Persian messages; authorize()
No FormRequest class added (pool cap; optional omission `CompleteDeadlineRequest`); validation inline in `DeadlineController` with exact rules/messages, authorization in controller+service:
- `sync`: `pay_period_id` `['nullable','integer', Rule::exists('pay_periods','id')->where(fn($q)=>$q->where('company_id',$request->user()->company_id))]`; messages `pay_period_id.integer` «شناسهٔ دورهٔ کارکرد معتبر نیست.»; `pay_period_id.exists` «دورهٔ کارکرد انتخاب‌شده در این شرکت وجود ندارد.»; authorize `$user->can('deadlines.manage')` else 403 «فقط مالک شرکت می‌تواند مهلت‌های قانونی را مدیریت کند.».
- `complete`: `completion_note` `['nullable','string','max:255']`; messages `completion_note.string` «یادداشت تکمیل معتبر نیست.»; `completion_note.max` «یادداشت تکمیل حداکثر ۲۵۵ نویسه است.»; authorize `deadlines.manage` else 403 same message.
- `index`: no input; authorize `deadlines.view` else 403 «اجازهٔ مشاهدهٔ مهلت‌های قانونی را ندارید.».
- `markRead`: no input; `Notification` route-bound under company scope; service verifies recipient; mismatch/non-owner 403 «اجازهٔ دسترسی به این اعلان را ندارید.».
No request accepts company_id/user_id/status/penalty/due_date.

## 9. Routes: method, URI, name, middleware, throttle, controller@method
All in `routes/modules/deadlines.php` (inside existing `web,auth,active` module glob; CSRF default `web`; inline throttles; no named limiter):
| Method | URI | Name | Middleware / check | Controller@method |
|---|---|---|---|---|
| GET | `/deadlines` | `deadlines.index` | inherited; `deadlines.view` | `DeadlineController@index` |
| POST | `/deadlines/sync` | `deadlines.sync` | inherited + `throttle:10,1`; `deadlines.manage` owner-only | `DeadlineController@sync` |
| POST | `/deadlines/{deadline}/complete` | `deadlines.complete` | inherited + `throttle:20,1`; `deadlines.manage` owner-only | `DeadlineController@complete` |
| POST | `/notifications/{notification}/read` | `notifications.read` | inherited + `throttle:60,1`; recipient ownership | `DeadlineController@markRead` |
Route names use only reserved `deadlines.*`/`notifications.*`; `{deadline}`/`{notification}` company-scoped bindings → 404 other company; adds exactly 4 routes to snapshot.

## 10. Views and UI: files, components reused, exact Persian labels/buttons/messages, empty/error states
- `resources/views/deadlines/index.blade.php` (`@extends('layouts.app')`; `partials.errors`, `x-fa-num`, existing card/table/alert classes; no inline JS/CSS, no queries): title «مهلت‌های قانونی و اعلان‌ها — کابین حقوق و بیمه ۱۴۰۵»; h1 «مهلت‌های قانونی»; alert exact «قواعد جریمه تأییدنشده — مبلغی محاسبه نمی‌شود.» + note «مهلت‌ها فقط از بستهٔ قواعد تأییدشده و تاریخ‌های مؤثر ساخته می‌شوند و هیچ تاریخ یا مبلغ قانونی در کد ثابت نشده است.»; flash success «مهلت‌های قانونی همگام‌سازی شد.» / incomplete pack «بستهٔ قواعد تأییدشدهٔ معتبر برای محاسبهٔ مهلت‌ها موجود نیست؛ مهلتی ایجاد نشد.» / complete «مهلت قانونی تکمیل شد.» / read «اعلان خوانده شد.». Owner-only sync card title «همگام‌سازی مهلت‌های قانونی» with optional select label «دورهٔ کارکرد (اختیاری)» + button «همگام‌سازی مهلت‌ها»; non-owner sees no form. Occurrences table columns «نوع مهلت»، «دورهٔ کارکرد»، «تاریخ سررسید»، «وضعیت»، «یادداشت جریمه»، «عملیات»; status labels exact «در انتظار» (pending not overdue), «گذشته از سررسید» (pending and `isOverdue`), «تکمیل‌شده»; penalty cell always «مبلغی محاسبه نمی‌شود — قواعد تأییدنشده» (never numeric); owner + pending complete form POST `deadlines.complete` with `@csrf`, textarea label «یادداشت تکمیل (اختیاری)», button «تکمیل مهلت»; empty occurrences «مهلت قانونی ثبت‌شده‌ای وجود ندارد.»; sections: «مهلت‌های در انتظار» and «مهلت‌های تکمیل‌شده» (or one table ordered; labels retained). Notifications section h2 «اعلان‌های من»: each item shows `title_fa`, `body_fa`, Jalali time via `Jalali::dateTime`, unread marker «خوانده‌نشده», unread form POST `notifications.read` button «خواندن»; read items styled/marked «خوانده‌شده»; empty «اعلان خوانده‌نشده‌ای ندارید.»; only current user's notifications passed by service.
- `resources/views/dashboard/sections/90-deadlines.blade.php` (loaded by S00 dashboard glob; no layout): `@inject('deadlineService', \App\Services\Deadlines\DeadlineService::class)` then `$deadlineWidget = $deadlineService->dashboardWidget(auth()->user())`; if `!$deadlineWidget['can_view']` render empty string; else card title «مهلت‌های قانونی»; list ≤3 pending occurrences with `label_fa`, due date via `x-fa-num`, status labels above; link «مشاهدهٔ مهلت‌ها» to `deadlines.index`; if unread>0 badge text «اعلان خوانده‌نشده: <count>»; if `can_manage` link «همگام‌سازی مهلت‌ها» to `deadlines.index`; empty «مهلت قانونی در انتظاری وجود ندارد.»; no forms/queries besides service call.
- `resources/views/partials/nav/deadlines.blade.php`: guarded `@if ($shellUser?->can('deadlines.view'))`; link route('deadlines.index') label «مهلت‌های قانونی» with active state `request()->routeIs('deadlines.*','notifications.*')`; no other nav file edited.
States: loading/disabled submit existing; 403/404/419/429/500 existing error views; no color-only cues (text status labels). No CSS file added (existing classes only).

## 11. Audit labels (Persian) for app/Support/Audit/Map/<domain>.php
New `app/Support/Audit/Map/deadlines.php`:
- actions: `'deadline.generated' => 'ایجاد مهلت قانونی'`, `'deadline.completed' => 'تکمیل مهلت قانونی'`, `'deadline.notified' => 'اطلاع‌رسانی مهلت قانونی'`.
- entities: `'DeadlineOccurrence' => 'مهلت قانونی'`, `'Notification' => 'اعلان'`.
- fields: `deadline_id` «مهلت قانونی», `pay_period_id` «دورهٔ کارکرد», `kind` «نوع مهلت», `due_date` «تاریخ سررسید», `resolved_rule_pack_id` «بستهٔ قواعد», `completed_by` «تکمیل‌کننده», `type` «نوع اعلان», `recipient_count` «تعداد گیرندگان», `created_count` «اعلان‌های ایجادشده». No penalty amount/date hardcoded; no other map edited.

## 12. Tests: file names and the list of test method names (success, validation, 403, other-company, rule edge cases) + one wiring assertion ("proof it is connected")
`tests/Feature/DeadlinesNotificationsTest.php` (new; `RefreshDatabase`, `InteractsWithTenancy`; 14 methods): 1 `test_sync_requires_owner_deadlines_manage_and_rejects_accountant_hr_and_other_company` · 2 `test_sync_generates_due_dates_only_from_approved_rule_pack_offsets` · 3 `test_sync_skips_kinds_when_rule_pack_missing_or_offsets_incomplete` · 4 `test_sync_rejects_negative_or_non_int_offset_and_is_idempotent` · 5 `test_completed_occurrence_is_preserved_across_resync_and_penalty_amount_is_always_null` · 6 `test_penalty_amount_model_write_guard_and_no_penalty_number_in_ui` · 7 `test_overdue_and_due_soon_notices_use_rule_pack_warning_days_only` · 8 `test_notifications_persist_per_permission_scoped_recipient_and_dedupe` · 9 `test_notifications_recipients_exclude_inactive_and_other_company_users` · 10 `test_mail_is_sent_only_to_new_permission_scoped_recipients_without_pii` · 11 `test_mark_read_requires_notification_owner_and_updates_once` · 12 `test_complete_requires_pending_and_records_note_and_audit_tail` · 13 `test_hr_and_employee_get_403_and_other_company_deadline_is_404` · 14 `test_http_deadlines_sync_complete_notifications_read_nav_and_dashboard_section_are_wired` (**wiring assertion**: seeds synthetic approved rule pack (`deadline.insurance.offset_days`, `deadline.tax.offset_days`, `deadline.warning_days`), closed period, users; POST sync → GET deadlines → POST complete → GET dashboard + notifications read; asserts partials/nav markup, exact Persian labels, DB rows, `Mail::fake` recipients and audit tails `deadline.generated|notified|completed`; asserts `penalty_amount_rial` null and no penalty number).
Existing tests stay green (`ReadOnlyAccessTest`, `SecurityAuditHardeningTest`, etc.). No skipped/weakened/deleted tests; synthetic dates/values only.

## 13. Integration: Provides (signatures others may call) / Requires (from which slice, exact signatures)
Provides:
- `DeadlineService`/`NotificationService` signatures §7; tables/models `deadline_occurrences`/`notifications` (company-scoped); `deadlines.index|sync|complete` + `notifications.read` routes; `DeadlinePermissionsSeeder` permissions `deadlines.view`/`deadlines.manage`; dashboard section/nav partials; audit labels map; `penalty_amount_rial` null policy for S13 backup failure notifications? S13 owns its own `backup.*` actions; S12 NotificationService can be reused by S13? S13 pool has no NotificationService dependency listed but may consume `NotificationService::notifyPermission` for operator notification (requires passing actor nullable; signature supports). Note S13 `backup.failed` notifications use S12 `NotificationService::notifyPermission` with permission `exports.run` (S13 seeded) and type `backup.failed`; document in S13 Requires.
Requires:
- S00: `RolesAndPermissionsSeeder` glob-loads `Permissions/*PermissionsSeeder.php`; `layouts/app.blade.php` includes `partials/nav/*.blade.php` with `$shellUser`; `dashboard.blade.php` includes `dashboard/sections/*.blade.php` sorted; `routes/web.php` globs `routes/modules/*.php`; `AuditMap` globs `Map/*.php`.
- S01: `BelongsToCompany` fail-closed; `AuditLog::record(string $action,string $entityType,?int $entityId=null,?int $companyId=null,?array $before=null,?array $after=null,?string $reason=null): self`; `SecurityHeaders`; `web,auth,active` group/error views; shell `$shellUser`.
- S06: `RulePackResolver::forDate(?Company $company, CarbonInterface $date): RulePack` (approved/effective pack with values loaded; throws rule exceptions) and `RulePackResolver::value(RulePack $pack, string $key, ?Company $company = null)` or pack `values` collection with `key`,`value_type`,`value_int`,`value_decimal`,`value_text`,`unit`; `RulePack` `id`,`checksum`,`status`,`values`; S06-owned rule keys no conflicts with `deadline.*`.
- S05: `PayPeriod` `status='closed'`, `year_jalali`,`month_jalali`,`start_date`,`end_date`,`label()`; `Company` `timezone`,`name`.
- Existing: `User` `company_id`,`email`,`status='active'`, Spatie `HasRoles`/`permission()` scope, `Mail` facade, `DB::transaction`, `CarbonImmutable`, `ValidationException`, `AuthorizationException`, `x-fa-num`, `partials.errors`, `Jalali::dateTime`, Spatie `Permission::findOrCreate`/`Role::findByName(..., 'web')`/`givePermissionTo`; no new dependencies.

## 14. Files created/modified (exact paths, ≤12 excluding tests) — must match 06_OWNERSHIP_MAP
1 `database/migrations/2026_12_20_120100_create_deadline_and_notification_tables.php` · 2 `app/Models/DeadlineOccurrence.php` · 3 `app/Models/Notification.php` · 4 `app/Services/Deadlines/DeadlineService.php` · 5 `app/Services/Notifications/NotificationService.php` · 6 `app/Http/Controllers/Deadlines/DeadlineController.php` · 7 `routes/modules/deadlines.php` · 8 `resources/views/deadlines/index.blade.php` · 9 `resources/views/dashboard/sections/90-deadlines.blade.php` · 10 `resources/views/partials/nav/deadlines.blade.php` · 11 `database/seeders/Permissions/DeadlinePermissionsSeeder.php` · 12 `app/Support/Audit/Map/deadlines.php`.
All 12 in 07 §2 S12 pool. Not counted (tests): `tests/Feature/DeadlinesNotificationsTest.php`. Explicit pool omissions: `app/Http/Requests/Deadlines/CompleteDeadlineRequest.php` (inline validation §8), `resources/css/212-deadlines.css` (optional; existing classes used).

## 15. Must NOT do (table)
| Do not | Why |
|---|---|
| Hardcode legal due dates, grace periods, warning windows, penalty amounts/formulas or thresholds; calculate/display penalty numbers | Rule-pack-only hard rules; `G-DEADLINES` L-149; `penalty_amount_rial` null guard |
| Write/invent deadline occurrences when rule pack missing/unapproved/effective-dated mismatch | Fail-closed rule 1; skip kinds and report reason |
| Create notifications for other companies, inactive users or users lacking the permission; leak emails/PII in audit/body/logs | L-151 tenancy/permission-scope/PII rules |
| Allow non-owner/accountant/HR to sync/complete; let another user read/mark another's notification | 07 §4 matrix; recipient ownership check |
| Edit S01/S00 shared shell/dashboard/nav files or S06 rule resolver/models; alter old migrations | Slice ownership/cap |
| Use queue workers/new notification library/Node/Vite/dependency; inline JS/CSS or queries in Blade | Hard rules/slice constraints |
| Skip/weaken/delete tests or use real dates/PII in fixtures | Hard rules; synthetic packs/dates only |

## 16. Acceptance checklist (commands + expected results)
- `C:\tools\php84\php.exe artisan test tests/Feature/DeadlinesNotificationsTest.php` → 14 passed, 0 failed, 0 skipped.
- `C:\tools\php84\php.exe artisan test` → 0 failures, 0 skipped after S01–S11 built; existing ReadOnly/Security tests green.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on 10 touched PHP files + test → clean.
- `C:\tools\php84\php.exe scripts/refactor/route-snapshot.php storage/tmp/routes-s12.txt` → post-S11 snapshot plus exactly 4 routes (`deadlines.index|sync|complete`, `notifications.read`); `C:\tools\php84\php.exe scripts/refactor/route-verify.php` → `All route actions resolve.`.
- `C:\tools\php84\php.exe artisan assets:css --check` → passes (no CSS change); `artisan migrate:fresh --seed` → deadline/notification tables + indexes/FKs created; rollback drops cleanly.
- `rg -n "penalty_amount_rial" app resources/views/deadlines app/Services/Deadlines` → only null assignments/defaults/guard/display text; no numeric penalty; `rg -n "::query|::where|DB::" resources/views/deadlines resources/views/dashboard/sections/90-deadlines.blade.php resources/views/partials/nav/deadlines.blade.php` → no matches; `rg -n "202[0-9]-[0-9]{2}-[0-9]{2}|140[0-9]-" app/Services/Deadlines app/Services/Notifications app/Models/DeadlineOccurrence.php app/Models/Notification.php` → no legal dates.
- Manual: owner seeds approved synthetic rule pack with offsets/warning_days → sync creates occurrences due dates and notifications for owner+accountant only; accountant cannot sync/complete; overdue/due-soon labels appear; complete sets status/audit; notification read works only for recipient; penalty always empty text.
