# Conflict Map

**Purpose:** prevent two sessions from editing the same file or runtime resource.
**Rule:** one writer per file per merge window. If a file is not listed as yours,
do not edit it.

---

## 1. File ownership

### L0 — Integrator

| Path | Notes |
|---|---|
| `spliter/**` | Plan, status, notes index |
| `docs/handoff/**` | Current state, next steps, known issues, completed tasks |
| `CHANGELOG.md` | Release notes |
| `composer.json`, `composer.lock` | Dependency changes only via approved task |
| `.gitignore`, `.editorconfig`, `.gitattributes` | Repository hygiene |
| Merge commits on `main` | Only L0 merges |

### L1 — Feature Builder (vertical)

A feature task owns **new files** for that feature only:

- Its migration file (slot reserved below).
- Its models, factories, services, controllers, requests, policies.
- Its route module under `routes/modules/`.
- Its views under `resources/views/<feature>/`.
- Its feature test file(s).
- Additive entries in shared files listed in §2.

### L2 — UI / UX

| Path | Notes |
|---|---|
| `resources/views/layouts/**` | App, auth, guest shells |
| `resources/views/partials/**` | Except `audit-map.php` (L0 owns loader, feature owns domain file) |
| `resources/views/components/**` | Shared components |
| `public/css/**` | Tokens, app CSS, print CSS |
| `public/js/**` | Local scripts |
| `docs/testing/UI_*`, `docs/TYPOGRAPHY.md` drafts | Via note; L5 integrates |

### L3 — Data / DB

| Path | Notes |
|---|---|
| `database/seeders/PerformanceSeeder.php` | Synthetic 250-employee dataset |
| `database/seeders/SyntheticRulePackSeeder.php` | Authored by W1-RULES-01 (L1); L3 reviews for schema/data safety only |
| Migration **review** | No direct edit of another task's migration |
| `docs/database/DATABASE_SCHEMA.md` drafts | Via note; L5 integrates |

### L4 — QA / Verification

| Path | Notes |
|---|---|
| `scripts/qa/**` | Browser/CDP harness, probes |
| `docs/testing/A11Y_*`, `SECURITY_*`, `PERFORMANCE_*`, `OUTPUT_VERIFICATION.md`, `PAYROLL_GOLDEN_*`, `UI_*` | Audit and verification evidence |
| `tests/Feature/Qa*.php` | Independent regression tests only |
| No product code edits | Fixes go to L1/L2 tasks |

### L5 — Docs / ADR

| Path | Notes |
|---|---|
| `docs/decisions/**` | ADRs |
| `docs/plans/**` | Roadmap and implementation plan |
| `docs/REQUIREMENTS.md` | Feature status and acceptance |
| `docs/database/DATABASE_SCHEMA.md` | Canonical schema doc |
| `docs/api/API_REFERENCE.md` | Routes and contracts |
| `docs/SECURITY.md` | Security assumptions and controls |
| `docs/UI_UX_GUIDELINES.md` | UI rules |
| `README.md`, `PRODUCT.md` | Product-level docs |

### L6 — Environment / Infra

| Path | Notes |
|---|---|
| `scripts/dev-services`, `scripts/verify`, `scripts/db-*` | Runtime and backup scripts |
| `docs/testing/ENVIRONMENT_EVIDENCE.md`, `BACKUP_RESTORE_DRILL.md`, `N4A_REHEARSAL.md` | Environment/ops evidence (L4 owns the other `docs/testing/*` files) |
| `config/**` | Only with an approved environment task |
| `.env.example` | Never `.env` committed |
| Apache/PHP/DB configuration | Outside the repo; document in handoff |
| `docs/INFRASTRUCTURE_*` drafts | Via note; L5 integrates |

### L7 — Validation / Business

| Path | Notes |
|---|---|
| `docs/validation/**` | Interviews, consent, pilots, rule sources, gate evidence |
| No product code | Business evidence only |

---

## 2. Shared files and how to change them

