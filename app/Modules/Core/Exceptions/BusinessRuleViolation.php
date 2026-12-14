<?php

declare(strict_types=1);

namespace App\Modules\Core\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * Violation d'une règle métier de docs/REGLES.md.
 * Hérite de ValidationException : Inertia l'affiche sous le champ concerné,
 * l'API renvoie un 422 avec le message en français.
 */
final class BusinessRuleViolation extends ValidationException
{
    public string $rule = '';

    public static function of(string $rule, string $field, string $message): self
    {
        $exception = self::withMessages([$field => $message]);
        $exception->rule = $rule;

        return $exception;
    }
}
