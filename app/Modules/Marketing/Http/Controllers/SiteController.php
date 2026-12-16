<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Marketing\Services\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pages publiques du site commercial (LOT 01.4).
 */
final class SiteController extends Controller
{
    public function __construct(private readonly SiteContent $content) {}

    public function home(Request $request): Response|RedirectResponse
    {
        if ($request->user()) {
            return to_route('dashboard');
        }

        // SEO / canonical : chemin public `/` (slug CMS `home`).
        return $this->page('home', 'Marketing/Site/Home', [
            'plans' => $this->content->publicPlans(),
            'faqs' => array_slice($this->content->publishedFaqs(), 0, 5),
        ], '/');
    }

    public function features(): Response
    {
        return $this->page('fonctionnalites', 'Marketing/Site/Features');
    }

    public function pricing(): Response
    {
        return $this->page('tarifs', 'Marketing/Site/Pricing', [
            'plans' => $this->content->publicPlans(),
        ]);
    }

    public function solutions(): Response
    {
        return $this->page('solutions', 'Marketing/Site/Solutions');
    }

    public function integrations(): Response
    {
        return $this->page('integrations', 'Marketing/Site/Integrations');
    }

    public function hardware(): Response
    {
        return $this->page('materiel', 'Marketing/Site/Hardware');
    }

    public function demo(): Response
    {
        return $this->page('demo', 'Marketing/Site/Demo');
    }

    public function about(): Response
    {
        return $this->page('a-propos', 'Marketing/Site/About');
    }

    public function contact(): Response
    {
        return $this->page('contact', 'Marketing/Site/Contact');
    }

    public function faq(): Response
    {
        return $this->page('faq', 'Marketing/Site/Faq', [
            'faqs' => $this->content->publishedFaqs(),
        ]);
    }

    public function legal(string $slug): Response
    {
        $allowed = ['mentions-legales', 'confidentialite', 'conditions-utilisation'];
        abort_unless(in_array($slug, $allowed, true), 404);

        return $this->page($slug, 'Marketing/Site/Legal', [
            'legalSlug' => $slug,
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function page(string $slug, string $component, array $extra = [], ?string $seoPath = null): Response
    {
        $cms = $this->content->pageBySlug($slug);
        $path = $seoPath ?? '/'.$slug;
        $seo = $this->content->seoFor($path, $cms);
        $canonical = rtrim((string) config('app.url'), '/').($path === '/' ? '/' : $path);

        // SEO crawlable dans le HTML initial (pas de SSR Inertia) — view data Blade.
        $documentSeo = [
            'title' => $seo['title'],
            'description' => $seo['description'],
            'noindex' => $seo['noindex'],
            'canonical' => $canonical,
            'og_image' => rtrim((string) config('app.url'), '/').'/favicon.svg',
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@type' => 'SoftwareApplication',
                'name' => 'KORI CAISSE',
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web',
                'description' => $seo['description'],
                'url' => rtrim((string) config('app.url'), '/'),
                'inLanguage' => 'fr-FR',
            ],
        ];

        return Inertia::render($component, array_merge([
            'nav' => $this->content->navigation(),
            'seo' => $seo,
            'cms' => $cms?->toPresentation(),
            'comingSoonLabel' => 'À venir',
            'canonicalPath' => $path,
        ], $extra))->withViewData(['documentSeo' => $documentSeo]);
    }
}
