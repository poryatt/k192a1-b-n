# Phase 0 Completion Record

**Status:** **Partially complete — local scaffold verified; target-host parity NOT complete**
**Date:** 2026-12-13 (runtime/persistence updated 2026-12-14)
**Related:** `docs/plans/IMPLEMENTATION_PLAN.md` §2, `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §6/§9, `docs/handoff/NEXT_STEPS.md` N2–N4a

> This record replaces the template for the fields that are actually evidenced. **On 2026-12-13 the owner directed that the product be built and run on this Alpine VM, not on a separate VM/VPS.** Apache and MariaDB run here. **Update 2026-12-14:** the root filesystem was migrated from tmpfs to the persistent `/dev/sda1`, and a browser plus P2-02b application hardening were added; a full reboot rehearsal and off-host backups remain **NOT DONE**. MySQL 8.4 parity, PHP-FPM, and TLS remain **NOT DONE**, and P2-02b's MySQL 8.4 acceptance run is blocked. Do not read this document as final Phase 0 acceptance. Current detail: [`CURRENT_STATE.md`](CURRENT_STATE.md).

---

## 1. Approval and scope

- Owner approval reference (dated): `docs/validation/OWNER_DECISION_2026-12-13.md` §3.1 — Phase 0 start authorized 2026-12-13.
- Approved scope: Git hygiene / local toolchain / Laravel 13 scaffold / Persian RTL shell / local assets / quality baseline / handoff.
- Explicitly out of scope: payroll or insurance logic; 1405/1406 rule values; real employee or payroll data; authentication/RBAC implementation; database domain schema; statutory exports; production deployment; VPS provisioning in this container.
- Overrides or exceptions: on 2026-12-13 the owner directed use of **this Alpine VM** and supplied root credentials. Alpine provides **MariaDB 11.8.10**, not Oracle MySQL 8.4, so the local runtime uses MariaDB with a documented deviation (ADR-011). Tests still use in-memory SQLite. **This is not MySQL 8.4 parity** and must not be cited as MySQL evidence.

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
| MySQL | `mariadb --version` | **MySQL 8.4 NOT INSTALLED.** Alpine packages **MariaDB 11.8.10**, now installed and used as the local runtime database (owner-directed). It is **not** Oracle MySQL 8.4 |
| MySQL connection | `mariadb -h127.0.0.1 -e "SELECT VERSION(), @@character_set_server, @@collation_server, @@time_zone;"` | `11.8.10-MariaDB`, `utf8mb4`, `utf8mb4_unicode_ci`, `+00:00`. **MySQL 8.4 connection NOT RUN.** |
| Apache | `httpd -v` | `Server version: Apache/2.4.72 (Unix)` — local host; `php84-apache2` mod_php, not PHP-FPM/TLS parity |
| Node / npm (if used) | `node --version` / `npm --version` | Installed later (Node 26.15.0 / npm 12.2.3, 2026-12-14); not used by the app (no Vite/npm runtime) |
| Git | `git --version` | `git version 2.56.1` |
| Bash (needed by installer script) | `bash --version` | `GNU bash, version 5.3.9(1)-release (x86_64-alpine-linux-musl)` |
| OpenCode | `opencode --version` | `opencode v2.5.1` |

Composer direct dependencies (from `composer.lock`): `laravel/framework v13.46.0`, `laravel/tinker v3.2.0`, `laravel/pao v1.1.6`, `laravel/pint v1.32.3`, `phpunit/phpunit 12.5.48`, `nunomaduro/collision v8.9.6`.

## 5. Services and paths

- Application root: `/home/project`.
- Web document root: `public/`, served by Apache at `http://127.0.0.1:8080/` and `http://127.0.0.1/` (port 80 alias for platform mappings).
- PHP-FPM service / socket: **NOT PROVISIONED** (mod_php is used).
- Apache service / vhost file: **RUNNING LOCALLY** — Alpine `apache2 2.4.72` + `php84-apache2` (mod_php), `/etc/apache2/conf.d/laravel-local.conf`, `Listen 8080` and port 80 alias, DocumentRoot `/home/project/public`. PHP-FPM/TLS parity remains **NOT PROVISIONED**.
- MariaDB service / socket / port: **RUNNING LOCALLY** — `/run/mysqld/mysqld.sock`, `127.0.0.1:3306`, database `kabin_payroll`, user `kabin`. Bound to loopback only. **Not MySQL 8.4.**
- Service helper: `sh scripts/dev-services {start|stop|restart|status}`.
- Queue worker command / supervisor: `php artisan queue:work` documented; **NOT EXERCISED** (no jobs).
- Scheduler command / cron: `php artisan schedule:work` / cron entry documented; **NOT EXERCISED**.
- Log locations: `storage/logs/laravel.log`.
- Backup location / schedule: **NOT CONFIGURED**.
- Secret storage location (no values): local `.env` (git-ignored); no secrets committed. `.env.example` contains placeholders only.

