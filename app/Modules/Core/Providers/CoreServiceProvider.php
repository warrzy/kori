<?php

declare(strict_types=1);

namespace App\Modules\Core\Providers;

use App\Models\User;
use App\Modules\Core\Authorization\Permission;
use App\Modules\Core\Tenancy\CurrentCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Réinitialisé à chaque requête / job (Octane, files d'attente).
        $this->app->scoped(CurrentCompany::class);
    }

    public function boot(): void
    {
        // Une capacité par permission : Gate::allows('company.manage'), middleware can:company.manage.
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $this->app->make(CurrentCompany::class)->can($permission));
        }

        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
