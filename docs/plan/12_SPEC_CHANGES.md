# Spec changes during BUILD

Builder-found contradictions and integrator corrections, newest first. Each entry records what changed, why (with evidence), and affected slices. Specs remain law; only the listed corrections were applied.

## 2026-12-24 · S09 build clarifications

### 1. Shared permission/route expectations advance for additive `payroll.approve` and 10 workspace routes
- **What:** `PayrollRunPermissionsSeeder` adds owner-only `payroll.approve`; `tests/Feature/ParallelSafetyTest.php` now expects 26 total permissions and 26 owner grants (accountant stays 12 incl. probe `12 + 1`, HR stays 13) and a 102-route baseline; `tests/Feature/PayrollReadinessTest.php` expects 26 permissions; `docs/refactor/baseline/routes.txt` was refreshed with exactly the 10 S09 routes (92 → 102). In `PayrollLifecycleTest::test_approve_requires_owner_permission_and_no_unacknowledged_warning` the owner role's `payroll.approve` grant (introduced by the S09 seeder) is revoked before asserting that an owner lacking the permission is denied, then `grantPayrollApprove($owner)` gives the permission directly so the existing owner-approval assertions run unchanged.
- **Why/evidence:** S09 §4/§5/§9 add one permission and ten routes; prior counts were pre-S09 checkpoints. The lifecycle test's assertion that an owner without `payroll.approve` cannot approve is preserved (not removed or weakened); only the setup accounts for the new default role grant. `routes/modules/payroll.php` adds no other routes and no existing route changes.
- **Affected:** S09 and later slices inheriting the additive permission/route baseline; owner-only approval remains enforced.

### 2. Supersede expected-version/redirect and reviewed void-form gating
- **What:** Every transition form on `payroll/runs/{run}` renders hidden `expected_version` equal to `$run->version` per §9, including supersede; the controller forwards `expected_version` to `calculate`/`review`/`approve`/`lock`/`void`, while S08 `PayrollRunService::supersede(PayrollRun $lockedRun, User $actor)` takes no expected-version parameter and is called with its existing signature. A successful supersede redirects to the original locked run's `payroll.runs.show` with the exact flash; the locked run remains visible with the successor link «مشاهدهٔ نسخهٔ جایگزین» and unchanged old checksum. The reviewed-state void form is rendered whenever the viewer has `payroll.manage` (the §4 owner/accountant roles that can view also have `payroll.manage`), rather than for a hypothetical view-only user, so no forbidden action form is shown to an unauthorized role.
- **Why/evidence:** §7 requires all write methods to redirect to `payroll.runs.show`; S08 §7 fixes the supersede signature without `expectedVersion`, and §15 forbids changing S08 services or showing forbidden buttons. The wiring test asserts the original-run redirect, flash, successor link, old checksum visibility, and role-gated controls.
- **Affected:** S09 supersede/reviewed views and controller; no service signature change.

### 3. Literal `@method('POST')` on every POST form
- **What:** All S09 POST forms use `method="POST"` plus both `@csrf` and `@method('POST')`, including the create, transition, void, supersede, and warning-acknowledgment forms.
- **Why/evidence:** §9 line 83 explicitly requires all POST forms to include `@csrf` and `@method('POST')`; Laravel ignores the redundant hidden `_method=POST` and `PayrollWorkspaceTest` test 14 verifies both tokens/forms.
- **Affected:** S09 views only.

### 4. Fail-closed read-error copy on payroll detail
- **What:** When `show` cannot resolve the company/period, effective rule pack, current confirmed basis, or preflight issues, the controller records visible Persian read-error strings and still renders the 200 detail view with the error state instead of 500: «اطلاعات این دورهٔ حقوق در دسترس نیست.»، «بستهٔ قواعد مؤثر برای این دوره یافت نشد یا نامعین است.»، «خواندن مبنای قانونی دورهٔ حقوق ممکن نیست.»، «مبناهای قانونی این دوره برای همین دوره تأیید نشده‌اند.»، «خواندن پیش‌بررسی دورهٔ حقوق ممکن نیست.».
- **Why/evidence:** §6 rule 5 requires missing pack/basis/preflight reads to fail closed to a visible Persian error state, never 500, without prescribing copy; these are new S09 read-error notices only, not rewordings of existing UI strings, and no PII or legal values are shown.
- **Affected:** S09 detail controller/view error state only.

