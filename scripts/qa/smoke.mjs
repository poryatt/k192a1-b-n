#!/usr/bin/env node
// Zero-dependency Chromium CDP smoke harness.
// Uses Node's global fetch/WebSocket and an installed Chromium binary.
// See scripts/qa/README.md and docs/testing/BROWSER_SMOKE.md.

import { execFileSync, spawn } from 'node:child_process';
import {
  closeSync,
  existsSync,
  mkdirSync,
  mkdtempSync,
  openSync,
  readFileSync,
  rmSync,
  unlinkSync,
  writeFileSync,
  writeSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
const LOCK_ROOT = resolveSharedRoot();
const LOCK_PATH = path.join(LOCK_ROOT, 'storage', 'framework', 'locks', 'browser.lock');
const OUTPUT_ROOT = path.join(ROOT, 'storage', 'qa');
const CDP_TIMEOUT_MS = 15000;
const SETTLE_MS = 250;

// Linked worktrees share one VM browser, so the lock lives in the main checkout.
function resolveSharedRoot() {
  try {
    const commonDir = execFileSync(
      'git',
      ['rev-parse', '--path-format=absolute', '--git-common-dir'],
      { cwd: ROOT, encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] },
    ).trim();
    if (commonDir.endsWith('/.git') || commonDir.endsWith('\\.git')) {
      return path.dirname(commonDir);
    }
  } catch {
    // Not a git checkout or git unavailable: fall back to this script's root.
  }
  return ROOT;
}

function usage() {
  return `Usage:
  node scripts/qa/smoke.mjs --base=http://127.0.0.1:8081 \\
    --login=owner@kabin.test --password='Demo!1405' \\
    --path=/dashboard --expect='داشبورد'

Options:
  --base=<url>        Base URL of the running app (required)
  --path=<path>       Authenticated page path to smoke-test (required)
  --expect=<text>     Visible text asserted in document.body.innerText; repeatable (at least one)
  --login=<email>     Email used to sign in through /login (optional)
  --password=<pass>   Password for --login (required with --login; never written to output)`;
}

function parseArgs(argv) {
  const opts = { expects: [] };
  for (let i = 0; i < argv.length; i += 1) {
    const arg = argv[i];
    if (arg === '--help' || arg === '-h') {
      console.log(usage());
      process.exit(0);
    }
    if (!arg.startsWith('--')) {
      throw new Error(`unexpected argument: ${arg}\n${usage()}`);
    }
    let key;
    let value;
    const eq = arg.indexOf('=');
    if (eq !== -1) {
      key = arg.slice(2, eq);
      value = arg.slice(eq + 1);
    } else {
      key = arg.slice(2);
      value = argv[i + 1];
      if (value === undefined || value.startsWith('--')) {
        throw new Error(`missing value for --${key}\n${usage()}`);
      }
      i += 1;
    }
    switch (key) {
      case 'base':
        opts.base = value.replace(/\/+$/, '');
        break;
      case 'path':
        opts.path = value.startsWith('/') ? value : `/${value}`;
        break;
      case 'expect':
        if (value.length === 0) throw new Error('--expect must not be empty');
        opts.expects.push(value);
        break;
      case 'login':
        opts.login = value;
        break;
      case 'password':
        opts.password = value;
        break;
      default:
        throw new Error(`unknown option --${key}\n${usage()}`);
    }
  }
  if (!opts.base) throw new Error(`--base is required\n${usage()}`);
  if (!opts.path) throw new Error(`--path is required\n${usage()}`);
  if (opts.expects.length === 0) throw new Error(`at least one --expect is required\n${usage()}`);
  if ((opts.login && !opts.password) || (!opts.login && opts.password)) {
    throw new Error('--login and --password must be provided together');
  }
  const baseUrl = new URL(opts.base);
  if (!['http:', 'https:'].includes(baseUrl.protocol)) {
    throw new Error('--base must be an http:// or https:// URL');
  }
  const targetUrl = new URL(opts.path, baseUrl);
  if (targetUrl.origin !== baseUrl.origin) {
    throw new Error('--path must stay on the --base origin');
  }
  opts.targetUrl = targetUrl;
  return opts;
}

