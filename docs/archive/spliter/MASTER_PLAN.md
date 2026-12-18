# Master Plan

**Baseline:** `9234271` · 106 tests / 674 assertions · PHP 8.4.28 · Laravel 13.46.0 · MariaDB 11.8.10
**Status:** non-production Phase 2 prototype; Phase 0 tail and Phase 1 evidence still open
**Rule:** production implementation stays blocked by G1, G2 and G4.

---

## 1. Where the project actually is

### Built and tested (synthetic data)

| Area | Features | State |
|---|---|---|
| Organization | F01 | Company, branch, department, position |
| People | F02 | Employee file, encrypted national ID + hash index |
| Contracts | F03 | Contracts, allowance values, effective-dated salary changes |
| Identity | F16 | Auth, RBAC, tenant policies, append-only audit, password reset, user admin, read-only accountant |
| Attendance import | F04 | CSV import, strict header, dedupe, pending queue, 10/min throttle |
| Attendance records | F05 | Derived days, incomplete flags, corrections, pagination |
| Attendance correction | F06 | Pending resolve, batch void, accepted-day correction, audit |
| Periods | F07 | Jalali month bounds, unique period, close/reopen, preflight block |

### Not built

| Area | Features | Why it is missing |
|---|---|---|
| Rule packs | F08–F09 | No authoritative 1405 sources; no accountant review |
| Payroll preflight | F10 | No payroll run exists |
| Calculation | F11 | No approved rule pack; no calculation engine |
| Review/approve/lock | F12 | No run lifecycle |
| Payslip | F13 | No payroll item to print |
| Insurance list | F14 | No filing model; portal formats unverified |
| Payroll tax | F15 | No tax brackets/exemption source |
| Backup/restore | F17 | Manual DB dump only; no restore drill, no off-host |
| Deadlines/penalty | F18 | No deadline calendar; penalty rules unverified |
| Validation | G1–G6 | 0/15 interviews, 0 paid pilots, 0 accountants engaged |
| Environment | Phase 0 | MySQL 8.4, PHP-FPM, TLS, off-host backup, N4a |

---

## 2. Remaining journey

| Phase | Goal | Current | What remains |
|---|---|---|---|
| 0 | Environment readiness | ~90% local | MySQL 8.4, PHP-FPM, TLS, off-host backup, reboot, N4a |
| 1 | Validation evidence | Instruments only | 15 interviews (G1), 3 paid commitments (G2), 1405 sources, 2 accountants (G4) |
| 2 | Non-production prototype | ~60% | Leave, holidays, rule mechanism, import preview, payroll mechanism, outputs, ops |
| 3 | Production MVP F01–F18 | Blocked | Replace synthetic values, 20 golden cases, production hardening |
| 4 | Pilots | Blocked | 3 companies × 3 months parallel runs → G3/G5/G6 |
| 5 | Release | Blocked | Pentest, WCAG protocol, 250-employee performance, runbook, commercial |
| 6 | V2 F19–F24 | Deferred | Separate specs after G2 |

---

## 3. Wave plan

| Wave | Goal | Exit criteria | Parallelism |
|---|---|---|---|
| **W0 — Now** | Unblock parallel work and collect missing evidence | Extension points merged; a11y/security/perf baselines recorded; backup drill; Phase 1 launch pack | 2 coding + 1 read-only + human |
| **W1 — Prototype completion** | Leave, holidays, rule mechanism, import preview | F05/F07/F08/F09 mechanism tested; CSV preview committed; XLSX decision | 2 feature tracks |
| **W2 — Payroll mechanism** | Preflight, basis confirmation, calculation, lifecycle | Synthetic payroll run end-to-end; hashes reproducible; lock immutable | 1 schema + 2 services |
| **W3 — Outputs and ops** | Payslip, insurance, tax, backup, deadlines | A4 payslip batch, filings, restore drill, deadline visibility | 2 tracks |
| **W4 — Hardening** | A11y, security, performance, environment | WCAG audit, security fixes, 250-employee baseline, MySQL/FPM/TLS/N4a or documented block | 2 tracks + infra |
| **W5 — Gated** | Production values and pilots | G1/G2/G4 passed; 20 golden cases zero difference; pilot evidence | Human + 1 track |

