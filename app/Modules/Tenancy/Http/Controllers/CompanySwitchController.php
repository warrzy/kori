<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * R-ENT-06 : on ne peut activer qu'une entreprise dont on est membre actif.
 */
final class CompanySwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $uuid = (string) $request->validate(['company' => ['required', 'uuid']])['company'];
        /** @var User $user */
        $user = $request->user();

        /** @var Membership|null $membership */
        $membership = $user->memberships()
            ->where('is_active', true)
            ->whereHas('company', fn ($q) => $q->where('uuid', $uuid))
            ->with('company')
            ->first();

        abort_if($membership === null, 404);

        $user->forceFill(['current_company_id' => $membership->company_id])->save();

        return to_route('dashboard')->with('success', 'Entreprise active : '.$membership->company->name.'.');
    }
}
