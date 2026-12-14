<?php

declare(strict_types=1);

use App\Modules\Audit\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\Route;

Route::get('/journal-audit', AuditLogController::class)->middleware('can:audit.view')->name('audit.index');
