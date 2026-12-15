<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextField from '@/Components/ui/TextField.vue';
import TextareaField from '@/Components/ui/TextareaField.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface FaqRow {
    uuid: string;
    question: string;
    answer: string;
    category: string | null;
    sort_order: number;
    is_published: boolean;
}

const props = defineProps<{ faqs: FaqRow[] }>();
const editing = ref<FaqRow | null>(null);

const form = useForm({
    question: '',
    answer: '',
    category: '',
    sort_order: 0,
    is_published: false,
});

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.sort_order = props.faqs.length;
    form.is_published = false;
    form.clearErrors();
}

function openEdit(faq: FaqRow): void {
    editing.value = faq;
    form.question = faq.question;
    form.answer = faq.answer;
    form.category = faq.category || '';
    form.sort_order = faq.sort_order;
    form.is_published = faq.is_published;
    form.clearErrors();
}

function save(): void {
    if (editing.value) {
        form.put(route('platform.site.faqs.update', editing.value.uuid), { onSuccess: () => openCreate() });
    } else {
        form.post(route('platform.site.faqs.store'), { onSuccess: () => openCreate() });
    }
}

function destroy(faq: FaqRow): void {
    if (!confirm('Supprimer cette question ?')) return;
    router.delete(route('platform.site.faqs.destroy', faq.uuid));
}
</script>

<template>
    <PlatformLayout title="FAQ">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
            <PageHeader title="FAQ" subtitle="Questions publiées sur /faq">
                <template #actions>
                    <AppButton variant="secondary" @click="openCreate">Ajouter</AppButton>
                </template>
            </PageHeader>
            <div class="grid gap-8 lg:grid-cols-2">
                <ul class="space-y-3">
                    <li v-for="faq in faqs" :key="faq.uuid" class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
                        <p class="font-medium text-slate-900">{{ faq.question }}</p>
                        <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ faq.answer }}</p>
                        <p class="mt-2 text-xs text-slate-400">
                            {{ faq.is_published ? 'Publié' : 'Brouillon' }} · ordre {{ faq.sort_order }}
                        </p>
                        <div class="mt-3 flex gap-2">
                            <AppButton size="sm" variant="ghost" @click="openEdit(faq)">Modifier</AppButton>
                            <AppButton size="sm" variant="danger" @click="destroy(faq)">Supprimer</AppButton>
                        </div>
                    </li>
                </ul>
                <form class="space-y-3 rounded-xl bg-white p-5 ring-1 ring-slate-200" @submit.prevent="save">
                    <h2 class="font-semibold">{{ editing ? 'Modifier' : 'Nouvelle question' }}</h2>
                    <TextField
                        id="question"
                        v-model="form.question"
                        label="Question"
                        required
                        :error="form.errors.question"
                    />
                    <TextareaField
                        id="answer"
                        v-model="form.answer"
                        label="Réponse"
                        :rows="5"
                        required
                        :error="form.errors.answer"
                    />
                    <TextField id="category" v-model="form.category" label="Catégorie" />
                    <TextField id="sort_order" v-model.number="form.sort_order" label="Ordre" type="number" />
                    <label class="flex items-center gap-2 text-sm">
                        <input v-model="form.is_published" type="checkbox" class="rounded border-slate-300" />
                        Publier sur le site
                    </label>
                    <AppButton type="submit" :loading="form.processing">Enregistrer</AppButton>
                </form>
            </div>
        </div>
    </PlatformLayout>
</template>
