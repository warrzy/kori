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
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Solutions</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900">Adapté à votre organisation</h1>
                <p class="mt-4 max-w-2xl text-lg text-slate-600">
                    KORI CAISSE s'adresse aux entreprises de l'espace OHADA qui ont besoin d'une caisse traçable,
                    multi-utilisateurs et prête pour la suite commerciale.
                </p>
            </div>
        </section>
        <section class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-slate-600">
                Boutique unique ou multi-établissements : le socle multi-entreprises et les rôles permettent de démarrer
                simplement.
            </p>
        </section>
    </MarketingLayout>
</template>
