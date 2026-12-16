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

const form = useForm<{
    type: 'contact' | 'quote' | 'partnership';
    name: string;
    email: string;
    phone: string;
    company_name: string;
    message: string;
}>({
    type: 'contact',
    name: '',
    email: '',
    phone: '',
    company_name: '',
    message: '',
});

function submitAs(type: 'contact' | 'quote' | 'partnership'): void {
    form.type = type;
    form.post(route('marketing.leads.store'), { preserveScroll: true, onSuccess: () => form.reset('message') });
}
</script>

<template>
    <MarketingLayout
        :title="seo.title"
        :description="seo.description"
        :noindex="seo.noindex"
        :nav="nav"
        canonical="/contact"
    >
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">Contact</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900">Écrivons-nous</h1>
                <p class="mt-4 max-w-2xl text-lg text-slate-600">
                    Une question, un devis ou un partenariat ? Laissez vos coordonnées — nous vous répondons par e-mail.
                </p>
            </div>
        </section>
        <section class="mx-auto max-w-xl px-4 py-12 sm:px-6">
            <form
                class="space-y-4 rounded-2xl bg-white p-6 ring-1 ring-slate-200"
                novalidate
                @submit.prevent="submitAs('contact')"
            >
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
                <TextareaField
                    id="message"
                    v-model="form.message"
                    label="Message"
                    name="message"
                    :error="form.errors.message"
                    :rows="5"
                />
                <div class="flex flex-wrap gap-2">
                    <AppButton type="submit" :loading="form.processing">Envoyer</AppButton>
                    <AppButton type="button" variant="secondary" :loading="form.processing" @click="submitAs('quote')"
                        >Demander un devis</AppButton
                    >
                    <AppButton type="button" variant="ghost" :loading="form.processing" @click="submitAs('partnership')"
                        >Partenariat</AppButton
                    >
                </div>
            </form>
        </section>
    </MarketingLayout>
</template>
