<?php

declare(strict_types=1);
use App\Modules\Audit\Providers\AuditServiceProvider;
use App\Modules\Cash\Providers\CashServiceProvider;
use App\Modules\Core\Providers\CoreServiceProvider;
use App\Modules\Dashboard\Providers\DashboardServiceProvider;
use App\Modules\Identity\Providers\IdentityServiceProvider;
use App\Modules\Tenancy\Providers\TenancyServiceProvider;

/*
|--------------------------------------------------------------------------
| Registre des modules KORI
|--------------------------------------------------------------------------
| Chaque module actif voit son ServiceProvider enregistré et son fichier
| routes.php chargé dans le groupe « web + auth + company ».
| LOT 12 : l'activation sera pilotée par l'abonnement de l'entreprise.
*/

return [
    'modules' => [
        'core' => ['provider' => CoreServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => false],
        'identity' => ['provider' => IdentityServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => false],
        'tenancy' => ['provider' => TenancyServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => true],
        'cash' => ['provider' => CashServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => true],
        'dashboard' => ['provider' => DashboardServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => true],
        'audit' => ['provider' => AuditServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => true],
        // 'cash_movements' => LOT 02, 'sales' => LOT 04, 'mobile_money' => LOT 07, 'accounting' => LOT 09, 'sync' => LOT 11
    ],

    // Mot de passe des comptes de démonstration (généré aléatoirement en recette).
    'demo_password' => env('KORI_DEMO_PASSWORD'),

    // Fuseau d'affichage par défaut (R-GEN-04).
    'default_timezone' => 'Africa/Abidjan',
];
