<?php

declare(strict_types=1);

use App\Modules\Sales\Http\Controllers\SaleController;
use Illuminate\Support\Facades\Route;

Route::get('/ventes', [SaleController::class, 'index'])->name('sales.invoices.index');
Route::get('/ventes/nouvelle', [SaleController::class, 'create'])->name('sales.invoices.create');
Route::post('/ventes', [SaleController::class, 'store'])->name('sales.invoices.store');
Route::get('/ventes/{sale}', [SaleController::class, 'show'])->name('sales.invoices.show');
Route::get('/ventes/{sale}/modifier', [SaleController::class, 'edit'])->name('sales.invoices.edit');
Route::put('/ventes/{sale}', [SaleController::class, 'update'])->name('sales.invoices.update');
Route::post('/ventes/{sale}/finalisation', [SaleController::class, 'finalize'])->name('sales.invoices.finalize');