| File | Owner | Change rule |
|---|---|---|
| `routes/web.php` | L0 | **Pre-wired once** in W0-L0-01. Feature tasks edit only `routes/modules/<feature>.php`. |
| `app/Providers/AppServiceProvider.php` | L0 | Pre-wired once. Feature tasks avoid it; use route-file `throttle:` strings and policy auto-discovery. |
| `resources/views/partials/audit-map.php` | L0 | Pre-wired as a loader in W0-L0-01. Feature tasks add `partials/audit-map/<domain>.php`. |
| `resources/views/partials/audit-map/<domain>.php` | Feature | New file per feature; append-only keys. |
| `database/seeders/RolesAndPermissionsSeeder.php` | Additive | Feature task appends permission names and role grants. L0 resolves additive conflicts. |
| `database/seeders/DatabaseSeeder.php` | L0 | Feature demo seeders are added by L0 at merge. |
| `resources/views/layouts/app.blade.php` | L2 | Navigation changes only by L2, after feature merge. |
| `resources/views/partials/nav/**` | L2 | New module nav partial; L2 integrates. |
| `config/**` | L6 | Approved environment task only. |
| `phpunit.xml` | L6 | Test environment changes only with L0 approval. |
| `composer.json` / `composer.lock` | L0 | Dependency task + owner approval + audit. |

---

## 3. Pre-wired extension points (W0-L0-01)

W0-L0-01 creates `routes/modules/attendance.php` (the existing attendance routes
moved verbatim) and the glob loader, so feature tasks never edit
`routes/web.php`. Each feature then creates **its own** module file when it
merges; the filenames below are reserved, not pre-created:

```text
routes/modules/attendance.php    # W0-L0-01
routes/modules/time.php          # W1-HOLIDAY-01
routes/modules/leave.php         # W1-LEAVE-01
routes/modules/rules.php         # W1-RULES-02
routes/modules/payroll.php       # W2-PAY-06
routes/modules/filings.php       # W3-OUT-06
routes/modules/ops.php           # W3-OPS-02
```

Inside the existing `auth` + `active` group in `routes/web.php`:

```php
foreach (glob(base_path('routes/modules/*.php')) ?: [] as $moduleRoutes) {
    require $moduleRoutes;
}
```

Audit map loader:

```text
resources/views/partials/audit-map.php          # loader, returns merged array
resources/views/partials/audit-map/base.php     # sensitive list + system.seeded (W0-L0-01)
resources/views/partials/audit-map/auth.php     # existing auth labels (W0-L0-01)
resources/views/partials/audit-map/users.php    # existing user labels (W0-L0-01)
resources/views/partials/audit-map/organization.php # branches/departments/positions/company (W0-L0-01)
resources/views/partials/audit-map/people.php   # employee labels (W0-L0-01)
resources/views/partials/audit-map/contracts.php # contracts/allowances/salary (W0-L0-01)
resources/views/partials/audit-map/attendance.php # attendance labels (W0-L0-01)
resources/views/partials/audit-map/leave.php    # added by leave task (append-only)
resources/views/partials/audit-map/rules.php    # added by rules task
...
```

Domain files are merged alphabetically by `glob()`. Keys must stay unique across
files; duplicate keys are resolved by the later filename, so do not duplicate.

Policy discovery:

- Laravel 13 discovers `App\Policies\<Model>Policy` by convention; verified by
  `tests/Feature/ExtensionPointsTest.php`. All nine explicit `Gate::policy(...)`
  registrations were removed in W0-L0-01.
- If a future package disables discovery, register policies once in
  `AppServiceProvider` as part of an L0 task, never per feature.

Navigation:

- Feature tasks do **not** edit the layout.
- L2 adds the nav item after the feature merges, using `Route::has()` guards.

---

## 4. Migration slots

Only one migration may use a timestamp. Reserve before writing.

