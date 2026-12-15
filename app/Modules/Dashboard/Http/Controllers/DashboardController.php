<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Dashboard\Services\DashboardStats;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * SC-01-17 : tableau de bord adapté au rôle (R-ROL-02, R-CAI-05). Mêmes données que GET /api/v1/dashboard.
 */
final class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardStats $stats): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Dashboard', $stats->for($user));
    }
}
