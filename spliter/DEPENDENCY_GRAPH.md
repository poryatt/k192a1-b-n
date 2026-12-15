# Dependency Graph

**Meaning:** an arrow `A → B` means *B cannot start until A is merged*.
`A ∥ B` means both can run at the same time in separate worktrees.

---

## 1. Wave-level graph

```text
W0 (unblock + evidence)
 ├─ W0-L0-01 ──────────────┐
 ├─ W0-A-01 ──→ W0-E-03   │
 ├─ W0-E-04                │
 ├─ W0-E-01/E-02 (read)    │
 └─ W0-G-01/02 (read/iso)  │
                           ▼
W1 (prototype completion)
 ├─ W1-RULES-01 ∥ W1-HOLIDAY-01
 ├─ W1-RULES-02 → needs RULES-01
 ├─ W1-LEAVE-01 → needs HOLIDAY-01
 ├─ W1-IMPORT-01 → needs L0-01
 └─ W1-IMPORT-02 → needs IMPORT-01 + ENV-01
                           ▼
W2 (payroll mechanism, synthetic only)
 ├─ entry: W1-RULES-01 + W1-HOLIDAY-01 + W1-LEAVE-01 merged
 ├─ W2-PAY-01 → needs RULES-01
 ├─ W2-PAY-02/03/04 → need PAY-01
 ├─ W2-PAY-05 → needs 02+03+04
 ├─ W2-PAY-06 → needs 05
 ├─ W2-PAY-07 → needs 06
 └─ W2-PAY-08 → needs 04
                           ▼
W3 (outputs + ops)
 ├─ W3-OUT-01 → needs PAY-01
 ├─ W3-OUT-02/04/05 → need OUT-01 (+ PAY-05 / PAY-04)
 ├─ W3-OUT-03 → needs OUT-02
 ├─ W3-OUT-06 → needs OUT-02/04/05
 ├─ W3-OUT-07 → needs OUT-06
 ├─ W3-OUT-08 → needs OUT-03/07
 ├─ W3-OPS-01 → needs W0-G-02
 └─ W3-OPS-02 → needs PAY-04
                           ▼
W4 (hardening)
 ├─ W4-QA-01 → needs OUT-08
 ├─ W4-QA-02 → needs QA-01
 ├─ W4-QA-03 → needs E-02 + OUT-08
 ├─ W4-QA-04 → needs PAY-05 + OUT-03
 └─ W4-ENV-* → host/owner
                           ▼
W5 (gated — not startable by an agent)
```

---

## 2. Critical path (code only)

```text
W0-L0-01
→ W1-RULES-01
→ W1-RULES-02
→ W2-PAY-01
→ W2-PAY-04
→ W2-PAY-05
→ W2-PAY-06
→ W2-PAY-07
→ W3-OUT-01
→ W3-OUT-02
→ W3-OUT-06
→ W3-OUT-07
→ W3-OUT-08
→ W4-QA-01
→ W4-QA-02/03/04
→ W4-DOC-01
→ (gate) W5-G4 → W5-VALUES-01 → W5-GOLDEN-01
→ W5-PILOT-01 → W5-RELEASE-01
```

`W1-HOLIDAY-01 → W1-LEAVE-01` is a short side branch and should be merged before
W2 attendance totals are used.

---

## 3. Ready now

| Task | Lane | Why it can start |
|---|---|---|
| W0-L0-01 | L0 | No dependency; unblocks everything |
| W0-A-01 | L3 | Seeder only; needs L0-01 for route-free work, but can start on a branch |
| W0-E-01 | L4 | Read-only audit |
| W0-E-02 | L4 | Read-only audit |
| W0-E-04 | L4 | Standalone script |
| W0-D-01 | L2 | Read-only inventory |
| W0-F-01 | L5 | Read-only reconciliation |
| W0-G-01 | L6 | Read-only evidence |
| W0-G-02 | L6 | Isolated scripts + scratch DB |
| W0-H-01/H-02 | L7 | Human work, no code |
| W0-G-03/G-04 | L6 | Owner/host scheduled |

---

## 4. Not ready — and what blocks it

| Task | Blocker |
|---|---|
| W1-* feature tasks | W0-L0-01 not merged |
| W1-RULES-02 | W1-RULES-01 schema |
| W1-LEAVE-01 | W1-HOLIDAY-01 (working-day counting) |
| W1-IMPORT-02 | `zip`/PhpSpreadsheet approval and install |
| W2-* | W1 rule pack + holiday/leave mechanism |
| W3-* | W2 run lifecycle |
| W4-QA-01 | W3 browser-verified outputs |
| W4-ENV-01 | MySQL 8.4 host/container (currently unavailable) |
| W4-ENV-02/03/04 | Owner decision, TLS certificate, off-host target |
| W5-* | G1, G2 and G4 evidence; do not start |

---

## 5. File-level dependency notes

- `routes/web.php` and `app/Providers/AppServiceProvider.php` are edited **once**
  by W0-L0-01. After that they are frozen.
- `resources/views/partials/audit-map.php` becomes a loader; domain files are
  additive and conflict-free.
- `database/seeders/RolesAndPermissionsSeeder.php` stays additive; each feature
  appends its own permissions. L0 resolves the additive conflict at merge.
- Migrations follow the reserved slots in `CONFLICT_MAP.md` §4. A task that needs
  a new slot files `spliter/requests/<TASK-ID>.md`; it does not invent a
  timestamp.
- `docs/handoff/**` is L0-only. Feature sessions write
  `spliter/notes/<TASK-ID>.md` and L0 promotes the deltas.

---

## 6. Parallelism budget

| Slot | Allowed |
|---|---|
| Coding worktrees | 2 |
| Read-only audit sessions | 1 |
| Browser instance | 1 |
| MariaDB full-suite run | 1 |
| Human validation lane | independent, no code |

At 2 coding tracks the remaining code journey is roughly **half** the
single-session calendar. It does not compress G1/G2/G4, which are human-bound.
