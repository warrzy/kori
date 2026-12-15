<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Cash\Actions\SaveCashRegister;
use App\Modules\Core\Authorization\Role;
use App\Modules\Core\Enums\OhadaCountry;
use App\Modules\Core\Tenancy\CurrentCompany;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration et de tests de bout en bout.
 * Mot de passe : variable KORI_DEMO_PASSWORD, sinon « Kori2026! » (local et tests uniquement).
 * En recette (VPS), KORI_DEMO_PASSWORD est généré aléatoirement par le script de déploiement.
 */
class DemoSeeder extends Seeder
{
    public const string PASSWORD = 'Kori2026!';

    public function run(): void
    {
        $abidjan = $this->company('Boutique Kori Abidjan', OhadaCountry::CI, 'CI-ABJ-2026-B-00001', 'Plateau, Abidjan');
        $dakar = $this->company('Kori Dakar SARL', OhadaCountry::SN, 'SN-DKR-2026-B-00002', 'Plateau, Dakar');

        $owner = $this->member($abidjan, 'Awa Koné', 'proprietaire@kori.test', Role::Owner);
        $this->member($abidjan, 'Moussa Traoré', 'gestionnaire@kori.test', Role::Manager);
        $cashier = $this->member($abidjan, 'Fatou Diallo', 'caissier@kori.test', Role::Cashier);
        $this->member($abidjan, 'Jean Kouassi', 'comptable@kori.test', Role::Accountant);
        $this->member($abidjan, 'Ibrahim Sanogo', 'caissier2@kori.test', Role::Cashier);

        // Le propriétaire d'Abidjan est aussi membre de Dakar (SC-01-15).
        $this->member($dakar, 'Awa Koné', 'proprietaire@kori.test', Role::Owner);
        $this->member($dakar, 'Ousmane Ndiaye', 'dakar@kori.test', Role::Owner);

        $current = app(CurrentCompany::class);
        $current->runAs($abidjan, function () use ($cashier): void {
            $registers = app(SaveCashRegister::class);
            $principale = $registers->create(['code' => 'CAISSE-01', 'name' => 'Caisse principale', 'account_code' => '5711']);
            $registers->syncCashiers($principale, [$cashier->id]);
            $registers->create(['code' => 'CAISSE-02', 'name' => 'Caisse boutique', 'account_code' => '5712']);
        });
        $current->runAs($dakar, function (): void {
            app(SaveCashRegister::class)->create(['code' => 'DKR-01', 'name' => 'Caisse Dakar', 'account_code' => '571']);
        });

        $owner->forceFill(['current_company_id' => $abidjan->id])->save();
    }

    public static function password(): string
    {
        $configured = config('kori.demo_password');

        return is_string($configured) && $configured !== '' ? $configured : self::PASSWORD;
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

        Membership::query()->firstOrCreate(
            ['company_id' => $company->id, 'user_id' => $user->id],
            ['role' => $role, 'is_active' => true],
        );

        return $user;
    }
}
