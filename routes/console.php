<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

/*
 * Réinitialise la base de tests de bout en bout (Playwright).
 * Refuse de s'exécuter ailleurs que sur une base dont le nom se termine par « _e2e ».
 */
Artisan::command('kori:e2e-reset', function (): int {
    $database = (string) config('database.connections.'.config('database.default').'.database');

    if (app()->isProduction() || ! str_ends_with($database, '_e2e')) {
        $this->error('Refusé : kori:e2e-reset ne s\'exécute que sur une base *_e2e hors production (base actuelle : '.$database.').');

        return 1;
    }

    $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
    $this->info('Base e2e prête : '.$database);

    return 0;
})->purpose('Réinitialise la base de tests e2e avec les données de démonstration');

/*
 * Dump JSON de l’isolation session/URL/base du serveur Playwright (HTTP, kori_e2e).
 * Remplace tinker/php -r : bootstrap Laravel garanti, sortie machine-lisible pour deploy/lib.sh.
 */
Artisan::command('kori:e2e-preflight', function (): int {
    $payload = [
        'db' => (string) config('database.connections.'.config('database.default').'.database'),
        'url' => (string) config('app.url'),
        'secure' => (bool) config('session.secure'),
        'domain' => config('session.domain'),
        'driver' => (string) config('session.driver'),
        'env' => (string) app()->environment(),
    ];

    // Une seule ligne JSON (pas de décorateurs) pour grep ^\{ côté bash.
    $this->line(json_encode($payload, JSON_UNESCAPED_SLASHES));

    $ok = $payload['db'] === 'kori_e2e'
        && $payload['url'] === 'http://kori-e2e-server:8000'
        && $payload['secure'] === false;

    return $ok ? 0 : 1;
})->purpose('Vérifie l\'isolation session/URL/base du serveur e2e Playwright');
