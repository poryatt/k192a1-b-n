#!/usr/bin/env node
// Zero-dependency Chromium CDP motion verification by frames (ADR-029).
// Reuses the launch/CDP/lock patterns of scripts/qa/smoke.mjs and adds frame
// capture, pixel diffing, in-page animation observation, contrast sampling and
// computed-style snapshots. Output stays under the git-ignored storage/qa/<run>/.
//
// Usage:
//   node scripts/qa/verify-motion-frames.mjs --base=http://127.0.0.1:8080 \
//     --login=owner@kabin.test --password='Demo!1405' \
//     [--only=snapshot,nav,glow,ghost,compositor,reduced,contrast,nonvt,transparency] \
//     [--compare=storage/qa/<run>/css-snapshot.json] [--glow-ms=10000]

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
import http from 'node:http';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import zlib from 'node:zlib';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
const LOCK_ROOT = resolveSharedRoot();
const LOCK_PATH = path.join(LOCK_ROOT, 'storage', 'framework', 'locks', 'browser.lock');
const OUTPUT_ROOT = path.join(ROOT, 'storage', 'qa');
const CSS_PATH = path.join(ROOT, 'public', 'css', 'app.css');
const CDP_TIMEOUT_MS = 20000;
const VIEWPORT = { width: 1440, height: 900 };
const ALL_PHASES = [
  'snapshot', 'nav', 'glow', 'ghost', 'compositor', 'reduced', 'contrast', 'nonvt', 'transparency',
];
const SNAPSHOT_PAGES = [
  '/dashboard', '/dashboard/progress', '/attendance', '/employees',
  '/organization', '/audit-logs', '/motion-test',
];
const NAV_PAIRS = [
  { from: '/dashboard', to: '/attendance', targetTitle: 'کارکرد و حضور' },
  { from: '/dashboard/progress', to: '/employees', targetTitle: 'کارمندان' },
];
const SNAPSHOT_SELECTORS = [
  '.card', '.metric', '.metric-band', '.btn', '.icon-button', '.nav-link',
  '.nav-link[aria-current="page"]', '.nav-link[aria-current="page"] > .nav-link__indicator',
  '.sidebar', '.topbar', '.app-main', '.app-main > *', '.page-header',
  '.dashboard-grid', '.dashboard-grid::before', '.page-header::before',
  '.glow-field', '.glow-field__blob--a', '.glow-field__blob--b', '.glow-field__blob--c',
  '.ambient', '.ambient::before', '.ambient__orb--jade', '.ambient__orb--amber',
  '.ambient__orb--teal', '.alert', '.reveal-target', '.pp-panel', '.pp-stat',
  '.data-table tbody tr', '.stepper__item', '.quick-link', '.text-link', '.text-link::after',
];
const SNAPSHOT_PROPS = [
  'transitionProperty', 'transitionDuration', 'transitionTimingFunction', 'transitionDelay',
  'animationName', 'animationDuration', 'animationTimingFunction', 'animationDelay',
  'animationIterationCount', 'animationDirection', 'animationFillMode', 'animationPlayState',
  'willChange',
];
const ALLOWED_PERPETUAL_PROPS = new Set(['transform', 'opacity', 'translate', 'scale', 'offset']);
const MOTION_ROOTS = '.ambient, .glow-field, .page-header, .dashboard-grid';
const REDUCED_NOTICE_TEXT = 'کاهش حرکت در سیستم‌عامل شما فعال است؛ بنابراین انیمیشن‌های برنامه غیرفعال شده‌اند.';
const REDUCED_NOTICE_BUTTON = 'متوجه شدم';
const OPAQUE_CHECK_SELECTORS = [
  '.app-main', '.page-header', '.page-header h1', '.metric-band', '.metric-band .metric',
  '.dashboard-grid', '.dashboard-grid .card', '.pp-board', '.pp-hero', '.pp-panel',
];

const delay = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const round = (n, d = 3) => Number(Number(n).toFixed(d));

function resolveSharedRoot() {
  try {
    const commonDir = execFileSync(
      'git', ['rev-parse', '--path-format=absolute', '--git-common-dir'],
      { cwd: ROOT, encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] },
    ).trim();
    if (commonDir.endsWith('/.git') || commonDir.endsWith('\\.git')) return path.dirname(commonDir);
  } catch {
    // Not a git checkout or git unavailable: fall back to this script's root.
  }
  return ROOT;
}

function usage() {
  return `Usage:
  node scripts/qa/verify-motion-frames.mjs --base=http://127.0.0.1:8080 \\
    --login=owner@kabin.test --password='Demo!1405' \\
    [--only=snapshot,nav,glow,ghost,compositor,reduced,contrast,nonvt,transparency] \\
    [--compare=storage/qa/<run>/css-snapshot.json] [--glow-ms=10000]

Phases (default: all): ${ALL_PHASES.join(', ')}
The browser runs headed (GPU enabled) by default; captured frames are saved
under storage/qa/<run>/ which is git-ignored and must never be committed.`;
}

function parseArgs(argv) {
  const opts = { phases: [...ALL_PHASES], glowMs: 10000 };
  for (let i = 0; i < argv.length; i += 1) {
    const arg = argv[i];
    if (arg === '--help' || arg === '-h') {
      console.log(usage());
      process.exit(0);
    }
    if (!arg.startsWith('--')) throw new Error(`unexpected argument: ${arg}\n${usage()}`);
    let key;
    let value;
    const eq = arg.indexOf('=');
    if (eq !== -1) {
      key = arg.slice(2, eq);
      value = arg.slice(eq + 1);
    } else {
      key = arg.slice(2);
      value = argv[i + 1];
      if (value === undefined || value.startsWith('--')) throw new Error(`missing value for --${key}\n${usage()}`);
      i += 1;
    }
    switch (key) {
      case 'base':
        opts.base = value.replace(/\/+$/, '');
        break;
      case 'login':
        opts.login = value;
        break;
      case 'password':
        opts.password = value;
        break;
      case 'only': {
        const requested = value.split(',').map((part) => part.trim()).filter(Boolean);
        const unknown = requested.filter((part) => !ALL_PHASES.includes(part));
        if (unknown.length) throw new Error(`unknown phase(s): ${unknown.join(', ')}\n${usage()}`);
        opts.phases = requested;
        break;
      }
      case 'compare':
        opts.compare = value;
        break;
      case 'glow-ms':
        opts.glowMs = Number(value);
        if (!Number.isFinite(opts.glowMs) || opts.glowMs < 500) throw new Error('--glow-ms must be >= 500');
        break;
      default:
        throw new Error(`unknown option --${key}\n${usage()}`);
    }
  }
  if (!opts.base) throw new Error(`--base is required\n${usage()}`);
  if ((opts.login && !opts.password) || (!opts.login && opts.password)) {
    throw new Error('--login and --password must be provided together');
  }
  const baseUrl = new URL(opts.base);
  if (!['http:', 'https:'].includes(baseUrl.protocol)) throw new Error('--base must be an http:// or https:// URL');
  opts.base = baseUrl.href.replace(/\/+$/, '');
  if (opts.compare) opts.compare = path.resolve(ROOT, opts.compare);
  return opts;
}

/* --------------------------------------------------------------------------
 * Tiny PNG codec (8-bit, non-interlaced RGB/RGBA/gray) + pixel helpers.
 * Only what Chrome's PNG screenshots and screencast frames need.
 * -------------------------------------------------------------------------- */

const CRC_TABLE = (() => {
  const table = new Uint32Array(256);
  for (let n = 0; n < 256; n += 1) {
    let c = n;
    for (let k = 0; k < 8; k += 1) c = (c & 1) ? (0xedb88320 ^ (c >>> 1)) : (c >>> 1);
    table[n] = c >>> 0;
  }
  return table;
})();

function crc32(buffer) {
  let c = 0xffffffff;
  for (let i = 0; i < buffer.length; i += 1) c = CRC_TABLE[(c ^ buffer[i]) & 0xff] ^ (c >>> 8);
  return (c ^ 0xffffffff) >>> 0;
}

function pngChunk(type, data) {
  const length = Buffer.alloc(4);
  length.writeUInt32BE(data.length, 0);
  const typed = Buffer.concat([Buffer.from(type, 'ascii'), data]);
  const crc = Buffer.alloc(4);
  crc.writeUInt32BE(crc32(typed), 0);
  return Buffer.concat([length, typed, crc]);
}

function encodePng(width, height, rgba) {
  const stride = width * 4;
  const raw = Buffer.alloc((stride + 1) * height);
  for (let y = 0; y < height; y += 1) {
    raw[y * (stride + 1)] = 0;
    rgba.copy(raw, y * (stride + 1) + 1, y * stride, (y + 1) * stride);
  }
  const ihdr = Buffer.alloc(13);
  ihdr.writeUInt32BE(width, 0);
  ihdr.writeUInt32BE(height, 4);
  ihdr[8] = 8;
  ihdr[9] = 6;
  ihdr[10] = 0;
  ihdr[11] = 0;
  ihdr[12] = 0;
  return Buffer.concat([
    Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]),
    pngChunk('IHDR', ihdr),
    pngChunk('IDAT', zlib.deflateSync(raw, { level: 6 })),
    pngChunk('IEND', Buffer.alloc(0)),
  ]);
}

function decodePng(buffer) {
  if (buffer.length < 24 || buffer.readUInt32BE(0) !== 0x89504e47) throw new Error('not a PNG');
  let offset = 8;
  let width = 0;
  let height = 0;
  let bitDepth = 0;
  let colorType = 0;
  let interlace = 0;
  const idat = [];
  while (offset + 8 <= buffer.length) {
    const length = buffer.readUInt32BE(offset);
    const type = buffer.toString('ascii', offset + 4, offset + 8);
    const data = buffer.subarray(offset + 8, offset + 8 + length);
    offset += 12 + length;
    if (type === 'IHDR') {
      width = data.readUInt32BE(0);
      height = data.readUInt32BE(4);
      bitDepth = data[8];
      colorType = data[9];
      interlace = data[12];
    } else if (type === 'IDAT') {
      idat.push(data);
    } else if (type === 'IEND') {
      break;
    }
  }
  if (bitDepth !== 8 || interlace !== 0) throw new Error(`unsupported PNG (depth=${bitDepth}, interlace=${interlace})`);
  const channels = { 0: 1, 2: 3, 4: 2, 6: 4 }[colorType];
  if (!channels) throw new Error(`unsupported PNG color type ${colorType}`);
  const raw = zlib.inflateSync(Buffer.concat(idat));
  const stride = width * channels;
  const out = Buffer.alloc(width * height * 4);
  let prev = Buffer.alloc(stride);
  let p = 0;
  for (let y = 0; y < height; y += 1) {
    const filter = raw[p];
    p += 1;
    const cur = Buffer.from(raw.subarray(p, p + stride));
    p += stride;
    if (filter === 1) {
      for (let i = 0; i < stride; i += 1) {
        const a = i >= channels ? cur[i - channels] : 0;
        cur[i] = (cur[i] + a) & 0xff;
      }
    } else if (filter === 2) {
      for (let i = 0; i < stride; i += 1) cur[i] = (cur[i] + prev[i]) & 0xff;
    } else if (filter === 3) {
      for (let i = 0; i < stride; i += 1) {
        const a = i >= channels ? cur[i - channels] : 0;
        const b = prev[i];
        cur[i] = (cur[i] + ((a + b) >> 1)) & 0xff;
      }
    } else if (filter === 4) {
      for (let i = 0; i < stride; i += 1) {
        const a = i >= channels ? cur[i - channels] : 0;
        const b = prev[i];
        const c = i >= channels ? prev[i - channels] : 0;
        const pa = Math.abs(b - c);
        const pb = Math.abs(a - c);
        const pc = Math.abs(a + b - 2 * c);
        const pr = pa <= pb && pa <= pc ? a : (pb <= pc ? b : c);
        cur[i] = (cur[i] + pr) & 0xff;
      }
    } else if (filter !== 0) {
      throw new Error(`unsupported PNG filter ${filter}`);
    }
    let dst = y * width * 4;
    if (channels === 4) {
      cur.copy(out, dst);
    } else if (channels === 3) {
      for (let x = 0; x < width; x += 1) {
        out[dst] = cur[x * 3];
        out[dst + 1] = cur[x * 3 + 1];
        out[dst + 2] = cur[x * 3 + 2];
        out[dst + 3] = 255;
        dst += 4;
      }
    } else if (channels === 2) {
      for (let x = 0; x < width; x += 1) {
        out[dst] = cur[x * 2];
        out[dst + 1] = cur[x * 2];
        out[dst + 2] = cur[x * 2];
        out[dst + 3] = cur[x * 2 + 1];
        dst += 4;
      }
    } else {
      for (let x = 0; x < width; x += 1) {
        out[dst] = cur[x];
        out[dst + 1] = cur[x];
        out[dst + 2] = cur[x];
        out[dst + 3] = 255;
        dst += 4;
      }
    }
    prev = cur;
  }
  return { width, height, data: out };
}

const lum255 = (r, g, b) => 0.2126 * r + 0.7152 * g + 0.0722 * b;

function srgbToLinear(v) {
  const c = v / 255;
  return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
}

function relativeLuminance(r, g, b) {
  return 0.2126 * srgbToLinear(r) + 0.7152 * srgbToLinear(g) + 0.0722 * srgbToLinear(b);
}

function contrastRatio(fg, bg) {
  const l1 = relativeLuminance(fg[0], fg[1], fg[2]);
  const l2 = relativeLuminance(bg[0], bg[1], bg[2]);
  const hi = Math.max(l1, l2);
  const lo = Math.min(l1, l2);
  return (hi + 0.05) / (lo + 0.05);
}

function parseCssColor(value) {
  const match = String(value || '').match(/rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)(?:[\s,/]+([\d.]+))?\s*\)/i);
  if (!match) return null;
  return { r: Number(match[1]), g: Number(match[2]), b: Number(match[3]), a: match[4] === undefined ? 1 : Number(match[4]) };
}

function compositeColor(fg, bg) {
  const a = fg.a === undefined ? 1 : fg.a;
  return [
    fg.r * a + bg[0] * (1 - a),
    fg.g * a + bg[1] * (1 - a),
    fg.b * a + bg[2] * (1 - a),
  ];
}

function diffImages(a, b, rect = null) {
  if (a.width !== b.width || a.height !== b.height) throw new Error(`image size mismatch ${a.width}x${a.height} vs ${b.width}x${b.height}`);
  let x0 = 0;
  let y0 = 0;
  let x1 = a.width;
  let y1 = a.height;
  if (rect) {
    x0 = Math.max(0, Math.floor(rect.x));
    y0 = Math.max(0, Math.floor(rect.y));
    x1 = Math.min(a.width, Math.ceil(rect.x + rect.w));
    y1 = Math.min(a.height, Math.ceil(rect.y + rect.h));
  }
  let sum = 0;
  let max = 0;
  let lumaSum = 0;
  let count = 0;
  let changed = 0;
  for (let y = y0; y < y1; y += 1) {
    for (let x = x0; x < x1; x += 1) {
      const i = (y * a.width + x) * 4;
      const dr = Math.abs(a.data[i] - b.data[i]);
      const dg = Math.abs(a.data[i + 1] - b.data[i + 1]);
      const db = Math.abs(a.data[i + 2] - b.data[i + 2]);
      const m = Math.max(dr, dg, db);
      if (m > max) max = m;
      sum += dr + dg + db;
      lumaSum += Math.abs(lum255(a.data[i], a.data[i + 1], a.data[i + 2]) - lum255(b.data[i], b.data[i + 1], b.data[i + 2]));
      if (m > 0) changed += 1;
      count += 1;
    }
  }
  if (!count) return { mean: 0, max: 0, meanLuma: 0, changed: 0, pixels: 0 };
  return { mean: round(sum / (count * 3), 3), max, meanLuma: round(lumaSum / count, 3), changed, pixels: count };
}

/* --------------------------------------------------------------------------
 * CSS source audit + snapshot comparison
 * -------------------------------------------------------------------------- */
