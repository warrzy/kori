<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { Money } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface DocumentRow {
    uuid: string;
    original_name: string;
    content_hash: string;
}

interface HistoryRow {
    uuid: string;
    label: string;
    comment: string | null;
    user_name: string | null;
    at: string | null;
}

interface ExpenseDetail {
    uuid: string;
    reference: string;
    status: string;
    status_label: string;
    label: string;
    description: string | null;
    amount: Money;
    rejection_reason: string | null;
    documents: DocumentRow[];
    history: HistoryRow[];
    movement_uuid: string | null;
}

const props = defineProps<{
    expense: ExpenseDetail;
    workflow: { tier_one_threshold: number; tier_two_threshold: number; prevent_self_approval: boolean };
    registers: { uuid: string; code: string; name: string }[];
    abilities: {
        update: boolean;
        submit: boolean;
        approve: boolean;
        reject: boolean;
        execute: boolean;
    };
}>();

const rejectReason = ref('');
const approveComment = ref('');

const executeForm = useForm({
    register_uuid: props.registers[0]?.uuid ?? '',
});

function submitForApproval(): void {
    useForm({}).post(route('expenses.requests.submit', props.expense.uuid));
}

function approve(): void {
    useForm({ comment: approveComment.value }).post(route('expenses.requests.approve', props.expense.uuid));
}

function reject(): void {
    useForm({ reason: rejectReason.value }).post(route('expenses.requests.reject', props.expense.uuid));
}

function execute(): void {
    executeForm.post(route('expenses.requests.execute', props.expense.uuid));
}
</script>

<template>
    <AppLayout :title="`Dépense ${expense.reference}`">
        <PageHeader :title="expense.reference" :subtitle="expense.label">
            <template #actions>
                <Link class="text-kori-primary text-sm hover:underline" :href="route('expenses.requests.index')">
                    Retour à la liste
                </Link>
            </template>
        </PageHeader>

        <div class="mx-auto grid max-w-4xl gap-6">
            <AppCard title="Résumé">
                <dl class="grid gap-2 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-kori-muted">Statut</dt>
                        <dd class="font-medium">{{ expense.status_label }}</dd>
                    </div>
                    <div>
                        <dt class="text-kori-muted">Montant</dt>
                        <dd class="font-medium">{{ expense.amount.formatted }}</dd>
                    </div>
                    <div v-if="expense.description" class="sm:col-span-2">
                        <dt class="text-kori-muted">Description</dt>
                        <dd>{{ expense.description }}</dd>
                    </div>
                    <div v-if="expense.rejection_reason" class="sm:col-span-2">
                        <dt class="text-kori-muted">Motif du refus</dt>
                        <dd class="text-red-700">{{ expense.rejection_reason }}</dd>
                    </div>
                    <div v-if="expense.movement_uuid" class="sm:col-span-2">
                        <dt class="text-kori-muted">Mouvement de caisse</dt>
                        <dd>
                            <Link
                                class="text-kori-primary hover:underline"
                                :href="route('cash.movements.show', expense.movement_uuid)"
                            >
                                Voir le mouvement
                            </Link>
                        </dd>
                    </div>
                </dl>
            </AppCard>

            <AppCard title="Justificatifs">
                <ul v-if="expense.documents.length" class="divide-kori-border divide-y text-sm">
                    <li
                        v-for="doc in expense.documents"
                        :key="doc.uuid"
                        class="flex flex-wrap items-center justify-between gap-2 py-2"
                    >
                        <span>{{ doc.original_name }}</span>
                        <span class="text-kori-muted font-mono text-xs"
                            >SHA-256 {{ doc.content_hash.slice(0, 12) }}…</span
                        >
                        <a
                            class="text-kori-primary hover:underline"
                            :href="route('expenses.requests.document', [expense.uuid, doc.uuid])"
                        >
                            Télécharger
                        </a>
                    </li>
                </ul>
                <p v-else class="text-kori-muted text-sm">Aucun justificatif joint.</p>
            </AppCard>

            <AppCard title="Historique">
                <ol class="space-y-3 text-sm">
                    <li v-for="item in expense.history" :key="item.uuid" class="border-kori-primary/30 border-l-2 pl-3">
                        <p class="font-medium">{{ item.label }}</p>
                        <p v-if="item.user_name" class="text-kori-muted">{{ item.user_name }}</p>
                        <p v-if="item.comment">{{ item.comment }}</p>
                        <p v-if="item.at" class="text-kori-muted text-xs">{{ item.at }}</p>
                    </li>
                </ol>
            </AppCard>

            <AppCard v-if="abilities.submit" title="Soumettre">
                <p class="text-kori-muted mb-3 text-sm">
                    Seuils : niveau 1 à partir de {{ workflow.tier_one_threshold }} FCFA, double validation à partir de
                    {{ workflow.tier_two_threshold }} FCFA.
                </p>
                <AppButton type="button" @click="submitForApproval">Soumettre pour validation</AppButton>
            </AppCard>

            <AppCard v-if="abilities.approve" title="Validation">
                <TextareaField
                    id="approve_comment"
                    v-model="approveComment"
                    label="Commentaire (facultatif)"
                    class="mb-3"
                />
                <AppButton type="button" @click="approve">Approuver</AppButton>
            </AppCard>

            <AppCard v-if="abilities.reject" title="Refus">
                <TextareaField id="reject_reason" v-model="rejectReason" label="Motif du refus" required class="mb-3" />
                <AppButton type="button" variant="danger" @click="reject">Refuser</AppButton>
            </AppCard>

            <AppCard v-if="abilities.execute" title="Décaissement">
                <SelectField
                    v-if="registers.length"
                    id="register_uuid"
                    v-model="executeForm.register_uuid"
                    label="Caisse (session ouverte requise)"
                    :options="registers.map((r) => ({ value: r.uuid, label: `${r.code} — ${r.name}` }))"
                    class="mb-3"
                />
                <p v-else class="mb-3 text-sm text-amber-700">Aucune caisse avec session ouverte.</p>
                <AppButton type="button" :disabled="!registers.length || executeForm.processing" @click="execute">
                    Exécuter le décaissement
                </AppButton>
            </AppCard>
        </div>
    </AppLayout>
</template>