W1–W3 produce **mechanism**, not legal correctness. Every synthetic rule pack and
calculation is labelled non-production and refused outside `local`/`testing`.

---

## 4. Task index

### W0 — Now

| ID | Lane | Title | Depends | Parallel group |
|---|---|---|---|---|
| W0-L0-01 | L0 | Pre-wire route/audit extension points; reserve migration slots | — | P0-A |
| W0-G-01 | L6 | Environment evidence refresh | — | P0-R |
| W0-G-02 | L6 | Synthetic DB backup/restore scripts + drill | — | P0-A |
| W0-G-03 | L6 | Reboot rehearsal (owner-scheduled) | owner | P0-R |
| W0-G-04 | L6 | MySQL 8.4 provisioning dossier | host | P0-R |
| W0-A-01 | L3 | 250-employee synthetic performance seeder | W0-L0-01 | P0-A |
| W0-E-01 | L4 | Accessibility audit (read-only) | — | P0-R |
| W0-E-02 | L4 | Security baseline review (read-only) | — | P0-R |
| W0-E-03 | L4 | Performance baseline at 250 employees | W0-A-01 | P0-R |
| W0-E-04 | L4 | Repeatable Chromium CDP smoke harness | — | P0-A |
| W0-D-01 | L2 | UI inventory and state-gap map (read-only) | — | P0-R |
| W0-F-01 | L5 | Docs-vs-code reconciliation (read-only) | — | P0-R |
| W0-H-01 | L7 | Phase 1 launch pack (consent, protocol, schedule) | owner | P0-H |
| W0-H-02 | L7 | Rule source register v2 (official 1405 sources) | — | P0-H |

### W1 — Prototype completion

| ID | Lane | Title | Depends | Parallel group |
|---|---|---|---|---|
| W1-RULES-01 | L1 | Rule pack schema + resolver (F08) | W0-L0-01 | P1-A |
| W1-HOLIDAY-01 | L1 | Holidays + workweek + working-day service (F07) | W0-L0-01 | P1-A |
| W1-LEAVE-01 | L1 | Leave types + entries end-to-end (F05) | W1-HOLIDAY-01 | P1-B |
| W1-RULES-02 | L1 | Rule pack admin + approval lock (F08/F09) | W1-RULES-01 | P1-B |
| W1-IMPORT-01 | L1 | CSV mapping + preview + commit (F04) | W0-L0-01 | P1-B |
| W1-ENV-01 | L6 | XLSX runtime dependency approval/install | owner | P1-C |
| W1-IMPORT-02 | L1 | XLSX support (F04) | W1-ENV-01, W1-IMPORT-01 | P1-D |

### W2 — Payroll mechanism

| ID | Lane | Title | Depends | Parallel group |
|---|---|---|---|---|
| W2-PAY-01 | L1/L3 | Payroll schema + models + factories | W1-RULES-01 | P2-A |
| W2-PAY-02 | L1 | Basis confirmation service (F09) | W2-PAY-01 | P2-B |
| W2-PAY-03 | L1 | Payroll preflight (F10) | W2-PAY-01 | P2-B |
| W2-PAY-04 | L1 | Calculation engine (F11) | W2-PAY-01, W1-RULES-01 | P2-B |
| W2-PAY-05 | L1 | Run lifecycle, approval, lock (F12) | W2-PAY-02/03/04 | P2-C |
| W2-PAY-06 | L1 | Payroll HTTP + policies + permissions | W2-PAY-05 | P2-D |
| W2-PAY-07 | L1/L2 | Payroll UI (preflight, itemization, review, lock) | W2-PAY-06 | P2-D |
| W2-PAY-08 | L4 | Synthetic golden harness (20 cases) | W2-PAY-04 | P2-C |
| W2-PAY-09 | L5 | ADR-021/022/023 + F09–F12 docs | W2-PAY-05 | P2-E |

### W3 — Outputs and operations

