<?php

declare(strict_types=1);

use App\Modules\Tenancy\Http\Controllers\InvitationAcceptController;
use Illuminate\Support\Facades\Route;

// Lien reçu par e-mail : accessible connecté ou non. Le jeton n'est jamais stocké en clair.
Route::get('/invitation/{token}', [InvitationAcceptController::class, 'show'])->name('invitations.show');
Route::post('/invitation/{token}', [InvitationAcceptController::class, 'accept'])->middleware('throttle:registration')->name('invitations.accept');
