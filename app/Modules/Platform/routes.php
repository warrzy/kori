<?php

declare(strict_types=1);

use App\Modules\Platform\Http\Controllers\EmailController;
use App\Modules\Platform\Http\Controllers\PlanController;
use App\Modules\Platform\Http\Controllers\PlatformController;
use App\Modules\Platform\Http\Controllers\SecurityController;
use Illuminate\Support\Facades\Route;

// Espace plateforme (R-PLA-01) : web + auth + administrateur plateforme (+ 2FA pour les pages).

Route::prefix('super-admin')->name('platform.')->middleware(['web', 'auth', 'platform.admin'])->group(function (): void {
    Route::get('/securite/activation', [SecurityController::class, 'setup'])->name('security.setup');
    Route::post('/securite/activation', [SecurityController::class, 'confirmSetup'])->middleware('throttle:10,1')->name('security.confirm-setup');
    Route::get('/securite/verification', [SecurityController::class, 'challenge'])->name('security.challenge');
    Route::post('/securite/verification', [SecurityController::class, 'verify'])->name('security.verify');

    Route::middleware('platform.2fa')->group(function (): void {
        Route::get('/', fn () => to_route('platform.dashboard'))->name('home');
        Route::get('/dashboard', [PlatformController::class, 'dashboard'])->name('dashboard');
        Route::get('/entreprises', [PlatformController::class, 'companies'])->name('companies');
        Route::post('/entreprises/{company}/suspension', [PlatformController::class, 'suspend'])->name('companies.suspend');
        Route::post('/entreprises/{company}/reactivation', [PlatformController::class, 'reactivate'])->name('companies.reactivate');
        Route::post('/entreprises/{company}/offre', [PlatformController::class, 'assignPlan'])->name('companies.plan');
        Route::post('/entreprises/{company}/justificatif-paiement', [PlatformController::class, 'recordPaymentProof'])->name('companies.payment-proof');
        Route::get('/utilisateurs', [PlatformController::class, 'users'])->name('users');
        Route::get('/abonnements', [PlatformController::class, 'subscriptions'])->name('subscriptions');
        Route::get('/offres', [PlanController::class, 'index'])->name('plans');
        Route::post('/offres', [PlanController::class, 'store'])->name('plans.store');
        Route::put('/offres/{plan}', [PlanController::class, 'update'])->name('plans.update');
        Route::get('/paiements', [PlatformController::class, 'payments'])->name('payments');
        Route::get('/emails', [EmailController::class, 'show'])->name('emails');
        Route::put('/emails', [EmailController::class, 'update'])->name('emails.update');
        Route::post('/emails/test-connexion', [EmailController::class, 'testConnection'])->middleware('throttle:10,1')->name('emails.test-connection');
        Route::post('/emails/test-envoi', [EmailController::class, 'testSend'])->middleware('throttle:5,1')->name('emails.test-send');
        Route::get('/parametres', [PlatformController::class, 'settings'])->name('settings');
        Route::put('/parametres', [PlatformController::class, 'updateSettings'])->name('settings.update');
        Route::get('/audit', [PlatformController::class, 'audit'])->name('audit');
        Route::get('/monitoring', [PlatformController::class, 'monitoring'])->name('monitoring');

        // CMS site commercial (LOT 01.4) — préfixe /super-admin/site/*
        require __DIR__.'/../Marketing/platform-routes.php';
    });
});
