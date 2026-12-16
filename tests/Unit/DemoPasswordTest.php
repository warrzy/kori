<?php

declare(strict_types=1);

use Database\Seeders\DemoSeeder;

afterEach(function () {
    config(['kori.demo_password' => null]);
    app()->detectEnvironment(fn () => 'testing');
});

it('[R-MKT-09] refuse le mot de passe démo par défaut hors local/testing/e2e', function () {
    config(['kori.demo_password' => null]);
    app()->detectEnvironment(fn () => 'staging');

    expect(fn () => DemoSeeder::password())
        ->toThrow(RuntimeException::class, 'KORI_DEMO_PASSWORD requis');
});

it('[R-MKT-09] utilise KORI_DEMO_PASSWORD quand configuré', function () {
    config(['kori.demo_password' => 'SecretStaging-91fc']);
    app()->detectEnvironment(fn () => 'staging');

    expect(DemoSeeder::password())->toBe('SecretStaging-91fc');
});

it('autorise le défaut connu uniquement en local/testing/e2e', function () {
    config(['kori.demo_password' => null]);
    app()->detectEnvironment(fn () => 'testing');

    expect(DemoSeeder::password())->toBe(DemoSeeder::PASSWORD);
});
