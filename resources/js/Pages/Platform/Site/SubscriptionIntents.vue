<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import type { Paginated } from '@/types';
import { router } from '@inertiajs/vue3';

interface IntentRow {
    uuid: string;
    company_name: string | null;
    email: string | null;
    plan_code: string | null;
    billing_cycle: string | null;
    status: string;
    admin_note: string | null;
    created_at: string | null;
    acknowledged_at: string | null;
    validated_at: string | null;
    activated_at: string | null;
}

const props = defineProps<{
    intents: Paginated<IntentRow>;
    filters: { status: string | null };
}>();

function filterStatus(event: Event): void {
    const status = (event.target as HTMLSelectElement).value || undefined;
    router.get(route('platform.site.subscription-intents'), { status }, { preserveState: true, replace: true });
}

function post(action: string, intent: IntentRow): void {
    router.post(route(action, intent.uuid), {}, { preserveScroll: true });
}

function tone(status: string): 'success' | 'warning' | 'danger' | 'neutral' | 'info' {
    if (status === 'activated') return 'success';
    if (status === 'validated' || status === 'acknowledged') return 'info';
    if (status === 'rejected') return 'danger';
    if (status === 'submitted') return 'warning';
    return 'neutral';
}
</script>

<template>
    <PlatformLayout title="Souscriptions">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
            <PageHeader
                title="Demandes de souscription"
                subtitle="Parcours CRM : accusé → validation manuelle → activation (sans paiement en ligne)."
            />

            <div class="mb-4">
                <label for="intent-status" class="sr-only">Filtrer par statut</label>
                <select
                    id="intent-status"
                    :value="filters.status ?? ''"
                    class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"
                    @change="filterStatus"
                >
                    <option value="">En cours (soumises / accusées / validées)</option>
                    <option value="submitted">Soumises</option>
                    <option value="acknowledged">Accusées</option>
                    <option value="validated">Validées</option>
                    <option value="activated">Activées</option>
                    <option value="rejected">Rejetées</option>
                    <option value="in_progress">En cours (wizard)</option>
                </select>
            </div>

            <EmptyState v-if="!intents.data.length" icon="audit" title="Aucune demande" />
            <ul v-else class="space-y-3">
                <li
                    v-for="intent in intents.data"
                    :key="intent.uuid"
                    class="rounded-xl bg-white p-4 ring-1 ring-slate-200"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-900">
                                {{ intent.company_name || 'Sans nom' }} · {{ intent.plan_code || '—' }}
                            </p>
                            <p class="text-sm text-slate-600">{{ intent.email }}</p>
                            <p class="text-xs text-slate-500">
                                {{ intent.billing_cycle === 'yearly' ? 'Annuelle' : 'Mensuelle' }} ·
                                {{ intent.created_at }}
                            </p>
                        </div>
                        <StatusBadge :tone="tone(intent.status)" :label="intent.status" />
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <AppButton
                            v-if="intent.status === 'submitted'"
                            size="sm"
                            variant="secondary"
                            @click="post('platform.site.subscription-intents.ack', intent)"
                            >Envoyer l’accusé</AppButton
                        >
                        <AppButton
                            v-if="['submitted', 'acknowledged', 'validated'].includes(intent.status)"
                            size="sm"
                            variant="secondary"
                            @click="post('platform.site.subscription-intents.remind', intent)"
                            >Relancer l’équipe</AppButton
                        >
                        <AppButton
                            v-if="['submitted', 'acknowledged'].includes(intent.status)"
                            size="sm"
                            @click="post('platform.site.subscription-intents.validate', intent)"
                            >Valider</AppButton
                        >
                        <AppButton
                            v-if="['submitted', 'acknowledged', 'validated'].includes(intent.status)"
                            size="sm"
                            @click="post('platform.site.subscription-intents.activate', intent)"
                            >Activer</AppButton
                        >
                        <AppButton
                            v-if="!['activated', 'rejected'].includes(intent.status)"
                            size="sm"
                            variant="secondary"
                            @click="post('platform.site.subscription-intents.reject', intent)"
                            >Rejeter</AppButton
                        >
                    </div>
                </li>
            </ul>
            <AppPagination
                class="mt-4"
                :links="intents.links"
                :from="intents.from"
                :to="intents.to"
                :total="intents.total"
            />
        </div>
    </PlatformLayout>
</template>
