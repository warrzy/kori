<?php

declare(strict_types=1);

use App\Modules\Dashboard\Http\Controllers\Api\DashboardApiController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', DashboardApiController::class)->name('api.dashboard');