const delay = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

function acquireLock() {
  mkdirSync(path.dirname(LOCK_PATH), { recursive: true });
  try {
    const fd = openSync(LOCK_PATH, 'wx');
    writeSync(fd, `${new Date().toISOString()} pid=${process.pid}\n`);
    closeSync(fd);
  } catch (error) {
    if (error.code === 'EEXIST') {
      throw new Error(
        `browser lock already exists at ${path.relative(LOCK_ROOT, LOCK_PATH)}; ` +
          'another browser run is active (verify no Chromium is running before removing a stale lock)',
      );
    }
    throw error;
  }
}

function releaseLock(acquired) {
  if (!acquired) return;
  try {
    unlinkSync(LOCK_PATH);
  } catch {
    // Best effort; the lock may already have been removed on abnormal exit.
  }
}

function findChromium() {
  if (process.env.CHROMIUM_BIN) return process.env.CHROMIUM_BIN;
  for (const candidate of ['/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome']) {
    if (existsSync(candidate)) return candidate;
  }
  throw new Error('Chromium binary not found; set CHROMIUM_BIN or install chromium');
}

function startChromium(executable, userDataDir) {
  const args = [
    '--headless=new',
    '--remote-debugging-port=0',
    '--remote-allow-origins=*',
    `--user-data-dir=${userDataDir}`,
    '--no-sandbox',
    '--disable-gpu',
    '--disable-dev-shm-usage',
    '--no-first-run',
    '--no-default-browser-check',
    '--disable-extensions',
    '--disable-background-networking',
    '--window-size=1440,900',
    'about:blank',
  ];
  const child = spawn(executable, args, { stdio: ['ignore', 'ignore', 'pipe'] });
  let stderr = '';
  child.stderr.on('data', (chunk) => {
    stderr = `${stderr}${chunk.toString()}`.slice(-4000);
  });
  return { child, stderr: () => stderr };
}

function hasExited(child) {
  return child.exitCode !== null || child.signalCode !== null;
}

async function waitForDevToolsPort(userDataDir, child, stderrTail) {
  const portFile = path.join(userDataDir, 'DevToolsActivePort');
  const deadline = Date.now() + CDP_TIMEOUT_MS;
  while (Date.now() < deadline) {
    if (existsSync(portFile)) {
      const lines = readFileSync(portFile, 'utf8').trim().split(/\r?\n/);
      if (lines.length >= 2 && /^\d+$/.test(lines[0]) && lines[1].startsWith('/')) {
        return Number(lines[0]);
      }
    }
    if (hasExited(child)) {
      throw new Error(
        `Chromium exited early (code ${child.exitCode ?? child.signalCode}): ${stderrTail()}`,
      );
    }
    await delay(100);
  }
  throw new Error(`timed out waiting for DevToolsActivePort: ${stderrTail()}`);
}

async function findPageWebSocket(port, child, stderrTail) {
  const deadline = Date.now() + CDP_TIMEOUT_MS;
  let lastError = 'no page target';
  while (Date.now() < deadline) {
    try {
      const response = await fetch(`http://127.0.0.1:${port}/json/list`, {
        signal: AbortSignal.timeout(2000),
      });
      if (response.ok) {
        const targets = await response.json();
        const page = targets.find(
          (target) => target.type === 'page' && typeof target.webSocketDebuggerUrl === 'string',
        );
        if (page) return page.webSocketDebuggerUrl;
        lastError = 'no page target in /json/list';
      } else {
        lastError = `/json/list returned HTTP ${response.status}`;
      }
    } catch (error) {
      lastError = error instanceof Error ? error.message : String(error);
    }
    if (hasExited(child)) {
      throw new Error(
        `Chromium exited early (code ${child.exitCode ?? child.signalCode}): ${stderrTail()}`,
      );
    }
    await delay(100);
  }
  throw new Error(`timed out waiting for a page target (${lastError}): ${stderrTail()}`);
}

