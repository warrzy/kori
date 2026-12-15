<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Middleware;

use App\Modules\Core\Contracts\PlanGuard;
use App\Modules\Core\Tenancy\CurrentCompany;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fonctionnalité incluse dans l'offre de l'entreprise active (R-ABO-04). Usage : plan.feature:api
 */
final readonly class EnsurePlanFeature
{
    public function __construct(private CurrentCompany $current, private PlanGuard $plans) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $company = $this->current->get();
        if ($company !== null && ! $this->plans->allows($company, $feature)) {
            $message = 'Cette fonctionnalité n\'est pas incluse dans votre offre.';

            return $request->is('api/*')
                ? new JsonResponse(['message' => $message, 'code' => 'plan_feature_unavailable', 'feature' => $feature], 403)
                : abort(403, $message);
        }

        return $next($request);
    }
}
