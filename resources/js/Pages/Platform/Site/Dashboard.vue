<script setup lang="ts">
import PageHeader from '@/Components/ui/PageHeader.vue';
import StatCard from '@/Components/ui/StatCard.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { Link } from '@inertiajs/vue3';

defineProps<{
    stats: {
        pages: number;
        pages_published: number;
        faqs: number;
        leads_new: number;
        contacts_new: number;
        demos_new: number;
        intents_submitted: number;
        media: number;
    };
}>();

const links = [
    { href: 'platform.site.home', label: 'Accueil' },
    { href: 'platform.site.pages', label: 'Pages' },
    { href: 'platform.site.faqs', label: 'FAQ' },
    { href: 'platform.site.seo', label: 'SEO' },
    { href: 'platform.site.contacts', label: 'Contacts' },
    { href: 'platform.site.demo-requests', label: 'Demandes démo' },
    { href: 'platform.site.leads', label: 'Toutes demandes' },
    { href: 'platform.site.media', label: 'Médias' },
] as const;
</script>

<template>
    <PlatformLayout title="Site commercial">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
            <PageHeader title="Site commercial" subtitle="CMS — brouillon, aperçu, publication" />
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard label="Pages" :value="String(stats.pages)" />
                <StatCard label="Publiées" :value="String(stats.pages_published)" />
                <StatCard label="FAQ" :value="String(stats.faqs)" />
                <StatCard label="Médias" :value="String(stats.media)" />
                <StatCard label="Demandes nouvelles" :value="String(stats.leads_new)" />
                <StatCard label="Contacts nouveaux" :value="String(stats.contacts_new)" />
                <StatCard label="Démos nouvelles" :value="String(stats.demos_new)" />
                <StatCard label="Souscriptions" :value="String(stats.intents_submitted)" />
            </div>
            <nav class="mt-8 flex flex-wrap gap-3" aria-label="Sections CMS">
                <Link
                    v-for="l in links"
                    :key="l.href"
                    :href="route(l.href)"
                    class="rounded-lg bg-white px-4 py-2 text-sm font-medium text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50"
                >
                    {{ l.label }}
                </Link>
            </nav>
        </div>
    </PlatformLayout>
</template>
