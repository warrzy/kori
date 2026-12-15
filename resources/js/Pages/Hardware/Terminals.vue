<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppModal from '@/Components/ui/AppModal.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface TerminalRow {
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
    peripherals: unknown[];
}

const props = defineProps<{
    terminals: TerminalRow[];
    registers: { uuid: string; code: string; name: string }[];
    usage: { label: string; used: number; max: number | null };
    newCode: string | null;
}>();

const { dateTime } = useFormat();
const showCreate = ref(false);

const form = useForm<{ name: string; register: string | null }>({
    name: '',
    register: null,
});

function createTerminal(): void {
    form.post(route('hardware.terminals.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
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
    <AppLayout title="Terminaux">
        <PageHeader
            title="Terminaux de caisse"
            :subtitle="`Utilisation : ${usage.used}${usage.max === null ? '' : ` / ${usage.max}`} ${usage.label.toLowerCase()}`"
        >
            <template #actions>
                <AppButton data-testid="create-terminal" @click="showCreate = true">Nouveau terminal</AppButton>
            </template>
        </PageHeader>

        <div
            v-if="newCode"
            class="mb-6 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200"
            role="status"
        >
            <p class="font-semibold">Code d’activation</p>
            <p class="mt-1 font-mono text-lg tracking-widest">{{ newCode }}</p>
            <p class="mt-1">Valable 30 minutes. Saisissez-le sur l’appareil — il ne sera plus réaffiché.</p>
        </div>

        <AppCard>
            <EmptyState
                v-if="!terminals.length"
                icon="register"
                title="Aucun terminal"
                description="Les terminaux permettent de connecter un appareil de caisse à KORI. Aucune compatibilité matérielle spécifique n’est revendiquée ici."
            >
                <AppButton @click="showCreate = true">Créer un terminal</AppButton>
            </EmptyState>
            <ul v-else class="divide-y divide-slate-100">
                <li v-for="terminal in terminals" :key="terminal.uuid" class="py-3">
                    <Link
                        :href="route('hardware.terminals.show', terminal.uuid)"
                        class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <p class="font-medium text-slate-900 hover:text-brand-800">{{ terminal.name }}</p>
                            <p class="text-sm text-slate-500">
                                <span v-if="terminal.register"
                                    >{{ terminal.register.code }} — {{ terminal.register.name }}</span
                                >
                                <span v-else>Aucune caisse liée</span>
                                <span v-if="terminal.last_seen_at">
                                    · vu le {{ dateTime(terminal.last_seen_at) }}
                                </span>
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <StatusBadge :tone="statusTone(terminal.status)" :label="terminal.status_label" />
                            <StatusBadge
                                :tone="terminal.online ? 'success' : 'neutral'"
                                :label="terminal.online ? 'En ligne' : 'Hors ligne'"
                            />
                        </div>
                    </Link>
                </li>
            </ul>
        </AppCard>

        <AppModal :show="showCreate" title="Nouveau terminal" @close="showCreate = false">
            <form class="space-y-4" novalidate @submit.prevent="createTerminal">
                <TextField id="name" v-model="form.name" label="Nom" required :error="form.errors.name" />
                <SelectField
                    id="register"
                    v-model="form.register"
                    label="Caisse (optionnel)"
                    placeholder="Aucune"
                    :options="registers.map((r) => ({ value: r.uuid, label: `${r.code} — ${r.name}` }))"
                    :error="form.errors.register"
                />
                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" @click="showCreate = false">Annuler</AppButton>
                    <AppButton type="submit" :loading="form.processing">Créer</AppButton>
                </div>
            </form>
        </AppModal>
    </AppLayout>
</template>