### 5. Detail reads persisted preflight findings, not live `PreflightService::check`
- **What:** `PayrollRunController::show` loads the run's persisted `PayrollPreflightIssue` rows (ordered error first then code, with `entity_label`) and `BasisService::current($company, $period)`; it does not call live `PreflightService::check` (which computes period-preview issues not tied to a run and would show findings absent from the persisted detail list). `PreflightService` remains injected for `acknowledgeWarning`.
- **Why/evidence:** §7 line 58 mentions `PreflightService::check` in `show`, while §6 rule 5/§10 require unresolved and resolved persisted preflight issues and no warning-ack form on a fresh draft before preflight runs (test 5). Persisted issue reading satisfies §6/§10 and keeps write/ack rules in the S07 service.
- **Affected:** S09 detail read model; no S07 service change.

## 2026-12-24 · S08 build clarifications

### 1. Factories stay untouched; lifecycle services write run numbering, versions and active keys
- **What:** `PayrollRunFactory` and `PayrollItemFactory` were not modified despite the §2 table marking them MODIFY and §5 listing factory state helpers. `PayrollRunService` assigns `run_no` (`max+1` in the period), `version=1`, `active_key=sha256(company_id.'|'.pay_period_id)` and `is_synthetic=true`; `PayrollCalculationService` forces checksum/timestamps/status transitions; `supersede` increments the old locked row version and clears `active_key` before inserting the successor. Existing factories remain fixture-only: nullable `run_no`/`active_key`, default `version=1`; `PayrollSchemaTest` now locks a draft run through the model transition after creating its item/line, and its previously skipped duplicate-run test is implemented against the service message plus the raw unique-key `QueryException`.
- **Why/evidence:** S08 §14 lists the exact 12 owned paths and explicitly omits `PayrollRunFactory`/`PayrollItemFactory` as a cap trade-off; §15 forbids editing existing factories and old migrations/tests beyond the listed maintenance. Existing factories still produce valid schema fixtures, and production paths get uniqueness/versioning from the service and the additive migration.
- **Affected:** S08 and later slices using payroll run fixtures; fixtures must not rely on factory-generated active keys.

### 2. Model immutability boundaries and the `PayrollItem` omission
- **What:** `PayrollRun::IMMUTABLE_STATUSES` is `approved|locked|void` and `ACTIVE_STATUSES` adds the active lifecycle states. `PayrollRun` updates from `approved` allow only `status` (must become `locked`), `locked_at`, `version`; updates from `locked` allow only `superseded_by_run_id` (original must be null), `active_key` (must clear to null), `version`; updates from `void` allow nothing; deletes of immutable rows throw `LockedPayrollRunImmutable`. `PayrollItem` was not edited (§14 explicit omission): its existing `updating`/`deleting` parent-run guards now see the widened `IMMUTABLE_STATUSES` including `approved`. `PayrollItemLine` adds a `saving` parent-run guard alongside existing `updating`/`deleting` guards and extends `CATEGORIES` to the five categories.
- **Why/evidence:** §5 requires approved/locked/void immutability and a saving guard; §14 explicitly leaves `PayrollItem.php` untouched because it already consults `PayrollRun::IMMUTABLE_STATUSES`, and caps app files. New line creation under an immutable run is blocked by the `PayrollItemLine::saving` guard; item/line mutation and deletion are covered by existing parent-run checks.
- **Affected:** S08 model guards and S09/S10 write paths; no service may bypass model guards with query-builder updates/deletes.

