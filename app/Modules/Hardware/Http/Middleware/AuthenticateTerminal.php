<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Http\Middleware;

use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Hardware\Models\PosTerminal;
use App\Modules\Tenancy\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Routes /api/v1/terminal/* : jeton Sanctum d'un terminal actif (capacité « terminal »), entreprise active.
 */
final readonly class AuthenticateTerminal
{
    public function __construct(private CurrentCompany $current) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Résolution via le jeton : Request::user() est typé User|null (guard web), pas PosTerminal.
        $accessToken = PersonalAccessToken::findToken((string) $request->bearerToken());
        if ($accessToken === null) {
            return response()->json(['message' => 'Jeton de terminal requis.', 'code' => 'unauthenticated'], 401);
        }

        $terminal = $accessToken->tokenable;
        if (! $terminal instanceof PosTerminal || ! $accessToken->can(PosTerminal::TOKEN_ABILITY)) {
            return response()->json(['message' => 'Jeton de terminal requis.', 'code' => 'unauthenticated'], 401);
        }
        if ($terminal->status !== PosTerminal::STATUS_ACTIVE) {
            return response()->json(['message' => 'Ce terminal est '.($terminal->status === PosTerminal::STATUS_REVOKED ? 'révoqué' : 'suspendu').'.', 'code' => 'terminal_'.$terminal->status], 403);
        }

        $company = Company::query()->findOrFail($terminal->company_id);
        if ($company->isSuspended()) {
            return response()->json(['message' => 'L\'entreprise est suspendue.', 'code' => 'company_suspended'], 423);
        }
        $this->current->set($company);
        $accessToken->forceFill(['last_used_at' => now()])->save();

        return $next($request);
    }
}
