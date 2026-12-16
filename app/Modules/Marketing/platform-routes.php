<?php

declare(strict_types=1);

use App\Modules\Marketing\Http\Controllers\Platform\SiteCmsController;
use App\Modules\Marketing\Http\Controllers\Platform\SubscriptionIntentController;
use Illuminate\Support\Facades\Route;

// CMS site — sous /super-admin/site (middleware auth + platform.admin + platform.2fa côté Platform).

Route::prefix('site')->name('site.')->group(function (): void {
    Route::get('/', [SiteCmsController::class, 'dashboard'])->name('dashboard');

    Route::get('/accueil', [SiteCmsController::class, 'home'])->name('home');
    Route::put('/accueil', [SiteCmsController::class, 'updateHome'])->name('home.update');

    Route::get('/pages', [SiteCmsController::class, 'pages'])->name('pages');
    Route::post('/pages', [SiteCmsController::class, 'storePage'])->name('pages.store');
    Route::put('/pages/{page}', [SiteCmsController::class, 'updatePage'])->name('pages.update');
    Route::post('/pages/{page}/publication', [SiteCmsController::class, 'publishPage'])->name('pages.publish');
    Route::post('/pages/{page}/brouillon', [SiteCmsController::class, 'unpublishPage'])->name('pages.unpublish');
    Route::get('/pages/{page}/apercu', [SiteCmsController::class, 'previewPage'])->name('pages.preview');

    Route::get('/faq', [SiteCmsController::class, 'faqs'])->name('faqs');
    Route::post('/faq', [SiteCmsController::class, 'storeFaq'])->name('faqs.store');
    Route::put('/faq/{faq}', [SiteCmsController::class, 'updateFaq'])->name('faqs.update');
    Route::delete('/faq/{faq}', [SiteCmsController::class, 'destroyFaq'])->name('faqs.destroy');

    Route::get('/seo', [SiteCmsController::class, 'seo'])->name('seo');
    Route::put('/seo', [SiteCmsController::class, 'updateSeo'])->name('seo.update');

    Route::get('/contacts', [SiteCmsController::class, 'contacts'])->name('contacts');
    Route::get('/demandes-demo', [SiteCmsController::class, 'demoRequests'])->name('demo-requests');
    Route::get('/demandes', [SiteCmsController::class, 'leads'])->name('leads');
    Route::post('/demandes/{lead}/traitee', [SiteCmsController::class, 'markLeadHandled'])->name('leads.handle');

    Route::get('/souscriptions', [SubscriptionIntentController::class, 'index'])->name('subscription-intents');
    Route::post('/souscriptions/{intent}/accuse', [SubscriptionIntentController::class, 'acknowledge'])->name('subscription-intents.ack');
    Route::post('/souscriptions/{intent}/rappel', [SubscriptionIntentController::class, 'remind'])->name('subscription-intents.remind');
    Route::post('/souscriptions/{intent}/validation', [SubscriptionIntentController::class, 'validateIntent'])->name('subscription-intents.validate');
    Route::post('/souscriptions/{intent}/activation', [SubscriptionIntentController::class, 'activate'])->name('subscription-intents.activate');
    Route::post('/souscriptions/{intent}/rejet', [SubscriptionIntentController::class, 'reject'])->name('subscription-intents.reject');

    Route::get('/medias', [SiteCmsController::class, 'media'])->name('media');
    Route::post('/medias', [SiteCmsController::class, 'uploadMedia'])->middleware('throttle:20,1')->name('media.upload');
    Route::get('/medias/{media}/telechargement', [SiteCmsController::class, 'downloadMedia'])->name('media.download');
    Route::delete('/medias/{media}', [SiteCmsController::class, 'destroyMedia'])->name('media.destroy');
});
