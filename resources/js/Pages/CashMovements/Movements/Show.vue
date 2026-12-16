<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import FormErrors from '@/Components/ui/FormErrors.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Money } from '@/types';
import type { CashMovement } from '@/types/movements';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    movement: CashMovement;
    expectedBalance: Money | null;
    cashAlert: boolean;
    can: { reverse: boolean; reprint: boolean };
}>();

const { dateTime } = useFormat();
const reverseForm = useForm<{ note: string | null }>({ note: '' });

function reverse(): void {
    if (window.confirm('Contre-passer ce mouvement ? Une écriture inverse sera créée.')) {
        reverseForm.post(route('cash.movements.reverse', props.movement.uuid), { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout :title="`Mouvement ${movement.number}`">
        <PageHeader :title="movement.number" :subtitle="movement.label">
            <template #breadcrumb>
                <Link :href="route('cash.movements.index')" class="text-sm text-brand-700 hover:underline"
                    >← Mouvements</Link
                >
            </template>
            <template #actions>
                <StatusBadge :tone="movement.type === 'inflow' ? 'success' : 'danger'" :label="movement.type_label" />
                <StatusBadge tone="neutral" :label="movement.status_label" />
                <AppButton
                    variant="secondary"
                    :href="route('cash.movements.voucher', { movement: movement.uuid, width: 80 })"
                    data-testid="voucher-80"
                    >Bon 80 mm</AppButton
                >
                <AppButton
                    variant="secondary"
                    :href="route('cash.movements.voucher', { movement: movement.uuid, width: 58 })"
                    data-testid="voucher-58"
                    >Bon 58 mm</AppButton
                >
            </template>
        </PageHeader>

        <p
            v-if="cashAlert"
            class="mb-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900 ring-1 ring-amber-200"
            role="status"
        >
            Seuil d’alerte de caisse atteint.
        </p>

        <div class="grid gap-6 lg:grid-cols-2">
            <AppCard title="Détail">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Montant</dt>
                        <dd class="font-semibold tabular-nums">{{ movement.amount.formatted }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Moyen</dt>
                        <dd>{{ movement.payment_method_label }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Caisse</dt>
                        <dd>{{ movement.register?.code }} — {{ movement.register?.name }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Session</dt>
                        <dd>{{ movement.session?.reference ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Catégorie</dt>
                        <dd>{{ movement.category?.name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Tiers</dt>
                        <dd>{{ movement.party?.name ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Saisi le</dt>
                        <dd>{{ dateTime(movement.recorded_at) }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Par</dt>
                        <dd>{{ movement.recorded_by?.name }}</dd>
                    </div>
                    <div v-if="movement.note" class="pt-2">
                        <dt class="text-slate-500">Note</dt>
                        <dd class="mt-1 text-slate-800">{{ movement.note }}</dd>
                    </div>
                </dl>
            </AppCard>

            <div class="space-y-6">
                <AppCard v-if="expectedBalance" title="Solde théorique session">
                    <p class="text-2xl font-bold text-brand-800 tabular-nums">{{ expectedBalance.formatted }}</p>
                </AppCard>

                <AppCard v-if="movement.attachments.length" title="Justificatifs">
                    <ul class="space-y-2 text-sm">
                        <li v-for="a in movement.attachments" :key="a.uuid">
                            <a
                                class="text-brand-800 hover:underline"
                                :href="
                                    route('cash.movements.attachment', { movement: movement.uuid, attachment: a.uuid })
                                "
                                >{{ a.original_name }}</a
                            >
                        </li>
                    </ul>
                </AppCard>

                <AppCard v-if="can.reverse" title="Contre-passation">
                    <FormErrors
                        class="mb-3 block"
                        :errors="reverseForm.errors"
                        :keys="['movement', 'session', 'amount', 'register']"
                    />
                    <TextareaField id="note" v-model="reverseForm.note" label="Motif (facultatif)" />
                    <AppButton
                        class="mt-3"
                        variant="danger"
                        :disabled="reverseForm.processing"
                        data-testid="reverse-movement"
                        @click="reverse"
                        >Contre-passer</AppButton
                    >
                </AppCard>
            </div>
        </div>
    </AppLayout>
</template>
