<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import FormErrors from '@/Components/ui/FormErrors.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { Option } from '@/types';
import type { MovementCategory, Party } from '@/types/movements';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    registers: {
        uuid: string;
        code: string;
        name: string;
        currency: string;
        has_open_session: boolean;
        open_session_uuid: string | null;
    }[];
    categories: MovementCategory[];
    parties: Party[];
    types: Option[];
    methods: Option[];
    defaults: { register: string | null; type: string };
}>();

const form = useForm({
    register_uuid: props.defaults.register ?? props.registers[0]?.uuid ?? '',
    type: props.defaults.type || 'inflow',
    payment_method: 'cash',
    amount: null as number | null,
    label: '',
    note: '',
    category_uuid: null as string | null,
    party_uuid: null as string | null,
    attachment: null as File | null,
});

const selectedRegister = computed(() => props.registers.find((r) => r.uuid === form.register_uuid));
const categoryOptions = computed(() => [
    { value: '', label: 'Aucune' },
    ...props.categories
        .filter((c) => c.direction === 'both' || c.direction === form.type)
        .map((c) => ({ value: c.uuid, label: `${c.code} — ${c.name}` })),
]);
const partyOptions = computed(() => [
    { value: '', label: 'Aucun' },
    ...props.parties.map((p) => ({ value: p.uuid, label: `${p.name} (${p.type_label})` })),
]);

function onFile(event: Event): void {
    const input = event.target as HTMLInputElement;
    form.attachment = input.files?.[0] ?? null;
}

function submit(): void {
    form.post(route('cash.movements.store'), { forceFormData: true });
}
</script>

<template>
    <AppLayout title="Nouveau mouvement">
        <PageHeader title="Nouveau mouvement" subtitle="Encaissement ou décaissement sur une caisse." />

        <FormErrors class="mb-4 block" :errors="form.errors" :keys="['session', 'amount', 'register']" />

        <form class="mx-auto grid max-w-3xl gap-6" novalidate @submit.prevent="submit">
            <AppCard title="Mouvement">
                <div class="grid gap-4 sm:grid-cols-2">
                    <SelectField
                        id="register_uuid"
                        v-model="form.register_uuid"
                        label="Caisse"
                        required
                        :options="registers.map((r) => ({ value: r.uuid, label: `${r.code} — ${r.name}` }))"
                        :error="form.errors.register_uuid"
                    />
                    <SelectField
                        id="type"
                        v-model="form.type"
                        label="Type"
                        required
                        :options="types"
                        :error="form.errors.type"
                    />
                    <SelectField
                        id="payment_method"
                        v-model="form.payment_method"
                        label="Moyen de paiement"
                        required
                        :options="methods"
                        hint="Seules les espèces impactent le solde de session."
                        :error="form.errors.payment_method"
                    />
                    <TextField
                        id="amount"
                        v-model.number="form.amount"
                        label="Montant (unités mineures)"
                        type="number"
                        inputmode="numeric"
                        required
                        :error="form.errors.amount"
                        :hint="selectedRegister ? `Devise : ${selectedRegister.currency}` : undefined"
                    />
                    <div class="sm:col-span-2">
                        <TextField
                            id="label"
                            v-model="form.label"
                            label="Libellé"
                            required
                            :error="form.errors.label"
                        />
                    </div>
                    <SelectField
                        id="category_uuid"
                        v-model="form.category_uuid"
                        label="Catégorie"
                        :options="categoryOptions"
                        :error="form.errors.category_uuid"
                    />
                    <SelectField
                        id="party_uuid"
                        v-model="form.party_uuid"
                        label="Tiers"
                        :options="partyOptions"
                        :error="form.errors.party_uuid"
                    />
                    <div class="sm:col-span-2">
                        <TextareaField id="note" v-model="form.note" label="Motif / note" :error="form.errors.note" />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="attachment" class="mb-1.5 block text-sm font-medium text-slate-700"
                            >Justificatif (PDF ou image, 5 Mo max)</label
                        >
                        <input
                            id="attachment"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,.webp"
                            class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-brand-800"
                            @change="onFile"
                        />
                        <p v-if="form.errors.attachment" class="mt-1.5 text-sm text-red-600" role="alert">
                            {{ form.errors.attachment }}
                        </p>
                    </div>
                </div>
                <p
                    v-if="form.payment_method === 'cash' && selectedRegister && !selectedRegister.has_open_session"
                    class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900 ring-1 ring-amber-200"
                >
                    Cette caisse n’a pas de session ouverte : un mouvement espèces sera refusé.
                </p>
            </AppCard>

            <div class="flex justify-end gap-2">
                <AppButton variant="secondary" :href="route('cash.movements.index')">Annuler</AppButton>
                <AppButton type="submit" :disabled="form.processing" data-testid="submit-movement"
                    >Enregistrer</AppButton
                >
            </div>
        </form>
    </AppLayout>
</template>
