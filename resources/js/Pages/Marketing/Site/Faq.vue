<script setup lang="ts">
import MarketingLayout from '@/Layouts/MarketingLayout.vue';

interface FaqItem {
    uuid: string;
    question: string;
    answer: string;
    category: string | null;
}
interface NavLink {
    label: string;
    href: string;
}
interface Seo {
    title: string;
    description: string;
    noindex: boolean;
}
defineProps<{ nav: NavLink[]; seo: Seo; faqs: FaqItem[] }>();
</script>

<template>
    <MarketingLayout
        :title="seo.title"
        :description="seo.description"
        :noindex="seo.noindex"
        :nav="nav"
        canonical="/faq"
    >
        <section class="border-b border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                <p class="text-sm font-semibold tracking-wide text-brand-700 uppercase">FAQ</p>
                <h1 class="mt-2 text-4xl font-bold tracking-tight text-slate-900">Questions fréquentes</h1>
                <p class="mt-4 max-w-2xl text-lg text-slate-600">
                    Réponses publiées depuis le Super Admin. Les contenus non publiés n'apparaissent pas ici.
                </p>
            </div>
        </section>
        <section class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
            <p v-if="!faqs.length" class="rounded-xl bg-surface p-6 text-sm text-slate-600 ring-1 ring-slate-200">
                Aucune question publiée pour le moment.
            </p>
            <div v-else class="space-y-3">
                <details
                    v-for="faq in faqs"
                    :key="faq.uuid"
                    class="rounded-xl bg-white p-4 ring-1 ring-slate-200 open:ring-brand-200"
                >
                    <summary class="cursor-pointer list-none font-medium text-slate-900">{{ faq.question }}</summary>
                    <p class="mt-3 text-sm leading-relaxed whitespace-pre-line text-slate-600">{{ faq.answer }}</p>
                </details>
            </div>
        </section>
    </MarketingLayout>
</template>
