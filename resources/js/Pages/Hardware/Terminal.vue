<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppModal from '@/Components/ui/AppModal.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Peripheral {
    uuid: string;
    type: string;
    type_label: string;
    driver: string;
    connection: string;
    connection_label: string;
    name: string | null;
    model: string | null;
    serial_number: string | null;
    is_active: boolean;
    last_status: string | null;
    paper_width: number | null;
}

interface TerminalDetail {
    uuid: string;
    name: string;
    serial_number: string | null;
    os: string | null;
    app_version: string | null;
    agent_version: string | null;
    status: string;
    status_label: string;
    online: boolean;
    register: { uuid: string; code: string; name: string } | null;
    activation_expires_at: string | null;
    activated_at: string | null;
    last_seen_at: string | null;
    last_sync_at: string | null;
    peripherals: Peripheral[];
}

interface TerminalEvent {
    type: string;
    payload: Record<string, unknown> | null;
    created_at: string;
}

const props = defineProps<{
    terminal: TerminalDetail;
    events: TerminalEvent[];
    newCode: string | null;
}>();

const { dateTime } = useFormat();
const showRevoke = ref(false);
const revokeForm = useForm({ reason: '' });

function regenerate(): void {
    if (!window.confirm('Générer un nouveau code d’activation ? L’ancien code devient invalide.')) return;
    router.post(route('hardware.terminals.code', props.terminal.uuid), {}, { preserveScroll: true });
}

function revoke(): void {
    revokeForm.post(route('hardware.terminals.revoke', props.terminal.uuid), {
        preserveScroll: true,
        onSuccess: () => {
            showRevoke.value = false;
            revokeForm.reset();
        },
    });
}

function statusTone(status: string): 'success' | 'warning' | 'danger' | 'neutral' | 'info' {
    if (status === 'active') return 'success';
    if (status === 'pending') return 'warning';
    if (status === 'suspended') return 'danger';
    if (status === 'revoked') return 'neutral';
    return 'info';
}
</script>

<template>
    <AppLayout :title="terminal.name">
        <PageHeader :title="terminal.name" :subtitle="terminal.status_label">
            <template #actions>
                <AppButton variant="secondary" :href="route('hardware.terminals.index')">Retour</AppButton>
                <AppButton v-if="terminal.status !== 'revoked'" variant="secondary" @click="regenerate"
                    >Nouveau code</AppButton
                >
                <AppButton v-if="terminal.status !== 'revoked'" variant="danger" @click="showRevoke = true"
                    >Révoquer</AppButton
                >
            </template>
        </PageHeader>

        <p class="mb-4">
            <Link :href="route('hardware.terminals.index')" class="text-sm text-brand-700 hover:underline"
                >← Terminaux</Link
            >
        </p>

        <div
            v-if="newCode"
            class="mb-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200"
            role="status"
        >
            <p class="font-semibold">Code d’activation</p>
            <p class="mt-1 font-mono text-lg tracking-widest">{{ newCode }}</p>
            <p class="mt-1">Valable 30 minutes. Il ne sera plus réaffiché après navigation.</p>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <AppCard title="Informations">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Statut</dt>
                        <dd><StatusBadge :tone="statusTone(terminal.status)" :label="terminal.status_label" /></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Connexion</dt>
                        <dd>
                            <StatusBadge
                                :tone="terminal.online ? 'success' : 'neutral'"
                                :label="terminal.online ? 'En ligne' : 'Hors ligne'"
                            />
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Caisse</dt>
                        <dd class="font-medium text-slate-900">
                            <template v-if="terminal.register"
                                >{{ terminal.register.code }} — {{ terminal.register.name }}</template
                            >
                            <template v-else>—</template>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">N° de série</dt>
                        <dd class="font-medium text-slate-900">{{ terminal.serial_number ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Système</dt>
                        <dd class="font-medium text-slate-900">{{ terminal.os ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Application</dt>
                        <dd class="font-medium text-slate-900">{{ terminal.app_version ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Agent</dt>
                        <dd class="font-medium text-slate-900">{{ terminal.agent_version ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Activé le</dt>
                        <dd class="font-medium text-slate-900">{{ dateTime(terminal.activated_at) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Dernière vue</dt>
                        <dd class="font-medium text-slate-900">{{ dateTime(terminal.last_seen_at) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Dernière synchro</dt>
                        <dd class="font-medium text-slate-900">{{ dateTime(terminal.last_sync_at) }}</dd>
                    </div>
                </dl>
            </AppCard>

            <AppCard title="Périphériques">
                <EmptyState
                    v-if="!terminal.peripherals.length"
                    icon="register"
                    title="Aucun périphérique déclaré"
                    description="KORI ne revendique aucune compatibilité matérielle particulière. Les périphériques apparaîtront lorsqu’ils seront déclarés par l’agent."
                />
                <ul v-else class="divide-y divide-slate-100">
                    <li v-for="p in terminal.peripherals" :key="p.uuid" class="py-3">
                        <p class="font-medium text-slate-900">{{ p.name || p.type_label }}</p>
                        <p class="text-sm text-slate-500">
                            {{ p.type_label }} · {{ p.connection_label }} · {{ p.driver }}
                            <span v-if="p.model"> · {{ p.model }}</span>
                        </p>
                    </li>
                </ul>
            </AppCard>
        </div>

        <AppCard title="Événements récents" class="mt-6">
            <EmptyState v-if="!events.length" icon="audit" title="Aucun événement" />
            <ul v-else class="divide-y divide-slate-100">
                <li v-for="(event, index) in events" :key="index" class="flex flex-col gap-1 py-3 sm:flex-row sm:gap-4">
                    <time class="w-40 shrink-0 text-sm text-slate-500 tabular" :datetime="event.created_at">{{
                        dateTime(event.created_at)
                    }}</time>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-900">{{ event.type }}</p>
                        <p v-if="event.payload" class="truncate text-xs text-slate-500">
                            {{ JSON.stringify(event.payload) }}
                        </p>
                    </div>
                </li>
            </ul>
        </AppCard>

        <AppModal :show="showRevoke" title="Révoquer le terminal" @close="showRevoke = false">
            <form class="space-y-4" novalidate @submit.prevent="revoke">
                <p class="text-sm text-slate-600">
                    Le terminal ne pourra plus se connecter. Cette action est irréversible pour ce jeton.
                </p>
                <TextareaField
                    id="reason"
                    v-model="revokeForm.reason"
                    label="Motif"
                    required
                    :error="revokeForm.errors.reason"
                />
                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" @click="showRevoke = false">Annuler</AppButton>
                    <AppButton type="submit" variant="danger" :loading="revokeForm.processing">Révoquer</AppButton>
                </div>
            </form>
        </AppModal>
    </AppLayout>
</template>
