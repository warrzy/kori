<?php

declare(strict_types=1);

use App\Modules\Billing\Console\InstallDefaultPlans;
use App\Modules\Billing\Models\Plan;
use App\Modules\Marketing\Enums\LeadStatus;
use App\Modules\Marketing\Enums\LeadType;
use App\Modules\Marketing\Enums\PageStatus;
use App\Modules\Marketing\Models\FaqItem;
use App\Modules\Marketing\Models\SiteLead;
use App\Modules\Marketing\Models\SitePage;
use App\Modules\Platform\Models\PlatformAuditLog;
use App\Modules\Platform\Services\PlatformStats;

beforeEach(function () {
    $this->artisan(InstallDefaultPlans::class);
});

it('expose le CMS Super Admin (accueil, pages, contacts, démo, seo, médias)', function () {
    actingAsPlatformAdmin();

    $this->get('/super-admin/site')->assertOk()->assertInertia(fn ($page) => $page->component('Platform/Site/Dashboard'));
    $this->get('/super-admin/site/accueil')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Platform/Site/Home')
        ->where('page.slug', 'home'));
    $this->get('/super-admin/site/pages')->assertOk();
    $this->get('/super-admin/site/faq')->assertOk();
    $this->get('/super-admin/site/seo')->assertOk();
    $this->get('/super-admin/site/medias')->assertOk();
    $this->get('/super-admin/site/contacts')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Platform/Site/Leads')
        ->where('filter', 'contact')
        ->where('sectionTitle', 'Contacts'));
    $this->get('/super-admin/site/demandes-demo')->assertOk()->assertInertia(fn ($page) => $page
        ->where('filter', 'demo')
        ->where('sectionTitle', 'Demandes de démonstration'));
});

it('met à jour l’accueil en brouillon puis publie [R-MKT-02]', function () {
    actingAsPlatformAdmin();

    $this->put('/super-admin/site/accueil', [
        'title' => 'Accueil KORI',
        'status' => PageStatus::Draft->value,
        'excerpt' => 'Extrait test',
        'body' => [
            'hero_title' => 'Titre héro test',
            'hero_subtitle' => 'Sous-titre test',
            'content' => 'Contenu complémentaire CMS',
        ],
        'seo_title' => 'SEO test',
        'seo_description' => 'Description SEO test',
    ])->assertRedirect();

    $home = SitePage::query()->where('slug', 'home')->firstOrFail();
    expect($home->status)->toBe(PageStatus::Draft)
        ->and($home->body['hero_title'] ?? null)->toBe('Titre héro test')
        ->and($home->body['content'] ?? null)->toBe('Contenu complémentaire CMS')
        ->and($home->excerpt)->toBe('Extrait test');

    $this->post('/super-admin/site/pages/'.$home->uuid.'/publication')->assertRedirect();
    expect($home->fresh()->status)->toBe(PageStatus::Published);

    expect(PlatformAuditLog::query()->where('action', 'platform.site_home_updated')->exists())->toBeTrue();
});

it('après publication, un enregistrement avec le statut serveur conserve publié [R-MKT-02]', function () {
    actingAsPlatformAdmin();

    $home = SitePage::query()->updateOrCreate(
        ['slug' => 'home'],
        [
            'title' => 'Accueil',
            'status' => PageStatus::Draft,
            'excerpt' => 'Extrait',
            'body' => [
                'hero_title' => 'Héro',
                'hero_subtitle' => 'Sous-titre',
                'content' => 'Contenu',
            ],
            'published_at' => null,
        ],
    );

    $this->post('/super-admin/site/pages/'.$home->uuid.'/publication')->assertRedirect();
    expect($home->fresh()->status)->toBe(PageStatus::Published);

    // Simule le formulaire après sync props.page.status (watch Home.vue).
    $this->put('/super-admin/site/accueil', [
        'title' => 'Accueil',
        'status' => PageStatus::Published->value,
        'excerpt' => 'Extrait mis à jour',
        'body' => [
            'hero_title' => 'Héro',
            'hero_subtitle' => 'Sous-titre',
            'content' => 'Contenu',
        ],
        'seo_title' => null,
        'seo_description' => null,
    ])->assertRedirect();

    expect($home->fresh()->status)->toBe(PageStatus::Published)
        ->and($home->fresh()->excerpt)->toBe('Extrait mis à jour');

    $this->post('/super-admin/site/pages/'.$home->uuid.'/brouillon')->assertRedirect();
    expect($home->fresh()->status)->toBe(PageStatus::Draft);

    $this->put('/super-admin/site/accueil', [
        'title' => 'Accueil',
        'status' => PageStatus::Draft->value,
        'excerpt' => 'Extrait mis à jour',
        'body' => [
            'hero_title' => 'Héro',
            'hero_subtitle' => 'Sous-titre',
            'content' => 'Contenu',
        ],
        'seo_title' => null,
        'seo_description' => null,
    ])->assertRedirect();

    expect($home->fresh()->status)->toBe(PageStatus::Draft);
});

