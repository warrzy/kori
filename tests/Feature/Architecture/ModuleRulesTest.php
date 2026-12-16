<?php

declare(strict_types=1);

use App\Modules\Core\Tenancy\BelongsToCompany;
use App\Modules\Marketing\Models\SubscriptionIntent;
use App\Modules\Messaging\Models\MailLog;
use App\Modules\Messaging\Models\NotificationPreference;
use App\Modules\Tenancy\Models\Company;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Finder\Finder;

/**
 * Garde-fous d'architecture (CLAUDE.md §2.4, §2.5).
 */
function moduleModels(): array
{
    $models = [];
    // Uniquement les dossiers Models : charger un fichier routes.php ré-enregistrerait ses routes.
    foreach (Finder::create()->files()->in(app_path('Modules'))->path('/\/Models\//')->name('*.php') as $file) {
        $relative = str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
        $class = 'App\\Modules\\'.$relative;
        if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract()) {
            $models[] = $class;
        }
    }

    return $models;
}

it('impose BelongsToCompany à tout modèle portant company_id', function () {
    // Exceptions documentées dans ARCHITECTURE.md (§ Isolation) :
    //  - Company, Membership : définissent l'appartenance ;
    //  - MailLog, NotificationPreference : rattachés à l'utilisateur, company_id facultatif
    //    (e-mails de plateforme), toujours filtrés explicitement par company_id ou user_id ;
    //  - SubscriptionIntent : lead CRM plateforme, company_id renseigné seulement après activation.
    $exceptions = [
        Company::class,
        Membership::class,
        MailLog::class,
        NotificationPreference::class,
        SubscriptionIntent::class,
    ];

    foreach (moduleModels() as $class) {
        /** @var Model $model */
        $model = new $class;
        if (in_array($class, $exceptions, true) || ! Schema::hasColumn($model->getTable(), 'company_id')) {
            continue;
        }

        expect(in_array(BelongsToCompany::class, class_uses_recursive($class), true))
            ->toBeTrue("{$class} doit utiliser BelongsToCompany");
    }
});

it('n\'utilise jamais de colonne flottante pour les montants (R-GEN-02)', function () {
    foreach (['cash_sessions', 'subscription_payments', 'plans'] as $table) {
        foreach (Schema::getColumns($table) as $column) {
            if (str_contains($column['name'], 'amount') || str_contains($column['name'], 'difference') || str_contains($column['name'], 'price')) {
                expect($column['type_name'])->toBeIn(['int8', 'bigint', 'integer'], "{$table}.{$column['name']}");
            }
        }
    }
});

arch('aucun outil de débogage dans le code des modules')
    ->expect('App\\Modules')
    ->not->toUse(['dd', 'dump', 'var_dump', 'ray', 'die']);

arch('typage strict dans tous les modules')
    ->expect('App\\Modules')
    ->toUseStrictTypes();

arch('les actions métier sont finales et immuables')
    ->expect(['App\\Modules\\Cash\\Actions', 'App\\Modules\\Tenancy\\Actions', 'App\\Modules\\Hardware\\Actions'])
    ->toBeFinal()
    ->toBeReadonly();
