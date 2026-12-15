<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

/**
 * Fonctionnalités activables par offre (R-ABO-04).
 */
enum PlanFeature: string
{
    case AdvancedReports = 'advanced_reports';
    case Api = 'api';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::AdvancedReports => 'Rapports avancés',
            self::Api => 'Accès à l\'API',
            self::Offline => 'Fonctionnement hors connexion',
        };
    }
}
