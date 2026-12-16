<?php

declare(strict_types=1);

use App\Modules\Expenses\Http\Controllers\ExpenseRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/depenses', [ExpenseRequestController::class, 'index'])->name('expenses.requests.index');
Route::get('/depenses/nouvelle', [ExpenseRequestController::class, 'create'])->name('expenses.requests.create');
Route::post('/depenses', [ExpenseRequestController::class, 'store'])->name('expenses.requests.store');
Route::get('/depenses/{expenseRequest}', [ExpenseRequestController::class, 'show'])->name('expenses.requests.show');
Route::put('/depenses/{expenseRequest}', [ExpenseRequestController::class, 'update'])->name('expenses.requests.update');
Route::post('/depenses/{expenseRequest}/soumission', [ExpenseRequestController::class, 'submit'])->name('expenses.requests.submit');
Route::post('/depenses/{expenseRequest}/validation', [ExpenseRequestController::class, 'approve'])->name('expenses.requests.approve');
Route::post('/depenses/{expenseRequest}/refus', [ExpenseRequestController::class, 'reject'])->name('expenses.requests.reject');
Route::post('/depenses/{expenseRequest}/decaissement', [ExpenseRequestController::class, 'execute'])->name('expenses.requests.execute');
Route::get('/depenses/{expenseRequest}/justificatifs/{document}', [ExpenseRequestController::class, 'downloadDocument'])
    ->name('expenses.requests.document');
