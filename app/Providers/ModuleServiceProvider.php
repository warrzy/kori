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
            if (! $module['routes']) {
                continue;
            }
            $routes = dirname((string) (new ReflectionClass($module['provider']))->getFileName(), 2).'/routes.php';

            Route::middleware(['web', 'auth', 'company'])->group($routes);
        }
    }

    /**
     * @return list<array{provider: class-string<ServiceProvider>, lot: string, enabled: bool, routes: bool}>
     */
    private function modules(): array
    {
        /** @var array<string, array{provider: class-string<ServiceProvider>, lot: string, enabled: bool, routes: bool}> $modules */
        $modules = config('kori.modules', []);

        return array_values(array_filter($modules, fn (array $m): bool => $m['enabled']));
    }
}