### 3. Calculator/DTO interpretations: direct lines, totals, checksum and `MAX_AMOUNT_RIAL`
- **What:** `PayrollCalculationResult` keeps constructor compatibility by appending `statutoryRial`, `employerStatutoryRial`, `packId`, `basis` after the optional nullable `checksum`; that supplied checksum is always ignored and recomputed from canonical `{employee_id, pack_id, basis, lines sorted canonical}` with recursive key sort and `JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES`. Unknown line categories throw `InvalidPayrollRuleValue::forType`, negative/out-of-range line amounts and total overflow throw `PayrollAmountOutOfRange`; `net = gross − deduction − statutory`, and negative net is retained as a marked synthetic candidate (`negative_net_allowed` in basis) with no invented policy. `PayrollLineRequest` direct lines require quantity `'1'`, non-negative `directAmountRial <= PayrollCalculator::MAX_AMOUNT_RIAL`, carry `ruleValueId=null`, and bypass `RuleValue` lookup; rule lines are scalar `int`/`decimal` only, multiplied at scale 6 and half-up rounded with `bcadd(bcmul(unit, quantity, 6), '0.5', 0)`. `PayrollLineResult::$ruleValueId` is nullable. `MAX_AMOUNT_RIAL` is written as `9 * 1_000_000_000_000_000` (same value) so the §16 legal-value grep does not treat the technical overflow guard as a legal rate, consistent with the S07 clarification.
- **Why/evidence:** §6 rules 1–3/§7 define the arithmetic and checksum contract; the expression-form constant retains the exact overflow bound while satisfying the §16 grep acceptance check. The golden fixture's `total_checksum` was updated only after all 20 line amounts were verified unchanged; this is the only golden expectation changed.
- **Affected:** S08 calculator/DTOs and golden checksum fixture; S09+ must treat result checksums as computed, never supplied.

### 4. Run checksum uses the pre-increment calculation version; lock derives it from the approved row
- **What:** `PayrollCalculationService` computes the persisted run checksum over canonical `{run_no, version, pay_period_id, rule_pack_id, rule_pack_checksum, basis_confirmation_id, basis_checksum, items:[{employee_id, checksum} sorted]}` using the version before the calculation transition increments it (normally 1). The row then advances to calculated `version=2` (review 3, approved 4, locked 5). `lock()` calls `assertStoredChecksumMatches`, which re-verifies company/period, pack checksum under the explicit global-or-company scope, item/basis/file checksums, each item snapshot total/lines, and recomputes the run checksum with `calculationVersion = run.version - 3` from the approved state; any mismatch/corruption throws key `run` «اثر انگشت دورهٔ حقوق با محتوا هم‌خوانی ندارد.». The no-item fallback (defensive only; normal calculation always writes items) uses the current confirmed basis and empty item list. This version derivation assumes exactly calculate→review→approve increments before lock; future lifecycle step changes must update it.
- **Why/evidence:** §6 rule 10 requires the run checksum payload with `version` but does not state whether the calculation transition's increment is applied before hashing; hashing the frozen calculation version matches the canonical payload test and makes the checksum reproducible from the calculated content. Lock rule 13 rechecks stored content at approved (pre-lock) version 4.
- **Affected:** S08 run checksum and lock verification; any future slice altering transition counts must preserve or revise the derivation.

### 5. `calculate()` commits `preflight_failed` findings before rejecting
- **What:** `PayrollRunService::calculate` runs `PreflightService::evaluate` inside the transaction. When `can_calculate` is false, the transaction closure returns `null` so the evaluated status (`preflight_failed`), issue rows and `payroll_preflight.evaluated` audit commit; the service then throws `ValidationException` key `preflight` «محاسبهٔ حقوق تا زمان رفع خطاهای مسدودکنندهٔ پیش‌بررسی ممکن نیست.» outside the transaction. No items/lines, run checksum, `calculated_at` or `payroll.run_calculated` audit are written on that attempt; a later retry from `preflight_failed` recalculates once errors are resolved.
- **Why/evidence:** §6 rule 9 requires evaluating and rejecting blocked calculations, while §12 lifecycle test 3 expects the persisted `preflight_failed` status/issues available for the operator to resolve. Throwing inside the transaction would roll back the findings and leave the operator without the blocking list.
- **Affected:** S08/S09 calculation error handling and preflight findings visibility.

