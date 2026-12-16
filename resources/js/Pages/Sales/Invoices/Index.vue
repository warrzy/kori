<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';
import type { Money, Paginated } from '@/types';
import { Link } from '@inertiajs/vue3';

interface SaleSummary {
    uuid: string;
    number: string | null;
    status: string;
    status_label: string;
    customer_label: string | null;
    total: Money;
    finalized_at: string | null;
    creator: { name: string } | null;
}

defineProps<{
    sales: Paginated<SaleSummary>;
    abilities: { create: boolean };
}>();

const { can } = usePermissions();
</script>

<template>
    <AppLayout title="Ventes">
        <PageHeader title="Ventes" subtitle="Tickets et factures de caisse.">
            <template v-if="abilities.create" #actions>
                <AppButton as-child>
                    <Link :href="route('sales.invoices.create')">Nouvelle vente</Link>
                </AppButton>
            </template>
        </PageHeader>

        <AppCard v-if="!can('sales.view')" title="Accès refusé">
            <p class="text-kori-muted">Vous n'avez pas la permission de consulter les ventes.</p>
        </AppCard>

        <AppCard v-else title="Liste">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="border-kori-border text-kori-muted border-b text-left">
                        <tr>
                            <th class="px-3 py-2">Numéro</th>
                            <th class="px-3 py-2">Client</th>
                            <th class="px-3 py-2">Montant</th>
                            <th class="px-3 py-2">Statut</th>
                            <th class="px-3 py-2">Créateur</th>
                            <th class="px-3 py-2" />
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in sales.data" :key="row.uuid" class="border-kori-border/60 border-b">
                            <td class="px-3 py-2 font-mono text-xs">{{ row.number ?? '—' }}</td>
                            <td class="px-3 py-2">{{ row.customer_label ?? 'Comptoir' }}</td>
                            <td class="px-3 py-2 whitespace-nowrap">{{ row.total.formatted }}</td>
                            <td class="px-3 py-2">{{ row.status_label }}</td>
                            <td class="px-3 py-2">{{ row.creator?.name ?? '—' }}</td>
                            <td class="px-3 py-2 text-right">
                                <Link
                                    class="text-kori-primary hover:underline"
                                    :href="route('sales.invoices.show', row.uuid)"
                                >
                                    Ouvrir
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="sales.data.length === 0">
                            <td colspan="6" class="text-kori-muted px-3 py-6 text-center">
                                Aucune vente pour le moment.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AppPagination :links="sales.links" :from="sales.from" :to="sales.to" :total="sales.total" />
        </AppCard>
    </AppLayout>
</template>
