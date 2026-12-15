<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';

interface PlanCard {
    code: string;
    name: string;
    description: string | null;
    monthly_label: string;
    yearly_label: string;
    trial_days: number;
}
interface NavLink {
    label: string;
    href: string;
}
interface Seo {
    title: string;
    description: string;
    noindex: boolean;
}
defineProps<{ nav: NavLink[]; seo: Seo; plans: PlanCard[] }>();
</script>

<template>
    <MarketingLayout :title="seo.title" :description="seo.description" :noindex="seo.noindex" :nav="nav">
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Tarifs</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900">Offres KORI CAISSE</h1>
                <p class="mt-4 max-w-2xl text-lg text-slate-600">
                    Les tarifs sont gérés dans le Super Admin. Aucun montant n'est inventé ici : « Tarif à définir »
                    tant que le métier n'a pas validé.
                </p>
            </div>
        </section>
        <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-6 lg:grid-cols-2">
                <article
                    v-for="plan in plans"
                    :key="plan.code"
                    class="flex flex-col rounded-2xl bg-white p-6 ring-1 ring-slate-200"
                >
                    <h2 class="text-2xl font-bold text-slate-900">{{ plan.name }}</h2>
                    <p class="mt-2 flex-1 text-sm text-slate-600">{{ plan.description }}</p>
                    <dl class="mt-6 space-y-2 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Mensuel</dt>
                            <dd class="font-semibold text-brand-800">{{ plan.monthly_label }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Annuel</dt>
                            <dd class="font-semibold text-brand-800">{{ plan.yearly_label }}</dd>
                        </div>
                        <div v-if="plan.trial_days" class="flex justify-between gap-4">
                            <dt class="text-slate-500">Essai</dt>
                            <dd>{{ plan.trial_days }} jours</dd>
                        </div>
                    </dl>
                    <AppButton class="mt-6" href="/souscription">Choisir {{ plan.name }}</AppButton>
                </article>
            </div>
            <p class="mt-8 text-center text-sm text-slate-500">
                Besoin d'un devis sur mesure ?
                <a href="/contact" class="font-semibold text-brand-700">Contactez-nous</a>.
            </p>
        </section>
    </MarketingLayout>
</template>
