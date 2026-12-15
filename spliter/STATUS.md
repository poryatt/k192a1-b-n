# Status Tracker

**Updated:** 2026-12-15 (W1-IMPORT-01 merged; W1-IMPORT-03 in review; W2-PAY-01/04/08 branches in review; W1-RULES-02 next)
**Baseline commit:** `9051e6b`
**Baseline suite:** 164 tests / 1,174 assertions (SQLite `:memory:`) (merged baseline; `lane/W1-IMPORT-03` adds 4 tests)
**Runtime:** PHP 8.4.28 · Laravel 13.46.0 · MariaDB 11.8.10 · Apache 2.4.72
**Gates:** G1 open (0/15) · G2 open (0) · G3 blocked · G4 open (0) · G5 open · G6 open

> Update this file at task start (`wip`) and after merge (`merged`). Keep the
> commit SHA in the last column. Do not mark a task `merged` before L0 runs the
> integration checks.

---

## Now

| Slot | Task | Lane |
|---|---|---|
| Coding 1 | W2-PAY-01/04/08 integration | L1/L0 |
| Coding 2 | W1-RULES-02 / W1-IMPORT-03 integration | L1/L2 |
| Read-only | W0-E-01, W0-E-02, W0-D-01 or W0-F-01 | L4 / L2 |
| Human | W0-H-01, W0-H-02 | L7 |

W1-IMPORT-01 (CSV import preview + mapping + transactional commit) is merged
(`9051e6b`, task `bc17b16`, note `26d7b80`). The W1-IMPORT-03 follow-up (preview
duplicate-file/duplicate-punch/unmatched-employee warnings and CSV-injection
neutralization) is committed on `lane/W1-IMPORT-03` (`492afaa`) and awaiting L0
review/merge. W0-E-03 (250-employee performance baseline) is merged (`1b9cc67`,
task `5102d07`) and documented in `docs/testing/PERFORMANCE_BASELINE.md`. The
W2 payroll-mechanism branches (`lane/w2-pay-01`, `lane/w2-pay-04`,
`lane/w2-pay-08`) are implemented and awaiting L0 sync/review; their notes are
marked `review`. W1-RULES-02 is next. W0 read-only audits
(`W0-E-01`, `W0-E-02`, `W0-D-01`, `W0-F-01`, `W0-G-01`) are ready. XLSX stays
blocked until the owner approves `W1-ENV-01`.

---

## W0 — Unblock and evidence

| ID | Title | Status | Owner | Branch | Commit |
|---|---|---|---|---|---|
| W0-L0-01 | Pre-wire extension points | merged | L0 | `lane/W0-L0-01` | `8876501` |
| W0-A-01 | 250-employee seeder | merged | L3 | `lane/W0-A-01` | `f9c7530` |
| W0-E-01 | Accessibility audit | ready | — | — | — |
| W0-E-02 | Security baseline | ready | — | — | — |
| W0-E-03 | Performance baseline | merged | L4 | `lane/W0-E-03` | `1b9cc67` |
| W0-E-04 | CDP smoke harness | merged | L4 | `lane/W0-E-04` | `7d0a04e` |
| W0-D-01 | UI inventory | ready | — | — | — |
| W0-F-01 | Docs reconciliation | ready | — | — | — |
| W0-G-01 | Environment evidence | ready | — | — | — |
| W0-G-02 | Backup/restore drill | ready | — | — | — |
| W0-G-03 | Reboot rehearsal | ready (owner) | — | — | — |
| W0-G-04 | MySQL 8.4 dossier | blocked (host) | — | — | — |
| W0-H-01 | Phase 1 launch pack | ready (human) | — | — | — |
| W0-H-02 | Rule source register | ready (human) | — | — | — |

---

## W1 — Prototype completion

| ID | Title | Status | Wait |
|---|---|---|---|
| W1-RULES-01 | Rule pack schema + resolver | merged (`abfa8c4`) | — |
| W1-HOLIDAY-01 | Holidays + workweek | merged (`16a8bac`) | — |
| W1-RULES-02 | Rule pack admin | ready | — |
| W1-LEAVE-01 | Leave types + entries | merged (`3d5f738`) | — |
| W1-IMPORT-01 | CSV preview + commit | merged (`9051e6b`) | — |
| W1-IMPORT-03 | Preview warnings + injection neutralization | review (`lane/W1-IMPORT-03`, `492afaa`) | — |
| W1-ENV-01 | XLSX dependency approval | ready (owner) | owner |
| W1-IMPORT-02 | XLSX support | blocked | W1-ENV-01 |

---

## W2 — Payroll mechanism (synthetic)

| ID | Title | Status | Wait |
|---|---|---|---|
| W2-PAY-01 | Payroll schema + immutability | review (`lane/w2-pay-01`, `352d435`) | W1-RULES-01 |
| W2-PAY-02 | Basis confirmation | todo | W2-PAY-01 |
| W2-PAY-03 | Preflight | todo | W2-PAY-01 |
| W2-PAY-04 | Calculation engine | review (`lane/w2-pay-04`, `05e935c`) | W2-PAY-01, W1-RULES-01 |
| W2-PAY-05 | Lifecycle + lock | todo | 02/03/04 |
| W2-PAY-06 | HTTP + policies | todo | W2-PAY-05 |
| W2-PAY-07 | Payroll UI | todo | W2-PAY-06 |
| W2-PAY-08 | Synthetic golden harness | review (`lane/w2-pay-08`, `1e46a5b`) | W2-PAY-04 |
| W2-PAY-09 | ADRs + docs | todo | W2-PAY-05 |

