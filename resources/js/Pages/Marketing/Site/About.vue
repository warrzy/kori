<script setup lang="ts">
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
defineProps<{ nav: NavLink[]; seo: Seo }>();
</script>

<template>
    <MarketingLayout
        :title="seo.title"
        :description="seo.description"
        :noindex="seo.noindex"
        :nav="nav"
        canonical="/a-propos"
    >
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">À propos</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900">Conçu pour l'espace OHADA</h1>
                <p class="mt-4 max-w-2xl text-lg text-slate-600">
                    KORI CAISSE est un SaaS de gestion de caisse pour l'Afrique de l'Ouest et Centrale, conçu autour du
                    référentiel OHADA / SYSCOHADA révisé — sans revendiquer une certification officielle.
                </p>
            </div>
        </section>
        <section class="mx-auto max-w-3xl space-y-6 px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-slate-600">
                Nous construisons le produit lot par lot, avec des règles métier documentées — sans promettre ce qui
                n'est pas encore livré, sans témoignages ni statistiques inventés.
            </p>
            <p class="text-slate-600">
                Montants en unités mineures, isolation multi-entreprises, sessions de caisse immuables une fois
                validées : le socle est pensé pour la traçabilité avant d’élargir vers ventes, Mobile Money et
                comptabilité.
            </p>
            <div class="flex flex-wrap gap-3 pt-2">
                <AppButton href="/souscription">Démarrer</AppButton>
                <AppButton href="/contact" variant="secondary">Nous contacter</AppButton>
            </div>
        </section>
    </MarketingLayout>
</template>
