<?php

declare(strict_types=1);

/**
 * Project-memory gate for «کابین حقوق و بیمه ۱۴۰۵».
 *
 * Commands:
 *   php scripts/ops/ops.php lint
 *   php scripts/ops/ops.php log "<type(scope)>" "<text>" [sha]
 *   php scripts/ops/ops.php rotate
 *   php scripts/ops/ops.php stats
 *
 * Vanilla PHP >= 8.3, no dependencies, paths relative to the repo root.
 */

$root = str_replace('\\', '/', dirname(__DIR__, 2));
chdir($root);

const KB = 1024;

/** @return list<string> */
function trackedMarkdown(string $root): array
{
    $out = [];
    $raw = shell_exec('git -C ' . escapeshellarg($root) . ' ls-files -- "*.md"');
    if ($raw === null) {
        fwrite(STDERR, "git ls-files failed\n");
        exit(2);
    }
    foreach (preg_split('/\r?\n/', trim($raw)) as $line) {
        $line = trim(str_replace('\\', '/', $line));
        if ($line !== '') {
            $out[] = $line;
        }
    }
    return $out;
}

function isActiveDoc(string $path): bool
{
    foreach (['docs/archive/', 'docs/validation/', 'docs/plan/02_AUDIT/', 'vendor/', 'public/'] as $prefix) {
        if (str_starts_with($path, $prefix)) {
            return false;
        }
    }
    return true;
}

function isCountedActiveDoc(string $path): bool
{
    if (str_starts_with($path, 'docs/archive/') || str_starts_with($path, 'docs/validation/')
        || str_starts_with($path, 'docs/plan/') || str_starts_with($path, 'docs/decisions/ADR-')
        || str_starts_with($path, 'public/') || str_starts_with($path, 'scripts/')) {
        return false;
    }
    return true;
}

function readLines(string $root, string $path): array
{
    $full = $root . '/' . $path;
    if (!is_file($full)) {
        return [];
    }
    $raw = file_get_contents($full);
    if ($raw === false) {
        return [];
    }
    $raw = str_replace("\r\n", "\n", $raw);
    return explode("\n", rtrim($raw, "\n"));
}

function normalizePath(string $path): string
{
    $parts = [];
    foreach (explode('/', str_replace('\\', '/', $path)) as $part) {
        if ($part === '' || $part === '.') {
            continue;
        }
        if ($part === '..') {
            array_pop($parts);
            continue;
        }
        $parts[] = $part;
    }
    return implode('/', $parts);
}