---

## W3 — Outputs and operations

| ID | Title | Status | Wait |
|---|---|---|---|
| W3-OUT-01 | Filing schema | todo | W2-PAY-01 |
| W3-OUT-02 | Payslip builder | todo | W2-PAY-05, OUT-01 |
| W3-OUT-03 | A4 print + batch | todo | OUT-02 |
| W3-OUT-04 | Insurance list | todo | OUT-01 |
| W3-OUT-05 | Tax report | todo | W2-PAY-04, OUT-01 |
| W3-OUT-06 | Export HTTP | todo | OUT-02/04/05 |
| W3-OUT-07 | Filings UI | todo | OUT-06 |
| W3-OUT-08 | Print verification | todo | OUT-03/07 |
| W3-OUT-09 | ADRs + docs | todo | OUT-08 |
| W3-OPS-01 | Backup encryption | todo | W0-G-02 + owner |
| W3-OPS-02 | Deadlines | todo | W2-PAY-04 |

---

## W4 — Hardening

| ID | Title | Status | Wait |
|---|---|---|---|
| W4-QA-01 | WCAG 2.2 audit | todo | W3-OUT-08 |
| W4-QA-02 | A11y fixes | todo | QA-01 |
| W4-QA-03 | Security fixes | todo | E-02, OUT-08 |
| W4-QA-04 | Performance 250 | todo | PAY-05, OUT-03 |
| W4-ENV-01 | MySQL 8.4 parity | blocked (host) | host |
| W4-ENV-02 | PHP-FPM + TLS | blocked (owner) | owner, cert |
| W4-ENV-03 | Off-host backup | blocked (target) | W3-OPS-01, target |
| W4-ENV-04 | N4a rehearsal | blocked | ENV-02 |
| W4-DOC-01 | Readiness package | todo | QA-02/03/04 |

---

## W5 — Gated

| ID | Title | Status | Gate |
|---|---|---|---|
| W5-G1 | Interviews | blocked | human |
| W5-G2 | Paid pilots | blocked | G1 |
| W5-G4 | Accountant approval | blocked | human |
| W5-VALUES-01 | Load approved pack | blocked | G4 |
| W5-GOLDEN-01 | Approved golden cases | blocked | G4 |
| W5-PILOT-01 | Parallel runs | blocked | Phase 3 + G2 |
| W5-RELEASE-01 | Release readiness | blocked | G3/G5/G6 |

---

## Owner decisions needed

| ID | Question | Default if unanswered | Affects |
|---|---|---|---|
| D-01 | Approve P2-04a / ADR-018 | stays prototype | attendance admin |
| D-02 | Approve P2-04 / ADR-017 | stays prototype | import/periods |
| D-03 | Approve P2-02b / ADR-016 | stays prototype | corrections |
| D-04 | Confirm F03 defaults: per-employee overlap, owner-only salary approval, no legal allowance catalogue, forward-only salary changes | current behavior stays | W1-LEAVE-01, contracts |
| D-05 | Paid/unpaid default for new leave types | `unspecified` | W1-LEAVE-01 |
| D-06 | Payroll approval role: owner-only vs owner+accountant | owner-only (proposed) | W2-PAY-05 |
| D-07 | Install `age` for backup encryption, or implement PHP AES-GCM | no encryption, documented gap | W3-OPS-01 |
| D-08 | Install `zip` + PhpSpreadsheet, or CSV-only | CSV-only | W1-ENV-01 |
| D-09 | MySQL 8.4 host/container | acceptance stays blocked | W4-ENV-01 |
| D-10 | Performance budgets in W4-QA-04 | initial targets stand | W4-QA-04 |

---

## Blockers

| Blocker | Impact | Needed from |
|---|---|---|
| No MySQL 8.4 | W0-G-04, W4-ENV-01 cannot pass | owner/host |
| No `zip`/`gd` | XLSX support blocked | owner approval |
| No `gpg`/`age`/`openssl` CLI | backup encryption blocked | owner approval |
| No off-host target | W4-ENV-03 blocked | owner |
| No TLS certificate/hostname | W4-ENV-02 blocked | owner |
| G1/G2/G4 evidence | W5 cannot start | L7/human |
| 0/15 interviews | G1 | owner |

---

## Recently merged (baseline)

| Commit | Summary |
|---|---|
| `9051e6b` | merge: W1-IMPORT-01 CSV import preview and commit |
| `1b9cc67` | merge: W0-E-03 performance baseline at 250 employees |
| `a35f1ea` | chore: ignore smoke output and browser lock storage |
| `7d0a04e` | merge: W0-E-04 Chromium CDP smoke harness |
| `f9c7530` | merge: W0-A-01 250-employee synthetic performance seeder |
| `9234271` | docs: record P2-04a commit and verification status |
| `c0230ef` | feat: attendance administration hardening |
| `e8f9d1e` | docs: record P2-04 |
| `5d01f27` | feat: attendance import, Jalali periods, preflight |
| `86ccdfe` | feat: attendance corrections |