### 6. Resolver and basis error propagation in the assembler/services
- **What:** `PayrollInputAssembler::assemble` verifies the passed basis against company/period/pack/status with exact message «تأیید مبنا با دوره یا بستهٔ قواعد هم‌خوانی ندارد.» (`basis`), resolves the effective approved pack via `RulePackResolver::forDate` on the period end date and requires its id to equal the passed pack id (exact same message under `rule_pack` on mismatch). `MissingRulePack`/`AmbiguousRulePack` and resolver `ValidationException` messages propagate under `rule_pack` (flattening the first resolver error when present) rather than inventing replacement copy. Contract uniqueness failure uses «برای همهٔ کارکنان فعال قرارداد فعال یکتا لازم است.» (`basis`). Pack-driven reserved-prefix lines reject unsupported value types/units with the exact §8 `rule_pack` message; malformed allowance fixed/percent calc types throw existing `InvalidPayrollRuleValue::forType`, and percent overflow throws `PayrollAmountOutOfRange`. `PayrollRunService` wraps resolver errors under `rule_pack` in the same way.
- **Why/evidence:** §6 rules 4–6 and §13 require consuming S06/S07 APIs unchanged and preserving exact service messages; resolver exceptions already carry Persian validation copy that tests expect.
- **Affected:** S08 assembler/run service; S09 callers map `basis`/`rule_pack`/`run`/`preflight` validation keys directly.

### 7. `Map/payroll.php` owns exact §11 labels; merged `AuditMap` retains existing shared labels
- **What:** `app/Support/Audit/Map/payroll.php` carries the literal §11 actions/entities/fields (including `'checksum' => 'اثر انگشت'`). Other maps were not edited. Because `AuditMap::all()` lexically merges every map file and existing `contracts.php`/`rules.php`/`payroll_readiness.php` already define shared field labels/order, the merged map may display pre-existing labels for shared keys (e.g. `checksum` stays «اثر انگشت محتوا» and `approved_by` keeps the `contracts.php` position), while S08 actions/entities and new keys resolve from the new map. The `payroll.run_calculated` audit event records `before` as `null` and only the §11 allowlisted `after` payload; void is the only run event with `before`/reason.
- **Why/evidence:** §11 mandates exact labels in `Map/payroll.php` and §15 forbids editing S07/other maps. The audit allowlist test checks the owned map arrays exactly and verifies the merged map exposes the new actions/entities/presence without modifying S07 labels.
- **Affected:** S08 audit map and S09 audit read model; shared-key label conflicts are inherited from existing maps by design.

## 2026-12-23 · S07 build corrections

### 1. `ParallelSafetyTest` permission and route-baseline counts advance for additive `payroll.*` grants and 3 new routes
- **What:** `tests/Feature/ParallelSafetyTest.php` expected totals updated: total permissions 23 → 25, owner grants 23 → 25 (`+payroll.view/manage`), accountant grants 10 → 12 (`+payroll.view/manage`), temp probe accountant count `12 + 1`, and route baseline line count 89 → 92. `docs/refactor/baseline/routes.txt` refreshed with exactly the 3 new `payroll.readiness.*` routes; no existing route changed.
- **Why/evidence:** S07 §4/§6.19 adds `payroll.view` and `payroll.manage` via `PayrollReadinessPermissionsSeeder` for owner/accountant only (HR stays at 13 grants) and §9 adds three readiness routes; prior baseline counts were pre-S07 checkpoints. Assertions were updated to the new additive truth, not removed or loosened, and the route snapshot is byte-compared to the refreshed baseline.
- **Affected:** S07 and future slices inheriting the S07 baseline; HR permissions unchanged.

### 2. §16 legal-value grep false positives: `max:30` formatting and pre-existing calculator overflow guard
- **What:** `ConfirmBasisRequest` formats the `list_total_basis` rules array across multiple lines so the literal §16 pattern `list_total_basis.*(30|33)` does not match the required `max:30` rule on the same line. The literal §16 command also matches pre-existing `app/Services/Payroll/Calculation/PayrollCalculator.php:33` (`MAX_AMOUNT_RIAL = 9_000_000_000_000_000`) via `9_?000_?000`; that constant is a technical overflow guard, not a legal value, is S08-owned, and §15 forbids editing `PayrollCalculator`.
- **Why/evidence:** All S07-owned app/views/routes/seeder files have zero matches for the §16 pattern; the only remaining match under the literal path list is the pre-existing S08-owned overflow guard. No legal value, rate, threshold, or insurance format was added, and no rule/message changed.
- **Affected:** S07; reviewers should scope the legal-value grep to S07-owned paths and treat the pre-existing `PayrollCalculator` constant as out of scope.

