<script setup lang="ts">
import ComingSoonBadge from '@/Components/marketing/ComingSoonBadge.vue';
import SectionHeading from '@/Components/marketing/SectionHeading.vue';
import AppButton from '@/Components/ui/AppButton.vue';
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
defineProps<{ nav: NavLink[]; seo: Seo; comingSoonLabel?: string }>();

const available = [
    {
        name: 'API REST /api/v1',
        detail: 'Authentification Sanctum, mêmes Actions que le web. OpenAPI disponible.',
    },
    {
        name: 'Webhooks signés HMAC',
        detail: 'Notifications événementielles vers votre SI, avec signature vérifiable.',
    },
];

const roadmap = [
    { name: 'NABA TRANS', detail: 'Transport et billetterie — connecteur non livré.', badge: 'En cours' },
    { name: 'NABA RESTO', detail: 'Restauration et commande — connecteur non livré.', badge: 'En cours' },
    { name: 'WAGESSE (paie)', detail: 'Paie — aucune intégration affirmée.', badge: 'À venir' },
    { name: 'Stocks & inventaire', detail: 'Module métier à venir.', badge: 'À venir' },
    { name: 'Comptabilité SYSCOHADA', detail: 'Exports et écritures — feuille de route.', badge: 'À venir' },
];
</script>

<template>
    <MarketingLayout
        :title="seo.title"
        :description="seo.description"
        :noindex="seo.noindex"
        :nav="nav"
        canonical="/integrations"
    >
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Intégrations</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900">API, webhooks et écosystème</h1>
                <p class="mt-4 max-w-2xl text-lg text-slate-600">
                    Une API REST et des webhooks signés sont disponibles. Les connecteurs métier (NABA et autres) sont
                    annoncés seulement lorsqu’ils sont prêts — pas avant.
                </p>
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
            <SectionHeading eyebrow="Disponible" title="Socle d’interopérabilité" />
            <div class="mt-8 grid gap-5 md:grid-cols-2">
                <article
                    v-for="item in available"
                    :key="item.name"
                    class="rounded-2xl bg-white p-6 ring-1 ring-slate-200"
                >
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-semibold text-slate-900">{{ item.name }}</h2>
                        <span
                            class="rounded-md bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-800 ring-1 ring-brand-200"
                        >
                            Disponible
                        </span>
                    </div>
                    <p class="mt-2 text-sm text-slate-600">{{ item.detail }}</p>
                </article>
            </div>

            <h2 class="mt-14 text-xl font-bold text-slate-900">Écosystème — en cours et à venir</h2>
            <p class="mt-2 max-w-2xl text-sm text-slate-600">
                Ces applications partenaires figurent sur la feuille de route. Aucune compatibilité ni connecteur n’est
                revendiqué tant que la livraison n’est pas faite.
            </p>
            <ul class="mt-6 space-y-2">
                <li
                    v-for="item in roadmap"
                    :key="item.name"
                    class="flex items-start justify-between gap-4 rounded-xl bg-surface px-4 py-3 ring-1 ring-slate-200"
                >
                    <div>
                        <p class="text-sm font-medium text-slate-900">{{ item.name }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ item.detail }}</p>
                    </div>
                    <ComingSoonBadge :label="item.badge || comingSoonLabel || 'À venir'" />
                </li>
            </ul>

            <div class="mt-10">
                <AppButton href="/contact" variant="secondary">Parler d’une intégration</AppButton>
            </div>
        </section>
    </MarketingLayout>
</template>