## 6. Database and application configuration

- Database name: `kabin_payroll` (local MariaDB and `.env.example` target).
- Database user (no password recorded): `kabin`.
- Charset / collation: local MariaDB — server `utf8mb4` / `utf8mb4_unicode_ci`; Laravel tables `utf8mb4_unicode_ci`; connection charset `utf8mb4`. **MySQL 8.4 target NOT VERIFIED**; MySQL 8 defaults to `utf8mb4_0900_ai_ci`, so this is not interchangeable.
- Strict SQL mode: Laravel `strict => true`; local MariaDB `sql_mode=STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`. **MySQL 8.4 mode NOT VERIFIED.**
- `.env` created from `.env.example`? Yes; local `.env` now uses MariaDB and a generated `APP_KEY`, and is ignored by Git.
- `APP_KEY` generated per environment? Yes locally; not committed.
- `APP_ENV` / `APP_DEBUG`: `local` / `true` (development only).
- `APP_URL`: `http://127.0.0.1:8080` (local runtime).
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
Database .. mysql
Queue .. database
Session .. database

# database (MariaDB 11.8.10 local runtime; not MySQL 8.4)
$ php artisan migrate:status
3 framework migrations ran (users, cache, jobs) on MariaDB.
9 framework tables created in total.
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

# local Apache smoke (Alpine only, NOT target parity)
$ apk add apache2 php84-apache2
Server version: Apache/2.4.72 (Unix)
LoadModule php_module modules/mod_php84.so
DocumentRoot /home/project/public ; Listen 8080 ; FallbackResource /index.php

$ curl -s -o /dev/null -w '%{http_code} %{content_type}\n' http://127.0.0.1:8080/
200 text/html; charset=utf-8
GET /css/app.css                               -> 200 text/css
GET /vendor/bootstrap/bootstrap.rtl.min.css    -> 200 text/css
GET /vendor/vazirmatn/Vazirmatn-variable.woff2 -> 200 font/woff2
GET /vendor/alpinejs/alpine.min.js             -> 200 text/javascript
GET /not-found-page                            -> 404 (Persian RTL shell)
Server: Apache/2.4.72 (Unix)
No cdn.jsdelivr.net URL in the response.
# initial 500 was a local SQLite permission error (sessions table);
# fixed with root:apache ownership and group-write on database/.
# This is a local smoke result, not MySQL 8.4/Apache production parity.

