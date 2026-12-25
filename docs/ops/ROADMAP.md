# Roadmap — what will be built, in what order, and status

## 1. Phase map

- `PLAN` — complete: all required plan outputs exist; `docs/plan/11_BUILD_READINESS.md` ends with `GO`.
- `BUILD` — ready to start only in a fresh session after reviewing `docs/plan/`; BUILD must begin with the single word `BUILD` and one slice per session.
- `OPS-MEMORY` — installed 2026-12-20; session-end protocol remains mandatory.

## 2. Slices

Status vocabulary: `plan-missing · specd · todo · building · review · merged · blocked`.

| Slice | Name | Wave | Status | Depends | Spec | Gate |
|---|---|---:|---|---|---|---|
| S00 | Parallel-safety shared-file split | 0 | merged | — | `docs/plan/03_SLICES/S00-parallel-safety.md` | — |
| S01 | Access, tenancy, audit & security hardening | 1 | merged | S00 | `docs/plan/03_SLICES/S01-access-tenancy-audit-security.md` | G-USERS, G-MAIL, G-SUPPORT, G-LEGAL |
| S02 | Organization setup completion & onboarding | 2 | merged | S00, S01 | `docs/plan/03_SLICES/S02-organization-setup-onboarding.md` | G-LEGAL |
| S03 | Employee file, dependents & documents hardening | 2 | merged | S00, S01 | `docs/plan/03_SLICES/S03-employee-file-hardening.md` | G-LEGAL |
| S04 | Contracts, allowances & salary effective-dating | 2 | merged | S00, S01 | `docs/plan/03_SLICES/S04-contracts-allowances-effective-dating.md` | G-LEGAL |
| S05 | Calendar, leave & attendance coupling, import integrity & totals | 3 | merged | S00, S01, S03 | `docs/plan/03_SLICES/S05-calendar-leave-attendance-coupling.md` | G-XLSX, G-LEGAL |
| S06 | Rule-pack registry hardening & approval admin | 2 | merged | S00, S01 | `docs/plan/03_SLICES/S06-rule-pack-hardening-admin.md` | G-LEGAL |
| S07 | Payroll basis confirmation & preflight | 4 | merged | S00, S01, S04, S05, S06 | `docs/plan/03_SLICES/S07-basis-confirmation-preflight.md` | G-LEGAL |
| S08 | Payroll calculation & run lifecycle services | 5 | merged | S00, S01, S04, S05, S06, S07 | `docs/plan/03_SLICES/S08-payroll-calculation-run-lifecycle.md` | G-LEGAL |
| S09 | Payroll workspace HTTP + UI | 6 | merged | S00, S01, S07, S08 | `docs/plan/03_SLICES/S09-payroll-workspace-http-ui.md` | G-LEGAL |
| S10 | Payslips: snapshots, A4 print & 250 batch | 6 | merged | S00, S01, S03, S04, S05, S06, S07, S08 | `docs/plan/03_SLICES/S10-payslips-snapshots-print-batch.md` | G-LEGAL |
| S11 | Statutory filings: insurance list, tax monthly/annual reports & CSV export | 6 | merged | S00, S01, S03, S04, S07, S08 | `docs/plan/03_SLICES/S11-statutory-filings-insurance-tax-csv.md` | G-LEGAL, G-ACCT-FMT |
| S12 | Statutory deadlines & permission-scoped notifications | 4 | merged | S00, S01, S05, S06 | `docs/plan/03_SLICES/S12-deadlines-notifications.md` | G-DEADLINES |
| S13 | Backup/restore, private files & authorized data exports | 7 | building | S00, S01, S03, S04, S08, S11, S12 | `docs/plan/03_SLICES/S13-backup-restore-private-files-exports.md` | G-BACKUP-ENC, G-ACCT-FMT |
| S14 | Leave workflow & balances | 8 | specd | S00, S01, S05, S06 | `docs/plan/03_SLICES/S14-leave-workflow-balances.md` | G-LEGAL |
| S15 | Attendance device adapter + authenticated push endpoint | 8 | specd | S00, S01, S05 | `docs/plan/03_SLICES/S15-attendance-device-adapter.md` | G-DEVICE |
| S16 | Accounting journal export & company mapping | 8 | specd | S00, S01, S03, S05, S08, S11 | `docs/plan/03_SLICES/S16-accounting-journal-export.md` | G-ACCT-FMT |
| S17 | Lightweight performance review | 8 | specd | S00, S01, S02, S03 | `docs/plan/03_SLICES/S17-performance-review.md` | — |
| S18 | Employee self-service PWA | 9 | specd | S00, S01, S02, S03, S05, S10, S14, S17 tolerant | `docs/plan/03_SLICES/S18-self-service-pwa.md` | G-PUSH |
| S19 | Management dashboard & reporting | 9 | specd | S00, S01, S02, S03, S05, S07, S08, S10, S12, S14 | `docs/plan/03_SLICES/S19-management-dashboard-reporting.md` | — |

