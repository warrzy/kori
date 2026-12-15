<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatMoney } from '@/composables/money';
import { useFormat } from '@/composables/useFormat';
import type { CurrencyCode } from '@/types';
import { AlertTriangle, Banknote, Monitor, Printer, ScanBarcode, Scale, Wifi, WifiOff } from '@lucide/vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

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

const page = usePage();
const { dateTime } = useFormat();
const currency = computed((): CurrencyCode => page.props.auth.company?.currency ?? 'XOF');
const latestTicket = computed(() => props.state.tickets?.[0] ?? null);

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
const paymentForm = useForm({ amount: 5000 });
const drawerForm = useForm<{ register: string | null; justification: string }>({
    register: props.registers[0]?.uuid ?? null,
    justification: '',
});
const drawerRegister = ref(props.registers[0]?.uuid ?? null);

const amountLabel = computed(() => formatMoney(Number(paymentForm.amount) || 0, currency.value));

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

function deviceTone(ok: boolean): 'success' | 'danger' {
    return ok ? 'success' : 'danger';
}
</script>

<template>
    <AppLayout title="Simulateur POS">
        <PageHeader
            title="Simulateur POS"
            subtitle="Environnement de développement / recette uniquement. Aucun matériel réel ni prestataire de paiement."
        >
            <template #actions>
                <AppButton variant="secondary" @click="resetSimulator">Réinitialiser</AppButton>
            </template>
        </PageHeader>

        <div
            class="mb-5 flex items-start gap-3 rounded-xl bg-amber-50 p-3.5 text-sm text-amber-950 ring-1 ring-amber-200"
        >
            <AlertTriangle class="mt-0.5 size-4 shrink-0" />
            <p>
                Ce simulateur ne revendique aucune compatibilité avec des imprimantes, tiroirs ou TPE du marché. Les
                montants sont en {{ currency === 'XOF' || currency === 'XAF' ? 'FCFA' : currency }}.
            </p>
        </div>

        <!-- Visuel POS -->
        <div class="mb-5 grid gap-4 lg:grid-cols-12">
            <div class="rounded-2xl bg-slate-900 p-4 text-slate-100 shadow-lg lg:col-span-5">
                <div class="mb-3 flex items-center justify-between text-xs tracking-wider text-slate-400 uppercase">
                    <span>Poste de caisse virtuel</span>
                    <StatusBadge
                        :tone="state.network ? 'success' : 'danger'"
                        :label="state.network ? 'Réseau OK' : 'Réseau coupé'"
                    />
                </div>

                <!-- Afficheur client -->
                <div class="mb-4 rounded-lg bg-black p-3 font-mono text-sm text-emerald-400 ring-1 ring-slate-700">
                    <div class="mb-1 flex items-center gap-2 text-[10px] text-slate-500">
                        <Monitor class="size-3" /> Afficheur client
                    </div>
                    <p v-for="(line, i) in state.display?.length ? state.display : ['—']" :key="i" class="truncate">
                        {{ line || ' ' }}
                    </p>
                </div>

                <!-- Ticket -->
                <div
                    class="mb-4 rounded-lg bg-white p-3 font-mono text-[11px] leading-relaxed text-slate-800 shadow-inner"
                >
                    <div
                        class="mb-2 flex items-center gap-2 font-sans text-[10px] font-semibold tracking-wide text-slate-500 uppercase"
                    >
                        <Printer class="size-3" /> Ticket
                    </div>
                    <template v-if="latestTicket">
                        <p class="text-center font-bold">{{ latestTicket.title }}</p>
                        <p class="text-center text-slate-500">{{ latestTicket.width }} mm</p>
                        <pre class="mt-2 whitespace-pre-wrap">{{ latestTicket.lines?.join('\n') || '…' }}</pre>
                    </template>
                    <p v-else class="text-center text-slate-400">Aucun ticket imprimé</p>
                </div>

                <!-- Tiroir -->
                <div
                    class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm ring-1"
                    :class="
                        state.drawer_open
                            ? 'bg-amber-500/20 text-amber-100 ring-amber-400/40'
                            : 'bg-slate-800 text-slate-200 ring-slate-700'
                    "
                >
                    <span class="flex items-center gap-2">
                        <Banknote class="size-4" />
                        Tiroir-caisse
                    </span>
                    <span class="font-semibold">{{ state.drawer_open ? 'OUVERT' : 'Fermé' }}</span>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:col-span-7">
                <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
                    <div class="flex items-center justify-between">
                        <p class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                            <Printer class="size-4 text-brand-700" /> Imprimante
                        </p>
                        <StatusBadge
                            :tone="deviceTone(state.printer_online && state.paper)"
                            :label="!state.printer_online ? 'Hors ligne' : state.paper ? 'OK' : 'Sans papier'"
                        />
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Simulez une panne papier ou une coupure.</p>
                </div>
                <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
                    <div class="flex items-center justify-between">
                        <p class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                            <ScanBarcode class="size-4 text-brand-700" /> Scanner
                        </p>
                        <StatusBadge tone="info" :label="`${state.scans?.length ?? 0} scan(s)`" />
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Codes-barres EAN / variables.</p>
                </div>
                <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
                    <div class="flex items-center justify-between">
                        <p class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                            <Scale class="size-4 text-brand-700" /> Balance
                        </p>
                        <StatusBadge
                            :tone="state.scale_grams != null ? 'success' : 'neutral'"
                            :label="state.scale_grams != null ? `${state.scale_grams} g` : 'Inactive'"
                        />
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Poids simulé en grammes.</p>
                </div>
                <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200/80">
                    <div class="flex items-center justify-between">
                        <p class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                            <component :is="state.network ? Wifi : WifiOff" class="size-4 text-brand-700" />
                            Paiement
                        </p>
                        <StatusBadge tone="info" :label="state.payment_scenario" />
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Scénario TPE fictif (aucune banque).</p>
                </div>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <AppCard title="Pannes & état des périphériques">
                <form class="space-y-4" novalidate @submit.prevent="saveState">
                    <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm">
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

            <div class="space-y-4">
                <AppCard title="Scan de code-barres">
                    <form class="space-y-3" novalidate @submit.prevent="sendScan">
                        <TextField
                            id="scan"
                            v-model="scanForm.scan"
                            label="Code scanné"
                            required
                            :error="scanForm.errors.scan"
                        />
                        <AppButton type="submit" :loading="scanForm.processing">Simuler un scan</AppButton>
                    </form>
                    <ul v-if="state.scans?.length" class="mt-3 divide-y divide-slate-100 text-sm">
                        <li v-for="(s, i) in state.scans" :key="i" class="py-2">
                            <span class="font-mono">{{ s.raw }}</span>
                            — {{ s.valid ? 'valide' : 'invalide' }}
                            <span class="text-slate-500">· {{ dateTime(s.at) }}</span>
                        </li>
                    </ul>
                </AppCard>

                <AppCard title="Afficheur client">
                    <form class="space-y-3" novalidate @submit.prevent="sendDisplay">
                        <TextareaField
                            id="display"
                            v-model="displayForm.display"
                            label="Lignes (une par ligne, max 8)"
                            :rows="3"
                        />
                        <AppButton type="submit" :loading="displayForm.processing">Afficher</AppButton>
                    </form>
                </AppCard>

                <AppCard title="Paiement simulé">
                    <form class="space-y-3" novalidate @submit.prevent="simulatePayment">
                        <TextField
                            id="amount"
                            v-model="paymentForm.amount"
                            :label="`Montant (${currency === 'XOF' || currency === 'XAF' ? 'FCFA' : currency})`"
                            type="number"
                            inputmode="numeric"
                            required
                            :hint="`Aperçu : ${amountLabel}`"
                            :error="paymentForm.errors.amount"
                        />
                        <AppButton type="submit" :loading="paymentForm.processing">Simuler un paiement</AppButton>
                    </form>
                </AppCard>
            </div>
        </div>

        <AppCard v-if="can.drawer" title="Ouverture manuelle du tiroir" class="mt-4">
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

        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <AppCard title="Tickets imprimés (virtuels)">
                <p v-if="!state.tickets?.length" class="text-sm text-slate-500">Aucun ticket pour le moment.</p>
                <ul v-else class="divide-y divide-slate-100 text-sm">
                    <li v-for="(t, i) in state.tickets" :key="i" class="py-2.5">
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
                    <li v-for="(o, i) in openings" :key="i" class="py-2.5">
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
