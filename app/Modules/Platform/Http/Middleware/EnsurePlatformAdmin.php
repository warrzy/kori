<?php

declare(strict_types=1);

namespace App\Modules\Platform\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace /super-admin : comptes « administrateur plateforme » uniquement (R-PLA-01).
 * Un membre d'entreprise, même propriétaire, obtient une 404 (l'espace n'est pas révélé).
 */
final class EnsurePlatformAdmin
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_platform_admin, 404);

        return $next($request);
    }
}
