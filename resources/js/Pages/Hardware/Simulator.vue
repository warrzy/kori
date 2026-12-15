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

interface SimulatorPayment {
    key?: string;
    amount?: number;
    currency?: string;
    status?: string;
    at?: string;
}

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
    payments: Record<string, SimulatorPayment> | SimulatorPayment[];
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

interface HistoryRow {
    at: string | null;
    device: string;
    action: string;
    result: string;
    error: string | null;
    sort: number;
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
const currencyLabel = computed(() => (currency.value === 'XOF' || currency.value === 'XAF' ? 'FCFA' : currency.value));
const latestTicket = computed(() => props.state.tickets?.[0] ?? null);

const scenarioLabels: Record<string, string> = {
    approve: 'Approuver',
    decline: 'Refuser',
    pending: 'En attente',
    expire: 'Expirer',
};

const paymentStatusLabels: Record<string, string> = {
    pending: 'En attente',
    confirmed: 'Confirmé',
    declined: 'Refusé',
    cancelled: 'Annulé',
    expired: 'Expiré',
    refunded: 'Remboursé',
};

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

const paymentScenarioLabel = computed(
    () => scenarioLabels[props.state.payment_scenario] ?? props.state.payment_scenario,
);

const history = computed((): HistoryRow[] => {
    const rows: HistoryRow[] = [];

    for (const t of props.state.tickets ?? []) {
        const at = t.printed_at ?? null;
        rows.push({
            at,
            device: 'Imprimante',
            action: t.duplicate ? `Impression (duplicata) — ${t.title}` : `Impression — ${t.title}`,
            result: 'OK',
            error: null,
            sort: at ? Date.parse(at) : 0,
        });
    }

    for (const s of props.state.scans ?? []) {
        const at = s.at ?? null;
        rows.push({
            at,
            device: 'Scanner',
            action: `Scan — ${s.raw}`,
            result: s.valid ? 'Valide' : 'Invalide',
            error: s.valid ? null : 'Code non reconnu',
            sort: at ? Date.parse(at) : 0,
        });
    }

    const payments = props.state.payments;
    const entries: [string, SimulatorPayment][] = Array.isArray(payments)
        ? payments.map((p, i) => [String(i + 1), p])
        : Object.entries(payments ?? {});

    entries.forEach(([ref, p], index) => {
        if (!p || typeof p !== 'object') return;
        const at = p.at ?? null;
        const amount =
            typeof p.amount === 'number' ? formatMoney(p.amount, (p.currency as CurrencyCode) ?? currency.value) : null;
        rows.push({
            at,
            device: 'Terminal de paiement',
            action: amount ? `Paiement ${ref} — ${amount}` : `Paiement ${ref}`,
            result: paymentStatusLabels[p.status ?? ''] ?? p.status ?? '—',
            error: p.status === 'declined' || p.status === 'expired' ? 'Paiement non abouti' : null,
            // Sans horodatage serveur : conserver l’ordre d’insertion (plus récent en fin).
            sort: at ? Date.parse(at) : index + 1,
        });
    });

    for (const o of props.openings ?? []) {
        const at = o.created_at ?? null;
        const failed = !['ok', 'success', 'opened', 'ouvert'].includes((o.result ?? '').toLowerCase());
        rows.push({
            at,
            device: 'Tiroir-caisse',
            action: o.reason + (o.simulated ? ' (simulé)' : ''),
            result: o.result,
            error: failed ? (o.justification ?? o.result) : null,
            sort: at ? Date.parse(at) : 0,
        });
    }

    return rows.sort((a, b) => b.sort - a.sort);
});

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
            class="mb-3 flex items-start gap-2.5 rounded-xl bg-amber-50 px-3 py-2.5 text-sm text-amber-950 ring-1 ring-amber-200"
        >
            <AlertTriangle class="mt-0.5 size-4 shrink-0" />
            <p>
                Ce simulateur ne revendique aucune compatibilité avec des imprimantes, tiroirs ou TPE du marché. Les
                montants sont en {{ currencyLabel }}.
            </p>
        </div>

        <!-- Visuel POS + états -->
        <div class="mb-3 grid gap-3 lg:grid-cols-12">
            <div class="rounded-xl bg-slate-900 p-3 text-slate-100 shadow-lg lg:col-span-5">
                <div class="mb-2 flex items-center justify-between text-[10px] tracking-wider text-slate-400 uppercase">
                    <span>Poste de caisse virtuel</span>
                    <StatusBadge
                        :tone="state.network ? 'success' : 'danger'"
                        :label="state.network ? 'Réseau OK' : 'Réseau coupé'"
                    />
                </div>

                <!-- Afficheur client -->
                <div
                    class="mb-2.5 rounded-md bg-black px-2.5 py-2 font-mono text-sm text-emerald-400 ring-1 ring-slate-700"
                >
                    <div class="mb-1 flex items-center gap-1.5 text-[10px] text-slate-500">
                        <Monitor class="size-3" /> Afficheur client
                    </div>
                    <p v-for="(line, i) in state.display?.length ? state.display : ['—']" :key="i" class="truncate">
                        {{ line || ' ' }}
                    </p>
                </div>