| ID | Lane | Title | Depends | Parallel group |
|---|---|---|---|---|
| W3-OUT-01 | L1/L3 | Statutory filing schema + models | W2-PAY-01 | P3-A |
| W3-OUT-02 | L1 | Payslip builder + reconciliation (F13) | W2-PAY-05, W3-OUT-01 | P3-B |
| W3-OUT-03 | L2 | A4 payslip print + batch 250 (F13) | W3-OUT-02 | P3-C |
| W3-OUT-04 | L1 | Insurance list + configurable checks (F14) | W3-OUT-01 | P3-B |
| W3-OUT-05 | L1 | Tax report + bracket boundaries (F15) | W2-PAY-04, W3-OUT-01 | P3-B |
| W3-OUT-06 | L1 | Export/print HTTP + auth + audit + checksum | W3-OUT-02/04/05 | P3-C |
| W3-OUT-07 | L2 | Filings/reports/deadline UI | W3-OUT-06 | P3-D |
| W3-OPS-01 | L6 | Backup hardening + restore drill (F17) | W0-G-02 | P3-B |
| W3-OPS-02 | L1 | Deadline visibility, no penalty values (F18) | W2-PAY-04 | P3-B |
| W3-OUT-08 | L4 | Print/browser verification | W3-OUT-03/07 | P3-D |
| W3-OUT-09 | L5 | ADR-024/025 + F13–F18 docs | W3-OUT-08 | P3-E |

### W4 — Hardening

| ID | Lane | Title | Depends | Parallel group |
|---|---|---|---|---|
| W4-QA-01 | L4 | WCAG 2.2 AA audit and first pass | W3-OUT-08 | P4-A |
| W4-QA-02 | L2 | Accessibility fixes | W4-QA-01 | P4-B |
| W4-QA-03 | L4/L1 | Security review fixes | W0-E-02, W3-OUT-08 | P4-B |
| W4-QA-04 | L4 | Performance at 250 (payroll, payslip, import) | W2-PAY-05, W3-OUT-03 | P4-B |
| W4-ENV-01 | L6 | MySQL 8.4 parity run | host | P4-C |
| W4-ENV-02 | L6 | PHP-FPM + TLS | owner | P4-C |
| W4-ENV-03 | L6 | Off-host backup + restore drill | W3-OPS-01 | P4-C |
| W4-ENV-04 | L6 | N4a fresh-machine rehearsal | W4-ENV-02 | P4-D |
| W4-DOC-01 | L5 | Phase 3 readiness package | W4-QA-02/03/04 | P4-E |

### W5 — Gated (do not start before gates)

| ID | Lane | Title | Gate |
|---|---|---|---|
| W5-G1 | L7 | 15 interviews + G1 decision | G1 |
| W5-G2 | L7 | ≥3 paid pilot commitments | G2 |
| W5-G4 | L7 | Two accountants approve rule spec + golden cases | G4 |
| W5-VALUES-01 | L1 | Load approved 1405 pack (data only, no code) | G4 |
| W5-GOLDEN-01 | L4 | 20 accountant-approved golden cases, zero unexplained difference | G4 |
| W5-PILOT-01 | L7 | 3 companies × 3 months parallel runs → G3/G5/G6 | Phase 3 |
| W5-RELEASE-01 | L0/L6 | Phase 5 release readiness | G3/G5/G6 |

---

## 5. Parallel groups

### P0 — Now

- **P0-A (coding, 2 max):** `W0-L0-01` + `W0-A-01` (or `W0-E-04`).
- **P0-R (read-only):** `W0-E-01`, `W0-E-02`, `W0-D-01`, `W0-F-01`, `W0-G-01`.
- **P0-H (human):** `W0-H-01`, `W0-H-02`, `W0-G-03`.

### P1 — Prototype

- **P1-A:** `W1-RULES-01` ∥ `W1-HOLIDAY-01`.
- **P1-B:** `W1-LEAVE-01` ∥ `W1-RULES-02` ∥ `W1-IMPORT-01` (pick 2).
- **P1-C:** `W1-ENV-01` (owner approval).
- **P1-D:** `W1-IMPORT-02` after P1-C.

