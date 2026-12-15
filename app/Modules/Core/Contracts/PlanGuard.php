<?php

declare(strict_types=1);

namespace App\Modules\Core\Contracts;

use App\Modules\Tenancy\Models\Company;

/**
 * Contrôle des limites et fonctionnalités de l'offre (R-ABO-03, R-ABO-04).
 * Implémenté par le module Billing ; utilisé par les modules métier sans dépendre de ses tables.
 */
interface PlanGuard
{
    /**
     * Lève PlanLimitReached si l'ajout d'un élément dépasse la limite $limit ('users', 'registers'…).
     */
    public function assertCanAdd(Company $company, string $limit, string $field): void;

    /** Fonctionnalité incluse dans l'offre ('api', 'offline', 'advanced_reports'). */
    public function allows(Company $company, string $feature): bool;
}
