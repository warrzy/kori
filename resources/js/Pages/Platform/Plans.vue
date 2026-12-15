<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppModal from '@/Components/ui/AppModal.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import type { CurrencyCode, Money, Option } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface PlanRow {
    uuid: string;
    code: string;
    name: string;
    description: string | null;
    currency: CurrencyCode;
    monthly_price: Money | null;
    yearly_price: Money | null;
    trial_days: number;
    limits: Record<string, number | null>;
    features: Record<string, boolean>;
    is_active: boolean;
    is_public: boolean;
    sort_order: number;
    subscriptions: number;
}

const props = defineProps<{
    plans: PlanRow[];
    limits: Option[];
    features: Option[];
    currencies: { value: CurrencyCode; label: string; symbol: string; decimals: number }[];
}>();

const showForm = ref(false);
const editing = ref<PlanRow | null>(null);

function emptyLimits(): Record<string, number | null> {
    return Object.fromEntries(props.limits.map((l) => [l.value, null]));
}

function emptyFeatures(): Record<string, boolean> {
    return Object.fromEntries(props.features.map((f) => [f.value, false]));
}

const form = useForm({
    code: '',
    name: '',
    description: null as string | null,
    currency: 'XOF' as CurrencyCode,
    monthly_price: null as number | null,
    yearly_price: null as number | null,
    trial_days: 14,
    is_active: true,
    is_public: true,
    sort_order: 0,
    limits: emptyLimits(),
    features: emptyFeatures(),
});

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.currency = 'XOF';
    form.trial_days = 14;
    form.is_active = true;
    form.is_public = true;
    form.sort_order = props.plans.length;
    form.limits = emptyLimits();
    form.features = emptyFeatures();
    form.clearErrors();
    showForm.value = true;
}

function openEdit(plan: PlanRow): void {
    editing.value = plan;
    form.code = plan.code;
    form.name = plan.name;
    form.description = plan.description;
    form.currency = plan.currency;
    form.monthly_price = plan.monthly_price?.amount ?? null;
    form.yearly_price = plan.yearly_price?.amount ?? null;
    form.trial_days = plan.trial_days;
    form.is_active = plan.is_active;
    form.is_public = plan.is_public;
    form.sort_order = plan.sort_order;
    form.limits = { ...emptyLimits(), ...plan.limits };
    form.features = { ...emptyFeatures(), ...plan.features };
    form.clearErrors();
    showForm.value = true;
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false;
            editing.value = null;
        },
    };
    if (editing.value) {
        form.put(route('platform.plans.update', editing.value.uuid), options);
    } else {
        form.post(route('platform.plans.store'), options);
    }
}

function limitLabel(value: number | null): string {
    return value === null ? 'Illimité' : String(value);
}
</script>

