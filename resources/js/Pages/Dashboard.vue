<script setup lang="ts">
import SessionTable from '@/Components/cash/SessionTable.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatMoney } from '@/composables/money';
import { usePermissions } from '@/composables/usePermissions';
import type { Money } from '@/types';
import type { CashSession } from '@/types/cash';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    stats: {
        active_registers: number;
        open_sessions: number;
        to_validate: number;
        month_differences_count: number;
        month_differences_total: Money;
    };
    recentSessions: CashSession[];
    hasRegisters: boolean;
}>();

const page = usePage();
const { can } = usePermissions();

const cards = computed(() => [
    { key: 'active_registers', label: 'Caisses actives', value: String(props.stats.active_registers) },
    { key: 'open_sessions', label: 'Sessions ouvertes', value: String(props.stats.open_sessions) },
    { key: 'to_validate', label: 'Sessions à valider', value: String(props.stats.to_validate) },
    {
        key: 'month_differences',
        label: `Écarts du mois (${props.stats.month_differences_count})`,
        value: formatMoney(props.stats.month_differences_total.amount, props.stats.month_differences_total.currency, {
            signed: true,
        }),
    },
]);
</script>

<template>
    <AppLayout title="Tableau de bord">
        <PageHeader title="Tableau de bord" :subtitle="`Bonjour ${page.props.auth.user?.name ?? ''}`">
            <template #actions>
                <AppButton v-if="can('registers.view')" variant="secondary" :href="route('cash.registers.index')"
                    >Voir les caisses</AppButton
                >
            </template>
        </PageHeader>

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div
                v-for="card in cards"
                :key="card.key"
                class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200"
                :data-testid="`stat-${card.key}`"
            >
                <p class="text-xs font-medium text-slate-500 sm:text-sm">{{ card.label }}</p>
                <p class="mt-1 text-xl font-bold text-slate-900 tabular sm:text-2xl">{{ card.value }}</p>
            </div>
        </div>

        <AppCard title="Dernières sessions" class="mt-6">
            <template #actions>
                <AppButton v-if="recentSessions.length" variant="ghost" size="sm" :href="route('cash.sessions.index')"
                    >Toutes les sessions</AppButton
                >
            </template>
            <SessionTable v-if="recentSessions.length" :sessions="recentSessions" show-register />
            <EmptyState
                v-else-if="!hasRegisters && can('registers.manage')"
                icon="register"
                title="Créez votre première caisse"
                description="Une caisse représente un tiroir-caisse physique, rattaché à un compte SYSCOHADA de la classe 57."
            >
                <AppButton :href="route('cash.registers.create')">Créer une caisse</AppButton>
            </EmptyState>
            <EmptyState v-else icon="session" title="Aucune session pour le moment" />
        </AppCard>
    </AppLayout>
</template>
