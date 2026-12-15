# Browser Smoke Harness

**Date:** 2026-12-15  
**Status:** Implemented and verified against the local prototype; not production or MySQL 8.4 evidence.  
**Task:** `W0-E-04` (`scripts/qa/smoke.mjs`); intended for `W3-OUT-08` and `W4-QA-01`.

---

## 1. Purpose

Replace ad-hoc browser scripts (the temporary Playwright-core harness in
`/tmp/opencode/browser/` from the 2026-12-14 layout pass) with one committed,
repeatable, zero-dependency smoke check that fails on unfixed browser errors.

The harness is deliberately small: it checks that a page loads over HTTP, can be
signed into, renders at least one `h1`, stays on its expected pathname, shows
the requested visible text, and produces no console errors, uncaught exceptions
or failed document navigations. It is a smoke gate, not a full E2E or visual
regression suite.

## 2. Files

| Path | Role |
|---|---|
| `scripts/qa/smoke.mjs` | Standalone ES module, no imports outside Node built-ins |
| `scripts/qa/README.md` | Usage and options reference |
| `docs/testing/BROWSER_SMOKE.md` | This verification record |

No dependency was added to `composer.json`, and there is still no
`package.json`. Chromium and Node are host tools.

## 3. Requirements

- Node **26.15.0** (global `fetch` and `WebSocket`; verified on this VM).
- Chromium installed at `/usr/bin/chromium` (or `chromium-browser` /
  `google-chrome`). On this VM the installed build reports
  **Chromium 159.0.8154.58** (the W0 card was written when the VM reported 158;
  the newer build was used for this verification).
- A running app instance reachable over HTTP, e.g. the shared demo on
  `http://127.0.0.1:8080` or a per-lane `php artisan serve` on `8081`.
- No Playwright, Puppeteer, npm install or `package.json`.

## 4. How it works

1. Atomically creates the VM browser lock (`storage/framework/locks/browser.lock`,
   `O_EXCL`) in the main checkout resolved via `git rev-parse --git-common-dir`.
   If the lock exists it refuses to start and leaves the existing lock intact.
2. Spawns Chromium with `--headless=new --remote-debugging-port=0`, a temporary
   `--user-data-dir` under `$TMPDIR`, `--no-sandbox`, `--disable-gpu`, and
   `--window-size=1440,900`.
3. Reads the chosen port from `DevToolsActivePort`, fetches
   `http://127.0.0.1:<port>/json/list`, picks the page target and connects to
   its CDP WebSocket with Node's `WebSocket`.
4. Enables `Page`, `Runtime`, `Log` and `Network`. Before/while navigating it
   records:
   - `Runtime.exceptionThrown` — uncaught page exceptions;
   - `Log.entryAdded` with `level === "error"` — browser log errors, including
     failed resource loads;
   - `Runtime.consoleAPICalled` with `type === "error"` or `"assert"` — needed
     because Chromium 159 does not deliver `console.error()` through
     `Log.entryAdded` (verified with a fixture page; the first version missed
     it);
   - document navigation failures — `Page.navigate` `errorText`,
     `Network.loadingFailed` for `Document`, and `Network.responseReceived`
     document status `>= 400`.
5. When `--login` and `--password` are given, loads `/login`, fills the form
   fields in the page, submits, waits for navigation and rejects a return to
   `/login` (bad credentials).
6. Navigates to `--path`, waits for `Page.loadEventFired`, then evaluates the
   assertions: `document-ready`, expected pathname (trailing slash normalized),
   at least one `h1`, and every `--expect` string present in normalized
   `document.body.innerText` (hidden text is excluded by `innerText`).
7. Captures a PNG screenshot and writes `summary.json`, including on most
   failures (when a browser session was started; a lock-held refusal writes only
   the summary). Cleans up by asking Chromium to `Browser.close` (falling back to
   `SIGTERM`/`SIGKILL`), removes the temporary profile, and releases the lock in
   a `finally` block.
8. Exits `0` only when all assertions pass and no errors were recorded;
   otherwise exits `1`. The password is never written to output or summary.

Usage:

```sh
node scripts/qa/smoke.mjs \
  --base=http://127.0.0.1:8080 \
  --login=owner@kabin.test \
  --password='Demo!1405' \
  --path=/dashboard \
  --expect='داشبورد'
```

