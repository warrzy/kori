<script setup lang="ts">
import DifferenceAmount from '@/Components/cash/DifferenceAmount.vue';
import SessionStatusBadge from '@/Components/cash/SessionStatusBadge.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppIcon from '@/Components/ui/AppIcon.vue';
import FormErrors from '@/Components/ui/FormErrors.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { denominationLabel, formatMoney } from '@/composables/money';
import { useFormat } from '@/composables/useFormat';
import type { Money } from '@/types';
import type { CashSession, ClosureSummary, Denominations } from '@/types/cash';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    session: CashSession;
    expected: Money | null;
    closure: ClosureSummary;
    can: { close: boolean; validate: boolean; export: boolean; report: boolean };
}>();

const { dateTime } = useFormat();
const validation = useForm<{ note: string | null }>({ note: '' });

const reportType = props.session.status === 'open' ? 'X' : 'Z';

function entries(denominations: Denominations | null): [string, number][] {
    return denominations ? Object.entries(denominations) : [];
}

function faceValue(key: string): number {
    return Number(key.split('_')[1] ?? 0) * (props.session.currency === 'CDF' ? 100 : 1);
}

function validate(): void {
    if (window.confirm('Valider définitivement cette session ? Elle ne pourra plus être modifiée.')) {
        validation.post(route('cash.sessions.validate', props.session.uuid), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout :title="`Session ${session.reference}`">
        <PageHeader :title="`Session ${session.reference}`" :subtitle="session.register?.name">
            <template #breadcrumb>
                <Link
                    v-if="session.register"
                    :href="route('cash.registers.show', session.register.uuid)"
                    class="text-sm text-brand-700 hover:underline"
                    >← {{ session.register.code }}</Link
                >
            </template>
            <template #actions>
                <SessionStatusBadge
                    :status="session.status"
                    :label="session.status_label"
                    data-testid="session-status"
                />
                <AppButton
                    v-if="can.report"
                    variant="secondary"
                    :href="route('hardware.reports.show', session.uuid)"
                    data-testid="report-xz"
                    >Rapport {{ reportType }}</AppButton
                >
                <AppButton
                    v-if="can.export"
                    native
                    variant="secondary"
                    :href="route('cash.sessions.report-pdf', session.uuid)"
                    data-testid="export-pdf"
                    >PDF</AppButton
                >
                <AppButton
                    v-if="can.export"
                    native
                    variant="secondary"
                    :href="route('cash.sessions.report-excel', session.uuid)"
                    data-testid="export-excel"
                    >Excel</AppButton
                >
                <AppButton
                    v-if="can.close"
                    :href="route('cash.sessions.close-form', session.uuid)"
                    data-testid="close-session"
                    >Clôturer</AppButton
                >
            </template>
        </PageHeader>

        <FormErrors class="mb-4 block" :errors="validation.errors" :keys="['session']" />

        <div class="grid gap-6 lg:grid-cols-2">
            <AppCard title="Ouverture">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Date</dt>
                        <dd>{{ dateTime(session.opened_at) }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Par</dt>
                        <dd>{{ session.opened_by?.name }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Fonds compté</dt>
                        <dd class="font-semibold tabular" data-testid="opening-amount">
                            {{ session.opening_amount.formatted }}
                        </dd>
                    </div>
                    <div v-if="session.opening_reference_amount" class="flex justify-between gap-2">
                        <dt class="text-slate-500">Clôture précédente (report)</dt>
                        <dd class="tabular">{{ session.opening_reference_amount.formatted }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Écart d'ouverture</dt>
                        <dd><DifferenceAmount :value="session.opening_difference" /></dd>
                    </div>
                    <div v-if="session.opening_note">
                        <dt class="text-slate-500">Justification</dt>
                        <dd class="mt-1 rounded-lg bg-slate-50 p-2">{{ session.opening_note }}</dd>
                    </div>
                </dl>
                <details v-if="entries(session.opening_denominations).length" class="mt-4 text-sm">
                    <summary class="cursor-pointer font-medium text-brand-700">Billetage</summary>
                    <ul class="mt-2 space-y-1">
                        <li
                            v-for="[key, qty] in entries(session.opening_denominations)"
                            :key="key"
                            class="flex justify-between"
                        >
                            <span>{{ qty }} × {{ denominationLabel(key, faceValue(key), session.currency) }}</span>
                            <span class="tabular">{{ formatMoney(qty * faceValue(key), session.currency) }}</span>
                        </li>
                    </ul>
                </details>
            </AppCard>

            <AppCard title="Clôture">
                <div v-if="session.status === 'open'" class="space-y-3 text-sm text-slate-600">
                    <p>Session en cours.</p>
                    <dl class="space-y-2">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Solde initial</dt>
                            <dd class="tabular">{{ closure.opening.formatted }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Entrées espèces</dt>
                            <dd class="text-emerald-700 tabular" data-testid="cash-inflows">
                                {{ closure.cash_inflows.formatted }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Sorties espèces</dt>
                            <dd class="text-red-700 tabular" data-testid="cash-outflows">
                                {{ closure.cash_outflows.formatted }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2 font-semibold">
                            <dt>Solde théorique</dt>
                            <dd class="text-brand-800 tabular">{{ expected?.formatted }}</dd>
                        </div>
                    </dl>
                </div>
                <dl v-else class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Date</dt>
                        <dd>{{ dateTime(session.closed_at) }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Par</dt>
                        <dd>{{ session.closed_by?.name }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Entrées espèces</dt>
                        <dd class="tabular" data-testid="cash-inflows">{{ closure.cash_inflows.formatted }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Sorties espèces</dt>
                        <dd class="tabular" data-testid="cash-outflows">{{ closure.cash_outflows.formatted }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Solde théorique</dt>
                        <dd class="tabular">{{ session.closing_expected_amount?.formatted }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Montant compté</dt>
                        <dd class="font-semibold tabular">{{ session.closing_counted_amount?.formatted }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Écart de clôture</dt>
                        <dd data-testid="session-difference">
                            <DifferenceAmount :value="session.closing_difference" />
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2 border-t border-slate-100 pt-2 font-medium text-brand-800">
                        <dt>Report du fonds</dt>
                        <dd class="tabular" data-testid="float-carry">{{ closure.float_carry?.formatted }}</dd>
                    </div>
                    <div v-if="session.closing_note">
                        <dt class="text-slate-500">Justification</dt>
                        <dd class="mt-1 rounded-lg bg-slate-50 p-2">{{ session.closing_note }}</dd>
                    </div>
                </dl>
                <details v-if="entries(session.closing_denominations).length" class="mt-4 text-sm">
                    <summary class="cursor-pointer font-medium text-brand-700">Billetage</summary>
                    <ul class="mt-2 space-y-1">
                        <li
                            v-for="[key, qty] in entries(session.closing_denominations)"
                            :key="key"
                            class="flex justify-between"
                        >
                            <span>{{ qty }} × {{ denominationLabel(key, faceValue(key), session.currency) }}</span>
                            <span class="tabular">{{ formatMoney(qty * faceValue(key), session.currency) }}</span>
                        </li>
                    </ul>
                </details>
            </AppCard>

            <AppCard
                v-if="closure.payment_methods.length"
                title="Rapprochement par moyen de paiement"
                class="lg:col-span-2"
            >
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

            <AppCard v-if="session.status === 'validated'" title="Validation" class="lg:col-span-2">
                <p class="flex items-center gap-2 text-sm text-emerald-800">
                    <AppIcon name="lock" class="size-4" />
                    Validée le {{ dateTime(session.validated_at) }} par {{ session.validated_by?.name }} — session
                    verrouillée.
                </p>
                <p v-if="session.validation_note" class="mt-2 rounded-lg bg-slate-50 p-2 text-sm">
                    {{ session.validation_note }}
                </p>
            </AppCard>

            <AppCard v-else-if="can.validate" title="Validation" class="lg:col-span-2">
                <form class="space-y-4" novalidate @submit.prevent="validate">
                    <TextareaField
                        id="validation_note"
                        v-model="validation.note"
                        label="Commentaire (facultatif)"
                        :rows="2"
                    />
                    <AppButton type="submit" :loading="validation.processing" data-testid="validate-session">
                        <AppIcon name="lock" class="size-4" /> Valider et verrouiller
                    </AppButton>
                </form>
            </AppCard>
        </div>
    </AppLayout>
</template>
