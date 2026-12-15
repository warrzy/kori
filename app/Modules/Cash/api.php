<?php

declare(strict_types=1);

use App\Modules\Cash\Http\Controllers\Api\CashRegisterApiController;
use App\Modules\Cash\Http\Controllers\Api\CashSessionApiController;
use Illuminate\Support\Facades\Route;

// /api/v1 — chargé par ModuleServiceProvider (auth:sanctum + company + plan.feature:api).

Route::get('/cash-registers', [CashRegisterApiController::class, 'index'])->name('api.cash.registers.index');
Route::post('/cash-registers', [CashRegisterApiController::class, 'store'])->middleware('idempotent')->name('api.cash.registers.store');
Route::get('/cash-registers/{register}', [CashRegisterApiController::class, 'show'])->name('api.cash.registers.show');
Route::put('/cash-registers/{register}', [CashRegisterApiController::class, 'update'])->name('api.cash.registers.update');
Route::patch('/cash-registers/{register}/status', [CashRegisterApiController::class, 'status'])->name('api.cash.registers.status');
Route::post('/cash-registers/{register}/sessions', [CashSessionApiController::class, 'open'])->middleware('idempotent')->name('api.cash.sessions.open');

Route::get('/cash-sessions', [CashSessionApiController::class, 'index'])->name('api.cash.sessions.index');
Route::get('/cash-sessions/{session}', [CashSessionApiController::class, 'show'])->name('api.cash.sessions.show');
Route::post('/cash-sessions/{session}/close', [CashSessionApiController::class, 'close'])->middleware('idempotent')->name('api.cash.sessions.close');
Route::post('/cash-sessions/{session}/validate', [CashSessionApiController::class, 'validateSession'])->middleware('idempotent')->name('api.cash.sessions.validate');
