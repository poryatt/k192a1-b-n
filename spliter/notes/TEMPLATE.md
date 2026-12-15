# <TASK-ID> — <title>

- **Lane:** L?
- **Branch:** `lane/<task-id>`
- **Commit:** `<sha>` (fill after commit)
- **Status:** review
- **Started / finished:** YYYY-MM-DD / YYYY-MM-DD

## Goal

One paragraph: what user-visible or system capability this task adds.

## What changed

- `path/file` — what and why
- migration `<filename>` — tables/columns/indexes
- routes — names and methods

## RED evidence

Command:

```sh
php artisan test --filter=<TestName>
```

Observed: `<test name>` failed because `<intended reason>`. Paste the key lines.

## GREEN evidence

Command:

```sh
php artisan test --filter=<TestName>
php artisan test
```

Observed: `<X tests / Y assertions>` pass; full suite `<X / Y>`.

## Other checks

| Check | Command | Result |
|---|---|---|
| Style | `vendor/bin/pint --test` | pass/fail |
| Full suite | `php artisan test` | pass/fail |
| MariaDB | `DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test` | pass/fail/not run |
| Browser | `node scripts/qa/smoke.mjs ...` | pass/fail/not run |
| Verify | `sh scripts/verify` | pass/fail/not run |

State the engine version when MariaDB was used. Never write "MySQL 8.4".

## Authorization and tenancy

- Policy/permission added:
- Cross-tenant test:
- Unauthorized-role test:

## Audit

- Keys added:
- Redaction checked: yes/no

## Docs deltas (for L5/L0)

- `docs/REQUIREMENTS.md` F0x → proposed status text:
- `docs/database/DATABASE_SCHEMA.md` → tables/columns:
- `docs/api/API_REFERENCE.md` → routes:
- `docs/UI_UX_GUIDELINES.md` → UI rules:
- ADR needed: yes/no, number:

## Risks and limitations

- ...

## Not done

- ...

## For the integrator

- Migration slot used:
- Shared files touched (should be none):
- Merge order notes:
