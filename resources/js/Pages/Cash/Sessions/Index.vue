<script setup lang="ts">
import SessionTable from '@/Components/cash/SessionTable.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { Option, Paginated } from '@/types';
import type { CashSession } from '@/types/cash';
import { router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

const props = defineProps<{
    sessions: Paginated<CashSession>;
    filters: { status: string | null; register: string | null };
    statuses: Option[];
    registers: { uuid: string; code: string; name: string }[];
}>();

const filters = reactive({ status: props.filters.status ?? '', register: props.filters.register ?? '' });

watch(filters, () => {
    router.get(
        route('cash.sessions.index'),
        { status: filters.status || undefined, register: filters.register || undefined },
        { preserveState: true, replace: true },
    );
});
</script>

<template>
    <AppLayout title="Sessions de caisse">
        <PageHeader title="Sessions de caisse" subtitle="Ouvertures, clôtures et validations.">
            <template #actions>
                <label for="filter-status" class="sr-only">Statut</label>
                <select
                    id="filter-status"
                    v-model="filters.status"
                    class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"
                >
                    <option value="">Tous les statuts</option>
                    <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                </select>
                <label for="filter-register" class="sr-only">Caisse</label>
                <select
                    id="filter-register"
                    v-model="filters.register"
                    class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"
                >
                    <option value="">Toutes les caisses</option>
                    <option v-for="r in registers" :key="r.uuid" :value="r.uuid">{{ r.code }} — {{ r.name }}</option>
                </select>
            </template>
        </PageHeader>

        <AppCard>
            <SessionTable v-if="sessions.data.length" :sessions="sessions.data" show-register />
            <EmptyState
                v-else
                icon="session"
                title="Aucune session"
                description="Aucune session ne correspond à ces critères."
            />
            <AppPagination :links="sessions.links" :from="sessions.from" :to="sessions.to" :total="sessions.total" />
        </AppCard>
    </AppLayout>
</template>
