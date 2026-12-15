<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services;

/**
 * Signature HMAC-SHA256 des webhooks sortants (R-INT-02).
 * En-tête : X-Kori-Signature: t=<unix>,v1=<hex>
 */
final class WebhookSigner
{
    public static function sign(string $payload, string $secret, ?int $timestamp = null): string
    {
        $t = $timestamp ?? time();
        $v1 = hash_hmac('sha256', $t.'.'.$payload, $secret);

        return 't='.$t.',v1='.$v1;
    }

    public static function verify(string $payload, string $secret, string $header, int $toleranceSeconds = 300): bool
    {
        if (! preg_match('/t=(\d+),v1=([a-f0-9]{64})/', $header, $m)) {
            return false;
        }
        $t = (int) $m[1];
        if (abs(time() - $t) > $toleranceSeconds) {
            return false;
        }
        $expected = hash_hmac('sha256', $t.'.'.$payload, $secret);

        return hash_equals($expected, $m[2]);
    }
}