class CdpClient {
  constructor(wsUrl) {
    this.nextId = 1;
    this.pending = new Map();
    this.listeners = new Map();
    this.closed = false;
    this.ws = new WebSocket(wsUrl);
    this.ws.addEventListener('message', (event) => this.handleMessage(event.data));
    this.ws.addEventListener('close', () => {
      this.closed = true;
      for (const { reject, method } of this.pending.values()) {
        reject(new Error(`CDP connection closed while waiting for ${method}`));
      }
      this.pending.clear();
    });
  }

  connect() {
    return new Promise((resolve, reject) => {
      this.ws.addEventListener('open', () => resolve(), { once: true });
      this.ws.addEventListener('error', () => reject(new Error('CDP WebSocket connection failed')), {
        once: true,
      });
    });
  }

  handleMessage(raw) {
    let message;
    try {
      message = JSON.parse(raw);
    } catch {
      return;
    }
    if (message.id) {
      const pending = this.pending.get(message.id);
      if (!pending) return;
      this.pending.delete(message.id);
      if (message.error) {
        pending.reject(new Error(`${pending.method}: ${message.error.message ?? 'CDP error'}`));
      } else {
        pending.resolve(message.result ?? {});
      }
      return;
    }
    if (!message.method) return;
    const handlers = this.listeners.get(message.method);
    if (!handlers) return;
    for (const handler of [...handlers]) handler(message.params ?? {});
  }

  send(method, params = {}, timeoutMs = CDP_TIMEOUT_MS) {
    if (this.closed) return Promise.reject(new Error(`CDP connection closed (${method})`));
    const id = this.nextId;
    this.nextId += 1;
    return new Promise((resolve, reject) => {
      const timer = setTimeout(() => {
        if (this.pending.delete(id)) {
          reject(new Error(`timed out waiting for ${method}`));
        }
      }, timeoutMs);
      this.pending.set(id, {
        method,
        resolve: (value) => {
          clearTimeout(timer);
          resolve(value);
        },
        reject: (error) => {
          clearTimeout(timer);
          reject(error);
        },
      });
      try {
        this.ws.send(JSON.stringify({ id, method, params }));
      } catch (error) {
        clearTimeout(timer);
        this.pending.delete(id);
        reject(error);
      }
    });
  }

  on(method, handler) {
    if (!this.listeners.has(method)) this.listeners.set(method, new Set());
    this.listeners.get(method).add(handler);
  }

  off(method, handler) {
    this.listeners.get(method)?.delete(handler);
  }

  once(method, timeoutMs = CDP_TIMEOUT_MS) {
    return new Promise((resolve, reject) => {
      const handler = (params) => {
        clearTimeout(timer);
        this.off(method, handler);
        resolve(params);
      };
      const timer = setTimeout(() => {
        this.off(method, handler);
        reject(new Error(`timed out waiting for ${method}`));
      }, timeoutMs);
      this.on(method, handler);
    });
  }

  close() {
    try {
      this.ws.close();
    } catch {
      // Ignore close errors during cleanup.
    }
  }
}

