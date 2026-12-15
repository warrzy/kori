<?php

declare(strict_types=1);

use App\Modules\Tenancy\Http\Controllers\CompanySettingsController;
use App\Modules\Tenancy\Http\Controllers\CompanySwitchController;
use App\Modules\Tenancy\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:company.manage')->group(function (): void {
    Route::get('/parametres/entreprise', [CompanySettingsController::class, 'edit'])->name('company.settings.edit');
    Route::put('/parametres/entreprise', [CompanySettingsController::class, 'update'])->name('company.settings.update');
});

Route::get('/membres', [MemberController::class, 'index'])->middleware('can:members.view')->name('members.index');
Route::middleware('can:members.manage')->group(function (): void {
    Route::post('/membres', [MemberController::class, 'store'])->name('members.store');
    Route::patch('/membres/{member}/role', [MemberController::class, 'updateRole'])->name('members.role');
    Route::patch('/membres/{member}/statut', [MemberController::class, 'toggle'])->name('members.toggle');
    Route::delete('/invitations/{invitation}', [MemberController::class, 'revokeInvitation'])->name('members.invitations.revoke');
});

Route::put('/entreprise-active', CompanySwitchController::class)->name('company.switch');
