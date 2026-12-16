<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Billing\Models\Plan;
use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Billing\Services\SubscriptionManager;
use App\Modules\Cash\Actions\SaveCashRegister;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Enums\OhadaCountry;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Données de démonstration et de tests de bout en bout.
 * Mot de passe : variable KORI_DEMO_PASSWORD, sinon « Kori2026! » (local et tests uniquement).
 * En recette (VPS), KORI_DEMO_PASSWORD est généré aléatoirement par le script de déploiement.
 */
class DemoSeeder extends Seeder
{
    public const string PASSWORD = 'Kori2026!';

    /** Secret TOTP du Super Admin de démonstration (e2e et développement uniquement, jamais en recette). */
    public const string PLATFORM_ADMIN_TOTP = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    public function run(): void
    {
        Artisan::call('kori:plans:install');
        $this->call(MarketingSiteSeeder::class);
        // Données fictives Burkina Faso — 2 entreprises (SC-01-15 multi-entreprises).
        $ouaga = $this->company('Boutique Kori Ouaga', OhadaCountry::BF, 'BF-OUA-2026-B-00001', 'Avenue Kwame Nkrumah, Ouagadougou');
        $bobo = $this->company('Kori Bobo SARL', OhadaCountry::BF, 'BF-BOB-2026-B-00002', 'Avenue de la Révolution, Bobo-Dioulasso');

        // Abonnements d'essai : offres provisoires (docs/SAAS.md).
        $subscriptions = app(SubscriptionManager::class);
        foreach ([[$ouaga, 'professionnel'], [$bobo, 'decouverte']] as [$company, $code]) {
            if (app(PlanLimits::class)->currentSubscription($company) === null) {
                $subscriptions->startTrial($company, Plan::query()->where('code', $code)->first());
            }
        }

        $owner = $this->member($ouaga, 'Awa Ouédraogo', 'proprietaire@kori.test', Role::Owner);
        $this->member($ouaga, 'Moussa Sawadogo', 'gestionnaire@kori.test', Role::Manager);
        $cashier = $this->member($ouaga, 'Fatou Kaboré', 'caissier@kori.test', Role::Cashier);
        $this->member($ouaga, 'Jean Zongo', 'comptable@kori.test', Role::Accountant);
        $this->member($ouaga, 'Ibrahim Traoré', 'caissier2@kori.test', Role::Cashier);

        // Le propriétaire d'Ouaga est aussi membre de Bobo (SC-01-15).
        $this->member($bobo, 'Awa Ouédraogo', 'proprietaire@kori.test', Role::Owner);
        $this->member($bobo, 'Ousmane Sanou', 'bobo@kori.test', Role::Owner);

        $current = app(CurrentCompany::class);
        $current->runAs($ouaga, function () use ($cashier): void {
            $registers = app(SaveCashRegister::class);
            $principale = $registers->create(['code' => 'CAISSE-01', 'name' => 'Caisse principale', 'account_code' => '5711']);
            $registers->syncCashiers($principale, [$cashier->id]);
            $registers->create(['code' => 'CAISSE-02', 'name' => 'Caisse boutique', 'account_code' => '5712']);
        });
        $current->runAs($bobo, function (): void {
            app(SaveCashRegister::class)->create(['code' => 'BOB-01', 'name' => 'Caisse Bobo', 'account_code' => '571']);
        });

        $owner->forceFill(['current_company_id' => $ouaga->id])->save();

        // Super Admin de démonstration : jamais en recette ni en production (comptes connus).
        if (app()->environment('local', 'e2e', 'testing')) {
            $admin = User::query()->firstOrCreate(['email' => 'superadmin@kori.test'], [
                'name' => 'Administrateur KORI',
                'password' => self::password(),
            ]);
            $admin->forceFill([
                'is_platform_admin' => true,
                'email_verified_at' => now(),
                'two_factor_secret' => self::PLATFORM_ADMIN_TOTP,
                'two_factor_confirmed_at' => now(),
            ])->save();
        }
    }

    public static function password(): string
    {
        $configured = config('kori.demo_password');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        // Défaut connu uniquement en local / tests — jamais en staging/production publique.
        if (app()->environment(['local', 'testing', 'e2e'])) {
            return self::PASSWORD;
        }

        throw new \RuntimeException(
            'KORI_DEMO_PASSWORD requis hors local/testing/e2e (préprod publique : pas de MDP prévisible).'
        );
    }

    private function company(string $name, OhadaCountry $country, string $rccm, string $address): Company
    {
        return Company::query()->firstOrCreate(['name' => $name], [
            'country' => $country,
            'currency' => $country->defaultCurrency(),
            'timezone' => $country->timezone(),
            'rccm' => $rccm,
            'address' => $address,
            'city' => explode(', ', $address)[1] ?? null,
        ]);
    }

    private function member(Company $company, string $name, string $email, Role $role): User
    {
        $user = User::query()->firstOrCreate(['email' => $email], [
            'name' => $name,
            'password' => self::password(),
            'current_company_id' => $company->id,
        ]);
        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Membership::query()->firstOrCreate(
            ['company_id' => $company->id, 'user_id' => $user->id],
            ['role' => $role, 'is_active' => true],
        );

        return $user;
    }
}
