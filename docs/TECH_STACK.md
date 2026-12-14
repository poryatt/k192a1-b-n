# Technology Stack

**Status:** Proposed, verified against current sources on 2026-12-13  
**Baseline source:** `FINAL_REPORT_FA.md`  
**Rule:** The report's architecture is retained. Stale package versions are corrected with evidence; this is not a stack replacement.

---

## 1. Verified baseline

| Layer | Choice | Verified version | Support / notes |
|---|---|---|---|
| OS (production target) | Linux VPS or Windows/XAMPP dev | — | Production parity preferred |
| Web server | Apache 2.4.x | 2.4.72 (Alpine package) | PHP-FPM recommended |
| Language | PHP 8.4.x | 8.4.28 | Security support to 2028-12-31; active support ends 2026-12-31 |
| Framework | Laravel 13.x | 13.46.0 | Requires PHP ^8.3; security fixes to 2028-03-17 |
| Database | MySQL 8.4 LTS | 8.4.13 | Support to 2029-04-30; EOL 2032-04-30 |
| UI | Blade + Bootstrap RTL 5.3.x | 5.3.9 | Local static assets |
| Font | Vazirmatn 33.x | 33.003 | Official variable WOFF2 (`wght` 100–900), self-hosted at `public/fonts/vazirmatn/`, SIL OFL 1.1; SHA-256 recorded in `docs/TYPOGRAPHY.md` |
| JS | Alpine.js 3.x | 3.17.6 | Light interactions only |
| Charts | Chart.js 4.x | 4.6.3 | Only where a chart answers a question |
| Jalali dates | Verta 9.x | 9.3 | Report said “1.x”; corrected |
| Excel | PhpSpreadsheet 5.x | 5.12.0 | Report said “2.x”; verify API |
| RBAC | spatie/laravel-permission 8.x | 8.6.1 | Supports Laravel 12/13; report said “6.x” |
| Queue | Laravel database queue | Laravel 13 | No Redis |
| PDF | Browser print CSS (A4) | — | No server PDF dependency |
| Tests | PHPUnit 12.5.x | Laravel 13 skeleton uses ^12.5.12 | PHPUnit 13 also compatible; 12.5 preferred |
| Formatting | Laravel Pint | Skeleton baseline | Required |
| Static analysis | PHPStan/Larastan (proposed) | Not installed | Add only with approval |
| VCS | Git 2.x | 2.56.1 | Initialize repository in Phase 0 |

## 2. Evidence

| Fact | Source | Date |
|---|---|---|
| Laravel 13.46.0, PHP ^8.3 | Packagist `laravel/framework` | 2026-12-13 |
| Laravel 13 support policy (18 months bug fixes, 2 years security) | `laravel.com/docs/13.x/releases` | 2026-12-13 |
| Laravel 13 skeleton requires PHP ^8.3, PHPUnit ^12.5.12 | `laravel/laravel` 13.x `composer.json` | 2026-12-13 |
| PHP 8.4.28, security to 2028-12-31 | endoflife.date PHP API | 2026-12-13 |
| MySQL 8.4.13 LTS, support to 2029-04-30 | endoflife.date MySQL API | 2026-12-13 |
| Bootstrap 5.3.9, Vazirmatn 33.0.3, Alpine 3.17.6, Chart.js 4.6.3 | npm registry | 2026-12-13 |
| spatie/laravel-permission 8.6.1 supports Laravel 12/13 | Packagist | 2026-12-13 |
| PhpSpreadsheet 5.12.0 requires PHP ^8.2 and extensions | Packagist | 2026-12-13 |
| Verta 9.3 requires PHP ^8.0 | Packagist | 2026-12-13 |

## 3. Version corrections vs the report

| Report | Verified | Reason |
|---|---|---|
| spatie/laravel-permission 6.x | 8.6.1 | 6.x does not target Laravel 13 |
| PhpSpreadsheet 2.x | 5.12.0 | Current major; API must be verified |
| Verta 1.x | 9.3 | Current major; conversion API must be verified |
| PHPUnit 11.x | 12.5.x | Laravel 13 skeleton baseline |
| Bootstrap 5.3.x | 5.3.9 | Same minor line |
| Vazirmatn 33.x | 33.0.3 | Same major line |

Recorded in [`decisions/ADR-002-stack-and-versions.md`](decisions/ADR-002-stack-and-versions.md).

## 4. PHP extension requirements

