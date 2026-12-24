# Session log

Newest first; each entry ≤8 lines; keep the last 12 entries (older ones rotate to `docs/archive/log/YYYY-MM.md`).

## 2026-12-24 · opencode/deepseek-v4.1-flash-free · build S07 payroll basis confirmation & preflight
Done: pack-driven basis options + deterministic explicit snapshot/checksum; locked idempotent/superseding confirmation with immutable audit history and company columns.
Done (cont.): 12-code fail-closed preflight check/evaluate/warning-ack/export gate; 3 thin readiness routes + Persian UI/nav, additive payroll permissions, 24 tests; reviewer PASS; merged `9f99ad4`.
Decided (why): logged 2 S07 spec corrections in `docs/plan/12_SPEC_CHANGES.md` (ParallelSafety permission/route baseline advance; §16 legal grep formatting/pre-existing calculator overflow constant).
Health: 455 tests / 5,301 assertions / 454 passed / 0 failures / 1 known PayrollSchemaTest skip; golden checksum unchanged; routes 92; CSS/Pint/route-verify/ops lint pass.
Next: fresh `BUILD` session for `S08` payroll calculation & run lifecycle services; keep owner gates safe defaults.

## 2026-12-23 · opencode/deepseek-v4.1-flash-free · build S06 rule-pack registry hardening & approval admin
Done: canonical metadata/value checksums, fail-closed resolver, draft-only transactional registry mutations, approved/retired immutability, scoped overlap/duplicate guards.
Done (cont.): SoD approval guard, synthetic env guard, admin CRUD/approve HTTP+Blade, exact Persian copy, additive rules permissions, ADR-033, route baseline 89, 28 tests; reviewer PASS; merged `9cdee4d`.
Decided (why): logged 3 S06 spec corrections in `docs/plan/12_SPEC_CHANGES.md` (ADR-033 §14 path; conditional validation message keys; ParallelSafety permission/route count refresh).
Health: 431 tests / 4,835 assertions / 430 passed / 0 failures / 1 known PayrollSchemaTest skip; golden checksum unchanged; routes 89; CSS/Pint/route-verify/ops lint pass.
Next: fresh `BUILD` session for wave-4 `S07`; keep owner gates at safe defaults and preserve the known S08 skip.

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