                <!-- Ticket thermique -->
                <div class="mb-2.5 overflow-hidden rounded-sm bg-[#f7f4ee] text-slate-900 shadow-inner">
                    <div
                        class="flex items-center gap-1.5 border-b border-dashed border-slate-300 px-2.5 py-1.5 font-sans text-[10px] font-semibold tracking-wide text-slate-500 uppercase"
                    >
                        <Printer class="size-3" /> Ticket thermique
                    </div>
                    <div class="px-3 py-2 font-mono text-[11px] leading-snug tracking-tight">
                        <template v-if="latestTicket">
                            <p class="text-center font-bold">{{ latestTicket.title }}</p>
                            <p class="text-center text-[10px] text-slate-500">{{ latestTicket.width }} mm</p>
                            <pre class="mt-1.5 whitespace-pre-wrap">{{ latestTicket.lines?.join('\n') || '…' }}</pre>
                            <p v-if="latestTicket.duplicate" class="mt-1 text-center text-[10px] font-bold">
                                *** DUPLICATA ***
                            </p>
                        </template>
                        <p v-else class="py-3 text-center text-slate-400">Aucun ticket imprimé</p>
                    </div>
                    <!-- Ligne de découpe -->
                    <div class="relative px-2 pb-2" aria-hidden="true">
                        <div class="border-t-2 border-dotted border-slate-400" style="border-top-style: dotted" />
                        <p class="mt-1 text-center font-mono text-[9px] tracking-widest text-slate-400">
                            · · · · découpe · · · ·
                        </p>
                    </div>
                </div>

                <!-- Tiroir -->
                <div
                    class="flex items-center justify-between rounded-md px-2.5 py-2 text-sm ring-1"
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

            <div class="grid gap-2 sm:grid-cols-2 lg:col-span-7">
                <div class="rounded-xl bg-white px-3 py-2.5 ring-1 ring-slate-200/80">
                    <div class="flex items-center justify-between gap-2">
                        <p class="flex items-center gap-1.5 text-sm font-semibold text-slate-900">
                            <Printer class="size-4 text-brand-700" /> Impression
                        </p>
                        <StatusBadge
                            :tone="deviceTone(state.printer_online && state.paper)"
                            :label="!state.printer_online ? 'Hors ligne' : state.paper ? 'OK' : 'Sans papier'"
                        />
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Panne papier ou coupure imprimante.</p>
                </div>
                <div class="rounded-xl bg-white px-3 py-2.5 ring-1 ring-slate-200/80">
                    <div class="flex items-center justify-between gap-2">
                        <p class="flex items-center gap-1.5 text-sm font-semibold text-slate-900">
                            <ScanBarcode class="size-4 text-brand-700" /> Code-barres
                        </p>
                        <StatusBadge tone="info" :label="`${state.scans?.length ?? 0} scan(s)`" />
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Codes EAN / variables.</p>
                </div>
                <div class="rounded-xl bg-white px-3 py-2.5 ring-1 ring-slate-200/80">
                    <div class="flex items-center justify-between gap-2">
                        <p class="flex items-center gap-1.5 text-sm font-semibold text-slate-900">
                            <Scale class="size-4 text-brand-700" /> Pesée
                        </p>
                        <StatusBadge
                            :tone="state.scale_grams != null ? 'success' : 'neutral'"
                            :label="state.scale_grams != null ? `${state.scale_grams} g` : 'Inactive'"
                        />
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Poids simulé en grammes.</p>
                </div>
                <div class="rounded-xl bg-white px-3 py-2.5 ring-1 ring-slate-200/80">
                    <div class="flex items-center justify-between gap-2">
                        <p class="flex items-center gap-1.5 text-sm font-semibold text-slate-900">
                            <component :is="state.network ? Wifi : WifiOff" class="size-4 text-brand-700" />
                            Paiement
                        </p>
                        <StatusBadge tone="info" :label="paymentScenarioLabel" />
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Scénario TPE fictif (aucune banque).</p>
                </div>
            </div>
        </div>

        <!-- Aides de scénario groupées -->
        <AppCard
            title="Aides de scénario"
            description="Groupes Impression · Paiement · Réseau · Tiroir · Pesée · Code-barres"
        >
            <form class="space-y-4" novalidate @submit.prevent="saveState">
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <section class="rounded-lg bg-slate-50/80 p-3 ring-1 ring-slate-200/70">
                        <h3 class="mb-2 text-xs font-semibold tracking-wide text-brand-800 uppercase">Impression</h3>
                        <div class="space-y-2 text-sm">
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
                        </div>
                    </section>

