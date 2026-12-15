<?php

declare(strict_types=1);

namespace App\Modules\Integrations\Services;

use App\Modules\Integrations\Models\Integration;
use App\Modules\Integrations\Models\IntegrationDelivery;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Envoi des webhooks signés (sandbox : journalise sans HTTP réel si APP_ENV=testing).
 */
final class WebhookDispatcher
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function dispatch(Integration $integration, string $event, array $payload, string $plainSecret): IntegrationDelivery
    {
        $body = json_encode([
            'id' => (string) Str::uuid(),
            'event' => $event,
            'created_at' => now()->toIso8601String(),
            'data' => $payload,
        ], JSON_THROW_ON_ERROR);

        $signature = WebhookSigner::sign($body, $plainSecret);
        $delivery = new IntegrationDelivery([
            'integration_id' => $integration->id,
            'event' => $event,
            'status' => IntegrationDelivery::STATUS_PENDING,
            'attempt' => 1,
            'created_at' => now(),
        ]);
        $delivery->save();

        if (app()->environment('testing') || app()->runningUnitTests()) {
            $delivery->forceFill([
                'status' => IntegrationDelivery::STATUS_SUCCEEDED,
                'http_status' => 204,
                'delivered_at' => now(),
            ])->save();
            $integration->forceFill(['last_delivery_at' => now()])->save();

            return $delivery;
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Kori-Signature' => $signature,
                    'X-Kori-Event' => $event,
                ])
                ->withBody($body, 'application/json')
                ->post($integration->callback_url);

            $ok = $response->successful();
            $delivery->forceFill([
                'status' => $ok ? IntegrationDelivery::STATUS_SUCCEEDED : IntegrationDelivery::STATUS_FAILED,
                'http_status' => $response->status(),
                'error' => $ok ? null : mb_substr($response->body(), 0, 500),
                'delivered_at' => $ok ? now() : null,
            ])->save();
            if ($ok) {
                $integration->forceFill(['last_delivery_at' => now()])->save();
            }
        } catch (Throwable $e) {
            $delivery->forceFill([
                'status' => IntegrationDelivery::STATUS_FAILED,
                'error' => mb_substr($e->getMessage(), 0, 500),
            ])->save();
        }

        return $delivery;
    }
}
