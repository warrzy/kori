<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Dashboard\Services\DashboardStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DashboardApiController extends Controller
{
    public function __invoke(Request $request, DashboardStats $stats): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::item($stats->for($user));
    }
}
