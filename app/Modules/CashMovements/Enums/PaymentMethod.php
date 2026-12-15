<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case MobileMoney = 'mobile_money';
    case Bank = 'bank';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::MobileMoney => 'Mobile Money',
            self::Bank => 'Banque',
        };
    }

    /** Seules les espèces impactent le solde théorique de session (R-MOV-03). */
    public function affectsCashSessionBalance(): bool
    {
        return $this === self::Cash;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $m) => ['value' => $m->value, 'label' => $m->label()], self::cases());
    }
}
