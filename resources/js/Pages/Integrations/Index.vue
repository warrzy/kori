<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppModal from '@/Components/ui/AppModal.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface IntegrationRow {
    uuid: string;
    name: string;
    callback_url: string;
    events: string[];
    is_active: boolean;
    last_delivery_at: string | null;
}

defineProps<{
    integrations: IntegrationRow[];
    deliveries: {
        uuid: string;
        event: string;
        status: string;
        http_status: number | null;
        integration: string | null;
        created_at: string | null;
        error: string | null;
    }[];
    availableEvents: string[];
}>();

const page = usePage();
const { dateTime } = useFormat();
const showCreate = ref(false);
const form = useForm<{ name: string; callback_url: string; events: string[] }>({
    name: '',
    callback_url: '',
    events: ['cash.session.opened'],
});

const flashSecret = computed(
    () => (page.props.flash as { integration_secret?: string } | undefined)?.integration_secret,
);

function create(): void {
    form.post(route('integrations.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
        },
    });
}

function toggle(row: IntegrationRow): void {
    router.patch(route('integrations.toggle', row.uuid), { active: !row.is_active }, { preserveScroll: true });
}

function rotate(row: IntegrationRow): void {
    if (window.confirm(`Régénérer le secret de « ${row.name} » ? L'ancien secret cessera de fonctionner.`)) {
        router.post(route('integrations.rotate', row.uuid), {}, { preserveScroll: true });
    }
}

function testDelivery(row: IntegrationRow): void {
    router.post(route('integrations.test', row.uuid), {}, { preserveScroll: true });
}

function toggleEvent(event: string): void {
    if (form.events.includes(event)) {
        form.events = form.events.filter((e) => e !== event);
    } else {
        form.events = [...form.events, event];
    }
}
</script>

<template>
    <AppLayout title="Intégrations">
        <PageHeader
            title="Intégrations"
            subtitle="Webhooks signés vers vos applications (Ecom-TRANS, restogest…). Les autres dépôts ne sont pas modifiés."
        >
            <template #actions>
                <AppButton data-testid="create-integration" @click="showCreate = true">Nouvelle intégration</AppButton>
            </template>
        </PageHeader>

        <div
            v-if="flashSecret"
            class="mb-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-950 ring-1 ring-amber-200"
            data-testid="integration-secret"
        >
            <p class="font-semibold">Secret à copier maintenant</p>
            <code class="mt-2 block rounded bg-white px-2 py-1 break-all">{{ flashSecret }}</code>
        </div>

        <AppCard title="Endpoints">
            <ul v-if="integrations.length" class="divide-y divide-slate-100">
                <li
                    v-for="row in integrations"
                    :key="row.uuid"
                    class="flex flex-col gap-2 py-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <p class="font-medium text-slate-900">{{ row.name }}</p>
                        <p class="text-sm text-slate-500">{{ row.callback_url }}</p>
                        <p class="text-xs text-slate-400">{{ row.events.join(', ') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <AppButton size="sm" variant="secondary" @click="toggle(row)">{{
                            row.is_active ? 'Désactiver' : 'Activer'
                        }}</AppButton>
                        <AppButton size="sm" variant="secondary" @click="rotate(row)">Régénérer le secret</AppButton>
                        <AppButton size="sm" variant="ghost" @click="testDelivery(row)">Tester</AppButton>
                    </div>
                </li>
            </ul>
            <p v-else class="text-sm text-slate-500">Aucune intégration configurée.</p>
        </AppCard>

        <AppCard title="Dernières livraisons" class="mt-6">
            <ul v-if="deliveries.length" class="divide-y divide-slate-100 text-sm">
                <li v-for="d in deliveries" :key="d.uuid" class="py-3">
                    <p class="font-medium">
                        {{ d.event }} · {{ d.status }}{{ d.http_status ? ` (${d.http_status})` : '' }}
                    </p>
                    <p class="text-slate-500">
                        {{ d.integration }} · {{ d.created_at ? dateTime(d.created_at) : '—' }}
                    </p>
                    <p v-if="d.error" class="text-rose-600">{{ d.error }}</p>
                </li>
            </ul>
            <p v-else class="text-sm text-slate-500">Aucune livraison.</p>
        </AppCard>

        <AppModal :show="showCreate" title="Nouvelle intégration" @close="showCreate = false">
            <form class="space-y-4" @submit.prevent="create">
                <TextField id="integration-name" v-model="form.name" label="Nom" required />
                <TextField
                    id="integration-callback"
                    v-model="form.callback_url"
                    label="URL de rappel"
                    required
                    placeholder="https://…"
                />
                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-slate-700">Événements</legend>
                    <label v-for="event in availableEvents" :key="event" class="mb-1 flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            class="rounded border-slate-300"
                            :checked="form.events.includes(event)"
                            @change="toggleEvent(event)"
                        />
                        {{ event }}
                    </label>
                </fieldset>
                <div class="flex justify-end gap-2">
                    <AppButton type="button" variant="ghost" @click="showCreate = false">Annuler</AppButton>
                    <AppButton type="submit" :disabled="form.processing">Créer</AppButton>
                </div>
            </form>
        </AppModal>
    </AppLayout>
</template>
