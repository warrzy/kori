<?php

declare(strict_types=1);

namespace App\Modules\Core\Contracts;

use App\Modules\Tenancy\Models\Company;

/**
 * Un module qui enregistre des montants dans la devise de l'entreprise peut
 * interdire le changement de devise (R-ENT-04). Tag : « kori.currency_guards ».
 */
interface CurrencyChangeGuard
{
    public function blocksCurrencyChange(Company $company): bool;
}
