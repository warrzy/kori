<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppModal from '@/Components/ui/AppModal.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import { Cpu, MonitorSmartphone, Plus, TabletSmartphone } from '@lucide/vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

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

defineProps<{
    terminals: TerminalRow[];
    registers: { uuid: string; code: string; name: string }[];
    usage: { label: string; used: number; max: number | null };
    newCode: string | null;
}>();

const page = usePage();
const { dateTime } = useFormat();
const showCreate = ref(false);
const wizardStep = ref(1);

const form = useForm<{ name: string; register: string | null; kind: 'physical' | 'simulated' }>({
    name: '',
    register: null,
    kind: 'physical',
});

const simulatorAvailable = computed(() => page.props.app.simulator_available !== false);

function openWizard(): void {
    wizardStep.value = 1;
    form.reset();
    form.kind = 'physical';
    showCreate.value = true;
}

function nextStep(): void {
    if (wizardStep.value === 1 && !form.name.trim()) {
        return;
    }
    wizardStep.value = Math.min(3, wizardStep.value + 1);
}

function prevStep(): void {
    wizardStep.value = Math.max(1, wizardStep.value - 1);
}

function createTerminal(): void {
    // Le backend ne connaît pas encore « kind » : on le préfixe au nom pour distinguer l’UI.
    const payloadName =
        form.kind === 'simulated' && !form.name.toLowerCase().includes('simul') ? `${form.name} (simulé)` : form.name;
    form.transform((data) => ({ name: payloadName, register: data.register })).post(route('hardware.terminals.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
            wizardStep.value = 1;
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

function isSimulated(terminal: TerminalRow): boolean {
    const hay = `${terminal.name} ${terminal.os ?? ''} ${terminal.agent_version ?? ''}`.toLowerCase();
    return /simul|virtual|virtuel/.test(hay);
}
</script>

<template>
    <AppLayout title="Terminaux">
        <PageHeader
            title="Terminaux de caisse"
            :subtitle="`Utilisation : ${usage.used}${usage.max === null ? '' : ` / ${usage.max}`} ${usage.label.toLowerCase()}`"
        >
            <template #actions>
                <AppButton v-if="simulatorAvailable" variant="secondary" :href="route('hardware.simulator')"
                    >Simulateur POS</AppButton
                >
                <AppButton data-testid="create-terminal" @click="openWizard">
                    <Plus class="size-4" />
                    Ajouter un terminal
                </AppButton>
            </template>
        </PageHeader>

        <div
            v-if="newCode"
            class="animate-scale-in mb-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200"
            role="status"
        >
            <p class="font-semibold">Code d’activation</p>
            <p class="mt-1 font-mono text-lg tracking-widest">{{ newCode }}</p>
            <p class="mt-1">Valable 30 minutes. Saisissez-le sur l’appareil — il ne sera plus réaffiché.</p>
        </div>

        <EmptyState
            v-if="!terminals.length"
            :lucide="MonitorSmartphone"
            title="Aucun terminal"
            description="Ajoutez un appareil physique ou utilisez le simulateur pour les tests en recette."
        >
            <AppButton @click="openWizard">Ajouter un terminal</AppButton>
        </EmptyState>

        <div v-else class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <Link
                v-for="terminal in terminals"
                :key="terminal.uuid"
                :href="route('hardware.terminals.show', terminal.uuid)"
                class="group rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200/80 transition hover:ring-brand-300"
            >
                <div class="flex items-start justify-between gap-2">
                    <div
                        class="grid size-10 place-items-center rounded-xl"
                        :class="isSimulated(terminal) ? 'bg-violet-50 text-violet-700' : 'bg-brand-50 text-brand-800'"
                    >
                        <Cpu v-if="isSimulated(terminal)" class="size-5" />
                        <TabletSmartphone v-else class="size-5" />
                    </div>
                    <div class="flex flex-wrap justify-end gap-1.5">
                        <StatusBadge
                            :tone="isSimulated(terminal) ? 'info' : 'neutral'"
                            :label="isSimulated(terminal) ? 'Simulé' : 'Physique'"
                        />
                        <StatusBadge :tone="statusTone(terminal.status)" :label="terminal.status_label" />
                    </div>
                </div>
                <h3 class="mt-3 font-semibold text-slate-900 group-hover:text-brand-800">{{ terminal.name }}</h3>
                <p class="mt-1 text-sm text-slate-500">
                    <span v-if="terminal.register">{{ terminal.register.code }} — {{ terminal.register.name }}</span>
                    <span v-else>Aucune caisse liée</span>
                </p>
                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                    <StatusBadge
                        :tone="terminal.online ? 'success' : 'neutral'"
                        :label="terminal.online ? 'En ligne' : 'Hors ligne'"
                    />
                    <span v-if="terminal.last_seen_at">Vu le {{ dateTime(terminal.last_seen_at) }}</span>
                    <span v-else-if="!terminal.activated_at">En attente d’appairage</span>
                </div>
            </Link>
        </div>

        <AppModal :show="showCreate" title="Ajouter un terminal" size="lg" @close="showCreate = false">
            <div class="mb-5 flex gap-2 text-xs font-semibold">
                <span
                    v-for="step in 3"
                    :key="step"
                    class="flex-1 rounded-full px-2 py-1 text-center"
                    :class="wizardStep >= step ? 'bg-brand-100 text-brand-800' : 'bg-slate-100 text-slate-400'"
                    >Étape {{ step }}</span
                >
            </div>

            <form class="space-y-4" novalidate @submit.prevent="wizardStep < 3 ? nextStep() : createTerminal()">
                <div v-if="wizardStep === 1" class="animate-fade-in space-y-4">
                    <TextField
                        id="name"
                        v-model="form.name"
                        label="Nom du terminal"
                        required
                        :error="form.errors.name"
                    />
                    <SelectField
                        id="register"
                        v-model="form.register"
                        label="Caisse (optionnel)"
                        placeholder="Aucune"
                        :options="registers.map((r) => ({ value: r.uuid, label: `${r.code} — ${r.name}` }))"
                        :error="form.errors.register"
                    />
                </div>

                <div v-else-if="wizardStep === 2" class="animate-fade-in space-y-3">
                    <p class="text-sm text-slate-600">Quel type d’équipement ajoutez-vous ?</p>
                    <label
                        class="flex cursor-pointer items-start gap-3 rounded-xl p-4 ring-1 transition"
                        :class="
                            form.kind === 'physical'
                                ? 'bg-brand-50 ring-brand-300'
                                : 'bg-white ring-slate-200 hover:ring-slate-300'
                        "
                    >
                        <input v-model="form.kind" type="radio" value="physical" class="mt-1 text-brand-700" />
                        <span>
                            <span class="block font-semibold text-slate-900">Appareil physique</span>
                            <span class="mt-0.5 block text-sm text-slate-500"
                                >Tablette, PC ou terminal POS réel à appairer avec un code.</span
                            >
                        </span>
                    </label>
                    <label
                        class="flex cursor-pointer items-start gap-3 rounded-xl p-4 ring-1 transition"
                        :class="
                            form.kind === 'simulated'
                                ? 'bg-brand-50 ring-brand-300'
                                : 'bg-white ring-slate-200 hover:ring-slate-300'
                        "
                    >
                        <input v-model="form.kind" type="radio" value="simulated" class="mt-1 text-brand-700" />
                        <span>
                            <span class="block font-semibold text-slate-900">Environnement simulé</span>
                            <span class="mt-0.5 block text-sm text-slate-500"
                                >Pour la recette et le développement — aucun matériel réel.</span
                            >
                        </span>
                    </label>
                </div>

                <div v-else class="animate-fade-in space-y-3 text-sm">
                    <p class="rounded-lg bg-slate-50 p-3 text-slate-700 ring-1 ring-slate-200">
                        <strong>{{ form.name }}</strong>
                        —
                        {{ form.kind === 'simulated' ? 'environnement simulé' : 'appareil physique'
                        }}{{ form.register ? `, caisse sélectionnée` : '' }}.
                    </p>
                    <p class="text-slate-500">
                        Un code d’activation sera généré après création. Aucune compatibilité matérielle spécifique
                        n’est revendiquée.
                    </p>
                </div>

                <div class="flex justify-between gap-2 pt-2">
                    <AppButton v-if="wizardStep > 1" type="button" variant="ghost" @click="prevStep">Retour</AppButton>
                    <div v-else />
                    <div class="flex gap-2">
                        <AppButton type="button" variant="secondary" @click="showCreate = false">Annuler</AppButton>
                        <AppButton v-if="wizardStep < 3" type="submit">Continuer</AppButton>
                        <AppButton v-else type="submit" :loading="form.processing">Créer</AppButton>
                    </div>
                </div>
            </form>
        </AppModal>
    </AppLayout>
</template>
