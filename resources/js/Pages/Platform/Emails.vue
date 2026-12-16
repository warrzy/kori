<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import AppPagination from '@/Components/ui/AppPagination.vue';
import EmptyState from '@/Components/ui/EmptyState.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useFormat } from '@/composables/useFormat';
import type { Paginated } from '@/types';
import { router, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

interface MailSettings {
    enabled: boolean;
    sandbox: boolean;
    provider: string;
    host: string;
    port: number;
    encryption: string;
    from_address: string;
    from_name: string;
    username: string;
    password_set: boolean;
    recipients: { admin: string; commercial: string; support: string };
    test_allowlist: string[];
    admin_events: Record<string, { admin: boolean; commercial: boolean; support: boolean }>;
    updated_at: string | null;
}

interface ProviderOption {
    value: string;
    label: string;
    host: string;
    port: number;
    encryption: string;
}

interface MailLogRow {
    uuid: string;
    type: string;
    type_label: string;
    recipient: string;
    subject: string;
    status: string;
    sandbox: boolean;
    error: string | null;
    attempts: number;
    created_at: string;
    sent_at: string | null;
    failed_at: string | null;
}

interface NotifType {
    type: string;
    label: string;
    status: string;
    configurable: boolean;
}

const props = defineProps<{
    settings: MailSettings;
    sandboxForced?: boolean;
    providers: ProviderOption[];
    allowedHosts: string[];
    adminEventLabels: { type: string; label: string }[];
    logs: Paginated<MailLogRow>;
    stats: { sent_24h: number; failed_24h: number; queued: number };
    failedJobs: number;
    filters: { status: string | null };
    types: NotifType[];
}>();

const { dateTime } = useFormat();

const initialEvents: Record<string, { admin: boolean; commercial: boolean; support: boolean }> = {};
for (const ev of props.adminEventLabels ?? []) {
    initialEvents[ev.type] = props.settings.admin_events?.[ev.type] ?? {
        admin: false,
        commercial: true,
        support: false,
    };
}

const form = useForm({
    enabled: props.settings.enabled,
    sandbox: props.settings.sandbox,
    provider: props.settings.provider,
    host: props.settings.host,
    port: String(props.settings.port),
    encryption: props.settings.encryption,
    from_address: props.settings.from_address,
    from_name: props.settings.from_name,
    username: props.settings.username,
    password: '',
    recipients: {
        admin: props.settings.recipients?.admin ?? '',
        commercial: props.settings.recipients?.commercial ?? '',
        support: props.settings.recipients?.support ?? '',
    },
    test_allowlist: (props.settings.test_allowlist ?? []).join(', '),
    admin_events: initialEvents,
    test_to: '',
});

watch(
    () => form.provider,
    (value) => {
        const provider = props.providers.find((p) => p.value === value);
        if (!provider) return;
        form.host = provider.host;
        form.port = String(provider.port);
        form.encryption = provider.encryption;
    },
);

function save(): void {
    form.transform((data) => {
        const { test_to: unusedTestTo, ...payload } = data;
        void unusedTestTo;
        return {
            ...payload,
            port: Number(data.port),
            password: data.password || null,
        };
    }).put(route('platform.emails.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset('password'),
    });
}

function eventToggles(type: string): { admin: boolean; commercial: boolean; support: boolean } {
    const current = form.admin_events[type];
    if (current) {
        return current;
    }
    const fallback = { admin: false, commercial: true, support: false };
    form.admin_events[type] = fallback;

    return fallback;
}

function sendTest(): void {
    router.post(route('platform.emails.test-send'), { to: form.test_to || undefined }, { preserveScroll: true });
}

function filterStatus(event: Event): void {
    const status = (event.target as HTMLSelectElement).value || undefined;
    router.get(route('platform.emails'), { status }, { preserveState: true, replace: true });
}

function statusTone(status: string): 'success' | 'warning' | 'danger' | 'neutral' | 'info' {
    if (status === 'sent') return 'success';
    if (status === 'queued') return 'info';
    if (status === 'failed') return 'danger';
    if (status === 'skipped') return 'neutral';
    return 'warning';
}
</script>

<template>
    <PlatformLayout title="Messagerie">
        <PageHeader title="Messagerie" subtitle="SMTP transactionnel — le mot de passe n’est jamais réaffiché." />

        <div
            v-if="sandboxForced"
            class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
            role="status"
        >
            Bac à sable forcé hors production : aucun envoi SMTP externe (Mailpit ou journal). Dérogation uniquement via
            <code class="font-mono text-xs">MAIL_ALLOW_REAL_SMTP</code>.
        </div>

        <p class="mb-4 text-sm text-slate-600">
            CLI sécurisée (préprod) :
            <code class="font-mono text-xs">php artisan kori:mail:configure|test|diagnose</code>
            — le mot de passe SMTP se saisit en invite secrète ou via
            <code class="font-mono text-xs">MAIL_PASSWORD</code>, jamais en argument.
        </p>

        <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                <p class="text-xs text-slate-500">Envoyés (24 h)</p>
                <p class="mt-1 text-xl font-bold tabular">{{ stats.sent_24h }}</p>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                <p class="text-xs text-slate-500">Échecs (24 h)</p>
                <p class="mt-1 text-xl font-bold tabular">{{ stats.failed_24h }}</p>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                <p class="text-xs text-slate-500">En file</p>
                <p class="mt-1 text-xl font-bold tabular">{{ stats.queued }}</p>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                <p class="text-xs text-slate-500">Jobs en échec</p>
                <p class="mt-1 text-xl font-bold tabular">{{ failedJobs }}</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <AppCard title="Réglages SMTP">
                <form class="space-y-4" novalidate @submit.prevent="save">
                    <div class="flex flex-wrap gap-4 text-sm">
                        <label class="flex items-center gap-2 text-slate-700">
                            <input
                                v-model="form.enabled"
                                type="checkbox"
                                class="rounded border-slate-300 text-brand-700"
                            />
                            Envoi activé
                        </label>
                        <label class="flex items-center gap-2 text-slate-700">
                            <input
                                v-model="form.sandbox"
                                type="checkbox"
                                class="rounded border-slate-300 text-brand-700"
                            />
                            Bac à sable
                        </label>
                    </div>
                    <SelectField
                        id="provider"
                        v-model="form.provider"
                        label="Fournisseur"
                        required
                        :options="providers.map((p) => ({ value: p.value, label: p.label }))"
                        :error="form.errors.provider"
                    />
                    <TextField
                        id="host"
                        v-model="form.host"
                        label="Serveur"
                        required
                        :error="form.errors.host"
                        :hint="`Hôtes autorisés : ${allowedHosts.join(', ')}`"
                    />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <SelectField
                            id="port"
                            v-model="form.port"
                            label="Port"
                            required
                            :options="[
                                { value: '25', label: '25' },
                                { value: '465', label: '465' },
                                { value: '587', label: '587' },
                                { value: '1025', label: '1025' },
                                { value: '2525', label: '2525' },
                            ]"
                            :error="form.errors.port"
                        />
                        <SelectField
                            id="encryption"
                            v-model="form.encryption"
                            label="Chiffrement"
                            required
                            :options="[
                                { value: 'smtps', label: 'SMTPS' },
                                { value: 'tls', label: 'TLS' },
                                { value: 'none', label: 'Aucun' },
                            ]"
                            :error="form.errors.encryption"
                        />
                    </div>
                    <TextField
                        id="from_address"
                        v-model="form.from_address"
                        label="Adresse d’expédition"
                        type="email"
                        required
                        :error="form.errors.from_address"
                    />
                    <TextField
                        id="from_name"
                        v-model="form.from_name"
                        label="Nom d’expédition"
                        required
                        :error="form.errors.from_name"
                    />
                    <TextField
                        id="username"
                        v-model="form.username"
                        label="Identifiant"
                        :error="form.errors.username"
                    />
                    <TextField
                        id="password"
                        v-model="form.password"
                        label="Mot de passe"
                        type="password"
                        autocomplete="new-password"
                        :hint="
                            settings.password_set
                                ? 'Laisser vide pour conserver le mot de passe actuel.'
                                : 'Aucun mot de passe enregistré.'
                        "
                        :error="form.errors.password"
                    />
                    <div class="flex flex-wrap gap-2">
                        <AppButton type="submit" :loading="form.processing">Enregistrer</AppButton>
                        <AppButton
                            variant="secondary"
                            :disabled="form.processing"
                            @click="router.post(route('platform.emails.test-connection'), {}, { preserveScroll: true })"
                            >Tester la connexion</AppButton
                        >
                    </div>
                </form>
            </AppCard>

            <AppCard title="Destinataires & tests">
                <form class="space-y-4" novalidate @submit.prevent="save">
                    <TextField
                        id="recipient_admin"
                        v-model="form.recipients.admin"
                        label="E-mail admin"
                        type="email"
                        :error="form.errors['recipients.admin']"
                    />
                    <TextField
                        id="recipient_commercial"
                        v-model="form.recipients.commercial"
                        label="E-mail commercial"
                        type="email"
                        hint="Par défaut : leads_notify_email (CMS SEO) si vide."
                        :error="form.errors['recipients.commercial']"
                    />
                    <TextField
                        id="recipient_support"
                        v-model="form.recipients.support"
                        label="E-mail support"
                        type="email"
                        :error="form.errors['recipients.support']"
                    />
                    <TextField
                        id="test_allowlist"
                        v-model="form.test_allowlist"
                        label="Allowlist tests SMTP réels"
                        hint="Adresses autorisées hors bac à sable (séparées par virgule). Ne désactive pas le sandbox global."
                        :error="form.errors.test_allowlist"
                    />
                    <div class="space-y-2">
                        <p class="text-sm font-medium text-slate-800">Alertes par événement</p>
                        <div
                            v-for="ev in adminEventLabels"
                            :key="ev.type"
                            class="rounded-lg border border-slate-100 px-3 py-2"
                        >
                            <p class="text-sm text-slate-800">{{ ev.label }}</p>
                            <p class="mb-1 text-xs text-slate-500">{{ ev.type }}</p>
                            <div class="flex flex-wrap gap-4 text-sm">
                                <label class="flex items-center gap-2"
                                    ><input
                                        v-model="eventToggles(ev.type).admin"
                                        type="checkbox"
                                        class="rounded border-slate-300 text-brand-700"
                                    />Admin</label
                                >
                                <label class="flex items-center gap-2"
                                    ><input
                                        v-model="eventToggles(ev.type).commercial"
                                        type="checkbox"
                                        class="rounded border-slate-300 text-brand-700"
                                    />Commercial</label
                                >
                                <label class="flex items-center gap-2"
                                    ><input
                                        v-model="eventToggles(ev.type).support"
                                        type="checkbox"
                                        class="rounded border-slate-300 text-brand-700"
                                    />Support</label
                                >
                            </div>
                        </div>
                    </div>
                    <AppButton type="submit" :loading="form.processing">Enregistrer destinataires</AppButton>
                    <div class="border-t border-slate-100 pt-4">
                        <TextField
                            id="test_to"
                            v-model="form.test_to"
                            label="Destinataire du test"
                            type="email"
                            hint="Vide = votre compte. Hors sandbox : doit être dans l’allowlist."
                        />
                        <AppButton class="mt-2" variant="secondary" @click="sendTest">Envoyer un test</AppButton>
                    </div>
                </form>
            </AppCard>
        </div>

        <AppCard title="Types de notification" class="mt-6">
            <ul class="divide-y divide-slate-100">
                <li v-for="t in types" :key="t.type" class="flex items-center justify-between gap-3 py-3">
                    <div>
                        <p class="text-sm font-medium text-slate-900">{{ t.label }}</p>
                        <p class="text-xs text-slate-500">{{ t.type }}</p>
                    </div>
                    <StatusBadge tone="neutral" :label="t.status" />
                </li>
            </ul>
        </AppCard>

        <AppCard title="Journal d’envoi" class="mt-6">
            <template #actions>
                <label for="mail-status" class="sr-only">Filtrer par statut</label>
                <select
                    id="mail-status"
                    :value="filters.status ?? ''"
                    class="rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"
                    @change="filterStatus"
                >
                    <option value="">Tous les statuts</option>
                    <option value="queued">En file</option>
                    <option value="sent">Envoyés</option>
                    <option value="failed">Échecs</option>
                    <option value="skipped">Ignorés</option>
                </select>
            </template>
            <EmptyState v-if="!logs.data.length" icon="audit" title="Aucun e-mail journalisé" />
            <ul v-else class="divide-y divide-slate-100">
                <li
                    v-for="log in logs.data"
                    :key="log.uuid"
                    class="flex flex-col gap-2 py-3 sm:flex-row sm:justify-between"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-900">{{ log.subject }}</p>
                        <p class="truncate text-sm text-slate-500">
                            {{ log.type_label }} · {{ log.recipient }} · {{ dateTime(log.created_at) }}
                        </p>
                        <p v-if="log.error" class="mt-1 text-xs text-red-700">{{ log.error }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <StatusBadge :tone="statusTone(log.status)" :label="log.status" />
                        <StatusBadge v-if="log.sandbox" tone="warning" label="Bac à sable" />
                    </div>
                </li>
            </ul>
            <AppPagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />
        </AppCard>
    </PlatformLayout>
</template>