/** @return list<string> violations */
function lint(string $root): array
{
    $v = [];
    $tracked = trackedMarkdown($root);
    $active = array_values(array_filter($tracked, 'isActiveDoc'));
    $countedActive = array_values(array_filter($tracked, 'isCountedActiveDoc'));

    // (a) per-file line/byte budgets.
    $budgets = [
        'AGENTS.md' => ['lines' => 60, 'bytes' => (int) (4.5 * KB)],
        'README.md' => ['lines' => 60, 'bytes' => null],
        'docs/ops/NOW.md' => ['lines' => 90, 'bytes' => 7 * KB],
        'docs/ops/ROADMAP.md' => ['lines' => 90, 'bytes' => 9 * KB],
        'docs/ops/TESTS.md' => ['lines' => 110, 'bytes' => 10 * KB],
        'docs/ops/LOG.md' => ['lines' => null, 'bytes' => 7 * KB],
        'docs/STATE.md' => ['lines' => 70, 'bytes' => 7 * KB],
        'CHANGELOG.md' => ['lines' => null, 'bytes' => 8 * KB],
    ];
    foreach ($budgets as $path => $b) {
        $full = $root . '/' . $path;
        if (!is_file($full)) {
            $v[] = "budget: missing $path";
            continue;
        }
        $lines = readLines($root, $path);
        $bytes = filesize($full);
        if ($b['lines'] !== null && count($lines) > $b['lines']) {
            $v[] = "budget(a): $path has " . count($lines) . " lines (limit {$b['lines']})";
        }
        if ($b['bytes'] !== null && $bytes > $b['bytes']) {
            $v[] = "budget(a): $path is $bytes bytes (limit {$b['bytes']})";
        }
    }
    foreach ($tracked as $path) {
        if (str_starts_with($path, 'docs/state/') && str_ends_with($path, '.md')) {
            $bytes = filesize($root . '/' . $path);
            if ($bytes > 14 * KB) {
                $v[] = "budget(a): $path is $bytes bytes (limit " . (14 * KB) . ")";
            }
        }
    }

    // (b) lines > 300 chars in budgeted files (docs/state/** exempt).
    $lineChecked = array_merge(array_keys($budgets), []);
    foreach ($lineChecked as $path) {
        if (!is_file($root . '/' . $path)) {
            continue;
        }
        foreach (readLines($root, $path) as $i => $line) {
            if (mb_strlen($line) > 300) {
                $v[] = "line-length(b): $path:" . ($i + 1) . ' is ' . mb_strlen($line) . ' chars (limit 300)';
            }
        }
    }

    // (c) required headings and NOW line 3 format.
    $required = [
        'docs/ops/NOW.md' => [
            '## 1. Phase and progress',
            '## 2. Last session',
            '## 3. Next actions',
            '## 4. Blockers and owner questions',
            '## 5. Health',
            '## 6. In-flight files',
        ],
        'docs/ops/ROADMAP.md' => [
            '## 1. Phase map',
            '## 2. Slices',
            '## 3. Owner gates',
            '## 4. Rules',
        ],
        'docs/ops/TESTS.md' => [
            '## 1. Run',
            '## 2. Latest run',
            '## 3. Checkpoints',
            '## 4. Known failures and skips',
            '## 5. Coverage map',
            '## 6. Features without tests',
        ],
    ];
    foreach ($required as $path => $headings) {
        $lines = readLines($root, $path);
        $trimmed = array_map('trim', $lines);
        foreach ($headings as $heading) {
            if (!in_array($heading, $trimmed, true)) {
                $v[] = "headings(c): $path missing required heading \"$heading\"";
            }
        }
    }
    $nowLines = readLines($root, 'docs/ops/NOW.md');
    $line3 = $nowLines[2] ?? '';
    if (!preg_match('/^Updated: \d{4}-\d{2}-\d{2} \d{2}:\d{2} · by: .+ · commit: [0-9a-f]{7} · branch: .+$/u', $line3)) {
        $v[] = 'now-line3(c): docs/ops/NOW.md line 3 must match "Updated: YYYY-MM-DD HH:MM · by: <agent/model> · commit: <sha7> · branch: <name>"';
    }

    // Format section-length rules.
    $v = array_merge($v, lintSectionLengths($root));

    // (d) relative markdown links in active docs resolve.
    foreach ($active as $path) {
        $lines = readLines($root, $path);
        $inFence = false;
        $dir = dirname($path);
        foreach ($lines as $i => $line) {
            if (preg_match('/^\s*(```|~~~)/', $line)) {
                $inFence = !$inFence;
                continue;
            }
            if ($inFence) {
                continue;
            }
            if (!preg_match_all('/\[[^\]]*\]\(([^)]+)\)/u', $line, $m)) {
                continue;
            }
            foreach ($m[1] as $target) {
                $target = trim($target);
                $target = preg_replace('/\s+["\'].*$/', '', $target);
                $target = trim($target, "<> ");
                if ($target === '' || str_starts_with($target, '#') || preg_match('/^(https?|mailto):/i', $target)) {
                    continue;
                }
                if (str_contains($target, '<') || str_contains($target, '*') || str_contains($target, '{')) {
                    continue;
                }
                $pathPart = rawurldecode(preg_split('/#/', $target, 2)[0]);
                if ($pathPart === '') {
                    continue;
                }
                $resolved = str_starts_with($pathPart, '/')
                    ? normalizePath(substr($pathPart, 1))
                    : normalizePath(($dir === '.' ? '' : $dir . '/') . $pathPart);
                if (!file_exists($root . '/' . $resolved)) {
                    $v[] = "link(d): $path:" . ($i + 1) . " broken relative link \"$target\" -> $resolved";
                }
            }
        }
    }

    // (e) ROADMAP slices with status != plan-missing must have an existing spec path.
    $roadmap = readLines($root, 'docs/ops/ROADMAP.md');
    $inSlices = false;
    $vocab = ['plan-missing', 'specd', 'todo', 'building', 'review', 'merged', 'blocked'];
    foreach ($roadmap as $i => $line) {
        $trim = trim($line);
        if ($trim === '## 2. Slices') {
            $inSlices = true;
            continue;
        }
        if ($inSlices && str_starts_with($trim, '## ')) {
            $inSlices = false;
        }
        if (!$inSlices || !str_starts_with($trim, '|')) {
            continue;
        }
        $cols = array_map('trim', explode('|', $trim));
        if (count($cols) < 9 || !preg_match('/^S\d{2}$/', $cols[1])) {
            continue;
        }
        $slice = $cols[1];
        $status = $cols[4];
        $spec = trim($cols[6], '` ');
        if (!in_array($status, $vocab, true)) {
            $v[] = "roadmap(e): $slice has unknown status \"$status\"";
            continue;
        }
        if ($status !== 'plan-missing') {
            if ($spec === '' || $spec === '—' || !file_exists($root . '/' . $spec)) {
                $v[] = "spec(e): $slice status is \"$status\" but spec path \"" . ($spec === '' ? '(empty)' : $spec) . '" does not exist';
            }
        }
    }

    // (f) single-home check: no test/assertion counts outside allowed homes.
    foreach ($active as $path) {
        if (str_starts_with($path, 'docs/decisions/ADR-') || str_starts_with($path, 'docs/plan/')) {
            continue; // ADR bodies are protected; docs/plan is frozen plan reference.
        }
        if (in_array($path, ['docs/ops/TESTS.md', 'docs/ops/LOG.md', 'CHANGELOG.md'], true)
            || str_starts_with($path, 'docs/testing/')) {
            continue;
        }
        if (!is_file($root . '/' . $path)) {
            continue;
        }
        $lines = readLines($root, $path);
        $inFence = false;
        foreach ($lines as $i => $line) {
            if (preg_match('/^\s*(```|~~~)/', $line)) {
                $inFence = !$inFence;
                continue;
            }
            if ($inFence) {
                continue;
            }
            if (preg_match('/\b\d{2,4} (tests|assertions)\b/', $line, $m)) {
                $v[] = "single-home(f): $path:" . ($i + 1) . " contains test/assertion count \"{$m[0]}\" outside docs/ops/TESTS.md";
            }
        }
    }

    // (g) root has only README.md, AGENTS.md, CHANGELOG.md as tracked .md.
    foreach ($tracked as $path) {
        if (!str_contains($path, '/') && !in_array($path, ['README.md', 'AGENTS.md', 'CHANGELOG.md'], true)) {
            $v[] = "root-md(g): unexpected root markdown file $path";
        }
    }

    // (h) active .md count <= 36.
    if (count($countedActive) > 36) {
        $v[] = 'active-count(h): ' . count($countedActive) . ' active .md files (limit 36)';
    }

    // (i) CHANGELOG <= 60 entries, LOG <= 12 entries.
    $changelogEntries = changelogEntries(readLines($root, 'CHANGELOG.md'));
    if (count($changelogEntries) > 60) {
        $v[] = 'changelog(i): CHANGELOG.md has ' . count($changelogEntries) . ' entries (limit 60); run rotate';
    }
    $logEntries = logEntries(readLines($root, 'docs/ops/LOG.md'));
    if (count($logEntries) > 12) {
        $v[] = 'log(i): docs/ops/LOG.md has ' . count($logEntries) . ' entries (limit 12); run rotate';
    }

    // (j) every path in the AGENTS.md routing table exists.
    $agents = readLines($root, 'AGENTS.md');
    $inRouting = false;
    foreach ($agents as $i => $line) {
        $trim = trim($line);
        if (preg_match('/^##\s+Task\b/u', $trim)) {
            $inRouting = true;
            continue;
        }
        if ($inRouting && str_starts_with($trim, '## ')) {
            $inRouting = false;
        }
        if (!$inRouting || !str_starts_with($trim, '|')) {
            continue;
        }
        if (!preg_match_all('/`([^`]+)`/u', $trim, $m)) {
            continue;
        }
        foreach ($m[1] as $token) {
            $token = trim($token);
            if ($token === '' || str_contains($token, '<') || str_contains($token, '*') || str_contains($token, ' ')) {
                continue;
            }
            if (!str_contains($token, '/') && !str_ends_with($token, '.md')) {
                continue;
            }
            if (!file_exists($root . '/' . ltrim($token, '/'))) {
                $v[] = "route(j): AGENTS.md:" . ($i + 1) . " routing path \"$token\" does not exist";
            }
        }
    }

    return $v;
}