function auditMotionCss() {
  const css = readFileSync(CSS_PATH, 'utf8');
  const declRe = /(?:^|[;{}])\s*(transition|transition-duration|transition-timing-function|transition-delay|animation|animation-duration|animation-timing-function|animation-delay)\s*:\s*([^;{}]+);/g;
  let total = 0;
  let motionToken = 0;
  let anyToken = 0;
  let literal = 0;
  let match;
  while ((match = declRe.exec(css))) {
    total += 1;
    const value = match[2];
    if (/var\(--motion-/.test(value)) motionToken += 1;
    if (/var\(--(motion|dur|ease)-/.test(value)) anyToken += 1;
    if (/\d+(?:\.\d+)?m?s\b|cubic-bezier\(/.test(value)) literal += 1;
  }
  const keyCounts = new Map();
  for (const m of css.matchAll(/@keyframes\s+([\w-]+)/g)) keyCounts.set(m[1], (keyCounts.get(m[1]) || 0) + 1);
  const duplicates = [...keyCounts.entries()].filter(([, n]) => n > 1).map(([name, n]) => ({ name, count: n }));
  // Parse balanced keyframes blocks for selected motion keyframes.
  const keyframeProps = {};
  for (const name of ['kabin-aurora-drift', 'kabin-ambient-a', 'kabin-ambient-b', 'kabin-dashboard-aura',
    'kabin-glow-a', 'kabin-glow-b', 'kabin-glow-c', 'kabin-nav-vt-out', 'kabin-nav-vt-in', 'kabin-vt-in', 'kabin-vt-out']) {
    const re = new RegExp(`@keyframes\\s+${name}\\s*\\{`, 'g');
    let m;
    while ((m = re.exec(css))) {
      let depth = 0;
      let end = m.index;
      for (; end < css.length; end += 1) {
        if (css[end] === '{') depth += 1;
        else if (css[end] === '}') {
          depth -= 1;
          if (depth === 0) { end += 1; break; }
        }
      }
      const block = css.slice(m.index, end);
      const props = new Set();
      for (const d of block.matchAll(/([a-z-]+)\s*:\s*[^;{}]+;/g)) {
        if (!['animation', 'animation-duration', 'animation-timing-function'].includes(d[1])) props.add(d[1]);
      }
      keyframeProps[name] = [...new Set([...(keyframeProps[name] || []), ...props])].sort();
    }
  }
  const willChange = [...css.matchAll(/will-change\s*:\s*([^;]+);/g)].map((m) => m[1].trim());
  const killSwitch = /@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{[\s\S]*?animation:\s*none\s*!important/.test(css);
  return {
    lines: css.split(/\r?\n/).length,
    transitionAnimationDeclarations: total,
    usingMotionToken: motionToken,
    usingAnyMotionEaseDurToken: anyToken,
    withLiteralDurationOrEasing: literal,
    duplicateKeyframes: duplicates,
    keyframeProps,
    willChangeDeclarations: willChange,
    reducedMotionKillSwitchPresent: killSwitch,
  };
}

function compareSnapshots(before, after) {
  const diffs = [];
  const pagesBefore = before.pages || {};
  const pagesAfter = after.pages || {};
  const paths = [...new Set([...Object.keys(pagesBefore), ...Object.keys(pagesAfter)])];
  for (const page of paths) {
    const bPage = pagesBefore[page] || {};
    const aPage = pagesAfter[page] || {};
    const selectors = [...new Set([...Object.keys(bPage), ...Object.keys(aPage)])];
    for (const selector of selectors) {
      const b = bPage[selector] ?? null;
      const a = aPage[selector] ?? null;
      if (b === null || a === null) {
        if (b !== a) diffs.push({ page, selector, prop: '(presence)', before: b === null ? 'missing' : 'present', after: a === null ? 'missing' : 'present' });
        continue;
      }
      for (const prop of SNAPSHOT_PROPS) {
        if (b[prop] !== a[prop]) diffs.push({ page, selector, prop, before: b[prop], after: a[prop] });
      }
    }
  }
  return diffs;
}

/* --------------------------------------------------------------------------
 * Chromium CDP harness (patterned after scripts/qa/smoke.mjs). Headed Chrome
 * with GPU enabled by default so frames are not compositor-throttled.
 * -------------------------------------------------------------------------- */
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
    // Best effort; lock may already have been removed on abnormal exit.
  }
}

function findChromium() {
  if (process.env.CHROMIUM_BIN) return process.env.CHROMIUM_BIN;
  const candidates = [
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files\\Chromium\\Application\\chrome.exe',
    '/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome',
    '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  ];
  for (const candidate of candidates) if (existsSync(candidate)) return candidate;
  throw new Error('Chromium binary not found; set CHROMIUM_BIN or install Chrome/Chromium');
}

function startChromium(executable, userDataDir, extraArgs = []) {
  const args = [
    '--remote-debugging-port=0',
    '--remote-allow-origins=*',
    `--user-data-dir=${userDataDir}`,
    '--no-sandbox',
    '--disable-dev-shm-usage',
    '--no-first-run',
    '--no-default-browser-check',
    '--disable-extensions',
    '--disable-background-networking',
    '--disable-background-timer-throttling',
    '--disable-renderer-backgrounding',
    '--disable-backgrounding-occluded-windows',
    '--disable-features=CalculateNativeWinOcclusion',
    '--window-size=1460,1040',
    '--window-position=20,20',
    ...extraArgs,
    'about:blank',
  ];
  const child = spawn(executable, args, { stdio: ['ignore', 'ignore', 'pipe'] });
  let stderr = '';
  child.stderr.on('data', (chunk) => { stderr = `${stderr}${chunk.toString()}`.slice(-4000); });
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
      if (lines.length >= 2 && /^\d+$/.test(lines[0]) && lines[1].startsWith('/')) return Number(lines[0]);
    }
    if (hasExited(child)) throw new Error(`Chromium exited early (code ${child.exitCode ?? child.signalCode}): ${stderrTail()}`);
    await delay(80);
  }
  throw new Error(`timed out waiting for DevToolsActivePort: ${stderrTail()}`);
}

async function findPageWebSocket(port, child, stderrTail) {
  const deadline = Date.now() + CDP_TIMEOUT_MS;
  let lastError = 'no page target';
  while (Date.now() < deadline) {
    try {
      const response = await fetch(`http://127.0.0.1:${port}/json/list`, { signal: AbortSignal.timeout(2000) });
      if (response.ok) {
        const targets = await response.json();
        const page = targets.find((t) => t.type === 'page' && typeof t.webSocketDebuggerUrl === 'string');
        if (page) return page.webSocketDebuggerUrl;
        lastError = 'no page target in /json/list';
      } else {
        lastError = `/json/list returned HTTP ${response.status}`;
      }
    } catch (error) {
      lastError = error instanceof Error ? error.message : String(error);
    }
    if (hasExited(child)) throw new Error(`Chromium exited early (code ${child.exitCode ?? child.signalCode}): ${stderrTail()}`);
    await delay(80);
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
      for (const { reject, method } of this.pending.values()) reject(new Error(`CDP connection closed while waiting for ${method}`));
      this.pending.clear();
    });
  }

  connect() {
    return new Promise((resolve, reject) => {
      this.ws.addEventListener('open', () => resolve(), { once: true });
      this.ws.addEventListener('error', () => reject(new Error('CDP WebSocket connection failed')), { once: true });
    });
  }

  handleMessage(raw) {
    let message;
    try { message = JSON.parse(raw); } catch { return; }
    if (message.id) {
      const pending = this.pending.get(message.id);
      if (!pending) return;
      this.pending.delete(message.id);
      if (message.error) pending.reject(new Error(`${pending.method}: ${message.error.message ?? 'CDP error'}`));
      else pending.resolve(message.result ?? {});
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
        if (this.pending.delete(id)) reject(new Error(`timed out waiting for ${method}`));
      }, timeoutMs);
      this.pending.set(id, {
        method,
        resolve: (value) => { clearTimeout(timer); resolve(value); },
        reject: (error) => { clearTimeout(timer); reject(error); },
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
    try { this.ws.close(); } catch { /* ignore */ }
  }
}

async function stopChromium(child, userDataDir, client = null) {
  if (child && !hasExited(child)) {
    if (client && !client.closed) {
      try { await client.send('Browser.close', {}, 2000); } catch { /* socket may close before reply */ }
    }
    const deadline = Date.now() + 3000;
    while (!hasExited(child) && Date.now() < deadline) await delay(50);
    if (!hasExited(child)) {
      child.kill('SIGTERM');
      const termDeadline = Date.now() + 3000;
      while (!hasExited(child) && Date.now() < termDeadline) await delay(50);
    }
    if (!hasExited(child)) { child.kill('SIGKILL'); await delay(100); }
  }
  if (userDataDir) {
    try { rmSync(userDataDir, { recursive: true, force: true }); } catch { /* best effort */ }
  }
}

async function evaluate(client, expression, timeoutMs = CDP_TIMEOUT_MS) {
  const response = await client.send('Runtime.evaluate', {
    expression, returnByValue: true, awaitPromise: true,
  }, timeoutMs);
  if (response.exceptionDetails) {
    const description = response.exceptionDetails.exception?.description ?? response.exceptionDetails.text;
    throw new Error(`page evaluation failed: ${description}`);
  }
  return response.result?.value;
}

// Instrumentation installed before any page script on every new document:
// records pagereveal details and opacity animations per element right after
// the event (sync + two rAFs + 60/180 ms), excluding view-transition pseudos
// and pseudo-elements (decorative glows are not double text).
const PAGE_INSTRUMENTATION = `(() => {
  window.__kabinAudit = { events: [] };
  function describe(el) {
    if (!el || !el.tagName) return 'unknown';
    const id = el.id ? '#' + el.id : '';
    const cls = typeof el.className === 'string' && el.className.trim()
      ? '.' + el.className.trim().split(/\\s+/).slice(0, 3).join('.') : '';
    return el.tagName.toLowerCase() + id + cls;
  }
  window.addEventListener('pagereveal', function (e) {
    const rec = { hasViewTransition: !!(e && e.viewTransition), at: Math.round(performance.now()), samples: [] };
    window.__kabinAudit.events.push(rec);
    function capture(tag) {
      try {
        const map = new Map();
        const nameCounts = {};
        let totalOpacity = 0;
        let running = 0;
        const list = document.getAnimations ? document.getAnimations() : [];
        for (const a of list) {
          if (a.playState !== 'running') continue;
          running += 1;
          const label = String(a.animationName || a.transitionProperty || a.constructor.name || 'animation');
          nameCounts[label] = (nameCounts[label] || 0) + 1;
          const eff = a.effect;
          if (!eff || !eff.target || eff.pseudoElement) continue;
          let frames = [];
          try { frames = eff.getKeyframes ? eff.getKeyframes() : []; } catch (err) { frames = []; }
          let hasOpacity = false;
          for (const frame of frames) {
            if (Object.prototype.hasOwnProperty.call(frame, 'opacity')) { hasOpacity = true; break; }
          }
          if (!hasOpacity) continue;
          totalOpacity += 1;
          const el = eff.target;
          if (!map.has(el)) map.set(el, []);
          map.get(el).push(label);
        }
        const over = [];
        for (const [el, elNames] of map.entries()) {
          if (elNames.length > 1) over.push({ element: describe(el), count: elNames.length, animations: elNames });
        }
        rec.samples.push({ tag, at: Math.round(performance.now()), running, totalOpacity, over, names: nameCounts });
      } catch (error) {
        rec.samples.push({ tag, error: String(error) });
      }
    }
    capture('pagereveal');
    requestAnimationFrame(function () {
      capture('raf1');
      requestAnimationFrame(function () { capture('raf2'); });
    });
    setTimeout(function () { capture('t60'); }, 60);
    setTimeout(function () { capture('t180'); }, 180);
  }, true);
})();`;

async function launchSession(opts, extraArgs = []) {
  const executable = findChromium();
  const userDataDir = mkdtempSync(path.join(tmpdir(), 'kabin-cdp-'));
  const launchArgs = process.env.KABIN_QA_HEADLESS === '1' ? ['--headless=new', ...extraArgs] : extraArgs;
  const chromium = startChromium(executable, userDataDir, launchArgs);
  const session = {
    child: chromium.child, userDataDir, client: null, consoleErrors: [], exceptions: [], navigations: [], extraArgs,
  };
  try {
    const port = await waitForDevToolsPort(userDataDir, chromium.child, chromium.stderr);
    const wsUrl = await findPageWebSocket(port, chromium.child, chromium.stderr);
    session.client = new CdpClient(wsUrl);
    await session.client.connect();
    const client = session.client;
    client.on('Runtime.exceptionThrown', ({ exceptionDetails }) => {
      session.exceptions.push(exceptionDetails?.exception?.description ?? exceptionDetails?.text ?? 'exception');
    });
    client.on('Log.entryAdded', ({ entry }) => {
      if (entry?.level === 'error') session.consoleErrors.push(entry.text ?? 'console error');
    });
    client.on('Runtime.consoleAPICalled', ({ type, args }) => {
      if (type !== 'error' && type !== 'assert') return;
      const text = (args ?? []).map((a) => a?.value ?? a?.description ?? '').join(' ').trim();
      if (text) session.consoleErrors.push(text.slice(0, 1000));
    });
    client.on('Network.responseReceived', ({ type, response }) => {
      if (type === 'Document' && response) session.navigations.push({ url: response.url, status: response.status });
    });
    await client.send('Page.enable');
    await client.send('Runtime.enable');
    await client.send('Log.enable');
    await client.send('Network.enable');
    await client.send('Page.addScriptToEvaluateOnNewDocument', { source: PAGE_INSTRUMENTATION });
    await client.send('Emulation.setDeviceMetricsOverride', {
      width: VIEWPORT.width, height: VIEWPORT.height, deviceScaleFactor: 1, mobile: false,
      screenWidth: VIEWPORT.width, screenHeight: VIEWPORT.height,
    });
    await client.send('Page.bringToFront').catch(() => {});
    try { await client.send('Emulation.setFocusEmulationEnabled', { enabled: true }); } catch { /* optional */ }
    const version = await client.send('Browser.getVersion');
    session.browserVersion = version.product ?? null;
    session.userAgent = version.userAgent ?? null;
    return session;
  } catch (error) {
    await stopChromium(session.child, userDataDir, session.client);
    if (session.client) session.client.close();
    throw error;
  }
}

async function closeSession(session, lockClient = null) {
  try { await session.client?.send('Page.stopScreencast').catch(() => {}); } catch { /* ignore */ }
  await stopChromium(session.child, session.userDataDir, session.client ?? lockClient);
  session.client?.close();
}

async function setViewport(client, width, height) {
  await client.send('Emulation.setDeviceMetricsOverride', {
    width, height, deviceScaleFactor: 1, mobile: false, screenWidth: width, screenHeight: height,
  });
}

async function setMedia(client, { motion = 'no-preference', transparency = null, colorScheme = 'light', media = 'screen' } = {}) {
  const features = [{ name: 'prefers-reduced-motion', value: motion }];
  if (transparency) features.push({ name: 'prefers-reduced-transparency', value: transparency });
  if (colorScheme) features.push({ name: 'prefers-color-scheme', value: colorScheme });
  await client.send('Emulation.setEmulatedMedia', { media, features });
}

async function waitForLoad(client, action, timeoutMs = 25000) {
  const loaded = client.once('Page.loadEventFired', timeoutMs);
  const result = await action();
  if (result?.errorText) throw new Error(`navigation failed: ${result.errorText}`);
  await loaded;
}

async function goto(session, pathName, waitMs = 300) {
  const url = `${session.base}${pathName}`;
  await bringToFront(session.client);
  await waitForLoad(session.client, () => session.client.send('Page.navigate', { url }));
  await delay(waitMs);
}

async function bringToFront(client) {
  try { await client.send('Page.bringToFront'); } catch { /* best effort */ }
}

async function visibilityState(client) {
  try { return await evaluate(client, 'document.visibilityState'); } catch { return 'unknown'; }
}

// Long headed runs must never measure throttled/occluded pages: verify the
// page is visible and try to restore foreground focus before frame capture.
async function ensurePageVisible(session, context, { throwOnHidden = false } = {}) {
  const client = session.client;
  let state = await visibilityState(client);
  if (state === 'visible') return state;
  await bringToFront(client);
  for (let i = 0; i < 12 && state !== 'visible'; i += 1) {
    await delay(150);
    state = await visibilityState(client);
  }
  if (state !== 'visible' && throwOnHidden) {
    throw new Error(`${context}: page is not visible (document.visibilityState=${state}); unlock/focus the desktop and rerun`);
  }
  return state;
}

