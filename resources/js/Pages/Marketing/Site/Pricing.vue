<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { computed } from 'vue';

interface PlanCard {
    code: string;
    name: string;
    description: string | null;
    monthly_label: string;
    yearly_label: string;
    trial_days: number;
    limits?: Record<string, number | null>;
    features?: Record<string, boolean>;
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

const props = defineProps<{ nav: NavLink[]; seo: Seo; plans: PlanCard[] }>();

function formatLimit(value: number | null | undefined): string {
    if (value === null || value === undefined) {
        return 'Illimité';
    }

    return new Intl.NumberFormat('fr-FR').format(value);
}

const comparatorRows = computed(() => {
    const rows: { key: string; label: string; values: string[] }[] = [
        {
            key: 'monthly',
            label: 'Mensuel',
            values: props.plans.map((p) => p.monthly_label),
        },
        {
            key: 'yearly',
            label: 'Annuel',
            values: props.plans.map((p) => p.yearly_label),
        },
        {
            key: 'trial',
            label: 'Essai',
            values: props.plans.map((p) => (p.trial_days ? `${p.trial_days} jours` : '—')),
        },
        {
            key: 'users',
            label: 'Utilisateurs',
            values: props.plans.map((p) => formatLimit(p.limits?.users)),
        },
        {
            key: 'registers',
            label: 'Caisses',
            values: props.plans.map((p) => formatLimit(p.limits?.registers)),
        },
        {
            key: 'establishments',
            label: 'Établissements',
            values: props.plans.map((p) => formatLimit(p.limits?.establishments)),
        },
        {
            key: 'terminals',
            label: 'Terminaux',
            values: props.plans.map((p) => formatLimit(p.limits?.terminals)),
        },
        {
            key: 'storage',
            label: 'Stockage (Mo)',
            values: props.plans.map((p) => formatLimit(p.limits?.storage_mb)),
        },
        {
            key: 'api',
            label: 'API',
            values: props.plans.map((p) => (p.features?.api ? 'Oui' : 'Non')),
        },
        {
            key: 'reports',
            label: 'Rapports avancés',
            values: props.plans.map((p) => (p.features?.advanced_reports ? 'Oui' : 'Non')),
        },
        {
            key: 'offline',
            label: 'Hors ligne (cible)',
            values: props.plans.map((p) => (p.features?.offline ? 'Oui' : 'Non')),
        },
    ];

    return rows;
});
</script>

<template>
    <MarketingLayout
        :title="seo.title"
        :description="seo.description"
        :noindex="seo.noindex"
        :nav="nav"
        canonical="/tarifs"
    >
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
        </section>

        <!-- Comparateur -->
        <section class="border-t border-slate-200 bg-white py-14" data-testid="pricing-comparator">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-2xl font-bold tracking-tight text-slate-900">Comparateur d’offres</h2>
                <p class="mt-2 max-w-2xl text-sm text-slate-600">
                    Limites et options issues des offres Super Admin. Les montants restent « Tarif à définir » tant
                    qu’ils ne sont pas validés métier.
                </p>
                <div class="mt-8 overflow-x-auto rounded-2xl ring-1 ring-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-surface">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold text-slate-700">Critère</th>
                                <th
                                    v-for="plan in plans"
                                    :key="plan.code"
                                    scope="col"
                                    class="px-4 py-3 font-semibold text-slate-900"
                                >
                                    {{ plan.name }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr v-for="row in comparatorRows" :key="row.key">
                                <th scope="row" class="px-4 py-3 font-medium whitespace-nowrap text-slate-600">
                                    {{ row.label }}
                                </th>
                                <td
                                    v-for="(value, idx) in row.values"
                                    :key="`${row.key}-${idx}`"
                                    class="px-4 py-3 whitespace-nowrap text-slate-900"
                                >
                                    {{ value }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <p class="mx-auto max-w-6xl px-4 pb-14 text-center text-sm text-slate-500 sm:px-6 lg:px-8">
            Besoin d'un devis sur mesure ?
            <a href="/contact" class="font-semibold text-brand-700">Contactez-nous</a>.
        </p>
    </MarketingLayout>
</template>
