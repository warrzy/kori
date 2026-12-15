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
</script>

<template>
    <MarketingLayout :title="seo.title" :description="seo.description" :noindex="seo.noindex" :nav="nav">
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Matériel</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900">Terminaux et périphériques</h1>
                <p class="mt-4 max-w-2xl text-lg text-slate-600">
                    KORI CAISSE propose des fondations POS (interfaces, simulateurs, ESC/POS).
                    <strong class="font-semibold text-slate-800"
                        >Aucune compatibilité matérielle physique n'est déclarée</strong
                    >
                    sans test en conditions réelles.
                </p>
            </div>
        </section>
        <section class="mx-auto max-w-6xl space-y-4 px-4 py-12 sm:px-6 lg:px-8">
            <div class="rounded-2xl bg-amber-50 p-5 ring-1 ring-amber-200">
                <p class="text-sm font-medium text-amber-900">
                    Les pilotes réels et la certification matériel sont
                    <ComingSoonBadge class="align-middle" :label="comingSoonLabel" /> — le simulateur sert uniquement à
                    la recette logicielle.
                </p>
            </div>
            <p class="text-slate-600">
                Imprimantes tickets, tiroirs, afficheurs et terminaux de paiement seront documentés au fur et à mesure
                des validations terrain.
            </p>
        </section>
    </MarketingLayout>
</template>
