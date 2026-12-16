<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import FormErrors from '@/Components/ui/FormErrors.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{
    registers: {
        uuid: string;
        code: string;
        name: string;
        currency: string;
        has_open_session: boolean;
    }[];
}>();

const form = useForm({
    from_register_uuid: props.registers[0]?.uuid ?? '',
    to_register_uuid: props.registers[1]?.uuid ?? '',
    amount: null as number | null,
    note: '',
});

function submit(): void {
    form.post(route('cash.transfers.store'));
}
</script>

<template>
    <AppLayout title="Transfert entre caisses">
        <PageHeader title="Transfert d’espèces" subtitle="Les deux caisses doivent avoir une session ouverte." />
        <FormErrors class="mb-4 block" :errors="form.errors" :keys="['from_register', 'to_register', 'amount']" />

        <form class="mx-auto max-w-xl space-y-4" @submit.prevent="submit">
            <AppCard title="Transfert">
                <div class="space-y-4">
                    <SelectField
                        id="from_register_uuid"
                        v-model="form.from_register_uuid"
                        label="Caisse source"
                        required
                        :options="registers.map((r) => ({ value: r.uuid, label: `${r.code} — ${r.name}` }))"
                        :error="form.errors.from_register_uuid"
                    />
                    <SelectField
                        id="to_register_uuid"
                        v-model="form.to_register_uuid"
                        label="Caisse destination"
                        required
                        :options="registers.map((r) => ({ value: r.uuid, label: `${r.code} — ${r.name}` }))"
                        :error="form.errors.to_register_uuid"
                    />
                    <TextField
                        id="amount"
                        v-model.number="form.amount"
                        label="Montant (unités mineures)"
                        type="number"
                        required
                        :error="form.errors.amount"
                    />
                    <TextareaField id="note" v-model="form.note" label="Note" :error="form.errors.note" />
                </div>
            </AppCard>
            <div class="flex justify-end gap-2">
                <AppButton variant="secondary" :href="route('cash.movements.index')">Annuler</AppButton>
                <AppButton type="submit" :disabled="form.processing" data-testid="submit-transfer"
                    >Transférer</AppButton
                >
            </div>
        </form>
    </AppLayout>
</template>
