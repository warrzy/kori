<?php

declare(strict_types=1);

use Illuminate\Support\Facades\URL;

/**
 * Préprod : Nginx hôte termine le TLS et envoie X-Forwarded-*.
 * Laravel doit exposer https / Host correct (Ziggy, redirections, cookies sécurisés).
 */
it('détecte HTTPS et le Host derrière un proxy de confiance', function () {
    config(['app.url' => 'https://preprod.koricaisse.com']);

    $response = $this->withServerVariables([
        'REMOTE_ADDR' => '127.0.0.1',
    ])->withHeaders([
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'preprod.koricaisse.com',
        'X-Forwarded-Port' => '443',
        'X-Forwarded-For' => '203.0.113.10',
    ])->get('/connexion');

    $response->assertOk();

    $request = request();
    expect($request->getScheme())->toBe('https')
        ->and($request->getHost())->toBe('preprod.koricaisse.com')
        ->and($request->isSecure())->toBeTrue();
});

it('génère des URL https lorsque APP_URL est en https', function () {
    // Simule le boot préprod : root URL + forceScheme (AppServiceProvider).
    URL::forceRootUrl('https://preprod.koricaisse.com');
    URL::forceScheme('https');

    expect(url('/connexion'))->toBe('https://preprod.koricaisse.com/connexion');
});
