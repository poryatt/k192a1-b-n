# Phase 0 Completion Record

**Status:** **Partially complete — local scaffold verified; target-host parity NOT complete**
**Date:** 2026-12-13
**Related:** `docs/plans/IMPLEMENTATION_PLAN.md` §2, `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §6/§9, `docs/handoff/NEXT_STEPS.md` N2–N4a

> This record replaces the template for the fields that are actually evidenced. Fields that depend on the owner's Linux VM/VPS (MySQL 8.4, Apache, TLS, fresh-machine rehearsal) are marked **NOT DONE**. Do not read this document as final Phase 0 acceptance.

---

## 1. Approval and scope

- Owner approval reference (dated): `docs/validation/OWNER_DECISION_2026-12-13.md` §3.1 — Phase 0 start authorized 2026-12-13.
- Approved scope: Git hygiene / local toolchain / Laravel 13 scaffold / Persian RTL shell / local assets / quality baseline / handoff.
- Explicitly out of scope: payroll or insurance logic; 1405/1406 rule values; real employee or payroll data; authentication/RBAC implementation; database domain schema; statutory exports; production deployment; VPS provisioning in this container.
- Overrides or exceptions: local smoke tests use SQLite because MySQL 8.4 is unavailable on Alpine. This is **not** parity and must not be cited as MySQL evidence.

## 2. Operator and repository

- Date/time (UTC): 2026-12-13T14:04:14Z (environment capture); scaffold commit 2026-12-13.
- Operator / model: OpenCode agent (DeepSeek V4.1 Flash Free) under owner instruction.
- Repository URL or transfer method: local repository at `/home/project` (no remote configured).
- Repository commit: **`6e9980a`** — `feat: scaffold Laravel 13 with local Persian RTL shell (Phase 0)`; baseline `81cc41c`.
- Branch: `main`.
- Git status after setup: clean after `6e9980a`; this record and its documentation updates are committed afterwards.
- Copied with `.git` history? Yes — history preserved, no reset or rewrite.

## 3. Target host

- Provider / environment: **Alpine Linux container (agent sandbox)**. The owner's parity host is a Linux VM/VPS, not yet provided.
- Hostname / IP (no secrets): `alpin121` (local container).
- OS / distribution / version: Alpine Linux 3.25.0 (musl).
- Kernel / architecture: `7.3.7-1-virt`, x86_64.
- CPU / RAM / disk free: 2 vCPU / 2.3 GB RAM / ~564 MB free on a 1.2 GB tmpfs at capture time.
- Timezone / locale: system `UTC`; no `locale` binary installed. Application timezone `UTC`, locale `fa`.
- Domain / DNS: none (local `php artisan serve` on `127.0.0.1`).
- TLS certificate / renewal method: **none — not provisioned**.
- Firewall / open ports: none exposed beyond the loopback smoke server.

## 4. Toolchain versions

| Component | Command | Actual result |
|---|---|---|
| PHP | `php -v` | `PHP 8.4.28 (cli) (built: Nov 19 2026 19:43:51) (NTS)` |
| PHP extensions | `php -m` | bcmath, ctype, curl, date, dom, fileinfo, filter, gd, hash, iconv, intl, json, libxml, mbstring, mysqli, mysqlnd, openssl, pcntl, pcre, PDO, pdo_mysql, pdo_sqlite, Phar, posix, random, readline, Reflection, session, SimpleXML, SPL, sqlite3, standard, tokenizer, xml, xmlreader, xmlwriter, Zend OPcache, zip, zlib |
| Composer | `composer --version` | `Composer version 2.11.4 2026-12-09 16:36:26`, running on PHP 8.4.28 (PHAR, not Alpine's php85 package) |
| Composer platform check | `composer check-platform-reqs` | Passed — all required platform packages satisfied on PHP 8.4.28 |
| Laravel | `php artisan --version` | `Laravel Framework 13.46.0` |
| MySQL | `mysql --version` | **NOT INSTALLED** (`mysql: not found`) |
| MySQL connection | `mysql -e "SELECT VERSION(), @@character_set_server, @@collation_server, @@time_zone;"` | **NOT RUN — no MySQL server** |
| Apache | `apache2ctl -v` / `httpd -v` | **NOT INSTALLED** |
| Node / npm (if used) | `node --version` / `npm --version` | NOT INSTALLED; not used (no Vite/npm runtime) |
| Git | `git --version` | `git version 2.56.1` |
| Bash (needed by installer script) | `bash --version` | `GNU bash, version 5.3.9(1)-release (x86_64-alpine-linux-musl)` |
| OpenCode | `opencode --version` | `opencode v2.5.1` |

Composer direct dependencies (from `composer.lock`): `laravel/framework v13.46.0`, `laravel/tinker v3.2.0`, `laravel/pao v1.1.6`, `laravel/pint v1.32.3`, `phpunit/phpunit 12.5.48`, `nunomaduro/collision v8.9.6`.

## 5. Services and paths

- Application root: `/home/project`.
- Web document root: `public/` (not served by Apache here; `php artisan serve` used for smoke).
- PHP-FPM service / socket: **NOT PROVISIONED**.
- Apache service / vhost file: **NOT PROVISIONED**.
- MySQL service / socket / port: **NOT PROVISIONED**.
- Queue worker command / supervisor: `php artisan queue:work` documented; **NOT EXERCISED** (no jobs).
- Scheduler command / cron: `php artisan schedule:work` / cron entry documented; **NOT EXERCISED**.
- Log locations: `storage/logs/laravel.log`.
- Backup location / schedule: **NOT CONFIGURED**.
- Secret storage location (no values): local `.env` (git-ignored); no secrets committed. `.env.example` contains placeholders only.

## 6. Database and application configuration

- Database name: `kabin_payroll` (target, `.env.example`); local smoke uses `database/database.sqlite` (git-ignored).
- Database user (no password): `kabin` (target placeholder).
- Charset / collation: **NOT VERIFIED** — requires MySQL 8.4 host (`utf8mb4` / `utf8mb4_0900_ai_ci` intended).
- Strict SQL mode: **NOT VERIFIED** — requires MySQL 8.4 host.
- `.env` created from `.env.example`? Yes for local smoke; local `.env` keeps SQLite and a generated `APP_KEY`.
- `APP_KEY` generated per environment? Yes locally; not committed.
- `APP_ENV` / `APP_DEBUG`: `local` / `true` (development only).
- `APP_URL`: `http://localhost:8000`.
- Queue / cache / session drivers: `database` / `database` / `database` (target and `.env.example`); tests use `sync` / `array` / `array`.
- Locale / timezone: `fa` / `UTC` (Jalali dates are a presentation concern; storage stays UTC).

