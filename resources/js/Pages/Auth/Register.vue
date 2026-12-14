<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import TextField from '@/Components/ui/TextField.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { CURRENCY_SYMBOLS } from '@/composables/money';
import type { CurrencyCode } from '@/types';
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ countries: { value: string; label: string; currency: CurrencyCode }[] }>();

const form = useForm<{
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    company_name: string;
    country: string | null;
    terms: boolean;
}>({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    company_name: '',
    country: 'CI',
    terms: false,
});

const currency = computed(() => {
    const country = props.countries.find((c) => c.value === form.country);
    return country ? `${country.currency} (${CURRENCY_SYMBOLS[country.currency]})` : '—';
});

function submit(): void {
    form.post(route('register.store'), { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <GuestLayout title="Créer mon entreprise" subtitle="Votre compte et votre entreprise en une minute." wide>
        <form class="space-y-5" novalidate @submit.prevent="submit">
            <fieldset class="space-y-4">
                <legend class="text-sm font-semibold text-slate-900">Votre entreprise</legend>
                <TextField
                    id="company_name"
                    v-model="form.company_name"
                    label="Raison sociale"
                    required
                    autocomplete="organization"
                    :error="form.errors.company_name"
                />
                <div class="grid gap-4 sm:grid-cols-2">
                    <SelectField
                        id="country"
                        v-model="form.country"
                        label="Pays"
                        :options="countries"
                        required
                        :error="form.errors.country"
                    />
                    <div>
                        <p class="mb-1.5 text-sm font-medium text-slate-700">Devise</p>
                        <p class="rounded-lg bg-slate-50 px-3 py-2.5 text-sm text-slate-700" data-testid="currency">
                            {{ currency }}
                        </p>
                    </div>
                </div>
            </fieldset>

            <fieldset class="space-y-4">
                <legend class="text-sm font-semibold text-slate-900">Vous</legend>
                <TextField
                    id="name"
                    v-model="form.name"
                    label="Nom complet"
                    required
                    autocomplete="name"
                    :error="form.errors.name"
                />
                <TextField
                    id="email"
                    v-model="form.email"
                    label="Adresse e-mail"
                    type="email"
                    inputmode="email"
                    autocomplete="email"
                    required
                    :error="form.errors.email"
                />
                <div class="grid gap-4 sm:grid-cols-2">
                    <TextField
                        id="password"
                        v-model="form.password"
                        label="Mot de passe"
                        type="password"
                        autocomplete="new-password"
                        hint="8 caractères minimum, lettres et chiffres."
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
                </div>
            </fieldset>

            <div>
                <label class="flex items-start gap-2 text-sm text-slate-600">
                    <input
                        id="terms"
                        v-model="form.terms"
                        type="checkbox"
                        class="mt-0.5 rounded border-slate-300 text-brand-700"
                        :aria-invalid="!!form.errors.terms"
                    />
                    J'accepte les conditions d'utilisation et la politique de confidentialité.
                </label>
                <p v-if="form.errors.terms" class="mt-1.5 text-sm text-red-600" role="alert">{{ form.errors.terms }}</p>
            </div>

            <AppButton type="submit" block :loading="form.processing">Créer mon compte</AppButton>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Déjà inscrit ?
            <Link :href="route('login')" class="font-medium text-brand-700 hover:underline">Se connecter</Link>
        </p>
    </GuestLayout>
</template>