async function stopChromium(child, userDataDir, client = null) {
  if (child && !hasExited(child)) {
    // Ask Chromium to shut down cleanly so it reaps its helper processes.
    // Killing the main process directly can leave orphaned child processes.
    if (client && !client.closed) {
      try {
        await client.send('Browser.close', {}, 2000);
      } catch {
        // The browser closes the socket before replying; fall through to wait/kill.
      }
    }
    const deadline = Date.now() + 3000;
    while (!hasExited(child) && Date.now() < deadline) {
      await delay(50);
    }
    if (!hasExited(child)) {
      child.kill('SIGTERM');
      const termDeadline = Date.now() + 3000;
      while (!hasExited(child) && Date.now() < termDeadline) {
        await delay(50);
      }
    }
    if (!hasExited(child)) {
      child.kill('SIGKILL');
      await delay(100);
    }
  }
  if (userDataDir) {
    try {
      rmSync(userDataDir, { recursive: true, force: true });
    } catch {
      // Best effort cleanup of the temporary browser profile.
    }
  }
}

async function evaluate(client, expression) {
  const response = await client.send('Runtime.evaluate', {
    expression,
    returnByValue: true,
    awaitPromise: true,
  });
  if (response.exceptionDetails) {
    const description =
      response.exceptionDetails.exception?.description ?? response.exceptionDetails.text;
    throw new Error(`page evaluation failed: ${description}`);
  }
  return response.result?.value;
}

function relativeToRoot(target) {
  return path.relative(ROOT, target);
}

function formatConsoleArg(arg) {
  if (!arg) return '';
  if (Object.hasOwn(arg, 'value')) {
    return typeof arg.value === 'string' ? arg.value : JSON.stringify(arg.value);
  }
  if (Object.hasOwn(arg, 'unserializableValue')) {
    return String(arg.unserializableValue);
  }
  return arg.description ?? arg.type ?? '';
}

