<script setup lang="ts">
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';

interface ServiceStatus {
    key: string;
    label: string;
    status: string;
    detail: string;
}

defineProps<{
    services: ServiceStatus[];
    queue: { pending: number; failed: number };
    mail: { sent_24h: number; failed_24h: number; queued: number };
    release: string;
    php: string;
    laravel: string;
}>();

function serviceTone(status: string): 'success' | 'danger' | 'warning' | 'neutral' {
    if (status === 'ok') return 'success';
    if (status === 'error') return 'danger';
    if (status === 'unknown') return 'warning';
    return 'neutral';
}
</script>

<template>
    <PlatformLayout title="Monitoring">
        <PageHeader title="Monitoring" subtitle="État réel des services — aucune valeur simulée (R-PLA-04)." />

        <div class="grid gap-6 lg:grid-cols-2">
            <AppCard title="Services">
                <ul class="divide-y divide-slate-100">
                    <li v-for="s in services" :key="s.key" class="flex items-start justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="font-medium text-slate-900">{{ s.label }}</p>
                            <p class="text-sm text-slate-500">{{ s.detail }}</p>
                        </div>
                        <StatusBadge :tone="serviceTone(s.status)" :label="s.status" />
                    </li>
                </ul>
            </AppCard>

            <div class="space-y-6">
                <AppCard title="Files d’attente">
                    <dl class="grid grid-cols-2 gap-4">
                        <div>
                            <dt class="text-sm text-slate-500">En attente</dt>
                            <dd class="text-2xl font-bold text-slate-900 tabular">{{ queue.pending }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-slate-500">En échec</dt>
                            <dd class="text-2xl font-bold text-slate-900 tabular">{{ queue.failed }}</dd>
                        </div>
                    </dl>
                </AppCard>

                <AppCard title="Messagerie (24 h)">
                    <dl class="grid grid-cols-3 gap-4">
                        <div>
                            <dt class="text-sm text-slate-500">Envoyés</dt>
                            <dd class="text-xl font-bold text-slate-900 tabular">{{ mail.sent_24h }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-slate-500">Échecs</dt>
                            <dd class="text-xl font-bold text-slate-900 tabular">{{ mail.failed_24h }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-slate-500">En file</dt>
                            <dd class="text-xl font-bold text-slate-900 tabular">{{ mail.queued }}</dd>
                        </div>
                    </dl>
                </AppCard>

                <AppCard title="Runtime">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Release</dt>
                            <dd class="font-medium text-slate-900">{{ release }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">PHP</dt>
                            <dd class="font-medium text-slate-900">{{ php }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Laravel</dt>
                            <dd class="font-medium text-slate-900">{{ laravel }}</dd>
                        </div>
                    </dl>
                </AppCard>
            </div>
        </div>
    </PlatformLayout>
</template>
