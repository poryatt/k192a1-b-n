# W1-RULES-01 — Rule pack schema, resolver and guards

- **Lane:** L1
- **Branch:** `lane/W1-RULES-01`
- **Commit:** `677fdd6` (merged in `abfa8c4`)
- **Status:** merged
- **Started / finished:** 2026-12-15 / 2026-12-15

## What changed

- Migration `2026_12_15_000710_create_rule_pack_tables.php` adds `rule_packs`
  and `rule_values` with effective-date indexes and a canonical checksum.
- `App\Models\RulePack` (nullable company scope, status, synthetic flag,
  checksum) and `App\Models\RuleValue` (exactly one typed value column).
- `App\Services\Rules\RulePackRegistry` creates packs/values, refuses duplicate
  global packs that the nullable unique index cannot catch, and records
  accountant sign-off metadata.
- `App\Services\Rules\RulePackResolver` selects company → global approved packs
  by effective date, refuses ambiguity/missing packs/synthetic packs outside
  `local`/`testing`, and resolves typed values.
- `App\Exceptions\Rules\*` domain exceptions with Persian messages.
- `SyntheticRulePackSeeder` creates two adjacent, obviously fake packs; it is
  **not** registered in `DatabaseSeeder` and only runs in `local`/`testing`.
- `resources/views/partials/audit-map/rules.php` adds Persian labels for the
  future pack admin UI.

## RED evidence

Command:

```sh
php artisan test tests/Feature/RulePackTest.php
```

Result: 11 tests, 0 passed, 11 errors — `Target class
[App\Services\Rules\RulePackRegistry] does not exist.` (missing implementation;
the test file was written first).

## GREEN evidence

Command:

```sh
php artisan test tests/Feature/RulePackTest.php
```

Result: 12 tests / 27 assertions passed.

## Other checks

- `vendor/bin/pint --test`: pass (whole project).
- Full suite: pass — 122 tests / 723 assertions (SQLite `:memory:`).
- MariaDB: pending L0 merge run (`kabin_payroll_test`).
- Browser: not run — no UI markup in this task.

## Docs deltas

- `docs/database/DATABASE_SCHEMA.md`: add `rule_packs` and `rule_values`.
- `docs/api/API_REFERENCE.md`: no routes yet (W1-RULES-02 adds the admin).
- `docs/REQUIREMENTS.md` F08: rule-pack schema/resolver exists; no legal value,
  no approval UI and no G4 claim.
- ADR needed: yes, recommended ADR for the canonical checksum and synthetic
  production guard (L5 integrates).

## Risks / limitations

- The checksum is recomputed by a `RuleValue` model event; bulk SQL updates that
  bypass Eloquent would leave it stale. W1-RULES-02 must use Eloquent.
- `company_id` is nullable, so global uniqueness is service-enforced only.
- The resolver assumes a single approved pack per scope/date; overlapping
  approved ranges are a hard error by design.
- `RulePackRegistry::approve()` stores evidence metadata only; it does not
  replace G4 or validate any legal value.

## Not done

- Rule-pack admin UI, draft editing and approval HTTP flow (W1-RULES-02).
- Any real legal/tax/insurance/labour key or value.
- G4 review or approval.
