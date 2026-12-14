<?php

declare(strict_types=1);

namespace App\Modules\Identity\Listeners;

use App\Models\User;
use App\Modules\Core\Audit\AuditLogger;
use Illuminate\Auth\Events\Login;

/**
 * R-AUD-01 : journalise chaque connexion dans l'entreprise active de l'utilisateur.
 */
final readonly class RecordLogin
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(Login $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        $membership = $user->current_company_id !== null ? $user->activeMembershipFor($user->current_company_id) : null;
        $membership ??= $user->memberships()->where('is_active', true)->orderBy('id')->first();
        if ($membership === null) {
            return;
        }

        $this->audit->log('auth.login', $user, [], $membership->company, $user);
    }
}
