<?php

declare(strict_types=1);

/**
 * Préflight session e2e — bootstrap Laravel (pas PsySH/tinker).
 * Usage (dans kori-e2e-server) : php /var/www/kori/deploy/e2e-session-preflight.php
 */

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo json_encode([
    'db' => (string) config('database.connections.'.config('database.default').'.database'),
    'url' => (string) config('app.url'),
    'secure' => (bool) config('session.secure'),
    'domain' => config('session.domain'),
    'driver' => (string) config('session.driver'),
], JSON_UNESCAPED_SLASHES);

echo "\n";
