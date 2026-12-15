<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import TextField from '@/Components/ui/TextField.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { useForm } from '@inertiajs/vue3';

defineProps<{
    secret: string;
    uri: string;
}>();

const form = useForm({ code: '' });

function submit(): void {
    form.post(route('platform.security.confirm-setup'), {
        onFinish: () => form.reset('code'),
    });
}
</script>

<template>
    <GuestLayout title="Double authentification" subtitle="Obligatoire pour accéder à l’espace plateforme." wide>
        <ol class="mb-6 list-decimal space-y-2 pl-5 text-sm text-slate-600">
            <li>Ouvrez une application d’authentification (Authy, Google Authenticator, etc.).</li>
            <li>Ajoutez un compte via le code secret ci-dessous (ou le QR si disponible).</li>
            <li>Saisissez le code à 6 chiffres généré pour confirmer.</li>
        </ol>

        <div class="mb-6 rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Secret TOTP</p>
            <p class="mt-2 font-mono text-lg tracking-widest text-slate-900 select-all" data-testid="totp-secret">
                {{ secret }}
            </p>
            <p class="mt-3 text-xs break-all text-slate-500">URI : {{ uri }}</p>
        </div>

        <form class="space-y-4" novalidate @submit.prevent="submit">
            <TextField
                id="code"
                v-model="form.code"
                label="Code de confirmation"
                inputmode="numeric"
                autocomplete="one-time-code"
                required
                autofocus
                :error="form.errors.code"
            />
            <AppButton type="submit" block :loading="form.processing">Activer la double authentification</AppButton>
        </form>
    </GuestLayout>
</template>
