<?php

declare(strict_types=1);

namespace App\Modules\Platform\Console;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Désigne un administrateur de la plateforme (aucune interface ne permet de s'auto-promouvoir).
 */
final class MakePlatformAdmin extends Command
{
    protected $signature = 'kori:platform-admin {email? : E-mail du Super Admin} {--name=Administrateur KORI} {--revoke : Retire le rôle}';

    protected $description = 'Crée ou promeut un administrateur de la plateforme KORI (interactif si e-mail omis)';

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
            if ($user === null) {
                $this->error('Compte introuvable.');

                return self::FAILURE;
            }
            $user->forceFill(['is_platform_admin' => false])->save();
            $this->info('Rôle administrateur plateforme retiré.');

            return self::SUCCESS;
        }

        if ($user === null) {
            $name = (string) $this->option('name');
            if ($this->input->isInteractive() && $this->argument('email') === null) {
                $name = (string) $this->ask('Nom affiché', $name);
            }
            $password = Str::password(20);
            $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $this->warn('Compte créé. Mot de passe initial (affiché une seule fois) : '.$password);
        }
        $user->forceFill(['is_platform_admin' => true])->save();
        $this->info($email.' est administrateur de la plateforme. La double authentification sera demandée à la première connexion à /super-admin.');

        return self::SUCCESS;
    }
}
