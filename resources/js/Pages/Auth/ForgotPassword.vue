<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import TextField from '@/Components/ui/TextField.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';

defineProps<{ status?: string | null }>();

const form = useForm({ email: '' });
</script>

<template>
    <GuestLayout title="Mot de passe oublié" subtitle="Recevez un lien pour choisir un nouveau mot de passe.">
        <p v-if="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">
            {{ status }}
        </p>
        <form class="space-y-4" novalidate @submit.prevent="form.post(route('password.email'))">
            <TextField
                id="email"
                v-model="form.email"
                label="Adresse e-mail"
                type="email"
                inputmode="email"
                autocomplete="email"
                required
                autofocus
                :error="form.errors.email"
            />
            <AppButton type="submit" block :loading="form.processing">Envoyer le lien</AppButton>
        </form>
        <p class="mt-6 text-center text-sm">
            <Link :href="route('login')" class="font-medium text-brand-700 hover:underline">Retour à la connexion</Link>
        </p>
    </GuestLayout>
</template>
