# Resolution Log — Plan Review and Mechanical Closure

## 1. Review protocol

This log records every R1–R6 finding and its resolution. The capability probe for subagents was unavailable after the earlier probe (`Free usage limit reached`); the supervisor therefore authored the remaining plan outputs directly, without changing the review roles, acceptance criteria, or evidence requirements. No application code, tests, migrations, or protected files were changed in the plan phase.

## 2. Findings and resolutions

| Finding | Severity | Owner output | Resolution | Status |
|---|---|---|---|---|
| R1-1 | BLOCKER | `04_DEPENDENCY_AND_WAVES.md` | Reordered waves strictly: S00 → S01 → S02/S03/S04/S06 → S05 → S07/S12 → S08 → S09/S10/S11 → S13 → S14/S15/S16/S17 → S18/S19. Propagated to `00_README`, `05`, `07`, and slice headers. | Resolved |
| R1-2 | MAJOR | `S14`, `04`, `05` | Removed the inverted S14→S18 Requires edge. S14 checks the baseline nullable employee link and reserved permission fail-closed; S18 later seeds the permission and unique index. | Resolved |
| R1-3 | MINOR | `S02`, `S04`, `S06`, `07` | Corrected stale wave labels to wave 2. | Resolved |
| R1-4 | MINOR | `S18`, `04`, `05`, `08` | Documented S17→S18 as tolerant: the S18 seeder grants `performance.view` only when present and tests the absent-permission path. | Resolved |
| R1-5 | MINOR | `07` | Corrected the V2 wave statement to waves 8–9. | Resolved |
| R2-1 | MAJOR | `S13`, `05` | Removed the unused `?string $search = null` from the canonical `DataExportService::export` signature. | Resolved |
| R2-2 | MAJOR | `S08`, `S09`, `06`, `05` | Made `app/Support/Audit/Map/payroll.php` S08-only; S09 reads labels and never edits the map. | Resolved |
| R2-3 | MINOR | `05` | Centralized the canonical `AuditLog::record` signature and redaction/context contract. | Resolved |
| R2-4 | MINOR | `S14`, `S18`, `04`, `05` | Marked the reserved self-leave permission as forward compatibility, not a dependency edge. | Resolved |
| R2-5 | MINOR | `05`, `S11`, `S13`, `S16` | Fixed shared CSV writer and notification signatures in the contract document and referenced them consistently. | Resolved |
| R3-1 | BLOCKER | `06`, S00 and handoff specs | Assigned one final owner to audit-bell, onboarding section, contract demo seeder, and payroll nav; later slices edit only after the creating slice merges. | Resolved |
| R3-2 | MAJOR | `06`, S00/S02/S03/S05 | Recorded Organization/Employee/Time demo seeders as handoff-KEEP rows adding zero edits to the later slice cap. | Resolved |
| R3-3 | MAJOR | `06`, `S08`, `S09` | Removed S09 ownership of `Map/payroll.php`; S08 is sole owner. | Resolved |
| R3-4 | MINOR | `06`, `07`, S00 | Established glob extension points and orchestrator-only generated/shared files. | Resolved |
| R3-5 | MINOR | `06`, `07` | Unselected pool paths remain unowned and unmodified. | Resolved |
| R3-6 | MINOR | S00, `06` | Added the eight-method parallel-safety test plan with sorted glob probes and `try/finally` cleanup of unique `990*` files. | Resolved |
| R4-1 | MAJOR | `08`, all slice §12 sections | Added a concrete HTTP/wiring assertion for every slice and named the cross-slice chains. | Resolved |
| R4-2 | MAJOR | `08`, S01, S08 | Assigned the baseline LeaveTest failure to S01 and the PayrollSchemaTest skip to S08; neither may be weakened or silently retained. | Resolved |
| R4-3 | MAJOR | `08` §4 | Listed permitted maintenance edits with preservation rules for encryption, hashes, Sheba, attendance provenance, rule-pack fixtures, and golden amounts. | Resolved |
| R4-4 | MINOR | `08` §5–§6 | Added explicit permission×role and tenancy/isolation matrices with proving tests. | Resolved |
| R4-5 | MINOR | `08`, S19 | Added measurable reporting bounds: equal query count at 5/250 employees, ≤24 queries, ≤10 seconds. | Resolved |
| R4-6 | MINOR | `08`, `10_REVIEW/R4-*` | Corrected totals to 371 methods across 24 new test files plus one helper. | Resolved |
| R5-1 | MAJOR | `09`, S01, ledger | Added G-USERS, G-MAIL, and G-SUPPORT safe defaults and explicit no-route/no-backdoor tests. | Resolved |
| R5-2 | MAJOR | `09` §2 | Enumerated each of the 12 G-LEGAL rows with a row-specific safe default and unlock condition. | Resolved |
| R5-3 | MINOR | `09`, ADR-031 | Documented G-HASH as a non-ledger exception: bcrypt remains unchanged unless an approved migration plan exists. | Resolved |
| R5-4 | MINOR | `09` §5 | Reconciled the 35 blocked-status rows into 19 owner-gated, 7 build, and 9 deferred operational/business-policy rows. | Resolved |
| R5-5 | MINOR | `09` §5 | Corrected the operations/business inventory to all 12 rows and identified the four `deferred` status rows. | Resolved |
| R5-6 | MAJOR | `09`, S15, ADR-030 | Constrained the public device endpoint to hashed bearer tokens, company scope, expiry/revocation, JSON 401, 60/min throttle, no session, and the existing import service. | Resolved |
| R6-1 | BLOCKER | `11`, `04`, `07`, `00` | Verified strict topological waves and propagated the corrected wave numbers. | Resolved |
| R6-2 | BLOCKER | `06` | Verified 234 unique final-owned application paths and no two-owner collision. | Resolved |
| R6-3 | MAJOR | `S14`, `04`, `05` | Resolved the S14/S18 forward dependency as a non-edge compatibility note. | Resolved |
| R6-4 | MAJOR | `01`, `00`, `09`, `11` | Reconciled the ledger: 254 rows, all with evidence and decisions; L-208/L-228 are collective S01–S19 rows. | Resolved |
| R6-5 | MAJOR | `S13`, `05`, `06` | Fixed the export signature and payroll audit-map ownership. | Resolved |
| R6-6 | MINOR | `11` | Verified the complete output tree: audits, 20 slices, contracts, ownership, IDs, tests, risks, review, readiness, changelog, and templates. | Resolved |
| R6-7 | MINOR | `11`, `10_REVIEW/R6-*` | Recorded the four raw placeholder matches as instruction text in `PLAN_MASTER_PROMPT.md`; all deliverables have zero matches. | Resolved |

## 3. Final verification record

- Slice validator: 20/20 specs; each has 16 numbered headings, ≤250 lines, ≤12 application files, and no forbidden placeholder term.
- Ownership validator: 234 unique final-owned paths; every §14 path is in the owner map; every slice is within the cap.
- Allocation validator: 14 migration files are unique and match their slice owners; 20 permissions are unique; 79 route names are unique; 26 audit prefixes are unique.
- Contract validator: 20 Provides sections; 87 dependency edges; every edge is represented in the contract trace and every provider has a Provides section.
- Wave validator: all 87 provider waves are strictly lower than consumer waves; README wave table matches `07`.
- Ledger validator: 254 unique rows, statuses `done=32`, `partial=135`, `not-started=48`, `blocked=35`, `deferred=4`; all rows have evidence and a decision.

No BLOCKER or MAJOR finding remains open.