Outputs:

```text
storage/qa/<run>/screenshot.png
storage/qa/<run>/summary.json
```

Screenshots are local evidence and are excluded from git via `.gitignore`
(`/storage/qa/`). The run ID is a UTC timestamp plus PID.

## 5. Verification evidence (2026-12-15)

Environment: Alpine VM, Apache 2.4.72 + mod_php + PHP 8.4.28 + **MariaDB
11.8.10** (not MySQL 8.4), Node 26.15.0, Chromium 159.0.8154.58. The app was
the shared demo on `http://127.0.0.1:8080`; browser lock path checked after
every run.

| Case | Command (abridged) | Expected | Observed |
|---|---|---|---|
| Healthy authenticated dashboard | `smoke.mjs --base=http://127.0.0.1:8080 --login=owner@kabin.test --password='Demo!1405' --path=/dashboard --expect='داشبورد'` | exit 0 | **exit 0**, 4/4 assertions, screenshot + summary written (~6–13 s) |
| Healthy authenticated employees list | same with `--path=/employees --expect='کارمندان'` | exit 0 | **exit 0**, 4/4 assertions (~7 s) |
| Healthy static fixture | fixture server `http://127.0.0.1:18081`, `--path=/ok.html --expect=Smoke --expect='healthy page'` | exit 0 | **exit 0**, 5/5 assertions |
| Page calling `console.error()` | fixture `--path=/console-error.html --expect=Smoke` | exit 1 | **exit 1**, 4/4 assertions, `consoleErrors` contains `console.error` with text `intentional smoke console failure Object`; screenshot + summary written |
| Page throwing an uncaught exception | fixture `--path=/uncaught.html --expect=Smoke` | exit 1 | **exit 1**, `exceptions` contains `Error: intentional smoke exception` |
| Missing expected element/text | fixture `--path=/ok.html --expect='absent text'` | exit 1 | **exit 1**, 3/4 assertions, failed `text:absent text`; screenshot + summary written |
| Failed navigation (HTTP 404) | fixture `--path=/missing.html --expect='Not found'` | exit 1 | **exit 1**, `failedNavigations` contains `Document responded with HTTP 404`; console log entry also recorded |
| Wrong password | `--login=owner@kabin.test --password='wrong-password'` | exit 1 | **exit 1**, `login failed: still on /login after submit` |
| Protected page without login | `--path=/dashboard --expect='داشبورد'` (no login) | exit 1 | **exit 1**, redirected to `/login`; `pathname` and text assertions failed |
| Held browser lock | existing `storage/framework/locks/browser.lock` | exit 1, lock untouched | **exit 1**, error names lock; pre-existing lock file still present afterwards |

Post-run checks: `storage/framework/locks/` was empty after every normal run;
no live Chromium process remained once the container init reaped exited
children; no `package.json` exists; `--help` exits 0.

The fixture pages are throwaway test HTML served on `127.0.0.1:18081`; they are
not committed and are not part of the product.

## 6. Limitations

- One page and one navigation per run; no click/fill flows beyond login and no
  multi-step journey coverage (that remains future E2E work).
- Fixed 1440×900 viewport; no mobile/tablet width option. Use the layout
  evidence and future responsive harness for widths.
- Checks visible body text and a heading; it does not assert CSS layout,
  contrast, keyboard order, ARIA, print/PDF or screenshot baselines.
- Only document navigation failures and browser/console errors are checked;
  failed background XHR requests are not asserted directly (they count only if
  they surface as a console error).
- The login path assumes the current `#email` / `#password` form ids and `/login`
  page; a login UI change must update the harness.
- Requires `git` to resolve the shared lock root in linked worktrees; without
  git it falls back to the script's own checkout root.
- Screenshots contain whatever is on the page (demo synthetic data only); do
  not point it at real personal data, and do not commit `storage/qa/`.
- No app code was changed to exercise a failure case; console-error and
  exception cases were verified with local fixtures.

## 7. Not done

- No integration into `scripts/verify` or CI yet; callers run it explicitly
  with a base URL and credentials.
- No responsive viewport matrix, screenshot diffing, accessibility audit or
  multi-path batch runner.
- No production deployment or MySQL 8.4 verification.
