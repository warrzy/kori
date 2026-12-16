<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Money } from '@/types';
import type { CashMovement } from '@/types/movements';
import { Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps<{
    date: string;
    movements: CashMovement[];
    totals: { inflow: Money; outflow: Money; net: Money };
    byMethod: { method: string; label: string; inflow: Money; outflow: Money }[];
    balances: {
        uuid: string;
        code: string;
        name: string;
        expected: Money | null;
        ceiling: Money | null;
        alert_threshold: Money | null;
    }[];
    can: { export: boolean };
}>();

const { dateTime } = useFormat();
const date = ref(props.date);

watch(date, (value) => {
    router.get(route('cash.movements.brouillard'), { date: value }, { preserveState: true, replace: true });
});
</script>

<template>
    <AppLayout title="Brouillard de caisse">
        <PageHeader title="Brouillard journalier" subtitle="Synthèse des mouvements du jour.">
            <template #actions>
                <TextField id="date" v-model="date" label="Date" type="date" class="w-44" />
                <AppButton
                    v-if="can.export"
                    variant="secondary"
                    :href="route('cash.movements.export', { from: date, to: date, effective: 1 })"
                    >Export CSV</AppButton
                >
            </template>
        </PageHeader>

        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <AppCard title="Encaissements">
                <p class="text-xl font-bold text-emerald-700 tabular-nums">{{ totals.inflow.formatted }}</p>
            </AppCard>
            <AppCard title="Décaissements">
                <p class="text-xl font-bold text-red-700 tabular-nums">{{ totals.outflow.formatted }}</p>
            </AppCard>
            <AppCard title="Net">
                <p class="text-xl font-bold text-brand-800 tabular-nums">{{ totals.net.formatted }}</p>
            </AppCard>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <AppCard title="Par moyen de paiement">
                <ul class="space-y-2 text-sm">
                    <li v-for="row in byMethod" :key="row.method" class="flex justify-between gap-2">
                        <span>{{ row.label }}</span>
                        <span class="text-slate-700 tabular-nums"
                            >+{{ row.inflow.formatted }} / −{{ row.outflow.formatted }}</span
                        >
                    </li>
                    <li v-if="!byMethod.length" class="text-slate-500">Aucun mouvement ce jour.</li>
                </ul>
            </AppCard>

            <AppCard title="Soldes théoriques (sessions ouvertes)">
                <ul class="space-y-3 text-sm">
                    <li v-for="b in balances" :key="b.uuid">
                        <p class="font-medium text-slate-900">{{ b.code }} — {{ b.name }}</p>
                        <p class="text-brand-800 tabular-nums">{{ b.expected?.formatted ?? 'Session fermée' }}</p>
                        <p v-if="b.ceiling" class="text-xs text-slate-500">Plafond {{ b.ceiling.formatted }}</p>
                    </li>
                </ul>
            </AppCard>
        </div>

        <AppCard class="mt-6" title="Mouvements du jour">
            <ul class="divide-y divide-slate-100">
                <li v-for="m in movements" :key="m.uuid" class="flex items-center justify-between gap-3 py-2 text-sm">
                    <div class="min-w-0">
                        <Link
                            :href="route('cash.movements.show', m.uuid)"
                            class="font-medium text-brand-800 hover:underline"
                            >{{ m.number }}</Link
                        >
                        <p class="truncate text-slate-600">{{ m.label }} · {{ dateTime(m.recorded_at) }}</p>
                    </div>
                    <span
                        class="shrink-0 font-semibold tabular-nums"
                        :class="m.type === 'inflow' ? 'text-emerald-700' : 'text-red-700'"
                        >{{ m.type === 'inflow' ? '+' : '−' }}{{ m.amount.formatted }}</span
                    >
                </li>
                <li v-if="!movements.length" class="py-4 text-slate-500">Aucun mouvement.</li>
            </ul>
        </AppCard>
    </AppLayout>
</template>
