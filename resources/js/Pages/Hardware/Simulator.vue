<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import TextField from '@/Components/ui/TextField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface SimulatorState {
    printer_online: boolean;
    paper: boolean;
    drawer_open: boolean;
    drawer_sensor: boolean;
    scale_grams: number | null;
    display: string[];
    payment_scenario: string;
    network: boolean;
    tickets: { title: string; width: number; lines: string[]; duplicate: boolean; printed_at: string }[];
    payments: unknown[];
    scans: { raw: string; code: string | null; valid: boolean; variable: unknown; at: string }[];
}

interface OpeningRow {
    reason: string;
    justification: string | null;
    result: string;
    user: string;
    simulated: boolean;
    created_at: string;
}

const props = defineProps<{
    state: SimulatorState;
    registers: { uuid: string; code: string; name: string }[];
    openings: OpeningRow[];
    can: { drawer: boolean };
}>();

const { dateTime } = useFormat();

const simForm = useForm({
    printer_online: props.state.printer_online,
    paper: props.state.paper,
    network: props.state.network,
    drawer_open: props.state.drawer_open,
    payment_scenario: props.state.payment_scenario,
    scale_grams: props.state.scale_grams,
});

const scanForm = useForm({ scan: '' });
const displayForm = useForm({ display: (props.state.display ?? []).join('\n') });
const paymentForm = useForm({ amount: 1000 });
const drawerForm = useForm<{ register: string | null; justification: string }>({
    register: props.registers[0]?.uuid ?? null,
    justification: '',
});
const drawerRegister = ref(props.registers[0]?.uuid ?? null);

function saveState(): void {
    simForm
        .transform((data) => ({
            ...data,
            scale_grams:
                data.scale_grams === null || data.scale_grams === ('' as unknown) ? null : Number(data.scale_grams),
        }))
        .post(route('hardware.simulator.update'), { preserveScroll: true });
}

function sendScan(): void {
    scanForm.post(route('hardware.simulator.update'), {
        preserveScroll: true,
        onSuccess: () => scanForm.reset(),
    });
}

function sendDisplay(): void {
    displayForm
        .transform((data) => ({
            display: data.display
                .split('\n')
                .map((l) => l.trim())
                .filter(Boolean)
                .slice(0, 8),
        }))
        .post(route('hardware.simulator.update'), { preserveScroll: true });
}

function resetSimulator(): void {
    if (!window.confirm('Réinitialiser le simulateur ?')) return;
    router.post(route('hardware.simulator.update'), { reset: true }, { preserveScroll: true });
}

function simulatePayment(): void {
    paymentForm.post(route('hardware.simulator.payment'), { preserveScroll: true });
}

function openDrawer(): void {
    if (!drawerRegister.value) return;
    drawerForm.justification = drawerForm.justification;
    router.post(
        route('hardware.drawer.open', drawerRegister.value),
        { justification: drawerForm.justification },
        {
            preserveScroll: true,
            onSuccess: () => {
                drawerForm.justification = '';
            },
        },
    );
}
</script>

