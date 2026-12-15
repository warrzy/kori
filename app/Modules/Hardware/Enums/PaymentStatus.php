<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Enums;

/**
 * Statuts d'un paiement électronique. Seul « confirmed » fourni par une validation fiable du
 * prestataire vaut encaissement ; aucune donnée de carte ni code PIN n'est jamais stocké.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Refunded = 'refunded';

    public function isFinal(): bool
    {
        return $this !== self::Pending;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Confirmed => 'Confirmé',
            self::Declined => 'Refusé',
            self::Cancelled => 'Annulé',
            self::Expired => 'Expiré',
            self::Refunded => 'Remboursé',
        };
    }
}
