<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { CashRegister, MemberOption } from '@/types/cash';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ register: CashRegister | null; members: MemberOption[]; defaultAccount: string }>();

const editing = computed(() => props.register !== null);

const form = useForm({
    code: props.register?.code ?? '',
    name: props.register?.name ?? '',
    description: props.register?.description ?? '',
    account_code: props.register?.account_code ?? props.defaultAccount,
    cash_ceiling: props.register?.cash_ceiling ?? (null as number | null),
    cash_alert_threshold: props.register?.cash_alert_threshold ?? (null as number | null),
    cashier_ids: props.register?.cashiers.map((c) => c.id) ?? ([] as number[]),
});

function submit(): void {
    if (props.register) {
        form.put(route('cash.registers.update', props.register.uuid));
    } else {
        form.post(route('cash.registers.store'));
    }
}
</script>

<template>
    <AppLayout :title="editing ? 'Modifier la caisse' : 'Nouvelle caisse'">
        <PageHeader :title="editing ? `Modifier ${register?.code}` : 'Nouvelle caisse'" />

        <form class="grid gap-6 lg:grid-cols-2" novalidate @submit.prevent="submit">
            <AppCard title="Caisse">
                <div class="space-y-4">
                    <TextField
                        id="code"
                        v-model="form.code"
                        label="Code"
                        placeholder="CAISSE-01"
                        hint="Majuscules, chiffres et tirets. Unique dans l'entreprise."
                        required
                        :maxlength="20"
                        :error="form.errors.code"
                    />
                    <TextField
                        id="register_name"
                        v-model="form.name"
                        label="Libellé"
                        placeholder="Caisse principale"
                        required
                        :error="form.errors.name"
                    />
                    <TextField
                        id="description"
                        v-model="form.description"
                        label="Description"
                        :error="form.errors.description"
                    />
                    <TextField
                        id="account_code"
                        v-model="form.account_code"
                        label="Compte SYSCOHADA"
                        inputmode="numeric"
                        hint="Classe 57 — Caisse (ex. 571 siège, 5711 monnaie nationale, 572 succursale)."
                        required
                        :maxlength="8"
                        :error="form.errors.account_code"
                    />
                    <TextField
                        id="cash_ceiling"
                        v-model.number="form.cash_ceiling"
                        label="Plafond espèces"
                        type="number"
                        inputmode="numeric"
                        hint="Montant max en unités mineures (ex. FCFA). Vide = pas de plafond."
                        :error="form.errors.cash_ceiling"
                    />
                    <TextField
                        id="cash_alert_threshold"
                        v-model.number="form.cash_alert_threshold"
                        label="Seuil d'alerte espèces"
                        type="number"
                        inputmode="numeric"
                        hint="Alerte visuelle au-delà de ce montant. Vide = pas d'alerte."
                        :error="form.errors.cash_alert_threshold"
                    />
                </div>
            </AppCard>

            <AppCard title="Caissiers affectés" description="Ils pourront ouvrir et clôturer cette caisse.">
                <fieldset>
                    <legend class="sr-only">Caissiers affectés</legend>
                    <p v-if="!members.length" class="text-sm text-slate-500">Aucun membre actif.</p>
                    <div class="space-y-2">
                        <label
                            v-for="m in members"
                            :key="m.id"
                            class="flex items-center gap-3 rounded-lg p-2 hover:bg-slate-50"
                            :data-testid="`cashier-${m.email}`"
                        >
                            <input
                                v-model="form.cashier_ids"
                                type="checkbox"
                                :value="m.id"
                                class="rounded border-slate-300 text-brand-700"
                            />
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-medium text-slate-900">{{ m.name }}</span>
                                <span class="block truncate text-xs text-slate-500"
                                    >{{ m.role_label }} · {{ m.email }}</span
                                >
                            </span>
                        </label>
                    </div>
                    <p v-if="form.errors.cashier_ids" class="mt-2 text-sm text-red-600" role="alert">
                        {{ form.errors.cashier_ids }}
                    </p>
                </fieldset>
            </AppCard>

            <div class="flex justify-end gap-2 lg:col-span-2">
                <AppButton
                    variant="secondary"
                    :href="register ? route('cash.registers.show', register.uuid) : route('cash.registers.index')"
                    >Annuler</AppButton
                >
                <AppButton type="submit" :loading="form.processing">{{
                    editing ? 'Enregistrer' : 'Créer la caisse'
                }}</AppButton>
            </div>
        </form>
    </AppLayout>
</template>
