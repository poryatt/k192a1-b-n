# S03 builder report — Employee file, dependents & documents hardening

Date: 2026-12-22 · branch: `feature-build` · base commit: `a889210` (S02 merged; S01 at `4543171`, S00 at `52242c1`)

Built directly by the integrator fallback (continuing the S01/S02 fallback pattern while builder sub-agents were unavailable on the free provider tier).

## Files created/modified (all within S03 §14 ownership + allowed test edits/reports/integrator baseline)

Created application files:
1. `database/migrations/2026_12_20_030100_harden_dependents_and_documents.php` — `up()` rehashes every dependent `national_id_encrypted` with `Dependent::hashNationalId()`, fails closed on duplicate `(company_id,national_id_hash)`, replaces the dependent hash index with a unique; pre-checks duplicate `(company_id,bank_account_hash)` / `(company_id,sheba_hash)`, replaces both employee indexes with uniques; re-encrypts legacy plaintext document bytes on `local` disk (skips already-encrypted, missing files skipped). `down()` drops the three new uniques, restores the old non-unique indexes, decrypts document bytes when decryptable, and rehashes dependents back to `Employee::hashNationalId()`. No columns/FKs/legal values added; old migrations untouched.

Modified application files:
2. `app/Models/Dependent.php` — adds `MAX_PER_EMPLOYEE = 10`, `hashNationalId()` with HMAC domain `dependent-national-id:`, and uses it in `setNationalId()`; hidden/accessor behaviour unchanged.
3. `app/Services/People/EmployeeService.php` — create validates status/termination consistency + bank/sheba duplicates; update locks the employee row in a transaction, enforces the transition matrix (terminated cannot reopen), termination-date required-only-for-terminated / not-before-hire rules, and bank/sheba duplicates excluding self; emits allowlisted `employee.updated` and status-only `employee.status_changed` inside the same transaction; adds `isActiveOn(Employee, CarbonInterface)`. Exact §6/§7 Persian messages.
4. `app/Services/People/DependentService.php` — transaction-scoped company duplicate check (excluding self on update, key `national_id`) and 10-per-employee cap (key `dependents`); update locks the row; existing audit allowlists retained.
5. `app/Services/People/DocumentService.php` — stores `Crypt::encryptString($bytes)` on `local` disk; adds `download(Document): BinaryFileResponse` with prefix `employee-documents/{company_id}/` + `..` guard, existence check, decrypt-or-404, audit `document.downloaded` with allowlist `employee_id,type,title,original_name,mime_type,size_bytes,file_hash`, original MIME + `nosniff`, temp file deleted after send / on failure.
6. `app/Http/Controllers/People/EmployeeController.php` — `index()` reads `employees.search` criteria from session, supports `?f=1`/`?page` persistence, clears otherwise, ignores GET `q`, passes `hasFilters`/`status` (no term echo); pagination query state is canonicalized to the filter flag only before `withQueryString()`, so arbitrary query params (e.g. a raw national ID passed as `?q=`) never leak into list/pagination HTML; new `search()` validates `q` (nullable string ≤150) and `status`, converts a 10-digit compact term to `national_id_hash`, stores session criteria, supports `clear=1`, redirects to `employees.index` with only `?f=1`; authorizes `viewAny`.
7. `app/Http/Controllers/People/DocumentController.php` — `store()` additionally authorizes `DocumentPolicy::create`; `download()` delegates to `DocumentService::download()` after pairing guard + `view` policy, return type simplified to `BinaryFileResponse`.
8. `routes/modules/people.php` — adds `POST /employees/search` (`employees.search`, `throttle:10,1`); adds `throttle:10,1` to `employees.store` and `employees.update`; existing dependent/document throttles unchanged; no named limiter.
9. `app/Support/Audit/Map/people.php` — adds only `'document.downloaded' => 'دریافت مدرک کارمند'`.
10. `database/factories/EmployeeFactory.php` — unique insurance numbers; adds `withBankDetails()`, `withDependents(int $count = 1)`, `withDocument()`, `terminated()` states with valid encrypted/hashed PII and encrypted document under `employee-documents/{company_id}/`.
11. `resources/views/employees/index.blade.php` — search form is `POST` to `employees.search` with `@csrf`, input has no value echo + `autocomplete="off"`, clear is a submit button, `$hasFilters` drives clear/empty state; labels/options/copy unchanged.
12. `resources/views/employees/partials/dependents.blade.php` — removes `old('national_id')` echo, adds `@error('dependents')` slot near add form, wraps each dependent row in `@can('view', $dependent)`; all labels/buttons/confirm copy unchanged.