async function login(session, opts) {
  await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
  await goto(session, '/login', 250);
  const ok = await evaluate(session.client, `(() => {
    const email = document.querySelector('#email');
    const password = document.querySelector('#password');
    const form = email && email.closest('form');
    if (!email || !password || !form) return false;
    email.value = ${JSON.stringify(opts.login)};
    password.value = ${JSON.stringify(opts.password)};
    email.dispatchEvent(new Event('input', { bubbles: true }));
    password.dispatchEvent(new Event('input', { bubbles: true }));
    return true;
  })()`);
  if (!ok) throw new Error('login form not found');
  await waitForLoad(session.client, () => evaluate(session.client, `(() => {
    const form = document.querySelector('#email')?.closest('form');
    if (!form) return false;
    form.requestSubmit();
    return true;
  })()`));
  await delay(250);
  const after = await evaluate(session.client, '({ path: location.pathname, hasAudit: !!window.__kabinAudit })');
  if (after.path === '/login') throw new Error('login failed: still on /login');
  await evaluate(session.client, `(() => {
    try {
      localStorage.removeItem('kabin-sidebar-collapsed');
      localStorage.removeItem('kabin-theme');
      sessionStorage.clear();
    } catch (e) {}
    document.documentElement.classList.remove('sidebar-collapsed');
    delete document.documentElement.dataset.theme;
  })()`);
  return after.path;
}

async function screenshotPng(session, clip = null) {
  const params = { format: 'png', fromSurface: true, optimizeForSpeed: true };
  if (clip) {
    params.clip = { x: clip.x, y: clip.y, width: clip.width, height: clip.height, scale: 1 };
    params.captureBeyondViewport = true;
  }
  const shot = await session.client.send('Page.captureScreenshot', params, 20000);
  return Buffer.from(shot.data, 'base64');
}

// Screencast PNG encoding is too slow for 60 fps cadence; JPEG frames at half
// the CSS viewport keep the compositor feed at ~16 ms intervals, and pixel
// statistics are computed by Chrome itself via canvas in the contact-sheet page.
const SCREENCAST = { width: 720, height: 450, quality: 92 };

function startScreencast(session, viewport = VIEWPORT) {
  const frames = [];
  let active = true;
  const height = Math.round((SCREENCAST.width * viewport.height) / viewport.width);
  const handler = (params) => {
    if (!active) return;
    frames.push({ data: params.data, metadata: params.metadata ?? {}, receivedAt: Date.now() });
    session.client.send('Page.screencastFrameAck', { sessionId: params.sessionId }).catch(() => {});
  };
  session.client.on('Page.screencastFrame', handler);
  const started = session.client.send('Page.startScreencast', {
    format: 'jpeg', quality: SCREENCAST.quality, maxWidth: SCREENCAST.width, maxHeight: height, everyNthFrame: 1,
  });
  return {
    frames,
    width: SCREENCAST.width,
    height,
    async stop() {
      active = false;
      session.client.off('Page.screencastFrame', handler);
      await started.catch(() => {});
      await session.client.send('Page.stopScreencast').catch(() => {});
    },
  };
}

// Full-viewport JPEG screencast used by the glow phase for 100 ms-class
// sampling (Page.captureScreenshot PNG readback is far too slow in headed
// Chrome under continuous compositor animation).
function startScreencastFull(session, width = VIEWPORT.width, height = VIEWPORT.height, quality = 95, format = 'jpeg') {
  const frames = [];
  let active = true;
  const handler = (params) => {
    if (!active) return;
    frames.push({ data: params.data, metadata: params.metadata ?? {}, receivedAt: Date.now() });
    session.client.send('Page.screencastFrameAck', { sessionId: params.sessionId }).catch(() => {});
  };
  session.client.on('Page.screencastFrame', handler);
  const params = { format, maxWidth: width, maxHeight: height, everyNthFrame: 1 };
  if (format === 'jpeg') params.quality = quality;
  const started = session.client.send('Page.startScreencast', params);
  return {
    frames,
    async stop() {
      active = false;
      session.client.off('Page.screencastFrame', handler);
      await started.catch(() => {});
      await session.client.send('Page.stopScreencast').catch(() => {});
    },
  };
}

async function clickNavLink(session, targetTitle) {
  return evaluate(session.client, `(() => {
    const links = Array.from(document.querySelectorAll('.sidebar a.nav-link'));
    const link = links.find((a) => (a.getAttribute('title') || '').trim() === ${JSON.stringify(targetTitle)})
      || links.find((a) => (a.querySelector('.nav-link__label')?.textContent || '').trim() === ${JSON.stringify(targetTitle)});
    if (!link) return { ok: false, count: links.length };
    const label = link.querySelector('.nav-link__label');
    const rect = label ? label.getBoundingClientRect() : link.getBoundingClientRect();
    const clickedAt = Date.now();
    link.click();
    return { ok: true, href: link.getAttribute('href'), clickedAt, rect: { x: rect.left, y: rect.top, w: rect.width, h: rect.height } };
  })()`);
}

async function getNavLabelInfo(session, targetTitle) {
  return evaluate(session.client, `(() => {
    const links = Array.from(document.querySelectorAll('.sidebar a.nav-link'));
    const link = links.find((a) => (a.getAttribute('title') || '').trim() === ${JSON.stringify(targetTitle)})
      || links.find((a) => (a.querySelector('.nav-link__label')?.textContent || '').trim() === ${JSON.stringify(targetTitle)});
    if (!link) return { ok: false, count: links.length };
    const label = link.querySelector('.nav-link__label');
    const rect = label ? label.getBoundingClientRect() : link.getBoundingClientRect();
    return {
      ok: rect.width > 4 && rect.height > 4,
      text: (label?.textContent || '').trim(),
      href: link.getAttribute('href'),
      rect: { x: rect.left, y: rect.top, w: rect.width, h: rect.height },
      collapsed: document.documentElement.classList.contains('sidebar-collapsed'),
    };
  })()`);
}

/* --------------------------------------------------------------------------
 * Phase: snapshot (A6)
 * -------------------------------------------------------------------------- */
async function phaseSnapshot(session, opts, outDir, cssAudit, assertions) {
  await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
  await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
  const pages = {};
  const actualPaths = {};
  for (const pathName of SNAPSHOT_PAGES) {
    await goto(session, pathName, 350);
    const snap = await evaluate(session.client, `(() => {
      const selectors = ${JSON.stringify(SNAPSHOT_SELECTORS)};
      const props = ${JSON.stringify(SNAPSHOT_PROPS)};
      const out = {};
      for (const sel of selectors) {
        const split = sel.indexOf('::');
        const base = split === -1 ? sel : sel.slice(0, split);
        const pseudo = split === -1 ? null : sel.slice(split);
        let el = null;
        try { el = document.querySelector(base); } catch (err) { el = null; }
        if (!el) { out[sel] = null; continue; }
        const cs = getComputedStyle(el, pseudo);
        const rec = {};
        for (const prop of props) rec[prop] = cs[prop];
        out[sel] = rec;
      }
      return { path: location.pathname, title: document.title, selectors: out };
    })()`);
    pages[pathName] = snap.selectors;
    actualPaths[pathName] = { actualPath: snap.path, title: snap.title };
  }
  const snapshot = {
    createdBy: 'scripts/qa/verify-motion-frames.mjs',
    createdAt: new Date().toISOString(),
    base: session.base,
    viewport: VIEWPORT,
    pages,
    cssAudit,
  };
  const snapshotPath = path.join(outDir, 'css-snapshot.json');
  writeFileSync(snapshotPath, `${JSON.stringify(snapshot, null, 2)}\n`);
  let compare = null;
  if (opts.compare) {
    if (!existsSync(opts.compare)) throw new Error(`--compare snapshot not found: ${opts.compare}`);
    const before = JSON.parse(readFileSync(opts.compare, 'utf8'));
    const diffs = compareSnapshots(before, snapshot);
    compare = { comparedTo: path.relative(ROOT, opts.compare), differenceCount: diffs.length, differences: diffs.slice(0, 80) };
    assertions.push({
      id: 'A6.computed-snapshot', pass: diffs.length === 0,
      detail: `${diffs.length} computed transition/animation difference(s) vs ${compare.comparedTo}`,
    });
  }
  assertions.push({
    id: 'A6.pages', pass: Object.keys(actualPaths).length >= 5,
    detail: `snapshot captured across ${Object.keys(actualPaths).length} pages: ${Object.entries(actualPaths).map(([k, v]) => `${k}${v.actualPath === k ? '' : `->${v.actualPath}`}`).join(', ')}`,
  });
  assertions.push({
    id: 'A6.duplicate-keyframes', pass: cssAudit.duplicateKeyframes.length === 0,
    detail: cssAudit.duplicateKeyframes.length
      ? `duplicate @keyframes: ${cssAudit.duplicateKeyframes.map((d) => `${d.name} x${d.count}`).join(', ')}`
      : 'no duplicate @keyframes',
  });
  assertions.push({
    id: 'A7.reduced-motion-kill-switch', pass: cssAudit.reducedMotionKillSwitchPresent === true,
    detail: cssAudit.reducedMotionKillSwitchPresent ? 'global prefers-reduced-motion kill-switch present' : 'kill-switch not detected in app.css',
  });
  return { snapshotPath: path.relative(ROOT, snapshotPath), pages: actualPaths, compare };
}

/* --------------------------------------------------------------------------
 * Phase: nav (A1 label frames + A4 settle time)
 * -------------------------------------------------------------------------- */
function startStaticServer(rootDir) {
  const mime = {
    '.html': 'text/html; charset=utf-8',
    '.js': 'application/javascript; charset=utf-8',
    '.json': 'application/json; charset=utf-8',
    '.jpg': 'image/jpeg',
    '.png': 'image/png',
  };
  const root = path.resolve(rootDir);
  const server = http.createServer((req, res) => {
    try {
      const pathname = decodeURIComponent(new URL(req.url, 'http://127.0.0.1').pathname);
      const filePath = path.resolve(root, `.${pathname}`);
      if (!filePath.startsWith(root + path.sep)) {
        res.writeHead(403);
        res.end('forbidden');
        return;
      }
      if (!existsSync(filePath)) {
        res.writeHead(404);
        res.end('not found');
        return;
      }
      res.writeHead(200, {
        'content-type': mime[path.extname(filePath).toLowerCase()] || 'application/octet-stream',
        'cache-control': 'no-store',
      });
      res.end(readFileSync(filePath));
    } catch (error) {
      res.writeHead(500);
      res.end(String(error));
    }
  });
  return new Promise((resolve, reject) => {
    server.once('error', reject);
    server.listen(0, '127.0.0.1', () => {
      const { port } = server.address();
      resolve({
        url: `http://127.0.0.1:${port}`,
        close: () => new Promise((done) => {
          if (typeof server.closeAllConnections === 'function') server.closeAllConnections();
          server.close(() => done());
        }),
      });
    });
  });
}

const NAV_PAGE_CSS = `
  html, body { margin: 0; padding: 0; background: #0f1216; color: #e5e7eb; width: 1440px; }
  body { font-family: 'Vazirmatn', 'Segoe UI', Tahoma, sans-serif; }
  #page { padding: 18px 22px; width: 1396px; box-sizing: border-box; }
  h1 { font-size: 18px; margin: 0 0 6px; font-weight: 600; line-height: 1.7; }
  .note { font-size: 12px; color: #9ca3af; margin: 0 0 12px; }
  #sheet { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }
  figure { margin: 0; background: #171c22; border: 1px solid #2a323c; border-radius: 8px; padding: 8px; width: fit-content; }
  figure canvas { display: block; border-radius: 4px; }
  figure.ok { border-color: #16a34a; }
  figure.bad { border-color: #dc2626; }
  figcaption { font-size: 11px; direction: ltr; text-align: left; padding-top: 6px; color: #cbd5e1; white-space: nowrap; }
  figure.ok figcaption { color: #4ade80; }
  figure.bad figcaption { color: #f87171; }
`;

