<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { Option } from '@/types';
import type { MovementCategory } from '@/types/movements';
import { router, useForm } from '@inertiajs/vue3';

defineProps<{ categories: MovementCategory[]; directions: Option[] }>();

const form = useForm({
    code: '',
    name: '',
    direction: 'both',
    is_active: true,
});

function submit(): void {
    form.post(route('cash.categories.store'), {
        onSuccess: () => form.reset('code', 'name'),
    });
}

function toggleActive(category: MovementCategory): void {
    router.put(
        route('cash.categories.update', category.uuid),
        {
            code: category.code,
            name: category.name,
            direction: category.direction,
            is_active: !category.is_active,
        },
        { preserveScroll: true },
    );
}
</script>

<template>
    <AppLayout title="Catégories de mouvements">
        <PageHeader title="Catégories" subtitle="Classement des encaissements et décaissements." />

        <div class="grid gap-6 lg:grid-cols-2">
            <AppCard title="Nouvelle catégorie">
                <form class="space-y-4" @submit.prevent="submit">
                    <TextField id="code" v-model="form.code" label="Code" required :error="form.errors.code" />
                    <TextField id="name" v-model="form.name" label="Libellé" required :error="form.errors.name" />
                    <SelectField
                        id="direction"
                        v-model="form.direction"
                        label="Sens"
                        :options="directions"
                        :error="form.errors.direction"
                    />
                    <AppButton type="submit" :disabled="form.processing">Enregistrer</AppButton>
                </form>
            </AppCard>

            <AppCard title="Liste">
                <ul class="divide-y divide-slate-100 text-sm">
                    <li v-for="c in categories" :key="c.uuid" class="flex items-center justify-between gap-2 py-2">
                        <div>
                            <p class="font-medium text-slate-900">{{ c.code }} — {{ c.name }}</p>
                            <p class="text-xs text-slate-500">{{ c.direction_label }}</p>
                        </div>
                        <AppButton variant="secondary" size="sm" @click="toggleActive(c)">
                            {{ c.is_active ? 'Désactiver' : 'Réactiver' }}
                        </AppButton>
                    </li>
                </ul>
            </AppCard>
        </div>
    </AppLayout>
</template>
