<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { Option } from '@/types';
import type { Party } from '@/types/movements';
import { useForm } from '@inertiajs/vue3';

defineProps<{ parties: Party[]; types: Option[] }>();

const form = useForm({
    type: 'other',
    name: '',
    reference: '',
    phone: '',
    email: '',
    is_active: true,
});

function submit(): void {
    form.post(route('cash.parties.store'), {
        onSuccess: () => form.reset('name', 'reference', 'phone', 'email'),
    });
}
</script>

<template>
    <AppLayout title="Tiers">
        <PageHeader title="Tiers" subtitle="Clients, fournisseurs et autres contreparties." />

        <div class="grid gap-6 lg:grid-cols-2">
            <AppCard title="Nouveau tiers">
                <form class="space-y-4" @submit.prevent="submit">
                    <SelectField
                        id="type"
                        v-model="form.type"
                        label="Type"
                        :options="types"
                        :error="form.errors.type"
                    />
                    <TextField id="name" v-model="form.name" label="Nom" required :error="form.errors.name" />
                    <TextField
                        id="reference"
                        v-model="form.reference"
                        label="Référence"
                        :error="form.errors.reference"
                    />
                    <TextField id="phone" v-model="form.phone" label="Téléphone" :error="form.errors.phone" />
                    <TextField id="email" v-model="form.email" label="E-mail" type="email" :error="form.errors.email" />
                    <AppButton type="submit" :disabled="form.processing">Enregistrer</AppButton>
                </form>
            </AppCard>

            <AppCard title="Liste">
                <ul class="divide-y divide-slate-100 text-sm">
                    <li v-for="p in parties" :key="p.uuid" class="py-2">
                        <p class="font-medium text-slate-900">{{ p.name }}</p>
                        <p class="text-xs text-slate-500">{{ p.type_label }} · {{ p.phone || p.email || '—' }}</p>
                    </li>
                </ul>
            </AppCard>
        </div>
    </AppLayout>
</template>
