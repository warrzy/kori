<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Services;

use App\Modules\Billing\Models\Plan;
use App\Modules\Core\Support\Money;
use App\Modules\Marketing\Enums\PageStatus;
use App\Modules\Marketing\Models\FaqItem;
use App\Modules\Marketing\Models\SitePage;
use App\Modules\Marketing\Models\SiteSetting;

/**
 * Contenu public du site : pages publiées, FAQ, offres publiques, SEO.
 */
final class SiteContent
{
    /** @return list<array<string, mixed>> */
    public function publicPlans(): array
    {
        return Plan::query()
            ->where('is_active', true)
            ->where('is_public', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Plan $plan): array {
                $p = $plan->toPresentation();
                // R-ABO-08 — tarif non renseigné
                $p['monthly_label'] = $plan->monthly_price === null
                    ? 'Tarif à définir'
                    : Money::of($plan->monthly_price, $plan->currency)->format();
                $p['yearly_label'] = $plan->yearly_price === null
                    ? 'Tarif à définir'
                    : Money::of($plan->yearly_price, $plan->currency)->format();

                return $p;
            })
            ->values()
            ->all();
    }

    /** @return list<array<string, mixed>> */
    public function publishedFaqs(): array
    {
        return FaqItem::query()->published()->orderBy('sort_order')->orderBy('id')
            ->get()->map(fn (FaqItem $f) => $f->toPresentation())->all();
    }

    public function pageBySlug(string $slug, bool $allowDraft = false): ?SitePage
    {
        $q = SitePage::query()->where('slug', $slug);
        if (! $allowDraft) {
            $q->where('status', PageStatus::Published);
        }

        return $q->first();
    }

    /**
     * @return array{title: string, description: string, noindex: bool}
     */
    public function seoFor(string $path, ?SitePage $page = null): array
    {
        /** @var array{title?: string, description?: string} $defaults */
        $defaults = SiteSetting::getValue('seo_defaults', [
            'title' => 'KORI CAISSE — Gestion de caisse OHADA',
            'description' => 'Solution SaaS de gestion de caisse pour les entreprises d\'Afrique de l\'Ouest et Centrale, conforme OHADA / SYSCOHADA.',
        ]);

        $title = $page?->seo_title ?: ($page?->title ? $page->title.' · KORI CAISSE' : ($defaults['title'] ?? 'KORI CAISSE'));
        $description = $page?->seo_description ?: ($defaults['description'] ?? '');

        return [
            'title' => $title,
            'description' => $description,
            'noindex' => ! app()->isProduction(),
        ];
    }

    /**
     * @return list<array{label: string, href: string}>
     */
    public function navigation(): array
    {
        return [
            ['label' => 'Fonctionnalités', 'href' => '/fonctionnalites'],
            ['label' => 'Tarifs', 'href' => '/tarifs'],
            ['label' => 'Solutions', 'href' => '/solutions'],
            ['label' => 'Intégrations', 'href' => '/integrations'],
            ['label' => 'Matériel', 'href' => '/materiel'],
            ['label' => 'Démo', 'href' => '/demo'],
            ['label' => 'FAQ', 'href' => '/faq'],
            ['label' => 'À propos', 'href' => '/a-propos'],
            ['label' => 'Contact', 'href' => '/contact'],
        ];
    }
}
