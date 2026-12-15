<script setup lang="ts">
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
    <MarketingLayout :title="seo.title" :description="seo.description" :noindex="seo.noindex" :nav="nav">
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">À propos</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900">Conçu pour l'espace OHADA</h1>
                <p class="mt-4 max-w-2xl text-lg text-slate-600">
                    KORI CAISSE est un SaaS de gestion de caisse pour l'Afrique de l'Ouest et Centrale, conforme OHADA /
                    SYSCOHADA révisé.
                </p>
            </div>
        </section>
        <section class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-slate-600">
                Nous construisons le produit lot par lot, avec des règles métier documentées — sans promettre ce qui
                n'est pas encore livré.
            </p>
        </section>
    </MarketingLayout>
</template>
