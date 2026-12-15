<script setup lang="ts">
import AppCard from '@/Components/ui/AppCard.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Option, Paginated } from '@/types';

interface SubscriptionRow {
    uuid: string;
    status: string;
    status_label: string;
    billing_cycle: string;
    billing_cycle_label: string;
    trial_ends_at: string | null;
    current_period_ends_at: string | null;
    ends_at: string | null;
    auto_renew: boolean;
    plan: { uuid: string; code: string; name: string } | null;
    company: string;
}

defineProps<{
    subscriptions: Paginated<SubscriptionRow>;
    statuses: Option[];
}>();

const { date } = useFormat();

function tone(status: string): 'success' | 'warning' | 'danger' | 'neutral' | 'info' {
    if (status === 'active') return 'success';
    if (status === 'trialing') return 'info';
    if (status === 'past_due') return 'warning';
    if (status === 'suspended' || status === 'expired' || status === 'cancelled') return 'danger';
    return 'neutral';
}
</script>

<template>
    <PlatformLayout title="Abonnements">
        <PageHeader title="Abonnements" subtitle="État des abonnements de toutes les entreprises." />

        <AppCard>
            <EmptyState v-if="!subscriptions.data.length" icon="session" title="Aucun abonnement" />
            <ul v-else class="divide-y divide-slate-100">
                <li
                    v-for="sub in subscriptions.data"
                    :key="sub.uuid"
                    class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0">
                        <p class="font-medium text-slate-900">{{ sub.company }}</p>
                        <p class="text-sm text-slate-500">
                            {{ sub.plan?.name ?? '—' }} ({{ sub.plan?.code ?? '—' }}) ·
                            {{ sub.billing_cycle_label }}
                            <span v-if="sub.auto_renew"> · reconduction auto</span>
                        </p>
                        <p class="text-xs text-slate-500">
                            Période jusqu’au {{ date(sub.current_period_ends_at) }}
                            <span v-if="sub.trial_ends_at"> · essai jusqu’au {{ date(sub.trial_ends_at) }}</span>
                        </p>
                    </div>
                    <StatusBadge :tone="tone(sub.status)" :label="sub.status_label" />
                </li>
            </ul>
            <AppPagination
                :links="subscriptions.links"
                :from="subscriptions.from"
                :to="subscriptions.to"
                :total="subscriptions.total"
            />
        </AppCard>
    </PlatformLayout>
</template>
