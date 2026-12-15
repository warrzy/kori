<script setup lang="ts">
import AppCard from '@/Components/ui/AppCard.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Paginated } from '@/types';

interface AuditRow {
    id: number;
    action: string;
    subject: string | null;
    user: string | null;
    ip: string | null;
    created_at: string;
}

defineProps<{ logs: Paginated<AuditRow> }>();

const { dateTime } = useFormat();
</script>

<template>
    <PlatformLayout title="Journal plateforme">
        <PageHeader title="Journal d’audit" subtitle="Actions d’administration centrale — historique non modifiable." />

        <AppCard>
            <EmptyState v-if="!logs.data.length" icon="audit" title="Aucune entrée" />
            <ul v-else class="divide-y divide-slate-100">
                <li
                    v-for="log in logs.data"
                    :key="log.id"
                    class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:gap-4"
                >
                    <time class="w-40 shrink-0 text-sm text-slate-500 tabular" :datetime="log.created_at">{{
                        dateTime(log.created_at)
                    }}</time>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-slate-900">
                            {{ log.action }}
                            <span v-if="log.subject" class="font-normal text-slate-600">— {{ log.subject }}</span>
                        </p>
                        <p class="text-xs text-slate-500">{{ log.user ?? 'Système' }} · {{ log.ip ?? '—' }}</p>
                    </div>
                </li>
            </ul>
            <AppPagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />
        </AppCard>
    </PlatformLayout>
</template>
