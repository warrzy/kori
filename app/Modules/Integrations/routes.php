<?php

declare(strict_types=1);

use App\Modules\Integrations\Http\Controllers\IntegrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin/integrations')->name('integrations.')->group(function (): void {
    Route::get('/', [IntegrationController::class, 'index'])->name('index');
    Route::post('/', [IntegrationController::class, 'store'])->name('store');
    Route::post('/{integration}/rotation', [IntegrationController::class, 'rotate'])->name('rotate');
    Route::patch('/{integration}/statut', [IntegrationController::class, 'toggle'])->name('toggle');
    Route::post('/{integration}/test', [IntegrationController::class, 'test'])->name('test');
});
