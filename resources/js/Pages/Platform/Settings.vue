<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import TextField from '@/Components/ui/TextField.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{
    settings: {
        default_plan: string;
        grace_days: number | string;
    };
    plans: { code: string; name: string }[];
}>();

const form = useForm({
    default_plan: props.settings.default_plan,
    grace_days: Number(props.settings.grace_days),
});
</script>

<template>
    <PlatformLayout title="Paramètres plateforme">
        <PageHeader title="Paramètres" subtitle="Réglages de facturation de la plateforme." />

        <AppCard title="Facturation">
            <form
                class="max-w-lg space-y-4"
                novalidate
                @submit.prevent="form.put(route('platform.settings.update'), { preserveScroll: true })"
            >
                <SelectField
                    id="default_plan"
                    v-model="form.default_plan"
                    label="Offre par défaut"
                    required
                    :options="plans.map((p) => ({ value: p.code, label: p.name }))"
                    :error="form.errors.default_plan"
                />
                <TextField
                    id="grace_days"
                    v-model="form.grace_days"
                    label="Délai de grâce (jours)"
                    type="number"
                    inputmode="numeric"
                    required
                    hint="Nombre de jours avant suspension après un échec de paiement."
                    :error="form.errors.grace_days"
                />
                <AppButton type="submit" :loading="form.processing">Enregistrer</AppButton>
            </form>
        </AppCard>
    </PlatformLayout>
</template>
