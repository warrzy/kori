<script setup lang="ts">
import SessionTable from '@/Components/cash/SessionTable.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatCard from '@/Components/ui/StatCard.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatMoney } from '@/composables/money';
import { usePermissions } from '@/composables/usePermissions';
import type { Money } from '@/types';
import type { CashSession } from '@/types/cash';
import { AlertTriangle, CheckCircle2, Landmark, LockOpen, Plus, Scale, UserPlus, Wallet } from '@lucide/vue';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

interface RegisterBrief {
    uuid: string;
    code: string;
    name: string;
    open_session?: CashSession | null;
}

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
    mySession?: CashSession | null;
    myRegisters?: RegisterBrief[];
    openSessions?: CashSession[];
    pendingValidations?: CashSession[];
}>();

const page = usePage();
const { can } = usePermissions();

const cards = computed(() => [
    {
        key: 'active_registers',
        label: 'Caisses actives',
        value: String(props.stats.active_registers),
        tone: 'brand' as const,
        icon: Landmark,
    },
    {
        key: 'open_sessions',
        label: 'Sessions ouvertes',
        value: String(props.stats.open_sessions),
        tone: 'default' as const,
        icon: LockOpen,
    },
    {
        key: 'to_validate',
        label: 'Sessions à valider',
        value: String(props.stats.to_validate),
        tone: props.stats.to_validate > 0 ? ('warning' as const) : ('default' as const),
        icon: Scale,
    },
    {
        key: 'month_differences',
        label: `Écarts du mois (${props.stats.month_differences_count})`,
        value: formatMoney(props.stats.month_differences_total.amount, props.stats.month_differences_total.currency, {
            signed: true,
        }),
        tone: props.stats.month_differences_total.amount !== 0 ? ('danger' as const) : ('default' as const),
        icon: AlertTriangle,
    },
]);

const openSessionHref = computed(() => {
    const reg = props.myRegisters?.find((r) => !r.open_session) ?? props.myRegisters?.[0];
    return reg ? route('cash.sessions.create', reg.uuid) : route('cash.registers.index');
});

const closeSessionHref = computed(() => {
    if (props.mySession) {
        return route('cash.sessions.close-form', props.mySession.uuid);
    }
    const open = props.openSessions?.[0];
    return open ? route('cash.sessions.close-form', open.uuid) : route('cash.sessions.index');
});

const validateHref = computed(() => {
    const pending = props.pendingValidations?.[0];
    return pending ? route('cash.sessions.show', pending.uuid) : route('cash.sessions.index');
});

const hasAnyQuickAction = computed(
    () =>
        (can('sessions.operate') && props.hasRegisters) ||
        can('registers.view') ||
        (can('sessions.operate') && (!!props.mySession || (props.openSessions?.length ?? 0) > 0)) ||
        (can('sessions.validate') && props.stats.to_validate > 0) ||
        can('members.manage') ||
        (can('registers.manage') && !props.hasRegisters),
);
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
            <StatCard
                v-for="card in cards"
                :key="card.key"
                :label="card.label"
                :value="card.value"
                :tone="card.tone"
                :icon="card.icon"
                :testid="`stat-${card.key}`"
            />
        </div>

        <AppCard title="Actions rapides" class="mt-4">
            <div class="flex flex-wrap gap-2" data-testid="quick-actions">
                <AppButton
                    v-if="can('sessions.operate') && hasRegisters"
                    size="sm"
                    :href="openSessionHref"
                    data-testid="qa-open-session"
                >
                    <Wallet class="size-4" /> Ouvrir une session
                </AppButton>
                <AppButton
                    v-if="can('registers.view')"
                    size="sm"
                    variant="secondary"
                    :href="route('cash.registers.index')"
                    data-testid="qa-registers"
                >
                    <Landmark class="size-4" /> Caisses
                </AppButton>
                <AppButton
                    v-if="can('sessions.operate') && (mySession || (openSessions?.length ?? 0) > 0)"
                    size="sm"
                    variant="secondary"
                    :href="closeSessionHref"
                    data-testid="qa-close-session"
                >
                    <LockOpen class="size-4" /> Clôturer une session
                </AppButton>
                <AppButton
                    v-if="can('sessions.validate') && stats.to_validate > 0"
                    size="sm"
                    variant="soft"
                    :href="validateHref"
                    data-testid="qa-validate"
                >
                    <CheckCircle2 class="size-4" /> Valider des sessions
                </AppButton>
                <AppButton
                    v-if="can('members.manage')"
                    size="sm"
                    variant="secondary"
                    :href="route('members.index')"
                    data-testid="qa-add-member"
                >
                    <UserPlus class="size-4" /> Ajouter un collaborateur
                </AppButton>
                <AppButton
                    v-if="can('registers.manage') && !hasRegisters"
                    size="sm"
                    :href="route('cash.registers.create')"
                    data-testid="qa-create-register"
                >
                    <Plus class="size-4" /> Créer une caisse
                </AppButton>
                <p v-if="!hasAnyQuickAction" class="text-sm text-slate-500">
                    Aucune action disponible pour votre rôle.
                </p>
            </div>
        </AppCard>

        <AppCard title="Dernières sessions" class="mt-4">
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
                description="Une caisse représente un tiroir-caisse physique. Commencez par en créer une pour ouvrir des sessions."
            >
                <AppButton :href="route('cash.registers.create')">Créer une caisse</AppButton>
            </EmptyState>
            <EmptyState
                v-else-if="hasRegisters && can('sessions.operate')"
                icon="session"
                title="Aucune session pour le moment"
                description="Ouvrez une session sur une caisse pour commencer le billetage et le suivi des écarts."
            >
                <AppButton :href="openSessionHref">Ouvrir une session</AppButton>
            </EmptyState>
            <EmptyState v-else icon="session" title="Aucune session pour le moment" />
        </AppCard>

        <div class="mt-4 grid gap-3 lg:grid-cols-2">
            <div
                class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-4"
                data-testid="placeholder-indicators"
            >
                <p class="text-sm font-semibold text-slate-700">Indicateurs à venir</p>
                <p class="mt-1 text-xs text-slate-500">
                    Les graphiques et tendances s’afficheront ici dès que des mouvements de caisse seront disponibles
                    (lots suivants). Aucune donnée fictive.
                </p>
            </div>
            <div
                class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-4"
                data-testid="placeholder-alerts"
            >
                <p class="text-sm font-semibold text-slate-700">Alertes métier</p>
                <p class="mt-1 text-xs text-slate-500">
                    Les alertes (écarts récurrents, sessions non validées, etc.) apparaîtront ici lorsqu’elles seront
                    calculées côté serveur.
                </p>
            </div>
        </div>
    </AppLayout>
</template>
