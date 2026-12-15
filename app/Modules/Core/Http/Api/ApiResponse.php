<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Api;

use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

/**
 * Format JSON standard de l'API v1 :
 *   succès     { "data": …, "meta": {…} }
 *   collection { "data": [...], "meta": { "pagination": {...} }, "links": {...} }
 *   erreur     { "message": "…", "code": "…", "errors": {...} }   (voir ApiExceptionRenderer)
 */
final class ApiResponse
{
    public const int DEFAULT_PER_PAGE = 20;

    public const int MAX_PER_PAGE = 100;

    /**
     * @param  array<string, mixed>  $meta
     */
    public static function item(mixed $data, int $status = 200, array $meta = []): JsonResponse
    {
        $payload = ['data' => $data];
        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return new JsonResponse($payload, $status);
    }

    /**
     * @template T
     *
     * @param  LengthAwarePaginator<int, T>  $paginator
     * @param  Closure(T): mixed  $transform
     * @param  array<string, mixed>  $meta
     */
    public static function paginated(LengthAwarePaginator $paginator, Closure $transform, array $meta = []): JsonResponse
    {
        return new JsonResponse([
            'data' => array_map($transform, $paginator->items()),
            'meta' => [
                ...$meta,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    public static function message(string $message, int $status = 200): JsonResponse
    {
        return new JsonResponse(['message' => $message], $status);
    }

    public static function perPage(mixed $requested): int
    {
        $value = is_numeric($requested) ? (int) $requested : self::DEFAULT_PER_PAGE;

        return max(1, min(self::MAX_PER_PAGE, $value));
    }
}
