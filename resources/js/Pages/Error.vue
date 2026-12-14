<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ status: number }>();

const content = computed(
    () =>
        ({
            403: { title: 'Accès refusé', text: "Vous n'avez pas les droits nécessaires pour cette action." },
            404: {
                title: 'Page introuvable',
                text: "Cette page n'existe pas ou n'est pas accessible depuis votre entreprise.",
            },
            429: { title: 'Trop de requêtes', text: 'Merci de patienter quelques instants avant de réessayer.' },
            500: {
                title: 'Erreur interne',
                text: 'Une erreur inattendue est survenue. Nos équipes ont été prévenues.',
            },
            503: { title: 'Maintenance', text: 'KORI est en maintenance. Revenez dans quelques minutes.' },
        })[props.status] ?? { title: 'Erreur', text: 'Une erreur est survenue.' },
);
</script>

<template>
    <Head :title="content.title" />
    <div class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 text-center">
        <p class="text-6xl font-bold text-brand-700">{{ status }}</p>
        <h1 class="mt-4 text-2xl font-bold text-slate-900">{{ content.title }}</h1>
        <p class="mt-2 max-w-md text-slate-600">{{ content.text }}</p>
        <AppButton class="mt-6" :href="route('home')">Retour à l'accueil</AppButton>
    </div>
</template>