const NAV_ANALYZER_JS = `
(async function () {
  try {
    var cfg = window.__NAV_CONFIG;
    var canvas = document.createElement('canvas');
    var ctx = canvas.getContext('2d', { willReadFrequently: true });
    function loadImage(src) {
      return new Promise(function (resolve, reject) {
        var img = new Image();
        img.onload = function () { resolve(img); };
        img.onerror = function () { reject(new Error('image load failed: ' + src)); };
        img.src = src;
      });
    }
    function round(n, d) { var f = Math.pow(10, d === undefined ? 3 : d); return Math.round(n * f) / f; }
    function lum(r, g, b) { return 0.2126 * r + 0.7152 * g + 0.0722 * b; }
    var first = await loadImage(cfg.frames[0].file);
    canvas.width = first.naturalWidth;
    canvas.height = first.naturalHeight;
    var sx = canvas.width / cfg.viewport.width;
    var sy = canvas.height / cfg.viewport.height;
    var lx0 = Math.max(0, Math.floor(cfg.labelRect.x * sx));
    var ly0 = Math.max(0, Math.floor(cfg.labelRect.y * sy));
    var lx1 = Math.min(canvas.width, Math.ceil((cfg.labelRect.x + cfg.labelRect.w) * sx));
    var ly1 = Math.min(canvas.height, Math.ceil((cfg.labelRect.y + cfg.labelRect.h) * sy));
    var metrics = [];
    var prev = null;
    for (var i = 0; i < cfg.frames.length; i += 1) {
      var f = cfg.frames[i];
      var img = i === 0 ? first : await loadImage(f.file);
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
      var data = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
      var min = 255, max = 0, sum = 0, count = 0;
      for (var y = ly0; y < ly1; y += 1) {
        for (var x = lx0; x < lx1; x += 1) {
          var p = (y * canvas.width + x) * 4;
          var l = lum(data[p], data[p + 1], data[p + 2]);
          if (l < min) min = l;
          if (l > max) max = l;
          sum += l; count += 1;
        }
      }
      var diffMean = null, diffMax = null;
      if (prev) {
        var dsum = 0, dmax = 0, total = canvas.width * canvas.height;
        for (var q = 0; q < data.length; q += 4) {
          var dr = Math.abs(data[q] - prev[q]);
          var dg = Math.abs(data[q + 1] - prev[q + 1]);
          var db = Math.abs(data[q + 2] - prev[q + 2]);
          var m = Math.max(dr, dg, db);
          if (m > dmax) dmax = m;
          dsum += dr + dg + db;
        }
        diffMean = round(dsum / (total * 3), 3);
        diffMax = dmax;
      }
      var tsMs = f.ts !== null && f.ts !== undefined ? Math.round(f.ts * 1000) : null;
      metrics.push({
        absIndex: f.absIndex,
        ts: f.ts,
        epochMs: tsMs,
        receivedAt: f.receivedAt,
        postClickMs: tsMs !== null && cfg.clickedAt ? tsMs - cfg.clickedAt : null,
        labelRange: count ? { range: round(max - min, 2), min: round(min, 2), max: round(max, 2), mean: round(sum / count, 2), pixels: count } : { range: 0, min: 0, max: 0, mean: 0, pixels: 0 },
        diffMean: diffMean,
        diffMax: diffMax
      });
      prev = data;
    }
    var firstTs = null;
    for (var k = 0; k < metrics.length; k += 1) { if (metrics[k].ts !== null) { firstTs = metrics[k].ts; break; } }
    var baseReceived = metrics.length ? metrics[0].receivedAt : 0;
    for (var k2 = 0; k2 < metrics.length; k2 += 1) {
      var mm = metrics[k2];
      mm.tMs = firstTs !== null && mm.ts !== null ? Math.round((mm.ts - firstTs) * 1000) : mm.receivedAt - baseReceived;
    }
    var post = cfg.clickedAt
      ? metrics.filter(function (m) { return m.epochMs !== null && m.epochMs >= cfg.clickedAt; })
      : metrics.filter(function (m) { return m.absIndex >= cfg.markerIndex; });
    if (!post.length) throw new Error('no screencast frames after click (marker=' + cfg.markerIndex + ', total=' + cfg.frames.length + ')');
    var active = post.filter(function (m) { return m.diffMean !== null && m.diffMean > 1.0; });
    var firstActive = active.length ? active[0] : null;
    var lastActive = active.length ? active[active.length - 1] : null;
    var settleMs = active.length >= 2 ? Math.max(0, lastActive.tMs - firstActive.tMs) : (active.length === 1 ? 0 : null);
    var tEnd = post[post.length - 1].tMs;
    var windowEnd = Math.min(tEnd, (lastActive ? lastActive.tMs : Math.min(tEnd, post[0].tMs + 1200)) + 200);
    var windowPost = post.filter(function (m) { return m.tMs <= windowEnd; });
    var selected = [];
    var used = {};
    for (var target = windowPost[0].tMs; target <= windowEnd + 20; target += 40) {
      var best = null, bestDist = Infinity;
      for (var j = 0; j < windowPost.length; j += 1) {
        if (used[windowPost[j].absIndex]) continue;
        var dist = Math.abs(windowPost[j].tMs - target);
        if (dist < bestDist) { best = windowPost[j]; bestDist = dist; }
      }
      if (best && bestDist <= 30) { used[best.absIndex] = true; selected.push(best); }
    }
    if (!selected.length) selected = windowPost.slice();
    var statuses = selected.map(function (m) { return m.labelRange.range >= 40; });
    var longest = 0, longestStart = -1, run = 0, runStart = -1;
    for (var s = 0; s < statuses.length; s += 1) {
      if (!statuses[s]) {
        if (run === 0) runStart = s;
        run += 1;
        if (run > longest) { longest = run; longestStart = runStart; }
      } else { run = 0; }
    }
    var unreadableWindow = longest > 0
      ? { startIndex: longestStart, endIndex: longestStart + longest - 1, durationMs: Math.max(0, selected[longestStart + longest - 1].tMs - selected[longestStart].tMs), ranges: selected.slice(longestStart, longestStart + longest).map(function (m) { return round(m.labelRange.range, 1); }) }
      : { startIndex: -1, endIndex: -1, durationMs: 0, ranges: [] };
    var rawLongest = 0, rawLongestStart = -1, r = 0;
    windowPost.forEach(function (m, idx) {
      if (m.labelRange.range < 40) {
        if (r === 0) rawLongestStart = idx;
        r += 1;
        if (r > rawLongest) rawLongest = r;
      } else { r = 0; }
    });
    var rawLongestMs = rawLongest > 0 && rawLongestStart >= 0
      ? Math.max(0, windowPost[rawLongestStart + rawLongest - 1].tMs - windowPost[rawLongestStart].tMs) : 0;
    var summary = {
      rawFramesAfterClick: post.length,
      framesInWindow: windowPost.length,
      sampledFrames: selected.length,
      sampleRate: '25fps (40ms grid)',
      windowEndTMs: windowEnd,
      longestUnreadableRunFrames: longest,
      longestUnreadableRunMs: unreadableWindow.durationMs,
      unreadableWindow: unreadableWindow,
      rawLongestUnreadableFrames: rawLongest,
      rawLongestUnreadableMs: rawLongestMs,
      unreadableSampledFrames: statuses.filter(function (ok) { return !ok; }).length,
      settleMs: settleMs,
      clickToFirstChangeMs: firstActive && firstActive.postClickMs !== null ? firstActive.postClickMs : null,
      clickToSettledMs: lastActive && lastActive.postClickMs !== null ? lastActive.postClickMs : null,
      activeFrameCount: active.length,
      activeFrames: active.slice(0, 30).map(function (m) { return { absIndex: m.absIndex, tMs: m.tMs, postClickMs: m.postClickMs, diffMean: m.diffMean, labelRange: m.labelRange.range }; }),
      firstActiveTMs: firstActive ? firstActive.tMs : null,
      lastActiveTMs: lastActive ? lastActive.tMs : null,
      firstFrameTMs: post[0].tMs,
      lastFrameTMs: tEnd,
      frameSize: { width: canvas.width, height: canvas.height }
    };
    var sheet = document.getElementById('sheet');
    var cropCss = { x: cfg.labelRect.x - 8, y: cfg.labelRect.y - 6, w: cfg.labelRect.w + 16, h: cfg.labelRect.h + 12 };
    var cx0 = Math.max(0, Math.floor(cropCss.x * sx));
    var cy0 = Math.max(0, Math.floor(cropCss.y * sy));
    var cx1 = Math.min(canvas.width, Math.ceil((cropCss.x + cropCss.w) * sx));
    var cy1 = Math.min(canvas.height, Math.ceil((cropCss.y + cropCss.h) * sy));
    var cw = Math.max(1, cx1 - cx0), ch = Math.max(1, cy1 - cy0);
    var zoom = 3;
    var byIndex = {};
    cfg.frames.forEach(function (ff) { byIndex[ff.absIndex] = ff; });
    for (var z = 0; z < selected.length; z += 1) {
      var selFrame = byIndex[selected[z].absIndex];
      var cell = document.createElement('figure');
      cell.className = statuses[z] ? 'ok' : 'bad';
      var c = document.createElement('canvas');
      c.width = cw * zoom; c.height = ch * zoom;
      var cctx = c.getContext('2d');
      var selImg = await loadImage(selFrame.file);
      cctx.drawImage(selImg, cx0, cy0, cw, ch, 0, 0, c.width, c.height);
      var cap = document.createElement('figcaption');
      cap.textContent = '#' + z + ' · t=' + selected[z].tMs + 'ms · range=' + round(selected[z].labelRange.range, 1) + ' · ' + (statuses[z] ? 'readable' : 'unreadable');
      cell.appendChild(c);
      cell.appendChild(cap);
      sheet.appendChild(cell);
    }
    document.getElementById('headline').textContent =
      'Nav glide ' + cfg.pair.from + ' → ' + cfg.pair.to + ' · «' + cfg.labelText + '» · active span ' + settleMs +
      ' ms · click→first change ' + summary.clickToFirstChangeMs + ' ms · click→settled ' + summary.clickToSettledMs +
      ' ms · longest unreadable run ' + longest + ' frame(s) / ' + unreadableWindow.durationMs +
      ' ms at 25 fps · raw longest ' + rawLongest + ' frame(s) / ' + rawLongestMs + ' ms in ' + windowPost.length + ' raw frames · click at epoch ' + cfg.clickedAt;
    window.__navResult = { metrics: metrics, selected: selected, statuses: statuses, summary: summary };
  } catch (error) {
    window.__navError = error && error.message ? error.message : String(error);
  }
})();
`;

async function phaseNav(session, opts, outDir, assertions) {
  const results = [];
  await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
  await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
  const server = await startStaticServer(outDir);
  try {
    for (const pair of NAV_PAIRS) {
      await goto(session, pair.from, 1500);
      await evaluate(session.client, `(() => {
        document.documentElement.classList.remove('sidebar-collapsed');
        try { localStorage.removeItem('kabin-sidebar-collapsed'); } catch (e) {}
      })()`);
      await delay(100);
      const labelInfo = await getNavLabelInfo(session, pair.targetTitle);
      if (!labelInfo?.ok) throw new Error(`nav label not found for ${pair.targetTitle} on ${pair.from}`);
      const labelRect = labelInfo.rect;
      await bringToFront(session.client);
      const visibility = await ensurePageVisible(session, `nav ${pair.from}→${pair.to}`, { throwOnHidden: true });
      const cast = startScreencast(session, VIEWPORT);
      // Wait for at least one idle frame so the click has a previous frame.
      for (let i = 0; i < 60 && cast.frames.length === 0; i += 1) await delay(25);
      await delay(140);
      const markerIndex = cast.frames.length;
      const loaded = session.client.once('Page.loadEventFired', 25000);
      const clicked = await clickNavLink(session, pair.targetTitle);
      if (!clicked?.ok) { await cast.stop(); throw new Error(`could not click nav link ${pair.targetTitle}`); }
      await loaded;
      await delay(1100);
      await cast.stop();
      const final = await evaluate(session.client, `(() => ({
        path: location.pathname,
        audit: window.__kabinAudit || null,
        vtActive: document.documentElement.classList.contains('vt-active'),
        visibility: document.visibilityState,
      }))()`);
      const frames = cast.frames;
      if (!frames.length) throw new Error(`screencast produced no frames for ${pair.from} -> ${pair.to}`);
      const startIdx = Math.max(0, markerIndex - 1);
      const dirName = `${pair.from.replace(/^\//, '').replace(/\//g, '-')}__to__${pair.to.replace(/^\//, '').replace(/\//g, '-')}`;
      const pairDir = path.join(outDir, 'nav', dirName);
      mkdirSync(path.join(pairDir, 'frames'), { recursive: true });
      const configFrames = [];
      for (let idx = startIdx; idx < frames.length; idx += 1) {
        const f = frames[idx];
        const name = `frames/all-${String(idx).padStart(3, '0')}.jpg`;
        writeFileSync(path.join(pairDir, name), Buffer.from(f.data, 'base64'));
        const ts = Number(f.metadata.timestamp);
        configFrames.push({ absIndex: idx, file: name, ts: Number.isFinite(ts) ? ts : null, receivedAt: f.receivedAt });
      }
      if (!configFrames.length) throw new Error('no frames saved for nav analysis');
      const config = {
        pair: { from: pair.from, to: pair.to },
        labelText: labelInfo.text,
        labelRect,
        viewport: VIEWPORT,
        markerIndex,
        clickedAt: clicked.clickedAt,
        frames: configFrames,
      };
      const page = `<!DOCTYPE html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><title>Nav frames ${pair.from} → ${pair.to}</title>
<style>${NAV_PAGE_CSS}</style></head>
<body><div id="page">
<h1 id="headline">Analyzing…</h1>
<p class="note">${pair.from} → ${pair.to} · «${labelInfo.text}» · frames ${configFrames.length} · marker ${markerIndex}</p>
<div id="sheet"></div>
</div>
<script>window.__NAV_CONFIG = ${JSON.stringify(config)};</script>
<script>${NAV_ANALYZER_JS}</script>
</body></html>`;
      writeFileSync(path.join(pairDir, 'contact-sheet.html'), page);
      await waitForLoad(session.client, () => session.client.send('Page.navigate', { url: `${server.url}/nav/${dirName}/contact-sheet.html` }));
      const analysis = await evaluate(session.client, `new Promise((resolve, reject) => {
        const started = Date.now();
        (function poll() {
          if (window.__navResult) { resolve(window.__navResult); return; }
          if (window.__navError) { reject(new Error(window.__navError)); return; }
          if (Date.now() - started > 60000) { reject(new Error('nav analyzer timeout')); return; }
          setTimeout(poll, 60);
        })();
      })`, 70000);
      await delay(180);
      const sheetHeight = await evaluate(session.client, `(() => Math.min(8000, Math.max(1, Math.ceil(document.getElementById('page').getBoundingClientRect().height + 16))))()`);
      await setViewport(session.client, VIEWPORT.width, sheetHeight);
      await delay(150);
      const sheetPng = await screenshotPng(session);
      writeFileSync(path.join(pairDir, 'contact-sheet.png'), sheetPng);
      await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
      const summary = analysis.summary;
      writeFileSync(path.join(pairDir, 'metrics.json'), `${JSON.stringify({
        pair, label: { text: labelInfo.text, rect: labelRect }, markerIndex,
        clickedAt: clicked.clickedAt, visibility, finalVisibility: final.visibility,
        screencast: { width: cast.width, height: cast.height, format: 'jpeg', quality: SCREENCAST.quality },
        finalPath: final.path, vtActive: final.vtActive, summary, frames: analysis.metrics,
      }, null, 2)}\n`);
      results.push({
        from: pair.from, to: pair.to, label: labelInfo.text, labelRect,
        visibility, finalVisibility: final.visibility,
        framesSaved: configFrames.length, framesSampled: summary.sampledFrames,
        contactSheet: path.relative(ROOT, path.join(pairDir, 'contact-sheet.png')),
        gallery: path.relative(ROOT, path.join(pairDir, 'contact-sheet.html')),
        ...summary,
        finalPath: final.path,
      });
      assertions.push({
        id: `A1.nav ${pair.from}→${pair.to}`,
        pass: summary.longestUnreadableRunFrames <= 2,
        detail: `longest unreadable label run ${summary.longestUnreadableRunFrames} frame(s) / ${summary.longestUnreadableRunMs} ms at 25 fps (raw ${summary.rawLongestUnreadableFrames} frames / ${summary.rawLongestUnreadableMs} ms); ${summary.unreadableSampledFrames}/${summary.sampledFrames} sampled frames unreadable; ${summary.rawFramesAfterClick} raw frames after click; visibility=${visibility}/${final.visibility}`,
      });
      assertions.push({
        id: `A4.settle ${pair.from}→${pair.to}`,
        pass: summary.settleMs !== null && summary.settleMs <= 450,
        detail: `active span ${summary.settleMs} ms (first→last frame with mean change >1.0; ${summary.activeFrameCount} active frames, first=${summary.firstActiveTMs} ms last=${summary.lastActiveTMs} ms); click→first change=${summary.clickToFirstChangeMs} ms; click→settled(last active frame)=${summary.clickToSettledMs} ms; visibility=${visibility}/${final.visibility}`,
      });
    }
  } finally {
    await server.close();
  }
  return results;
}

/* --------------------------------------------------------------------------
 * Phase: ghost (A4 double opacity animations right after pagereveal)
 * -------------------------------------------------------------------------- */
async function phaseGhost(session, opts, outDir, assertions) {
  const results = [];
  await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
  await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
  for (const pair of NAV_PAIRS) {
    await goto(session, pair.from, 1200);
    await bringToFront(session.client);
    const startVisibility = await ensurePageVisible(session, `ghost ${pair.from}→${pair.to}`, { throwOnHidden: true });
    const labelInfo = await getNavLabelInfo(session, pair.targetTitle);
    if (!labelInfo?.ok) throw new Error(`ghost phase: nav label not found for ${pair.targetTitle} on ${pair.from}`);
    const loaded = session.client.once('Page.loadEventFired', 25000);
    const clicked = await clickNavLink(session, pair.targetTitle);
    if (!clicked?.ok) throw new Error(`ghost phase: click failed for ${pair.targetTitle}`);
    await loaded;
    await delay(420);
    const final = await evaluate(session.client, `(() => ({
      path: location.pathname,
      vtActive: document.documentElement.classList.contains('vt-active'),
      audit: window.__kabinAudit || null,
      auditType: typeof window.__kabinAudit,
      supportsVT: typeof document.startViewTransition,
      navType: performance.getEntriesByType('navigation')[0]?.type || null,
      htmlClass: document.documentElement.className,
      visibility: document.visibilityState,
    }))()`);
    const events = final.audit?.events ?? [];
    const ev = events.at(-1) ?? null;
    const overMap = new Map();
    const samples = ev?.samples ?? [];
    let maxTotalOpacity = 0;
    let maxRunning = 0;
    const syncSamples = [];
    for (const sample of samples) {
      if (!sample || sample.error) continue;
      maxRunning = Math.max(maxRunning, sample.running ?? 0);
      if (sample.tag !== 'pagereveal') {
        maxTotalOpacity = Math.max(maxTotalOpacity, sample.totalOpacity ?? 0);
        for (const over of sample.over ?? []) {
          const key = over.element;
          const existing = overMap.get(key);
          if (!existing || over.count > existing.count) overMap.set(key, { ...over, sample: sample.tag });
          else if (sample.tag < existing.sample) existing.sample = sample.tag;
        }
      } else {
        syncSamples.push({ running: sample.running, totalOpacity: sample.totalOpacity, over: sample.over });
      }
    }
    const over = [...overMap.values()];
    const result = {
      from: pair.from, to: pair.to, finalPath: final.path,
      auditType: final.auditType, auditKeys: final.audit ? Object.keys(final.audit) : null,
      supportsVT: final.supportsVT, navType: final.navType, htmlClass: final.htmlClass,
      visibility: startVisibility, finalVisibility: final.visibility,
      pagerevealFired: events.length > 0,
      hasViewTransition: ev?.hasViewTransition === true,
      vtActive: final.vtActive,
      samples: samples.map((s) => ({
        tag: s.tag, at: s.at, running: s.running, totalOpacity: s.totalOpacity,
        overCount: (s.over ?? []).length,
      })),
      maxRunningAnimations: maxRunning,
      maxOpacityAnimationsAtOnce: maxTotalOpacity,
      doubleOpacityElements: over,
      syncSampleAtPagereveal: syncSamples[0] ?? null,
    };
    results.push(result);
    assertions.push({
      id: `A4.vt-active ${pair.from}→${pair.to}`,
      pass: result.pagerevealFired && result.hasViewTransition && result.vtActive,
      detail: `pagereveal fired=${result.pagerevealFired}, viewTransition=${result.hasViewTransition}, html.vt-active=${result.vtActive}`,
    });
    assertions.push({
      id: `A4.ghosting ${pair.from}→${pair.to}`,
      pass: over.length === 0,
      detail: over.length === 0
        ? `no element had >1 concurrent opacity animation after pagereveal (max total opacity animations=${maxTotalOpacity}, max running=${maxRunning})`
        : `${over.length} element(s) with >1 concurrent opacity animation: ${over.map((o) => `${o.element} x${o.count} [${o.animations.join(', ')}]`).join('; ')}`,
    });
  }
  return results;
}

