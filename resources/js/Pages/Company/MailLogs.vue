<script setup lang="ts">
import AppCard from '@/Components/ui/AppCard.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Paginated } from '@/types';
import { router } from '@inertiajs/vue3';

interface MailLogRow {
    uuid: string;
    type: string;
    type_label: string;
    recipient: string;
    subject: string;
    status: string;
    sandbox: boolean;
    error: string | null;
    attempts: number;
    created_at: string;
    sent_at: string | null;
    failed_at: string | null;
}

const props = defineProps<{
    logs: Paginated<MailLogRow>;
    filters: { status: string | null };
}>();

const { dateTime } = useFormat();

function filterStatus(event: Event): void {
    const status = (event.target as HTMLSelectElement).value || undefined;
    router.get(route('company.mail-logs'), { status }, { preserveState: true, replace: true });
}

function statusTone(status: string): 'success' | 'warning' | 'danger' | 'neutral' | 'info' {
    if (status === 'sent') return 'success';
    if (status === 'queued') return 'info';
    if (status === 'failed') return 'danger';
    if (status === 'skipped') return 'neutral';
    return 'warning';
}
</script>

<template>
    <AppLayout title="Messagerie">
        <PageHeader
            title="Messagerie"
            subtitle="Historique des e-mails transactionnels de votre entreprise (sans contenu ni secret)."
        />

        <AppCard title="Journal d’envoi">
            <template #actions>
                <label for="company-mail-status" class="sr-only">Filtrer par statut</label>
                <select
                    id="company-mail-status"
                    :value="filters.status ?? ''"
                    class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"
                    @change="filterStatus"
                >
                    <option value="">Tous les statuts</option>
                    <option value="queued">En file</option>
                    <option value="sent">Envoyés</option>
                    <option value="failed">Échecs</option>
                    <option value="skipped">Ignorés</option>
                </select>
            </template>
            <EmptyState v-if="!logs.data.length" icon="audit" title="Aucun e-mail journalisé" />
            <ul v-else class="divide-y divide-slate-100">
                <li
                    v-for="log in logs.data"
                    :key="log.uuid"
                    class="flex flex-col gap-2 py-3 sm:flex-row sm:justify-between"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-900">{{ log.subject }}</p>
                        <p class="truncate text-sm text-slate-500">
                            {{ log.type_label }} · {{ log.recipient }} · {{ dateTime(log.created_at) }}
                        </p>
                        <p v-if="log.error" class="mt-1 text-xs text-red-700">{{ log.error }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <StatusBadge :tone="statusTone(log.status)" :label="log.status" />
                        <StatusBadge v-if="log.sandbox" tone="warning" label="Bac à sable" />
                    </div>
                </li>
            </ul>
            <AppPagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />
        </AppCard>
    </AppLayout>
</template>
