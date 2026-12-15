<script setup lang="ts">
import MarketingLayout from '@/Layouts/MarketingLayout.vue';

interface Seo {
    title: string;
    description: string;
    noindex: boolean;
}

defineProps<{
    seo: Seo;
    preview: boolean;
    cms: {
        title: string;
        status: string;
        excerpt?: string | null;
        body?: { hero_title?: string; hero_subtitle?: string; content?: string };
    };
    nav: { label: string; href: string }[];
}>();
</script>

<template>
    <MarketingLayout :title="seo.title" :description="seo.description" :noindex="true" :nav="nav">
        <div class="border-b border-amber-200 bg-amber-50 px-4 py-3 text-center text-sm font-medium text-amber-900">
            Aperçu Super Admin — statut : {{ cms.status }} (non public si brouillon)
        </div>
        <section class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
            <h1 class="text-3xl font-bold text-slate-900">{{ cms.body?.hero_title || cms.title }}</h1>
            <p class="mt-4 text-slate-600">{{ cms.body?.hero_subtitle || cms.excerpt }}</p>
            <p v-if="cms.body?.content" class="mt-6 whitespace-pre-line text-slate-600">{{ cms.body.content }}</p>
        </section>
    </MarketingLayout>
</template>