/* --------------------------------------------------------------------------
 * Phase: compositor (A7 perpetual paths animate transform/opacity only)
 * -------------------------------------------------------------------------- */
async function phaseCompositor(session, opts, outDir, assertions) {
  await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
  await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
  await goto(session, '/dashboard', 1400);
  const res = await evaluate(session.client, `(() => {
    function describe(el) {
      if (!el || !el.tagName) return 'unknown';
      const id = el.id ? '#' + el.id : '';
      const cls = typeof el.className === 'string' && el.className.trim()
        ? '.' + el.className.trim().split(/\\s+/).slice(0, 3).join('.') : '';
      return el.tagName.toLowerCase() + id + cls;
    }
    const allowed = ['transform', 'opacity', 'translate', 'scale', 'offset'];
    const meta = ['offset', 'computedOffset', 'easing', 'composite'];
    const rootSel = ${JSON.stringify(MOTION_ROOTS)};
    const checked = [];
    const violations = [];
    for (const a of document.getAnimations()) {
      if (a.playState !== 'running') continue;
      const eff = a.effect;
      if (!eff || !eff.target) continue;
      const pseudo = eff.pseudoElement || '';
      if (pseudo.indexOf('::view-transition') === 0) continue;
      const target = eff.target;
      const root = target.closest ? target.closest(rootSel) : null;
      if (!root) continue;
      let frames = [];
      try { frames = eff.getKeyframes ? eff.getKeyframes() : []; } catch (err) {}
      const props = new Set();
      for (const frame of frames) {
        for (const key of Object.keys(frame)) {
          if (meta.indexOf(key) !== -1) continue;
          props.add(key);
        }
      }
      const list = [...props];
      const ok = list.every((p) => allowed.indexOf(p) !== -1);
      const rec = {
        target: describe(target), pseudo: pseudo || null,
        animation: String(a.animationName || a.transitionProperty || a.constructor.name || ''),
        props: list, allowed: ok,
      };
      checked.push(rec);
      if (!ok) violations.push(rec);
    }
    const elements = [
      ...document.querySelectorAll('.ambient, .glow-field, .page-header, .dashboard-grid, .glow-field__blob, .ambient__orb'),
    ];
    const willChange = [];
    for (const el of elements) {
      const value = getComputedStyle(el).willChange;
      if (value && value !== 'auto') willChange.push({ element: describe(el), value });
    }
    return {
      checkedCount: checked.length,
      checked,
      violations,
      willChangeNonAuto: willChange,
      glowFields: document.querySelectorAll('.glow-field').length,
      glowInHeader: document.querySelectorAll('.page-header--glow .glow-field').length,
    };
  })()`);
  assertions.push({
    id: 'A7.compositor-only',
    pass: res.checkedCount > 0 && res.violations.length === 0,
    detail: `${res.checkedCount} running animation(s) on motion roots; violations: ${res.violations.length}${res.violations.length ? ' — ' + res.violations.map((v) => `${v.target} ${v.animation}: ${v.props.join(',')}`).join('; ') : ''}`,
  });
  assertions.push({
    id: 'A7.no-new-will-change-runtime',
    pass: res.willChangeNonAuto.length === 0,
    detail: res.willChangeNonAuto.length
      ? `non-auto will-change on motion roots: ${res.willChangeNonAuto.map((w) => `${w.element}=${w.value}`).join(', ')}`
      : 'computed will-change is auto on motion roots and glow/orb elements',
  });
  return res;
}

/* --------------------------------------------------------------------------
 * Phase: transparency (A7 prefers-reduced-transparency hides glow field)
 * -------------------------------------------------------------------------- */
async function phaseTransparency(session, opts, outDir, assertions) {
  await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
  await setMedia(session.client, { motion: 'no-preference', transparency: 'reduce', colorScheme: 'light' });
  await goto(session, '/dashboard', 450);
  const res = await evaluate(session.client, `(() => {
    const glow = document.querySelector('.glow-field');
    const ambient = document.querySelector('.ambient');
    return {
      mediaMatches: matchMedia('(prefers-reduced-transparency: reduce)').matches,
      glowExists: !!glow,
      glowDisplay: glow ? getComputedStyle(glow).display : null,
      ambientDisplay: ambient ? getComputedStyle(ambient).display : null,
      glowVisible: glow ? (glow.getBoundingClientRect().width > 0 && glow.getBoundingClientRect().height > 0) : false,
      blobs: document.querySelectorAll('.glow-field__blob').length,
    };
  })()`);
  assertions.push({
    id: 'A7.reduced-transparency',
    pass: res.mediaMatches && res.glowExists && res.glowDisplay === 'none' && !res.glowVisible,
    detail: `emulated media matches=${res.mediaMatches}, glow-field exists=${res.glowExists}, display=${res.glowDisplay}, blobs=${res.blobs}, ambient display=${res.ambientDisplay}`,
  });
  await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
  return res;
}

/* --------------------------------------------------------------------------
 * Phase: reduced (F4 notice + reduced-motion state)
 * -------------------------------------------------------------------------- */
function layoutSignatureExpr() {
  return `(() => {
    const sels = ['.app-main', '.page-header', '.metric-band', '.dashboard-grid'];
    const rects = {};
    for (const sel of sels) {
      const el = document.querySelector(sel);
      if (!el) continue;
      const r = el.getBoundingClientRect();
      rects[sel] = { x: Math.round(r.left), y: Math.round(r.top), w: Math.round(r.width), h: Math.round(r.height) };
    }
    return { scrollHeight: document.documentElement.scrollHeight, bodyScrollHeight: document.body.scrollHeight, scrollY: window.scrollY, rects };
  })()`;
}

const NOTICE_INFO_EXPR = `(() => {
  const el = document.querySelector('[data-motion-notice]');
  if (!el) return { exists: false };
  const cs = getComputedStyle(el);
  const rect = el.getBoundingClientRect();
  const btn = el.querySelector('button');
  const text = (el.innerText || '').replace(/\\s+/g, ' ').trim();
  const buttonText = (btn?.innerText || btn?.textContent || '').replace(/\\s+/g, ' ').trim();
  const visible = cs.display !== 'none' && cs.visibility !== 'hidden' && Number(cs.opacity) > 0.5 && rect.width > 0 && rect.height > 0;
  let sessionValue = null;
  try { sessionValue = sessionStorage.getItem('kabin-motion-notice-dismissed'); } catch (e) { sessionValue = 'ERROR'; }
  return {
    exists: true, visible, display: cs.display, position: cs.position, opacity: cs.opacity,
    rect: { x: Math.round(rect.left), y: Math.round(rect.top), w: Math.round(rect.width), h: Math.round(rect.height) },
    text, buttonText, hasButton: !!btn, sessionValue,
    ariaLive: el.getAttribute('role') || el.getAttribute('aria-live') || null,
  };
})()`;

async function phaseReduced(session, opts, outDir, assertions) {
  const result = {};
  await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
  // 1. Motion allowed: the notice must not appear.
  await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
  await goto(session, '/dashboard', 250);
  await evaluate(session.client, 'try { sessionStorage.clear(); } catch (e) {}');
  await goto(session, '/dashboard', 450);
  result.normalMotionNotice = await evaluate(session.client, NOTICE_INFO_EXPR);
  assertions.push({
    id: 'A5.notice-hidden-with-motion',
    pass: result.normalMotionNotice.exists === true && result.normalMotionNotice.visible === false,
    detail: result.normalMotionNotice.exists
      ? `notice present but hidden under no-preference (display=${result.normalMotionNotice.display})`
      : 'notice element [data-motion-notice] is missing',
  });
  // 2. Reduced motion, fresh session: notice visible, zero running animations, opaque content.
  await setMedia(session.client, { motion: 'reduce', colorScheme: 'light' });
  await goto(session, '/dashboard', 250);
  await evaluate(session.client, 'try { sessionStorage.clear(); } catch (e) {}');
  await goto(session, '/dashboard', 500);
  const reducedInfo = await evaluate(session.client, `(() => {
    const info = ${NOTICE_INFO_EXPR};
    const running = document.getAnimations().filter((a) => a.playState === 'running');
    const opaqueSels = ${JSON.stringify(OPAQUE_CHECK_SELECTORS)};
    const opacity = { min: 1, failures: [], checked: 0 };
    for (const sel of opaqueSels) {
      for (const el of document.querySelectorAll(sel)) {
        const cs = getComputedStyle(el);
        if (cs.display === 'none' || cs.visibility === 'hidden') continue;
        const r = el.getBoundingClientRect();
        if (r.width === 0 || r.height === 0) continue;
        opacity.checked += 1;
        const value = Number(cs.opacity);
        if (Number.isFinite(value)) opacity.min = Math.min(opacity.min, value);
        if (value < 0.99) opacity.failures.push({ sel, opacity: value });
      }
    }
    return {
      notice: info,
      reduceMatches: matchMedia('(prefers-reduced-motion: reduce)').matches,
      jsMotionClass: document.documentElement.classList.contains('js-motion'),
      runningAnimations: running.length,
      runningNames: running.slice(0, 8).map((a) => ({
        name: String(a.animationName || a.transitionProperty || a.constructor.name || ''),
        target: a.effect?.target?.tagName || null,
      })),
      opacity,
      layout: ${layoutSignatureExpr()},
    };
  })()`);
  result.reduced = reducedInfo;
  const notice = reducedInfo.notice;
  assertions.push({
    id: 'A5.notice-visible-under-reduce',
    pass: reducedInfo.reduceMatches && notice.exists === true && notice.visible === true,
    detail: `reduce media matches=${reducedInfo.reduceMatches}, notice exists=${notice.exists}, visible=${notice.visible}, display=${notice.display}, position=${notice.position}`,
  });
  const expectedNoticeText = REDUCED_NOTICE_TEXT.replace(/\s+/g, ' ').trim();
  assertions.push({
    id: 'A5.notice-exact-text',
    pass: notice.exists === true && notice.text.includes(expectedNoticeText) && notice.buttonText === REDUCED_NOTICE_BUTTON,
    detail: notice.exists
      ? `message match=${notice.text.includes(expectedNoticeText)}, button match=${notice.buttonText === REDUCED_NOTICE_BUTTON} (button="${notice.buttonText}")`
      : 'notice missing',
  });
  assertions.push({
    id: 'A7.reduced-motion-no-running-animations',
    pass: reducedInfo.runningAnimations === 0 && reducedInfo.jsMotionClass === false,
    detail: `running animations=${reducedInfo.runningAnimations}${reducedInfo.runningAnimations ? ' [' + reducedInfo.runningNames.map((r) => r.name).join(', ') + ']' : ''}, js-motion class=${reducedInfo.jsMotionClass}`,
  });
  assertions.push({
    id: 'A7.reduced-motion-content-opaque',
    pass: reducedInfo.opacity.checked > 0 && reducedInfo.opacity.min >= 0.99 && reducedInfo.opacity.failures.length === 0,
    detail: `${reducedInfo.opacity.checked} content containers checked; min opacity=${reducedInfo.opacity.min}${reducedInfo.opacity.failures.length ? '; failures: ' + JSON.stringify(reducedInfo.opacity.failures.slice(0, 5)) : ''}`,
  });
  // 3. Dismiss: hide, remember in sessionStorage, no layout shift.
  let dismissed = null;
  let reloaded = null;
  let noticeOnPrint = null;
  if (notice.exists) {
    dismissed = await evaluate(session.client, `(() => {
      const el = document.querySelector('[data-motion-notice]');
      const btn = el?.querySelector('button');
      if (!btn) return { clicked: false };
      btn.click();
      return { clicked: true };
    })()`);
    await delay(420);
    const afterDismiss = await evaluate(session.client, `(() => ({
      notice: ${NOTICE_INFO_EXPR},
      layout: ${layoutSignatureExpr()},
      sessionValue: (() => { try { return sessionStorage.getItem('kabin-motion-notice-dismissed'); } catch (e) { return 'ERROR'; } })(),
    }))()`);
    const before = JSON.stringify(reducedInfo.layout);
    const after = JSON.stringify(afterDismiss.layout);
    const noLayoutShift = before === after;
    assertions.push({
      id: 'A5.notice-dismissible',
      pass: dismissed.clicked === true && afterDismiss.notice.exists === true && afterDismiss.notice.visible === false,
      detail: `button click=${dismissed.clicked}, visible after dismiss=${afterDismiss.notice.visible}, display=${afterDismiss.notice.display}`,
    });
    assertions.push({
      id: 'A5.notice-session-remembered',
      pass: afterDismiss.sessionValue === '1',
      detail: `sessionStorage['kabin-motion-notice-dismissed']=${JSON.stringify(afterDismiss.sessionValue)}`,
    });
    assertions.push({
      id: 'A5.notice-no-layout-shift',
      pass: noLayoutShift,
      detail: noLayoutShift ? `layout signature unchanged before/after dismissal (${afterDismiss.layout.scrollHeight}px document height)` : `layout changed: before=${before} after=${after}`,
    });
    // Reload in the same tab: dismissal persists for the session.
    await goto(session, '/dashboard', 450);
    reloaded = await evaluate(session.client, NOTICE_INFO_EXPR);
    assertions.push({
      id: 'A5.notice-remembered-on-reload',
      pass: reloaded.exists === true && reloaded.visible === false && reloaded.sessionValue === '1',
      detail: `after reload: visible=${reloaded.visible}, sessionStorage=${JSON.stringify(reloaded.sessionValue)}`,
    });
    // Fresh session: visible again, then check print media hides it.
    await evaluate(session.client, 'try { sessionStorage.clear(); } catch (e) {}');
    await goto(session, '/dashboard', 450);
    const fresh = await evaluate(session.client, NOTICE_INFO_EXPR);
    if (fresh.exists && fresh.visible) {
      await setMedia(session.client, { motion: 'reduce', colorScheme: 'light', media: 'print' });
      await delay(120);
      noticeOnPrint = await evaluate(session.client, `(() => {
        const el = document.querySelector('[data-motion-notice]');
        const cs = el ? getComputedStyle(el) : null;
        return { exists: !!el, display: cs?.display ?? null, media: matchMedia('print').matches };
      })()`);
    } else {
      noticeOnPrint = { exists: fresh.exists, display: 'fresh-not-visible', media: false };
    }
    assertions.push({
      id: 'A5.notice-not-printed',
      pass: noticeOnPrint.media === true && noticeOnPrint.display === 'none',
      detail: `print media matches=${noticeOnPrint.media}, notice display=${noticeOnPrint.display}`,
    });
  }
  await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
  result.dismissed = dismissed;
  result.reloaded = reloaded;
  result.noticeOnPrint = noticeOnPrint;
  return result;
}

/* --------------------------------------------------------------------------
 * Phase: glow (A2 header / dashboard-grid motion + 100 ms step + blob phase)
 * -------------------------------------------------------------------------- */
function findGlowRegions(session) {
  return evaluate(session.client, `(() => {
    const rectOf = (sel) => {
      const el = document.querySelector(sel);
      if (!el) return null;
      const r = el.getBoundingClientRect();
      return { x: r.left, y: r.top, w: r.width, h: r.height };
    };
    const header = rectOf('.page-header');
    let grid = rectOf('.dashboard-grid');
    let gridSelector = '.dashboard-grid';
    if (!grid) { grid = rectOf('.pp-board'); gridSelector = '.pp-board'; }
    const glowBlobs = Array.from(document.querySelectorAll('.page-header .glow-field__blob')).map((el) => {
      const cs = getComputedStyle(el);
      let stops = null;
      try {
        const anim = el.getAnimations()[0];
        if (anim && anim.effect && anim.effect.getKeyframes) stops = anim.effect.getKeyframes().length;
      } catch (e) { stops = null; }
      return {
        cls: el.className,
        duration: cs.animationDuration,
        delay: cs.animationDelay,
        name: cs.animationName,
        timing: cs.animationTimingFunction,
        bg: cs.backgroundImage || cs.backgroundColor,
        stops,
      };
    });
    return {
      header, grid, gridSelector,
      glowFieldInHeader: !!document.querySelector('.page-header--glow .glow-field'),
      blobs: glowBlobs,
      glowFieldCount: document.querySelectorAll('.glow-field').length,
      theme: document.documentElement.dataset.theme || 'light',
    };
  })()`);
}

function parseAlphaList(backgroundImage) {
  const alphas = [];
  for (const m of String(backgroundImage || '').matchAll(/rgba?\(([^)]+)\)/g)) {
    const parts = m[1].split(/[,\s/]+/).map((v) => v.trim()).filter(Boolean);
    alphas.push(parts.length >= 4 ? Number(parts[3]) : 1);
  }
  return alphas;
}

