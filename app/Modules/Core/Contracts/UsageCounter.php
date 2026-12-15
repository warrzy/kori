<?php

declare(strict_types=1);

namespace App\Modules\Core\Contracts;

use App\Modules\Tenancy\Models\Company;

/**
 * Compteur d'usage pour une limite d'offre (tag « kori.usage_counters »).
 * Chaque module compte ce qu'il possède (Cash : caisses ; Tenancy : utilisateurs).
 */
interface UsageCounter
{
    /** Clé de la limite ('users', 'registers', 'establishments', 'storage_mb'). */
    public function limit(): string;

    public function count(Company $company): int;
}