# skills
$ bash /tmp/verify-skills.sh
verified=30 mismatched=0 missing=0
```

## 8. Phase 0 acceptance checks

- [x] `git status` clean; baseline and scaffold commits exist (`81cc41c`, `6e9980a`).
- [x] PHP 8.4.x with required extensions; `composer check-platform-reqs` passes.
- [ ] MySQL 8.4.x connection verified; charset/timezone confirmed. **MariaDB 11.8.10 now runs locally and accepted the migrations; MySQL 8.4 itself NOT DONE.**
- [ ] Apache serves the application; URL rewriting and PHP handler verified. **DONE LOCALLY** (Apache 2.4.72 + mod_php on `127.0.0.1:8080`); **PHP-FPM/TLS NOT DONE.**
- [x] `.env.example` contains no secrets; `.env` is git-ignored.
- [x] `php artisan about` runs.
- [x] Trivial PHPUnit tests pass (4 tests / 16 assertions).
- [x] Pint passes.
- [x] `composer audit` recorded (no advisories).
- [x] Local assets load without CDN requests.
- [ ] RTL shell renders; keyboard focus visible. **Browser-rendered 2026-12-14 with overflow/console/print/zoom checks; formal keyboard, screen-reader, and measured-contrast checks remain open.**
- [ ] Queue worker and scheduler commands documented. **Documented, not exercised.**
- [ ] Backup/restore smoke test recorded. **NOT DONE — database exists, but no backup/restore has been exercised.**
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
- Remaining owner-provided inputs (access, DNS, secrets): root rotation; domain/DNS and TLS method if external access is required; persistent volume/backup if this host is to be durable
- Can a fresh model run the verification and tests? **Unproven**
- Evidence / notes: N4a remains open; see `NEXT_STEPS.md`.

## 10. Owner-directed local running environment (not MySQL 8.4 parity)

On 2026-12-13 the owner directed that the product run **on this Alpine VM**, not on another VM/VPS, and supplied root credentials. This section records what actually runs. The earlier temporary Apache/MariaDB smoke and the tmpfs-root state are retained as history; **as of 2026-12-14 the root is the persistent `/dev/sda1` ext4 filesystem**, and a full reboot rehearsal remains outstanding.

### Apache 2.4.72 + mod_php

- Installed `apache2 2.4.72-r0` + `php84-apache2` (mod_php) in the Alpine VM.
- Vhost: `/etc/apache2/conf.d/laravel-local.conf`, `Listen 8080`, `DocumentRoot /home/project/public`, `FallbackResource /index.php`.
- Current results: `/` 200, CSS 200, Bootstrap RTL CSS 200, Vazirmatn woff2 200, Alpine JS 200, unknown path 404 with the Persian shell, `Server: Apache/2.4.72 (Unix)`, no CDN URL.
- The earlier temporary 500 was a SQLite session-write permission error (`attempt to write a readonly database`); the runtime now uses MariaDB, and the Laravel log is empty after the switch.
- **Not verified:** PHP-FPM, TLS, external DNS/firewall.

### MariaDB 11.8.10 local runtime

- Installed `mariadb 11.8.10-r0` + client, initialized `/var/lib/mysql`, and run on `127.0.0.1:3306`.
- Config `/etc/my.cnf.d/zz-kabin.cnf` overrides Alpine's default `skip-networking`: `bind-address=127.0.0.1`, `port=3306`, `utf8mb4`, `utf8mb4_unicode_ci`, `default-time-zone='+00:00'`, strict `sql_mode`, `performance_schema=OFF`, `innodb_buffer_pool_size=128M`.
- Created `kabin_payroll` (`utf8mb4` / `utf8mb4_unicode_ci`) and user `kabin`@`127.0.0.1`; the generated password exists only in the git-ignored `.env` and is not recorded here.
- `php artisan migrate --force` succeeded: `users`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`, `password_reset_tokens`, `sessions`.
- Server values: `11.8.10-MariaDB`, `utf8mb4`, `utf8mb4_unicode_ci`, `time_zone=+00:00`, `sql_mode=STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`.
- Laravel table collation: `utf8mb4_unicode_ci`; `strict => true`; `.env` is `640 root:apache` and Git-ignored.
- HTTP request through Apache wrote a row to `sessions` via MariaDB; this proves the Apache → PHP → MariaDB path works locally.
- Start/stop/status: `sh scripts/dev-services {start|stop|restart|status}`.
- **This is MariaDB, not MySQL 8.4.** MySQL 8.4 defaults (`utf8mb4_0900_ai_ci`, its own `sql_mode`), replication, and MySQL-specific behaviour remain unverified.
- **Persistent storage (updated 2026-12-14):** `/` and `/home/project` are on **`/dev/sda1` (6.8 GiB ext4)**; MariaDB data and `.env` now survive a normal reboot in principle. **Not yet proven:** a full reboot rehearsal, boot-order/service autostart, and off-host database/project/key backups. The Alpine ISO is still attached as `/dev/sr0`. Do not treat persistence as production durability until the rehearsal and backups exist. Original plan/history: [`../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md`](../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md).
- Disk after packages/data: about **3.0 GiB free**; avoid adding large packages.

## 11. Known gaps and next steps

- Gaps: **MySQL 8.4** not installed; the runtime uses MariaDB 11.8.10 by owner direction. PHP-FPM and TLS not configured. Root is persistent but a full reboot rehearsal and off-host backup are missing. Browser overflow/console/print/zoom checks now exist; formal keyboard, screen-reader, and measured-contrast checks do not. No queue/scheduler/backup exercise; no fresh-machine rehearsal; license not chosen; 1405 values unverified; no 1406 values. P2-02b's MySQL 8.4 acceptance run is blocked.
- Deferred items (with reason): payroll features (blocked by gates); MySQL 8.4 validation (unavailable on Alpine); user edit/role-change/delete and admin-initiated password reset (not in the P2-02b scope). Auth/RBAC and P2-02b application scope were implemented later as a non-production prototype, not as Phase 0 scope.
- Exact next step for the next session: run `sh scripts/dev-services start`; verify `sh scripts/verify` and HTTP; then continue Phase 1. To close MySQL 8.4 parity, a host with MySQL 8.4 or an approved persistent VM is still required.
- Next session should read: `AGENTS.md`, `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`, `CURRENT_STATE.md`, `NEXT_STEPS.md`, `KNOWN_ISSUES.md`, ADR-011.
- **Owner action:** rotate the root password shared in chat; it is not stored in this repository.

## 12. Sign-off

- Completed by: OpenCode agent (Phase 0 local scaffold).
- Date: 2026-12-13.
- Reviewed by: **Owner review pending.**
- Notes: This record is honest about the split between the local running environment and target parity. Phase 0 is **not** fully accepted until the MySQL 8.4/PHP-FPM/TLS items, reboot/backup rehearsal, and §9 are complete, or the owner records a documented, time-boxed exception. On 2026-12-13 the owner directed this VM as the host; ADR-011 records the MariaDB substitution. The 2026-12-14 root migration moves storage to `/dev/sda1`, but persistence is not yet rehearsed.

**Rule:** If any required field is blank, Phase 0 is not complete. Do not replace missing evidence with a narrative claim.
