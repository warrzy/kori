<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Option, Paginated } from '@/types';
import type { CashMovement } from '@/types/movements';
import { Link, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

const props = defineProps<{
    movements: Paginated<CashMovement>;
    filters: {
        type: string | null;
        payment_method: string | null;
        status: string | null;
        register: string | null;
        from: string | null;
        to: string | null;
        q: string | null;
    };
    registers: { uuid: string; code: string; name: string }[];
    types: Option[];
    methods: Option[];
    can: { create: boolean; export: boolean; manage: boolean };
}>();

const { dateTime } = useFormat();
const filters = reactive({ ...props.filters });

watch(
    filters,
    () => {
        router.get(route('cash.movements.index'), { ...filters }, { preserveState: true, replace: true });
    },
    { deep: true },
);

function tone(type: string): 'success' | 'danger' | 'neutral' {
    return type === 'inflow' ? 'success' : type === 'outflow' ? 'danger' : 'neutral';
}
</script>

<template>
    <AppLayout title="Mouvements">
        <PageHeader title="Mouvements de caisse" subtitle="Encaissements, décaissements et journal.">
            <template #actions>
                <AppButton v-if="can.manage" variant="secondary" :href="route('cash.categories.index')"
                    >Catégories</AppButton
                >
                <AppButton v-if="can.manage" variant="secondary" :href="route('cash.parties.index')">Tiers</AppButton>
                <AppButton v-if="can.create" variant="secondary" :href="route('cash.transfers.create')"
                    >Transfert</AppButton
                >
                <AppButton v-if="can.export" variant="secondary" :href="route('cash.movements.export', filters)"
                    >Export CSV</AppButton
                >
                <AppButton v-if="can.create" :href="route('cash.movements.create')" data-testid="create-movement"
                    >Nouveau mouvement</AppButton
                >
            </template>
        </PageHeader>

        <AppCard class="mb-4">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <SelectField
                    id="type"
                    v-model="filters.type"
                    label="Type"
                    :options="[{ value: '', label: 'Tous' }, ...types]"
                />
                <SelectField
                    id="payment_method"
                    v-model="filters.payment_method"
                    label="Moyen"
                    :options="[{ value: '', label: 'Tous' }, ...methods]"
                />
                <SelectField
                    id="register"
                    v-model="filters.register"
                    label="Caisse"
                    :options="[
                        { value: '', label: 'Toutes' },
                        ...registers.map((r) => ({ value: r.uuid, label: `${r.code} — ${r.name}` })),
                    ]"
                />
                <TextField id="q" v-model="filters.q" label="Recherche" placeholder="N° ou libellé" />
            </div>
        </AppCard>

        <AppCard v-if="!movements.data.length">
            <EmptyState
                icon="audit"
                title="Aucun mouvement"
                description="Enregistrez un encaissement ou un décaissement sur une session ouverte."
            />
        </AppCard>

        <div v-else class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">N°</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Libellé</th>
                        <th class="px-4 py-3">Moyen</th>
                        <th class="px-4 py-3 text-right">Montant</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr v-for="m in movements.data" :key="m.uuid" class="hover:bg-brand-50/40">
                        <td class="px-4 py-3">
                            <Link
                                :href="route('cash.movements.show', m.uuid)"
                                class="font-medium text-brand-800 hover:underline"
                                :data-testid="`movement-${m.number}`"
                                >{{ m.number }}</Link
                            >
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ dateTime(m.recorded_at) }}</td>
                        <td class="px-4 py-3">
                            <StatusBadge :tone="tone(m.type)" :label="m.type_label" />
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-900">{{ m.label }}</p>
                            <p class="text-xs text-slate-500">{{ m.register?.code }} · {{ m.status_label }}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ m.payment_method_label }}</td>
                        <td
                            class="px-4 py-3 text-right font-semibold tabular-nums"
                            :class="m.type === 'inflow' ? 'text-emerald-700' : 'text-red-700'"
                        >
                            {{ m.type === 'inflow' ? '+' : '−' }}{{ m.amount.formatted }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="border-t border-slate-100 p-3">
                <AppPagination
                    :links="movements.links"
                    :from="movements.from"
                    :to="movements.to"
                    :total="movements.total"
                />
            </div>
        </div>
    </AppLayout>
</template>
