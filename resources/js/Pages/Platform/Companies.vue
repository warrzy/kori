<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppModal from '@/Components/ui/AppModal.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Paginated } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface SubscriptionSummary {
    uuid: string;
    status: string;
    status_label: string;
    billing_cycle: string;
    billing_cycle_label: string;
    plan: { uuid: string; code: string; name: string } | null;
}

interface CompanyRow {
    uuid: string;
    name: string;
    country: string;
    currency: string;
    status: string;
    suspension_reason: string | null;
    created_at: string;
    users: number;
    registers: number;
    terminals: number;
    subscription: SubscriptionSummary | null;
}

const props = defineProps<{
    companies: Paginated<CompanyRow>;
    filters: { q: string | null; status: string | null };
    plans: { uuid: string; name: string; code: string }[];
}>();

const { date } = useFormat();
const q = ref(props.filters.q ?? '');
const status = ref(props.filters.status ?? '');

const suspendTarget = ref<CompanyRow | null>(null);
const planTarget = ref<CompanyRow | null>(null);

const suspendForm = useForm({ reason: '' });
const planForm = useForm<{ plan: string | null; billing_cycle: string | null }>({
    plan: null,
    billing_cycle: 'monthly',
});

function search(): void {
    router.get(
        route('platform.companies'),
        { q: q.value || undefined, status: status.value || undefined },
        { preserveState: true, replace: true },
    );
}

function openSuspend(company: CompanyRow): void {
    suspendTarget.value = company;
    suspendForm.reset();
    suspendForm.clearErrors();
}

function submitSuspend(): void {
    if (!suspendTarget.value) return;
    suspendForm.post(route('platform.companies.suspend', suspendTarget.value.uuid), {
        preserveScroll: true,
        onSuccess: () => {
            suspendTarget.value = null;
            suspendForm.reset();
        },
    });
}

function reactivate(company: CompanyRow): void {
    if (!window.confirm(`Réactiver « ${company.name} » ?`)) return;
    router.post(route('platform.companies.reactivate', company.uuid), {}, { preserveScroll: true });
}

function openPlan(company: CompanyRow): void {
    planTarget.value = company;
    planForm.plan = company.subscription?.plan?.uuid ?? props.plans[0]?.uuid ?? null;
    planForm.billing_cycle = company.subscription?.billing_cycle ?? 'monthly';
    planForm.clearErrors();
}

function submitPlan(): void {
    if (!planTarget.value) return;
    planForm.post(route('platform.companies.plan', planTarget.value.uuid), {
        preserveScroll: true,
        onSuccess: () => {
            planTarget.value = null;
        },
    });
}
</script>

<template>
    <PlatformLayout title="Entreprises">
        <PageHeader title="Entreprises" subtitle="Suspension, réactivation et attribution d’offres." />

        <AppCard class="mb-6">
            <form class="flex flex-col gap-3 sm:flex-row sm:items-end" @submit.prevent="search">
                <div class="flex-1">
                    <TextField id="q" v-model="q" label="Recherche" placeholder="Nom de l’entreprise" />
                </div>
                <div class="w-full sm:w-48">
                    <SelectField
                        id="status"
                        v-model="status"
                        label="Statut"
                        :options="[
                            { value: '', label: 'Tous' },
                            { value: 'active', label: 'Actives' },
                            { value: 'suspended', label: 'Suspendues' },
                        ]"
                    />
                </div>
                <AppButton type="submit" variant="secondary">Filtrer</AppButton>
            </form>
        </AppCard>

        <AppCard>
            <EmptyState v-if="!companies.data.length" icon="building" title="Aucune entreprise" />
            <ul v-else class="divide-y divide-slate-100">
                <li
                    v-for="company in companies.data"
                    :key="company.uuid"
                    class="flex flex-col gap-3 py-4 lg:flex-row lg:items-center lg:justify-between"
                >
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-semibold text-slate-900">{{ company.name }}</p>
                            <StatusBadge
                                :tone="company.status === 'suspended' ? 'danger' : 'success'"
                                :label="company.status === 'suspended' ? 'Suspendue' : 'Active'"
                            />
                        </div>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ company.country }} · {{ company.currency }} · créée le {{ date(company.created_at) }}
                        </p>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ company.users }} utilisateur(s) · {{ company.registers }} caisse(s) ·
                            {{ company.terminals }} terminal(aux)
                            <span v-if="company.subscription">
                                · {{ company.subscription.plan?.name ?? '—' }} ({{ company.subscription.status_label }})
                            </span>
                            <span v-else> · aucun abonnement</span>
                        </p>
                        <p v-if="company.suspension_reason" class="mt-1 text-sm text-red-700">
                            Motif : {{ company.suspension_reason }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <AppButton size="sm" variant="secondary" @click="openPlan(company)"
                            >Attribuer une offre</AppButton
                        >
                        <AppButton
                            v-if="company.status !== 'suspended'"
                            size="sm"
                            variant="danger"
                            @click="openSuspend(company)"
                            >Suspendre</AppButton
                        >
                        <AppButton v-else size="sm" @click="reactivate(company)">Réactiver</AppButton>
                    </div>
                </li>
            </ul>
            <AppPagination
                :links="companies.links"
                :from="companies.from"
                :to="companies.to"
                :total="companies.total"
            />
        </AppCard>

        <AppModal :show="!!suspendTarget" title="Suspendre l’entreprise" @close="suspendTarget = null">
            <form class="space-y-4" novalidate @submit.prevent="submitSuspend">
                <p class="text-sm text-slate-600">
                    Les membres de <strong>{{ suspendTarget?.name }}</strong> ne pourront plus utiliser KORI tant que
                    l’entreprise est suspendue.
                </p>
                <TextareaField
                    id="reason"
                    v-model="suspendForm.reason"
                    label="Motif"
                    required
                    :error="suspendForm.errors.reason"
                />
                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" @click="suspendTarget = null">Annuler</AppButton>
                    <AppButton type="submit" variant="danger" :loading="suspendForm.processing">Suspendre</AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :show="!!planTarget" title="Attribuer une offre" @close="planTarget = null">
            <form class="space-y-4" novalidate @submit.prevent="submitPlan">
                <p class="text-sm text-slate-600">Entreprise : {{ planTarget?.name }}</p>
                <SelectField
                    id="plan"
                    v-model="planForm.plan"
                    label="Offre"
                    required
                    :options="plans.map((p) => ({ value: p.uuid, label: `${p.name} (${p.code})` }))"
                    :error="planForm.errors.plan"
                />
                <SelectField
                    id="billing_cycle"
                    v-model="planForm.billing_cycle"
                    label="Cycle de facturation"
                    required
                    :options="[
                        { value: 'monthly', label: 'Mensuel' },
                        { value: 'yearly', label: 'Annuel' },
                    ]"
                    :error="planForm.errors.billing_cycle"
                />
                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" @click="planTarget = null">Annuler</AppButton>
                    <AppButton type="submit" :loading="planForm.processing">Attribuer</AppButton>
                </div>
            </form>
        </AppModal>
    </PlatformLayout>
</template>
