<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import FormErrors from '@/Components/ui/FormErrors.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { Money } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface SaleDetail {
    uuid: string;
    number: string | null;
    status: string;
    status_label: string;
    customer_label: string | null;
    note: string | null;
    total: Money;
    payment_method_label: string | null;
    finalized_at: string | null;
    creator: { name: string } | null;
    lines: Array<{
        uuid: string;
        label: string;
        quantity: number;
        unit_price: Money;
        line_total: Money;
    }>;
    register: { uuid: string; name: string; code: string } | null;
    movement: { uuid: string; number: string } | null;
}

const props = defineProps<{
    sale: SaleDetail;
    registers: Array<{ uuid: string; code: string; name: string }>;
    abilities: { update: boolean; finalize: boolean };
}>();

const paymentMethod = ref('cash');
const registerUuid = ref(props.registers[0]?.uuid ?? '');
const finalizeForm = useForm({
    payment_method: 'cash',
    register_uuid: props.registers[0]?.uuid ?? '',
});

function finalize(): void {
    finalizeForm.payment_method = paymentMethod.value;
    finalizeForm.register_uuid = registerUuid.value;
    finalizeForm.post(route('sales.invoices.finalize', props.sale.uuid));
}
</script>

<template>
    <AppLayout title="Vente">
        <PageHeader :title="sale.number ?? 'Brouillon de vente'" :subtitle="sale.status_label">
            <template #actions>
                <Link class="text-kori-primary text-sm hover:underline" :href="route('sales.invoices.index')">
                    Retour à la liste
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 lg:grid-cols-3">
            <AppCard class="lg:col-span-2" title="Lignes">
                <table class="min-w-full text-sm">
                    <thead class="border-kori-border text-kori-muted border-b text-left">
                        <tr>
                            <th class="px-2 py-2">Libellé</th>
                            <th class="px-2 py-2">Qté</th>
                            <th class="px-2 py-2">PU</th>
                            <th class="px-2 py-2">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="line in sale.lines" :key="line.uuid" class="border-kori-border/60 border-b">
                            <td class="px-2 py-2">{{ line.label }}</td>
                            <td class="px-2 py-2">{{ line.quantity }}</td>
                            <td class="px-2 py-2 whitespace-nowrap">{{ line.unit_price.formatted }}</td>
                            <td class="px-2 py-2 whitespace-nowrap">{{ line.line_total.formatted }}</td>
                        </tr>
                    </tbody>
                </table>
                <p class="mt-4 text-right text-base font-semibold">Total : {{ sale.total.formatted }}</p>
            </AppCard>

            <div class="space-y-4">
                <AppCard title="Informations">
                    <dl class="space-y-2 text-sm">
                        <div>
                            <dt class="text-kori-muted">Client</dt>
                            <dd>{{ sale.customer_label ?? 'Comptoir' }}</dd>
                        </div>
                        <div>
                            <dt class="text-kori-muted">Créateur</dt>
                            <dd>{{ sale.creator?.name ?? '—' }}</dd>
                        </div>
                        <div v-if="sale.payment_method_label">
                            <dt class="text-kori-muted">Paiement</dt>
                            <dd>{{ sale.payment_method_label }}</dd>
                        </div>
                        <div v-if="sale.finalized_at">
                            <dt class="text-kori-muted">Finalisée le</dt>
                            <dd>{{ sale.finalized_at }}</dd>
                        </div>
                        <div v-if="sale.movement">
                            <dt class="text-kori-muted">Mouvement de caisse</dt>
                            <dd class="font-mono text-xs">{{ sale.movement.number }}</dd>
                        </div>
                        <div v-if="sale.note">
                            <dt class="text-kori-muted">Note</dt>
                            <dd>{{ sale.note }}</dd>
                        </div>
                    </dl>
                </AppCard>

                <AppCard v-if="abilities.update" title="Brouillon">
                    <AppButton as-child>
                        <Link :href="route('sales.invoices.edit', sale.uuid)">Modifier</Link>
                    </AppButton>
                </AppCard>

                <AppCard v-if="abilities.finalize" title="Finaliser">
                    <FormErrors
                        class="mb-3 block"
                        :errors="finalizeForm.errors"
                        :keys="['payment_method', 'register_uuid', 'status', 'lines', 'session', 'amount']"
                    />
                    <div class="space-y-3">
                        <label class="block text-sm">
                            <span class="text-kori-muted">Moyen de paiement</span>
                            <select
                                v-model="paymentMethod"
                                class="border-kori-border mt-1 w-full rounded border px-3 py-2"
                            >
                                <option value="cash">Espèces</option>
                                <option value="mobile_money">Mobile Money</option>
                                <option value="other">Autre</option>
                            </select>
                        </label>
                        <label v-if="paymentMethod === 'cash'" class="block text-sm">
                            <span class="text-kori-muted">Caisse (session ouverte)</span>
                            <select
                                v-model="registerUuid"
                                class="border-kori-border mt-1 w-full rounded border px-3 py-2"
                            >
                                <option v-for="r in registers" :key="r.uuid" :value="r.uuid">
                                    {{ r.code }} — {{ r.name }}
                                </option>
                            </select>
                        </label>
                        <AppButton
                            type="button"
                            :disabled="finalizeForm.processing || (paymentMethod === 'cash' && !registerUuid)"
                            @click="finalize"
                        >
                            Finaliser la vente
                        </AppButton>
                    </div>
                </AppCard>
            </div>
        </div>
    </AppLayout>
</template>