## 7. Commands and evidence

```text
# environment
$ php -v
PHP 8.4.28 (cli) (built: Nov 19 2026 19:43:51) (NTS)

$ composer --version
Composer version 2.11.4 2026-12-09 16:36:26
PHP version 8.4.28 (/usr/bin/php84)

$ git --version
git version 2.56.1

$ uname -a
Linux alpin121 7.3.7-1-virt #2-Alpine SMP PREEMPT_DYNAMIC 2026-12-02 11:22:33 x86_64 Linux

$ mysql --version
/bin/sh: mysql: not found

$ apache2ctl -v
not-installed

# laravel
$ php artisan --version
Laravel Framework 13.46.0

$ php artisan about --only=environment,drivers
Application Name .. کابین حقوق و بیمه ۱۴۰۵
Laravel Version .. 13.46.0
PHP Version .. 8.4.28
Composer Version .. 2.11.4
Environment .. local
Debug Mode .. ENABLED
Timezone .. UTC
Locale .. fa
Database .. sqlite
Queue .. database
Session .. database

# database (SQLite smoke only)
$ php artisan migrate:status
3 framework migrations ran (users, cache, jobs) on local SQLite.
NOT MySQL 8.4 evidence.

# tests / style / audit
$ php artisan test
{"tool":"phpunit","result":"passed","tests":4,"passed":4,"assertions":16,"duration_ms":487}

$ vendor/bin/pint --test
{"tool":"pint","result":"passed"}

$ composer audit
No security vulnerability advisories found.

$ sh scripts/verify
== environment ==
PHP 8.4.28 (cli) ...
Composer version 2.11.4 ...
== local assets ==
ok: public/vendor/bootstrap/bootstrap.rtl.min.css
ok: public/vendor/bootstrap/bootstrap.bundle.min.js
ok: public/vendor/vazirmatn/Vazirmatn-variable.woff2
ok: public/vendor/alpinejs/alpine.min.js
ok: public/vendor/chart.js/chart.umd.min.js
ok: public/css/app.css
== tests ==
{"tool":"phpunit","result":"passed","tests":4,"passed":4,"assertions":16,"duration_ms":303}
== style ==
{"tool":"pint","result":"passed"}
== dependency audit ==
No security vulnerability advisories found.
verify: all local checks passed

# HTTP smoke (php artisan serve, 127.0.0.1:8123)
GET /                                          -> 200
GET /css/app.css                               -> 200 text/css
GET /vendor/bootstrap/bootstrap.rtl.min.css    -> 200 text/css
GET /vendor/vazirmatn/Vazirmatn-variable.woff2 -> 200 font/woff2
GET /vendor/alpinejs/alpine.min.js             -> 200 application/javascript
GET /not-found-page                            -> 404 (Persian RTL shell)
HTML contains dir="rtl", lang="fa", Persian copy; no cdn.jsdelivr.net URL.

# skills
$ bash /tmp/verify-skills.sh
verified=30 mismatched=0 missing=0
```

