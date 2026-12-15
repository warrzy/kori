<script setup lang="ts">
import AppCard from '@/Components/ui/AppCard.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Money, Paginated } from '@/types';

interface PaymentRow {
    uuid: string;
    amount: Money;
    status: string;
    provider: string | null;
    paid_at: string | null;
}

defineProps<{
    payments: Paginated<PaymentRow>;
    providerConnected: false;
}>();

const { dateTime } = useFormat();
</script>

<template>
    <PlatformLayout title="Paiements">
        <PageHeader
            title="Paiements d’abonnement"
            subtitle="Paiements KORI uniquement — jamais les encaissements clients."
        />

        <AppCard class="mb-6">
            <EmptyState
                icon="alert"
                title="Aucun prestataire de paiement connecté"
                description="Les encaissements d’abonnement ne sont pas disponibles : aucun prestataire n’est branché (R-ABO-07, R-PLA-04). Cette page n’invente pas de flux de paiement."
            />
        </AppCard>

        <AppCard title="Historique enregistré">
            <EmptyState
                v-if="!payments.data.length"
                icon="check"
                title="Aucun paiement enregistré"
                description="Les paiements apparaîtront ici lorsqu’un prestataire sera connecté et que des règlements seront enregistrés."
            />
            <ul v-else class="divide-y divide-slate-100">
                <li
                    v-for="payment in payments.data"
                    :key="payment.uuid"
                    class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <p class="font-medium text-slate-900">{{ payment.amount.formatted }}</p>
                        <p class="text-sm text-slate-500">
                            {{ payment.provider ?? '—' }} ·
                            {{ payment.paid_at ? dateTime(payment.paid_at) : 'non payé' }}
                        </p>
                    </div>
                    <StatusBadge tone="neutral" :label="payment.status" />
                </li>
            </ul>
            <AppPagination :links="payments.links" :from="payments.from" :to="payments.to" :total="payments.total" />
        </AppCard>
    </PlatformLayout>
</template>