/** @return list<string> */
function lintSectionLengths(string $root): array
{
    $v = [];
    $check = function (string $path, string $heading, int $limit, string $label) use ($root, &$v): void {
        $lines = readLines($root, $path);
        $in = false;
        $count = 0;
        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === $heading) {
                $in = true;
                continue;
            }
            if ($in && str_starts_with($trim, '## ')) {
                break;
            }
            if ($in && $trim !== '') {
                $count++;
            }
        }
        if ($count > $limit) {
            $v[] = "section-length: $path $label has $count lines (limit $limit)";
        }
    };
    $check('docs/ops/NOW.md', '## 1. Phase and progress', 6, '§1');
    $check('docs/ops/NOW.md', '## 3. Next actions', 5, '§3');
    $check('docs/ops/ROADMAP.md', '## 4. Rules', 6, '§4');

    foreach (logEntries(readLines($root, 'docs/ops/LOG.md')) as $entry) {
        if (count($entry['lines']) > 8) {
            $v[] = 'log-entry: LOG.md entry "' . $entry['heading'] . '" has ' . count($entry['lines']) . ' lines (limit 8)';
        }
    }
    return $v;
}

/** @return list<array{line:int,text:string}> */
function changelogEntries(array $lines): array
{
    $entries = [];
    $in = false;
    foreach ($lines as $i => $line) {
        $trim = trim($line);
        if ($trim === '## Entries') {
            $in = true;
            continue;
        }
        if ($in && str_starts_with($trim, '## ')) {
            $in = false;
        }
        if ($in && str_starts_with($trim, '- ')) {
            $entries[] = ['line' => $i, 'text' => $trim];
        }
    }
    return $entries;
}

