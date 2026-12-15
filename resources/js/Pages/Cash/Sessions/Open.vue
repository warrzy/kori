<script setup lang="ts">
import CashCountInput from '@/Components/cash/CashCountInput.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import FormErrors from '@/Components/ui/FormErrors.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatMoney } from '@/composables/money';
import { uuid } from '@/composables/uuid';
import type { Money } from '@/types';
import type { CashRegister } from '@/types/cash';
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    register: CashRegister;
    denominations: Record<string, number>;
    referenceAmount: Money | null;
}>();

// Référence d'idempotence (R-SES-10) : un double envoi n'ouvre jamais deux sessions.
const form = useForm<{
    amount: number | null;
    denominations: Record<string, number>;
    note: string | null;
    client_reference: string;
}>({
    amount: null,
    denominations: {},
    note: '',
    client_reference: uuid(),
});

const difference = computed(() =>
    props.referenceAmount && form.amount !== null ? form.amount - props.referenceAmount.amount : 0,
);

function submit(): void {
    form.transform((data) => ({
        ...data,
        denominations: Object.keys(data.denominations).length ? data.denominations : null,
    })).post(route('cash.sessions.store', props.register.uuid));
}
</script>

<template>
    <AppLayout :title="`Ouverture — ${register.name}`">
        <PageHeader :title="`Ouvrir ${register.name}`" subtitle="Comptez le fonds de caisse présent dans le tiroir.">
            <template #breadcrumb>
                <Link :href="route('cash.registers.show', register.uuid)" class="text-sm text-brand-700 hover:underline"
                    >← {{ register.code }}</Link
                >
            </template>
        </PageHeader>

        <form class="space-y-6" novalidate @submit.prevent="submit">
            <FormErrors :errors="form.errors" :keys="['register', 'client_reference']" />

            <AppCard title="Comptage du fonds de caisse">
                <CashCountInput
                    v-model:amount="form.amount"
                    v-model:quantities="form.denominations"
                    :denominations="denominations"
                    :currency="register.currency"
                    :error="form.errors.amount"
                />
            </AppCard>

            <AppCard v-if="referenceAmount" title="Contrôle d'ouverture">
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Compté à la dernière clôture</dt>
                        <dd class="font-medium tabular">{{ referenceAmount.formatted }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Écart d'ouverture</dt>
                        <dd
                            class="font-semibold tabular"
                            :class="difference === 0 ? 'text-emerald-700' : 'text-amber-700'"
                            data-testid="opening-difference"
                        >
                            {{ formatMoney(difference, register.currency, { signed: true }) }}
                        </dd>
                    </div>
                </dl>
                <TextareaField
                    v-if="difference !== 0"
                    id="note"
                    v-model="form.note"
                    class="mt-4"
                    label="Justification de l'écart"
                    required
                    :error="form.errors.note"
                />
            </AppCard>
            <p v-else-if="form.errors.note" class="text-sm text-red-600" role="alert">{{ form.errors.note }}</p>

            <div class="flex justify-end gap-2">
                <AppButton variant="secondary" :href="route('cash.registers.show', register.uuid)">Annuler</AppButton>
                <AppButton
                    type="submit"
                    :loading="form.processing"
                    :disabled="form.amount === null"
                    data-testid="submit-open"
                    >Ouvrir la session</AppButton
                >
            </div>
        </form>
    </AppLayout>
</template>