<template>
    <AppLayout title="Simulateur matériel">
        <PageHeader
            title="Simulateur matériel"
            subtitle="Environnement de développement / recette uniquement. Aucun matériel réel ni prestataire de paiement."
        >
            <template #actions>
                <AppButton variant="secondary" @click="resetSimulator">Réinitialiser</AppButton>
            </template>
        </PageHeader>

        <div class="mb-6 rounded-xl bg-slate-100 p-4 text-sm text-slate-700 ring-1 ring-slate-200">
            Ce simulateur ne revendique aucune compatibilité avec des imprimantes, tiroirs ou TPE du marché. Les
            paiements sont fictifs.
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <AppCard title="État des périphériques virtuels">
                <form class="space-y-4" novalidate @submit.prevent="saveState">
                    <div class="flex flex-wrap gap-4 text-sm">
                        <label class="flex items-center gap-2">
                            <input
                                v-model="simForm.printer_online"
                                type="checkbox"
                                class="rounded border-slate-300 text-brand-700"
                            />
                            Imprimante en ligne
                        </label>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="simForm.paper"
                                type="checkbox"
                                class="rounded border-slate-300 text-brand-700"
                            />
                            Papier présent
                        </label>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="simForm.network"
                                type="checkbox"
                                class="rounded border-slate-300 text-brand-700"
                            />
                            Réseau OK
                        </label>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="simForm.drawer_open"
                                type="checkbox"
                                class="rounded border-slate-300 text-brand-700"
                            />
                            Tiroir ouvert
                        </label>
                    </div>
                    <SelectField
                        id="payment_scenario"
                        v-model="simForm.payment_scenario"
                        label="Scénario de paiement simulé"
                        :options="[
                            { value: 'approve', label: 'Approuver' },
                            { value: 'decline', label: 'Refuser' },
                            { value: 'pending', label: 'En attente' },
                            { value: 'expire', label: 'Expirer' },
                        ]"
                    />
                    <TextField
                        id="scale_grams"
                        v-model="simForm.scale_grams"
                        label="Balance (grammes)"
                        type="number"
                        inputmode="numeric"
                        hint="Laisser vide pour aucune mesure."
                    />
                    <AppButton type="submit" :loading="simForm.processing">Appliquer</AppButton>
                </form>
            </AppCard>

            <div class="space-y-6">
                <AppCard title="Scan de code-barres">
                    <form class="space-y-4" novalidate @submit.prevent="sendScan">
                        <TextField
                            id="scan"
                            v-model="scanForm.scan"
                            label="Code scanné"
                            required
                            :error="scanForm.errors.scan"
                        />
                        <AppButton type="submit" :loading="scanForm.processing">Simuler un scan</AppButton>
                    </form>
                    <ul v-if="state.scans?.length" class="mt-4 divide-y divide-slate-100 text-sm">
                        <li v-for="(s, i) in state.scans" :key="i" class="py-2">
                            <span class="font-mono">{{ s.raw }}</span>
                            — {{ s.valid ? 'valide' : 'invalide' }}
                            <span class="text-slate-500">· {{ dateTime(s.at) }}</span>
                        </li>
                    </ul>
                </AppCard>

                <AppCard title="Afficheur client">
                    <form class="space-y-4" novalidate @submit.prevent="sendDisplay">
                        <TextareaField
                            id="display"
                            v-model="displayForm.display"
                            label="Lignes (une par ligne, max 8)"
                            :rows="4"
                        />
                        <AppButton type="submit" :loading="displayForm.processing">Afficher</AppButton>
                    </form>
                </AppCard>

                <AppCard title="Paiement simulé">
                    <form class="space-y-4" novalidate @submit.prevent="simulatePayment">
                        <TextField
                            id="amount"
                            v-model="paymentForm.amount"
                            label="Montant (unités mineures)"
                            type="number"
                            inputmode="numeric"
                            required
                            :error="paymentForm.errors.amount"
                        />
                        <AppButton type="submit" :loading="paymentForm.processing">Simuler un paiement</AppButton>
                    </form>
                </AppCard>
            </div>
        </div>

        <AppCard v-if="can.drawer" title="Ouverture manuelle du tiroir" class="mt-6">
            <form class="grid max-w-xl gap-4 sm:grid-cols-2" novalidate @submit.prevent="openDrawer">
                <SelectField
                    id="drawer_register"
                    v-model="drawerRegister"
                    label="Caisse"
                    required
                    :options="registers.map((r) => ({ value: r.uuid, label: `${r.code} — ${r.name}` }))"
                />
                <TextField
                    id="justification"
                    v-model="drawerForm.justification"
                    label="Justification"
                    required
                    :error="drawerForm.errors.justification"
                />
                <div class="sm:col-span-2">
                    <AppButton type="submit">Ouvrir le tiroir</AppButton>
                </div>
            </form>
        </AppCard>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <AppCard title="Tickets imprimés (virtuels)">
                <p v-if="!state.tickets?.length" class="text-sm text-slate-500">Aucun ticket pour le moment.</p>
                <ul v-else class="divide-y divide-slate-100 text-sm">
                    <li v-for="(t, i) in state.tickets" :key="i" class="py-3">
                        <p class="font-medium text-slate-900">
                            {{ t.title }} <span v-if="t.duplicate">(duplicata)</span> · {{ t.width }} mm
                        </p>
                        <p class="text-slate-500">{{ dateTime(t.printed_at) }}</p>
                    </li>
                </ul>
            </AppCard>

            <AppCard title="Ouvertures de tiroir">
                <p v-if="!openings.length" class="text-sm text-slate-500">Aucune ouverture récente.</p>
                <ul v-else class="divide-y divide-slate-100 text-sm">
                    <li v-for="(o, i) in openings" :key="i" class="py-3">
                        <p class="font-medium text-slate-900">{{ o.reason }} — {{ o.result }}</p>
                        <p class="text-slate-500">
                            {{ o.user }} · {{ dateTime(o.created_at) }}
                            <span v-if="o.simulated"> · simulé</span>
                        </p>
                        <p v-if="o.justification" class="text-slate-600">{{ o.justification }}</p>
                    </li>
                </ul>
            </AppCard>
        </div>
    </AppLayout>
</template>
