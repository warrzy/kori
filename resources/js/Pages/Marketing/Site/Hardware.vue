<script setup lang="ts">
import ComingSoonBadge from '@/Components/marketing/ComingSoonBadge.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { MonitorSmartphone, Printer, TabletSmartphone } from '@lucide/vue';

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

const foundations = [
    {
        icon: MonitorSmartphone,
        title: 'Interfaces POS',
        text: 'Contrats et écrans pour préparer un poste de caisse — sans matériel imposé.',
    },
    {
        icon: Printer,
        title: 'ESC/POS (logiciel)',
        text: 'Fondations d’impression ticket côté logiciel ; aucun pilote physique certifié ici.',
    },
    {
        icon: TabletSmartphone,
        title: 'Simulateur',
        text: 'Recette logicielle uniquement — ne prouve pas la compatibilité d’un périphérique réel.',
    },
];
</script>

<template>
    <MarketingLayout
        :title="seo.title"
        :description="seo.description"
        :noindex="seo.noindex"
        :nav="nav"
        canonical="/materiel"
    >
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
        <section class="mx-auto max-w-6xl space-y-8 px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-5 md:grid-cols-3">
                <article
                    v-for="item in foundations"
                    :key="item.title"
                    class="rounded-2xl bg-white p-6 ring-1 ring-slate-200"
                >
                    <span class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-700">
                        <component :is="item.icon" class="size-5" />
                    </span>
                    <h2 class="mt-4 text-lg font-semibold text-slate-900">{{ item.title }}</h2>
                    <p class="mt-2 text-sm text-slate-600">{{ item.text }}</p>
                </article>
            </div>
            <div class="rounded-2xl bg-amber-50 p-5 ring-1 ring-amber-200">
                <p class="text-sm font-medium text-amber-900">
                    Les pilotes réels et la certification matériel sont
                    <ComingSoonBadge class="align-middle" :label="comingSoonLabel" /> — le simulateur sert uniquement à
                    la recette logicielle.
                </p>
            </div>
            <p class="text-slate-600">
                Imprimantes tickets, tiroirs, afficheurs et terminaux de paiement seront documentés au fur et à mesure
                des validations terrain. Aucune marque ni modèle n’est listé comme compatible tant que ce n’est pas
                vérifié.
            </p>
        </section>
    </MarketingLayout>
</template>
