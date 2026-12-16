<script setup lang="ts">
import SectionHeading from '@/Components/marketing/SectionHeading.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { Building2, Store, Users, UtensilsCrossed } from '@lucide/vue';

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

const solutions = [
    {
        icon: Store,
        title: 'Boutique et commerce',
        text: 'Une ou plusieurs caisses, billetage d’ouverture et clôture, rôles séparés pour caissier et responsable.',
    },
    {
        icon: UtensilsCrossed,
        title: 'Services et restauration',
        text: 'Équipes en rotation, besoin de sessions nettes et d’un journal d’audit lisible.',
    },
    {
        icon: Building2,
        title: 'Multi-établissements',
        text: 'Plusieurs entreprises sous le même propriétaire, avec isolation stricte des données (company_id).',
    },
    {
        icon: Users,
        title: 'Organisation avec contrôle',
        text: 'Propriétaire, administrateur, gestionnaire, caissier, comptable — chacun dans son périmètre.',
    },
];
</script>

<template>
    <MarketingLayout
        :title="seo.title"
        :description="seo.description"
        :noindex="seo.noindex"
        :nav="nav"
        canonical="/solutions"
    >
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

        <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
            <SectionHeading
                title="Des usages concrets, sans promesses inventées"
                subtitle="Nous décrivons le socle livré. Les modules métier avancés arriveront lot par lot."
            />
            <div class="mt-12 grid gap-6 md:grid-cols-2">
                <article
                    v-for="s in solutions"
                    :key="s.title"
                    class="rounded-2xl bg-white p-6 ring-1 ring-slate-200"
                >
                    <span class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-700">
                        <component :is="s.icon" class="size-5" />
                    </span>
                    <h2 class="mt-4 text-lg font-semibold text-slate-900">{{ s.title }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ s.text }}</p>
                </article>
            </div>
            <div class="mt-12 flex flex-wrap justify-center gap-3">
                <AppButton href="/souscription">Démarrer</AppButton>
                <AppButton href="/demo" variant="secondary">Demander une démo</AppButton>
            </div>
        </section>
    </MarketingLayout>
</template>
