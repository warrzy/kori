<?php

declare(strict_types=1);

use App\Modules\Cash\Http\Controllers\CashRegisterController;
use App\Modules\Cash\Http\Controllers\CashSessionController;
use Illuminate\Support\Facades\Route;

// Chargé dans le groupe web + auth + company (voir ModuleServiceProvider).

Route::get('/caisses', [CashRegisterController::class, 'index'])->name('cash.registers.index');
Route::get('/caisses/nouvelle', [CashRegisterController::class, 'create'])->name('cash.registers.create');
Route::post('/caisses', [CashRegisterController::class, 'store'])->name('cash.registers.store');
Route::get('/caisses/{register}', [CashRegisterController::class, 'show'])->name('cash.registers.show');
Route::get('/caisses/{register}/modifier', [CashRegisterController::class, 'edit'])->name('cash.registers.edit');
Route::put('/caisses/{register}', [CashRegisterController::class, 'update'])->name('cash.registers.update');
Route::patch('/caisses/{register}/statut', [CashRegisterController::class, 'toggle'])->name('cash.registers.toggle');

Route::get('/caisses/{register}/ouverture', [CashSessionController::class, 'create'])->name('cash.sessions.create');
Route::post('/caisses/{register}/sessions', [CashSessionController::class, 'store'])->name('cash.sessions.store');

Route::get('/sessions', [CashSessionController::class, 'index'])->name('cash.sessions.index');
Route::get('/sessions/export', [CashSessionController::class, 'export'])->name('cash.sessions.export');
Route::get('/sessions/{session}', [CashSessionController::class, 'show'])->name('cash.sessions.show');
Route::get('/sessions/{session}/cloture', [CashSessionController::class, 'closeForm'])->name('cash.sessions.close-form');
Route::post('/sessions/{session}/cloture', [CashSessionController::class, 'close'])->name('cash.sessions.close');
Route::post('/sessions/{session}/validation', [CashSessionController::class, 'validateSession'])->name('cash.sessions.validate');
Route::get('/sessions/{session}/rapport.pdf', [CashSessionController::class, 'exportPdf'])->name('cash.sessions.report-pdf');
Route::get('/sessions/{session}/rapport.xls', [CashSessionController::class, 'exportExcel'])->name('cash.sessions.report-excel');
