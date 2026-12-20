<?php

// Usage: php scripts/refactor/route-snapshot.php [output-file]
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$lines = [];
foreach ($app->make('router')->getRoutes() as $route) {
    $middleware = array_map(static fn ($m) => is_string($m) ? $m : 'closure', $route->middleware());
    foreach ($route->methods() as $method) {
        if ($method === 'HEAD') {
            continue;
        }
        $lines[] = $method.' '.$route->uri().' | '.($route->getName() ?? '-').' | '.implode(',', $middleware);
    }
}
sort($lines, SORT_STRING);
$out = implode("\n", $lines)."\n";

if (isset($argv[1])) {
    file_put_contents($argv[1], $out);
    fwrite(STDOUT, 'Wrote '.count($lines)." routes to {$argv[1]}\n");
} else {
    echo $out;
}