| Slot | Task | Filename |
|---|---|---|
| 000700 | W1-LEAVE-01 | `2026_12_15_000700_create_leave_tables.php` |
| 000710 | W1-RULES-01 | `2026_12_15_000710_create_rule_pack_tables.php` |
| 000720 | W1-HOLIDAY-01 | `2026_12_15_000720_create_holiday_and_workweek_tables.php` |
| 000730 | W1-IMPORT-01 | `2026_12_15_000730_create_attendance_import_previews_table.php` |
| 000800 | W2-PAY-01 | `2026_12_16_000800_create_payroll_run_tables.php` |
| 000810 | W2-PAY-01 | `2026_12_16_000810_create_payroll_item_tables.php` |
| 000820 | W2-PAY-01 | `2026_12_16_000820_create_payroll_preflight_issues_table.php` |
| 000830 | W2-PAY-02 | `2026_12_16_000830_create_basis_confirmations_table.php` |
| 000900 | W3-OUT-01 | `2026_12_17_000900_create_statutory_filing_tables.php` |
| 000905 | W3-OUT-02 | `2026_12_17_000905_create_payslip_snapshots_table.php` |
| 000910 | W3-OPS-02 | `2026_12_17_000910_create_deadline_tables.php` |
| 001000+ | Future | Ask L0 before using |

Rules:

- Never rename or edit a merged migration.
- New columns on an existing table go in a new migration with the next slot.
- A task that needs a slot not listed asks L0 via `spliter/requests/<TASK-ID>.md`.
- Migrations must be reversible or explicitly documented as forward-only.

---

## 5. Runtime resources

| Resource | Rule |
|---|---|
| SQLite `:memory:` | Default test DB; parallel-safe. Every task uses it. |
| MariaDB `kabin_payroll_test` | Single-writer. Lock: `storage/framework/locks/mariadb-test.lock`. Only L0/L3 runs the full suite there. |
| MariaDB `kabin_payroll` | Dev/demo DB. Single-writer. Lock: `storage/framework/locks/dev-db.lock`. |
| Browser | Chromium is single-writer. Lock: `storage/framework/locks/browser.lock`. No parallel browser runs on this VM. |
| Port 8080 | Apache shared demo. Do not run `migrate:fresh` on `kabin_payroll` while it is in use. |
| Port 8081/8082 | Per-lane `php artisan serve` with a dedicated `DB_DATABASE`. |
| Worktrees | `/home/worktrees/<task-id>`; max two at once; `vendor/` ~78 MB each. |
| Composer cache | Shared `~/.composer/cache`; read-only during tests. |
| Disk | Keep at least 500 MB free; remove merged worktrees promptly. |

### Lock protocol

Before using a single-writer resource:

```sh
mkdir -p storage/framework/locks
# create atomically; fail if it exists
set -C
echo "$(date -Is) $$" > storage/framework/locks/browser.lock
```

Remove the lock when done. If a lock is stale, verify no process is running
before deleting it.

---

## 6. Cross-lane requests

If your task needs a change outside its ownership, write
`spliter/requests/<TASK-ID>.md`:

```markdown
# Request — <TASK-ID>
- **Needed by:** <date>
- **Target path:** <file>
- **Change:** <exact change>
- **Why:** <reason>
- **Risk:** <low/medium/high>
- **Suggested owner:** L0/L2/L3/L6
```

L0 schedules it; do not edit the target file yourself.

---

## 7. Merge conflict rules

1. **Additive conflicts** (permissions, audit labels, nav items, docs indexes):
   keep both sides, order alphabetically, run tests.
2. **Schema conflicts** (same table altered by two tasks): stop; the later task
   must rebase on the earlier migration and add a new migration.
3. **Route conflicts** (same URI): stop; choose one owner and record the decision
   in the task note.
4. **Behavior conflicts** (two different rules for the same case): stop; L0 asks
   the owner/accountant; do not guess.
5. **Test conflicts** (same test name): rename to include the task ID.

Never resolve a conflict by deleting the other side's test or migration.
