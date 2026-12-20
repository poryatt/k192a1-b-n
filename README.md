# کابین حقوق و بیمه ۱۴۰۵

A Persian-first, RTL payroll and insurance proof-and-control application for Iranian SMEs (roughly 10–80 employees; considered ceiling 250).

This repository is a **non-production prototype**. Payroll calculations use synthetic rule packs and the payroll mechanism is not yet wired to HTTP/UI.
The product exists to make calculations explainable, check statutory data before submission, keep corrections traceable, and produce usable Persian outputs.
It is not a generic all-in-one HRM/ATS and does not replace a human accountant.

- Where we are and what is next: [`docs/ops/NOW.md`](docs/ops/NOW.md)
- Current status and open gaps: [`docs/STATE.md`](docs/STATE.md)
- Tests, checkpoints, known failures and coverage: [`docs/ops/TESTS.md`](docs/ops/TESTS.md)
- Scope (F01–F18 MVP, F19–F24 V2, non-goals): [`docs/SCOPE.md`](docs/SCOPE.md)
- Architecture decisions: [`docs/decisions/README.md`](docs/decisions/README.md)
- Cleanup history (archived): [`docs/archive/refactor/`](docs/archive/refactor/)

## Requirements

- **PHP 8.4+** (Composer constraint `^8.3`; the installed platform check requires `>= 8.4.1`).
  The `bcmath` extension is required by the payroll calculator; standard Laravel extensions (`mbstring`, `openssl`, `pdo`, `tokenizer`, `xml`, `ctype`, `fileinfo`) are also needed.
- **Composer** (install dependencies from `composer.json` / `composer.lock`).
- **MySQL 8.4** for the target setup (see `.env.example`); tests use SQLite `:memory:`.
- **Web server:** Apache 2.4 or Laragon/XAMPP with the document root pointed at `public/`, or PHP's built-in server for local use.
- **No Node/Vite build.** Bootstrap RTL, Alpine.js, Chart.js, and fonts are vendored under `public/vendor/` and `public/fonts/`.

## Local setup (Laragon / XAMPP)

These steps are for a **throw-away local development database only**. Never run `migrate --seed` against a real or shared payroll database.

1. Install PHP dependencies: `composer install`
2. Create the environment file: `cp .env.example .env` (Windows Command Prompt: `copy .env.example .env`).
3. Edit `.env` for your local server:
   - set `APP_URL` (for example `http://localhost:8000` or your virtual host);
   - point `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` at a **new empty local database** (Laragon/XAMPP usually use `127.0.0.1`, port `3306`, user `root`);
   - leave `APP_ENV=local` so synthetic demo data is seeded.
4. Generate the application key: `php artisan key:generate`.
   For any non-local environment, also set `NATIONAL_ID_HASH_KEY` (generate once with `php artisan key:generate --show`) and never rotate it casually; it controls national-ID blind indexes.
5. Create the database in Laragon/XAMPP (or your MySQL client), then migrate and seed **only that throw-away database**: `php artisan migrate --seed`
6. Serve the application: `php artisan serve` (or configure a Laragon/XAMPP virtual host whose document root is this project's `public/` directory).

### Demo credentials

Synthetic demo users are created by `database/seeders/DemoDataSeeder.php` (called by `DatabaseSeeder` only when `APP_ENV` is `local` or `testing`).
Open that seeder to read the demo login email and password; credentials are not reproduced here.
Demo data is synthetic and must never be used in a real payroll environment.

## Testing and checks

Tests use SQLite `:memory:` as configured in `phpunit.xml` and do not touch the `.env` database.

```bash
php artisan test
vendor/bin/pint --test
```

On Windows use the PHP 8.4 binary (for example `C:\tools\php84\php.exe`); PATH `php` may be 8.0 and fails the vendor platform check.
See [`docs/ops/TESTS.md`](docs/ops/TESTS.md) for commands, latest results, known failures/skips, and coverage; see [`AGENTS.md`](AGENTS.md) for conventions.