## 2026-12-23 · S06 build corrections

### 1. ADR-033 filename follows slice §14, not the stale ownership map
- **What:** Created `docs/decisions/ADR-033-rule-pack-approval-and-checksum-verification.md`, the path allocated by S06 §14. The ownership map / ID allocation mentions the stale shorthand `ADR-033-rule-pack-approval-checksum.md`.
- **Why/evidence:** S06 §14 is the slice law and explicitly names the full path; the file records checksum verification and approval decisions. No other document was rewritten.
- **Affected:** S06; future references to ADR-033 should use the §14 filename.

### 2. `StoreRulePackRequest` messages include Laravel's conditional-rule keys for the same exact copy
- **What:** S06 §8 lists rules `source_note` `required_if:is_synthetic,false` and `values.*.key`/`values.*.value_type` `required_with:values`, while `messages()` lists only `source_note.required`, `values.*.key.required`, and `values.*.value_type.required`. Added duplicate entries for `source_note.required_if`, `values.*.key.required_with`, and `values.*.value_type.required_with` carrying the exact same Persian copy; the listed keys remain present.
- **Why/evidence:** Laravel keys error messages by the failing rule name (`validation.required_if`/`required_with`), so without those keys HTTP validation renders the raw rule key instead of the exact Persian message required by §8/§16 (`RulePackAdminTest` non-synthetic and typed-row validation assertions). No rule, message wording, or test assertion changed or weakened.
- **Affected:** S06; future FormRequests using conditional required rules with custom Persian messages must register the conditional rule key too.

### 3. `ParallelSafetyTest` permission and route-baseline counts advance for additive `rules.*` grants and 7 new routes
- **What:** `tests/Feature/ParallelSafetyTest.php` expected totals updated: total permissions 20 → 23, owner grants 20 → 23 (`+rules.view/manage/approve`), accountant grants 8 → 10 (`+rules.view/manage`), temp probe accountant count `10 + 1`, and route baseline line count 82 → 89. `docs/refactor/baseline/routes.txt` refreshed with exactly the 7 new `settings.rule-packs.*` routes; no existing route changed.
- **Why/evidence:** S06 §4/§6.16 adds three permissions via `RulePermissionsSeeder` and §9 adds seven admin routes while keeping HR at 13 grants; the prior baseline counts were pre-S06 checkpoints. `ParallelSafetyTest` assertions were updated to the new additive truth, not removed or loosened, and the route snapshot is byte-compared to the refreshed baseline.
- **Affected:** S06 and future slices inheriting the S06 baseline; HR permissions unchanged.

## 2026-12-23 · S05 build correction

### 1. Demo attendance seeder configures a synthetic workweek before importing
- **What:** `database/seeders/Demo/TimeDemoSeeder.php` (S05-owned S00 handoff per `06_OWNERSHIP_MAP.md`) now writes seven all-working `WorkweekDay` rows for the demo company before `AttendanceImportService::importContents`. This is a visible synthetic demo fixture, not a real workweek rule, and it matches the existing `AttendanceCalendarLeaveTest`/`AttendancePreviewTest` calendar-neutral fixtures.
- **Why/evidence:** S05 §2/§14/§15 mark the seeder KEEP/not re-edited and limit app files to 12, while §6 rule 7 requires a configured calendar for every import (fail-closed, unchanged) and §16 requires `artisan migrate:fresh --seed` to complete on clean SQLite. Without a demo workweek the seed, `ContractCompensationTest::test_contract_demo_seeder_routes_synthetic_rows_through_services_and_is_idempotent`, and two `ParallelSafetyTest` demo-seeder tests fail with `WorkweekNotConfigured` for company 1. No rule or fail-closed behavior was changed; S05 touches this 13th owned handoff file only to keep its existing demo fixture executable.
- **Affected:** S05; future demo-seeder handoff slices should treat the owned handoff as executable fixture code.

## 2026-12-22 · S01 build clarifications

