<script setup lang="ts">
import CashCountInput from '@/Components/cash/CashCountInput.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import FormErrors from '@/Components/ui/FormErrors.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatMoney } from '@/composables/money';
import { useFormat } from '@/composables/useFormat';
import type { Money } from '@/types';
import type { CashSession } from '@/types/cash';
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

type ClosureTotals = {
    opening: Money;
    cashInflows: Money;
    cashOutflows: Money;
    netCashFlow: Money;
    theoretical: Money;
};

const props = defineProps<{
    session: CashSession;
    denominations: Record<string, number>;
    expected: Money;
    closureTotals: ClosureTotals;
    breakdown: { key: string; label: string; amount: Money }[];
}>();

const { dateTime } = useFormat();

const form = useForm<{ amount: number | null; denominations: Record<string, number>; note: string | null }>({
    amount: null,
    denominations: {},
    note: '',
});

const difference = computed(() => (form.amount === null ? null : form.amount - props.expected.amount));

function submit(): void {
    form.transform((data) => ({
        ...data,
        denominations: Object.keys(data.denominations).length ? data.denominations : null,
    })).post(route('cash.sessions.close', props.session.uuid));
}
</script>

<template>
    <AppLayout :title="`Clôture ${session.reference}`">
        <PageHeader
            :title="`Clôturer la session ${session.reference}`"
            :subtitle="`Ouverte le ${dateTime(session.opened_at)} par ${session.opened_by?.name ?? '—'}`"
        >
            <template #breadcrumb>
                <Link :href="route('cash.sessions.show', session.uuid)" class="text-sm text-brand-700 hover:underline"
                    >← Session</Link
                >
            </template>
        </PageHeader>

        <form class="grid gap-6 lg:grid-cols-3" novalidate @submit.prevent="submit">
            <div class="space-y-6 lg:col-span-2">
                <FormErrors :errors="form.errors" :keys="['session']" />
                <AppCard title="Comptage de clôture">
                    <CashCountInput
                        v-model:amount="form.amount"
                        v-model:quantities="form.denominations"
                        :denominations="denominations"
                        :currency="session.currency"
                        :error="form.errors.amount"
                    />
                </AppCard>
            </div>

            <div class="space-y-6">
                <AppCard title="Rapprochement espèces">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Fonds d'ouverture</dt>
                            <dd class="tabular" data-testid="closure-opening">{{ closureTotals.opening.formatted }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 text-emerald-800">
                            <dt>Encaissements espèces</dt>
                            <dd class="tabular" data-testid="closure-inflows">
                                {{ closureTotals.cashInflows.formatted }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2 text-red-800">
                            <dt>Décaissements espèces</dt>
                            <dd class="tabular" data-testid="closure-outflows">
                                − {{ closureTotals.cashOutflows.formatted }}
                            </dd>
                        </div>
                        <div
                            v-for="line in breakdown.filter((l) => l.key !== 'opening' && l.key !== 'movements')"
                            :key="line.key"
                            class="flex justify-between gap-2"
                        >
                            <dt class="text-slate-500">{{ line.label }}</dt>
                            <dd class="tabular">{{ line.amount.formatted }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-t border-slate-100 pt-2 font-semibold">
                            <dt>Solde théorique</dt>
                            <dd class="tabular" data-testid="expected">{{ expected.formatted }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 font-semibold">
                            <dt>Écart</dt>
                            <dd
                                class="tabular"
                                :class="
                                    difference === null
                                        ? 'text-slate-400'
                                        : difference === 0
                                          ? 'text-emerald-700'
                                          : 'text-red-700'
                                "
                                data-testid="closing-difference"
                            >
                                {{
                                    difference === null
                                        ? '—'
                                        : formatMoney(difference, session.currency, { signed: true })
                                }}
                            </dd>
                        </div>
                    </dl>
                    <TextareaField
                        v-if="difference !== null && difference !== 0"
                        id="note"
                        v-model="form.note"
                        class="mt-4"
                        label="Justification de l'écart"
                        required
                        :error="form.errors.note"
                    />
                    <p v-else-if="form.errors.note" class="mt-2 text-sm text-red-600" role="alert">
                        {{ form.errors.note }}
                    </p>
                </AppCard>
                <AppButton
                    type="submit"
                    block
                    :loading="form.processing"
                    :disabled="form.amount === null"
                    data-testid="submit-close"
                    >Clôturer la session</AppButton
                >
            </div>
        </form>
    </AppLayout>
</template>
