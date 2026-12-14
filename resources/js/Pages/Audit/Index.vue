<script setup lang="ts">
import AppCard from '@/Components/ui/AppCard.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Paginated } from '@/types';
import { router } from '@inertiajs/vue3';

interface Log {
    id: number;
    action: string;
    subject_label: string | null;
    properties: Record<string, unknown> | null;
    user: string | null;
    ip_address: string | null;
    created_at: string;
}

const props = defineProps<{ logs: Paginated<Log>; actions: string[]; filters: { action: string | null } }>();

const { dateTime } = useFormat();

const labels: Record<string, string> = {
    'auth.login': 'Connexion',
    'company.registered': 'Inscription de l’entreprise',
    'company.updated': 'Paramètres modifiés',
    'member.added': 'Membre ajouté',
    'member.role_changed': 'Rôle modifié',
    'member.deactivated': 'Membre désactivé',
    'member.reactivated': 'Membre réactivé',
    'cash_register.created': 'Caisse créée',
    'cash_register.updated': 'Caisse modifiée',
    'cash_register.activated': 'Caisse activée',
    'cash_register.deactivated': 'Caisse désactivée',
    'cash_register.cashiers_changed': 'Affectations modifiées',
    'cash_session.opened': 'Session ouverte',
    'cash_session.closed': 'Session clôturée',
    'cash_session.validated': 'Session validée',
};

function label(action: string): string {
    return labels[action] ?? action;
}

function filter(event: Event): void {
    const action = (event.target as HTMLSelectElement).value || undefined;
    router.get(route('audit.index'), { action }, { preserveState: true, replace: true });
}
</script>

<template>
    <AppLayout title="Journal d'audit">
        <PageHeader title="Journal d'audit" subtitle="Historique non modifiable des actions sensibles.">
            <template #actions>
                <label for="action-filter" class="sr-only">Filtrer par action</label>
                <select
                    id="action-filter"
                    :value="props.filters.action ?? ''"
                    class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"
                    @change="filter"
                >
                    <option value="">Toutes les actions</option>
                    <option v-for="a in actions" :key="a" :value="a">{{ label(a) }}</option>
                </select>
            </template>
        </PageHeader>

        <AppCard>
            <EmptyState v-if="!logs.data.length" icon="audit" title="Aucune entrée" />
            <ul v-else class="divide-y divide-slate-100">
                <li
                    v-for="log in logs.data"
                    :key="log.id"
                    class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:gap-4"
                >
                    <time class="w-36 shrink-0 text-sm text-slate-500 tabular" :datetime="log.created_at">{{
                        dateTime(log.created_at)
                    }}</time>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-slate-900">
                            {{ label(log.action) }}
                            <span v-if="log.subject_label" class="font-normal text-slate-600"
                                >— {{ log.subject_label }}</span
                            >
                        </p>
                        <p class="text-xs text-slate-500">{{ log.user ?? 'Système' }} · {{ log.ip_address ?? '—' }}</p>
                    </div>
                </li>
            </ul>
            <AppPagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />
        </AppCard>
    </AppLayout>
</template>
