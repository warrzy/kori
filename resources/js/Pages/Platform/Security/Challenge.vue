<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import TextField from '@/Components/ui/TextField.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { useForm } from '@inertiajs/vue3';

const form = useForm({ password: '', code: '' });

function submit(): void {
    form.post(route('platform.security.verify'), {
        onFinish: () => form.reset('password', 'code'),
    });
}
</script>

<template>
    <GuestLayout
        title="Vérification de sécurité"
        subtitle="Confirmez votre mot de passe et le code de votre application d’authentification."
    >
        <form class="space-y-4" novalidate @submit.prevent="submit">
            <TextField
                id="password"
                v-model="form.password"
                label="Mot de passe"
                type="password"
                autocomplete="current-password"
                required
                autofocus
                :error="form.errors.password"
            />
            <TextField
                id="code"
                v-model="form.code"
                label="Code à 6 chiffres"
                inputmode="numeric"
                autocomplete="one-time-code"
                required
                :error="form.errors.code"
            />
            <AppButton type="submit" block :loading="form.processing">Continuer</AppButton>
        </form>
    </GuestLayout>
</template>
