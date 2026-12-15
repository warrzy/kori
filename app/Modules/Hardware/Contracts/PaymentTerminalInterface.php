<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Contracts;

use App\Modules\Core\Support\Money;
use App\Modules\Hardware\Enums\PaymentStatus;

/**
 * Terminal de paiement / prestataire (carte, Orange Money, Moov Money, Wave, QR…).
 * Un paiement n'est « confirmed » que sur validation fiable du prestataire.
 */
interface PaymentTerminalInterface
{
    /** Démarre un paiement ; renvoie la référence du prestataire. */
    public function request(Money $amount, string $idempotencyKey): string;

    public function status(string $reference): PaymentStatus;

    public function cancel(string $reference): PaymentStatus;

    /** true pour les simulateurs : jamais utilisables en production. */
    public function isSimulated(): bool;
}