<template>
    <PlatformLayout title="Offres">
        <PageHeader
            title="Offres commerciales"
            subtitle="Limites et fonctionnalités configurables — pas de suppression, désactivation uniquement."
        >
            <template #actions>
                <AppButton @click="openCreate">Nouvelle offre</AppButton>
            </template>
        </PageHeader>

        <EmptyState
            v-if="!plans.length"
            icon="register"
            title="Aucune offre"
            description="Créez la première offre commerciale."
        >
            <AppButton @click="openCreate">Créer une offre</AppButton>
        </EmptyState>

        <div v-else class="grid gap-4 lg:grid-cols-2">
            <AppCard
                v-for="plan in plans"
                :key="plan.uuid"
                :title="plan.name"
                :description="plan.description ?? undefined"
            >
                <template #actions>
                    <StatusBadge
                        :tone="plan.is_active ? 'success' : 'neutral'"
                        :label="plan.is_active ? 'Active' : 'Inactive'"
                    />
                    <StatusBadge
                        :tone="plan.is_public ? 'info' : 'neutral'"
                        :label="plan.is_public ? 'Publique' : 'Privée'"
                    />
                </template>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Code</dt>
                        <dd class="font-medium text-slate-900">{{ plan.code }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Mensuel</dt>
                        <dd class="font-medium text-slate-900">{{ plan.monthly_price?.formatted ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Annuel</dt>
                        <dd class="font-medium text-slate-900">{{ plan.yearly_price?.formatted ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Essai</dt>
                        <dd class="font-medium text-slate-900">{{ plan.trial_days }} j</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Abonnements</dt>
                        <dd class="font-medium text-slate-900">{{ plan.subscriptions }}</dd>
                    </div>
                </dl>
                <ul class="mt-4 space-y-1 border-t border-slate-100 pt-3 text-sm text-slate-600">
                    <li v-for="limit in limits" :key="limit.value">
                        {{ limit.label }} : {{ limitLabel(plan.limits[limit.value] ?? null) }}
                    </li>
                </ul>
                <ul class="mt-2 space-y-1 text-sm text-slate-600">
                    <li v-for="feature in features" :key="feature.value">
                        {{ feature.label }} :
                        {{ plan.features[feature.value] ? 'oui' : 'non' }}
                    </li>
                </ul>
                <div class="mt-4">
                    <AppButton size="sm" variant="secondary" @click="openEdit(plan)">Modifier</AppButton>
                </div>
            </AppCard>
        </div>

        <AppModal
            :show="showForm"
            :title="editing ? `Modifier « ${editing.name} »` : 'Nouvelle offre'"
            @close="showForm = false"
        >
            <form class="max-h-[70vh] space-y-4 overflow-y-auto pr-1" novalidate @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <TextField
                        id="code"
                        v-model="form.code"
                        label="Code"
                        required
                        :error="form.errors.code"
                        hint="Minuscules, chiffres et tirets."
                    />
                    <TextField id="name" v-model="form.name" label="Nom" required :error="form.errors.name" />
                </div>
                <TextareaField
                    id="description"
                    v-model="form.description"
                    label="Description"
                    :error="form.errors.description"
                />
                <SelectField
                    id="currency"
                    v-model="form.currency"
                    label="Devise"
                    required
                    :options="currencies.map((c) => ({ value: c.value, label: c.label }))"
                    :error="form.errors.currency"
                />
                <div class="grid gap-4 sm:grid-cols-2">
                    <TextField
                        id="monthly_price"
                        v-model="form.monthly_price"
                        label="Tarif mensuel (unités mineures)"
                        type="number"
                        inputmode="numeric"
                        :error="form.errors.monthly_price"
                    />
                    <TextField
                        id="yearly_price"
                        v-model="form.yearly_price"
                        label="Tarif annuel (unités mineures)"
                        type="number"
                        inputmode="numeric"
                        :error="form.errors.yearly_price"
                    />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <TextField
                        id="trial_days"
                        v-model="form.trial_days"
                        label="Jours d’essai"
                        type="number"
                        inputmode="numeric"
                        required
                        :error="form.errors.trial_days"
                    />
                    <TextField
                        id="sort_order"
                        v-model="form.sort_order"
                        label="Ordre d’affichage"
                        type="number"
                        inputmode="numeric"
                        required
                        :error="form.errors.sort_order"
                    />
                </div>
                <div class="flex flex-wrap gap-4 text-sm">
                    <label class="flex items-center gap-2 text-slate-700">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="rounded border-slate-300 text-brand-700"
                        />
                        Offre active
                    </label>
                    <label class="flex items-center gap-2 text-slate-700">
                        <input
                            v-model="form.is_public"
                            type="checkbox"
                            class="rounded border-slate-300 text-brand-700"
                        />
                        Visible publiquement
                    </label>
                </div>

                <fieldset class="space-y-3 rounded-lg border border-slate-200 p-3">
                    <legend class="px-1 text-sm font-semibold text-slate-900">Limites</legend>
                    <p class="text-xs text-slate-500">Laisser vide = illimité.</p>
                    <div v-for="limit in limits" :key="limit.value" class="grid gap-2 sm:grid-cols-2 sm:items-center">
                        <label :for="`limit_${limit.value}`" class="text-sm text-slate-700">{{ limit.label }}</label>
                        <input
                            :id="`limit_${limit.value}`"
                            v-model="form.limits[limit.value]"
                            type="number"
                            class="block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-600 focus:ring-brand-600"
                        />
                    </div>
                </fieldset>

                <fieldset class="space-y-3 rounded-lg border border-slate-200 p-3">
                    <legend class="px-1 text-sm font-semibold text-slate-900">Fonctionnalités</legend>
                    <label
                        v-for="feature in features"
                        :key="feature.value"
                        class="flex items-center gap-2 text-sm text-slate-700"
                    >
                        <input
                            v-model="form.features[feature.value]"
                            type="checkbox"
                            class="rounded border-slate-300 text-brand-700"
                        />
                        {{ feature.label }}
                    </label>
                </fieldset>

                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" @click="showForm = false">Annuler</AppButton>
                    <AppButton type="submit" :loading="form.processing">{{
                        editing ? 'Enregistrer' : 'Créer'
                    }}</AppButton>
                </div>
            </form>
        </AppModal>
    </PlatformLayout>
</template>
