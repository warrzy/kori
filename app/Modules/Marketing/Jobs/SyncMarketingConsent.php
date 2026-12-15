<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Jobs;

use App\Models\User;
use App\Modules\Marketing\Services\MailerLiteClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Synchronise le consentement marketing avec MailerLite (file d'attente, 3 tentatives).
 */
final class SyncMarketingConsent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $userId) {}

    public function handle(MailerLiteClient $client): void
    {
        $user = User::query()->find($this->userId);
        if ($user === null || ! $client->enabled()) {
            return;
        }

        $user->marketing_consent_at !== null
            ? $client->subscribe($user->email, ['name' => $user->name])
            : $client->unsubscribe($user->email);
    }
}
