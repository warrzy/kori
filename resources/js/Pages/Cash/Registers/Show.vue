<script setup lang="ts">
import SessionTable from '@/Components/cash/SessionTable.vue';
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import FormErrors from '@/Components/ui/FormErrors.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Paginated } from '@/types';
import type { CashRegister, CashSession } from '@/types/cash';
import { Link, router, usePage } from '@inertiajs/vue3';

const props = defineProps<{
    register: CashRegister;
    sessions: Paginated<CashSession>;
    can: { update: boolean; open: boolean; close: boolean };
}>();

const page = usePage();
const { dateTime } = useFormat();

function toggle(): void {
    const active = !props.register.is_active;
    if (
        window.confirm(
            active ? 'Réactiver cette caisse ?' : 'Désactiver cette caisse ? Elle ne pourra plus être ouverte.',
        )
    ) {
        router.patch(route('cash.registers.toggle', props.register.uuid), { active }, { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout :title="register.name">
        <PageHeader :title="register.name" :subtitle="`${register.code} · compte SYSCOHADA ${register.account_code}`">
            <template #breadcrumb>
                <Link :href="route('cash.registers.index')" class="text-sm text-brand-700 hover:underline"
                    >← Caisses</Link
                >
            </template>
            <template #actions>
                <AppButton
                    v-if="can.open"
                    :href="route('cash.sessions.create', register.uuid)"
                    data-testid="open-session"
                    >Ouvrir la caisse</AppButton
                >
                <AppButton
                    v-if="can.close && register.open_session"
                    :href="route('cash.sessions.close-form', register.open_session.uuid)"
                    data-testid="close-session"
                    >Clôturer la caisse</AppButton
                >
                <AppButton v-if="can.update" variant="secondary" :href="route('cash.registers.edit', register.uuid)"
                    >Modifier</AppButton
                >
                <AppButton v-if="can.update" variant="ghost" data-testid="toggle-register" @click="toggle">{{
                    register.is_active ? 'Désactiver' : 'Réactiver'
                }}</AppButton>
            </template>
        </PageHeader>

        <FormErrors class="mb-4 block" :errors="page.props.errors" :keys="['register']" />

        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                <p class="text-sm text-slate-500">État</p>
                <div class="mt-1">
                    <StatusBadge v-if="!register.is_active" tone="neutral" label="Désactivée" />
                    <StatusBadge v-else-if="register.open_session" tone="info" label="Session ouverte" />
                    <StatusBadge v-else tone="success" label="Disponible" />
                </div>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                <p class="text-sm text-slate-500">Session en cours</p>
                <p v-if="register.open_session" class="mt-1 text-sm font-medium text-slate-900">
                    <Link
                        :href="route('cash.sessions.show', register.open_session.uuid)"
                        class="text-brand-700 hover:underline"
                    >
                        n° {{ register.open_session.sequence }}</Link
                    >
                    · {{ dateTime(register.open_session.opened_at) }}
                </p>
                <p v-else class="mt-1 text-sm text-slate-400">Aucune</p>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                <p class="text-sm text-slate-500">Caissiers affectés</p>
                <p class="mt-1 truncate text-sm text-slate-900">
                    {{ register.cashiers.length ? register.cashiers.map((c) => c.name).join(', ') : '—' }}
                </p>
            </div>
        </div>

        <AppCard title="Historique des sessions">
            <SessionTable v-if="sessions.data.length" :sessions="sessions.data" />
            <EmptyState
                v-else
                icon="session"
                title="Aucune session"
                description="Cette caisse n'a encore jamais été ouverte."
            />
            <AppPagination :links="sessions.links" :from="sessions.from" :to="sessions.to" :total="sessions.total" />
        </AppCard>
    </AppLayout>
</template>