/** @return list<array{heading:string,date:string,start:int,end:int,lines:list<string>}> */
function logEntries(array $lines): array
{
    $entries = [];
    $current = null;
    $count = count($lines);
    for ($i = 0; $i < $count; $i++) {
        $trim = trim($lines[$i]);
        if (preg_match('/^## (\d{4}-\d{2}-\d{2}) · /u', $trim, $m)) {
            if ($current !== null) {
                $current['end'] = $i - 1;
                $entries[] = $current;
            }
            $current = ['heading' => $trim, 'date' => $m[1], 'start' => $i, 'end' => $i, 'lines' => [$trim]];
            continue;
        }
        if ($current !== null) {
            if (str_starts_with($trim, '## ')) {
                $current['end'] = $i - 1;
                $entries[] = $current;
                $current = null;
            } else {
                $current['lines'][] = $trim;
            }
        }
    }
    if ($current !== null) {
        $current['end'] = $count - 1;
        $entries[] = $current;
    }
    // trim trailing blank lines from each entry
    foreach ($entries as &$e) {
        while (count($e['lines']) > 1 && end($e['lines']) === '') {
            array_pop($e['lines']);
        }
    }
    unset($e);
    return $entries;
}

function ensureDir(string $dir): void
{
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

function todoLog(string $root, string $typeScope, string $text, ?string $sha): int
{
    if (mb_strlen($text) > 160) {
        fwrite(STDERR, 'error: text is ' . mb_strlen($text) . " chars (limit 160)\n");
        return 1;
    }
    if (trim($typeScope) === '') {
        fwrite(STDERR, "error: type(scope) is required\n");
        return 1;
    }
    if ($sha === null || trim($sha) === '') {
        $raw = shell_exec('git -C ' . escapeshellarg($root) . ' rev-parse --short=7 HEAD');
        $sha = trim((string) $raw);
    } else {
        $sha = trim($sha);
    }
    if (!preg_match('/^[0-9a-f]{7,40}$/', $sha)) {
        fwrite(STDERR, "error: sha must be 7-40 lowercase hex chars\n");
        return 1;
    }
    $sha = substr($sha, 0, 7);
    $path = $root . '/CHANGELOG.md';
    if (!is_file($path)) {
        fwrite(STDERR, "error: CHANGELOG.md missing\n");
        return 1;
    }
    $raw = str_replace("\r\n", "\n", file_get_contents($path));
    $lines = explode("\n", rtrim($raw, "\n"));
    $entry = '- ' . date('Y-m-d') . ' · ' . trim($typeScope) . ' · ' . str_replace(["\r", "\n"], ' ', trim($text)) . ' · ' . $sha;
    $entriesIdx = null;
    foreach ($lines as $i => $line) {
        if (trim($line) === '## Entries') {
            $entriesIdx = $i;
            break;
        }
    }
    if ($entriesIdx === null) {
        fwrite(STDERR, "error: CHANGELOG.md has no \"## Entries\" heading\n");
        return 1;
    }
    $insertAt = $entriesIdx + 1;
    while ($insertAt < count($lines) && trim($lines[$insertAt]) === '') {
        $insertAt++;
    }
    array_splice($lines, $insertAt, 0, [$entry]);
    file_put_contents($path, implode("\n", $lines) . "\n");
    echo "added: $entry\n";
    return 0;
}

function rotate(string $root): int
{
    // CHANGELOG: keep newest 60 entries, archive the rest by their own date.
    $path = $root . '/CHANGELOG.md';
    if (is_file($path)) {
        $raw = str_replace("\r\n", "\n", file_get_contents($path));
        $lines = explode("\n", rtrim($raw, "\n"));
        $entriesIdx = null;
        foreach ($lines as $i => $line) {
            if (trim($line) === '## Entries') {
                $entriesIdx = $i;
                break;
            }
        }
        if ($entriesIdx !== null) {
            $entryLines = [];
            $in = false;
            foreach ($lines as $i => $line) {
                $trim = trim($line);
                if ($trim === '## Entries') {
                    $in = true;
                    continue;
                }
                if ($in && str_starts_with($trim, '## ')) {
                    break;
                }
                if ($in && str_starts_with($trim, '- ')) {
                    $entryLines[] = ['idx' => $i, 'text' => $line];
                }
            }
            if (count($entryLines) > 60) {
                $move = array_slice($entryLines, 60);
                $byMonth = [];
                $removeIdx = [];
                foreach ($move as $e) {
                    $removeIdx[$e['idx']] = true;
                    if (preg_match('/^- (\d{4}-\d{2})-\d{2} /u', $e['text'], $m)) {
                        $month = $m[1];
                    } else {
                        $month = date('Y-m');
                    }
                    $byMonth[$month][] = $e['text'];
                }
                ensureDir($root . '/docs/archive/changelog');
                foreach ($byMonth as $month => $entryTexts) {
                    $file = $root . '/docs/archive/changelog/' . $month . '.md';
                    $prefix = is_file($file) ? rtrim(file_get_contents($file), "\n") . "\n" : '';
                    file_put_contents($file, $prefix . implode("\n", $entryTexts) . "\n");
                }
                $kept = [];
                foreach ($lines as $i => $line) {
                    if (!isset($removeIdx[$i])) {
                        $kept[] = $line;
                    }
                }
                // collapse possible double blank lines left behind
                $out = preg_replace("/\n{3,}/", "\n\n", implode("\n", $kept));
                file_put_contents($path, rtrim($out, "\n") . "\n");
                echo 'changelog rotated: ' . count($move) . " entries archived\n";
            } else {
                echo "changelog rotated: 0 entries archived\n";
            }
        }
    }

    // LOG: keep newest 12 entries, archive the rest by their own date.
    $logPath = $root . '/docs/ops/LOG.md';
    if (is_file($logPath)) {
        $raw = str_replace("\r\n", "\n", file_get_contents($logPath));
        $lines = explode("\n", rtrim($raw, "\n"));
        $entries = logEntries($lines);
        if (count($entries) > 12) {
            $move = array_slice($entries, 12);
            $remove = [];
            $byMonth = [];
            foreach ($move as $e) {
                for ($i = $e['start']; $i <= $e['end']; $i++) {
                    $remove[$i] = true;
                }
                $month = substr($e['date'], 0, 7);
                $byMonth[$month][] = implode("\n", $e['lines']);
            }
            ensureDir($root . '/docs/archive/log');
            foreach ($byMonth as $month => $blocks) {
                $file = $root . '/docs/archive/log/' . $month . '.md';
                $prefix = is_file($file) ? rtrim(file_get_contents($file), "\n") . "\n\n" : '';
                file_put_contents($file, $prefix . implode("\n\n", $blocks) . "\n");
            }
            $kept = [];
            foreach ($lines as $i => $line) {
                if (!isset($remove[$i])) {
                    $kept[] = $line;
                }
            }
            file_put_contents($logPath, rtrim(implode("\n", $kept), "\n") . "\n");
            echo 'log rotated: ' . count($move) . " entries archived\n";
        } else {
            echo "log rotated: 0 entries archived\n";
        }
    }
    return 0;
}

function stats(string $root): int
{
    $tracked = trackedMarkdown($root);
    $countedActive = array_values(array_filter($tracked, 'isCountedActiveDoc'));

    $files = [
        'AGENTS.md',
        'README.md',
        'docs/ops/NOW.md',
        'docs/ops/ROADMAP.md',
        'docs/ops/TESTS.md',
        'docs/ops/LOG.md',
        'docs/STATE.md',
        'CHANGELOG.md',
    ];
    foreach ($tracked as $path) {
        if (str_starts_with($path, 'docs/state/') && str_ends_with($path, '.md')) {
            $files[] = $path;
        }
    }
    printf("%-34s %8s %6s\n", 'file', 'bytes', 'lines');
    foreach ($files as $path) {
        $full = $root . '/' . $path;
        if (!is_file($full)) {
            printf("%-34s %8s %6s\n", $path, 'MISSING', '-');
            continue;
        }
        printf("%-34s %8d %6d\n", $path, filesize($full), count(readLines($root, $path)));
    }
    $startBytes = (is_file($root . '/AGENTS.md') ? filesize($root . '/AGENTS.md') : 0)
        + (is_file($root . '/docs/ops/NOW.md') ? filesize($root . '/docs/ops/NOW.md') : 0);
    $limit = (int) (11.5 * KB);
    printf("\nStart-of-session set (AGENTS.md + docs/ops/NOW.md): %d bytes (limit %d) %s\n", $startBytes, $limit, $startBytes <= $limit ? 'OK' : 'OVER');
    printf("Active .md count (excluding archive/validation/plan/ADR/public/scripts): %d (limit 36)\n", count($countedActive));
    return 0;
}

$cmd = $argv[1] ?? '';
switch ($cmd) {
    case 'lint':
        $violations = lint($root);
        if ($violations === []) {
            echo "ops lint: OK\n";
            exit(0);
        }
        foreach ($violations as $violation) {
            echo "VIOLATION: $violation\n";
        }
        echo 'ops lint: ' . count($violations) . " violation(s)\n";
        exit(1);

    case 'log':
        exit(todoLog($root, (string) ($argv[2] ?? ''), (string) ($argv[3] ?? ''), $argv[4] ?? null));

    case 'rotate':
        exit(rotate($root));

    case 'stats':
        exit(stats($root));

    default:
        fwrite(STDERR, "usage: php scripts/ops/ops.php lint|log|rotate|stats\n");
        exit(2);
}
