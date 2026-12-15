<?php

declare(strict_types=1);

namespace App\Modules\Core\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * Limite de l'offre atteinte (R-ABO-03). Hérite de ValidationException pour s'afficher
 * sous le formulaire côté web ; l'API la rend en 403 « plan_limit_reached ».
 */
final class PlanLimitReached extends ValidationException
{
    public string $limit = '';

    public static function for(string $limit, string $field, string $message): self
    {
        $e = self::withMessages([$field => $message]);
        $e->limit = $limit;

        return $e;
    }
}