                    <section class="rounded-lg bg-slate-50/80 p-3 ring-1 ring-slate-200/70">
                        <h3 class="mb-2 text-xs font-semibold tracking-wide text-brand-800 uppercase">Paiement</h3>
                        <SelectField
                            id="payment_scenario"
                            v-model="simForm.payment_scenario"
                            label="Scénario"
                            :options="[
                                { value: 'approve', label: 'Approuver' },
                                { value: 'decline', label: 'Refuser' },
                                { value: 'pending', label: 'En attente' },
                                { value: 'expire', label: 'Expirer' },
                            ]"
                        />
                    </section>

                    <section class="rounded-lg bg-slate-50/80 p-3 ring-1 ring-slate-200/70">
                        <h3 class="mb-2 text-xs font-semibold tracking-wide text-brand-800 uppercase">Réseau</h3>
                        <label class="flex items-center gap-2 text-sm">
                            <input
                                v-model="simForm.network"
                                type="checkbox"
                                class="rounded border-slate-300 text-brand-700"
                            />
                            Réseau OK
                        </label>
                    </section>

                    <section class="rounded-lg bg-slate-50/80 p-3 ring-1 ring-slate-200/70">
                        <h3 class="mb-2 text-xs font-semibold tracking-wide text-brand-800 uppercase">Tiroir</h3>
                        <label class="flex items-center gap-2 text-sm">
                            <input
                                v-model="simForm.drawer_open"
                                type="checkbox"
                                class="rounded border-slate-300 text-brand-700"
                            />
                            Tiroir ouvert
                        </label>
                    </section>

                    <section class="rounded-lg bg-slate-50/80 p-3 ring-1 ring-slate-200/70 sm:col-span-2 xl:col-span-1">
                        <h3 class="mb-2 text-xs font-semibold tracking-wide text-brand-800 uppercase">Pesée</h3>
                        <TextField
                            id="scale_grams"
                            v-model="simForm.scale_grams"
                            label="Balance (grammes)"
                            type="number"
                            inputmode="numeric"
                            hint="Laisser vide pour aucune mesure."
                        />
                    </section>
                </div>
                <AppButton type="submit" :loading="simForm.processing">Appliquer l’état</AppButton>
            </form>

            <div class="mt-4 grid gap-3 border-t border-slate-100 pt-4 lg:grid-cols-3">
                <section class="space-y-2">
                    <h3 class="text-xs font-semibold tracking-wide text-brand-800 uppercase">Code-barres</h3>
                    <form class="space-y-2" novalidate @submit.prevent="sendScan">
                        <TextField
                            id="scan"
                            v-model="scanForm.scan"
                            label="Code scanné"
                            required
                            :error="scanForm.errors.scan"
                        />
                        <AppButton type="submit" size="sm" :loading="scanForm.processing">Simuler un scan</AppButton>
                    </form>
                </section>

                <section class="space-y-2">
                    <h3 class="text-xs font-semibold tracking-wide text-brand-800 uppercase">Impression · afficheur</h3>
                    <form class="space-y-2" novalidate @submit.prevent="sendDisplay">
                        <TextareaField
                            id="display"
                            v-model="displayForm.display"
                            label="Lignes (une par ligne, max 8)"
                            :rows="2"
                        />
                        <AppButton type="submit" size="sm" :loading="displayForm.processing">Afficher</AppButton>
                    </form>
                </section>

                <section class="space-y-2">
                    <h3 class="text-xs font-semibold tracking-wide text-brand-800 uppercase">Paiement · montant</h3>
                    <form class="space-y-2" novalidate @submit.prevent="simulatePayment">
                        <TextField
                            id="amount"
                            v-model="paymentForm.amount"
                            :label="`Montant (${currencyLabel})`"
                            type="number"
                            inputmode="numeric"
                            required
                            :hint="`Aperçu : ${amountLabel}`"
                            :error="paymentForm.errors.amount"
                        />
                        <AppButton type="submit" size="sm" :loading="paymentForm.processing"
                            >Simuler un paiement</AppButton
                        >
                    </form>
                </section>
            </div>
        </AppCard>

        <AppCard v-if="can.drawer" title="Tiroir — ouverture manuelle" class="mt-3">
            <form class="grid max-w-xl gap-3 sm:grid-cols-2" novalidate @submit.prevent="openDrawer">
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

        <AppCard
            title="Historique chronologique"
            class="mt-3"
            description="Tickets, scans, paiements et ouvertures de tiroir"
        >
            <p v-if="!history.length" class="text-sm text-slate-500">Aucun événement pour le moment.</p>
            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs tracking-wide text-slate-500 uppercase">
                            <th class="py-2 pr-3 font-semibold">Date/heure</th>
                            <th class="py-2 pr-3 font-semibold">Périphérique</th>
                            <th class="py-2 pr-3 font-semibold">Action</th>
                            <th class="py-2 pr-3 font-semibold">Résultat</th>
                            <th class="py-2 font-semibold">Erreur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="(row, i) in history" :key="i" class="align-top">
                            <td class="py-2 pr-3 whitespace-nowrap text-slate-600">
                                {{ row.at ? dateTime(row.at) : '—' }}
                            </td>
                            <td class="py-2 pr-3 font-medium text-slate-900">{{ row.device }}</td>
                            <td class="py-2 pr-3 text-slate-700">{{ row.action }}</td>
                            <td class="py-2 pr-3 text-slate-700">{{ row.result }}</td>
                            <td class="py-2 text-rose-600">{{ row.error || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AppCard>
    </AppLayout>
</template>
