<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

/**
 * Limites configurables d'une offre (R-ABO-03). Valeur null = illimité.
 */
enum PlanLimit: string
{
    case Users = 'users';
    case Registers = 'registers';
    case Establishments = 'establishments';
    case StorageMb = 'storage_mb';
    case Terminals = 'terminals';

    public function label(): string
    {
        return match ($this) {
            self::Users => 'Utilisateurs',
            self::Registers => 'Caisses',
            self::Establishments => 'Établissements',
            self::StorageMb => 'Stockage (Mo)',
            self::Terminals => 'Terminaux de caisse',
        };
    }
}
