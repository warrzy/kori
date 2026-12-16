<?php

declare(strict_types=1);

use App\Modules\Billing\Console\InstallDefaultPlans;
use App\Modules\Core\Authorization\Role;
use App\Modules\Marketing\Enums\LeadType;
use App\Modules\Marketing\Enums\PageStatus;
use App\Modules\Marketing\Models\FaqItem;
use App\Modules\Marketing\Models\SiteLead;
use App\Modules\Marketing\Models\SitePage;
use App\Modules\Marketing\Models\SubscriptionIntent;
use App\Modules\Tenancy\Models\Company;
use Database\Factories\CompanyFactory;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->artisan(InstallDefaultPlans::class);
});

it('affiche la landing aux visiteurs et redirige les utilisateurs connectés', function () {
    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('Marketing/Site/Home'));

    $company = Company::factory()->create();
    $user = CompanyFactory::addMember($company, Role::Owner);
    $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
});

it('[SC-14-01] expose les pages marketing publiques en français', function (string $uri) {
    $this->get($uri)->assertOk();
})->with([
    '/fonctionnalites',
    '/tarifs',
    '/solutions',
    '/integrations',
    '/materiel',
    '/demo',
    '/a-propos',
    '/contact',
    '/faq',
    '/mentions-legales',
    '/confidentialite',
    '/conditions-utilisation',
    '/connexion',
    '/inscription',
]);

it('affiche Tarif à définir pour les offres sans prix [R-ABO-08]', function () {
    $this->get('/tarifs')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Marketing/Site/Pricing')
        ->has('plans')
        ->where('plans.0.monthly_label', 'Tarif à définir'));
});

it('expose les limites et options pour le comparateur d’offres', function () {
    $this->get('/tarifs')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Marketing/Site/Pricing')
        ->has('plans.0.limits')
        ->has('plans.0.features')
        ->where('canonicalPath', '/tarifs'));
});

it('expose un canonical / pour la landing', function () {
    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
        ->component('Marketing/Site/Home')
        ->where('canonicalPath', '/'));
});

it('sert les meta SEO dans le HTML initial (sans SSR)', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('property="og:title"')
        ->toContain('property="og:type"')
        ->toContain('rel="canonical"')
        ->toContain('data-inertia="canonical"')
        ->toContain('data-inertia="og:title"')
        ->toContain('data-inertia="robots"')
        ->toContain('application/ld+json')
        ->not->toContain('"price":"0"')
        ->not->toContain('"price": "0"');
});

it('échappe les balises dans le JSON-LD HTML initial', function () {
    SitePage::query()->create([
        'slug' => 'home',
        'title' => 'Accueil',
        'status' => PageStatus::Published,
        'seo_title' => 'Titre SEO',
        'seo_description' => 'Texte </script><script>alert(1)</script> fin',
        'body' => ['hero_title' => 'OK'],
        'published_at' => now(),
    ]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('application/ld+json')
        ->toContain('\\u003C/script\\u003E')
        ->not->toContain('</script><script>alert(1)</script>');
});

it('n’affiche que les FAQ publiées', function () {
    FaqItem::query()->create([
        'question' => 'Question publique test',
        'answer' => 'Réponse publique.',
        'sort_order' => 1,
        'is_published' => true,
    ]);
    FaqItem::query()->create([
        'question' => 'Question brouillon test',
        'answer' => 'Invisible.',
        'sort_order' => 2,
        'is_published' => false,
    ]);

    $this->get('/faq')->assertOk()->assertInertia(fn ($page) => $page
        ->has('faqs', 1)
        ->where('faqs.0.question', 'Question publique test'));
});

it('[SC-14-02] enregistre une demande de démo', function () {
    Notification::fake();

    $this->post('/demandes', [
        'type' => LeadType::Demo->value,
        'name' => 'Awa Ouédraogo',
        'email' => 'awa@example.com',
        'company_name' => 'Boutique Test',
        'message' => 'Je souhaite une démo.',
        'payload' => ['preferred_slot' => 'mardi matin', 'country' => 'BF'],
    ])->assertRedirect();

    expect(SiteLead::query()->where('email', 'awa@example.com')->where('type', LeadType::Demo)->exists())->toBeTrue();
});

it('[SC-14-03] parcourt la souscription en 9 étapes sans paiement', function () {
    $start = $this->get('/souscription')->assertRedirect();
    $location = $start->headers->get('Location');
    expect($location)->toContain('/souscription/');

    $uuid = basename(parse_url((string) $location, PHP_URL_PATH) ?: '');
    $intent = SubscriptionIntent::query()->where('uuid', $uuid)->firstOrFail();

    $payloads = [
        1 => ['acknowledged' => true],
        2 => ['plan_code' => 'decouverte'],
        3 => ['billing_cycle' => 'monthly'],
        4 => ['company_name' => 'SARL Demo', 'country' => 'Côte d\'Ivoire', 'city' => 'Abidjan'],
        5 => ['name' => 'Contact Demo', 'email' => 'demo@example.com', 'phone' => '+22501020304'],
        6 => ['admin_name' => 'Admin Demo', 'admin_email' => 'admin@example.com'],
        7 => ['registers_needed' => 2, 'users_needed' => 5],
        8 => ['confirmed' => true],
        9 => ['finalize' => true],
    ];

    foreach ($payloads as $step => $data) {
        $this->post('/souscription/'.$intent->uuid, ['step' => $step, ...$data])->assertRedirect();
        $intent->refresh();
    }

    expect($intent->status)->toBe('submitted')
        ->and($intent->plan_code)->toBe('decouverte')
        ->and($intent->email)->toBe('demo@example.com');
});

it('[R-MKT-09] limite la création d\'intentions de souscription', function () {
    foreach (range(1, 10) as $_) {
        $this->get('/souscription')->assertRedirect();
    }

    $this->get('/souscription')->assertStatus(429);
});

it('sert robots.txt noindex hors production et un sitemap', function () {
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /', false);
    $this->get('/sitemap.xml')->assertOk()->assertSee('<urlset', false)->assertSee(url('/'), false);
});

it('ne publie pas une page brouillon sur le site public', function () {
    SitePage::query()->create([
        'slug' => 'home',
        'title' => 'Accueil brouillon',
        'status' => PageStatus::Draft,
        'body' => ['hero_title' => 'Ne doit pas apparaître'],
    ]);

    $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
        ->where('cms', null));
});