Allowed test files:
13. `tests/Feature/EmployeeFileHardeningTest.php` (new) — all 25 §12 test methods with exact names (no skips).
14. `tests/Feature/DocumentTest.php` — stored bytes asserted as ciphertext and decrypted back to original bytes.
15. `tests/Feature/DependentTest.php` — expects `Dependent::hashNationalId('0012345679')`.
16. `tests/Feature/EmployeeBankTest.php` — uses second valid bare Sheba `220000000000000000000001` for the normalization test.
17. `tests/Feature/ParallelSafetyTest.php` — route baseline line count assertion 81→82 (integrator-level maintenance required because S03 adds the declared `employees.search` route; not weakening/skipping).

Integrator/shared file:
18. `docs/refactor/baseline/routes.txt` — refreshed to 82 routes: adds `POST employees/search | employees.search | web,auth,active,throttle:10,1` and the §9-declared `throttle:10,1` middleware on `POST employees` and `PUT employees/{employee}`; nothing else changed.

No FormRequests, `Employee.php`, `Document.php`, policies, `DependentController.php`, `show/form/documents.blade.php`, `EmployeeDemoSeeder.php`, `PurgeExpiredDocuments.php`, old migrations, CSS, configs, seeders, or dependencies were edited. No CSS file created.

## Tests written

`tests/Feature/EmployeeFileHardeningTest.php` (`RefreshDatabase`, `InteractsWithTenancy`, Storage fakes), exact §12 names:
1. `test_employee_search_uses_post_and_keeps_national_id_out_of_urls_html_and_session_criteria`
2. `test_employee_search_finds_by_national_id_using_hashed_criteria`
3. `test_employee_search_is_throttled_and_requires_view_permission`
4. `test_employee_store_and_update_routes_are_throttled`
5. `test_duplicate_bank_account_and_sheba_are_rejected_per_company_with_persian_messages`
6. `test_bank_and_sheba_duplicates_are_allowed_in_other_company_and_update_ignores_self`
7. `test_employee_status_transition_matrix_and_terminated_cannot_reopen`
8. `test_termination_date_required_only_for_terminated_and_not_before_hire_date`
9. `test_employee_status_change_audit_remains_status_only_and_allowlisted`
10. `test_employee_is_active_on_respects_status_hire_and_termination_dates`
11. `test_dependent_national_id_hash_is_domain_separated_and_unique_per_company`
12. `test_dependent_duplicate_national_id_excludes_self_and_allows_other_company`
13. `test_dependent_cap_allows_ten_and_rejects_eleventh_with_dependents_error`
14. `test_dependent_form_never_re_renders_national_id_and_renders_cap_error`
15. `test_document_upload_stores_ciphertext_and_download_decrypts_with_headers_and_audit`
16. `test_document_download_audit_payload_is_allowlisted_without_path_content_or_uploader`
17. `test_document_download_rejects_tampered_prefix_traversal_missing_and_corrupt_ciphertext`
18. `test_document_upload_authorizes_via_document_policy`
19. `test_dependent_policy_view_is_wired_in_employee_show`
20. `test_cross_tenant_employee_update_dependent_document_are_not_found`
21. `test_document_policy_delete_remains_false_and_no_delete_route_exists`
22. `test_employee_factory_unique_insurance_and_pii_safe_states`
23. `test_s00_employee_demo_seeder_is_executable_with_pii_safe_rows`
24. `test_pii_is_absent_from_logs_and_audit_payloads_across_people_flows`
25. `test_migration_backfills_dependent_hash_and_document_encryption_and_unique_indexes`

## Verification output

