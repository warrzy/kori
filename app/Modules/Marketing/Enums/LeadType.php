<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Enums;

enum LeadType: string
{
    case Contact = 'contact';
    case Demo = 'demo';
    case Quote = 'quote';
    case Partnership = 'partnership';

    public function label(): string
    {
        return match ($this) {
            self::Contact => 'Contact',
            self::Demo => 'Demande de démonstration',
            self::Quote => 'Demande de devis',
            self::Partnership => 'Partenariat',
        };
    }
}
