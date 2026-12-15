<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Enums;

/**
 * Résultat d'une commande matérielle. « uncertain » = l'appareil n'a pas confirmé :
 * la commande ne doit pas être rejouée automatiquement (risque de double exécution).
 */
enum HardwareStatus: string
{
    case Ok = 'ok';
    case Failed = 'failed';
    case Uncertain = 'uncertain';
    case Unsupported = 'unsupported';

    public function label(): string
    {
        return match ($this) {
            self::Ok => 'Effectué',
            self::Failed => 'Échec',
            self::Uncertain => 'Résultat incertain',
            self::Unsupported => 'Non pris en charge',
        };
    }
}
