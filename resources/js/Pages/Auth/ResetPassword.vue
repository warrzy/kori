<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import TextField from '@/Components/ui/TextField.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{ email: string; token: string }>();

const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });

function submit(): void {
    form.post(route('password.store'), { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <GuestLayout title="Nouveau mot de passe">
        <form class="space-y-4" novalidate @submit.prevent="submit">
            <TextField
                id="email"
                v-model="form.email"
                label="Adresse e-mail"
                type="email"
                autocomplete="username"
                required
                :error="form.errors.email"
            />
            <TextField
                id="password"
                v-model="form.password"
                label="Nouveau mot de passe"
                type="password"
                autocomplete="new-password"
                required
                :error="form.errors.password"
            />
            <TextField
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Confirmation"
                type="password"
                autocomplete="new-password"
                required
            />
            <AppButton type="submit" block :loading="form.processing">Réinitialiser</AppButton>
        </form>
    </GuestLayout>
</template>
