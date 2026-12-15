<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Suspended = 'suspended';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Trialing => 'Essai',
            self::Active => 'Actif',
            self::PastDue => 'Paiement en attente',
            self::Suspended => 'Suspendu',
            self::Expired => 'Expiré',
            self::Cancelled => 'Résilié',
        };
    }

    /** Statuts « courants » (R-ABO-01, index unique partiel). */
    public function isCurrent(): bool
    {
        return in_array($this, [self::Trialing, self::Active, self::PastDue, self::Suspended], true);
    }

    /**
     * @return list<string>
     */
    public static function currentValues(): array
    {
        return array_values(array_map(fn (self $s) => $s->value, array_filter(self::cases(), fn (self $s) => $s->isCurrent())));
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
