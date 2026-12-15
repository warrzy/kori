<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppModal from '@/Components/ui/AppModal.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useFormat } from '@/composables/useFormat';
import {
    Calculator,
    ChevronDown,
    ChevronUp,
    Contact,
    Hotel,
    Package,
    Plug,
    Settings2,
    Truck,
    Users,
    UtensilsCrossed,
    Wallet,
    type LucideIcon,
} from '@lucide/vue';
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

const props = defineProps<{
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

type CatalogStatus = 'connected' | 'disconnected' | 'config' | 'error' | 'coming_soon';

interface CatalogApp {
    id: string;
    name: string;
    tagline: string;
    category: string;
    icon: LucideIcon;
    match?: RegExp;
    defaultStatus: CatalogStatus;
    /** Si true, le statut reste toujours « Prochainement » (pas d’intégration produit affirmée). */
    forceComingSoon?: boolean;
}

const catalog: CatalogApp[] = [
    {
        id: 'naba-trans',
        name: 'NABA TRANS',
        tagline: 'Transport et billetterie',
        category: 'Métier',
        icon: Truck,
        match: /naba.?trans|ecom.?trans/i,
        defaultStatus: 'coming_soon',
    },
    {
        id: 'naba-resto',
        name: 'NABA RESTO',
        tagline: 'Restauration et commande',
        category: 'Métier',
        icon: UtensilsCrossed,
        match: /naba.?resto|resto/i,
        defaultStatus: 'coming_soon',
    },
    {
        id: 'wagesse',
        name: 'WAGESSE (paie)',
        tagline: 'Paie et masse salariale — à venir',
        category: 'RH',
        icon: Wallet,
        defaultStatus: 'coming_soon',
        forceComingSoon: true,
    },
    {
        id: 'stock',
        name: 'Stocks & inventaire',
        tagline: 'Articles, entrepôts, inventaires',
        category: 'Ops',
        icon: Package,
        defaultStatus: 'coming_soon',
    },
    {
        id: 'hotel',
        name: 'Hôtellerie',
        tagline: 'Réception, chambres, facturation',
        category: 'Métier',
        icon: Hotel,
        defaultStatus: 'coming_soon',
    },
    {
        id: 'rh',
        name: 'Ressources humaines',
        tagline: 'Présences et collaborateurs',
        category: 'RH',
        icon: Users,
        defaultStatus: 'coming_soon',
    },
    {
        id: 'compta',
        name: 'Comptabilité',
        tagline: 'Écritures et exports comptables',
        category: 'Finance',
        icon: Calculator,
        defaultStatus: 'coming_soon',
    },
    {
        id: 'crm',
        name: 'CRM',
        tagline: 'Clients et opportunités',
        category: 'Ventes',
        icon: Contact,
        defaultStatus: 'coming_soon',
    },
];

const page = usePage();
const { dateTime } = useFormat();
const showCreate = ref(false);
const showAdvanced = ref(false);
const form = useForm<{ name: string; callback_url: string; events: string[] }>({
    name: '',
    callback_url: '',
    events: ['cash.session.opened'],
});

const flashSecret = computed(
    () => (page.props.flash as { integration_secret?: string } | undefined)?.integration_secret,
);

function resolveStatus(app: CatalogApp): CatalogStatus {
    if (app.forceComingSoon) {
        return 'coming_soon';
    }
    const linked = props.integrations.find((row) => app.match?.test(row.name));
    if (!linked) {
        return app.defaultStatus;
    }
    if (!linked.is_active) {
        return 'disconnected';
    }
    const lastError = props.deliveries.find((d) => d.integration === linked.name && d.status === 'failed');
    if (lastError) {
        return 'error';
    }
    if (!linked.callback_url) {
        return 'config';
    }
    return 'connected';
}

function statusMeta(status: CatalogStatus): {
    tone: 'success' | 'warning' | 'danger' | 'neutral' | 'info';
    label: string;
} {
    return {
        connected: { tone: 'success' as const, label: 'Connecté' },
        disconnected: { tone: 'neutral' as const, label: 'Déconnecté' },
        config: { tone: 'warning' as const, label: 'À configurer' },
        error: { tone: 'danger' as const, label: 'Erreur' },
        coming_soon: { tone: 'info' as const, label: 'Prochainement' },
    }[status];
}

function create(): void {
    form.post(route('integrations.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showCreate.value = false;
            showAdvanced.value = true;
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
            subtitle="Connectez KORI CAISSE à vos applications métier. Aucun détail technique n’est requis pour démarrer."
        >
            <template #actions>
                <AppButton variant="secondary" @click="showAdvanced = !showAdvanced">
                    <Settings2 class="size-4" />
                    {{ showAdvanced ? 'Masquer l’avancé' : 'Section avancée' }}
                </AppButton>
                <AppButton data-testid="create-integration" @click="showCreate = true">
                    <Plug class="size-4" />
                    Nouvelle connexion
                </AppButton>
            </template>
        </PageHeader>

        <div
            v-if="flashSecret"
            class="mb-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-950 ring-1 ring-amber-200"
            data-testid="integration-secret"
        >
            <p class="font-semibold">Secret à copier maintenant</p>
            <code class="mt-2 block rounded bg-white px-2 py-1 break-all">{{ flashSecret }}</code>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <article
                v-for="app in catalog"
                :key="app.id"
                class="flex flex-col rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200/80 transition hover:ring-brand-200"
                :data-testid="`app-${app.id}`"
            >
                <div class="flex items-start justify-between gap-2">
                    <div
                        class="grid size-10 place-items-center rounded-xl bg-brand-50 text-brand-800 ring-1 ring-brand-100"
                    >
                        <component :is="app.icon" class="size-5" aria-hidden="true" />
                    </div>
                    <StatusBadge
                        :tone="statusMeta(resolveStatus(app)).tone"
                        :label="statusMeta(resolveStatus(app)).label"
                    />
                </div>
                <h3 class="mt-3 text-sm font-semibold text-slate-900">{{ app.name }}</h3>
                <p class="mt-0.5 text-xs text-slate-500">{{ app.tagline }}</p>
                <p class="mt-2 text-[10px] font-semibold tracking-wider text-slate-400 uppercase">
                    {{ app.category }}
                </p>
                <div class="mt-auto pt-4">
                    <AppButton v-if="resolveStatus(app) === 'coming_soon'" size="sm" variant="ghost" disabled block
                        >Bientôt disponible</AppButton
                    >
                    <AppButton v-else size="sm" variant="soft" block @click="showCreate = true">Configurer</AppButton>
                </div>
            </article>
        </div>

        <div class="mt-6">
            <button
                type="button"
                class="flex w-full items-center justify-between rounded-xl bg-slate-100/80 px-4 py-3 text-left text-sm font-semibold text-slate-800 ring-1 ring-slate-200/60 hover:bg-slate-100"
                @click="showAdvanced = !showAdvanced"
            >
                <span>Section avancée — webhooks techniques</span>
                <ChevronUp v-if="showAdvanced" class="size-4" />
                <ChevronDown v-else class="size-4" />
            </button>

            <div v-if="showAdvanced" class="animate-fade-in mt-3 space-y-4">
                <AppCard title="Endpoints webhook" description="Signatures HMAC, URLs de rappel et journal.">
                    <ul v-if="integrations.length" class="divide-y divide-slate-100">
                        <li
                            v-for="row in integrations"
                            :key="row.uuid"
                            class="flex flex-col gap-2 py-3.5 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900">{{ row.name }}</p>
                                <p class="truncate text-sm text-slate-500">{{ row.callback_url }}</p>
                                <p class="text-xs text-slate-400">{{ row.events.join(', ') }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <StatusBadge
                                    :tone="row.is_active ? 'success' : 'neutral'"
                                    :label="row.is_active ? 'Actif' : 'Inactif'"
                                />
                                <AppButton size="sm" variant="secondary" @click="toggle(row)">{{
                                    row.is_active ? 'Désactiver' : 'Activer'
                                }}</AppButton>
                                <AppButton size="sm" variant="secondary" @click="rotate(row)"
                                    >Régénérer le secret</AppButton
                                >
                                <AppButton size="sm" variant="ghost" @click="testDelivery(row)">Tester</AppButton>
                            </div>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-slate-500">Aucun webhook configuré.</p>
                </AppCard>

                <AppCard title="Dernières livraisons">
                    <ul v-if="deliveries.length" class="divide-y divide-slate-100 text-sm">
                        <li v-for="d in deliveries" :key="d.uuid" class="py-2.5">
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
            </div>
        </div>

        <AppModal :show="showCreate" title="Nouvelle connexion" @close="showCreate = false">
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
                            class="rounded border-slate-300 text-brand-700"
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
