<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import FormErrors from '@/Components/ui/FormErrors.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextField from '@/Components/ui/TextField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';

defineProps<{
    expense: null;
    workflow: {
        tier_one_threshold: number;
        tier_two_threshold: number;
        require_justificatif: boolean;
    };
}>();

const form = useForm({
    amount: null as number | null,
    label: '',
    description: '',
    attachment: null as File | null,
});

function onFile(event: Event): void {
    const input = event.target as HTMLInputElement;
    form.attachment = input.files?.[0] ?? null;
}

function submit(): void {
    form.post(route('expenses.requests.store'), { forceFormData: true });
}
</script>

<template>
    <AppLayout title="Nouvelle demande de dépense">
        <PageHeader title="Nouvelle demande" subtitle="Enregistrez un brouillon avec justificatif si requis." />

        <FormErrors class="mb-4 block" :errors="form.errors" :keys="['amount', 'label', 'attachment']" />

        <form class="mx-auto grid max-w-3xl gap-6" novalidate @submit.prevent="submit">
            <AppCard title="Dépense">
                <div class="grid gap-4">
                    <TextField
                        id="amount"
                        v-model.number="form.amount"
                        label="Montant (unités mineures FCFA)"
                        type="number"
                        required
                        :error="form.errors.amount"
                    />
                    <TextField id="label" v-model="form.label" label="Libellé" required :error="form.errors.label" />
                    <TextareaField
                        id="description"
                        v-model="form.description"
                        label="Description (facultatif)"
                        :error="form.errors.description"
                    />
                    <div>
                        <label class="text-kori-fg mb-1 block text-sm font-medium" for="attachment">
                            Justificatif
                            <span v-if="workflow.require_justificatif" class="text-kori-muted"
                                >(obligatoire à la soumission)</span
                            >
                        </label>
                        <input
                            id="attachment"
                            type="file"
                            accept=".pdf,image/*"
                            class="block w-full text-sm"
                            @change="onFile"
                        />
                        <p v-if="form.errors.attachment" class="mt-1 text-sm text-red-600">
                            {{ form.errors.attachment }}
                        </p>
                    </div>
                </div>
            </AppCard>

            <div class="flex justify-end gap-3">
                <AppButton type="submit" :disabled="form.processing">Enregistrer le brouillon</AppButton>
            </div>
        </form>
    </AppLayout>
</template>
