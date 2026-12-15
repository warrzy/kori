<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Api;

use Illuminate\Http\JsonResponse;

/**
 * Sert la documentation OpenAPI 3.1 générée (docs/openapi.json, script scripts/openapi.mjs).
 */
final class OpenApiController
{
    public function __invoke(): JsonResponse
    {
        $path = base_path('docs/openapi.json');
        abort_unless(is_file($path), 404);

        return new JsonResponse(json_decode((string) file_get_contents($path), true));
    }
}
