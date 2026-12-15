<?php

declare(strict_types=1);

use App\Modules\CashMovements\Http\Controllers\CashMovementController;
use App\Modules\CashMovements\Http\Controllers\CashTransferController;
use App\Modules\CashMovements\Http\Controllers\MovementCategoryController;
use App\Modules\CashMovements\Http\Controllers\PartyController;
use Illuminate\Support\Facades\Route;

// Chargé dans le groupe web + auth + company (ModuleServiceProvider).

Route::get('/mouvements', [CashMovementController::class, 'index'])->name('cash.movements.index');
Route::get('/mouvements/nouveau', [CashMovementController::class, 'create'])->name('cash.movements.create');
Route::post('/mouvements', [CashMovementController::class, 'store'])->name('cash.movements.store');
Route::get('/mouvements/export', [CashMovementController::class, 'export'])->name('cash.movements.export');
Route::get('/brouillard', [CashMovementController::class, 'brouillard'])->name('cash.movements.brouillard');

Route::get('/mouvements/transfert', [CashTransferController::class, 'create'])->name('cash.transfers.create');
Route::post('/mouvements/transfert', [CashTransferController::class, 'store'])->name('cash.transfers.store');

Route::get('/mouvements/{movement}', [CashMovementController::class, 'show'])->name('cash.movements.show');
Route::post('/mouvements/{movement}/contre-passation', [CashMovementController::class, 'reverse'])->name('cash.movements.reverse');
Route::get('/mouvements/{movement}/bon.pdf', [CashMovementController::class, 'voucher'])->name('cash.movements.voucher');
Route::get('/mouvements/{movement}/justificatifs/{attachment}', [CashMovementController::class, 'downloadAttachment'])
    ->name('cash.movements.attachment');

Route::get('/categories-mouvements', [MovementCategoryController::class, 'index'])->name('cash.categories.index');
Route::post('/categories-mouvements', [MovementCategoryController::class, 'store'])->name('cash.categories.store');
Route::put('/categories-mouvements/{category}', [MovementCategoryController::class, 'update'])->name('cash.categories.update');

Route::get('/tiers', [PartyController::class, 'index'])->name('cash.parties.index');
Route::post('/tiers', [PartyController::class, 'store'])->name('cash.parties.store');
Route::put('/tiers/{party}', [PartyController::class, 'update'])->name('cash.parties.update');
