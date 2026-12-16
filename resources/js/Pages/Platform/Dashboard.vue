<script setup lang="ts">
import AppCard from '@/Components/ui/AppCard.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useFormat } from '@/composables/useFormat';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

interface ServiceStatus {
    key: string;
    label: string;
    status: string;
    detail: string;
}

interface AuditRow {
    id: number;
    action: string;
    subject: string | null;
    user: string | null;
    ip: string | null;
    created_at: string;
}

interface RecentCompany {
    uuid: string;
    name: string;
    country: string;
    status: string;
    created_at: string;
}

const props = defineProps<{
    counters: Record<string, number>;
    signups: { date: string; count: number }[];
    services: ServiceStatus[];
    queue: { pending: number; failed: number };
    mail: { sent_24h: number; failed_24h: number; queued: number };
    activity: AuditRow[];
    recentCompanies: RecentCompany[];
    revenue: null;
}>();

const { dateTime, date } = useFormat();

const cards = computed(() => [
    { key: 'companies', label: 'Entreprises', value: props.counters.companies ?? 0 },
    { key: 'companies_active', label: 'Actives', value: props.counters.companies_active ?? 0 },
    { key: 'companies_suspended', label: 'Suspendues', value: props.counters.companies_suspended ?? 0 },
    { key: 'users', label: 'Utilisateurs', value: props.counters.users ?? 0 },
    { key: 'registers', label: 'Caisses', value: props.counters.registers ?? 0 },
    { key: 'open_sessions', label: 'Sessions ouvertes', value: props.counters.open_sessions ?? 0 },
    { key: 'subscriptions_active', label: 'Abonnements actifs', value: props.counters.subscriptions_active ?? 0 },
    { key: 'terminals_active', label: 'Terminaux actifs', value: props.counters.terminals_active ?? 0 },
    { key: 'leads_new', label: 'Leads site (nouveaux)', value: props.counters.leads_new ?? 0 },
    { key: 'leads_demo_new', label: 'Demandes démo', value: props.counters.leads_demo_new ?? 0 },
    {
        key: 'subscription_intents_submitted',
        label: 'Souscriptions soumises',
        value: props.counters.subscription_intents_submitted ?? 0,
    },
    { key: 'site_pages_published', label: 'Pages publiées', value: props.counters.site_pages_published ?? 0 },
]);

function serviceTone(status: string): 'success' | 'danger' | 'warning' | 'neutral' {
    if (status === 'ok') return 'success';
    if (status === 'error') return 'danger';
    if (status === 'unknown') return 'warning';
    return 'neutral';
}
</script>

<template>
    <PlatformLayout title="Tableau de bord plateforme">
        <PageHeader
            title="Tableau de bord"
            subtitle="Compteurs réels de la plateforme — aucune donnée financière client."
        />

        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div v-for="card in cards" :key="card.key" class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                <p class="text-xs font-medium text-slate-500 sm:text-sm">{{ card.label }}</p>
                <p class="mt-1 text-xl font-bold text-slate-900 tabular sm:text-2xl">{{ card.value }}</p>
            </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <AppCard title="Services" description="État réel des dépendances (R-PLA-04).">
                <ul class="divide-y divide-slate-100">
                    <li v-for="s in services" :key="s.key" class="flex items-start justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="font-medium text-slate-900">{{ s.label }}</p>
                            <p class="truncate text-sm text-slate-500">{{ s.detail }}</p>
                        </div>
                        <StatusBadge :tone="serviceTone(s.status)" :label="s.status" />
                    </li>
                </ul>
                <p class="mt-2 text-sm text-slate-500">
                    File : {{ queue.pending }} en attente · {{ queue.failed }} en échec — Courrier 24 h :
                    {{ mail.sent_24h }} envoyés / {{ mail.failed_24h }} échecs / {{ mail.queued }} en file
                </p>
            </AppCard>

            <AppCard title="Inscriptions (30 jours)">
                <div class="flex h-32 items-end gap-0.5">
                    <div
                        v-for="day in signups"
                        :key="day.date"
                        class="flex-1 rounded-t bg-brand-600/80"
                        :style="{
                            height: `${Math.max(4, (day.count / Math.max(...signups.map((d) => d.count), 1)) * 100)}%`,
                        }"
                        :title="`${day.date} : ${day.count}`"
                    />
                </div>
                <p class="mt-3 text-sm text-slate-500">
                    7 j : {{ counters.signups_7d ?? 0 }} · 30 j : {{ counters.signups_30d ?? 0 }}
                </p>
            </AppCard>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <AppCard title="Revenus">
                <EmptyState
                    icon="alert"
                    title="Aucun prestataire de paiement connecté"
                    description="Les revenus d’abonnement ne peuvent pas être affichés tant qu’aucun prestataire n’est branché (R-ABO-07, R-PLA-04)."
                />
            </AppCard>

            <AppCard title="Dernières entreprises">
                <ul v-if="recentCompanies.length" class="divide-y divide-slate-100">
                    <li v-for="c in recentCompanies" :key="c.uuid" class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <Link
                                :href="route('platform.companies', { q: c.name })"
                                class="font-medium text-slate-900 hover:text-brand-800"
                                >{{ c.name }}</Link
                            >
                            <p class="text-sm text-slate-500">{{ c.country }} · {{ date(c.created_at) }}</p>
                        </div>
                        <StatusBadge
                            :tone="c.status === 'suspended' ? 'danger' : 'success'"
                            :label="c.status === 'suspended' ? 'Suspendue' : 'Active'"
                        />
                    </li>
                </ul>
                <EmptyState v-else icon="building" title="Aucune entreprise" />
            </AppCard>
        </div>

        <AppCard title="Activité récente" class="mt-6">
            <ul v-if="activity.length" class="divide-y divide-slate-100">
                <li v-for="log in activity" :key="log.id" class="flex flex-col gap-1 py-3 sm:flex-row sm:gap-4">
                    <time class="w-40 shrink-0 text-sm text-slate-500 tabular" :datetime="log.created_at">{{
                        dateTime(log.created_at)
                    }}</time>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-900">
                            {{ log.action }}
                            <span v-if="log.subject" class="font-normal text-slate-600">— {{ log.subject }}</span>
                        </p>
                        <p class="text-xs text-slate-500">{{ log.user ?? 'Système' }} · {{ log.ip ?? '—' }}</p>
                    </div>
                </li>
            </ul>
            <EmptyState v-else icon="audit" title="Aucune activité" />
        </AppCard>
    </PlatformLayout>
</template>
