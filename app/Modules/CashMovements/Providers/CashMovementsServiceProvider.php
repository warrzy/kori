<?php

declare(strict_types=1);

namespace App\Modules\CashMovements\Providers;

use App\Modules\Cash\Providers\CashServiceProvider;
use App\Modules\CashMovements\Models\CashMovement;
use App\Modules\CashMovements\Models\CashMovementAttachment;
use App\Modules\CashMovements\Models\MovementCategory;
use App\Modules\CashMovements\Models\Party;
use App\Modules\CashMovements\Policies\CashMovementPolicy;
use App\Modules\CashMovements\Services\CashMovementTotals;
use App\Modules\CashMovements\Services\MovementsCashBalanceProvider;
use App\Modules\CashMovements\Services\SessionClosureTotals;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class CashMovementsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // R-SES-04 / R-MOV-03 — contribution espèces au solde théorique sans coupler le module Cash.
        $this->app->singleton(CashMovementTotals::class);
        $this->app->singleton(SessionClosureTotals::class);
        $this->app->singleton(MovementsCashBalanceProvider::class);
        $this->app->tag([MovementsCashBalanceProvider::class], CashServiceProvider::BALANCE_PROVIDERS_TAG);
    }

    public function boot(): void
    {
        Gate::policy(CashMovement::class, CashMovementPolicy::class);

        Route::model('movement', CashMovement::class);
        Route::model('category', MovementCategory::class);
        Route::model('party', Party::class);
        Route::model('attachment', CashMovementAttachment::class);
    }
}
