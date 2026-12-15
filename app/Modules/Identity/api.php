<?php

declare(strict_types=1);

use App\Modules\Core\Http\Api\OpenApiController;
use App\Modules\Identity\Http\Controllers\Api\AuthTokenController;
use App\Modules\Identity\Http\Controllers\Api\ProfileApiController;
use Illuminate\Support\Facades\Route;

// /api/v1 — chargé par IdentityServiceProvider (middleware « api »).

Route::get('/openapi.json', OpenApiController::class)->name('api.openapi');
Route::post('/auth/token', [AuthTokenController::class, 'store'])->middleware('throttle:api-login')->name('api.auth.token');

Route::middleware(['auth:sanctum', 'user.token'])->group(function (): void {
    Route::get('/auth/me', [AuthTokenController::class, 'me'])->name('api.auth.me');
    Route::post('/auth/logout', [AuthTokenController::class, 'destroy'])->name('api.auth.logout');
    Route::get('/auth/devices', [AuthTokenController::class, 'devices'])->name('api.auth.devices');
    Route::delete('/auth/devices/{device}', [AuthTokenController::class, 'revokeDevice'])->name('api.auth.devices.revoke');

    Route::get('/profile', [ProfileApiController::class, 'show'])->name('api.profile.show');
    Route::patch('/profile', [ProfileApiController::class, 'update'])->name('api.profile.update');
    Route::put('/profile/password', [ProfileApiController::class, 'password'])->name('api.profile.password');
});
