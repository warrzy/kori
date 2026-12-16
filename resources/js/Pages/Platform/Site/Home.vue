<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

interface HomePage {
    uuid: string;
    slug: string;
    title: string;
    status: string;
    status_label: string;
    excerpt: string | null;
    seo_title: string | null;
    seo_description: string | null;
    body: { hero_title?: string; hero_subtitle?: string; content?: string };
}

const props = defineProps<{ page: HomePage; previewUrl: string }>();

const form = useForm({
    title: props.page.title,
    status: props.page.status,
    excerpt: props.page.excerpt || '',
    seo_title: props.page.seo_title || '',
    seo_description: props.page.seo_description || '',
    body: {
        hero_title: props.page.body?.hero_title || '',
        hero_subtitle: props.page.body?.hero_subtitle || '',
        content: props.page.body?.content || '',
    },
});

// Inertia conserve le composant après publish/unpublish (redirect back) :
// sans sync, form.status reste stale et un Enregistrer peut republier/dépublier à tort.
watch(
    () => props.page.status,
    (status) => {
        form.status = status;
    },
);

function save(): void {
    form.put(route('platform.site.home.update'));
}

function publish(): void {
    router.post(route('platform.site.pages.publish', props.page.uuid));
}

function unpublish(): void {
    router.post(route('platform.site.pages.unpublish', props.page.uuid));
}
</script>

<template>
    <PlatformLayout title="Accueil du site">
        <div class="mx-auto max-w-3xl px-4 py-6 sm:px-6">
            <PageHeader title="Accueil" subtitle="Héro, extrait et contenu affichés sur / — slug home verrouillé">
                <template #actions>
                    <div class="flex flex-wrap items-center gap-2">
                        <StatusBadge
                            :label="page.status_label"
                            :tone="page.status === 'published' ? 'success' : 'neutral'"
                        />
                        <Link
                            :href="previewUrl"
                            class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-100"
                            >Aperçu</Link
                        >
                        <AppButton v-if="page.status !== 'published'" size="sm" @click="publish">Publier</AppButton>
                        <AppButton v-else size="sm" variant="secondary" @click="unpublish">Brouillon</AppButton>
                    </div>
                </template>
            </PageHeader>

            <form class="mt-6 space-y-4 rounded-xl bg-white p-5 ring-1 ring-slate-200" @submit.prevent="save">
                <TextField
                    id="home_title"
                    v-model="form.title"
                    label="Titre interne"
                    required
                    :error="form.errors.title"
                />
                <TextField
                    id="hero_title"
                    v-model="form.body.hero_title"
                    label="Titre héro"
                    :error="form.errors['body.hero_title']"
                />
                <TextareaField
                    id="hero_subtitle"
                    v-model="form.body.hero_subtitle"
                    label="Sous-titre héro"
                    :rows="3"
                    :error="form.errors['body.hero_subtitle']"
                />
                <TextareaField id="excerpt" v-model="form.excerpt" label="Extrait" :error="form.errors.excerpt" />
                <TextareaField
                    id="content"
                    v-model="form.body.content"
                    label="Contenu complémentaire"
                    :rows="6"
                    :error="form.errors['body.content']"
                />
                <TextField id="seo_title" v-model="form.seo_title" label="SEO titre" :error="form.errors.seo_title" />
                <TextareaField
                    id="seo_description"
                    v-model="form.seo_description"
                    label="SEO description"
                    :error="form.errors.seo_description"
                />
                <fieldset class="space-y-2">
                    <legend class="text-sm font-medium text-slate-700">Statut</legend>
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="form.status" type="radio" value="draft" /> Brouillon
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="form.status" type="radio" value="published" /> Publié
                    </label>
                </fieldset>
                <AppButton type="submit" :loading="form.processing">Enregistrer</AppButton>
            </form>
        </div>
    </PlatformLayout>
</template>
