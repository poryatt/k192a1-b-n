<?php

// Usage: php scripts/refactor/route-verify.php
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$failures = [];

foreach ($app->make('router')->getRoutes() as $route) {
    $action = $route->getActionName();

    if ($action === 'Closure') {
        continue;
    }

    [$class, $method] = array_pad(explode('@', $action, 2), 2, '__invoke');

    if (! class_exists($class) || ! method_exists($class, $method)) {
        $failures[] = "Missing action {$class}@{$method} for route {$route->uri()}";
    }
}

if ($failures !== []) {
    foreach ($failures as $failure) {
        fwrite(STDOUT, $failure."\n");
    }

    exit(1);
}

fwrite(STDOUT, "All route actions resolve.\n");