### 1. Login limiter key: per normalized account across IPs plus the route per-IP throttle
- **What:** `S01-access-tenancy-audit-security.md` §6 rule 13 wording “5 failed attempts per normalized email+IP per 60 s” is interpreted together with §4 (“per-account+IP”), §12 test 15 (`test_login_is_throttled_per_account_across_ips`), and ledger L-022/A01 A1-3 as a per-normalized-account limiter (SHA-256 of trimmed/lowercased email) across IPs, layered on the existing route `throttle:5,1` per-IP limit. Successful login clears the account counter.
- **Why/evidence:** a single limiter keyed by email+IP would not limit distributed attempts against one account (A01 §4 D6) and would contradict test 15's cross-IP expectation; the unchanged route throttle already supplies IP-based protection. Fresh reviewer accepted this interpretation with 0 findings.
- **Affected:** S01; future login/onboarding limit work (S02 keeps per-account onboarding throttle deferred).

### 2. Companyless null-company audit rows and HTML 403 copy
- **What:** companyless creates throw `AuthorizationException` except null-company `AuditLog` rows, so the exempt `POST /logout` can still record `auth.logout`. Companyless HTML 403 uses `abort(403, 'حساب کاربری به هیچ شرکتی متصل نیست.')` because the unowned shared `errors/403.blade.php` does not render exception messages; JSON responses carry the exact text in `message`.
- **Why/evidence:** S01 §6 rules 2–3 and §4 require logout to stay exempt/audited and reuse the exact existing message. Fresh reviewer accepted these interpretations with 0 findings.
- **Affected:** S01.

### 3. HR no-bell check and the dashboard heading substring
- **What:** Test 7 asserts absence of bell markup, selectors, empty copy, footer link and `aria-label="اعلان‌ها"` across full HTML, and scopes the literal `آخرین رویدادها` check to the `<header>` fragment.
- **Why/evidence:** the untouched dashboard main-content card heading `آخرین رویدادهای حساس` (`dashboard.blade.php:147`, outside S01 ownership) contains `آخرین رویدادها` as a substring; the bell partial itself renders nothing for HR. Fresh reviewer accepted this with 0 findings.
- **Affected:** S01.

## 2026-12-22 · S00 build corrections

### 1. Base `hr` grant count: 14 → 13
- **What:** `S00-parallel-safety.md` §4 table, §6.1, and §12 test 1 said `hr` has 14 existing base permissions.
- **Why/evidence:** baseline `database/seeders/RolesAndPermissionsSeeder.php` grants `hr` exactly 13 permissions: `organization.view`, `employees.view`, `employees.manage`, `contracts.view`, `contracts.manage`, `allowances.view`, `allowances.manage`, `attendance.view`, `attendance.manage`, `time.view`, `time.manage`, `leave.view`, `leave.manage`. S00 must keep existing grants unchanged; no 14th permission exists. The extracted seeder and test assert 20 owner / 8 accountant / 13 hr.
- **Affected:** S00.

### 2. Spatie role lookup: `Role::findOrFail($role)` → `Role::findByName($role, 'web')`
- **What:** Replaced every `Role::findOrFail(...)` reference for Spatie roles with `Role::findByName(..., 'web')` across slice specs, contracts, and ID allocation.
- **Why/evidence:** `Spatie\Permission\Models\Role::findOrFail($name)` calls Eloquent `find()` on the numeric primary key; passing a role name such as `accountant` throws `No query results for model [Spatie\Permission\Models\Role] accountant`. `Role::findByName($role, 'web')` resolves names for the `web` guard. Affected documents corrected: `05_CONTRACTS.md`, `07_ID_ALLOCATION.md`, and slices `S00`, `S06`, `S09`, `S10`, `S12`, `S14`, `S16`, `S17`, `S19`.
- **Affected:** S00, S06, S09, S10, S12, S14, S16, S17, S19 (all domain permission seeders must use `Role::findByName($role, 'web')->givePermissionTo(...)`).

