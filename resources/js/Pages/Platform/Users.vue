<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Paginated } from '@/types';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface PlatformUser {
    id: number;
    name: string;
    email: string;
    verified: boolean;
    platform_admin: boolean;
    two_factor: boolean;
    companies: number;
    created_at: string;
}

const props = defineProps<{
    users: Paginated<PlatformUser>;
    filters: { q: string };
}>();

const { date } = useFormat();
const q = ref(props.filters.q ?? '');

function search(): void {
    router.get(route('platform.users'), { q: q.value || undefined }, { preserveState: true, replace: true });
}
</script>

<template>
    <PlatformLayout title="Utilisateurs">
        <PageHeader title="Utilisateurs" subtitle="Comptes inscrits sur la plateforme." />

        <AppCard class="mb-6">
            <form class="flex flex-col gap-3 sm:flex-row sm:items-end" @submit.prevent="search">
                <div class="flex-1">
                    <TextField id="q" v-model="q" label="Recherche" placeholder="Nom ou e-mail" />
                </div>
                <AppButton type="submit" variant="secondary">Filtrer</AppButton>
            </form>
        </AppCard>

        <AppCard>
            <EmptyState v-if="!users.data.length" icon="users" title="Aucun utilisateur" />
            <ul v-else class="divide-y divide-slate-100">
                <li
                    v-for="user in users.data"
                    :key="user.id"
                    class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0">
                        <p class="font-medium text-slate-900">{{ user.name }}</p>
                        <p class="truncate text-sm text-slate-500">
                            {{ user.email }} · inscrit le {{ date(user.created_at) }} ·
                            {{ user.companies }} entreprise(s)
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <StatusBadge
                            :tone="user.verified ? 'success' : 'warning'"
                            :label="user.verified ? 'Vérifié' : 'Non vérifié'"
                        />
                        <StatusBadge v-if="user.platform_admin" tone="info" label="Admin plateforme" />
                        <StatusBadge
                            :tone="user.two_factor ? 'success' : 'neutral'"
                            :label="user.two_factor ? '2FA' : 'Sans 2FA'"
                        />
                    </div>
                </li>
            </ul>
            <AppPagination :links="users.links" :from="users.from" :to="users.to" :total="users.total" />
        </AppCard>
    </PlatformLayout>
</template>
