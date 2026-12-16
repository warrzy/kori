<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import TextField from '@/Components/ui/TextField.vue';
import MarketingLayout from '@/Layouts/MarketingLayout.vue';
import { useForm } from '@inertiajs/vue3';

interface NavLink {
    label: string;
    href: string;
}
interface Seo {
    title: string;
    description: string;
    noindex: boolean;
}
defineProps<{ nav: NavLink[]; seo: Seo }>();

const form = useForm({
    type: 'demo' as const,
    name: '',
    email: '',
    phone: '',
    company_name: '',
    message: '',
    payload: { preferred_slot: '', country: '' },
});

function submit(): void {
    form.post(route('marketing.leads.store'), { preserveScroll: true });
}
</script>

<template>
    <MarketingLayout
        :title="seo.title"
        :description="seo.description"
        :noindex="seo.noindex"
        :nav="nav"
        canonical="/demo"
    >
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Démonstration</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900">Voir KORI CAISSE en action</h1>
                <p class="mt-4 max-w-2xl text-lg text-slate-600">
                    Demandez une démonstration guidée. Aucun engagement, aucun paiement en ligne.
                </p>
            </div>
        </section>
        <section class="mx-auto max-w-xl px-4 py-12 sm:px-6">
            <form class="space-y-4 rounded-2xl bg-white p-6 ring-1 ring-slate-200" novalidate @submit.prevent="submit">
                <TextField id="name" v-model="form.name" label="Nom" name="name" required :error="form.errors.name" />
                <TextField
                    id="email"
                    v-model="form.email"
                    label="E-mail"
                    name="email"
                    type="email"
                    required
                    :error="form.errors.email"
                />
                <TextField id="phone" v-model="form.phone" label="Téléphone" name="phone" :error="form.errors.phone" />
                <TextField
                    id="company_name"
                    v-model="form.company_name"
                    label="Entreprise"
                    name="company_name"
                    :error="form.errors.company_name"
                />
                <TextField
                    id="country"
                    v-model="form.payload.country"
                    label="Pays"
                    name="country"
                    :error="form.errors['payload.country']"
                />
                <TextField
                    id="preferred_slot"
                    v-model="form.payload.preferred_slot"
                    label="Créneau souhaité"
                    name="preferred_slot"
                    placeholder="Ex. mardi matin"
                    :error="form.errors['payload.preferred_slot']"
                />
                <TextareaField
                    id="message"
                    v-model="form.message"
                    label="Précisions"
                    name="message"
                    :error="form.errors.message"
                    :rows="4"
                />
                <AppButton type="submit" :loading="form.processing" block>Demander une démo</AppButton>
            </form>
        </section>
    </MarketingLayout>
</template>