- `C:\tools\php84\php.exe artisan test tests/Feature/EmployeeFileHardeningTest.php`: passed, 25 tests, 25 passed, 0 skipped, 568 assertions, 19,419 ms.
- `C:\tools\php84\php.exe artisan test tests/Feature/DocumentTest.php tests/Feature/DependentTest.php tests/Feature/EmployeeBankTest.php tests/Feature/EmployeeTest.php tests/Feature/EmployeeValidationTest.php`: passed, 43 tests, 43 passed, 246 assertions, 0 failures/skips.
- Full suite `C:\tools\php84\php.exe artisan test`: passed, 351 tests, 350 passed, 1 skipped (only pre-existing `PayrollSchemaTest` S08 skip), 0 failures, 3301 assertions; synthetic golden total checksum `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee` unchanged.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on all 10 touched/new application PHP files, `routes/modules/people.php`, and all 5 touched/new test files: passed (`{"tool":"pint","result":"passed"}`).
- `C:\tools\php84\php.exe artisan assets:css --check`: `public/css/app.css is up to date.`
- Route snapshot: `Wrote 82 routes`; diff against pre-S03 baseline adds only `POST employees/search` plus the §9-declared `throttle:10,1` middleware on `POST employees` and `PUT employees/{employee}`; baseline refreshed to 82 routes; `C:\tools\php84\php.exe scripts\refactor\route-verify.php` → `All route actions resolve.`
- Grep proofs: `document.downloaded` in `app/Support/Audit/Map/people.php` → 1 match; `method="GET"` in `resources/views/employees/index.blade.php` → 0; `old('national_id')` in `resources/views/employees/partials/dependents.blade.php` → 0; `\bLog::|\blogger\(` in `app/Services/People app/Http/Controllers/People` → 0; `hashNationalId` in `Dependent.php`/migration shows domain-separated `dependent-national-id:` hash and backfill; `throttle:10,1` in `routes/modules/people.php` → 7 entries (search/store/update + 4 existing dependent/document routes).
- Manual behaviour covered by tests: POST search redirects to `?f=1` with session hash-only criteria and no raw NID in URL/HTML/session (excluding `_previous` request URL); dependent duplicate/cap Persian errors with no NID echo; terminated reopen refusal with exact message and status-only audit; ciphertext on disk, original bytes + headers and `document.downloaded` on download; corrupt/foreign path 404; S00 demo seeder runs PII-safely; no raw PII in logs/audit.

## Deviations / spec interpretations

- None requiring a spec change.
- **Review finding F1 (resolved)**: the first review caught `withQueryString()` reflecting arbitrary query params into pagination links on a paginated list (`GET /employees?q=<NID>` with >15 employees). Fixed in `EmployeeController@index()` by replacing the request query with the canonical filter flag (`f=1`) before `withQueryString()`, after `paginate()` resolves the current page; test #1 now seeds 18 employees and asserts both unfiltered/filtered pagination links contain no raw NID/`q=` and only `f`/`page`.
- **Route baseline + count**: S03 §9 adds one named route (`employees.search`) and adds throttle middleware to `employees.store`/`employees.update`. `ParallelSafetyTest` requires the committed route snapshot to match runtime and asserted 81 lines; therefore the integrator refreshed `docs/refactor/baseline/routes.txt` to 82 and bumped the count assertion to 82. This is not a test weakening; the snapshot diff equals the §9 contract.
- **Throttle bucket semantics**: Laravel's `ThrottleRequests` user-based signature shares a 10/min bucket per authenticated user across `throttle:10,1` routes; tests use fresh users per route/throttle scenario. Global `SecurityHeaders` 60 writes/min/user remains active.
- **Session flash in tests**: Laravel 13 ages flash data at the end of each response; test #14 asserts the duplicate/cap errors and old input at the POST redirect response and follows with a GET for the re-rendered validation messages, while checking no NID echo. No tests skipped or weakened; only pre-existing `PayrollSchemaTest` skip remains.

## Notes

- Owner gates unchanged (safe defaults); L-029 remains blocked/unimplemented (no insurance check-digit rule invented).
- No new routes outside `employees.*`; `DocumentPolicy::delete` remains false with no delete route.
- No temp files left in the working tree (`storage/tmp` cleaned; debug artifacts removed).
