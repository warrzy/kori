<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Marketing\Enums\PageStatus;
use App\Modules\Marketing\Models\FaqItem;
use App\Modules\Marketing\Models\SitePage;
use App\Modules\Marketing\Models\SiteSetting;
use Illuminate\Database\Seeder;

/**
 * Contenu initial du site commercial (LOT 01.4).
 * FAQ en brouillon sauf quelques entrées ; pages légales en brouillon (validation métier).
 * N'écrase pas les contenus déjà présents.
 */
final class MarketingSiteSeeder extends Seeder
{
    public function run(): void
    {
        SiteSetting::query()->firstOrCreate(
            ['key' => 'seo_defaults'],
            ['value' => [
                'title' => 'KORI CAISSE — Gestion de caisse OHADA',
                'description' => 'Solution SaaS de gestion de caisse pour les entreprises d\'Afrique de l\'Ouest et Centrale, conforme OHADA / SYSCOHADA.',
            ]],
        );
        SiteSetting::query()->firstOrCreate(
            ['key' => 'leads_notify_email'],
            ['value' => 'hello@kori.test'],
        );

        $faqs = [
            [
                'question' => 'KORI CAISSE est-il conforme OHADA ?',
                'answer' => 'KORI CAISSE est conçu pour l\'espace OHADA / SYSCOHADA révisé. Le socle actuel couvre la gestion de caisse ; la comptabilité complète arrivera dans les lots suivants.',
                'sort_order' => 1,
                'is_published' => true,
            ],
            [
                'question' => 'Les tarifs affichés sont-ils définitifs ?',
                'answer' => 'Non. Tant qu\'un tarif n\'est pas validé par le métier, l\'interface affiche « Tarif à définir » (règle R-ABO-08).',
                'sort_order' => 2,
                'is_published' => true,
            ],
            [
                'question' => 'Puis-je payer en ligne lors de la souscription ?',
                'answer' => 'Pas encore. Le parcours de souscription enregistre une demande sans paiement réel. Notre équipe vous recontacte.',
                'sort_order' => 3,
                'is_published' => true,
            ],
            [
                'question' => 'Quels matériels POS sont compatibles ?',
                'answer' => 'Aucune compatibilité matérielle physique n\'est déclarée sans test. Des simulateurs permettent de valider les parcours logiciels.',
                'sort_order' => 4,
                'is_published' => true,
            ],
            [
                'question' => 'Brouillon — question non publiée',
                'answer' => 'Cette entrée reste en brouillon pour illustrer le CMS.',
                'sort_order' => 99,
                'is_published' => false,
            ],
        ];

        foreach ($faqs as $faq) {
            FaqItem::query()->firstOrCreate(['question' => $faq['question']], $faq);
        }

        // Accueil public — n'écrase pas un contenu déjà édité depuis le CMS.
        SitePage::query()->firstOrCreate(
            ['slug' => 'home'],
            [
                'title' => 'Accueil',
                'status' => PageStatus::Published,
                'excerpt' => 'Page d\'accueil du site commercial KORI CAISSE.',
                'body' => [
                    'hero_title' => "La caisse claire pour l'espace OHADA",
                    'hero_subtitle' => "KORI CAISSE aide les entreprises d'Afrique de l'Ouest et Centrale à ouvrir, suivre et clôturer leurs caisses avec traçabilité.",
                    'content' => '',
                ],
                'seo_title' => 'KORI CAISSE — Gestion de caisse OHADA',
                'seo_description' => 'Solution SaaS de gestion de caisse pour les entreprises d\'Afrique de l\'Ouest et Centrale, conforme OHADA / SYSCOHADA.',
                'published_at' => now(),
            ],
        );

        // Pages légales en brouillon — publication après validation métier.
        foreach ([
            ['slug' => 'mentions-legales', 'title' => 'Mentions légales'],
            ['slug' => 'confidentialite', 'title' => 'Politique de confidentialité'],
            ['slug' => 'conditions-utilisation', 'title' => 'Conditions d\'utilisation'],
        ] as $page) {
            SitePage::query()->firstOrCreate(
                ['slug' => $page['slug']],
                [
                    'title' => $page['title'],
                    'status' => PageStatus::Draft,
                    'excerpt' => 'Contenu provisoire — à valider avant publication.',
                    'body' => ['content' => 'Texte provisoire. Remplacez-le depuis le Super Admin avant publication.'],
                ],
            );
        }
    }
}
