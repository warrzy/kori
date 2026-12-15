<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Middleware;

use App\Models\User;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Tenancy\Models\Membership;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Résout l'entreprise active de l'utilisateur connecté (R-ENT-01, R-ENT-06, R-ROL-06).
 */
final readonly class EnsureCurrentCompany
{
    public function __construct(private CurrentCompany $current) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User $user */
        $user = $request->user();

        $membership = $user->current_company_id !== null
            ? $user->activeMembershipFor($user->current_company_id)
            : null;

        // Entreprise active invalide (adhésion désactivée…) : bascule sur une autre adhésion active.
        if ($membership === null) {
            /** @var Membership|null $membership */
            $membership = $user->memberships()->where('is_active', true)->orderBy('id')->first();

            if ($membership === null) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'Votre accès a été désactivé. Contactez l\'administrateur de votre entreprise.',
                ]);
            }

            $user->forceFill(['current_company_id' => $membership->company_id])->save();
        }

        $membership->loadMissing('company');
        $this->current->set($membership->company, $membership);

        return $next($request);
    }
}
