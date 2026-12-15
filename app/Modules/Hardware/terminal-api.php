<?php

declare(strict_types=1);

use App\Modules\Hardware\Http\Controllers\Api\TerminalApiController;
use Illuminate\Support\Facades\Route;

// /api/v1/terminal — appareils POS (HardwareServiceProvider).

Route::post('/pair', [TerminalApiController::class, 'pair'])->middleware('throttle:terminal-pair')->name('api.terminal.pair');

Route::middleware(['auth:sanctum', 'terminal'])->group(function (): void {
    Route::get('/config', [TerminalApiController::class, 'config'])->name('api.terminal.config');
    Route::post('/heartbeat', [TerminalApiController::class, 'heartbeat'])->name('api.terminal.heartbeat');
    Route::post('/events', [TerminalApiController::class, 'events'])->name('api.terminal.events');
});
