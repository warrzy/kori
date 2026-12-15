<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Api;

use App\Modules\Core\Exceptions\BusinessRuleViolation;
use App\Modules\Core\Exceptions\CompanySuspended;
use App\Modules\Core\Exceptions\PlanLimitReached;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Erreurs JSON de l'API : { message, code, errors? }. Jamais de trace ni de secret hors mode debug.
 */
final class ApiExceptionRenderer
{
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        return match (true) {
            $e instanceof BusinessRuleViolation => self::json($e->getMessage(), 'business_rule', 422, $e->errors(), ['rule' => $e->rule]),
            $e instanceof ValidationException => self::json('Les données envoyées sont invalides.', 'validation_failed', 422, $e->errors()),
            $e instanceof AuthenticationException => self::json('Authentification requise.', 'unauthenticated', 401),
            $e instanceof AuthorizationException => self::json('Action non autorisée.', 'forbidden', 403),
            $e instanceof CompanySuspended => self::json($e->getMessage(), 'company_suspended', 403),
            $e instanceof PlanLimitReached => self::json($e->getMessage(), 'plan_limit_reached', 403, [], ['limit' => $e->limit]),
            $e instanceof ModelNotFoundException => self::json('Ressource introuvable.', 'not_found', 404),
            $e instanceof HttpExceptionInterface => self::fromHttp($e),
            default => self::json(
                app()->hasDebugModeEnabled() ? $e->getMessage() : 'Erreur interne du serveur.',
                'server_error',
                500,
            ),
        };
    }

    private static function fromHttp(HttpExceptionInterface $e): JsonResponse
    {
        $status = $e->getStatusCode();
        [$message, $code] = match ($status) {
            403 => ['Action non autorisée.', 'forbidden'],
            404 => ['Ressource introuvable.', 'not_found'],
            405 => ['Méthode non autorisée.', 'method_not_allowed'],
            409 => [$e->getMessage() ?: 'Conflit.', 'conflict'],
            419 => ['Session expirée.', 'session_expired'],
            429 => ['Trop de requêtes. Réessayez plus tard.', 'too_many_requests'],
            default => [$e->getMessage() ?: 'Erreur.', 'http_'.$status],
        };

        return self::json($message, $code, $status, [], [], $e->getHeaders());
    }

    /**
     * @param  array<string, mixed>  $errors
     * @param  array<string, mixed>  $extra
     * @param  array<string, string>  $headers
     */
    private static function json(string $message, string $code, int $status, array $errors = [], array $extra = [], array $headers = []): JsonResponse
    {
        $payload = ['message' => $message, 'code' => $code, ...$extra];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return new JsonResponse($payload, $status, $headers);
    }
}
