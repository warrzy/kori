<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps<{ reason: string | null }>();

const page = usePage();
const companies = computed(() => page.props.auth.companies);
const company = computed(() => page.props.auth.company);

function switchCompany(event: Event): void {
    const uuid = (event.target as HTMLSelectElement).value;
    router.put(route('company.switch'), { company: uuid });
}
</script>

<template>
    <Head title="Entreprise suspendue" />
    <div
        class="flex min-h-screen flex-col items-center justify-center bg-gradient-to-b from-slate-100 to-slate-50 px-4 py-10"
    >
        <div class="mb-6 flex items-center gap-2 text-2xl font-bold text-brand-800">
            <span class="grid size-10 place-items-center rounded-xl bg-brand-700 text-white">K</span> KORI
        </div>
        <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200 sm:p-8">
            <h1 class="text-xl font-bold text-slate-900">Entreprise suspendue</h1>
            <p class="mt-2 text-sm text-slate-600">
                L’accès à
                <strong>{{ company?.name ?? 'cette entreprise' }}</strong>
                est temporairement bloqué.
            </p>
            <p v-if="reason" class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-800" role="status">
                Motif : {{ reason }}
            </p>
            <p v-else class="mt-3 text-sm text-slate-500">
                Contactez le support KORI ou l’administrateur de votre organisation pour plus d’informations.
            </p>

            <div v-if="companies.length > 1" class="mt-6">
                <label for="switch-company" class="mb-1 block text-sm font-medium text-slate-700"
                    >Changer d’entreprise</label
                >
                <select
                    id="switch-company"
                    :value="company?.uuid"
                    class="block w-full rounded-lg border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600"
                    @change="switchCompany"
                >
                    <option v-for="c in companies" :key="c.uuid" :value="c.uuid">{{ c.name }}</option>
                </select>
            </div>

            <div class="mt-6 flex flex-wrap gap-2">
                <AppButton variant="secondary" :href="route('profile.edit')">Mon profil</AppButton>
            </div>
        </div>
    </div>
</template>