it('refuse de créer ou renommer une page avec le slug home réservé', function () {
    actingAsPlatformAdmin();

    $this->post('/super-admin/site/pages', [
        'slug' => 'home',
        'title' => 'Intrus',
        'status' => PageStatus::Draft->value,
        'excerpt' => null,
        'body' => ['hero_title' => 'X', 'hero_subtitle' => 'Y', 'content' => ''],
    ])->assertSessionHasErrors('slug');

    $other = SitePage::query()->create([
        'slug' => 'a-propos-cms',
        'title' => 'À propos CMS',
        'status' => PageStatus::Draft,
        'body' => [],
    ]);

    $this->put('/super-admin/site/pages/'.$other->uuid, [
        'slug' => 'home',
        'title' => 'À propos CMS',
        'status' => PageStatus::Draft->value,
        'excerpt' => null,
        'body' => ['hero_title' => '', 'hero_subtitle' => '', 'content' => ''],
    ])->assertSessionHasErrors('slug');

    expect(SitePage::query()->where('slug', 'home')->count())->toBeLessThanOrEqual(1);
});

it('affiche sur / les champs CMS accueil publiés (héro, extrait, contenu)', function () {
    SitePage::query()->updateOrCreate(
        ['slug' => 'home'],
        [
            'title' => 'Accueil',
            'status' => PageStatus::Published,
            'excerpt' => 'Extrait public CMS',
            'body' => [
                'hero_title' => 'Héro public CMS',
                'hero_subtitle' => 'Sous-titre public CMS',
                'content' => 'Bloc contenu public CMS',
            ],
            'published_at' => now(),
        ],
    );

    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Marketing/Site/Home')
        ->where('cms.body.hero_title', 'Héro public CMS')
        ->where('cms.body.hero_subtitle', 'Sous-titre public CMS')
        ->where('cms.body.content', 'Bloc contenu public CMS')
        ->where('cms.excerpt', 'Extrait public CMS'));
});

it('ne recrée pas l’accueil avec des défauts si la page home existe déjà', function () {
    actingAsPlatformAdmin();

    SitePage::query()->updateOrCreate(
        ['slug' => 'home'],
        [
            'title' => 'Accueil édité',
            'status' => PageStatus::Published,
            'excerpt' => 'Ne pas écraser',
            'body' => [
                'hero_title' => 'Titre conservé',
                'hero_subtitle' => 'Sous-titre conservé',
                'content' => 'Contenu conservé',
            ],
            'published_at' => now(),
        ],
    );

    $this->get('/super-admin/site/accueil')->assertOk()->assertInertia(fn ($page) => $page
        ->where('page.body.hero_title', 'Titre conservé')
        ->where('page.excerpt', 'Ne pas écraser'));

    expect(SitePage::query()->where('slug', 'home')->count())->toBe(1)
        ->and(SitePage::query()->where('slug', 'home')->value('title'))->toBe('Accueil édité');
});

it('crée une FAQ et marque un contact comme traité', function () {
    actingAsPlatformAdmin();

    $this->post('/super-admin/site/faq', [
        'question' => 'Comment ouvrir une session ?',
        'answer' => 'Depuis la caisse, bouton Ouvrir.',
        'category' => 'Caisse',
        'sort_order' => 1,
        'is_published' => true,
    ])->assertRedirect();

    expect(FaqItem::query()->where('question', 'Comment ouvrir une session ?')->exists())->toBeTrue();

    $lead = SiteLead::query()->create([
        'type' => LeadType::Contact,
        'name' => 'Client Test',
        'email' => 'client@example.com',
        'message' => 'Bonjour',
        'status' => LeadStatus::New,
    ]);

    $this->post('/super-admin/site/demandes/'.$lead->uuid.'/traitee')->assertRedirect();
    expect($lead->fresh()->status)->toBe(LeadStatus::Handled);
});

it('sert des indicateurs dashboard depuis des données réelles [R-PLA-04]', function () {
    actingAsPlatformAdmin();

    SiteLead::query()->create([
        'type' => LeadType::Demo,
        'name' => 'Démo',
        'email' => 'demo@example.com',
        'status' => LeadStatus::New,
    ]);
    SitePage::query()->firstOrCreate(
        ['slug' => 'home'],
        ['title' => 'Accueil', 'status' => PageStatus::Published, 'published_at' => now()],
    );

    $counters = app(PlatformStats::class)->counters();
    expect($counters['leads_demo_new'])->toBeGreaterThanOrEqual(1)
        ->and($counters['leads_new'])->toBeGreaterThanOrEqual(1)
        ->and($counters['site_pages_published'])->toBeGreaterThanOrEqual(1);

    $this->get('/super-admin/dashboard')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Platform/Dashboard')
        ->where('counters.leads_demo_new', $counters['leads_demo_new'])
        ->where('revenue', null));
});

it('n’écrase pas une offre existante lors du seed [R-MKT-04]', function () {
    $plan = Plan::query()->where('code', 'essentiel')->firstOrFail();
    $plan->forceFill(['name' => 'Essentiel modifié', 'monthly_price' => 1500000])->save();

    $this->artisan(InstallDefaultPlans::class)->assertSuccessful();

    $fresh = Plan::query()->where('code', 'essentiel')->firstOrFail();
    expect($fresh->name)->toBe('Essentiel modifié')
        ->and($fresh->monthly_price)->toBe(1500000);
});
