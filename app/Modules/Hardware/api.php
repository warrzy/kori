<?php

declare(strict_types=1);

use App\Modules\Hardware\Http\Controllers\Api\TerminalApiController;
use Illuminate\Support\Facades\Route;

// /api/v1 — jeton utilisateur, X-Company, offre avec API (ModuleServiceProvider).

Route::get('/terminals', [TerminalApiController::class, 'index'])->name('api.terminals.index');
Route::post('/terminals', [TerminalApiController::class, 'store'])->middleware('idempotent')->name('api.terminals.store');
Route::post('/terminals/{terminal}/revoke', [TerminalApiController::class, 'revoke'])->name('api.terminals.revoke');
Route::post('/cash-registers/{register}/drawer', [TerminalApiController::class, 'openDrawer'])->middleware('idempotent')->name('api.drawer.open');
Route::get('/cash-sessions/{session}/report', [TerminalApiController::class, 'report'])->name('api.cash.sessions.report');
