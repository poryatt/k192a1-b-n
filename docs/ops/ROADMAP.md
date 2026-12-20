# Roadmap — what will be built, in what order, and status

## 1. Phase map

- `PLAN` — partial: 7 of 16 plan deliverables complete; `03_SLICES` 1/20, `10_REVIEW` spot-checks only; no `GO`.
- `BUILD` — blocked: `docs/plan/11_BUILD_READINESS.md` does not exist (BUILD must refuse).
- `OPS-MEMORY` — installed 2026-12-20 (docs/ops system; no application code change).

## 2. Slices

Status vocabulary: `plan-missing · specd · todo · building · review · merged · blocked`.

| Slice | Name | Wave | Status | Depends | Spec | Gate |
|---|---|---:|---|---|---|---|
| S00 | Parallel-safety shared-file split | 0 | plan-missing | — | — | — |
| S01 | Access, tenancy, audit & security hardening | 1 | specd | S00 | docs/plan/03_SLICES/S01-access-tenancy-audit-security.md | — |
| S02 | Organization setup completion & onboarding | 1 | plan-missing | S00 | — | — |
| S03 | Employee file, dependents & documents hardening | 1 | plan-missing | S00 | — | — |
| S04 | Contracts, allowances & salary effective-dating | 1 | plan-missing | S00 | — | — |
| S05 | Calendar, leave & attendance coupling, import integrity & totals | 1 | plan-missing | S00 | — | — |
| S06 | Rule-pack registry hardening & approval admin | 1 | plan-missing | S00 | — | — |
| S07 | Payroll basis confirmation & preflight | 2 | plan-missing | S00 | — | — |
| S08 | Payroll calculation & run lifecycle services | 3 | plan-missing | S00 | — | — |
| S09 | Payroll workspace HTTP + UI | 4 | plan-missing | S00 | — | — |
| S10 | Payslips: snapshots, A4 print & 250 batch | 5 | plan-missing | S00 | — | — |
| S11 | Statutory filings: insurance list, tax monthly/annual reports & CSV export | 5 | plan-missing | S00 | — | — |
| S12 | Statutory deadlines & permission-scoped notifications | 2 | plan-missing | S00 | — | — |
| S13 | Backup/restore, private files & authorized data exports | 6 | plan-missing | S00 | — | — |
| S14 | Leave workflow & balances | 7 | plan-missing | S00 | — | — |
| S15 | Attendance device adapter + authenticated push endpoint | 7 | plan-missing | S00 | — | — |
| S16 | Accounting journal export & company mapping | 7 | plan-missing | S00 | — | — |
| S17 | Lightweight performance review | 7 | plan-missing | S00 | — | — |
| S18 | Employee self-service PWA | 8 | plan-missing | S00 | — | — |
| S19 | Management dashboard & reporting | 8 | plan-missing | S00 | — | — |

## 3. Owner gates

| ID | What is gated | Safe default |
|---|---|---|
| G-LEGAL | legal rates, thresholds, calendar/leave values, retention, negative net, SoD | synthetic rule packs only; never guess a legal value (`09_RISKS_AND_OWNER_GATES.md` missing) |
| G-XLSX | XLSX dependency | no new dependency without approval (`09_RISKS_AND_OWNER_GATES.md` missing) |
| G-PUSH | web-push | no push implementation (`09_RISKS_AND_OWNER_GATES.md` missing) |
| G-DEVICE | device samples/protocols | no device adapter (`09_RISKS_AND_OWNER_GATES.md` missing) |
| G-ACCT-FMT | filing/bank/journal vendor formats | generic CSV only (`09_RISKS_AND_OWNER_GATES.md` missing) |
| G-BACKUP-ENC | backup encryption/key custody | existing local scripts only (`09_RISKS_AND_OWNER_GATES.md` missing) |
| G-DEADLINES | statutory deadlines/penalties | no deadline engine (`09_RISKS_AND_OWNER_GATES.md` missing) |

## 4. Rules

- Plan files `01_FEATURE_LEDGER.md` and `02_AUDIT/**` are grep-only reference; never read in full.
- Archive `docs/plan/` reference files after BUILD; keep the slice specs and prompts until then.
- One slice per session; never push; a slice is `merged` only after its commit and STATUS/CHANGELOG update.
- Slices are topologically ordered by wave; do not start a slice whose dependencies are not `merged`.
- Update only the Status column in place; never copy test counts here (see `docs/ops/TESTS.md`).
