<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Client MailerLite (campagnes marketing) — indépendant de la messagerie transactionnelle (R-MSG-07).
 * Inactif tant qu'aucune clé API n'est configurée (variable MAILERLITE_API_KEY, jamais versionnée).
 */
final class MailerLiteClient
{
    private const string BASE_URL = 'https://connect.mailerlite.com/api';

    public function enabled(): bool
    {
        return (string) config('kori.marketing.mailerlite_api_key') !== '';
    }

    /**
     * @param  array<string, string>  $fields
     */
    public function subscribe(string $email, array $fields = []): bool
    {
        if (! $this->enabled()) {
            return false;
        }
        $payload = ['email' => $email, 'fields' => $fields, 'status' => 'active'];
        $group = (string) config('kori.marketing.mailerlite_group_id');
        if ($group !== '') {
            $payload['groups'] = [$group];
        }

        return $this->request()->post(self::BASE_URL.'/subscribers', $payload)->successful();
    }

    /** Retrait du consentement : désinscription (le contact n'est pas supprimé, pour conserver la preuve du retrait). */
    public function unsubscribe(string $email): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        return $this->request()->post(self::BASE_URL.'/subscribers', ['email' => $email, 'status' => 'unsubscribed'])->successful();
    }

    private function request(): PendingRequest
    {
        return Http::withToken((string) config('kori.marketing.mailerlite_api_key'))
            ->acceptJson()
            ->timeout(10)
            ->retry(2, 500, throw: false);
    }
}
