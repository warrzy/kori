<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Enregistre les modules déclarés dans config/kori.php et charge leurs routes.
 */
final class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach ($this->modules() as $module) {
            $this->app->register($module['provider']);
        }
    }

    public function boot(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        foreach ($this->modules() as $module) {
            $dir = dirname((string) (new ReflectionClass($module['provider']))->getFileName(), 2);

            if ($module['routes'] && is_file($dir.'/routes.php')) {
                Route::middleware(['web', 'auth', 'company'])->group($dir.'/routes.php');
            }

            // API v1 des modules métier (R-API-01) : jeton Sanctum, entreprise X-Company, offre avec API.
            if ($module['name'] !== 'identity' && is_file($dir.'/api.php')) {
                Route::prefix('api/v1')
                    ->middleware(['api', 'auth:sanctum', 'user.token', 'company', 'plan.feature:api'])
                    ->group($dir.'/api.php');
            }
        }
    }

    /**
     * @return list<array{name: string, provider: class-string<ServiceProvider>, lot: string, enabled: bool, routes: bool}>
     */
    private function modules(): array
    {
        /** @var array<string, array{provider: class-string<ServiceProvider>, lot: string, enabled: bool, routes: bool}> $modules */
        $modules = config('kori.modules', []);

        $list = [];
        foreach ($modules as $name => $module) {
            if ($module['enabled']) {
                $list[] = ['name' => (string) $name, ...$module];
            }
        }

        return $list;
    }
}
