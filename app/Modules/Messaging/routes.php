<?php

declare(strict_types=1);

use App\Modules\Messaging\Http\Controllers\CompanyMailLogController;
use Illuminate\Support\Facades\Route;

// Historique messagerie entreprise (R-MSG-06) — isolé par company_id.
Route::middleware('can:audit.view')->group(function (): void {
    Route::get('/messagerie', [CompanyMailLogController::class, 'index'])->name('company.mail-logs');
});
