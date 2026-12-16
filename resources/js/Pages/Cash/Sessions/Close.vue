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
import type { CashSession, ClosureSummary } from '@/types/cash';
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    session: CashSession;
    denominations: Record<string, number>;
    expected: Money;
    breakdown: { key: string; label: string; amount: Money }[];
    closure: ClosureSummary;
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
            :subtitle="`Ouverte le ${dateTime(session.opened_at)} par ${session.opened_by?.name ?? '—'} · billetage ${session.currency}`"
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
                <AppCard title="Comptage physique (billetage)">
                    <CashCountInput
                        v-model:amount="form.amount"
                        v-model:quantities="form.denominations"
                        :denominations="denominations"
                        :currency="session.currency"
                        :error="form.errors.amount"
                    />
                </AppCard>

                <AppCard v-if="closure.payment_methods.length" title="Rapprochement par moyen de paiement">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-100 text-left text-slate-500">
                                    <th class="py-2 pr-2 font-medium">Moyen</th>
                                    <th class="py-2 pr-2 text-right font-medium">Entrées</th>
                                    <th class="py-2 pr-2 text-right font-medium">Sorties</th>
                                    <th class="py-2 text-right font-medium">Net</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="row in closure.payment_methods"
                                    :key="row.method"
                                    class="border-b border-slate-50"
                                    data-testid="payment-recon-row"
                                >
                                    <td class="py-2 pr-2">{{ row.label }}</td>
                                    <td class="py-2 pr-2 text-right tabular">{{ row.inflows.formatted }}</td>
                                    <td class="py-2 pr-2 text-right tabular">{{ row.outflows.formatted }}</td>
                                    <td class="py-2 text-right font-medium tabular">{{ row.net.formatted }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </AppCard>
            </div>

            <div class="space-y-6">
                <AppCard title="Solde théorique vs physique">
                    <dl class="space-y-2 text-sm">
                        <div v-for="line in breakdown" :key="line.key" class="flex justify-between gap-2">
                            <dt class="text-slate-500">{{ line.label }}</dt>
                            <dd class="tabular">{{ line.amount.formatted }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-t border-slate-100 pt-2 font-semibold">
                            <dt>Solde théorique</dt>
                            <dd class="text-brand-800 tabular" data-testid="expected">{{ expected.formatted }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 font-semibold">
                            <dt>Écart (+/−)</dt>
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
                        <div class="flex justify-between gap-2 border-t border-slate-100 pt-2 text-brand-800">
                            <dt>Report du fonds (prévisionnel)</dt>
                            <dd class="tabular" data-testid="float-carry">
                                {{
                                    form.amount === null
                                        ? (closure.float_carry?.formatted ?? '—')
                                        : formatMoney(form.amount, session.currency)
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
