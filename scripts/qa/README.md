# QA scripts

Zero-dependency browser smoke harness for the running prototype. No npm
packages and no `package.json` are used.

## `smoke.mjs`

Launches the installed Chromium with `--headless=new --remote-debugging-port=0`
in a temporary profile, picks the page target from the DevTools `/json/list`
endpoint, drives it over the Chrome DevTools Protocol using Node 26's global
`WebSocket`, signs in through `/login` when credentials are given, navigates to
one page, asserts visible text, and captures a screenshot plus a JSON summary.

```sh
node scripts/qa/smoke.mjs \
  --base=http://127.0.0.1:8081 \
  --login=owner@kabin.test \
  --password='Demo!1405' \
  --path=/dashboard \
  --expect='داشبورد'
```

On this VM the shared demo app is currently served on
`http://127.0.0.1:8080`; `8081` is the per-lane `php artisan serve` port.

### Options

| Option | Required | Meaning |
|---|---|---|
| `--base=<url>` | yes | App base URL, e.g. `http://127.0.0.1:8081` or `http://127.0.0.1:8080` |
| `--path=<path>` | yes | Authenticated page path on the same origin |
| `--expect=<text>` | yes (repeatable) | Visible text that must appear in `document.body.innerText`; pass multiple `--expect` flags to assert more text |
| `--login=<email>` | no | Signs in through `/login` before navigating |
| `--password=<password>` | with `--login` | Never written to the summary or printed |
| `--help` | no | Prints usage |

### What makes it fail

Exit code `0` means every assertion passed and the run recorded no errors.
It exits `1` (or a non-zero code) when any of these occur:

- a `--expect` text, page heading, `document-ready` or expected pathname assertion fails;
- `Runtime.exceptionThrown` reports an uncaught page exception;
- `Log.entryAdded` reports a `level: "error"` entry (for example a failed
  resource load or browser error);
- `Runtime.consoleAPICalled` reports `console.error()` or a failed
  `console.assert()`;
- a document navigation fails (`Page.navigate` error, `Network.loadingFailed`
  for a `Document`, or an HTTP status of 400 or above on the final document);
- login does not leave `/login`;
- Chromium cannot start, the browser lock is held, or the harness itself errors.

### Output

- `storage/qa/<run>/screenshot.png` — viewport screenshot of the target page
  (best effort on failures too, when Chromium was started).
- `storage/qa/<run>/summary.json` — run metadata, assertions, console errors,
  exceptions, failed navigations, screenshot path and duration. The password is
  never included.
- `storage/qa/` is local output and is gitignored.

The summary and exit status are authoritative; human-readable lines are printed
to stdout for convenience.

### Browser lock

Before launching Chromium the script atomically creates
`storage/framework/locks/browser.lock` (`O_EXCL`) in the main checkout (resolved
through `git rev-parse --git-common-dir`, so linked worktrees share one lock)
and removes it in a `finally` block after Chromium exits. If the lock exists,
the script refuses to start and leaves the existing lock untouched. Verify no
Chromium process is running before deleting a stale lock manually.

### Environment

- Chromium binary: `$CHROMIUM_BIN`, otherwise `/usr/bin/chromium`,
  `/usr/bin/chromium-browser`, or `/usr/bin/google-chrome`.
- Node 26+ (global `WebSocket` and `fetch` are required).
- No Playwright, Puppeteer or npm install.

See [`docs/testing/BROWSER_SMOKE.md`](../../docs/testing/BROWSER_SMOKE.md) for
the verification record, failure cases and limitations.
