<script setup lang="ts">
import ComingSoonBadge from '@/Components/marketing/ComingSoonBadge.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';

interface NavLink {
    label: string;
    href: string;
}
interface Seo {
    title: string;
    description: string;
    noindex: boolean;
}
defineProps<{ nav: NavLink[]; seo: Seo; comingSoonLabel: string }>();

const available = [
    {
        title: 'Caisses et sessions',
        text: 'Ouverture avec billetage, clôture, écarts, validation séparée des tâches.',
    },
    {
        title: 'Membres et rôles',
        text: 'Propriétaire, administrateur, gestionnaire, caissier, comptable.',
    },
    {
        title: "Journal d'audit",
        text: 'Traçabilité des actions sensibles sur la caisse.',
    },
    {
        title: 'API et terminaux',
        text: 'Fondations API Sanctum et terminaux POS (simulateurs uniquement).',
    },
    {
        title: 'Multi-entreprises',
        text: 'Isolation stricte des données par entreprise (company_id).',
    },
    {
        title: 'Messagerie transactionnelle',
        text: 'Architecture SMTP prête ; sandbox / Mailpit hors production.',
    },
];
const upcoming = [
    'Mouvements et brouillard',
    'Ventes / facturation',
    'Stocks',
    'Mobile Money',
    'Comptabilité SYSCOHADA',
    'Sync hors ligne financière',
];
</script>

<template>
    <MarketingLayout
        :title="seo.title"
        :description="seo.description"
        :noindex="seo.noindex"
        :nav="nav"
        canonical="/fonctionnalites"
    >
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Fonctionnalités</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900">Ce qui est disponible aujourd'hui</h1>
                <p class="mt-4 max-w-2xl text-lg text-slate-600">
                    Les capacités livrées sont listées clairement. Le reste est marqué « À venir ».
                </p>
            </div>
        </section>
        <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-5 md:grid-cols-2">
                <article v-for="f in available" :key="f.title" class="rounded-2xl bg-white p-6 ring-1 ring-slate-200">
                    <h2 class="text-lg font-semibold text-slate-900">{{ f.title }}</h2>
                    <p class="mt-2 text-sm text-slate-600">{{ f.text }}</p>
                </article>
            </div>
            <h2 class="mt-12 text-xl font-bold text-slate-900">À venir</h2>
            <ul class="mt-4 space-y-2">
                <li
                    v-for="u in upcoming"
                    :key="u"
                    class="flex items-center justify-between rounded-xl bg-surface px-4 py-3 ring-1 ring-slate-200"
                >
                    <span class="text-sm font-medium">{{ u }}</span>
                    <ComingSoonBadge :label="comingSoonLabel" />
                </li>
            </ul>
        </section>
    </MarketingLayout>
</template>
