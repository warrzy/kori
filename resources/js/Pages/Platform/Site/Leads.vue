<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { Link, router } from '@inertiajs/vue3';

interface LeadRow {
    uuid: string;
    type: string;
    type_label: string;
    name: string;
    email: string;
    phone: string | null;
    company_name: string | null;
    message: string | null;
    status: string;
    status_label: string;
    created_at: string | null;
}

const props = defineProps<{
    leads: LeadRow[];
    filter: string;
    types: { value: string; label: string }[];
    sectionTitle?: string;
    sectionSubtitle?: string;
}>();

function handle(lead: LeadRow): void {
    router.post(route('platform.site.leads.handle', lead.uuid));
}

function filterHref(type: string): string {
    if (type === 'contact') return route('platform.site.contacts');
    if (type === 'demo') return route('platform.site.demo-requests');
    return route('platform.site.leads', type ? { type } : {});
}
</script>

<template>
    <PlatformLayout :title="props.sectionTitle || 'Demandes site'">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
            <PageHeader
                :title="props.sectionTitle || 'Demandes'"
                :subtitle="props.sectionSubtitle || 'Contact, démo, devis, partenariat'"
            />
            <div class="mb-4 flex flex-wrap gap-2">
                <Link
                    :href="route('platform.site.leads')"
                    class="rounded-lg px-3 py-1.5 text-sm"
                    :class="!filter ? 'bg-slate-900 text-white' : 'bg-white ring-1 ring-slate-200'"
                    >Toutes</Link
                >
                <Link
                    v-for="t in types"
                    :key="t.value"
                    :href="filterHref(t.value)"
                    class="rounded-lg px-3 py-1.5 text-sm"
                    :class="filter === t.value ? 'bg-slate-900 text-white' : 'bg-white ring-1 ring-slate-200'"
                    >{{ t.label }}</Link
                >
            </div>
            <ul class="space-y-3">
                <li v-for="lead in leads" :key="lead.uuid" class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ lead.name }} · {{ lead.type_label }}</p>
                            <p class="text-sm text-slate-600">{{ lead.email }}</p>
                            <p v-if="lead.company_name" class="text-sm text-slate-500">{{ lead.company_name }}</p>
                            <p v-if="lead.message" class="mt-2 text-sm text-slate-600">{{ lead.message }}</p>
                        </div>
                        <StatusBadge :label="lead.status_label" :tone="lead.status === 'new' ? 'warning' : 'success'" />
                    </div>
                    <div class="mt-3 flex items-center gap-3">
                        <AppButton v-if="lead.status === 'new'" size="sm" @click="handle(lead)"
                            >Marquer traitée</AppButton
                        >
                        <span class="text-xs text-slate-400">{{ lead.created_at }}</span>
                    </div>
                </li>
                <li v-if="!leads.length" class="text-sm text-slate-500">Aucune demande.</li>
            </ul>
        </div>
    </PlatformLayout>
</template>
