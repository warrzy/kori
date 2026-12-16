<?php

declare(strict_types=1);

use App\Modules\Marketing\Http\Controllers\LeadFormController;
use App\Modules\Marketing\Http\Controllers\SeoController;
use App\Modules\Marketing\Http\Controllers\SiteController;
use App\Modules\Marketing\Http\Controllers\SubscribeController;
use Illuminate\Support\Facades\Route;

// Site commercial public (LOT 01.4). Auth conservée sur /connexion et /inscription.

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/fonctionnalites', [SiteController::class, 'features'])->name('marketing.features');
Route::get('/tarifs', [SiteController::class, 'pricing'])->name('marketing.pricing');
Route::get('/solutions', [SiteController::class, 'solutions'])->name('marketing.solutions');
Route::get('/integrations', [SiteController::class, 'integrations'])->name('marketing.integrations');
Route::get('/materiel', [SiteController::class, 'hardware'])->name('marketing.hardware');
Route::get('/demo', [SiteController::class, 'demo'])->name('marketing.demo');
Route::get('/a-propos', [SiteController::class, 'about'])->name('marketing.about');
Route::get('/contact', [SiteController::class, 'contact'])->name('marketing.contact');
Route::get('/faq', [SiteController::class, 'faq'])->name('marketing.faq');
Route::get('/mentions-legales', [SiteController::class, 'legal'])->defaults('slug', 'mentions-legales')->name('marketing.legal.mentions');
Route::get('/confidentialite', [SiteController::class, 'legal'])->defaults('slug', 'confidentialite')->name('marketing.legal.privacy');
Route::get('/conditions-utilisation', [SiteController::class, 'legal'])->defaults('slug', 'conditions-utilisation')->name('marketing.legal.terms');

Route::post('/demandes', [LeadFormController::class, 'store'])
    ->middleware('throttle:marketing-leads')
    ->name('marketing.leads.store');

// Création d'intention : limitée en débit (anti-spam DB, R-MKT-09).
Route::get('/souscription', [SubscribeController::class, 'show'])
    ->middleware('throttle:marketing-subscribe-start')
    ->name('marketing.subscribe.start');
Route::get('/souscription/{intent}', [SubscribeController::class, 'show'])->name('marketing.subscribe.show');
Route::post('/souscription/{intent}', [SubscribeController::class, 'store'])
    ->middleware('throttle:marketing-subscribe')
    ->name('marketing.subscribe.store');

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('marketing.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('marketing.sitemap');
