<?php

declare(strict_types=1);

namespace App\Modules\Core\Tenancy;

use RuntimeException;

final class MissingCompanyContext extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Aucune entreprise active : impossible de lire ou d\'écrire des données métier.');
    }
}
