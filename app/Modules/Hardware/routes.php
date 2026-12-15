<?php

declare(strict_types=1);

use App\Modules\Hardware\Http\Controllers\HardwareController;
use Illuminate\Support\Facades\Route;

// Web — groupe web + auth + company (ModuleServiceProvider).

Route::get('/terminaux', [HardwareController::class, 'terminals'])->name('hardware.terminals.index');
Route::post('/terminaux', [HardwareController::class, 'storeTerminal'])->name('hardware.terminals.store');
Route::get('/terminaux/{terminal}', [HardwareController::class, 'showTerminal'])->name('hardware.terminals.show');
Route::post('/terminaux/{terminal}/code', [HardwareController::class, 'regenerate'])->name('hardware.terminals.code');
Route::post('/terminaux/{terminal}/revocation', [HardwareController::class, 'revoke'])->name('hardware.terminals.revoke');

Route::get('/simulateur', [HardwareController::class, 'simulator'])->name('hardware.simulator');
Route::post('/simulateur', [HardwareController::class, 'updateSimulator'])->name('hardware.simulator.update');
Route::post('/simulateur/paiement', [HardwareController::class, 'simulatePayment'])->name('hardware.simulator.payment');

Route::post('/caisses/{register}/tiroir', [HardwareController::class, 'openDrawer'])->name('hardware.drawer.open');
Route::get('/sessions/{session}/rapport', [HardwareController::class, 'report'])->name('hardware.reports.show');
Route::post('/sessions/{session}/rapport/impression', [HardwareController::class, 'printReport'])->name('hardware.reports.print');
