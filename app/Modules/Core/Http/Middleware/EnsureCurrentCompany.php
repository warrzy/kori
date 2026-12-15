<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Middleware;

use App\Models\User;
use App\Modules\Core\Exceptions\CompanySuspended;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Tenancy\Models\Membership;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Résout l'entreprise active de l'utilisateur connecté (R-ENT-01, R-ENT-06, R-ROL-06).
 *
 * - Web : entreprise mémorisée dans users.current_company_id.
 * - API : en-tête « X-Company: <uuid> » (sans effet de bord), sinon l'entreprise mémorisée.
 * - Entreprise suspendue (R-ABO-05) : accès bloqué sauf changement d'entreprise et profil.
 */
final readonly class EnsureCurrentCompany
{
    /** Routes accessibles même quand l'entreprise active est suspendue. */
    private const array ALLOWED_WHEN_SUSPENDED = ['company.switch', 'profile.edit', 'profile.update', 'profile.password'];

    public function __construct(private CurrentCompany $current) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User $user */
        $user = $request->user();
        $isApi = $request->is('api/*');

        $requested = $isApi ? $request->header('X-Company') : null;
        if (is_string($requested) && $requested !== '') {
            /** @var Membership|null $membership */
            $membership = $user->memberships()->where('is_active', true)
                ->whereHas('company', fn ($q) => $q->where('uuid', $requested))
                ->first();
            abort_if($membership === null, 404, 'Entreprise introuvable.');
        } else {
            $membership = $user->current_company_id !== null
                ? $user->activeMembershipFor($user->current_company_id)
                : null;

            // Entreprise active invalide (adhésion désactivée…) : bascule sur une autre adhésion active.
            if ($membership === null) {
                /** @var Membership|null $membership */
                $membership = $user->memberships()->where('is_active', true)->orderBy('id')->first();

                if ($membership === null) {
                    return $this->withoutCompany($request, $user, $isApi);
                }

                $user->forceFill(['current_company_id' => $membership->company_id])->save();
            }
        }

        $membership->loadMissing('company');
        $this->current->set($membership->company, $membership);

        if ($membership->company->isSuspended() && ! in_array($request->route()?->getName(), self::ALLOWED_WHEN_SUSPENDED, true)) {
            if ($isApi) {
                throw new CompanySuspended;
            }

            return Inertia::render('Company/Suspended', [
                'reason' => $membership->company->suspension_reason,
            ])->toResponse($request)->setStatusCode(423);
        }

        return $next($request);
    }

    private function withoutCompany(Request $request, User $user, bool $isApi): Response
    {
        // Un administrateur de la plateforme n'est pas forcément membre d'une entreprise.
        if ($user->is_platform_admin) {
            return $isApi
                ? response()->json(['message' => 'Aucune entreprise associée à ce compte.', 'code' => 'no_company'], 403)
                : redirect()->route('platform.dashboard');
        }

        if ($isApi) {
            return response()->json(['message' => 'Votre accès a été désactivé.', 'code' => 'access_revoked'], 403);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => 'Votre accès a été désactivé. Contactez l\'administrateur de votre entreprise.',
        ]);
    }
}
