<?php

declare(strict_types=1);

use App\Modules\Tenancy\Http\Controllers\Api\TenancyApiController;
use Illuminate\Support\Facades\Route;

Route::get('/companies', [TenancyApiController::class, 'companies'])->name('api.companies.index');
Route::get('/companies/current', [TenancyApiController::class, 'currentCompany'])->name('api.companies.current');
Route::patch('/companies/current', [TenancyApiController::class, 'updateCompany'])->name('api.companies.update');
Route::get('/roles', [TenancyApiController::class, 'roles'])->name('api.roles.index');
Route::get('/members', [TenancyApiController::class, 'members'])->name('api.members.index');
Route::post('/members', [TenancyApiController::class, 'addMember'])->middleware('idempotent')->name('api.members.store');
Route::patch('/members/{member}/role', [TenancyApiController::class, 'updateRole'])->name('api.members.role');
Route::patch('/members/{member}/status', [TenancyApiController::class, 'updateStatus'])->name('api.members.status');
Route::delete('/invitations/{invitation}', [TenancyApiController::class, 'revokeInvitation'])->name('api.invitations.revoke');
