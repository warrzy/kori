<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Les jetons de terminal POS (capacité « terminal ») ne donnent accès qu'aux routes /api/v1/terminal/* :
 * ils sont refusés sur toutes les routes destinées aux utilisateurs (R-POS-02).
 */
final class EnsureUserToken
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() instanceof User) {
            return response()->json(['message' => 'Ce jeton n\'est pas un jeton utilisateur.', 'code' => 'forbidden'], 403);
        }

        return $next($request);
    }
}
