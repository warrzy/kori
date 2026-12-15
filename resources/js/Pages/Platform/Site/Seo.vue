<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import TextField from '@/Components/ui/TextField.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{
    seoDefaults: { title: string; description: string };
    leadsNotifyEmail: string;
    isProduction: boolean;
}>();

const form = useForm({
    seo_defaults: {
        title: props.seoDefaults.title,
        description: props.seoDefaults.description,
    },
    leads_notify_email: props.leadsNotifyEmail || '',
});

function save(): void {
    form.put(route('platform.site.seo.update'));
}
</script>

<template>
    <PlatformLayout title="SEO du site">
        <div class="mx-auto max-w-2xl px-4 py-6 sm:px-6">
            <PageHeader title="SEO" subtitle="Métadonnées par défaut, robots et notifications" />
            <div
                class="mb-6 rounded-xl p-4 text-sm ring-1"
                :class="
                    isProduction
                        ? 'bg-emerald-50 text-emerald-900 ring-emerald-200'
                        : 'bg-amber-50 text-amber-900 ring-amber-200'
                "
            >
                <template v-if="isProduction">
                    Production : robots.txt autorise l'indexation (hors /super-admin).
                </template>
                <template v-else> Préproduction / local : robots.txt et meta noindex — pas d'indexation. </template>
            </div>
            <form class="space-y-4 rounded-xl bg-white p-5 ring-1 ring-slate-200" @submit.prevent="save">
                <TextField
                    id="seo_title"
                    v-model="form.seo_defaults.title"
                    label="Titre par défaut"
                    required
                    :error="form.errors['seo_defaults.title']"
                />
                <TextareaField
                    id="seo_description"
                    v-model="form.seo_defaults.description"
                    label="Description par défaut"
                    required
                    :error="form.errors['seo_defaults.description']"
                />
                <TextField
                    id="leads_notify_email"
                    v-model="form.leads_notify_email"
                    label="E-mail de notification des demandes"
                    type="email"
                    hint="Reçoit contact, démo, devis et souscriptions (Mailpit en staging)."
                    :error="form.errors.leads_notify_email"
                />
                <AppButton type="submit" :loading="form.processing">Enregistrer</AppButton>
            </form>
            <p class="mt-4 text-xs text-slate-500">
                Sitemap : <code>/sitemap.xml</code> · Robots : <code>/robots.txt</code>
            </p>
        </div>
    </PlatformLayout>
</template>
