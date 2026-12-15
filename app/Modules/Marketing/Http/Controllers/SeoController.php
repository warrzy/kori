<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Marketing\Enums\PageStatus;
use App\Modules\Marketing\Models\SitePage;
use Illuminate\Http\Response;

final class SeoController extends Controller
{
    public function robots(): Response
    {
        if (! app()->isProduction()) {
            $body = "User-agent: *\nDisallow: /\n";
        } else {
            $sitemap = url('/sitemap.xml');
            $body = "User-agent: *\nAllow: /\nDisallow: /super-admin\nDisallow: /souscription/\nSitemap: {$sitemap}\n";
        }

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $urls = [
            '/',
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
        ];

        $published = SitePage::query()->where('status', PageStatus::Published)->pluck('slug');
        foreach ($published as $slug) {
            $path = '/'.$slug;
            if (! in_array($path, $urls, true) && ! in_array($slug, ['home'], true)) {
                $urls[] = $path;
            }
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        foreach ($urls as $path) {
            $loc = htmlspecialchars(url($path), ENT_XML1);
            $xml[] = "  <url><loc>{$loc}</loc></url>";
        }
        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
