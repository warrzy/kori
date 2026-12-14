<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import TextField from '@/Components/ui/TextField.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';

defineProps<{ status?: string | null }>();

const form = useForm({ email: '', password: '', remember: false });

function submit(): void {
    form.post(route('login.store'), { onFinish: () => form.reset('password') });
}
</script>

<template>
    <GuestLayout title="Connexion" subtitle="Accédez à la gestion de vos caisses.">
        <p v-if="status" class="mb-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">
            {{ status }}
        </p>
        <p
            v-if="form.errors.email && !form.email"
            class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-800"
            role="alert"
        >
            {{ form.errors.email }}
        </p>

        <form class="space-y-4" novalidate @submit.prevent="submit">
            <TextField
                id="email"
                v-model="form.email"
                label="Adresse e-mail"
                type="email"
                inputmode="email"
                autocomplete="username"
                required
                autofocus
                :error="form.errors.email"
            />
            <TextField
                id="password"
                v-model="form.password"
                label="Mot de passe"
                type="password"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            />
            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2 text-slate-600">
                    <input v-model="form.remember" type="checkbox" class="rounded border-slate-300 text-brand-700" />
                    Rester connecté
                </label>
                <Link :href="route('password.request')" class="font-medium text-brand-700 hover:underline"
                    >Mot de passe oublié ?</Link
                >
            </div>
            <AppButton type="submit" block :loading="form.processing">Se connecter</AppButton>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Pas encore de compte ?
            <Link :href="route('register')" class="font-medium text-brand-700 hover:underline"
                >Créer mon entreprise</Link
            >
        </p>
    </GuestLayout>
</template>