async function run() {
  const opts = parseArgs(process.argv.slice(2));
  const startedAt = new Date();
  const startMs = Date.now();
  const runId = `${startedAt.toISOString().replace(/[-:]/g, '').replace(/\.\d+Z$/, 'Z')}-${process.pid}`;
  const outputDir = path.join(OUTPUT_ROOT, runId);
  mkdirSync(outputDir, { recursive: true });
  const summaryPath = path.join(outputDir, 'summary.json');
  const screenshotPath = path.join(outputDir, 'screenshot.png');

  const summary = {
    ok: false,
    run: runId,
    startedAt: startedAt.toISOString(),
    durationMs: 0,
    base: opts.base,
    path: opts.path,
    login: opts.login ?? null,
    expectations: opts.expects,
    finalUrl: null,
    title: null,
    browserVersion: null,
    assertions: [],
    consoleErrors: [],
    exceptions: [],
    failedNavigations: [],
    screenshot: relativeToRoot(screenshotPath),
    summary: relativeToRoot(summaryPath),
    error: null,
  };

  let lockAcquired = false;
  let client = null;
  let child = null;
  let userDataDir = null;
  let currentStage = 'setup';
  let screenshotCaptured = false;

  try {
    acquireLock();
    lockAcquired = true;

    const executable = findChromium();
    userDataDir = mkdtempSync(path.join(tmpdir(), 'kabin-cdp-'));
    const chromium = startChromium(executable, userDataDir);
    child = chromium.child;
    const devToolsPort = await waitForDevToolsPort(userDataDir, child, chromium.stderr);
    const wsUrl = await findPageWebSocket(devToolsPort, child, chromium.stderr);
    client = new CdpClient(wsUrl);
    await client.connect();

    const documentResponses = [];
    let documentCursor = 0;

    client.on('Runtime.exceptionThrown', ({ exceptionDetails }) => {
      summary.exceptions.push({
        stage: currentStage,
        text: exceptionDetails?.text ?? 'uncaught exception',
        description: exceptionDetails?.exception?.description ?? null,
        url: exceptionDetails?.url ?? null,
        lineNumber: exceptionDetails?.lineNumber ?? null,
      });
    });
    client.on('Log.entryAdded', ({ entry }) => {
      if (entry?.level !== 'error') return;
      summary.consoleErrors.push({
        stage: currentStage,
        source: entry.source ?? null,
        text: entry.text ?? null,
        url: entry.url ?? null,
        lineNumber: entry.lineNumber ?? null,
      });
    });
    client.on('Runtime.consoleAPICalled', ({ type, args, stackTrace }) => {
      if (type !== 'error' && type !== 'assert') return;
      const frame = stackTrace?.callFrames?.[0];
      summary.consoleErrors.push({
        stage: currentStage,
        source: `console.${type}`,
        text: (args ?? []).map(formatConsoleArg).join(' ').slice(0, 2000) || '(empty console error)',
        url: frame?.url ?? null,
        lineNumber: frame?.lineNumber ?? null,
      });
    });
    client.on('Network.responseReceived', ({ type, response }) => {
      if (type !== 'Document' || !response) return;
      documentResponses.push({ url: response.url, status: response.status });
    });
    client.on('Network.loadingFailed', (params) => {
      if (params.type !== 'Document') return;
      summary.failedNavigations.push({
        stage: currentStage,
        kind: 'network-error',
        url: null,
        status: null,
        detail: params.errorText ?? 'Document load failed',
      });
    });

    await client.send('Page.enable');
    await client.send('Runtime.enable');
    await client.send('Log.enable');
    await client.send('Network.enable');

    const version = await client.send('Browser.getVersion');
    summary.browserVersion = version.product ?? null;

    const checkDocumentResponse = () => {
      const docs = documentResponses.slice(documentCursor);
      documentCursor = documentResponses.length;
      const last = docs.at(-1);
      if (last && last.status >= 400) {
        summary.failedNavigations.push({
          stage: currentStage,
          kind: 'http-error',
          url: last.url,
          status: last.status,
          detail: `Document responded with HTTP ${last.status}`,
        });
      }
    };

    const navigate = async (url) => {
      documentCursor = documentResponses.length;
      const loaded = client.once('Page.loadEventFired');
      const result = await client.send('Page.navigate', { url });
      if (result.errorText) {
        summary.failedNavigations.push({
          stage: currentStage,
          kind: 'navigation-error',
          url,
          status: null,
          detail: result.errorText,
        });
        throw new Error(`navigation failed for ${url}: ${result.errorText}`);
      }
      await loaded;
      await delay(SETTLE_MS);
      checkDocumentResponse();
    };

    if (opts.login) {
      currentStage = 'login';
      await navigate(`${opts.base}/login`);
      const formReady = await evaluate(
        client,
        `(() => {
          const email = document.querySelector('#email');
          const password = document.querySelector('#password');
          const form = email?.closest('form');
          if (!email || !password || !form) return { ok: false, reason: 'login form not found' };
          email.value = ${JSON.stringify(opts.login)};
          password.value = ${JSON.stringify(opts.password)};
          email.dispatchEvent(new Event('input', { bubbles: true }));
          password.dispatchEvent(new Event('input', { bubbles: true }));
          return { ok: true };
        })()`,
      );
      if (!formReady?.ok) {
        throw new Error(formReady?.reason ?? 'login form not found');
      }
      documentCursor = documentResponses.length;
      const submitted = client.once('Page.loadEventFired');
      await evaluate(
        client,
        `(() => {
          const form = document.querySelector('#email')?.closest('form');
          if (!form) return false;
          form.requestSubmit();
          return true;
        })()`,
      );
      await submitted;
      await delay(SETTLE_MS);
      checkDocumentResponse();
      const afterLoginPath = await evaluate(client, 'location.pathname');
      if (afterLoginPath === '/login') {
        throw new Error('login failed: still on /login after submit');
      }
    }

    currentStage = 'target';
    await navigate(opts.targetUrl.href);

    const pageResult = await evaluate(
      client,
      `(() => {
        const bodyText = (document.body?.innerText ?? '').replace(/\\s+/g, ' ').trim();
        const expectedPath = ${JSON.stringify(opts.targetUrl.pathname)};
        const normalizePath = (value) => value.length > 1 ? value.replace(/\\/+$/, '') : value;
        const expects = ${JSON.stringify(opts.expects)};
        const assertions = [];
        assertions.push({
          name: 'document-ready',
          pass: document.readyState === 'complete',
          detail: 'readyState=' + document.readyState,
        });
        assertions.push({
          name: 'pathname',
          pass: normalizePath(location.pathname) === normalizePath(expectedPath),
          detail: 'expected ' + expectedPath + ', got ' + location.pathname,
        });
        assertions.push({
          name: 'has-heading',
          pass: document.querySelectorAll('h1').length >= 1,
          detail: 'h1 count=' + document.querySelectorAll('h1').length,
        });
        for (const text of expects) {
          const needle = text.replace(/\\s+/g, ' ').trim();
          assertions.push({
            name: 'text:' + needle,
            pass: bodyText.includes(needle),
            detail: bodyText.includes(needle)
              ? 'visible text found'
              : 'expected text not found in visible page text',
          });
        }
        return {
          assertions,
          finalUrl: location.href,
          title: document.title,
        };
      })()`,
    );

    summary.assertions = pageResult.assertions;
    summary.finalUrl = pageResult.finalUrl;
    summary.title = pageResult.title;

    const screenshot = await client.send('Page.captureScreenshot', { format: 'png' });
    writeFileSync(screenshotPath, Buffer.from(screenshot.data, 'base64'));
    screenshotCaptured = true;

    const failedAssertions = summary.assertions.filter((assertion) => !assertion.pass);
    summary.ok =
      failedAssertions.length === 0 &&
      summary.consoleErrors.length === 0 &&
      summary.exceptions.length === 0 &&
      summary.failedNavigations.length === 0;
  } catch (error) {
    summary.error = error instanceof Error ? error.message : String(error);
    summary.ok = false;
    if (client && !client.closed && !screenshotCaptured) {
      try {
        const screenshot = await client.send('Page.captureScreenshot', { format: 'png' });
        writeFileSync(screenshotPath, Buffer.from(screenshot.data, 'base64'));
        screenshotCaptured = true;
      } catch {
        // Keep the original failure as the run error.
      }
    }
  } finally {
    summary.durationMs = Date.now() - startMs;
    if (child) await stopChromium(child, userDataDir, client);
    else if (userDataDir) rmSync(userDataDir, { recursive: true, force: true });
    if (client) client.close();
    releaseLock(lockAcquired);

    try {
      writeFileSync(summaryPath, `${JSON.stringify(summary, null, 2)}\n`);
    } catch {
      // The output directory should exist; keep exit status authoritative.
    }
  }

  console.log(`${summary.ok ? 'SMOKE PASS' : 'SMOKE FAIL'} ${opts.path} (${summary.durationMs} ms)`);
  console.log(`  run:        ${summary.run}`);
  console.log(`  screenshot: ${summary.screenshot}`);
  console.log(`  summary:    ${summary.summary}`);
  console.log(
    `  assertions: ${summary.assertions.filter((a) => a.pass).length}/${summary.assertions.length} passed`,
  );
  if (summary.error) console.log(`  error:      ${summary.error}`);
  for (const assertion of summary.assertions.filter((a) => !a.pass)) {
    console.log(`  failed:     ${assertion.name} — ${assertion.detail}`);
  }
  for (const entry of summary.consoleErrors) {
    console.log(`  console:    [${entry.stage}] ${entry.text}`);
  }
  for (const entry of summary.exceptions) {
    console.log(`  exception:  [${entry.stage}] ${entry.description ?? entry.text}`);
  }
  for (const entry of summary.failedNavigations) {
    console.log(`  navigation: [${entry.stage}] ${entry.detail}`);
  }

  process.exit(summary.ok ? 0 : 1);
}

run().catch((error) => {
  console.error(`smoke harness error: ${error instanceof Error ? error.message : String(error)}`);
  process.exit(1);
});
