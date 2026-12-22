# S03 review — Employee file, dependents & documents hardening

Date: 2026-12-22 · Reviewer: fresh read-only sub-agent reviewer · Base: `a889210` (S02 merged) · Worktree: uncommitted S03 slice

## Verdict

**PASS** after one fix round — final findings: 0.

Round 1 verdict: **FAIL** with one finding (F1). F1 was fixed; the same fresh reviewer re-verified the fix and returned **PASS** with no new findings.

## Findings

| # | file:line | spec section | expected | actual | fix | status |
|---|---|---|---|---|---|---|
| F1 | `app/Http/Controllers/People/EmployeeController.php:53-54` (old `->paginate(15)->withQueryString()`) | §6 rules 8–9, §16 manual | `GET /employees?q=<10-digit NID>` ignores `q` and never reflects raw NID into list/pagination HTML; pagination URLs contain only app-controlled `f`/`page`. | With >15 employees, `withQueryString()` read all request query params and emitted pagination links like `?q=0012345679&page=2`; test #1 had only 2 employees so pagination was not rendered. | Canonicalize request query to `['f' => '1']` only when `f` is present (otherwise `[]`) after `paginate(15)` resolves the current page, then call `withQueryString()`. Extended test #1 to seed 18 employees and assert unfiltered `GET /employees?q=<NID>` and filtered `GET /employees?f=1&q=<NID>` pagination links contain only `f`/`page`, no raw NID and no `q=`. | resolved & re-verified |

## Acceptance checklist (§16) evidence

| §16 item | Result |
|---|---|
| `EmployeeFileHardeningTest.php` exact 25 §12 names | **Verified** programmatically: 0 missing, 0 extra, 0 skip markers; exact names/order match §12. |
| `EmployeeFileHardeningTest.php` run | **Passed**: 25 tests, 25 passed, 0 failed/skipped, 568 assertions, 19,419 ms (after F1 fix; reviewer independently re-ran and got 25 passed, 568 assertions). |
| Related suite (`DocumentTest`, `DependentTest`, `EmployeeBankTest`, `EmployeeTest`, `EmployeeValidationTest`) | **Passed**: 43 tests, 43 passed, 246 assertions, 0 failures/skips. Allowed test edits only: ciphertext assertions, `Dependent::hashNationalId`, second valid bare Sheba. |
| Full suite `artisan test` | **Passed** (integrator after F1 fix): 351 tests, 350 passed, 1 skipped, 0 failures, 3301 assertions, 177,440 ms; only pre-existing `PayrollSchemaTest` S08 skip (`markTestSkipped` at line 256); synthetic golden total checksum `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee` unchanged. Reviewer verified 351 listed tests and only the pre-existing skip marker, and ran `ParallelSafetyTest` (8 passed, 167 assertions). |
| Pint on touched PHP | **Passed** (reviewer ran): `{"tool":"pint","result":"passed"}` over all 10 owned/new app PHP files (migration, model, 3 services, 2 controllers, audit map, factory, routes) + 5 touched/new test files; re-check after F1 fix on controller + test also passed. |
| Route snapshot + baseline + verify | **Passed** (reviewer ran): snapshot `Wrote 82 routes`; baseline byte-identical; `git diff HEAD -- docs/refactor/baseline/routes.txt` contains exactly `POST employees/search \| employees.search \| web,auth,active,throttle:10,1` plus §9-declared `throttle:10,1` on `POST employees` and `PUT employees/{employee}`; `route-verify.php` → `All route actions resolve.` |
| CSS check | **Passed** (reviewer ran): `public/css/app.css is up to date.` No `resources/css/203-employee-file.css` created. |
| Grep proofs | `document.downloaded` in audit map → 1 exact label «دریافت مدرک کارمند»; `method="GET"` in `index.blade.php` → 0; `old('national_id')` in `dependents.blade.php` → 0; `\bLog::|\blogger\s*\(` in People code → 0 (literal `Log::` hits are all `AuditLog::`); `hashNationalId` present in `Dependent.php` (domain `dependent-national-id:`) and migration backfill; `throttle:10,1` in `routes/modules/people.php` → 7 (search/store/update + 3 dependent + document upload). |
| Manual smoke items as testable | Covered: POST search redirects only `?f=1`, hash-only session criteria, no NID in URL/HTML/pagination/session criteria; duplicate/cap Persian errors with no NID re-render; terminated reopen refusal exact message + status-only audit; ciphertext at rest, decrypt/download headers + `document.downloaded` allowlist; foreign prefix/`../`/missing/corrupt 404 without audit; S00 employee seeder PII-safe; no raw PII in logs/audit. **F1 closed the paginated GET `?q=` leak.** |
| Exact Persian strings / audit labels | Reviewer byte-compared all 8 service/map messages against spec and audit label; exact. |
| Migration up/down | Reviewer verified rehash/duplicate abort exact message, index names, employee duplicate pre-checks, document plaintext→ciphertext re-encryption (already-encrypted/missing skipped); `down()` drops uniques/restores indexes/decrypts/rehashes to employee domain, no data deletion. |
| Services/controllers/views/factory/routes §5–§11 | Verified: transition matrix (same-status, active↔suspended, →terminated, terminated refusal), termination date required/forbidden/not-before-hire on create/update, blank update preservation, self-ignoring duplicates, cap `>=10` rejects 11th, prefix+`..` guard, temp cleanup, `DocumentPolicy::create` + `DependentPolicy::view` wiring, unique factory insurance + PII-safe states. |
| Wiring assertions #18/#19 | Present and effective (`Gate::before` denial of `create` on `Document` yields 403; denial of `view` on `Dependent` hides rows while employee show/list remain authorized). |
| Test #25 migration coverage | Exercises dependent duplicate abort, unique indexes, encryption idempotency, `down()` and re-`up()`. Employee duplicate bank/sheba abort branch verified by code inspection (implemented with PII-free `RuntimeException` messages). |
| Ownership / Must-NOT | Clean: only 12 §14 owned app files, new `EmployeeFileHardeningTest.php`, 3 allowed test edits, `ParallelSafetyTest` count 81→82, `docs/refactor/baseline/routes.txt`, `ROADMAP` building status, and reports. No old migrations, models/policies/FormRequests/controllers/views/seeders/CSS/dependencies touched; no delete route; no stray files. |

## Notes

- `ParallelSafetyTest` 81→82 count bump is integrator-level maintenance for the §9-declared route addition; snapshot equality assertion and all other assertions are unchanged (not weakening).
- `_old_input` session flash still contains raw dependent NID on validation failure (Laravel default; test #14 asserts redirect response has it, while forms never re-render it). Literal spec only forbids raw NID in session search criteria; out-of-pool FormRequest `$dontFlash` edits were not made.
- S00 `EmployeeDemoSeeder` inserts `EMP-1006` as terminated without `termination_date`; rule 6 enforcement is service-layer; legacy seeder untouched per §14.
