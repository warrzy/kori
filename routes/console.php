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