const GLOW_STEP_DIFF_JS = `((ids, regions) => {
  const frames = window.__glowFrames || window.__glowStepFrames || {};
  const firstId = ids[0];
  const first = frames[firstId];
  if (!first) return { error: 'first frame not decoded' };
  const width = first.width;
  const height = first.height;
  const sx = width / ${VIEWPORT.width};
  const sy = height / ${VIEWPORT.height};
  function diff(aId, bId, rect) {
    const A = frames[aId];
    const B = frames[bId];
    if (!A || !B || !rect) return null;
    const x0 = Math.max(0, Math.floor(rect.x * sx));
    const y0 = Math.max(0, Math.floor(rect.y * sy));
    const x1 = Math.min(A.width, Math.ceil((rect.x + rect.w) * sx));
    const y1 = Math.min(A.height, Math.ceil((rect.y + rect.h) * sy));
    if (x1 <= x0 || y1 <= y0) return { mean: 0, max: 0, changed: 0, pixels: 0 };
    let sum = 0, max = 0, changed = 0, count = 0;
    for (let y = y0; y < y1; y += 1) {
      const row = y * A.width;
      for (let x = x0; x < x1; x += 1) {
        const i = (row + x) * 4;
        const dr = Math.abs(A.data[i] - B.data[i]);
        const dg = Math.abs(A.data[i + 1] - B.data[i + 1]);
        const db = Math.abs(A.data[i + 2] - B.data[i + 2]);
        const m = Math.max(dr, dg, db);
        if (m > max) max = m;
        sum += dr + dg + db;
        if (m > 0) changed += 1;
        count += 1;
      }
    }
    return { mean: count ? Math.round(sum / (count * 3) * 1000) / 1000 : 0, max, changed, pixels: count };
  }
  const header = regions.header;
  const grid = regions.grid;
  const all = { x: 0, y: 0, w: ${VIEWPORT.width}, h: ${VIEWPORT.height} };
  const out = [];
  for (let i = 1; i < ids.length; i += 1) {
    const a = ids[i - 1];
    const b = ids[i];
    out.push({
      a, b,
      header: diff(a, b, header),
      grid: diff(a, b, grid),
      all: diff(a, b, all),
    });
  }
  return { width, height, sx, sy, diffs: out };
})`;

// A real cursor moving over the headed QA window fires :hover transitions and
// motion.js pointer physics (tilt/magnetic/spotlight/orb parallax) mid-capture,
// adding large non-glow pixel steps. Quiesce hit-testing and pointer events for
// the glow capture, reset pointer-driven inline transforms, and wait for their
// transitions to finish before measuring.
async function quiescePointerForCapture(session) {
  await evaluate(session.client, `(() => {
    if (!document.getElementById('qa-pointer-quiet')) {
      const style = document.createElement('style');
      style.id = 'qa-pointer-quiet';
      style.textContent = 'html, html * { pointer-events: none !important; }';
      document.head.appendChild(style);
    }
    const swallow = (e) => { try { e.stopImmediatePropagation(); } catch (err) {} };
    if (!window.__qaPointerQuiet) {
      window.__qaPointerQuiet = swallow;
      window.addEventListener('pointermove', swallow, true);
      window.addEventListener('pointerdown', swallow, true);
      window.addEventListener('mouseover', swallow, true);
    }
    try { window.dispatchEvent(new Event('blur')); } catch (err) {}
    return true;
  })()`);
  await delay(2600);
}

// Deterministic 100 ms sampling: pause every infinite animation, keep the
// glow/ambient choreography, and seek its currentTime in exact 100 ms steps.
// This removes headed-compositor frame-rate jitter from the <=3/255 step test;
// screenshots are lossless PNG at the full 1440x900 capture size.
async function sampleGlowStepsBySeek(session, regions, glowDir, steps = 14, stepMs = 100) {
  const control = await evaluate(session.client, `(() => {
    const keep = /^kabin-(glow-[abc]$|header-glow|dashboard-aura|aurora-drift|ambient-[ab])/;
    const keepList = [];
    const paused = [];
    const seek = [];
    document.getAnimations().forEach((a) => {
      try {
        const timing = a.effect && a.effect.getComputedTiming ? a.effect.getComputedTiming() : null;
        const infinite = !!(timing && timing.iterations === Infinity);
        if (!infinite && a.playState !== 'running') return;
        const name = String(a.animationName || '');
        if (infinite && keep.test(name)) {
          const base = Number(a.currentTime) || 0;
          a.pause();
          seek.push({ a, base, name });
          keepList.push(name);
        } else {
          a.pause();
          paused.push(name || a.constructor.name);
        }
      } catch (e) {}
    });
    window.__qaGlowSeek = seek;
    return { kept: [...new Set(keepList)], paused: [...new Set(paused)], count: seek.length };
  })()`);
  const frames = [];
  for (let k = 0; k <= steps; k += 1) {
    await evaluate(session.client, `(async () => {
      (window.__qaGlowSeek || []).forEach((s) => { try { s.a.currentTime = s.base + ${k * stepMs}; } catch (e) {} });
      await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(() => r(true))));
      return true;
    })()`);
    const png = await screenshotPng(session);
    const name = `seek-${String(k).padStart(2, '0')}.png`;
    writeFileSync(path.join(glowDir, name), png);
    frames.push({ k, atMs: k * stepMs, file: name, img: decodePng(png) });
  }
  await evaluate(session.client, `(() => {
    (window.__qaGlowSeek || []).forEach((s) => { try { s.a.currentTime = s.base; s.a.play(); } catch (e) {} });
    window.__qaGlowSeek = null;
    return true;
  })()`).catch(() => {});
  const all = { x: 0, y: 0, w: VIEWPORT.width, h: VIEWPORT.height };
  const diffOf = (a, b, rect) => {
    if (!rect) return null;
    const x0 = Math.max(0, Math.floor(rect.x));
    const y0 = Math.max(0, Math.floor(rect.y));
    const x1 = Math.min(a.width, Math.ceil(rect.x + rect.w));
    const y1 = Math.min(a.height, Math.ceil(rect.y + rect.h));
    if (x1 <= x0 || y1 <= y0) return { mean: 0, max: 0, changed: 0, pixels: 0 };
    let sum = 0, max = 0, changed = 0, count = 0;
    for (let y = y0; y < y1; y += 1) {
      for (let x = x0; x < x1; x += 1) {
        const i = (y * a.width + x) * 4;
        const dr = Math.abs(a.data[i] - b.data[i]);
        const dg = Math.abs(a.data[i + 1] - b.data[i + 1]);
        const db = Math.abs(a.data[i + 2] - b.data[i + 2]);
        const m = Math.max(dr, dg, db);
        if (m > max) max = m;
        sum += dr + dg + db;
        if (m > 0) changed += 1;
        count += 1;
      }
    }
    return {
      mean: count ? round(sum / (count * 3), 3) : 0, max, changed, pixels: count,
    };
  };
  const out = [];
  for (let i = 1; i < frames.length; i += 1) {
    const a = frames[i - 1].img;
    const b = frames[i].img;
    const dHeader = diffOf(a, b, regions.header);
    const dGrid = diffOf(a, b, regions.grid);
    const dAll = diffOf(a, b, all);
    out.push({
      index: i,
      atMs: frames[i].atMs,
      dtMs: stepMs,
      headerMax: dHeader?.max ?? null,
      headerMean: dHeader?.mean ?? null,
      gridMax: dGrid?.max ?? null,
      gridMean: dGrid?.mean ?? null,
      allMax: dAll?.max ?? null,
      allMean: dAll?.mean ?? null,
    });
  }
  return {
    steps: out,
    files: frames.map((f) => f.file),
    control,
    sampleInfo: {
      method: `deterministic WAAPI seek, ${stepMs} ms steps, PNG ${frames[0].img.width}x${frames[0].img.height}`,
      frames: frames.length,
      width: frames[0].img.width,
      height: frames[0].img.height,
    },
  };
}

