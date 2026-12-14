# P2-02b Database Evidence — MySQL 8.4 blocked, MariaDB non-parity run

- **Date:** 2026-12-14
- **Task:** P2-02b identity and organization hardening
- **Acceptance item:** run the suite on **MySQL 8.4** and record the result
- **Result:** **Not met / blocked.** MySQL 8.4 is not available on this host. The suite was run on a separate **MariaDB 11.8.10** database as additional, explicitly non-parity evidence. It is **not** MySQL 8.4 evidence and does not close P2-02b acceptance.

---

## 1. Why MySQL 8.4 was not run

Observed on the owner-directed Alpine/MariaDB runtime:

```sh
mysql --version
# mysql from 11.8.10-MariaDB, client 15.2 for Linux (x86_64) using readline 5.1

mysql -N -e "SELECT VERSION(), @@version_comment;"
# 11.8.10-MariaDB	Alpine Linux
```

Additional checks:

```sh
apk search -x mysql-server      # no package result
apk search -x mysqld            # no package result
apk search -x mariadb-server    # MariaDB packages only
which docker podman             # no output
```

`/usr/bin` contains the MariaDB tool set (`mariadb`, `mariadbd`, `mysql` compatibility symlinks); no Oracle MySQL 8.4 server binary is installed. The repository already records this owner-directed substitution in ADR-011: Alpine packages MariaDB, Oracle MySQL is not supported on musl in this environment, and no Docker/Podman runtime is installed. The target remains MySQL 8.4 LTS (ADR-002/ADR-011).

**No MySQL 8.4 version, charset, SQL mode, migration, or test result is claimed.**

## 2. Non-parity MariaDB run

### 2.1 Test database

Created a separate database so tests do not touch the demo database:

```sql
CREATE DATABASE IF NOT EXISTS kabin_payroll_test
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON kabin_payroll_test.* TO 'kabin'@'127.0.0.1';
GRANT ALL PRIVILEGES ON kabin_payroll_test.* TO 'kabin'@'localhost';
FLUSH PRIVILEGES;
```

Observed server/database values:

| Setting | Value |
|---|---|
| Server version | `11.8.10-MariaDB` |
| Version comment | `Alpine Linux` |
| Database charset/collation | `utf8mb4` / `utf8mb4_unicode_ci` |
| Server charset/collation | `utf8mb4` / `utf8mb4_general_ci` |
| `sql_mode` | `STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION` |
| `time_zone` | `SYSTEM` |
| `system_time_zone` | `UTC` |

### 2.2 Command and result

```sh
cd /home/project
DB_CONNECTION=mysql DB_DATABASE=kabin_payroll_test php artisan test
```

```text
{"tool":"phpunit","result":"passed","tests":76,"passed":76,"assertions":390,"duration_ms":38491}
```

The test database contained **24 tables** after the run, confirming the suite used the MariaDB test database rather than the default in-memory SQLite configuration (`phpunit.xml` sets SQLite; the shell variables override it for this run).

### 2.3 Default SQLite run

```sh
php artisan test
# {"tool":"phpunit","result":"passed","tests":76,"passed":76,"assertions":390,"duration_ms":22618}
```

Both runs are green. Neither is a substitute for MySQL 8.4.

## 3. What is still required to close the acceptance item

On a MySQL 8.4 LTS host (8.4.13 or a verified current 8.4 patch):

1. Record `SELECT VERSION(), @@version_comment, @@character_set_server, @@collation_server, @@sql_mode, @@time_zone, @@system_time_zone;`.
2. Create a dedicated test database with `utf8mb4` and the chosen collation; grant a least-privilege test user.
3. Run `php artisan migrate:fresh --seed --force` against it and record the result.
4. Run `DB_CONNECTION=mysql DB_DATABASE=<test_db> php artisan test` and record the exact counts.
5. Check for MySQL-specific failures (reserved words, index length, JSON, `CHECK` constraints, timestamp defaults, collation, strict mode).
6. Update ADR-016, the implementation plan, handoff, and this file with the exact result. Only then may P2-02b's MySQL 8.4 acceptance item be marked passed.

## 4. Explicit non-claims

- MariaDB 11.8.10 is **not** MySQL 8.4 parity.
- The 76-test MariaDB run does **not** close the MySQL 8.4 acceptance item.
- No production database, real data, gate, or payroll calculation is involved.
- All G1–G6 validation gates remain open.
