<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Models\User;
use App\Modules\Platform\Models\PlatformAuditLog;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Désigne un administrateur de la plateforme (R-MKT-08, R-PLA-01).
 * Aucune interface web ne permet de s'auto-promouvoir ni de promouvoir un client.
 * Mot de passe : généré aléatoirement à la création, affiché une seule fois (jamais d'argument CLI).
 */
final class MakePlatformAdmin extends Command
{
    protected $signature = 'kori:platform-admin
                            {email? : E-mail du Super Admin}
                            {--name=Administrateur KORI : Nom affiché si création}
                            {--revoke : Retire le rôle administrateur plateforme}
                            {--force : Confirme sans invite (CI / automation)}';

    protected $description = 'Crée ou promeut un administrateur de la plateforme KORI (CLI uniquement, interactif si e-mail omis)';

    public function handle(): int
    {
        $emailArg = $this->argument('email');
        $email = is_string($emailArg) && $emailArg !== ''
            ? mb_strtolower($emailArg)
            : mb_strtolower((string) $this->ask('E-mail du Super Admin'));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('E-mail invalide.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($this->option('revoke')) {
            return $this->revoke($user, $email);
        }

        if ($user === null) {
            return $this->createAdmin($email);
        }

        return $this->promoteExisting($user);
    }

    private function revoke(?User $user, string $email): int
    {
        if ($user === null) {
            $this->error('Compte introuvable : '.$email);

            return self::FAILURE;
        }

        if (! $user->is_platform_admin) {
            $this->warn($email.' n\'est pas administrateur plateforme.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Retirer le rôle Super Admin de '.$email.' ?', false)) {
            $this->warn('Annulé.');

            return self::FAILURE;
        }

        $user->forceFill(['is_platform_admin' => false])->save();
        $this->audit('platform.admin_revoked', $user);
        $this->info('Rôle administrateur plateforme retiré.');

        return self::SUCCESS;
    }

    private function createAdmin(string $email): int
    {
        $name = (string) $this->option('name');
        if ($this->input->isInteractive() && $this->argument('email') === null) {
            $name = (string) $this->ask('Nom affiché', $name);
        }

        if (! $this->option('force') && ! $this->confirm('Créer le compte Super Admin '.$email.' ?', true)) {
            $this->warn('Annulé.');

            return self::FAILURE;
        }

        // Mot de passe aléatoire — jamais fourni en argument CLI ni figé dans le dépôt (R-MKT-08).
        $password = Str::password(24);
        $user = User::query()->create([
            'name' => $name !== '' ? $name : 'Administrateur KORI',
            'email' => $email,
            'password' => $password,
        ]);
        $user->forceFill([
            'email_verified_at' => now(),
            'is_platform_admin' => true,
        ])->save();

        $this->audit('platform.admin_created', $user);
        $this->warn('Compte créé. Mot de passe initial (affiché une seule fois) : '.$password);
        $this->info($email.' est administrateur de la plateforme. La double authentification sera demandée à la première connexion à /super-admin.');

        return self::SUCCESS;
    }

    private function promoteExisting(User $user): int
    {
        if ($user->is_platform_admin) {
            $this->info($user->email.' est déjà administrateur plateforme.');

            return self::SUCCESS;
        }

        $memberships = Membership::query()->where('user_id', $user->id)->where('is_active', true)->count();
        if ($memberships > 0) {
            $this->warn(sprintf(
                'Attention : %s est déjà membre de %d entreprise(s) cliente(s). La promotion Super Admin est réservée à l\'équipe plateforme (pas de promotion client arbitraire).',
                $user->email,
                $memberships,
            ));
            if (! $this->option('force') && ! $this->confirm('Confirmer la promotion malgré les appartenances clientes ?', false)) {
                $this->warn('Promotion annulée — utilisez --force uniquement si l\'opérateur plateforme l\'exige.');

                return self::FAILURE;
            }
        } elseif (! $this->option('force') && ! $this->confirm('Promouvoir '.$user->email.' en Super Admin ?', true)) {
            $this->warn('Annulé.');

            return self::FAILURE;
        }

        $user->forceFill(['is_platform_admin' => true])->save();
        $this->audit('platform.admin_promoted', $user, ['memberships' => $memberships]);
        $this->info($user->email.' est administrateur de la plateforme. La double authentification sera demandée à la première connexion à /super-admin.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function audit(string $action, User $user, array $properties = []): void
    {
        PlatformAuditLog::query()->create([
            'user_id' => null,
            'action' => $action,
            'subject_type' => $user->getMorphClass(),
            'subject_id' => $user->getKey(),
            'subject_label' => $user->email,
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => null,
            'user_agent' => 'cli:kori:platform-admin',
        ]);
    }
}