Wave policy and exact symbols are canonical in `docs/plan/04_DEPENDENCY_AND_WAVES.md`; cross-slice signatures are canonical in `docs/plan/05_CONTRACTS.md`.
Merged: S00 `52242c1` · S01 `4543171` · S02 `a889210` · S03 `9155248` · S04 `b0ba80a` · S05 `1ca937a` · S06 `9cdee4d` · S07 `9f99ad4` · S08 `5cbd62c` · S09 `81ef772` · S10 `5471009` · S11 `8cfdfef` · S12 `1db9c74`.

## 3. Owner gates

| ID | What is gated | Safe default | Unlock |
|---|---|---|---|
| G-LEGAL | Legal rates, thresholds, brackets, ceilings, insurance check digit, calendar/leave values, retention, negative net, official sources | Synthetic packs; fail closed; no guessed legal values | Owner signs effective-dated values and sources, then imports through rule-pack approval |
| G-XLSX | XLSX attendance dependency | CSV/TXT only; no new package or XLSX claim | Written dependency approval, security/license review, ADR, and a follow-up slice |
| G-PUSH | Web-push/PWA delivery | Static shell only; no push handlers, subscriptions, or VAPID keys | Owner approves library, keys, consent, privacy review, and follow-up slice |
| G-DEVICE | Vendor attendance protocols and field samples | Generic bearer-token HTTP push only; existing import service; no vendor SDK | Real device samples, protocol documentation, field-test plan, and follow-up adapter slice |
| G-ACCT-FMT | Statutory portal, bank payment, and vendor accounting formats | Generic CSV only; statutory mapping labelled unverified; no bank payment file | Accepted samples/specification and written accountant/owner approval with test vectors |
| G-BACKUP-ENC | Backup encryption tool, key custody, rotation, and off-host drill | Production/unflagged unencrypted backup refused; explicit local non-production opt-in only | Chosen tool, custody/rotation policy, off-host plan, and evidenced restore drill |
| G-DEADLINES | Statutory deadlines and penalty estimates | Approved-pack offsets only; penalty amount always null | Signed deadline/penalty rule pack with sources and approved estimate policy |
| G-USERS | User edit, role change, delete, and admin reset policy | No new administration/support endpoints; additive seeders only; last-owner guard retained | Written owner policy covering authorization, audit, session revocation, and privacy |
| G-MAIL | Real SMTP delivery | Fake/log-safe mail only; no delivery claim | Transport credentials, sender/SPF/DKIM policy, and target-inbox verification |
| G-SUPPORT | Support access/impersonation | No support role, impersonation route, or tenancy bypass | Consent, time-box, scope, audit, and privacy policy approved in a new ADR/slice |
| G-HASH | Argon2id migration (ADR-031 exception) | Existing bcrypt remains unchanged; no hashing config/dependency edits | Approved rehash-on-login migration plan, fallback, vectors, and key management |

## 4. Rules

- `docs/plan/01_FEATURE_LEDGER.md` and `docs/plan/02_AUDIT/**` remain grep-only reference documents during BUILD.
- One slice per session; never start a slice before all dependencies in its wave table are merged.
- A slice is `merged` only after its commit, tests, STATE/changelog updates, route verification, and session-end protocol.
- Update only the Status column in this roadmap during BUILD; test counts belong in `docs/ops/TESTS.md`.
- No owner gate authorizes invented legal values or a new dependency; safe defaults remain the implementation contract.
