# Merge Protocol

**Principle:** feature sessions never merge themselves. L0 integrates in a
single queue so `main` always passes the full suite.

---

## 1. Branch and worktree

```sh
cd /home/project
git fetch --all --prune
git worktree add /home/worktrees/<task-id> -b lane/<task-id> main
cd /home/worktrees/<task-id>
composer install --no-interaction --prefer-dist
cp /home/project/.env .env
```

- Branch name: `lane/<task-id>` (lowercase, hyphens), e.g. `lane/w1-leave-01`.
- One task per branch. Do not mix two tasks.
- Rebase on `main` before handoff:
  ```sh
  git fetch origin
  git rebase origin/main
  ```
- Never force-push `main`. Never rewrite a shared branch.

---

## 2. Task start

1. Confirm status is `ready` in `spliter/STATUS.md`.
2. Mark it `wip` and add your branch name.
3. Reserve migration/route/doc slots if the task needs them.
4. Write the failing test **before** production code.
5. Capture the RED output in the note.

---

## 3. Task note (required)

Create `spliter/notes/<TASK-ID>.md`:

```markdown
# <TASK-ID> — <title>

- **Lane:** L1
- **Branch:** lane/<task-id>
- **Commit:** <sha>
- **Status:** review

## What changed
- ...

## RED evidence
Command:
```
<command>
```
Result: <failing test name + intended failure>

## GREEN evidence
Command:
```
<command>
```
Result: <X tests / Y assertions passed>

## Other checks
- `vendor/bin/pint --test`: pass/fail
- Full suite: pass/fail (or why not run)
- MariaDB: pass/fail/not run (state DB name; never say MySQL 8.4)
- Browser: pass/fail/not run (state widths and console errors)

## Docs deltas
- `docs/REQUIREMENTS.md` F0x status: <proposed text>
- `docs/database/DATABASE_SCHEMA.md`: <tables/columns>
- `docs/api/API_REFERENCE.md`: <routes>
- ADR needed: yes/no, number

## Risks / limitations
- ...

## Not done
- ...
```

Do not edit canonical docs directly unless the task card says so. L5/L0 integrates
the deltas.

---

## 4. Commit format

```text
feat(<area>): <short title> [<TASK-ID>]

<body: what and why, key decisions, limitations>
```

Examples:

```text
feat(time): add leave types and entries [W1-LEAVE-01]
feat(rules): add effective-dated rule pack resolver [W1-RULES-01]
feat(payroll): add synthetic calculation engine [W2-PAY-04]
```

Rules:

- One logical change per commit.
- Do not commit `.env`, `vendor/`, generated storage, screenshots with real data,
  or the pre-existing untracked `.opencode/` / `install-*.sh` files.
- Include the migration and its test in the same commit.
- Do not commit a failing test as "done".

---

## 5. Integration queue order

L0 merges in this order to keep `main` green:

1. **Migrations and seeders** (ascending timestamp).
2. **Models and domain services.**
3. **HTTP layer** (controllers, requests, policies, routes).
4. **Views and CSS.**
5. **Tests and QA scripts.**
6. **Docs and ADRs.**
7. **Handoff and changelog.**

If two branches conflict, the earlier migration/schema branch merges first; the
later branch rebases and adds a new migration if needed.

---

## 6. Integration checks

L0 runs, in order:

```sh
php artisan test
vendor/bin/pint --test
sh scripts/verify
```

If the task changed schema, also:

```sh
# single-writer MariaDB test DB, never call it MySQL 8.4
DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test \
  php artisan migrate:fresh --seed --force
DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test \
  php artisan test
```

If the task changed UI, also:

```sh
# browser lock held; dedicated DB / port
DB_DATABASE=kabin_ui_check php artisan migrate:fresh --seed
DB_DATABASE=kabin_ui_check php artisan serve --port=8081
node scripts/qa/smoke.mjs --base=http://127.0.0.1:8081
```

Record exact commands and results in the task note and
`docs/handoff/CURRENT_STATE.md`.

---

## 7. Review checklist

Before merging, L0 checks:

- [ ] The failing test was RED for the intended reason.
- [ ] The test is GREEN and the full suite passes.
- [ ] Pint passes.
- [ ] No new legal/tax/insurance value is hard-coded or seeded as real.
- [ ] Synthetic data is labelled; production guard still refuses it.
- [ ] Server-side authorization exists for every new route.
- [ ] Tenant scope is enforced on queries, exports and jobs.
- [ ] Audit entries are append-only and redacted.
- [ ] Persian validation messages and RTL rendering are correct.
- [ ] Empty/loading/error/disabled/permission states exist where relevant.
- [ ] No secrets, real PII or credentials in the diff.
- [ ] Docs deltas are present in the note.
- [ ] Migration is reversible or documented forward-only.
- [ ] No unrelated file was reformatted.

---

## 8. Conflict resolution

| Conflict | Action |
|---|---|
| Additive (permissions, labels, nav, docs index) | Keep both, order alphabetically, run tests |
| Same migration timestamp | Later task takes the next reserved slot |
| Same route URI | Stop; one owner; record decision |
| Same behavior with different rules | Stop; L0 asks owner/accountant; no guessing |
| Test name collision | Rename with the task ID |
| Formatting-only conflict | Re-run Pint on the merged files |

Never delete the other side's test, migration or audit entry to make a merge pass.

---

## 9. Rollback

- Before merge: drop the branch/worktree.
- After merge, before deploy: `git revert <sha>` (never `reset --hard` on shared
  history).
- Data rollback: restore from the pre-merge backup; do not hand-edit payroll or
  audit rows.
- If a migration is already applied in a shared DB, write a new corrective
  migration; do not edit the applied one.

---

## 10. After merge

L0 updates:

1. `spliter/STATUS.md` — task `merged`, commit SHA.
2. `docs/handoff/CURRENT_STATE.md` — what exists now, exact test counts, gaps.
3. `docs/handoff/COMPLETED_TASKS.md` — one line with evidence.
4. `docs/handoff/KNOWN_ISSUES.md` — new/resolved issues.
5. `docs/handoff/NEXT_STEPS.md` — next ready tasks.
6. `CHANGELOG.md` — if user-visible.
7. `docs/REQUIREMENTS.md` / schema / API docs — via L5 if the task had deltas.

Then remove the worktree:

```sh
git worktree remove /home/worktrees/<task-id>
```

---

## 11. Definition of merged

A task is merged only when:

- It is on `main` with a merge commit or fast-forward.
- `php artisan test` passes on `main`.
- Pint passes on `main`.
- The task note is linked from `STATUS.md`.
- Handoff docs reflect the new state.
- No worktree or lock is left behind.
