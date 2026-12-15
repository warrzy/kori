<?php

declare(strict_types=1);

use App\Modules\Integrations\Services\WebhookSigner;

it('signe et vérifie un payload HMAC (R-INT-02)', function () {
    $payload = '{"event":"cash.session.opened"}';
    $secret = 'test-secret-kori';
    $header = WebhookSigner::sign($payload, $secret, 1_700_000_000);

    expect($header)->toStartWith('t=1700000000,v1=')
        ->and(WebhookSigner::verify($payload, $secret, $header, toleranceSeconds: 10_000_000_000))->toBeTrue()
        ->and(WebhookSigner::verify($payload, 'wrong', $header, toleranceSeconds: 10_000_000_000))->toBeFalse();
});