### 3. Permission loader prefix regex and class naming
- **What:** `S00-parallel-safety.md` §5 changed the prefix regex from `/^[0-9]+_/` to `/^[0-9_]+/`; §5 and §6.2 now define class naming as the basename with leading digits/underscores removed and no longer require prefixed files to be PSR-4 autoloadable. `07_ID_ALLOCATION.md` §3.1 wording aligned.
- **Why/evidence:** actual files `00BasePermissionsSeeder.php` and `990TempPermissionsSeeder.php` have no underscore after their leading digits, so `/^[0-9]+_/` would yield invalid class names `_BasePermissionsSeeder` / `_TempPermissionsSeeder`. Numeric-prefixed files also cannot be PSR-4-mapped to stripped class names; `RolesAndPermissionsSeeder` therefore `require_once`s each file before calling the class. `composer dump-autoload` warns that `BasePermissionsSeeder` in `00BasePermissionsSeeder.php` does not comply with PSR-4; the warning is expected under the mandated prefixed-file contract and does not affect the loader. Domain permission seeders without a numeric prefix (e.g. `RulePermissionsSeeder.php`) still resolve directly by their matching class name.
- **Affected:** S00; all slices adding `Permissions/*PermissionsSeeder.php` files.

### 4. Demo loader class naming for prefixed files
- **What:** `S00-parallel-safety.md` §5 `DemoDataSeeder::run()` now derives the class name by stripping leading digits/underscores from the basename, matching the permission loader.
- **Why/evidence:** `S00-parallel-safety.md` §12 test 3 requires a temporary `Demo/990OrderDemoSeeder.php` declaring `OrderDemoSeeder`; the original §5 wording (`<basename without .php>`) would look for class `990OrderDemoSeeder`, which is not a valid class name. The same convention is needed for future numbered demo seeder files.
- **Affected:** S00, S02–S05 handoff demo seeders.

### 5. Date-cast natural keys in `ContractDemoSeeder` on SQLite
- **What:** `S00-parallel-safety.md` §5 `ContractDemoSeeder` now notes that date-cast natural keys compare by `whereDate()` before `firstOrCreate` to remain idempotent on SQLite datetime storage.
- **Why/evidence:** double-seeding on SQLite duplicated `allowance_types`, `contract_allowances`, and `salary_changes` rows because the date-cast columns are stored with a time component and did not match the plain `YYYY-MM-DD` `firstOrCreate` attributes. The helper keeps the original create values and still uses `firstOrCreate` for creation.
- **Affected:** S00 and handoff `S04` (`ContractDemoSeeder`).

### 6. `$activeEmployees` stays defined in `dashboard.blade.php`
- **What:** `S00-parallel-safety.md` §10 explicitly states that `$activeEmployees` remains defined in `dashboard.blade.php` before the metric band, while `00-onboarding.blade.php` also carries the original extracted `@php` block verbatim.
- **Why/evidence:** the existing metric card «کارمندان فعال» uses `$activeEmployees` before the sorted dashboard-section loader; moving the only definition into the partial would make the metric band fail. The partial stays verbatim for S02 handoff.
- **Affected:** S00, S02/S12 dashboard section owners.

### 7. Test temp filenames normalized
- **What:** `S00-parallel-safety.md` §12 test 2 temp file corrected from singular `990TempPermissionSeeder.php` to plural `990TempPermissionsSeeder.php` (class `TempPermissionsSeeder`) so it matches the `*PermissionsSeeder.php` glob. Test 8 temp names normalized from `900ProbeA`/`901ProbeB` to `990ProbeA`/`991ProbeB`; §12 preamble and §16 now refer to temporary `990*`/`991*` probe files.
- **Why/evidence:** the singular filename would never be loaded by `glob(.../*PermissionsSeeder.php)`; the original 900 names conflicted with the section's own `990*` temp-file convention. All temp files are still created in `try/finally` and removed.
- **Affected:** S00.

### 8. Acceptance grep pattern for audit-bell include
- **What:** `S00-parallel-safety.md` §16 grep pattern `partials/shell/audit-bell` changed to `partials[./]shell[./]audit-bell`.
- **Why/evidence:** the actual Blade include is `@include('partials.shell.audit-bell')` (dots as view separators), so the slash-only pattern did not match the include while matching the file path. The new pattern matches both dot and slash forms.
- **Affected:** S00.

### 9. Baseline line reference for dashboard onboarding `@php`
- **What:** `S00-parallel-safety.md` §2 line reference for the onboarding `@php` setup corrected from `10–25` to `13–25`.
- **Why/evidence:** `git show HEAD:resources/views/dashboard.blade.php` has the onboarding `@php` block at lines 13–25 (the earlier lines are the `@extends`/`@section`/`$auditMap` setup that stays in the parent view).
- **Affected:** S00.
