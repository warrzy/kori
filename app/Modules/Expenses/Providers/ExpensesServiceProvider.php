<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Providers;

use App\Modules\Expenses\Models\Document;
use App\Modules\Expenses\Models\ExpenseRequest;
use App\Modules\Expenses\Policies\ExpenseRequestPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class ExpensesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(ExpenseRequest::class, ExpenseRequestPolicy::class);

        Route::model('expenseRequest', ExpenseRequest::class);
        Route::model('document', Document::class);
    }
}
