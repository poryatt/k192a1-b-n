# Changelog
Newest first. One line per change: `- YYYY-MM-DD · type(scope) · what · sha7`. Older history lives in `docs/archive/changelog/`.

## Entries

- 2026-12-25 · feat(S15) · attendance device tokens, push endpoint, adapter, CLI, ADR-030, 14 tests (not run) · uncommitted
- 2026-12-25 · feat(S14) · leave workflow, append-only balance ledger, type toggle, 3 routes, `leave.balances.manage`, nav, 14 tests (not run) · uncommitted
- 2026-12-25 · test(S11-S12) · verify suite 538 tests / 6,978 assertions green; update stale permission counts · eea3150
- 2026-12-25 · feat(S12) · rule-pack deadlines, permission-scoped notices and mail, 4 routes, dashboard section, nav, `deadlines.*` permissions, 14 tests · 1db9c74
- 2026-12-25 · feat(S11) · filings controller, request, 3 routes, view, permissions, audit map, ADR-035, 14 tests · 8cfdfef
- 2026-12-25 · feat(S10) · payslip snapshots: controller, policy, 4 routes, A4 print/batch views, 210 CSS, nav, audit map, payslips.view seeder, 14 tests; 510 total · 5471009
- 2026-12-24 · chore(learn) · remove offline backend course page (learn/index.html); recoverable at 622f5c8 · 25a2f98
- 2026-12-24 · feat(S10) · WIP payslip snapshots: immutable model, PayslipService (generate/print/batch/integrity), migration; S10 building · 019d5ba
- 2026-12-24 · feat(S09) · payroll workspace HTTP/UI: 10 routes, thin controller, 3 requests/policy, 2 views+nav/CSS, owner approve seeder, 14 tests · 81ef772
- 2026-12-24 · feat(learn) · offline Persian RTL backend course: 26 lessons/8 modules, quizzes, flashcards, glossary, cheat sheet, final quiz, explain-back, mastery, lab, progress backup · 622f5c8
- 2026-12-24 · feat(S08) · payroll calculation/lifecycle: DB-free calculator, assembler, atomic run persistence, guarded transitions with owner approve, audit map, 27 tests · 5cbd62c
- 2026-12-24 · feat(S07) · payroll basis confirmation/preflight: snapshots, locked confirm/supersede, 12-code preflight/warning ack/export gate, 3 routes+UI, payroll permissions, 24 tests · 9f99ad4
- 2026-12-23 · feat(S06) · rule-pack checksum/SoD hardening and approval admin, resolver fail-closed, additive rules permissions, 28 tests · 9cdee4d
- 2026-12-23 · feat(S05) · calendar/leave/attendance coupling, snapshots, active-only import provenance/dedupe, preview purge, summary totals, 27 tests · 1ca937a
- 2026-12-22 · feat(S04) · contracts, allowances & salary effective-dating: invariants, resolver, frozen flags, cancelled UI, idempotent seeder, 25 tests · b0ba80a
- 2026-12-22 · feat(S03) · employee file hardening: POST search, status/bank/Sheba rules, dependent hash/cap, document encryption/download audit, policies, throttles, 25 tests · 9155248
- 2026-12-22 · feat(S02) · organization setup completion & onboarding: two units, min-two invariant, hierarchy/DB constraints, company identity hardening, views/audit, tests · a889210
- 2026-12-22 · feat(S01) · access, tenancy, audit & security hardening: fail-closed tenancy, correlation ids, redacted append-only audit, bell gate, headers, owner guard, 25 tests · 4543171
- 2026-12-22 · feat(S00) · parallel-safety shared-file split: sorted permission/demo/public/nav/dashboard loaders, audit-bell & onboarding partials, 8 tests · 52242c1
- 2026-12-21 · docs(plan) · completed build-ready plan with 20 slices, strict waves, contracts, ownership, tests, risks, review resolutions, and GO readiness · 17063d3
- 2026-12-20 · docs(ops) · pint fix route-snapshot and format ops.php · cabc6ac
- 2026-12-20 · docs(ops) · update live references and patch plan prompts · 8a55678
- 2026-12-20 · docs(ops) · rewrite AGENTS.md with session protocol and routing · 3eb8fba
- 2026-12-20 · docs(ops) · add scripts/ops/ops.php with lint, log, rotate, stats · dd4b0a5
- 2026-12-20 · docs(ops) · replace CHANGELOG with one-line format seeded from git history · 78e07fa
- 2026-12-20 · docs(ops) · create ops memory files (step 3) · 7cdceec
- 2026-12-20 · docs(ops) · split STATE into index and evidence (step 2) · 27fd8cd
- 2026-12-20 · docs(ops) · archive moves (step 1) · e201508
- 2026-12-20 · docs · add markdown files summary · 8d36279
- 2026-12-20 · docs(plan) · add feature plan artifacts and BUILD prompt · 2cea574
- 2026-12-19 · refactor(part8) · part 8 changelog · 09d863c
- 2026-12-19 · refactor(part8) · checkpoint i · 79fda84
- 2026-12-19 · refactor(part8) · link agents to feature slice protocol · ced4b89
- 2026-12-19 · refactor(part8) · feature slice protocol · 6316f9d
- 2026-12-19 · refactor(part7) · checkpoint h and part 7 changelog · 619f6f4
- 2026-12-19 · refactor(part7) · before and after final report · 1a0ec86
- 2026-12-19 · refactor(part7) · align agents structure map with architecture · ef003ae
- 2026-12-19 · refactor(part7) · rewrite architecture to match code · 5079d5e
- 2026-12-19 · refactor(part7) · tenancy coverage in state · 52b54b7
- 2026-12-19 · refactor(part7) · connection matrix in state · 7f27b89
- 2026-12-19 · refactor(part7) · end-to-end core flow test · 9f832e1
- 2026-12-19 · refactor(part6) · docs and checkpoint · 22564a6
- 2026-12-19 · refactor(part6) · preserve organization delete error responses · b688466
- 2026-12-19 · refactor(part6) · identity and leave cancel request · 4cd22f6
- 2026-12-19 · refactor(part6) · time services · 0d4b420
- 2026-12-19 · refactor(part6) · people and allowance type services and form requests · 564588b
- 2026-12-19 · refactor(part6) · organization service and form requests · 499b25f
- 2026-12-19 · refactor(part5) · docs and checkpoint · c6b0d93
- 2026-12-19 · refactor(part5) · redistribute routes · 8dc7fc8
- 2026-12-19 · refactor(part5) · move requests · 47da68f
- 2026-12-19 · refactor(part5) · move controllers · c92970b
- 2026-12-19 · refactor(part5) · route verify tool · 140615b
- 2026-12-18 · refactor(part4) · docs and checkpoint · d383a80
- 2026-12-18 · refactor(part4) · move audit map support · be03c56
- 2026-12-18 · refactor(part4) · shell view composer · 4d3dc36
- 2026-12-18 · refactor(part4) · extract inline scripts · edfa7f3
- 2026-12-18 · refactor(part4) · boot partial · fa09d40
- 2026-12-18 · refactor(part4) · split css sources · f6d97b4
- 2026-12-18 · refactor(part4) · css build command · 8dc5950
- 2026-12-18 · refactor(part3) · changelog · da9d8f7

Older history: `docs/archive/changelog/` (pre-ops file `2026-12-before-ops.md` plus rotated `YYYY-MM.md` files).