async function phaseGlow(session, opts, outDir, assertions) {
  const results = [];
  for (const pagePath of ['/dashboard', '/dashboard/progress']) {
    await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
    await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
    await goto(session, pagePath, 2300);
    await bringToFront(session.client);
    const visibility = await ensurePageVisible(session, `glow ${pagePath}`, { throwOnHidden: true });
    await evaluate(session.client, 'window.scrollTo(0, 0)');
    await quiescePointerForCapture(session);
    await delay(120);
    const regions = await findGlowRegions(session);
    if (!regions.header) throw new Error(`glow phase: .page-header missing on ${pagePath}`);
    const glowDir = path.join(outDir, 'glow', pagePath.replace(/^\//, '').replace(/\//g, '-'));
    mkdirSync(glowDir, { recursive: true });

    // Full-resolution lossless screenshots at t0 and t0 + glowMs.
    const t0Start = Date.now();
    const png0 = await screenshotPng(session);
    const t0End = Date.now();
    const t0Wall = (t0Start + t0End) / 2;
    const img0 = decodePng(png0);
    writeFileSync(path.join(glowDir, 't0.png'), png0);

    // Wait until t0 + glowMs for the 10 s real-time change capture.
    const waitToT10 = opts.glowMs - (Date.now() - t0Wall);
    if (waitToT10 > 0) await delay(waitToT10);
    const t10Start = Date.now();
    const png10 = await screenshotPng(session);
    const t10End = Date.now();
    const t10Wall = (t10Start + t10End) / 2;
    const img10 = decodePng(png10);
    writeFileSync(path.join(glowDir, 't10s.png'), png10);
    const elapsedMs = Math.round(t10Wall - t0Wall);
    let visibilityAfter = await visibilityState(session.client);

    // 100 ms-class per-pixel step from deterministic seek sampling.
    const stepAnalysis = await sampleGlowStepsBySeek(session, regions, glowDir, 14, 100);
    const steps = stepAnalysis.steps;
    const validSteps = steps;
    const stepSource = steps;
    const maxStepHeader = stepSource.reduce((m, s) => Math.max(m, s.headerMax ?? 0), 0);
    const maxStepGrid = stepSource.reduce((m, s) => (s.gridMax === null ? m : Math.max(m, s.gridMax)), 0);
    const maxStepAll = stepSource.reduce((m, s) => Math.max(m, s.allMax ?? 0), 0);
    visibilityAfter = await visibilityState(session.client);
    const headerChange = diffImages(img10, img0, regions.header);
    const gridChange = regions.grid ? diffImages(img10, img0, regions.grid) : null;
    const blobDurations = regions.blobs.map((b) => b.duration);
    const blobDelays = regions.blobs.map((b) => b.delay);
    const blobStops = regions.blobs.map((b) => b.stops);
    const distinctDurations = new Set(blobDurations).size === blobDurations.length && blobDurations.length === 3;
    const negativeDistinctDelays = blobDelays.length === 3
      && blobDelays.every((d) => d.trim().startsWith('-')) && new Set(blobDelays).size === blobDelays.length;
    // Dark-theme alpha scaling: reload the same page with the dark theme token.
    await evaluate(session.client, `(() => {
      try { localStorage.setItem('kabin-theme', 'dark'); } catch (e) {}
    })()`);
    await goto(session, pagePath, 500);
    const darkRes = await findGlowRegions(session);
    const darkBlobs = regions.blobs.map((lightBlob, i) => {
      const darkBg = darkRes.blobs[i]?.bg ?? '';
      const lightAlphas = parseAlphaList(lightBlob.bg);
      const darkAlphas = parseAlphaList(darkBg);
      const lightVisible = lightAlphas.filter((a) => a > 0).length;
      const darkVisible = darkAlphas.filter((a) => a > 0).length;
      // Transparent fade stops stay alpha 0 in both themes; compare only the
      // visible (non-zero alpha) stops so the x0.8 scale is unambiguous.
      const ratios = lightAlphas
        .map((a, j) => (a > 0 && darkAlphas[j] !== undefined ? round(darkAlphas[j] / a, 3) : null))
        .filter((r) => r !== null);
      return { lightBg: lightBlob.bg, darkBg, lightAlphas, darkAlphas, ratios, lightVisible, darkVisible };
    });
    const darkScaleOk = darkBlobs.length === 3 && darkBlobs.every((b) => b.ratios.length > 0 && b.ratios.length === b.lightVisible && b.darkVisible === b.lightVisible && b.ratios.every((r) => r !== null && Math.abs(r - 0.8) <= 0.015));
    await evaluate(session.client, `(() => {
      try { localStorage.removeItem('kabin-theme'); } catch (e) {}
      delete document.documentElement.dataset.theme;
    })()`);
    const result = {
      path: pagePath,
      visibility, visibilityAfter,
      pausedNonGlow: stepAnalysis.control.paused,
      keptMotion: stepAnalysis.control.kept,
      headerRect: regions.header,
      gridSelector: regions.gridSelector,
      gridRect: regions.grid,
      glowFieldInHeader: regions.glowFieldInHeader,
      glowFieldCount: regions.glowFieldCount,
      headerChange, gridChange,
      elapsedMs,
      per100ms: {
        samples: stepSource.length,
        allSteps: steps.length,
        validSteps: validSteps.length,
        minDtMs: steps.length ? Math.min(...steps.map((s) => s.dtMs)) : null,
        maxDtMs: steps.length ? Math.max(...steps.map((s) => s.dtMs)) : null,
        avgDtMs: steps.length ? round(steps.reduce((s, x) => s + x.dtMs, 0) / steps.length, 1) : null,
        maxStepHeader, maxStepGrid, maxStepAll,
        sampling: stepAnalysis.sampleInfo.method,
        sampleInfo: {
          ...stepAnalysis.sampleInfo,
          kept: stepAnalysis.control.kept,
        },
        sampleFiles: stepAnalysis.files.map((f) => path.relative(ROOT, path.join(glowDir, f))),
        steps: steps.slice(0, 40),
      },
      blobs: {
        regions: regions.blobs, durations: blobDurations, delays: blobDelays,
        stops: blobStops, distinctDurations, negativeDistinctDelays,
      },
      darkTheme: { theme: darkRes.theme, blobs: darkBlobs, scaleOk: darkScaleOk },
      files: {
        t0: path.relative(ROOT, path.join(glowDir, 't0.png')),
        t10: path.relative(ROOT, path.join(glowDir, 't10s.png')),
        sampleCount: stepAnalysis.files.length,
      },
    };
    results.push(result);
    assertions.push({
      id: `A2.header ${pagePath}`,
      pass: headerChange.mean >= 5.0,
      detail: `header region 10 s mean |ΔRGB|=${headerChange.mean}/255 (max=${headerChange.max}), target ≥ 5.0, elapsed=${elapsedMs} ms`,
    });
    if (pagePath === '/dashboard') {
      assertions.push({
        id: `A2.dashboard-grid ${pagePath}`,
        pass: !!gridChange && gridChange.mean >= 2.0,
        detail: gridChange
          ? `dashboard-grid region 10 s mean |ΔRGB|=${gridChange.mean}/255 (max=${gridChange.max}), target ≥ 2.0 (region clipped to 1440×900 viewport)`
          : 'dashboard-grid region missing',
      });
    }
    assertions.push({
      id: `A2.glow-field-present ${pagePath}`,
      pass: regions.glowFieldInHeader === true && regions.blobs.length === 3,
      detail: `page-header--glow with .glow-field=${regions.glowFieldInHeader}, blobs=${regions.blobs.length}, keyframe stops=${JSON.stringify(blobStops)}`,
    });
    assertions.push({
      id: `A2.blob-phase ${pagePath}`,
      pass: distinctDurations && negativeDistinctDelays,
      detail: `durations=${JSON.stringify(blobDurations)}, delays=${JSON.stringify(blobDelays)}`,
    });
    assertions.push({
      id: `A2.dark-alpha-scale ${pagePath}`,
      pass: darkScaleOk && darkRes.theme === 'dark',
      detail: darkBlobs.length
        ? `rendered theme=${darkRes.theme}; light→dark alpha ratios: ${darkBlobs.map((b) => JSON.stringify(b.ratios)).join(' / ')} (target ×0.8)`
        : `glow blobs missing in light/dark (theme=${darkRes.theme})`,
    });
    assertions.push({
      id: `A2.per-100ms-step ${pagePath}`,
      pass: stepSource.length >= 8 && maxStepHeader <= 3 && (regions.grid === null || maxStepGrid <= 3),
      detail: `${stepSource.length} sampled 100 ms steps (${stepAnalysis.sampleInfo.method}; frames=${stepAnalysis.sampleInfo.frames}; kept=${stepAnalysis.control.kept.join(',')}); max per-pixel step header=${maxStepHeader}/255, grid=${maxStepGrid}/255, whole viewport=${maxStepAll}/255, target ≤ 3`,
    });
  }
  await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
  return results;
}

/* --------------------------------------------------------------------------
 * Phase: contrast + overflow (A3)
 * -------------------------------------------------------------------------- */
async function collectContrastPage(session, opts, outDir, pathName, theme) {
  await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
  await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
  await evaluate(session.client, `(() => {
    try {
      if (${JSON.stringify(theme)} === 'dark') localStorage.setItem('kabin-theme', 'dark');
      else localStorage.removeItem('kabin-theme');
    } catch (e) {}
  })()`);
  // Wait past the entrance cascade, then freeze animations so text and
  // background captures are stable; keep the 1440x900 viewport (resizing to
  // document height reflows vh-based layout and invalidates pixel mapping).
  await goto(session, pathName, 2000);
  await bringToFront(session.client);
  await ensurePageVisible(session, `contrast ${pathName} ${theme}`, { throwOnHidden: false });
  await evaluate(session.client, 'window.scrollTo(0, 0)');
  await delay(100);
  const data = await evaluate(session.client, `(async () => {
    try { if (document.fonts && document.fonts.ready) await document.fonts.ready; } catch (e) {}
    const regions = [
      { name: 'hero', root: document.querySelector('.page-header') },
      { name: 'dashboard-cards', root: document.querySelector('.dashboard-grid') },
      { name: 'metrics', root: document.querySelector('.metric-band') },
      { name: 'progress-hero', root: document.querySelector('.pp-hero') },
    ].filter((r) => !!r.root);
    let finishedAnimations = 0;
    let pausedInfinite = 0;
    document.getAnimations().forEach((a) => {
      try {
        const timing = a.effect && a.effect.getComputedTiming ? a.effect.getComputedTiming() : null;
        if (timing && timing.iterations === Infinity) {
          a.pause();
          pausedInfinite += 1;
        } else {
          a.finish();
          finishedAnimations += 1;
        }
      } catch (e) {}
    });
    const targets = [];
    for (const region of regions) {
      const root = region.root;
      const rootRect = root.getBoundingClientRect();
      const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
      let node;
      while ((node = walker.nextNode())) {
        const text = (node.nodeValue || '').replace(/\\s+/g, ' ').trim();
        if (!text) continue;
        const parent = node.parentElement;
        if (!parent) continue;
        if (parent.closest('[aria-hidden="true"], [x-cloak], [hidden], script, style, noscript, svg')) continue;
        const cs = getComputedStyle(parent);
        if (cs.display === 'none' || cs.visibility === 'hidden' || Number(cs.opacity) < 0.05) continue;
        if (parent.checkVisibility && !parent.checkVisibility({ opacityProperty: true, visibilityProperty: true })) continue;
        const range = document.createRange();
        range.selectNodeContents(node);
        const rects = Array.from(range.getClientRects());
        for (const r of rects) {
          const x0 = Math.max(rootRect.left, r.left, 0);
          const y0 = Math.max(rootRect.top, r.top, 0);
          const x1 = Math.min(rootRect.right, r.right, window.innerWidth);
          const y1 = Math.min(rootRect.bottom, r.bottom, document.documentElement.scrollHeight);
          if (x1 - x0 < 4 || y1 - y0 < 4) continue;
          targets.push({
            region: region.name, text: text.slice(0, 56),
            tag: parent.tagName.toLowerCase(),
            cls: (typeof parent.className === 'string' ? parent.className : '').slice(0, 50),
            color: cs.color, fontSize: cs.fontSize, fontWeight: cs.fontWeight,
            rect: { x: Math.floor(x0), y: Math.floor(y0), w: Math.ceil(x1) - Math.floor(x0), h: Math.ceil(y1) - Math.floor(y0) },
          });
        }
      }
    }
    // Elements that paint their glyphs from a background-clip:text gradient
    // keep showing when only color/text-fill is transparent; strip backgrounds.
    document.querySelectorAll('*').forEach((el) => {
      const cs = getComputedStyle(el);
      const clip = String(cs.backgroundClip || '') + ' ' + String(cs.webkitBackgroundClip || '');
      if (clip.indexOf('text') !== -1) el.setAttribute('data-qa-cliptext', '');
    });
    const docHeight = Math.max(document.documentElement.scrollHeight, document.body.scrollHeight);
    document.head.insertAdjacentHTML('beforeend', '<style id="__qa_hide_text">*,*::before,*::after{color:transparent!important;-webkit-text-fill-color:transparent!important;text-shadow:none!important;text-decoration-color:transparent!important;caret-color:transparent!important} [data-qa-cliptext]{background:none!important} [data-motion-notice]{display:none!important}</style>');
    return {
      targets, docHeight,
      theme: document.documentElement.dataset.theme || 'light',
      width: window.innerWidth, finishedAnimations, pausedInfinite,
    };
  })()`);
  const maxScroll = Math.max(0, data.docHeight - VIEWPORT.height);
  const BAND_STEP = 400;
  const bandTargets = [];
  if (maxScroll === 0) bandTargets.push(0);
  else {
    for (let y = 0; y < maxScroll; y += BAND_STEP) bandTargets.push(y);
    bandTargets.push(maxScroll);
  }
  const dir = path.join(outDir, 'contrast', `${pathName.replace(/^\//, '').replace(/\//g, '-')}-${theme}`);
  mkdirSync(dir, { recursive: true });
  const captures = [];
  for (let phase = 0; phase < 2; phase += 1) {
    if (phase === 1) {
      await evaluate(session.client, `(() => {
        document.getAnimations().forEach((a) => {
          try {
            if (a.playState === 'paused') a.currentTime = (Number(a.currentTime) || 0) + 6000;
          } catch (e) {}
        });
        return true;
      })()`);
      await delay(80);
    }
    for (let b = 0; b < bandTargets.length; b += 1) {
      await evaluate(session.client, `window.scrollTo(0, ${bandTargets[b]})`);
      await evaluate(session.client, 'new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(() => resolve(true))))');
      await delay(50);
      const bandInfo = await evaluate(session.client, `(() => {
        const overlays = [];
        document.querySelectorAll('body *').forEach((el) => {
          const cs = getComputedStyle(el);
          if (cs.position !== 'fixed' && cs.position !== 'sticky') return;
          if (el.closest('.ambient')) return;
          if (cs.display === 'none' || cs.visibility === 'hidden' || Number(cs.opacity) < 0.05) return;
          const r = el.getBoundingClientRect();
          if (r.width < 4 || r.height < 4) return;
          if (r.bottom <= 0 || r.top >= window.innerHeight) return;
          const cls = typeof el.className === 'string' && el.className.trim()
            ? '.' + el.className.trim().split(/\\s+/).slice(0, 2).join('.') : '';
          overlays.push({ name: el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + cls, x: Math.round(r.left), y: Math.round(r.top), w: Math.round(r.width), h: Math.round(r.height) });
        });
        return { scrollY: window.scrollY, overlays };
      })()`);
      const png = await screenshotPng(session);
      const img = decodePng(png);
      writeFileSync(path.join(dir, `phase-${phase}-band-${b}-y${Math.round(bandInfo.scrollY)}.png`), png);
      captures.push({ phase, band: b, scrollY: bandInfo.scrollY, overlays: bandInfo.overlays, img });
    }
  }
  await evaluate(session.client, `(() => {
    window.scrollTo(0, 0);
    document.getElementById('__qa_hide_text')?.remove();
    document.querySelectorAll('[data-qa-cliptext]').forEach((el) => el.removeAttribute('data-qa-cliptext'));
    return true;
  })()`);
  const targetResults = [];
  let uncoveredTargets = 0;
  for (const target of data.targets) {
    const fg = parseCssColor(target.color);
    if (!fg) continue;
    const contrasts = [];
    let min = Infinity;
    let worstBg = null;
    let worstCapture = null;
    let samples = 0;
    for (const cap of captures) {
      const img = cap.img;
      const sx = img.width / data.width;
      const sy = img.height / VIEWPORT.height;
      const ty0 = target.rect.y - cap.scrollY;
      const ty1 = ty0 + target.rect.h;
      const vy0 = Math.max(0, Math.floor(ty0 * sy));
      const vy1 = Math.min(img.height, Math.ceil(ty1 * sy));
      if (vy1 <= vy0) continue;
      const vx0 = Math.max(0, Math.floor(target.rect.x * sx));
      const vx1 = Math.min(img.width, Math.ceil((target.rect.x + target.rect.w) * sx));
      if (vx1 <= vx0) continue;
      for (let y = vy0; y < vy1; y += 1) {
        const viewY = y / sy;
        for (let x = vx0; x < vx1; x += 1) {
          const viewX = x / sx;
          let covered = false;
          for (const o of cap.overlays) {
            if (viewX >= o.x - 2 && viewX <= o.x + o.w + 2 && viewY >= o.y - 2 && viewY <= o.y + o.h + 2) { covered = true; break; }
          }
          if (covered) continue;
          const i = (y * img.width + x) * 4;
          const bg = [img.data[i], img.data[i + 1], img.data[i + 2]];
          const fgComposite = compositeColor(fg, bg);
          const ratio = contrastRatio(fgComposite, bg);
          contrasts.push(ratio);
          samples += 1;
          if (ratio < min) {
            min = ratio;
            worstBg = bg;
            worstCapture = { phase: cap.phase, scrollY: Math.round(cap.scrollY), x, y };
          }
        }
      }
    }
    if (samples < 24) { uncoveredTargets += 1; continue; }
    contrasts.sort((a, b) => a - b);
    const pct = (p) => contrasts[Math.min(contrasts.length - 1, Math.floor(contrasts.length * p))];
    const mean = contrasts.reduce((s, v) => s + v, 0) / contrasts.length;
    targetResults.push({
      ...target, contrast: round(pct(0.1), 2), p10: round(pct(0.1), 2),
      median: round(pct(0.5), 2), minPixel: round(min, 2), mean: round(mean, 2),
      samples, worstBg, worstCapture,
    });
  }
  targetResults.sort((a, b) => a.contrast - b.contrast);
  // A3 scope: hero (.page-header) on both pages + the lit dashboard cards and
  // metrics. The progress page's page-scoped .pp-hero panels are recorded as
  // informational only (pre-existing page-scoped styles, not changed here).
  const primary = targetResults.filter((t) => t.region !== 'progress-hero');
  const ppInfo = targetResults.filter((t) => t.region === 'progress-hero');
  const failing = primary.filter((t) => t.contrast < 4.5);
  const failingMin = primary.filter((t) => t.minPixel < 4.5);
  const infoFailing = ppInfo.filter((t) => t.contrast < 4.5);
  const regionMin = {};
  for (const region of ['hero', 'dashboard-cards', 'metrics']) {
    const list = primary.filter((t) => t.region === region);
    if (list.length) regionMin[region] = { minContrast: list[0].contrast, worstPixel: Math.min(...list.map((t) => t.minPixel)), lines: list.length };
  }
  const summarize = (t) => ({
    region: t.region, text: t.text, color: t.color, contrast: t.contrast,
    minPixel: t.minPixel, median: t.median, mean: t.mean, samples: t.samples,
    rect: t.rect, worstBg: t.worstBg, worstCapture: t.worstCapture,
    fontSize: t.fontSize, fontWeight: t.fontWeight, cls: t.cls,
  });
  return {
    path: pathName, theme, renderedTheme: data.theme, docHeight: data.docHeight,
    viewport: VIEWPORT, bands: bandTargets.length, phases: 2, bandStep: BAND_STEP,
    bandsCaptured: captures.length, uncoveredTargets,
    overlaySamples: captures.slice(0, 3).map((c) => c.overlays.map((o) => o.name)),
    finishedAnimations: data.finishedAnimations, pausedInfinite: data.pausedInfinite,
    targetLines: primary.length, minContrast: primary[0]?.contrast ?? null,
    regionMin, failingCount: failing.length, failingPixelCount: failingMin.length,
    worst: [...primary.filter((t) => t.contrast < 4.5 || t.minPixel < 4.5), ...primary.slice(0, 8)].slice(0, 40).map(summarize),
    info: ppInfo.length ? {
      region: 'progress-hero', lines: ppInfo.length, minContrast: ppInfo[0].contrast,
      failingCount: infoFailing.length, worst: ppInfo.slice(0, 5).map(summarize),
    } : null,
  };
}

async function phaseContrast(session, opts, outDir, assertions) {
  const pages = [];
  await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
  const contrastPages = process.env.KABIN_QA_CONTRAST_PAGES
    ? process.env.KABIN_QA_CONTRAST_PAGES.split(',').filter(Boolean)
    : ['/dashboard', '/dashboard/progress'];
  for (const pathName of contrastPages) {
    for (const theme of ['light', 'dark']) {
      const result = await collectContrastPage(session, opts, outDir, pathName, theme);
      pages.push(result);
      assertions.push({
        id: `A3.contrast ${pathName} ${theme}`,
        pass: result.targetLines > 0 && result.minContrast >= 4.5 && result.failingCount === 0,
        detail: `min p10 contrast=${result.minContrast}:1 across ${result.targetLines} text line boxes (${JSON.stringify(result.regionMin)}); failing lines=${result.failingCount}${result.failingCount ? ' — worst: ' + result.worst.filter((w) => w.contrast < 4.5).slice(0, 3).map((w) => `"${w.text}" ${w.contrast}:1 (minPixel ${w.minPixel})`).join('; ') : ''}${result.failingPixelCount ? `; lines with any pixel <4.5: ${result.failingPixelCount}` : ''}; uncovered=${result.uncoveredTargets}`,
      });
    }
  }
  await evaluate(session.client, `(() => {
    try { localStorage.removeItem('kabin-theme'); } catch (e) {}
    delete document.documentElement.dataset.theme;
  })()`);
  // Horizontal overflow at 390 px and 1440 px.
  const overflow = [];
  for (const width of [390, 1440]) {
    await setViewport(session.client, width, width === 390 ? 844 : 900);
    await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
    for (const pathName of ['/dashboard', '/dashboard/progress']) {
      await goto(session, pathName, 500);
      const info = await evaluate(session.client, `(() => ({
        path: location.pathname,
        innerWidth: window.innerWidth,
        clientWidth: document.documentElement.clientWidth,
        scrollWidth: document.documentElement.scrollWidth,
        bodyScrollWidth: document.body.scrollWidth,
        overflow: document.documentElement.scrollWidth > document.documentElement.clientWidth + 1,
        glowingHeader: !!document.querySelector('.page-header--glow .glow-field'),
      }))()`);
      overflow.push({ width, ...info });
      assertions.push({
        id: `A3.overflow ${width}px ${pathName}`,
        pass: info.overflow === false,
        detail: `innerWidth=${info.innerWidth}, clientWidth=${info.clientWidth}, doc scrollWidth=${info.scrollWidth}, body scrollWidth=${info.bodyScrollWidth}`,
      });
    }
  }
  await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
  return { pages, overflow };
}

/* --------------------------------------------------------------------------
 * Phase: nonvt (A4 fallback cascade when View Transitions are unavailable)
 * Chrome's ViewTransition feature flags no longer disable cross-document
 * transitions reliably, so the harness strips the CSS `@view-transition`
 * opt-in from the intercepted app.css network response instead.
 * -------------------------------------------------------------------------- */
async function enableNonvtInterception(session) {
  const stats = { enabled: true, cssResponses: 0, stripped: 0, errors: [], samples: [] };
  session.nonvtInterception = stats;
  session.client.on('Fetch.requestPaused', async (params) => {
    try {
      const url = params.request?.url || '';
      const status = params.responseStatusCode;
      if (!status || !/app\.css/.test(url) || status !== 200) {
        await session.client.send('Fetch.continueRequest', { requestId: params.requestId });
        return;
      }
      const bodyRes = await session.client.send('Fetch.getResponseBody', { requestId: params.requestId });
      const raw = Buffer.from(bodyRes.body, bodyRes.base64Encoded ? 'base64' : 'utf8');
      const text = raw.toString('utf8');
      const stripped = text.replace(/@view-transition\s*\{[^}]*\}/g, '/* @view-transition stripped by QA nonvt simulation */');
      stats.cssResponses += 1;
      if (stripped !== text) {
        stats.stripped += 1;
        const original = text.match(/@view-transition\s*\{[^}]*\}/);
        stats.samples.push({
          url,
          beforeLen: text.length,
          afterLen: stripped.length,
          match: original ? original[0].replace(/\s+/g, ' ').slice(0, 90) : null,
        });
      }
      const headers = (params.responseHeaders || [])
        .filter((h) => !/^(content-length|content-encoding|etag)$/i.test(h.name))
        .concat([{ name: 'Content-Length', value: String(Buffer.byteLength(stripped, 'utf8')) }]);
      await session.client.send('Fetch.fulfillRequest', {
        requestId: params.requestId,
        responseCode: status,
        responseStatusText: params.responseStatusText || 'OK',
        responseHeaders: headers,
        body: Buffer.from(stripped, 'utf8').toString('base64'),
      });
    } catch (error) {
      stats.errors.push(error instanceof Error ? error.message : String(error));
      try { await session.client.send('Fetch.continueRequest', { requestId: params.requestId }); } catch { /* ignore */ }
    }
  });
  await session.client.send('Fetch.enable', {
    patterns: [{ urlPattern: '*app.css*', requestStage: 'Response' }],
  });
  await session.client.send('Network.setCacheDisabled', { cacheDisabled: true });
  return stats;
}