### P2 — Payroll

- **P2-A:** `W2-PAY-01` alone (schema baseline).
- **P2-B:** `W2-PAY-02` ∥ `W2-PAY-03` ∥ `W2-PAY-04` (pick 2).
- **P2-C:** `W2-PAY-05` + `W2-PAY-08`.
- **P2-D:** `W2-PAY-06` → `W2-PAY-07`.
- **P2-E:** `W2-PAY-09`.

### P3 — Outputs

- **P3-A:** `W3-OUT-01` alone.
- **P3-B:** `W3-OUT-02` ∥ `W3-OUT-04` ∥ `W3-OUT-05` ∥ `W3-OPS-01` ∥ `W3-OPS-02` (pick 2).
- **P3-C:** `W3-OUT-03` ∥ `W3-OUT-06`.
- **P3-D:** `W3-OUT-07` → `W3-OUT-08`.
- **P3-E:** `W3-OUT-09`.

### P4 — Hardening

- **P4-A:** `W4-QA-01`.
- **P4-B:** `W4-QA-02` ∥ `W4-QA-03` ∥ `W4-QA-04` (pick 2).
- **P4-C:** `W4-ENV-01` ∥ `W4-ENV-02` ∥ `W4-ENV-03` (infra, one at a time).
- **P4-D:** `W4-ENV-04`.
- **P4-E:** `W4-DOC-01`.

---

## 6. Critical path

```
W0-L0-01
  → W1-RULES-01 → W1-RULES-02
  side branch: W1-HOLIDAY-01 → W1-LEAVE-01 (merge before W2)
  → W2-PAY-01 → W2-PAY-02/03/04
  → W2-PAY-05 → W2-PAY-06 → W2-PAY-07
  → W3-OUT-01 → W3-OUT-02/04/05
  → W3-OUT-06 → W3-OUT-07 → W3-OUT-08
  → W4-QA-01/02/03/04 → W4-DOC-01
  → W5-G4 → W5-VALUES-01 → W5-GOLDEN-01
  → W5-PILOT-01 → W5-RELEASE-01
```

The **business critical path is longer** than the code path: G1 interviews and G4
accountant review are human-dependent. Code can reach W4 readiness while G1/G2/G4
are still open, but production cannot start.

---

## 7. Gate discipline

| Gate | Evidence | Owner | Status |
|---|---|---|---|
| G1 | 15 interviews, ≥8/15 top-3 payroll/insurance pain | L7 | Open, 0/15 |
| G2 | ≥3 credible paid pilot commitments | L7 | Open, 0 |
| G3 | Parallel runs with zero unexplained differences | L7 | Blocked by Phase 3 |
| G4 | Two accountants approve rule spec + golden cases | L7 | Open, 0 |
| G5 | Realistic support during critical periods | L0/L7 | Open |
| G6 | Demonstrated willingness to pay | L7 | Open |

Rules:

1. W1–W3 never claim a gate passed.
2. Synthetic rule packs carry `is_synthetic = true`; production refuses them.
3. W5 values are loaded as data, not code. No code change should be needed to
   replace a synthetic pack with an approved one.
4. A gate can only be marked passed by an owner-signed record in
   `docs/validation/`, with artifacts.

---

## 8. What is deliberately not split

- **Legal interpretation.** One accountant-reviewed rule specification, not one
  per agent.
- **Production rule values.** One approved pack, loaded once.
- **Final integration.** One L0 merge queue, not parallel merges to `main`.
- **MySQL 8.4 evidence.** One host, one full-suite run.
- **Security sign-off.** One review record, even if fixes are split.
- **Payroll approval policy.** One owner decision (proposed: owner-only approve).

---

## 9. What "faster" means here

- W0 unblocks safe parallelism.
- W1–W3 can run two feature tracks at a time, roughly halving the code calendar.
- The human gates (G1/G2/G4) do **not** speed up with more agents; they need the
  owner, interviewees and accountants.
- The fastest overall path is to run code waves and validation waves **at the same
  time**, not to add more coders.
