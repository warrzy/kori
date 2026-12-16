<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';
import type { Money } from '@/types';
import { Link } from '@inertiajs/vue3';

interface ExpenseSummary {
    uuid: string;
    reference: string;
    status: string;
    status_label: string;
    label: string;
    amount: Money;
    submitted_at: string | null;
    requester: { name: string } | null;
}

defineProps<{
    requests: { data: ExpenseSummary[]; links: unknown[] };
    abilities: { create: boolean };
}>();

const { can } = usePermissions();
</script>

<template>
    <AppLayout title="Demandes de dépenses">
        <PageHeader title="Demandes de dépenses" subtitle="Workflow de validation et justificatifs.">
            <template v-if="abilities.create" #actions>
                <AppButton as-child>
                    <Link :href="route('expenses.requests.create')">Nouvelle demande</Link>
                </AppButton>
            </template>
        </PageHeader>

        <AppCard v-if="!can('expenses.view')" title="Accès refusé">
            <p class="text-kori-muted">Vous n'avez pas la permission de consulter les demandes de dépenses.</p>
        </AppCard>

        <AppCard v-else title="Liste">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="border-kori-border text-kori-muted border-b text-left">
                        <tr>
                            <th class="px-3 py-2">Référence</th>
                            <th class="px-3 py-2">Libellé</th>
                            <th class="px-3 py-2">Montant</th>
                            <th class="px-3 py-2">Statut</th>
                            <th class="px-3 py-2">Demandeur</th>
                            <th class="px-3 py-2" />
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in requests.data" :key="row.uuid" class="border-kori-border/60 border-b">
                            <td class="px-3 py-2 font-mono text-xs">{{ row.reference }}</td>
                            <td class="px-3 py-2">{{ row.label }}</td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ row.amount.formatted }}</td>
                            <td class="px-3 py-2">{{ row.status_label }}</td>
                            <td class="px-3 py-2">{{ row.requester?.name ?? '—' }}</td>
                            <td class="px-3 py-2 text-right">
                                <Link
                                    class="text-kori-primary hover:underline"
                                    :href="route('expenses.requests.show', row.uuid)"
                                >
                                    Ouvrir
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="requests.data.length === 0">
                            <td colspan="6" class="text-kori-muted px-3 py-6 text-center">
                                Aucune demande pour le moment.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AppCard>
    </AppLayout>
</template>