async function phaseNonvt(session, opts, outDir, assertions) {
  await setViewport(session.client, VIEWPORT.width, VIEWPORT.height);
  await setMedia(session.client, { motion: 'no-preference', colorScheme: 'light' });
  await goto(session, '/dashboard', 1500);
  await bringToFront(session.client);
  const visibility = await ensurePageVisible(session, 'nonvt start', { throwOnHidden: true });
  const interception = session.nonvtInterception || null;
  const labelInfo = await getNavLabelInfo(session, 'پیشرفت پروژه');
  if (!labelInfo?.ok) throw new Error('nonvt phase: target nav link not found');
  const loaded = session.client.once('Page.loadEventFired', 25000);
  const clicked = await clickNavLink(session, 'پیشرفت پروژه');
  if (!clicked?.ok) throw new Error('nonvt phase: click failed');
  await loaded;
  await delay(90);
  const immediate = await evaluate(session.client, `(() => {
    function describe(el) {
      if (!el || !el.tagName) return 'unknown';
      const id = el.id ? '#' + el.id : '';
      const cls = typeof el.className === 'string' && el.className.trim()
        ? '.' + el.className.trim().split(/\\s+/).slice(0, 2).join('.') : '';
      return el.tagName.toLowerCase() + id + cls;
    }
    const running = document.getAnimations().filter((a) => a.playState === 'running').map((a) => ({
      name: String(a.animationName || a.transitionProperty || a.constructor.name || ''),
      target: describe(a.effect?.target),
      hasOpacity: (() => {
        try {
          return (a.effect?.getKeyframes?.() || []).some((f) => Object.prototype.hasOwnProperty.call(f, 'opacity'));
        } catch (e) { return false; }
      })(),
    }));
    const firstChild = document.querySelector('.app-main > *');
    return {
      path: location.pathname,
      visibility: document.visibilityState,
      supportsVT: typeof document.startViewTransition,
      audit: window.__kabinAudit || null,
      vtActive: document.documentElement.classList.contains('vt-active'),
      firstChildAnimation: firstChild ? getComputedStyle(firstChild).animationName : null,
      revealTargets: document.querySelectorAll('.reveal-target').length,
      isInview: document.querySelectorAll('.reveal-target.is-inview').length,
      running,
      kabinRiseRunning: running.filter((r) => r.name === 'kabin-rise').length,
      opacityTransitionsRunning: running.filter((r) => r.hasOpacity).length,
      targetLink: !!Array.from(document.querySelectorAll('.sidebar a.nav-link'))
        .find((a) => (a.getAttribute('title') || '').trim() === 'پیشرفت پروژه'),
    };
  })()`);
  await delay(1300);
  const settled = await evaluate(session.client, `(() => {
    const main = document.querySelector('.app-main');
    const header = document.querySelector('.page-header');
    const firstChild = document.querySelector('.app-main > *');
    const text = (main?.innerText || '').replace(/\\s+/g, ' ').trim();
    return {
      path: location.pathname,
      mainOpacity: main ? getComputedStyle(main).opacity : null,
      headerOpacity: header ? getComputedStyle(header).opacity : null,
      firstChildOpacity: firstChild ? getComputedStyle(firstChild).opacity : null,
      firstChildTransform: firstChild ? getComputedStyle(firstChild).transform : null,
      revealTargets: document.querySelectorAll('.reveal-target').length,
      textLength: text.length,
      hasHeading: !!document.querySelector('h1'),
      audit: window.__kabinAudit || null,
    };
  })()`);
  const events = immediate.audit?.events ?? [];
  const ev = events.at(-1) ?? null;
  const riseSamples = ev?.samples?.map((s) => s.names?.['kabin-rise'] ?? 0) ?? [];
  const maxKabinRiseAtReveal = riseSamples.length ? Math.max(...riseSamples) : 0;
  const vtDisabled = immediate.path === '/dashboard/progress' && immediate.vtActive === false
    && (ev ? ev.hasViewTransition === false : true)
    && events.every((e) => e.hasViewTransition === false)
    && !!interception && interception.stripped > 0;
  const fallbackCascade = immediate.firstChildAnimation === 'kabin-rise'
    && maxKabinRiseAtReveal > 0
    && immediate.revealTargets > 0;
  assertions.push({
    id: 'A4.nonvt-disabled',
    pass: vtDisabled,
    detail: `path=${immediate.path}, pagereveal events=${events.length}${events.length ? '(' + events.map((e) => 'hasViewTransition=' + e.hasViewTransition).join(',') + ')' : ''}, html.vt-active=${immediate.vtActive}, startViewTransition API=${immediate.supportsVT}, stripped @view-transition css responses=${interception?.stripped ?? 0}/${interception?.cssResponses ?? 0}, visibility=${visibility}/${immediate.visibility}${interception?.errors?.length ? ', errors=' + interception.errors.join('; ') : ''}`,
  });
  assertions.push({
    id: 'A4.nonvt-fallback-cascade',
    pass: fallbackCascade,
    detail: `firstChild animation=${immediate.firstChildAnimation}, running kabin-rise at pagereveal samples max=${maxKabinRiseAtReveal} (samples=${JSON.stringify(riseSamples)}), running kabin-rise at load+90ms=${immediate.kabinRiseRunning}, reveal-target=${immediate.revealTargets}, running opacity animations=${immediate.opacityTransitionsRunning}`,
  });
  assertions.push({
    id: 'A4.nonvt-content-visible',
    pass: settled.path === '/dashboard/progress' && settled.hasHeading
      && Number(settled.headerOpacity) >= 0.99 && Number(settled.firstChildOpacity) >= 0.99
      && settled.textLength > 80,
    detail: `path=${settled.path}, opacity main=${settled.mainOpacity} header=${settled.headerOpacity} firstChild=${settled.firstChildOpacity}, transform=${settled.firstChildTransform}, textLength=${settled.textLength}, remaining reveal-target=${settled.revealTargets}`,
  });
  return { immediate, settled, events, vtDisabled, fallbackCascade, visibility, interception };
}

/* --------------------------------------------------------------------------
 * Main runner
 * -------------------------------------------------------------------------- */
async function main() {
  const opts = parseArgs(process.argv.slice(2));
  const startedAt = new Date();
  const startMs = Date.now();
  const runId = `${startedAt.toISOString().replace(/[-:]/g, '').replace(/\.\d+Z$/, 'Z')}-${process.pid}`;
  const outDir = path.join(OUTPUT_ROOT, runId);
  mkdirSync(outDir, { recursive: true });
  const summary = {
    ok: false,
    run: runId,
    startedAt: startedAt.toISOString(),
    base: opts.base,
    phases: opts.phases,
    headed: true,
    browserVersion: null,
    durationMs: 0,
    metrics: {},
    assertions: [],
    cssAudit: null,
    consoleErrors: [],
    exceptions: [],
    error: null,
    outputDir: path.relative(ROOT, outDir),
  };
  const assertions = summary.assertions;
  let lockAcquired = false;
  let session = null;
  let nonvtSession = null;
  try {
    acquireLock();
    lockAcquired = true;
    session = await launchSession(opts);
    session.base = opts.base;
    summary.browserVersion = session.browserVersion;
    await login(session, opts);
    const cssAudit = auditMotionCss();
    summary.cssAudit = cssAudit;

    if (opts.phases.includes('snapshot')) {
      summary.metrics.snapshot = await phaseSnapshot(session, opts, outDir, cssAudit, assertions);
    }
    if (opts.phases.includes('nav')) {
      summary.metrics.nav = await phaseNav(session, opts, outDir, assertions);
    }
    if (opts.phases.includes('glow')) {
      summary.metrics.glow = await phaseGlow(session, opts, outDir, assertions);
    }
    if (opts.phases.includes('ghost')) {
      summary.metrics.ghost = await phaseGhost(session, opts, outDir, assertions);
    }
    if (opts.phases.includes('compositor')) {
      summary.metrics.compositor = await phaseCompositor(session, opts, outDir, assertions);
    }
    if (opts.phases.includes('reduced')) {
      summary.metrics.reduced = await phaseReduced(session, opts, outDir, assertions);
    }
    if (opts.phases.includes('contrast')) {
      summary.metrics.contrast = await phaseContrast(session, opts, outDir, assertions);
    }
    if (opts.phases.includes('transparency')) {
      summary.metrics.transparency = await phaseTransparency(session, opts, outDir, assertions);
    }
    summary.consoleErrors.push(...session.consoleErrors);
    summary.exceptions.push(...session.exceptions);

    if (opts.phases.includes('nonvt')) {
      await closeSession(session);
      session = null;
      nonvtSession = await launchSession(opts, [
        '--disable-blink-features=ViewTransitionOnNavigation',
        '--disable-features=ViewTransitionOnNavigation,CrossDocumentViewTransitions',
      ]);
      nonvtSession.base = opts.base;
      summary.nonvtBrowserVersion = nonvtSession.browserVersion;
      await enableNonvtInterception(nonvtSession);
      await login(nonvtSession, opts);
      summary.metrics.nonvt = await phaseNonvt(nonvtSession, opts, outDir, assertions);
      summary.consoleErrors.push(...nonvtSession.consoleErrors.map((e) => `[nonvt] ${e}`));
      summary.exceptions.push(...nonvtSession.exceptions.map((e) => `[nonvt] ${e}`));
    }
    if (session) await closeSession(session);
    if (nonvtSession) await closeSession(nonvtSession);
    session = null;
    nonvtSession = null;
  } catch (error) {
    summary.error = error instanceof Error ? error.message : String(error);
    if (session) { try { await closeSession(session); } catch { /* ignore */ } }
    if (nonvtSession) { try { await closeSession(nonvtSession); } catch { /* ignore */ } }
  } finally {
    releaseLock(lockAcquired);
  }
  summary.ok = !summary.error && assertions.length > 0 && assertions.every((a) => a.pass);
  summary.durationMs = Date.now() - startMs;
  const summaryPath = path.join(outDir, 'summary.json');
  writeFileSync(summaryPath, `${JSON.stringify(summary, null, 2)}\n`);

  const fmtMetric = (m) => `${m.mean}/255 (max ${m.max})`;
  console.log(`${summary.ok ? 'MOTION FRAMES PASS' : 'MOTION FRAMES FAIL'} — ${opts.phases.join(',')} (${summary.durationMs} ms)`);
  console.log(`  run:        ${summary.run}`);
  console.log(`  output:     ${summary.outputDir}`);
  console.log(`  summary:    ${path.relative(ROOT, summaryPath)}`);
  console.log(`  browser:    ${summary.browserVersion} (headed/GPU)`);
  if (summary.cssAudit) {
    const a = summary.cssAudit;
    console.log(`  css audit:  transition/animation decls=${a.transitionAnimationDeclarations}, --motion-* usage=${a.usingMotionToken}, any motion/ease/dur token=${a.usingAnyMotionEaseDurToken}, duplicates=${a.duplicateKeyframes.length ? a.duplicateKeyframes.map((d) => d.name).join(',') : 'none'}`);
  }
  if (summary.metrics.nav) {
    for (const n of summary.metrics.nav) {
      console.log(`  nav ${n.from}→${n.to}: unreadable run 25fps=${n.longestUnreadableRunFrames} frames/${n.longestUnreadableRunMs}ms (raw ${n.rawLongestUnreadableFrames}f/${n.rawLongestUnreadableMs}ms), samples=${n.sampledFrames}, settle=${n.settleMs}ms`);
    }
  }
  if (summary.metrics.glow) {
    for (const g of summary.metrics.glow) {
      console.log(`  glow ${g.path}: header=${g.headerChange.mean}/255, grid(${g.gridSelector})=${g.gridChange?.mean ?? 'n/a'}/255 over ${g.elapsedMs} ms; per-step max header=${g.per100ms.maxStepHeader} grid=${g.per100ms.maxStepGrid} viewport=${g.per100ms.maxStepAll} over ${g.per100ms.samples} steps dt=${g.per100ms.minDtMs}-${g.per100ms.maxDtMs}ms (${g.per100ms.sampling ?? 'n/a'}, ${g.per100ms.sampleInfo.width}x${g.per100ms.sampleInfo.height}); blobs=${JSON.stringify(g.blobs.durations)} delays=${JSON.stringify(g.blobs.delays)} stops=${JSON.stringify(g.blobs.stops)} darkScale=${g.darkTheme.scaleOk} visibility=${g.visibility}/${g.visibilityAfter}`);
    }
  }
  if (summary.metrics.ghost) {
    for (const g of summary.metrics.ghost) {
      console.log(`  ghost ${g.from}→${g.to}: pagereveal=${g.pagerevealFired}, VT=${g.hasViewTransition}, vt-active=${g.vtActive}, auditType=${g.auditType}, supportsVT=${g.supportsVT}, navType=${g.navType}, htmlClass="${g.htmlClass}", max opacity animations=${g.maxOpacityAnimationsAtOnce}, double-opacity elements=${g.doubleOpacityElements.length}`);
    }
  }
  if (summary.metrics.compositor) {
    console.log(`  compositor: running=${summary.metrics.compositor.checkedCount}, violations=${summary.metrics.compositor.violations.length}, non-auto will-change=${summary.metrics.compositor.willChangeNonAuto.length}`);
  }
  if (summary.metrics.reduced) {
    const r = summary.metrics.reduced;
    console.log(`  reduced: noticeVisible=${r.reduced?.notice?.visible}, runningAnimations=${r.reduced?.runningAnimations}, minOpacity=${r.reduced?.opacity?.min}, noticeHiddenNormal=${r.normalMotionNotice?.exists ? !r.normalMotionNotice.visible : 'missing'}`);
  }
  if (summary.metrics.contrast) {
    for (const p of summary.metrics.contrast.pages) {
      console.log(`  contrast ${p.path} ${p.theme}: min=${p.minContrast}:1 lines=${p.targetLines} failing=${p.failingCount}`);
    }
    for (const o of summary.metrics.contrast.overflow) {
      console.log(`  overflow ${o.width}px ${o.path}: ${o.overflow ? 'OVERFLOW' : 'ok'} (client=${o.clientWidth}, scroll=${o.scrollWidth})`);
    }
  }
  if (summary.metrics.transparency) {
    console.log(`  transparency: mediaMatches=${summary.metrics.transparency.mediaMatches}, glowDisplay=${summary.metrics.transparency.glowDisplay}`);
  }
  if (summary.metrics.nonvt) {
    const n = summary.metrics.nonvt;
    console.log(`  nonvt: vtDisabled=${n.vtDisabled}, fallbackCascade=${n.fallbackCascade}, events=${n.events.length}, path=${n.immediate?.path}, strippedCss=${n.interception?.stripped ?? 0}/${n.interception?.cssResponses ?? 0}`);
  }
  console.log(`  assertions: ${assertions.filter((a) => a.pass).length}/${assertions.length} passed`);
  for (const a of assertions) console.log(`    [${a.pass ? 'PASS' : 'FAIL'}] ${a.id}: ${a.detail}`);
  if (summary.error) console.log(`  error:      ${summary.error}`);
  for (const e of summary.exceptions.slice(0, 8)) console.log(`  exception:  ${e}`);
  for (const e of summary.consoleErrors.slice(0, 8)) console.log(`  console:    ${e}`);
  process.exit(summary.ok ? 0 : 1);
}

main().catch((error) => {
  console.error(`motion frames harness error: ${error instanceof Error ? error.message : String(error)}`);
  process.exit(1);
});