| Extension | Needed by | Notes |
|---|---|---|
| `ctype`, `filter`, `hash`, `mbstring`, `openssl`, `session`, `tokenizer` | Laravel | Required |
| `pdo_mysql`, `mysqlnd` | MySQL | Required |
| `bcmath` | Money/decimal helpers | Required for precise arithmetic where used |
| `intl` | Persian formatting/validation | Recommended |
| `gd`, `zip`, `xml`, `xmlreader`, `xmlwriter`, `simplexml`, `dom`, `fileinfo`, `iconv`, `zlib` | PhpSpreadsheet | Required if Excel is enabled |
| `opcache` | Production performance | Required |
| `curl` | HTTP client/audits | Recommended |

Verify with `php -m` and Composer's platform check at install time. Do not assume the agent machine reflects the target host.

## 5. Environment matrix

| Environment | Purpose | Stack | Status |
|---|---|---|---|
| Agent VM | **Owner-directed local runtime** | VMware VM, Alpine 3.25, persistent `/dev/sda1` ext4 root, PHP 8.4.28, Composer 2.11.4 PHAR, Git 2.56, Bash 5.3, **MariaDB 11.8.10**, Apache 2.4.72 + mod_php, Node 26, Chromium 158, 30 skills; no MySQL 8.4 | App runs, migrations/tests pass, browser checks exist; reboot rehearsal/off-host backups outstanding; **not MySQL 8.4 or production parity** |
| Developer workstation | Build/debug | Windows + XAMPP (report assumption) or Linux VM | Not provisioned |
| Staging | Migrations, browser/a11y/security tests | PHP 8.4 + MySQL 8.4 + Apache | Not provisioned |
| Production/pilot | Real payroll | PHP 8.4 + MySQL 8.4 + Apache + TLS | Not provisioned |

The Alpine VM is **not** production parity: its `mysql` package is MariaDB 11.8, not MySQL 8.4. The owner directed use of this VM, so MariaDB 11.8 is the local runtime (ADR-011); it must always be labelled “MariaDB, not MySQL 8.4”. Root is now the persistent `/dev/sda1`, but a full reboot rehearsal and off-host backups remain outstanding, so the environment is not yet production-durable. Alpine's `composer` package depends on PHP 8.5, so use the Composer PHAR under PHP 8.4. Provisioning commands and caveats: `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`.

## 6. Frontend assets and build policy

- Bootstrap RTL, Alpine.js and Chart.js are committed as local static assets under `public/vendor/` with licenses; Vazirmatn lives under `public/fonts/vazirmatn/` with `OFL.txt`, `AUTHORS.txt` and `SOURCE.md`.
- Project CSS/JS live under `public/css` and `public/js`.
- No Vite/npm build is required at runtime; no CDN dependency.
- Trade-off: no tree-shaking/bundling. The app is form-heavy and the operational simplicity is worth more than a build pipeline for MVP.

## 7. Dependency policy

1. Verify PHP/package compatibility, maintenance status, and security advisories before installing.
2. Commit `composer.lock`; run `composer audit` in verification.
3. Do not add React, Vue, microservices, Redis, Docker, or speculative packages without a measured requirement and approval.
4. Record significant deviations in an ADR.
5. Prefer first-party Laravel features and the smallest dependency that solves the measured problem.
6. Vendor licenses must be retained for static assets.

## 8. Install-time verification checklist

- [ ] `php -v` is 8.4.x with required extensions.
- [ ] `composer check-platform-reqs` passes.
- [ ] Laravel 13 skeleton installs and `php artisan about` runs.
- [ ] MySQL 8.4 is reachable; `utf8mb4` and strict SQL mode confirmed.
- [ ] `php artisan migrate` works on an empty database.
- [ ] PHPUnit runs a trivial test.
- [ ] `vendor/bin/pint --test` runs.
- [ ] Static assets load locally with no network requests.
- [ ] Queue worker and scheduler run under supervision.
- [ ] Backup/restore smoke test passes.

No item is checked until it has actually been executed and the result recorded.

## 9. Open technology decisions

- PHP 8.4 vs 8.5 before production (8.4 active support ends 2026-12-31).
- Dev environment: Windows/XAMPP vs Linux VM/VPS vs Alpine/MariaDB dev fallback.
- CI provider and MySQL 8.4 service availability.
- Whether PHPStan/Larastan is added in Phase 0 or later.
- Whether Vite is ever justified by measured performance (currently no).
