<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatusBadge from '@/Components/ui/StatusBadge.vue';
import TextField from '@/Components/ui/TextField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface PageRow {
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

const props = defineProps<{ pages: PageRow[]; homeEditorUrl?: string }>();
const editing = ref<PageRow | null>(null);

const form = useForm({
    slug: '',
    title: '',
    status: 'draft',
    excerpt: '',
    seo_title: '',
    seo_description: '',
    body: { hero_title: '', hero_subtitle: '', content: '' },
});

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.status = 'draft';
    form.body = { hero_title: '', hero_subtitle: '', content: '' };
    form.clearErrors();
}

function openEdit(page: PageRow): void {
    editing.value = page;
    form.slug = page.slug;
    form.title = page.title;
    form.status = page.status;
    form.excerpt = page.excerpt || '';
    form.seo_title = page.seo_title || '';
    form.seo_description = page.seo_description || '';
    form.body = {
        hero_title: page.body?.hero_title || '',
        hero_subtitle: page.body?.hero_subtitle || '',
        content: page.body?.content || '',
    };
    form.clearErrors();
}

function save(): void {
    if (editing.value) {
        form.put(route('platform.site.pages.update', editing.value.uuid), {
            onSuccess: () => openCreate(),
        });
    } else {
        form.post(route('platform.site.pages.store'), { onSuccess: () => openCreate() });
    }
}

function publish(page: PageRow): void {
    router.post(route('platform.site.pages.publish', page.uuid));
}
function unpublish(page: PageRow): void {
    router.post(route('platform.site.pages.unpublish', page.uuid));
}
</script>

<template>
    <PlatformLayout title="Pages du site">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
            <PageHeader title="Pages" subtitle="Brouillon · aperçu · publication (hors accueil)">
                <template #actions>
                    <AppButton variant="secondary" @click="openCreate">Nouvelle page</AppButton>
                </template>
            </PageHeader>

            <p
                v-if="homeEditorUrl"
                class="mb-4 rounded-lg bg-brand-50 px-4 py-3 text-sm text-brand-900 ring-1 ring-brand-100"
            >
                La page d'accueil (slug <code class="font-mono">home</code>) s'édite uniquement depuis
                <Link :href="homeEditorUrl" class="font-semibold underline">Site → Accueil</Link>
                — le slug n'est pas renommable.
            </p>

            <div class="grid gap-8 lg:grid-cols-2">
                <ul class="space-y-3">
                    <li
                        v-for="page in props.pages"
                        :key="page.uuid"
                        class="rounded-xl bg-white p-4 ring-1 ring-slate-200"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ page.title }}</p>
                                <p class="text-xs text-slate-500">/{{ page.slug }}</p>
                            </div>
                            <StatusBadge
                                :label="page.status_label"
                                :tone="page.status === 'published' ? 'success' : 'neutral'"
                            />
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <AppButton size="sm" variant="ghost" @click="openEdit(page)">Modifier</AppButton>
                            <Link
                                :href="route('platform.site.pages.preview', page.uuid)"
                                class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-100"
                                >Aperçu</Link
                            >
                            <AppButton v-if="page.status !== 'published'" size="sm" @click="publish(page)"
                                >Publier</AppButton
                            >
                            <AppButton v-else size="sm" variant="secondary" @click="unpublish(page)"
                                >Brouillon</AppButton
                            >
                        </div>
                    </li>
                    <li v-if="!pages.length" class="text-sm text-slate-500">Aucune page pour le moment.</li>
                </ul>

                <form class="space-y-3 rounded-xl bg-white p-5 ring-1 ring-slate-200" @submit.prevent="save">
                    <h2 class="font-semibold text-slate-900">
                        {{ editing ? 'Modifier la page' : 'Créer une page' }}
                    </h2>
                    <TextField id="slug" v-model="form.slug" label="Slug" required :error="form.errors.slug" />
                    <TextField id="title" v-model="form.title" label="Titre" required :error="form.errors.title" />
                    <TextareaField id="excerpt" v-model="form.excerpt" label="Extrait" :error="form.errors.excerpt" />
                    <TextField id="hero_title" v-model="form.body.hero_title" label="Titre héro" />
                    <TextField id="hero_subtitle" v-model="form.body.hero_subtitle" label="Sous-titre héro" />
                    <TextareaField id="content" v-model="form.body.content" label="Contenu" :rows="6" />
                    <TextField id="seo_title" v-model="form.seo_title" label="SEO titre" />
                    <TextareaField id="seo_description" v-model="form.seo_description" label="SEO description" />
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="form.status" type="radio" value="draft" /> Brouillon
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="form.status" type="radio" value="published" /> Publié
                    </label>
                    <AppButton type="submit" :loading="form.processing">Enregistrer</AppButton>
                </form>
            </div>
        </div>
    </PlatformLayout>
</template>
