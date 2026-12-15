<?php

declare(strict_types=1);

namespace App\Modules\Core\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * L'entreprise est suspendue par la plateforme (abonnement, décision administrative).
 */
final class CompanySuspended extends AccessDeniedHttpException
{
    public function __construct()
    {
        parent::__construct('Votre entreprise est suspendue. Contactez le support KORI.');
    }
}
