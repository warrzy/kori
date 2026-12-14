<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import AppCard from '@/Components/ui/AppCard.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import SelectField from '@/Components/ui/SelectField.vue';
import TextField from '@/Components/ui/TextField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import type { CurrencyCode } from '@/types';
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{
    company: {
        name: string;
        legal_form: string | null;
        country: string;
        currency: CurrencyCode;
        timezone: string;
        rccm: string | null;
        tax_id: string | null;
        address: string | null;
        city: string | null;
        phone: string | null;
        email: string | null;
    };
    countries: { value: string; label: string; currency: CurrencyCode }[];
    currencies: { value: CurrencyCode; label: string; symbol: string }[];
    timezones: string[];
    currencyLocked: boolean;
}>();

const form = useForm({ ...props.company });

function onCountryChange(): void {
    if (props.currencyLocked) {
        return;
    }
    const country = props.countries.find((c) => c.value === form.country);
    if (country) {
        form.currency = country.currency;
    }
}
</script>

<template>
    <AppLayout title="Paramètres de l'entreprise">
        <PageHeader title="Paramètres de l'entreprise" subtitle="Informations légales utilisées sur vos documents." />

        <form novalidate @submit.prevent="form.put(route('company.settings.update'), { preserveScroll: true })">
            <div class="grid gap-6 lg:grid-cols-2">
                <AppCard title="Identité">
                    <div class="space-y-4">
                        <TextField
                            id="name"
                            v-model="form.name"
                            label="Raison sociale"
                            required
                            :error="form.errors.name"
                        />
                        <TextField
                            id="legal_form"
                            v-model="form.legal_form"
                            label="Forme juridique"
                            placeholder="SARL, SA, SAS, Entreprise individuelle…"
                            :error="form.errors.legal_form"
                        />
                        <TextField
                            id="rccm"
                            v-model="form.rccm"
                            label="N° RCCM"
                            hint="Registre du commerce et du crédit mobilier."
                            :error="form.errors.rccm"
                        />
                        <TextField
                            id="tax_id"
                            v-model="form.tax_id"
                            label="Identifiant fiscal"
                            hint="NIF, IFU, NINEA ou NCC selon le pays."
                            :error="form.errors.tax_id"
                        />
                    </div>
                </AppCard>

                <AppCard title="Localisation et devise">
                    <div class="space-y-4">
                        <SelectField
                            id="country"
                            v-model="form.country"
                            label="Pays"
                            :options="countries"
                            required
                            :error="form.errors.country"
                            @change="onCountryChange"
                        />
                        <SelectField
                            id="currency"
                            v-model="form.currency"
                            label="Devise"
                            :options="currencies"
                            required
                            :disabled="currencyLocked"
                            :hint="
                                currencyLocked
                                    ? 'Verrouillée : des sessions de caisse ont déjà été enregistrées.'
                                    : undefined
                            "
                            :error="form.errors.currency"
                        />
                        <SelectField
                            id="timezone"
                            v-model="form.timezone"
                            label="Fuseau horaire"
                            :options="timezones.map((t) => ({ value: t, label: t }))"
                            required
                            :error="form.errors.timezone"
                        />
                        <TextField id="address" v-model="form.address" label="Adresse" :error="form.errors.address" />
                        <div class="grid gap-4 sm:grid-cols-2">
                            <TextField id="city" v-model="form.city" label="Ville" :error="form.errors.city" />
                            <TextField
                                id="phone"
                                v-model="form.phone"
                                label="Téléphone"
                                type="tel"
                                inputmode="tel"
                                :error="form.errors.phone"
                            />
                        </div>
                        <TextField
                            id="company_email"
                            v-model="form.email"
                            label="E-mail"
                            type="email"
                            :error="form.errors.email"
                        />
                    </div>
                </AppCard>
            </div>
            <div class="mt-6 flex justify-end">
                <AppButton type="submit" :loading="form.processing">Enregistrer</AppButton>
            </div>
        </form>
    </AppLayout>
</template>