## 8. Phase 0 acceptance checks

- [x] `git status` clean; baseline and scaffold commits exist (`81cc41c`, `6e9980a`).
- [x] PHP 8.4.x with required extensions; `composer check-platform-reqs` passes.
- [ ] MySQL 8.4.x connection verified; charset/timezone confirmed. **NOT DONE — no MySQL 8.4 host.**
- [ ] Apache serves the application; URL rewriting and PHP handler verified. **NOT DONE — no Apache host.**
- [x] `.env.example` contains no secrets; `.env` is git-ignored.
- [x] `php artisan about` runs.
- [x] Trivial PHPUnit tests pass (4 tests / 16 assertions).
- [x] Pint passes.
- [x] `composer audit` recorded (no advisories).
- [x] Local assets load without CDN requests.
- [ ] RTL shell renders; keyboard focus visible. **Rendered and CSS present; no browser/keyboard pass run.**
- [ ] Queue worker and scheduler commands documented. **Documented, not exercised.**
- [ ] Backup/restore smoke test recorded. **NOT DONE — no application database.**
- [x] No real employee/payroll data exists.
- [x] No gate claimed passed.

## 9. Fresh-machine handoff rehearsal

- Rehearsal date / operator: **NOT PERFORMED**
- Clean machine/container used: none (no second host/container; Docker excluded)
- Repository copy method (Git clone/bundle/folder): not exercised
- Followed `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §6 from scratch? No
- Time to productive environment: not measured
- Steps that failed or were ambiguous: not measured
- Documentation fixes made: none from a rehearsal
- Remaining owner-provided inputs (access, DNS, secrets): VPS access, domain/DNS, TLS method, MySQL credentials
- Can a fresh model run the verification and tests? **Unproven**
- Evidence / notes: N4a remains open; see `NEXT_STEPS.md`.

## 10. Known gaps and next steps

- Gaps: MySQL 8.4 / Apache / TLS / VPS not provisioned; SQLite is smoke-only; no browser, keyboard, screen-reader, contrast, or zoom pass; no queue/scheduler/backup exercise; no fresh-machine rehearsal; license not chosen; 1405 values unverified; no 1406 values.
- Deferred items (with reason): domain schema and payroll features (blocked by gates and Phase 2 approval); auth/RBAC (not needed for the shell); MySQL migrations (host unavailable).
- Exact next step for the next session: provision the Linux VM/VPS with PHP 8.4 + MySQL 8.4 + Apache/PHP-FPM (N3); run migrations there; record MySQL charset/timezone and HTTP evidence; then run N4a.
- Next session should read: `AGENTS.md`, `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`, `CURRENT_STATE.md`, `NEXT_STEPS.md`, `KNOWN_ISSUES.md`.

## 11. Sign-off

- Completed by: OpenCode agent (Phase 0 local scaffold).
- Date: 2026-12-13.
- Reviewed by: **Owner review pending.**
- Notes: This record is honest about the split between local scaffold and target-host parity. Phase 0 is **not** fully accepted until §8 MySQL/Apache/browser items and §9 are complete, or the owner records a documented, time-boxed exception.

**Rule:** If any required field is blank, Phase 0 is not complete. Do not replace missing evidence with a narrative claim.
