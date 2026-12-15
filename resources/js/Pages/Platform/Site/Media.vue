<script setup lang="ts">
import AppButton from '@/Components/ui/AppButton.vue';
import PageHeader from '@/Components/ui/PageHeader.vue';
import TextField from '@/Components/ui/TextField.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface MediaRow {
    uuid: string;
    original_name: string;
    mime: string;
    size: number;
    alt: string | null;
    is_image: boolean;
    created_at: string | null;
}

defineProps<{ media: MediaRow[] }>();

const fileInput = ref<HTMLInputElement | null>(null);
const form = useForm<{ file: File | null; alt: string }>({ file: null, alt: '' });

function onFile(e: Event): void {
    const input = e.target as HTMLInputElement;
    form.file = input.files?.[0] ?? null;
}

function upload(): void {
    form.post(route('platform.site.media.upload'), {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            if (fileInput.value) fileInput.value.value = '';
        },
    });
}

function destroy(row: MediaRow): void {
    if (!confirm('Supprimer ce média ?')) return;
    router.delete(route('platform.site.media.destroy', row.uuid));
}
</script>

<template>
    <PlatformLayout title="Médias du site">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
            <PageHeader title="Médias" subtitle="Stockage privé — téléchargement authentifié uniquement" />
            <form class="mb-8 space-y-3 rounded-xl bg-white p-5 ring-1 ring-slate-200" @submit.prevent="upload">
                <label class="block text-sm font-medium text-slate-700">
                    Fichier (max. 5 Mo)
                    <input
                        ref="fileInput"
                        type="file"
                        class="mt-1 block w-full text-sm"
                        accept=".jpg,.jpeg,.png,.webp,.gif,.svg,.pdf"
                        @change="onFile"
                    />
                </label>
                <p v-if="form.errors.file" class="text-sm text-red-600">{{ form.errors.file }}</p>
                <TextField id="alt" v-model="form.alt" label="Texte alternatif" />
                <AppButton type="submit" :loading="form.processing" :disabled="!form.file">Téléverser</AppButton>
            </form>
            <ul class="space-y-2">
                <li
                    v-for="row in media"
                    :key="row.uuid"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white px-4 py-3 ring-1 ring-slate-200"
                >
                    <div>
                        <p class="font-medium text-slate-900">{{ row.original_name }}</p>
                        <p class="text-xs text-slate-500">{{ row.mime }} · {{ Math.round(row.size / 1024) }} Ko</p>
                    </div>
                    <div class="flex gap-2">
                        <a
                            :href="route('platform.site.media.download', row.uuid)"
                            class="rounded-lg px-3 py-1.5 text-sm font-medium text-brand-800 hover:bg-brand-50"
                            >Télécharger</a
                        >
                        <AppButton size="sm" variant="danger" @click="destroy(row)">Supprimer</AppButton>
                    </div>
                </li>
                <li v-if="!media.length" class="text-sm text-slate-500">Aucun média.</li>
            </ul>
        </div>
    </PlatformLayout>
</template>
