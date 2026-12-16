<?php

declare(strict_types=1);

namespace App\Modules\Billing\Console;

use App\Modules\Billing\Models\Plan;
use Illuminate\Console\Command;

/**
 * Installe les offres provisoires si elles n'existent pas. Idempotent : n'écrase jamais une offre
 * modifiée depuis le Super Admin. Aucun tarif n'est fixé (décision métier en attente).
 *
 * Nomenclature livrée : Découverte / Essentiel / Professionnel / Entreprise
 * (équivalents métier possibles Business≈Professionnel, Premium≈Entreprise — sans renommage forcé).
 */
final class InstallDefaultPlans extends Command
{
    protected $signature = 'kori:plans:install';

    protected $description = 'Installe les offres provisoires (Découverte, Essentiel, Professionnel, Entreprise) sans tarif';

    /**
     * Limites PROVISOIRES, à valider par le métier. null = illimité.
     * Seed optionnel inactif : ne pas publier de nouveaux tarifs sans validation (R-MKT-04 / R-ABO-08).
     *
     * @var list<array<string, mixed>>
     */
    public const array PLANS = [
        ['code' => 'decouverte', 'name' => 'Découverte', 'description' => 'Pour démarrer avec une caisse.', 'trial_days' => 30, 'sort_order' => 1,
            'limits' => ['users' => 3, 'registers' => 1, 'establishments' => 1, 'storage_mb' => 100, 'terminals' => 1],
            'features' => ['advanced_reports' => false, 'api' => true, 'offline' => false]],
        ['code' => 'essentiel', 'name' => 'Essentiel', 'description' => 'Petits commerces avec plusieurs caisses.', 'trial_days' => 14, 'sort_order' => 2,
            'limits' => ['users' => 10, 'registers' => 3, 'establishments' => 1, 'storage_mb' => 1000, 'terminals' => 3],
            'features' => ['advanced_reports' => false, 'api' => true, 'offline' => true]],
        ['code' => 'professionnel', 'name' => 'Professionnel', 'description' => 'Entreprises multi-caisses et rapports avancés.', 'trial_days' => 14, 'sort_order' => 3,
            'limits' => ['users' => 30, 'registers' => 10, 'establishments' => 3, 'storage_mb' => 5000, 'terminals' => 10],
            'features' => ['advanced_reports' => true, 'api' => true, 'offline' => true]],
        ['code' => 'entreprise', 'name' => 'Entreprise', 'description' => 'Réseaux de points de vente, sur devis.', 'trial_days' => 0, 'sort_order' => 4,
            'limits' => ['users' => null, 'registers' => null, 'establishments' => null, 'storage_mb' => null, 'terminals' => null],
            'features' => ['advanced_reports' => true, 'api' => true, 'offline' => true]],
    ];

    public function handle(): int
    {
        $created = 0;
        foreach (self::PLANS as $data) {
            $plan = Plan::query()->firstOrCreate(['code' => $data['code']], $data + ['monthly_price' => null, 'yearly_price' => null, 'is_active' => true, 'is_public' => true]);
            $created += $plan->wasRecentlyCreated ? 1 : 0;
        }
        $this->info($created.' offre(s) créée(s), '.(count(self::PLANS) - $created).' déjà présente(s).');

        return self::SUCCESS;
    }
}
