<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import FormErrors from '@/Components/ui/FormErrors.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextField from '@/Components/ui/TextField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    sale: {
        uuid: string;
        customer_label: string | null;
        note: string | null;
        lines: Array<{ label: string; quantity: number; unit_price: { amount: number } }>;
    } | null;
    registers: Array<{ uuid: string; code: string; name: string }>;
}>();

const page = usePage();
const currencySymbol = computed(() => page.props.auth.company?.currency_symbol ?? 'FCFA');

const form = useForm({
    customer_label: props.sale?.customer_label ?? '',
    note: props.sale?.note ?? '',
    lines: props.sale?.lines.map((l) => ({
        label: l.label,
        quantity: l.quantity,
        unit_price: l.unit_price.amount,
    })) ?? [{ label: '', quantity: 1, unit_price: 0 }],
});

function addLine(): void {
    form.lines.push({ label: '', quantity: 1, unit_price: 0 });
}

function removeLine(index: number): void {
    if (form.lines.length <= 1) {
        return;
    }
    form.lines.splice(index, 1);
}

function submit(): void {
    if (props.sale) {
        form.put(route('sales.invoices.update', props.sale.uuid));
        return;
    }
    form.post(route('sales.invoices.store'));
}
</script>

<template>
    <AppLayout :title="sale ? 'Modifier la vente' : 'Nouvelle vente'">
        <PageHeader
            :title="sale ? 'Modifier le brouillon' : 'Nouvelle vente'"
            :subtitle="`Montants en unités mineures (${currencySymbol}).`"
        >
            <template #actions>
                <Link class="text-kori-primary text-sm hover:underline" :href="route('sales.invoices.index')">
                    Retour à la liste
                </Link>
            </template>
        </PageHeader>

        <FormErrors
            class="mb-4 block"
            :errors="form.errors"
            :keys="['lines', 'customer_label', 'total', 'unit_price', 'status']"
        />

        <form class="mx-auto grid max-w-4xl gap-6" novalidate @submit.prevent="submit">
            <AppCard title="Client">
                <div class="grid gap-4">
                    <TextField
                        id="customer_label"
                        v-model="form.customer_label"
                        label="Client (facultatif)"
                        :error="form.errors.customer_label"
                    />
                    <TextareaField id="note" v-model="form.note" label="Note" :error="form.errors.note" />
                </div>
            </AppCard>

            <AppCard title="Lignes">
                <div class="mb-3 flex justify-end">
                    <AppButton type="button" variant="secondary" @click="addLine">Ajouter une ligne</AppButton>
                </div>
                <div
                    v-for="(line, index) in form.lines"
                    :key="index"
                    class="border-kori-border mb-3 grid gap-3 border p-3 md:grid-cols-4"
                >
                    <TextField
                        :id="`line-label-${index}`"
                        v-model="line.label"
                        label="Libellé"
                        required
                        :error="form.errors[`lines.${index}.label`]"
                    />
                    <TextField
                        :id="`line-qty-${index}`"
                        v-model.number="line.quantity"
                        label="Quantité"
                        type="number"
                        required
                        :error="form.errors[`lines.${index}.quantity`]"
                    />
                    <TextField
                        :id="`line-price-${index}`"
                        v-model.number="line.unit_price"
                        :label="`Prix unitaire (${currencySymbol})`"
                        type="number"
                        required
                        :error="form.errors[`lines.${index}.unit_price`]"
                    />
                    <div class="flex items-end">
                        <AppButton type="button" variant="secondary" @click="removeLine(index)">Retirer</AppButton>
                    </div>
                </div>
            </AppCard>

            <div class="flex justify-end">
                <AppButton type="submit" :disabled="form.processing">Enregistrer le brouillon</AppButton>
            </div>
        </form>
    </AppLayout>
</template>
