# Session log

Newest first; each entry ≤8 lines; keep the last 12 entries (older ones rotate to `docs/archive/log/YYYY-MM.md`).

## 2026-12-23 · opencode/deepseek-v4.1-flash-free · build S05 calendar, leave & attendance coupling, import integrity & totals
Done: strict 7-weekday calendar + immutable snapshots; leave/period/attendance coupling; fail-closed non-working, inactive and approved-leave validation; active-only dedupe/provenance and voided release.
Done (cont.): resolve/day rebuild/correction guards; stored-mapping preview analysis, locked expiry recheck, audited purge + hourly schedule; PII-free summary totals; locked-payroll guards; 27 tests; reviewer PASS; merged `1ca937a`.
Decided (why): S05 spec correction logged in `docs/plan/12_SPEC_CHANGES.md`: S00-handoff `TimeDemoSeeder` seeds synthetic 7-day workweek so fail-closed import + clean seed/full suite coexist; §16 81-route count stale, kept 82 baseline.
Health: 403 tests / 4,276 assertions / 402 passed / 0 failures / 1 known PayrollSchemaTest skip; golden checksum unchanged; routes 82; CSS/Pint/route-verify/ops lint pass.
Next: fresh `BUILD` session for remaining wave-2 `S06`; keep owner gates at safe defaults and preserve the known S08 skip.

## 2026-12-23 · opencode/deepseek-v4.1-flash-free · build S04 contracts, allowances & salary effective-dating
Done: date-order/overlap/tenant-key guards; `allowances.manage` write split; allowance mode/precision/overlap-by-code rules; allowance-type transaction/window/taxable/immutable/frozen-flag rules.
Done (cont.): locked salary approver/reason/audit `approved_at` + append-only guards; approved-only base salary; `CompensationResolver`; cancelled UI + `valueLabel`; idempotent service-routed demo seeder; 25 tests; reviewer PASS; merged `b0ba80a`.
Decided (why): spec §16 counts `81 routes` and `271/1903` were stale after S03, so kept the byte-identical 82-route baseline and actual base 351/3301; `Contract::baseSalaryOn()` moved to line 89 with the new tenant-key guard; no spec change or deviation.
Health: 376 tests / 3,672 assertions / 375 passed / 0 failures / 1 known PayrollSchemaTest skip; golden checksum unchanged; routes 82 unchanged; CSS/Pint/route-verify/ops lint pass.
Next: fresh `BUILD` session for remaining wave-2 `S06` or wave-3 `S05`; keep owner gates at safe defaults and preserve the known S08 skip.

## 2026-12-22 · opencode/deepseek-v4.1-flash-free · build S03 employee file hardening
Done: POST search with session hash-only criteria and no raw echo; status/termination + bank/Sheba rules with `isActiveOn`; dependent domain hash/duplicate/10-cap.
Done (cont.): encrypted documents + guarded audited download; policy wiring; inline throttles; factory PII-safe states; migration uniques/re-encryption; reviewer PASS after F1 fix; merged `9155248`.
Decided (why): F1 fixed by canonicalizing pagination query to filter flag only before `withQueryString` so raw `?q=` never leaks into list HTML; route baseline refreshed to 82 and `ParallelSafetyTest` count bumped for the §9-declared route + throttles.
Health: 351 tests / 3,301 assertions / 350 passed / 0 failures / 1 known PayrollSchemaTest skip; golden checksum unchanged; routes 82; CSS/Pint/route-verify/ops lint pass.
Next: fresh `BUILD` session for a remaining wave-2 slice (S04 or S06); S05 dependencies are now met.

## 2026-12-22 · opencode/deepseek-v4.1-flash-free · build S02 organization setup & onboarding
Done: onboarding creates company + HQ branch + root department + owner via OrganizationService/UserService with transactional audit; min-two unit invariant; department parent cycle/name rules; RESTRICT FKs + virtual parent_key unique.
Done (cont.): normalized transactional company identity; org parent selector/column; home guest link + F03/F04 copy, HR guide, dashboard contract step; reviewer PASS; merged `a889210`.
Decided (why): no spec changes; accepted reviewer notes (grep count 2 because unchanged accountant copy also has the phrase; `@guest` per §10; partial-update parent uniqueness fallback; §8 null normalization).
Health: 326 tests / 2,731 assertions / 325 passed / 0 failures / 1 known PayrollSchemaTest skip; golden checksum unchanged; routes 81 unchanged; CSS/Pint/route-verify/ops lint pass.
Next: fresh `BUILD` session for a remaining wave-2 slice (S03/S04/S06); S02 is merged.

## 2026-12-22 · opencode/deepseek-v4.1-flash-free · build S01 access, tenancy, audit & security
Done: fail-closed tenancy, audit context/redaction/append-only/scope, bell gate, failed-login audit + limiter, write 429, owner idle timeout, headers/CSP, 500 correlation id, domain 422 mapping, last-owner guard, dead policy removal; reviewer PASS; merged `4543171`.
Decided (why): clarified S01 spec wording in `docs/plan/12_SPEC_CHANGES.md` (per-account cross-IP login limiter plus route IP throttle; companyless null-company logout audit exception and 403 copy; HR dashboard heading substring).
Health: 304 tests / 2,394 assertions / 303 passed / 0 failures / 1 known PayrollSchemaTest skip; golden checksum unchanged; routes 81 unchanged; CSS/Pint/route-verify/ops lint pass.
Next: fresh `BUILD` session for a wave-2 slice (S02/S03/S04/S06); S01 unblocks them.

## 2026-12-22 · opencode · build S00 parallel-safety split
Done: split base permissions/demo seeders, added sorted loaders/nav/dashboard/public routes, extracted audit bell and onboarding partials, added 8 `ParallelSafetyTest` tests; reviewer verdict PASS; merged `52242c1`.
Decided (why): fixed 9 spec contradictions in `docs/plan/12_SPEC_CHANGES.md` (hr grant count 13, Spatie `findByName`, prefix regex/class naming, SQLite date-key idempotency, parent `$activeEmployees`, temp names/grep/line ref).
Health: 279 tests / 2,070 assertions / 277 passed / 1 known LeaveTest failure / 1 known PayrollSchemaTest skip; golden checksum unchanged; routes 81 unchanged; pint/assets/route-verify/ops lint pass.
Next: fresh session with `BUILD` for S01 (wave 1); S00 is merged and unblocks S01.

## 2026-12-22 · opencode · complete build-ready plan
Done: finalized plan outputs, resolution log, changelog, readiness gate ending `GO`, and roadmap waves 0–9; mechanical checks passed.
Decided (why): no subagent planning after the user request; supervisor authored the remaining plan and preserved all review evidence.
Health: no application tests run; baseline remains 271 tests / 1,903 assertions / 1 failure / 1 skip; plan validator passed 20 specs, ownership, allocations, 87 contract edges, and wave ordering.
Next: review `docs/plan/`; start a fresh session and send `BUILD`.

## 2026-12-20 · opencode/deepseek-v4.1-flash-free · install ops memory system
Done: archived old docs, split STATE, added docs/ops, CHANGELOG, ops.php, AGENTS rewrite, reference patches, pint fix; gates and self-test passed.
Stopped at: session end; PLAN remains partial and was not resumed; BUILD is blocked (no GO).
Decided (why): exempt protected ADR bodies and frozen docs/plan/** from single-home lint; patched only the stale path in ADR-029; removed stale counts in SECURITY.md and TYPOGRAPHY.md.
Commits: e201508 27fd8cd 7cdceec 78e07fa dd4b0a5 3eb8fba 8a55678 cabc6ac
